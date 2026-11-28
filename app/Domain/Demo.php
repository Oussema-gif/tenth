<?php

namespace App\Domain;

use App\Models\Branch;
use App\Models\Business;
use App\Models\EarnedReward;
use App\Models\Membership;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Demo
{
    /** Every visit to the role selector in a new session gets isolated fictional records. */
    public function create(): string
    {
        return DB::transaction(function () {
            $group = (string) Str::uuid();
            $password = Hash::make(Str::random(64));
            $people = [];
            foreach (['Alex Reed', 'Mina Cole', 'Jamie Lane', 'Robin Park', 'Theo Quinn', 'Avery Blair', 'Lina Brook', 'Sky Rivera'] as $name) {
                $people[] = $this->person($name, 'customer', $group, $password);
            }
            $this->person('Demo Operator', 'admin', $group, $password);
            $shops = [
                ['The Corner Coffee', 'Coffee shop', 'The Regulars Card', 'Neighborhood Coffee', 'A coffee on us', 10, 'stamps'],
                ['Sunday Bakery', 'Bakery', 'Sunday bread club', 'Sunday Bakery', 'A pastry of your choice', 6, 'stamps'],
                ['Northside Barber', 'Barbershop', 'Northside regular', 'The Barber', 'A complimentary trim', 5, 'stamps'],
                ['Olive & Bloom', 'Florist', 'The botanical club', 'Botanical', 'A seasonal bouquet', 100, 'points'],
                ['Common Goods', 'Retail', 'Common points', 'Modern Retail', 'A shop credit', 40, 'points'],
            ];
            foreach ($shops as $i => [$name,$category,$title,$template,$reward,$target,$type]) {
                $business = Business::create(['name' => $name, 'category' => $category, 'slug' => Str::uuid(), 'demo_group' => $group, 'status' => 'active']);
                $branch = Branch::create(['business_id' => $business->id, 'name' => $i === 0 ? 'Main Street' : 'Town center', 'address' => ($i + 1).' Market Street', 'active' => true]);
                $owner = $this->person($i === 0 ? 'Morgan Ellis' : 'Studio Owner', 'owner', $group, $password, $business->id);
                if ($i === 0) {
                    $this->person('Sam Ellis', 'manager', $group, $password, $business->id, $branch->id);
                    $this->person('Casey Lee', 'staff', $group, $password, $business->id, $branch->id);
                }
                $program = Program::create(['business_id' => $business->id, 'public_id' => Str::uuid(), 'name' => $title, 'type' => $type, 'target' => $target, 'reward' => $reward, 'template' => Str::slug($template), 'status' => 'active', 'max_award' => ($type === 'stamps' ? 3 : 100), 'points_per_purchase' => 5]);
                foreach (array_slice($people, 0, $i === 0 ? 8 : 3) as $j => $customer) {
                    $step = $type === 'points' ? 5 : 1;
                    $visits = $j === 0 ? (int) ceil($target / $step) + 3 : 2 + ($j * 3 + $i) % 13;
                    $card = Membership::create(['business_id' => $business->id, 'program_id' => $program->id, 'user_id' => $customer->id, 'code' => Str::random(32), 'target' => $target, 'reward' => $reward, 'balance' => ($visits * $step) % $target, 'last_award_at' => now()->subHours($j + 2), 'created_at' => now()->subDays($visits + 3)]);
                    $base = ['business_id' => $business->id, 'program_id' => $program->id, 'membership_id' => $card->id, 'branch_id' => $branch->id, 'user_id' => $owner->id];
                    for ($v = 1; $v <= $visits; $v++) {
                        $date = now()->subDays($visits - $v)->subHours($j + 2);
                        $id = DB::table('loyalty_transactions')->insertGetId($base + ['type' => $type === 'points' ? 'points_earned' : 'stamp_awarded', 'amount' => $step, 'created_at' => $date]);
                        if (intdiv($v * $step, $target) > intdiv(($v - 1) * $step, $target)) {
                            $earned = EarnedReward::create(['membership_id' => $card->id, 'name' => $reward, 'created_at' => $date, 'expires_at' => $date->copy()->addDays(30)]);
                            DB::table('loyalty_transactions')->insert($base + ['type' => 'reward_issued', 'amount' => -$target, 'earned_reward_id' => $earned->id, 'reference_id' => $id, 'created_at' => $date]);
                            if ($j % 2 === 1) {
                                $earned->update(['redeemed_at' => $date->copy()->addMinute()]);
                                DB::table('loyalty_transactions')->insert($base + ['type' => 'reward_redeemed', 'amount' => 0, 'earned_reward_id' => $earned->id, 'created_at' => $earned->redeemed_at]);
                            }
                        }
                    }
                }
            }

            return $group;
        });
    }

    private function person(string $name, string $role, string $group, string $password, ?int $business = null, ?int $branch = null): User
    {
        $user = new User;
        $user->forceFill(['name' => $name, 'email' => Str::random(10).'.'.$group.'@example.invalid', 'password' => $password, 'role' => $role, 'business_id' => $business, 'branch_id' => $branch, 'demo_group' => $group, 'active' => true, 'email_verified_at' => now()])->save();

        return $user;
    }
}
