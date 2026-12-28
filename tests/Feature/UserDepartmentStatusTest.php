<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UserDepartmentStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_list_shows_department_status_for_all_four_cases(): void
    {
        $admin = $this->admin();
        $active = Department::create(['code' => 'ACT', 'name_th' => 'หน่วยงานเปิด', 'is_active' => true]);
        $inactive = Department::create(['code' => 'INA', 'name_th' => 'หน่วยงานปิด', 'is_active' => false]);
        $deleted = Department::create(['code' => 'DEL', 'name_th' => 'หน่วยงานที่ถูกลบ', 'is_active' => true]);

        $inActive = User::factory()->create(['name' => 'A Active Dept', 'department_id' => $active->id, 'is_active' => false]);
        $inInactive = User::factory()->create(['name' => 'B Inactive Dept', 'department_id' => $inactive->id, 'is_active' => true]);
        $noDepartment = User::factory()->create(['name' => 'C No Dept', 'department_id' => null]);
        $inDeleted = User::factory()->create(['name' => 'D Deleted Dept', 'department_id' => $deleted->id]);
        $deleted->delete();

        $this->assertSame('active', $inActive->fresh()->departmentStatus());
        $this->assertSame('inactive', $inInactive->fresh()->departmentStatus());
        $this->assertSame('none', $noDepartment->fresh()->departmentStatus());
        $this->assertSame('deleted', $inDeleted->fresh()->departmentStatus());

        // Department status is independent of the user's own account status.
        $this->assertFalse($inActive->fresh()->is_active);
        $this->assertTrue($inInactive->fresh()->is_active);

        // The relationship itself is untouched.
        $this->assertSame($deleted->id, (int) $inDeleted->fresh()->department_id);
        $this->assertNull($inDeleted->fresh()->department);

        $response = $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $html = $response->getContent();

        $response->assertSee('สถานะหน่วยงาน')->assertSee('สถานะบัญชี');
        $this->assertRowStatus($html, 'A Active Dept', 'active', 'เปิด', 'หน่วยงานเปิด');
        $this->assertRowStatus($html, 'B Inactive Dept', 'inactive', 'ปิด', 'หน่วยงานปิด');
        $this->assertRowStatus($html, 'C No Dept', 'none', 'ไม่มี', null);
        $this->assertRowStatus($html, 'D Deleted Dept', 'deleted', 'ถูกลบ', 'หน่วยงานที่ถูกลบ');
        $response->assertSee('line-through', false);
    }

    public function test_user_list_does_not_query_departments_per_user(): void
    {
        $admin = $this->admin();
        $department = Department::create(['code' => 'N1', 'name_th' => 'หน่วยงาน N1', 'is_active' => true]);
        $trashed = Department::create(['code' => 'N2', 'name_th' => 'หน่วยงาน N2', 'is_active' => true]);
        User::factory()->count(2)->create(['department_id' => $department->id]);
        $few = $this->countDepartmentQueries($admin);

        User::factory()->count(7)->create(['department_id' => $trashed->id]);
        User::factory()->count(1)->create(['department_id' => null]);
        $trashed->delete();
        $many = $this->countDepartmentQueries($admin);

        $this->assertSame($few, $many, 'Department queries must not grow with the number of users');
    }

    public function test_dev_login_groups_show_department_status_except_closed_departments(): void
    {
        $active = Department::create(['code' => 'D-ACT', 'name_th' => 'หน่วยงานเปิด', 'is_active' => true]);
        $inactive = Department::create(['code' => 'D-INA', 'name_th' => 'หน่วยงานปิด', 'is_active' => false]);
        $deleted = Department::create(['code' => 'D-DEL', 'name_th' => 'หน่วยงานที่ถูกลบ', 'is_active' => true]);
        foreach ([[$active->id, 'a'], [$inactive->id, 'b'], [null, 'c'], [$deleted->id, 'd']] as [$departmentId, $key]) {
            User::factory()->create(['email' => "{$key}@mock.vertexpl.local", 'department_id' => $departmentId, 'is_active' => true]);
        }
        $deleted->delete();

        $html = $this->get('/dev')->assertOk()->getContent();

        foreach ([['หน่วยงานเปิด', 'active', 'เปิด'], ['ไม่มีหน่วยงาน', 'none', 'ไม่มี'], ['หน่วยงานที่ถูกลบ', 'deleted', 'ถูกลบ']] as [$name, $status, $label]) {
            $this->assertMatchesRegularExpression(
                '/aria-label="บัญชีทดสอบหน่วยงาน '.preg_quote($name, '/').'"[^>]*data-department-status="'.$status.'".*?<span[^>]*>\s*'.preg_quote($label, '/').'\s*<\/span>/su',
                $html
            );
        }
        // Accounts in a closed department are hidden from the list.
        $this->assertStringNotContainsString('b@mock.vertexpl.local', $html);
        // The deleted department keeps its own group instead of merging into "no department".
        $this->assertSame(1, substr_count($html, 'aria-label="บัญชีทดสอบหน่วยงาน ไม่มีหน่วยงาน"'));
    }

    public function test_dev_login_hides_and_blocks_accounts_in_closed_department(): void
    {
        $open = Department::create(['code' => 'D-OPEN', 'name_th' => 'หน่วยงานเปิด', 'is_active' => true]);
        $closed = Department::create(['code' => 'D-CLOSED', 'name_th' => 'หน่วยงานปิด', 'is_active' => false]);
        $allowed = User::factory()->create(['email' => 'open@mock.vertexpl.local', 'department_id' => $open->id, 'is_active' => true]);
        $blocked = User::factory()->create(['email' => 'closed@mock.vertexpl.local', 'department_id' => $closed->id, 'is_active' => true]);

        $html = $this->get('/dev')->assertOk()->getContent();
        $this->assertStringNotContainsString('closed@mock.vertexpl.local', $html);
        $this->assertStringNotContainsString('name="user_id" value="'.$blocked->id.'"', $html);
        $this->assertStringContainsString('name="user_id" value="'.$allowed->id.'"', $html);

        $this->post('/dev', ['user_id' => $blocked->id])
            ->assertRedirect(route('dev'))
            ->assertSessionHasErrors(['user_id' => 'ไม่สามารถเข้าใช้บัญชี closed@mock.vertexpl.local ได้ เนื่องจากหน่วยงานปิดใช้งาน']);
        $this->assertGuest();

        $this->post('/dev', ['user_id' => $allowed->id])->assertRedirect();
        $this->assertAuthenticatedAs($allowed);
    }

    private function countDepartmentQueries(User $admin): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $count = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from `departments`'))->count();
        DB::disableQueryLog();

        return $count;
    }

    private function assertRowStatus(string $html, string $userName, string $status, string $label, ?string $departmentName): void
    {
        // Desktop table row for this user.
        $this->assertMatchesRegularExpression('/'.preg_quote($userName, '/').'.*?data-department-status="'.$status.'"\s*>\s*<span[^>]*>\s*'.preg_quote($label, '/').'\s*<\/span>/su', $html);
        if ($departmentName !== null) {
            $this->assertMatchesRegularExpression('/'.preg_quote($userName, '/').'.*?'.preg_quote($departmentName, '/').'.*?data-department-status="'.$status.'"/su', $html);
        }
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['name' => 'Z Admin', 'department_id' => null]);
        $admin->givePermissionTo(Permission::findOrCreate('users.view', 'web'));

        return $admin;
    }
}
