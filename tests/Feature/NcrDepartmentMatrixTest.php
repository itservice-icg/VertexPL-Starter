<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Department;
use App\Models\DispositionType;
use App\Models\NcrReport;
use App\Models\ProblemType;
use App\Models\Product;
use App\Models\SeverityLevel;
use App\Models\User;
use Database\Seeders\NcrFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Runs the full NCR workflow once per department in docs/แผนก.md, with that
 * department as the Responsible Department, and checks department-scoped
 * permissions and visibility at each step.
 */
class NcrDepartmentMatrixTest extends TestCase
{
    use RefreshDatabase;

    public static function departments(): array
    {
        return [
            'SHE' => ['SHE', 'ความปลอดภัยและสิ่งแวดล้อม'],
            'PUR' => ['PUR', 'จัดซื้อโรงงาน'],
            'HRD' => ['HRD', 'ทรัพยากร-พัฒนาบุคลากร'],
            'IT' => ['IT', 'เทคโนโลยีสารสนเทศ'],
            'ACC' => ['ACC', 'บัญชี'],
            'QA' => ['QA', 'ประกันคุณภาพ'],
            'PROD' => ['PROD', 'ผลิต'],
            'LOG' => ['LOG', 'โลจิสติกส์'],
            'RND' => ['RND', 'วิจัยและพัฒนา'],
            'ENG' => ['ENG', 'วิศวกรรม'],
            'LAB' => ['LAB', 'ห้องปฏิบัติการ'],
        ];
    }

    /**
     * @dataProvider departments
     */
    public function test_department_can_own_full_ncr_flow_and_permissions_are_department_scoped(string $code, string $name): void
    {
        $this->seed(NcrFoundationSeeder::class);

        $department = Department::create(['code' => $code, 'name_th' => $name, 'is_active' => true]);
        $other = Department::create(['code' => 'OTHER-'.$code, 'name_th' => 'แผนกอื่น', 'is_active' => true]);
        $qaDepartment = Department::create(['code' => 'QA-CENTRAL', 'name_th' => 'QA กลาง', 'is_active' => true]);
        $management = Department::create(['code' => 'MGMT', 'name_th' => 'ผู้บริหาร', 'is_active' => true]);

        $reporter = $this->user($department, 'MEMBER', ['NCR Reporter']);
        $head = $this->user($department, 'DEPARTMENT_HEAD', ['NCR Reporter', 'Responsible Department']);
        $member = $this->user($department, 'MEMBER', ['NCR Reporter']);
        $otherHead = $this->user($other, 'DEPARTMENT_HEAD', ['NCR Reporter', 'Responsible Department']);
        $otherMember = $this->user($other, 'MEMBER', ['NCR Reporter']);
        $qa = $this->user($qaDepartment, 'MEMBER', ['QA']);
        $plantManager = $this->user($management, 'MEMBER', ['Plant Manager']);

        // 1. Reporter creates and submits.
        $this->actingAs($reporter)->post(route('ncr.store'), $this->reportPayload($name))->assertSessionHasNoErrors()->assertRedirect();
        $report = NcrReport::query()->latest('id')->firstOrFail();
        $this->assertSame($department->id, (int) $report->reporter_department_id);
        $this->assertSame('DRAFT', $report->current_status);
        $this->assertDenied($this->actingAs($otherMember)->post(route('ncr.submit', $report), ['version_no' => $report->version_no]));
        $this->actingAs($reporter)->post(route('ncr.submit', $report), ['version_no' => $report->version_no])->assertRedirect();
        $this->assertSame('INITIAL_REVIEW', $report->fresh()->current_status);

        // 2. Reporter-only users cannot review; QA reviews and assigns this department.
        $report->refresh();
        $reviewPayload = [
            'version_no' => $report->version_no,
            'review_result' => 'COMPLETE',
            'disposition_type_id' => DispositionType::where('code', 'REWORK')->value('id'),
            'disposition_detail' => "แก้ไขงานโดยแผนก{$name}",
            'responsible_department_id' => $department->id,
        ];
        $this->assertDenied($this->actingAs($head)->post(route('ncr.initial-review', $report), $reviewPayload));
        $this->actingAs($qa)->post(route('ncr.initial-review', $report), $reviewPayload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('PENDING_MANAGER_APPROVAL', $report->fresh()->current_status);

        // 3. Only Plant Manager approves disposition.
        $report->refresh();
        $decision = ['version_no' => $report->version_no, 'decision' => 'APPROVED'];
        $this->assertDenied($this->actingAs($head)->post(route('ncr.manager-decision', $report), $decision));
        $this->actingAs($plantManager)->post(route('ncr.manager-decision', $report), $decision)->assertRedirect();
        $report->refresh();
        $this->assertSame('DISPOSITION_APPROVED', $report->current_status);
        $this->assertSame($department->id, (int) $report->current_owner_department_id);

        // 4. Another department's head cannot create the plan; this department's head can.
        $this->assertDenied($this->actingAs($otherHead)->post(route('ncr.corrective-actions.store', $report), $this->actionPayload($report, $department, $head)));
        $this->assertSame(0, $report->correctiveActions()->count());
        $this->actingAs($head)->post(route('ncr.corrective-actions.store', $report), $this->actionPayload($report, $department, $head))->assertSessionHasNoErrors()->assertRedirect();
        $report->refresh();
        $this->actingAs($head)->post(route('ncr.corrective-actions.submit-approval', $report), ['version_no' => $report->version_no])->assertRedirect();

        // 5. Plan approval belongs to this department's head only.
        $report->refresh();
        $approve = ['version_no' => $report->version_no, 'decision' => 'APPROVED'];
        $this->assertDenied($this->actingAs($member)->post(route('ncr.corrective-actions.decision', $report), $approve));
        $this->assertDenied($this->actingAs($otherHead)->post(route('ncr.corrective-actions.decision', $report), $approve));
        $this->actingAs($head)->post(route('ncr.corrective-actions.decision', $report), $approve)->assertRedirect();
        $report->refresh();
        $this->assertSame('ACTION_IN_PROGRESS', $report->current_status);

        // 6. Visibility: this department sees it, an unrelated department does not.
        $this->actingAs($head)->get(route('ncr.show', $report))->assertOk();
        $this->actingAs($member)->get(route('ncr.show', $report))->assertOk();
        $this->assertDenied($this->actingAs($otherMember)->get(route('ncr.show', $report)));
        $this->actingAs($otherMember)->get(route('ncr.index'))->assertOk()->assertDontSee($report->ncr_no);

        // 7. Execute and submit for verification.
        $action = $report->correctiveActions()->firstOrFail();
        $this->actingAs($head)->put(route('ncr.corrective-actions.update', [$report, $action]), array_merge(
            $this->actionPayload($report, $department, $head),
            ['action_status' => 'COMPLETED', 'completed_date' => now()->toDateString(), 'completion_note' => "แผนก{$name} ดำเนินการเสร็จ"]
        ))->assertSessionHasNoErrors()->assertRedirect();
        $report->refresh();
        $this->assertDenied($this->actingAs($otherHead)->post(route('ncr.corrective-actions.submit', $report), ['version_no' => $report->version_no]));
        $this->actingAs($head)->post(route('ncr.corrective-actions.submit', $report), ['version_no' => $report->version_no])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('PENDING_ACTION_VERIFICATION', $report->fresh()->current_status);

        // 8. QA verifies and closes; department users cannot.
        $report->refresh();
        $verify = ['version_no' => $report->version_no, 'result' => 'PASSED', 'verification_detail' => 'ตรวจหลักฐานแล้วผ่าน'];
        $this->assertDenied($this->actingAs($head)->post(route('ncr.corrective-actions.verify', $report), $verify));
        $this->actingAs($qa)->post(route('ncr.corrective-actions.verify', $report), $verify)->assertRedirect();
        $report->refresh();
        $this->assertSame('QA_VERIFIED', $report->current_status);

        $followup = ['version_no' => $report->version_no, 'followup_date' => now()->toDateString(), 'effectiveness_result' => 'EFFECTIVE', 'checklist_confirmed' => '1'];
        $this->assertDenied($this->actingAs($head)->post(route('ncr.qa-followup.store', $report), $followup));
        $this->actingAs($qa)->post(route('ncr.qa-followup.store', $report), $followup)->assertRedirect();
        $report->refresh();
        $this->assertSame('CLOSED', $report->current_status);

        // 9. After closing, this department still sees it; the unrelated department does not.
        $this->actingAs($head)->get(route('ncr.show', $report))->assertOk();
        $this->assertDenied($this->actingAs($otherMember)->get(route('ncr.show', $report)));
    }

    public function test_found_department_is_required_when_saving_ncr(): void
    {
        $this->seed(NcrFoundationSeeder::class);
        $department = Department::create(['code' => 'REQ', 'name_th' => 'ทดสอบช่องบังคับ', 'is_active' => true]);
        $reporter = $this->user($department, 'MEMBER', ['NCR Reporter']);
        $payload = $this->reportPayload($department->name_th);
        unset($payload['related_department_id']);

        $this->actingAs($reporter)->post(route('ncr.store'), $payload)
            ->assertSessionHasErrors(['related_department_id' => 'กรุณาเลือกหน่วยงานที่พบปัญหา']);
        $this->assertSame(0, NcrReport::count());
    }

    private function assertDenied(\Illuminate\Testing\TestResponse $response): void
    {
        $this->assertContains($response->status(), [403, 404], 'Expected the request to be denied.');
    }

    private function user(Department $department, string $departmentRole, array $roles): User
    {
        $user = User::factory()->create(['department_id' => $department->id, 'department_role' => $departmentRole, 'is_active' => true]);
        $user->syncRoles($roles);

        return $user;
    }

    private function reportPayload(string $departmentName): array
    {
        $customer = Customer::firstOrCreate(['code' => 'MATRIX-C'], ['name_th' => 'ลูกค้าทดสอบ', 'is_active' => true]);
        $product = Product::firstOrCreate(['code' => 'MATRIX-P'], ['name_th' => 'สินค้าทดสอบ', 'is_active' => true]);

        return [
            'report_date' => now()->format('Y-m-d'),
            'found_date' => now()->format('Y-m-d'),
            'related_department_id' => \App\Models\Department::query()->value('id'), 'problem_type_id' => ProblemType::where('code', 'FINISHED_GOODS')->value('id'),
            'severity_level_id' => SeverityLevel::where('code', 'MEDIUM')->value('id'),
            'customer_id' => $customer->id,
            'problem_description' => "ทดสอบสิทธิ์แผนก{$departmentName}",
            'items' => [[
                'product_id' => $product->id,
                'product_name' => $product->name_th,
                'defect_quantity' => 1,
                'total_quantity' => 10,
                'unit_name' => 'PCS',
            ]],
        ];
    }

    private function actionPayload(NcrReport $report, Department $department, User $owner): array
    {
        return [
            'version_no' => $report->version_no,
            'action_type' => 'CORRECTIVE',
            'root_cause_detail' => 'สาเหตุจากกระบวนการ',
            'immediate_correction' => 'แยกสินค้าที่ผิดปกติ',
            'corrective_action_detail' => 'ปรับปรุงขั้นตอนการทำงาน',
            'preventive_action_detail' => 'เพิ่มจุดตรวจยืนยัน',
            'responsible_department_id' => $department->id,
            'owner_user_id' => $owner->id,
            'assignee_ids' => [$owner->id],
            'start_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'progress_percent' => 0,
            'action_status' => 'OPEN',
        ];
    }
}
