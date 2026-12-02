<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\DepartmentRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates two mock users (head + member) for each department listed in docs/แผนก.md.
 * Password comes from VERTEXPL_ADMIN_PASSWORD. Refuses to overwrite existing accounts.
 */
class DepartmentUsersSeeder extends Seeder
{
    private const DEPARTMENTS = ['SHE', 'PUR', 'HRD', 'IT', 'ACC', 'QA', 'PROD', 'LOG', 'RND', 'ENG', 'LAB'];

    private const PROFILES = [
        'head' => [
            'label' => 'หัวหน้าแผนก',
            'department_role' => 'DEPARTMENT_HEAD',
            'roles' => ['NCR Reporter', 'Responsible Department'],
        ],
        'member' => [
            'label' => 'พนักงาน',
            'department_role' => 'MEMBER',
            'roles' => ['NCR Reporter'],
        ],
    ];

    public function run(): void
    {
        $password = env('VERTEXPL_ADMIN_PASSWORD');
        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set VERTEXPL_ADMIN_PASSWORD before running DepartmentUsersSeeder.');
        }

        Validator::make(
            ['password' => $password],
            ['password' => ['required', Password::min(14)->letters()->mixedCase()->numbers()->symbols()]]
        )->validate();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roleNames = array_unique(array_merge(...array_column(self::PROFILES, 'roles')));
        $roles = Role::query()->where('guard_name', 'web')->whereIn('name', $roleNames)->get()->keyBy('name');
        if ($missing = array_diff($roleNames, $roles->keys()->all())) {
            throw new RuntimeException('Required roles are missing: '.implode(', ', $missing).'. Run NcrFoundationSeeder first.');
        }

        $deptRoleCodes = array_column(self::PROFILES, 'department_role');
        $existingDeptRoles = DepartmentRole::query()->whereIn('code', $deptRoleCodes)->pluck('code')->all();
        if ($missing = array_diff($deptRoleCodes, $existingDeptRoles)) {
            throw new RuntimeException('Required department roles are missing: '.implode(', ', $missing));
        }

        $departments = Department::query()->whereIn('code', self::DEPARTMENTS)->where('is_active', true)->get()->keyBy('code');
        if ($missing = array_diff(self::DEPARTMENTS, $departments->keys()->all())) {
            throw new RuntimeException('Required active departments are missing: '.implode(', ', $missing));
        }

        $accounts = [];
        foreach (self::DEPARTMENTS as $code) {
            foreach (self::PROFILES as $key => $profile) {
                $accounts[] = [
                    'email' => strtolower($code).'.'.$key.'@mock.vertexpl.local',
                    'name' => $profile['label'].' '.$departments[$code]->name_th,
                    'department' => $departments[$code],
                    'profile' => $profile,
                ];
            }
        }

        $existing = User::withTrashed()->whereIn('email', array_column($accounts, 'email'))->pluck('email')->all();
        if ($existing) {
            throw new RuntimeException('Refusing to overwrite existing accounts: '.implode(', ', $existing));
        }

        DB::transaction(function () use ($accounts, $roles, $password): void {
            foreach ($accounts as $account) {
                $user = User::create([
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'department_id' => $account['department']->id,
                    'department_role' => $account['profile']['department_role'],
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]);

                $user->syncRoles(array_map(fn (string $name) => $roles[$name], $account['profile']['roles']));
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command->info('Created '.count($accounts).' department users (head + member per department).');
    }
}
