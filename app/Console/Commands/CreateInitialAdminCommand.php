<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateInitialAdminCommand extends Command
{
    protected $signature = 'crm:create-admin';

    protected $description = 'Interactively create the first CRM Super Admin without a default password';

    public function handle(): int
    {
        $company = Company::where('slug', 'unique-merchandise')->first();
        $role = Role::where('name', 'super_admin')->first();

        if (! $company || ! $role) {
            $this->error('Production bootstrap data is missing. Run ProductionBootstrapSeeder first.');

            return self::FAILURE;
        }

        if (User::where('company_id', $company->id)->where('role_id', $role->id)->exists()) {
            $this->error('A Super Admin already exists for this company.');

            return self::FAILURE;
        }

        $name = $this->ask('Super Admin full name');
        $email = $this->ask('Super Admin email address');
        $password = $this->secret('Choose a password (14+ characters, mixed case, number, symbol)');
        $confirmation = $this->secret('Confirm password');

        if (! is_string($password) || ! hash_equals($password, (string) $confirmation)) {
            $this->error('The password confirmation does not match.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:191'],
                'email' => ['required', 'email', 'max:191', 'unique:users,email'],
                'password' => ['required', 'string', Password::min(14)->mixedCase()->numbers()->symbols()],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($company, $role, $name, $email, $password): void {
            $user = User::create([
                'company_id' => $company->id,
                'role_id' => $role->id,
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'status' => 'active',
            ]);

            Employee::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'department' => 'Executive Management',
                'designation' => 'Business Owner',
                'joining_date' => now()->toDateString(),
            ]);
        });

        $this->info("Super Admin account created for {$email}.");

        return self::SUCCESS;
    }
}
