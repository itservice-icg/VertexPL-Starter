<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\NcrNotification;
use App\Models\NcrReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_shows_live_status_without_rewriting_event_history(): void
    {
        $department = Department::create(['code' => 'QA', 'name_th' => 'QA', 'is_active' => true]);
        $user = User::factory()->create(['department_id' => $department->id]);
        $user->givePermissionTo(Permission::findOrCreate('ncr.view'));
        $report = NcrReport::create([
            'ncr_no' => 'NCR-NOTIFICATION-001', 'report_date' => now()->toDateString(),
            'found_date' => now()->toDateString(), 'reporter_id' => $user->id,
            'reporter_department_id' => $department->id, 'problem_description' => 'Test',
            'current_status' => 'INITIAL_REVIEW', 'version_no' => 1,
            'defect_quantity' => 1, 'total_quantity' => 10,
            'created_by' => $user->id, 'updated_by' => $user->id,
        ]);
        $notification = NcrNotification::create([
            'user_id' => $user->id, 'ncr_report_id' => $report->id,
            'notification_type' => 'SUBMIT', 'title' => "NCR {$report->ncr_no} ต้องดำเนินการ",
            'message' => 'สถานะเปลี่ยนเป็น INITIAL_REVIEW', 'channel' => 'IN_APP',
            'is_read' => false, 'created_at' => now(),
        ]);
        $report->update(['current_status' => 'CLOSED']);

        $this->actingAs($user)->get(route('notifications.index'))->assertOk()
            ->assertSee('แจ้งเตือน '.$report->ncr_no)
            ->assertDontSee("NCR {$report->ncr_no} ต้องดำเนินการ")
            ->assertSee('สถานะปัจจุบัน')
            ->assertSee(config('ncr.status_labels.CLOSED'))
            ->assertSee('เหตุการณ์เมื่อแจ้งเตือน')
            ->assertSee('สถานะเปลี่ยนเป็น '.config('ncr.status_labels.INITIAL_REVIEW'))
            ->assertSee('data-notification-badge', false);
        $this->assertSame('สถานะเปลี่ยนเป็น INITIAL_REVIEW', $notification->fresh()->message);
    }

    public function test_listener_writes_thai_event_and_status_message(): void
    {
        $department = Department::create(['code' => 'QA', 'name_th' => 'QA', 'is_active' => true]);
        $user = User::factory()->create(['department_id' => $department->id]);
        $user->givePermissionTo(Permission::findOrCreate('ncr.disposition.approve'));
        $report = NcrReport::create([
            'ncr_no' => 'NCR-NOTIFICATION-002', 'report_date' => now()->toDateString(),
            'found_date' => now()->toDateString(), 'reporter_id' => $user->id,
            'reporter_department_id' => $department->id, 'problem_description' => 'Test',
            'current_status' => 'PENDING_MANAGER_APPROVAL', 'version_no' => 1,
            'defect_quantity' => 1, 'total_quantity' => 10,
            'current_owner_department_id' => $department->id,
            'created_by' => $user->id, 'updated_by' => $user->id,
        ]);

        event(new \App\Events\NcrWorkflowActivity($report, 'SUBMIT_DISPOSITION'));

        $message = NcrNotification::where('user_id', $user->id)->value('message');
        $this->assertStringContainsString(config('ncr.history_action_labels.SUBMIT_DISPOSITION'), $message);
        $this->assertStringContainsString(config('ncr.status_labels.PENDING_MANAGER_APPROVAL'), $message);
        $this->assertStringNotContainsString('PENDING_MANAGER_APPROVAL', $message);
    }

    public function test_legacy_raw_status_message_is_translated_for_display(): void
    {
        $n = new NcrNotification(['message' => 'สถานะเปลี่ยนเป็น CLOSED']);
        $this->assertSame('สถานะเปลี่ยนเป็น '.config('ncr.status_labels.CLOSED'), $n->display_message);
    }

    public function test_actor_is_not_notified_about_their_own_action_but_colleagues_are(): void
    {
        $department = Department::create(['code' => 'QA', 'name_th' => 'QA', 'is_active' => true]);
        $actor = User::factory()->create(['department_id' => $department->id]);
        $colleague = User::factory()->create(['department_id' => $department->id]);
        $colleague->givePermissionTo(Permission::findOrCreate('ncr.disposition.approve'));
        $report = NcrReport::create([
            'ncr_no' => 'NCR-NOTIFICATION-003', 'report_date' => now()->toDateString(),
            'found_date' => now()->toDateString(), 'reporter_id' => $actor->id,
            'reporter_department_id' => $department->id, 'problem_description' => 'Test',
            'current_status' => 'PENDING_MANAGER_APPROVAL', 'version_no' => 1,
            'defect_quantity' => 1, 'total_quantity' => 10,
            'current_owner_user_id' => $actor->id, 'current_owner_department_id' => $department->id,
            'created_by' => $actor->id, 'updated_by' => $actor->id,
        ]);

        $this->actingAs($actor);
        event(new \App\Events\NcrWorkflowActivity($report, 'SUBMIT_DISPOSITION'));

        $this->assertSame(0, NcrNotification::where('user_id', $actor->id)->count());
        $this->assertSame(1, NcrNotification::where('user_id', $colleague->id)->count());
    }

    public function test_closing_marks_earlier_alerts_read_keeps_close_notice_unread_and_dims_settled_rows(): void
    {
        $department = Department::create(['code' => 'QA', 'name_th' => 'QA', 'is_active' => true]);
        $user = User::factory()->create(['department_id' => $department->id]);
        $user->givePermissionTo(Permission::findOrCreate('ncr.view'));
        $report = NcrReport::create([
            'ncr_no' => 'NCR-NOTIFICATION-004', 'report_date' => now()->toDateString(),
            'found_date' => now()->toDateString(), 'reporter_id' => $user->id,
            'reporter_department_id' => $department->id, 'problem_description' => 'Test',
            'current_status' => 'ACTION_IN_PROGRESS', 'version_no' => 1,
            'defect_quantity' => 1, 'total_quantity' => 10,
            'current_owner_department_id' => $department->id,
            'created_by' => $user->id, 'updated_by' => $user->id,
        ]);
        $old = NcrNotification::create([
            'user_id' => $user->id, 'ncr_report_id' => $report->id, 'notification_type' => 'SUBMIT',
            'title' => 't', 'message' => 'm', 'channel' => 'IN_APP', 'is_read' => false, 'created_at' => now(),
        ]);

        $report->update(['current_status' => 'CLOSED']);
        event(new \App\Events\NcrWorkflowActivity($report, 'CLOSE_NCR'));

        $this->assertTrue($old->fresh()->is_read);
        $this->assertSame(1, NcrNotification::where('user_id', $user->id)->where('is_read', false)->count());
        $this->actingAs($user)->get(route('notifications.index'))->assertOk()
            ->assertSee('data-notification-settled', false)
            ->assertSee('NCR ปิดแล้ว ไม่ต้องดำเนินการเพิ่ม');
    }

    public function test_department_members_without_the_acting_permission_are_not_notified(): void
    {
        $department = Department::create(['code' => 'QA', 'name_th' => 'QA', 'is_active' => true]);
        $approver = User::factory()->create(['department_id' => $department->id]);
        $approver->givePermissionTo(Permission::findOrCreate('ncr.disposition.approve'));
        $bystander = User::factory()->create(['department_id' => $department->id]);
        $bystander->givePermissionTo(Permission::findOrCreate('ncr.view'));
        $assigned = User::factory()->create(['department_id' => null]);
        $report = NcrReport::create([
            'ncr_no' => 'NCR-NOTIFICATION-005', 'report_date' => now()->toDateString(),
            'found_date' => now()->toDateString(), 'reporter_id' => $bystander->id,
            'reporter_department_id' => $department->id, 'problem_description' => 'Test',
            'current_status' => 'PENDING_MANAGER_APPROVAL', 'version_no' => 1,
            'defect_quantity' => 1, 'total_quantity' => 10,
            'current_owner_user_id' => $assigned->id, 'current_owner_department_id' => $department->id,
            'created_by' => $bystander->id, 'updated_by' => $bystander->id,
        ]);

        event(new \App\Events\NcrWorkflowActivity($report, 'SUBMIT_DISPOSITION'));

        $this->assertSame(1, NcrNotification::where('user_id', $approver->id)->count());
        $this->assertSame(0, NcrNotification::where('user_id', $bystander->id)->count());
        $this->assertSame(1, NcrNotification::where('user_id', $assigned->id)->count(), 'explicit owner is always notified');

        $report->update(['current_status' => 'CLOSED']);
        event(new \App\Events\NcrWorkflowActivity($report, 'CLOSE_NCR'));
        $this->assertSame(1, NcrNotification::where('user_id', $bystander->id)->count(), 'closed notice reaches the whole department');
    }
}
