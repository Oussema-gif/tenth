<?php

namespace App\Console\Commands;

use App\Domain\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateOperator extends Command
{
    protected $signature = 'tenth:create-operator';

    protected $description = 'Create a platform administrator from a private, interactive terminal';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Use an interactive terminal to enter the operator credentials.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Operator name'));
        $email = strtolower(trim((string) $this->ask('Operator email')));
        $password = (string) $this->secret('Password (12 to 72 bytes)');
        $confirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make(compact('name', 'email'), [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        if (strlen($password) < 12 || strlen($password) > 72 || ! hash_equals($password, $confirmation)) {
            $this->error('Use a matching password between 12 and 72 bytes.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password) {
            $user = new User;
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => 'admin',
                'active' => true,
                'email_verified_at' => now(),
            ])->saveOrFail();
            Tenant::audit(null, $user->id, 'operator.created.from_console');
        });

        $this->info('Platform operator created.');

        return self::SUCCESS;
    }
}
