<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\NcrReport;
use App\Models\User;
use App\Services\NcrVisibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\NcrFoundationSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NcrInitialReviewVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_review_queue_is_limited_to_reviewers_reporter_and_view_all(): void
    {
        $reporterDepartment = $this->department('IRV-REP', 'หน่วยงานผู้แจ้ง');
        $otherDepartment = $this->department('IRV-OTH', 'หน่วยงานอื่น');
        $reporter = User::factory()->create(['department_id' => $reporterDepartment->id]);
        $report = $this->report($reporter, $reporterDepartment);

        $viewer = $this->userWith($otherDepartment, ['ncr.view']);
        $reviewer = $this->userWith($otherDepartment, ['ncr.view', 'ncr.review']);
        $viewAll = $this->userWith($otherDepartment, ['ncr.view', 'ncr.view.all']);

        $visibility = app(NcrVisibilityService::class);

        $this->assertFalse($visibility->canView($report, $viewer), 'ncr.view alone must not expose other departments\' Initial Review queue');
        $this->assertTrue($visibility->canView($report, $reviewer));
        $this->assertTrue($visibility->canView($report, $viewAll));
        $this->assertTrue($visibility->canView($report, $reporter));
    }

    public function test_every_role_that_can_create_ncr_can_also_update_and_submit_it(): void
    {
        $this->seed(NcrFoundationSeeder::class);

        foreach (Role::all() as $role) {
            if (! $role->hasPermissionTo('ncr.create')) {
                continue;
            }
            $this->assertTrue($role->hasPermissionTo('ncr.update'), "{$role->name} can create but not update NCR");
            $this->assertTrue($role->hasPermissionTo('ncr.submit'), "{$role->name} can create but not submit NCR");
        }
    }

    private function userWith(Department $department, array $permissions): User
    {
        $user = User::factory()->create(['department_id' => $department->id]);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    private function department(string $code, string $name): Department
    {
        return Department::create(['code' => $code, 'name_th' => $name, 'is_active' => true]);
    }

    private function report(User $reporter, Department $department): NcrReport
    {
        return NcrReport::create([
            'ncr_no' => 'NCR-2026-IRV-00001',
            'report_date' => '2026-12-18',
            'found_date' => '2026-12-18',
            'reporter_id' => $reporter->id,
            'reporter_department_id' => $department->id,
            'defect_quantity' => 1,
            'total_quantity' => 1,
            'problem_description' => 'Initial Review visibility fixture',
            'current_status' => 'INITIAL_REVIEW',
            'version_no' => 1,
            'created_by' => $reporter->id,
            'updated_by' => $reporter->id,
        ]);
    }
}
