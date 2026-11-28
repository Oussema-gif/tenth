<?php

namespace Tests\Feature;

use App\Domain\Loyalty;
use App\Models\Branch;
use App\Models\Business;
use App\Models\EarnedReward;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrencyTest extends TestCase
{
    public function test_two_connections_serialize_duplicate_awards_and_competing_redemptions(): void
    {
        $directory = sys_get_temp_dir().'/tenth-race-'.Str::uuid();
        mkdir($directory, 0700);
        $connection = config('database.default');
        $original = config("database.connections.$connection.database");
        if ($connection === 'sqlite') {
            touch($directory.'/test.sqlite');
            config(['database.connections.sqlite.database' => $directory.'/test.sqlite']);
            DB::purge();
        }
        $db = config("database.connections.$connection");
        $env = ['APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => $connection,
            'DB_URL' => '', 'DB_DATABASE' => $db['database'], 'DB_HOST' => $db['host'] ?? '', 'DB_PORT' => $db['port'] ?? '',
            'DB_USERNAME' => $db['username'] ?? '', 'DB_PASSWORD' => $db['password'] ?? '', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array'];
        $processes = [];
        $shop = $customer = $owner = null;
        try {
            Artisan::call('migrate', ['--force' => true]);
            $group = (string) Str::uuid();
            $shop = Business::create(['name' => 'Concurrency fixture', 'status' => 'active', 'slug' => Str::uuid(), 'demo_group' => $group]);
            $branch = Branch::create(['business_id' => $shop->id, 'name' => 'Race fixture']);
            $owner = User::factory()->create(['business_id' => $shop->id, 'role' => 'owner', 'demo_group' => $group]);
            $customer = User::factory()->create(['demo_group' => $group, 'role' => 'customer']);
            $program = Program::create(['business_id' => $shop->id, 'public_id' => Str::uuid(), 'type' => 'stamps', 'name' => 'Race card', 'target' => 1, 'reward' => 'Coffee', 'status' => 'active']);
            $service = app(Loyalty::class);
            $card = $service->join($customer, $program->public_id);
            foreach (['award', 'redeem'] as $op) {
                $argument = $op === 'award' ? $card->id : $service->token($customer, EarnedReward::where('membership_id', $card->id)->firstOrFail()->id)['token'];
                $barrier = $directory.'/'.$op;
                mkdir($barrier, 0700);
                $workers = [];
                foreach ([1, 2] as $slot) {
                    $key = $op === 'award' ? 'same-code' : "redeem-$slot";
                    $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent-operation.php'), $barrier, $slot, $op, $owner->id, $branch->id, $argument, $key], base_path(), $env);
                    $worker->start();
                    $processes[] = $workers[] = $worker;
                }
                $deadline = microtime(true) + 10;
                while (count(glob($barrier.'/ready-*')) !== 2 && microtime(true) < $deadline) {
                    usleep(10000);
                }
                $this->assertCount(2, glob($barrier.'/ready-*'), 'Both independent PHP workers must reach the start barrier.');
                touch($barrier.'/go');
                $results = [];
                foreach ($workers as $worker) {
                    $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                    $results[] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
                }
                if ($op === 'award') {
                    $this->assertSame([200, 200], array_column($results, 'status'));
                    $this->assertEquals(1, collect($results)->where('replayed', true)->count());
                    $this->assertEquals(1, EarnedReward::where('membership_id', $card->id)->count());
                } else {
                    $statuses = array_column($results, 'status');
                    sort($statuses);
                    $this->assertSame([200, 422], $statuses);
                }
            }
            $this->assertEquals(1, DB::table('loyalty_transactions')->where('membership_id', $card->id)->where('type', 'reward_redeemed')->count());
        } finally {
            foreach ($processes as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            if ($connection === 'sqlite') {
                DB::purge();
                config(['database.connections.sqlite.database' => $original]);
            } elseif ($shop) {
                DB::transaction(function () use ($shop, $customer, $owner) {
                    $members = DB::table('memberships')->where('business_id', $shop->id);
                    $cards = (clone $members)->pluck('id');
                    $rewards = DB::table('earned_rewards')->whereIn('membership_id', $cards);
                    DB::table('reward_tokens')->whereIn('earned_reward_id', (clone $rewards)->select('id'))->delete();
                    DB::table('loyalty_transactions')->where('business_id', $shop->id)->whereNotNull('reference_id')->delete();
                    DB::table('loyalty_transactions')->where('business_id', $shop->id)->delete();
                    $rewards->delete();
                    $members->delete();
                    DB::table('programs')->where('business_id', $shop->id)->delete();
                    DB::table('audit_logs')->where('business_id', $shop->id)->delete();
                    $actors = array_filter([$customer?->id, $owner?->id]);
                    DB::table('notifications')->where('notifiable_type', User::class)->whereIn('notifiable_id', $actors)->delete();
                    User::whereIn('id', $actors)->delete();
                    Branch::where('business_id', $shop->id)->delete();
                    $shop->delete();
                });
            }
            File::deleteDirectory($directory);
        }
    }
}
