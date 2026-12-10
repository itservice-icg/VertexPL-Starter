<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Department;
use App\Models\DispositionType;
use App\Models\NcrReport;
use App\Models\ProblemType;
use App\Models\Product;
use App\Models\SeverityLevel;
use App\Models\User;
use App\Services\NcrWorkflowService;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates one NCR per department from DepartmentUsersSeeder and walks it
 * through the real workflow to CLOSED, with that department as the
 * Responsible Department. The data is kept for manual inspection.
 * Idempotent (skips departments that already have their test NCR) and
 * only runs in local/testing environments.
 *
 * php artisan db:seed --class=NcrDepartmentFlowSeeder
 */
class NcrDepartmentFlowSeeder extends Seeder
{
    private const MARKER = '[DEPT-FLOW-TEST]';
    private const DEPARTMENTS = ['SHE', 'PUR', 'HRD', 'IT', 'ACC', 'QA', 'PROD', 'LOG', 'RND', 'ENG', 'LAB'];
    private const QA_EMAIL = 'qa.supervisor01@mock.vertexpl.local';
    private const PLANT_MANAGER_EMAIL = 'deputy.managing.director01@mock.vertexpl.local';

    public function run(NcrWorkflowService $workflow): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command->warn('ข้าม NcrDepartmentFlowSeeder: ใช้เฉพาะ local/testing');

            return;
        }

        $qa = $this->userWith(self::QA_EMAIL, ['ncr.review', 'ncr.action.verify', 'ncr.qa.followup', 'ncr.close']);
        $plantManager = $this->userWith(self::PLANT_MANAGER_EMAIL, ['ncr.disposition.approve']);
        $customer = Customer::query()->where('is_active', true)->firstOrFail();
        $product = Product::query()->where('is_active', true)->firstOrFail();
        $rework = DispositionType::where('code', 'REWORK')->firstOrFail();

        foreach (self::DEPARTMENTS as $code) {
            $department = Department::where('code', $code)->firstOrFail();
            $description = self::MARKER." ทดสอบ workflow แผนก{$department->name_th}";

            if (NcrReport::where('problem_description', $description)->exists()) {
                $this->command->line("{$code}: มีข้อมูลทดสอบแล้ว ข้าม");
                continue;
            }

            $reporter = $this->userWith(strtolower($code).'.member@mock.vertexpl.local', ['ncr.create', 'ncr.submit']);
            $head = $this->userWith(strtolower($code).'.head@mock.vertexpl.local', ['ncr.action.manage']);
            if (! $head->canApproveCorrectiveActionIn($department->id)) {
                throw new RuntimeException("{$head->email} อนุมัติแผนของแผนก {$code} ไม่ได้");
            }

            $report = $workflow->createDraft([
                'report_date' => now()->toDateString(),
                'found_date' => now()->toDateString(),
                'problem_type_id' => ProblemType::where('code', 'FINISHED_GOODS')->value('id'),
                'severity_level_id' => SeverityLevel::where('code', 'MEDIUM')->value('id'),
                'customer_id' => $customer->id,
                'related_department_id' => $department->id,
                'problem_description' => $description,
            ], $reporter, [[
                'product_id' => $product->id,
                'product_name' => $product->name_th,
                'defect_quantity' => 1,
                'total_quantity' => 10,
                'unit_name' => 'PCS',
            ]]);

            $report = $workflow->submit($report, $reporter, $report->version_no);
            $report = $workflow->initialReview($report, $qa, $report->version_no, [
                'review_result' => 'COMPLETE',
                'completeness_note' => 'ข้อมูลครบถ้วน',
                'disposition_type_id' => $rework->id,
                'disposition_detail' => "แก้ไขงานโดยแผนก{$department->name_th}",
                'responsible_department_id' => $department->id,
            ]);
            $report = $workflow->managerDecision($report->fresh(), $plantManager, $report->fresh()->version_no, 'APPROVED', 'อนุมัติ Disposition');

            $report->refresh();
            $plan = [
                'action_type' => 'CORRECTIVE',
                'root_cause_detail' => 'สาเหตุจากกระบวนการ',
                'immediate_correction' => 'แยกสินค้าที่ผิดปกติ',
                'corrective_action_detail' => "แผนก{$department->name_th} ปรับปรุงขั้นตอนการทำงาน",
                'preventive_action_detail' => 'เพิ่มจุดตรวจยืนยัน',
                'responsible_department_id' => $department->id,
                'owner_user_id' => $head->id,
                'start_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'action_status' => 'OPEN',
            ];
            $action = $workflow->createCorrectiveAction($report, $head, $plan, $report->version_no);
            $report = $workflow->submitCorrectiveActionsForApproval($report->fresh(), $head, $report->fresh()->version_no);
            $report = $workflow->correctiveActionDecision($report, $head, $report->version_no, 'APPROVED', 'หัวหน้าแผนกอนุมัติแผน');

            $report->refresh();
            $workflow->updateCorrectiveAction($report, $action, $head, array_merge($plan, [
                'action_status' => 'COMPLETED',
                'completed_date' => now()->toDateString(),
                'completion_note' => "แผนก{$department->name_th} ดำเนินการเสร็จ",
            ]), $report->version_no);
            $report = $workflow->submitActionsForVerification($report->fresh(), $head, $report->fresh()->version_no);
            $report = $workflow->verifyActions($report, $qa, $report->version_no, ['result' => 'PASSED', 'verification_detail' => 'ตรวจหลักฐานแล้วผ่าน']);
            $workflow->saveQaFollowup($report, $qa, $report->version_no, [
                'followup_date' => now()->toDateString(),
                'effectiveness_result' => 'EFFECTIVE',
                'followup_detail' => 'ติดตามแล้วได้ผล',
            ]);

            $report->refresh();
            $this->command->info("{$code}: {$report->ncr_no} -> {$report->current_status}");
        }
    }

    private function userWith(string $email, array $permissions): User
    {
        $user = User::where('email', $email)->where('is_active', true)->firstOrFail();
        foreach ($permissions as $permission) {
            if (! $user->can($permission)) {
                throw new RuntimeException("{$email} ไม่มีสิทธิ์ {$permission}");
            }
        }

        return $user;
    }
}
