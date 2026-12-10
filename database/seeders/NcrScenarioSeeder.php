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
 * Runs every NCR workflow case (same cases as NcrFullSystemTest) through the
 * real workflow service with the designated account for each role (active\n * users in active departments only), and
 * keeps the data for manual inspection. Problem descriptions start with
 * [SCENARIO-TEST]. Idempotent; local/testing only.
 *
 * php artisan db:seed --class=NcrScenarioSeeder
 */
class NcrScenarioSeeder extends Seeder
{
    private const MARKER = '[SCENARIO-TEST-ROLES]';
    /** Designated actor per approval role: email => permission that must be present. */
    private const ACTORS = [
        'reviewer' => ['qa.supervisor01@mock.vertexpl.local', 'ncr.review'],
        'manager' => ['deputy.managing.director01@mock.vertexpl.local', 'ncr.disposition.approve'],
        'destroyer' => ['plant.manager01@mock.vertexpl.local', 'ncr.destruction.approve'],
        'verifier' => ['qa.supervisor02@mock.vertexpl.local', 'ncr.action.verify'],
        'qa' => ['qa.supervisor01@mock.vertexpl.local', 'ncr.close'],
    ];

    private const CASES = [
        'happy' => ['happy path + NEED_MORE_TIME', 'she.member', 'PUR'],
        'correction' => ['return for correction', 'pur.member', 'HRD'],
        'dispositionRejected' => ['disposition rejected and revised', 'hrd.member', 'IT'],
        'planRejected' => ['corrective action plan rejected', 'it.member', 'ACC'],
        'scrap' => ['SCRAP destruction rejected then approved', 'acc.member', 'QA'],
        'verificationFailed' => ['verification failed then rework', 'qa.member', 'PROD'],
        'qaNotEffective' => ['QA not effective then rework', 'prod.member', 'LOG'],
        'qaReturn' => ['QA returns for rework directly', 'log.member', 'RND'],
        'scrapRework' => ['SCRAP rework needs destruction approval again', 'rnd.head', 'ENG'],
    ];

    private NcrWorkflowService $workflow;
    /** @var array<string, User> */
    private array $actors = [];

    public function run(NcrWorkflowService $workflow): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command->warn('ข้าม NcrScenarioSeeder: ใช้เฉพาะ local/testing');

            return;
        }

        $this->workflow = $workflow;
        foreach (self::ACTORS as $key => [$email, $permission]) {
            $user = $this->activeUser($email);
            if (! $user->can($permission)) {
                throw new RuntimeException("{$email} ไม่มีสิทธิ์ {$permission}");
            }
            $this->actors[$key] = $user;
        }

        foreach (self::CASES as $case => [$label, $reporterKey, $departmentCode]) {
            $description = self::MARKER." {$label}";
            if (NcrReport::where('problem_description', $description)->exists()) {
                $this->command->line("{$label}: มีข้อมูลแล้ว ข้าม");
                continue;
            }

            $department = Department::where('code', $departmentCode)->where('is_active', true)->firstOrFail();
            $reporter = $this->activeUser("{$reporterKey}@mock.vertexpl.local");
            $head = $this->activeUser(strtolower($departmentCode).'.head@mock.vertexpl.local');
            $scrap = in_array($case, ['scrap', 'scrapRework'], true);

            $r = $this->workflow->createDraft([
                'report_date' => now()->toDateString(),
                'found_date' => now()->toDateString(),
                'problem_type_id' => ProblemType::where('code', 'FINISHED_GOODS')->value('id'),
                'severity_level_id' => SeverityLevel::where('code', 'MEDIUM')->value('id'),
                'related_department_id' => $reporter->department_id,
                'customer_id' => Customer::where('is_active', true)->value('id'),
                'problem_description' => $description,
            ], $reporter, [[
                'product_id' => Product::where('is_active', true)->value('id'),
                'product_name' => Product::where('is_active', true)->value('name_th'),
                'defect_quantity' => 1,
                'total_quantity' => 10,
                'unit_name' => 'PCS',
            ]]);
            $r = $this->workflow->submit($r, $reporter, $r->version_no);

            if ($case === 'correction') {
                $r = $this->workflow->initialReview($r, $this->actors['reviewer'], $r->version_no, ['review_result' => 'INCOMPLETE', 'completeness_note' => 'ข้อมูลไม่ครบ กรุณาแก้ไข']);
                $r = $this->workflow->submit($r->fresh(), $reporter, $r->fresh()->version_no);
            }

            $disposition = ['disposition_type_id' => DispositionType::where('code', $scrap ? 'SCRAP' : 'REWORK')->value('id'), 'disposition_detail' => $scrap ? 'เสนอทำลาย' : 'แก้ไขงาน', 'responsible_department_id' => $department->id];
            $r = $this->workflow->initialReview($r->fresh(), $this->actors['reviewer'], $r->fresh()->version_no, ['review_result' => 'COMPLETE', 'completeness_note' => 'ข้อมูลครบถ้วน'] + $disposition);

            if ($case === 'dispositionRejected') {
                $r = $this->workflow->managerDecision($r->fresh(), $this->actors['manager'], $r->fresh()->version_no, 'REJECTED', 'ขอให้ปรับ Disposition');
                $r = $this->workflow->submitDispositionRevision($r->fresh(), $this->actors['reviewer'], $r->fresh()->version_no, array_merge($disposition, ['disposition_detail' => 'Disposition ฉบับแก้ไข']));
            }

            $r = $this->workflow->managerDecision($r->fresh(), $this->actors['manager'], $r->fresh()->version_no, 'APPROVED', 'อนุมัติ Disposition');
            $plan = $this->plan($department, $head);
            $r = $r->fresh();
            $this->workflow->createCorrectiveAction($r, $head, $plan, $r->version_no);
            $r = $this->submitPlan($r, $head);

            if ($case === 'planRejected') {
                $r = $this->workflow->correctiveActionDecision($r, $head, $r->version_no, 'REJECTED', 'แผนยังไม่ครบ');
                $r = $this->submitPlan($r, $head);
            }

            $r = $this->workflow->correctiveActionDecision($r->fresh(), $head, $r->fresh()->version_no, 'APPROVED', 'อนุมัติแผน');

            if ($scrap) {
                if ($case === 'scrap') {
                    $r = $this->workflow->destructionDecision($r->fresh(), $this->actors['destroyer'], $r->fresh()->version_no, 'REJECTED', 'ยังไม่อนุมัติทำลาย');
                    $r = $this->submitPlan($r, $head);
                    $r = $this->workflow->correctiveActionDecision($r->fresh(), $head, $r->fresh()->version_no, 'APPROVED', 'อนุมัติแผนอีกครั้ง');
                }
                $r = $this->workflow->destructionDecision($r->fresh(), $this->actors['destroyer'], $r->fresh()->version_no, 'APPROVED', 'อนุมัติทำลาย');
            }

            $r = $this->completeAndSubmit($r, $head, $plan);

            if (in_array($case, ['verificationFailed', 'scrapRework'], true)) {
                $r = $this->workflow->verifyActions($r->fresh(), $this->actors['verifier'], $r->fresh()->version_no, ['result' => 'FAILED', 'verification_detail' => 'หลักฐานไม่ครบ']);
                $r = $this->rework($r, $head, $plan, $scrap);
            }

            $r = $this->workflow->verifyActions($r->fresh(), $this->actors['verifier'], $r->fresh()->version_no, ['result' => 'PASSED', 'verification_detail' => 'ตรวจหลักฐานแล้วผ่าน']);

            if ($case === 'happy') {
                $this->followup($r, 'NEED_MORE_TIME');
            }
            if ($case === 'qaNotEffective') {
                $this->followup($r, 'NOT_EFFECTIVE');
                $r = $this->rework($r, $head, $plan, $scrap);
                $r = $this->workflow->verifyActions($r->fresh(), $this->actors['verifier'], $r->fresh()->version_no, ['result' => 'PASSED', 'verification_detail' => 'ตรวจรอบใหม่ผ่าน']);
            }
            if ($case === 'qaReturn') {
                $r = $this->workflow->returnForReworkFromQa($r->fresh(), $this->actors['qa'], $r->fresh()->version_no, 'QA ส่งกลับ');
                $r = $this->rework($r, $head, $plan, $scrap);
                $r = $this->workflow->verifyActions($r->fresh(), $this->actors['verifier'], $r->fresh()->version_no, ['result' => 'PASSED', 'verification_detail' => 'ตรวจรอบใหม่ผ่าน']);
            }

            $this->followup($r, 'EFFECTIVE');
            $r->refresh();
            $this->command->info("{$label}: {$r->ncr_no} -> {$r->current_status}");
        }
    }

    private function submitPlan(NcrReport $r, User $head): NcrReport
    {
        $r->refresh();

        return $this->workflow->submitCorrectiveActionsForApproval($r, $head, $r->version_no);
    }

    private function completeAndSubmit(NcrReport $r, User $head, array $plan): NcrReport
    {
        $r->refresh();
        $action = $r->correctiveActions()->where('corrective_action_cycle_id', $r->current_corrective_action_cycle_id)->firstOrFail();
        $this->workflow->updateCorrectiveAction($r, $action, $head, array_merge($plan, ['action_status' => 'COMPLETED', 'completed_date' => now()->toDateString(), 'completion_note' => 'ดำเนินการเสร็จ']), $r->version_no);
        $r->refresh();

        return $this->workflow->submitActionsForVerification($r, $head, $r->version_no);
    }

    private function rework(NcrReport $r, User $head, array $plan, bool $scrap): NcrReport
    {
        $r = $this->workflow->startRework($r->fresh(), $head, $r->fresh()->version_no);
        $r = $this->submitPlan($r, $head);
        $r = $this->workflow->correctiveActionDecision($r->fresh(), $head, $r->fresh()->version_no, 'APPROVED', 'อนุมัติแผนรอบใหม่');
        if ($scrap) {
            $r = $this->workflow->destructionDecision($r->fresh(), $this->actors['destroyer'], $r->fresh()->version_no, 'APPROVED', 'อนุมัติทำลายรอบใหม่');
        }

        return $this->completeAndSubmit($r, $head, $plan);
    }

    private function followup(NcrReport $r, string $result): void
    {
        $r->refresh();
        $this->workflow->saveQaFollowup($r, $this->actors['qa'], $r->version_no, [
            'followup_date' => now()->toDateString(),
            'effectiveness_result' => $result,
            'followup_detail' => 'ติดตามผล',
            'return_reason' => $result === 'NOT_EFFECTIVE' ? 'ยังไม่ได้ผล' : null,
            'next_followup_date' => $result === 'NEED_MORE_TIME' ? now()->addDays(7)->toDateString() : null,
        ]);
    }

    private function plan(Department $department, User $head): array
    {
        return [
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
    }

    private function activeUser(string $email): User
    {
        $user = User::where('email', $email)->where('is_active', true)->first();
        if (! $user || ! Department::whereKey($user->department_id)->where('is_active', true)->exists()) {
            throw new RuntimeException("{$email} ไม่ active หรืออยู่ในแผนกที่ปิดใช้งาน");
        }

        return $user;
    }
}
