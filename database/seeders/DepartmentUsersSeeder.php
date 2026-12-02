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
 * Creates the departments listed in docs/แผนก.md (if missing) and two mock users
 * (head + member) for each. Password comes from VERTEXPL_ADMIN_PASSWORD.
 * Idempotent: existing departments and accounts are left untouched.
 * Only runs in local/testing environments.
 */
class DepartmentUsersSeeder extends Seeder
{
    private const DEPARTMENTS = [
        'SHE' => ['ความปลอดภัยและสิ่งแวดล้อม', 'Safety, Health and Environment'],
        'PUR' => ['จัดซื้อโรงงาน', 'Plant Purchasing'],
        'HRD' => ['ทรัพยากร-พัฒนาบุคลากร', 'Human Resources Development'],
        'IT' => ['เทคโนโลยีสารสนเทศ', 'Information Technology'],
        'ACC' => ['บัญชี', 'Accounting'],
        'QA' => ['ประกันคุณภาพ', 'Quality Assurance'],
        'PROD' => ['ผลิต', 'Production'],
        'LOG' => ['โลจิสติกส์', 'Logistics'],
        'RND' => ['วิจัยและพัฒนา', 'Research and Development'],
        'ENG' => ['วิศวกรรม', 'Engineering'],
        'LAB' => ['ห้องปฏิบัติการ', 'Laboratory'],
    ];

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
        if (! app()->environment(['local', 'testing'])) {
            $this->command->warn('ข้าม DepartmentUsersSeeder: สร้าง mock users เฉพาะ local/testing');

            return;
        }

        $password = env('VERTEXPL_ADMIN_PASSWORD');
        if (! is_string($password) || $password === '') {
            $this->command->warn('ข้าม DepartmentUsersSeeder: กรุณากำหนด VERTEXPL_ADMIN_PASSWORD');

            return;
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

        $created = 0;

        DB::transaction(function () use ($roles, $password, &$created): void {
            $hash = Hash::make($password);

            foreach (self::DEPARTMENTS as $code => [$nameTh, $nameEn]) {
                $department = Department::withTrashed()->firstOrCreate(
                    ['code' => $code],
                    ['name_th' => $nameTh, 'name_en' => $nameEn, 'is_active' => true]
                );

                foreach (self::PROFILES as $key => $profile) {
                    $email = strtolower($code).'.'.$key.'@mock.vertexpl.local';
                    if (User::withTrashed()->where('email', $email)->exists()) {
                        continue;
                    }

                    $user = User::create([
                        'name' => $profile['label'].' '.$department->name_th,
                        'email' => $email,
                        'department_id' => $department->id,
                        'department_role' => $profile['department_role'],
                        'password' => $hash,
                        'email_verified_at' => now(),
                        'is_active' => true,
                    ]);

                    $user->syncRoles(array_map(fn (string $name) => $roles[$name], $profile['roles']));
                    $created++;
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command->info("DepartmentUsersSeeder: created {$created} department users.");
    }
}
