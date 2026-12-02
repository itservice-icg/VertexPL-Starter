<?php

namespace App\Support;

use App\Models\NcrReport;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Builds the display state of the NCR workspace page (ncr.show):
 * stepper position, "current action" panel, next-action link and which
 * stages are visible. Pure presentation — state changes stay in NcrWorkflowService.
 *
 * Expects the report relations loaded by NcrReportController::show().
 */
class NcrWorkspacePresenter
{
    /** Main path shown in the stepper. */
    public const FLOW_STEPS = [
        'DRAFT', 'INITIAL_REVIEW', 'PENDING_MANAGER_APPROVAL', 'DISPOSITION_APPROVED',
        'ACTION_IN_PROGRESS', 'PENDING_ACTION_VERIFICATION', 'QA_VERIFIED', 'CLOSED',
    ];

    /** Return / sub-states and the main-path step they sit on. */
    public const TRACKER_STATUS = [
        'RETURNED_FOR_CORRECTION' => 'DRAFT',
        'RETURNED_FOR_DISPOSITION_REVISION' => 'INITIAL_REVIEW',
        'PENDING_DESTRUCTION_APPROVAL' => 'ACTION_IN_PROGRESS',
        'RETURNED_FOR_REWORK' => 'ACTION_IN_PROGRESS',
    ];

    private const RETURN_STATUSES = ['RETURNED_FOR_CORRECTION', 'RETURNED_FOR_DISPOSITION_REVISION', 'RETURNED_FOR_REWORK'];

    private const STAGE_THREE_STATUSES = [
        'DISPOSITION_APPROVED', 'PENDING_DESTRUCTION_APPROVAL', 'ACTION_IN_PROGRESS',
        'PENDING_ACTION_VERIFICATION', 'RETURNED_FOR_REWORK', 'QA_VERIFIED', 'CLOSED',
    ];

    private const STAGE_FOUR_STATUSES = ['PENDING_ACTION_VERIFICATION', 'RETURNED_FOR_REWORK', 'QA_VERIFIED', 'CLOSED'];

    private const STAGE_FIVE_STATUSES = ['QA_VERIFIED', 'CLOSED'];

    /** Owner role shown when the viewer cannot act on the current step. */
    private const WAITING_ROLES = [
        'DRAFT' => 'ผู้รายงาน',
        'RETURNED_FOR_CORRECTION' => 'ผู้รายงาน',
        'INITIAL_REVIEW' => 'ผู้ตรวจสอบ Initial Review',
        'PENDING_MANAGER_APPROVAL' => 'ผู้มีสิทธิ์อนุมัติ Disposition',
        'RETURNED_FOR_DISPOSITION_REVISION' => 'ผู้จัดทำ Disposition',
        'PENDING_DESTRUCTION_APPROVAL' => 'ผู้มีสิทธิ์อนุมัติการทำลาย',
        'ACTION_IN_PROGRESS' => 'หน่วยงานผู้รับผิดชอบ Corrective Action',
        'PENDING_ACTION_VERIFICATION' => 'ผู้มีสิทธิ์ตรวจยืนยัน Corrective Action',
        'RETURNED_FOR_REWORK' => 'หน่วยงานผู้รับผิดชอบ Corrective Action',
        'QA_VERIFIED' => 'QA ผู้ติดตามประสิทธิผล',
    ];

    private string $status;

    private Collection $currentCycleActions;

    private bool $actionsAwaitingApproval;

    private bool $isCorrectiveActionResponsible;

    public function __construct(
        private NcrReport $ncr,
        private User $viewer,
        private bool $canEditDraft,
        private bool $canSubmitNcr,
    ) {
        $this->status = (string) $ncr->current_status;
        $this->currentCycleActions = $ncr->correctiveActions
            ->where('corrective_action_cycle_id', $ncr->current_corrective_action_cycle_id);
        $this->actionsAwaitingApproval = $this->currentCycleActions->isNotEmpty()
            && $this->currentCycleActions->every(fn ($action) => $action->action_status === 'PENDING_APPROVAL');

        $responsibleDepartmentId = $ncr->dispositions->first()?->responsible_department_id;
        $this->isCorrectiveActionResponsible = $viewer->can('ncr.action.manage')
            && ($viewer->hasRole('Super Admin') || (int) $viewer->department_id === (int) $responsibleDepartmentId);
    }

    /** Variables consumed by ncr/show.blade.php and its partials. */
    public function toViewData(Collection $dispositionTypes): array
    {
        $flowSteps = $this->flowSteps();
        $trackerStatus = $this->trackerStatus();
        $currentFlowStep = collect($flowSteps)->search(fn ($step) => $step['status'] === $trackerStatus);
        $action = $this->currentAction();

        return [
            'fmDispositionLabels' => config('ncr.disposition_type_labels'),
            'dispositionStatusLabels' => config('ncr.disposition_status_labels'),
            'reviewResultLabels' => config('ncr.initial_review_result_labels'),
            'dispositionTypes' => $this->sortDispositionTypes($dispositionTypes),

            'flowSteps' => $flowSteps,
            'trackerStatus' => $trackerStatus,
            'isReturnedStatus' => Str::startsWith($this->status, 'RETURNED_'),
            'currentFlowStep' => $currentFlowStep === false ? -1 : $currentFlowStep,

            'currentAction' => $action['action'],
            'currentActionRole' => $action['role'],
            'nextAction' => $action['next'],
            'nextActionHref' => $action['href'],
            'currentOwnerLabel' => $this->currentOwnerLabel($action['role']),
            'returnReason' => $this->returnReason(),
            'actionPlanReturnReason' => $this->actionPlanReturnReason(),

            'currentDisposition' => $this->ncr->dispositions->first(),
            'latestInitialReview' => $this->ncr->initialReviews->sortByDesc('review_round')->first(),
            'currentCycleActions' => $this->currentCycleActions,
            // Same department rule for proposing and executing; kept as two names for the partial's readability.
            'isCorrectiveActionProposer' => $this->isCorrectiveActionResponsible,
            'isCorrectiveActionExecutor' => $this->isCorrectiveActionResponsible,

            // Progressive disclosure: completed stages and the current stage only.
            'showStageTwo' => $this->status !== 'DRAFT',
            'showStageThree' => in_array($this->status, self::STAGE_THREE_STATUSES, true),
            'showStageFour' => in_array($this->status, self::STAGE_FOUR_STATUSES, true),
            'showStageFive' => in_array($this->status, self::STAGE_FIVE_STATUSES, true),
            'showDispositionHistory' => $this->ncr->dispositions->isNotEmpty() || $this->status === 'CLOSED',
        ];
    }

    public function flowSteps(): array
    {
        return array_map(
            fn (string $status) => ['status' => $status, 'label' => config('ncr.status_labels.'.$status)],
            self::FLOW_STEPS
        );
    }

    public function trackerStatus(): string
    {
        return self::TRACKER_STATUS[$this->status] ?? $this->status;
    }

    /**
     * The "current action" panel: who acts, what to do, and where the next-action link points.
     *
     * @return array{role: string, action: string, next: string, href: ?string}
     */
    public function currentAction(): array
    {
        $result = $this->statusAction();

        // Reporter (or Super Admin acting for them) working on their own draft takes precedence.
        if ($this->canEditDraft || $this->canSubmitNcr) {
            $result['role'] = (int) $this->ncr->reporter_id === (int) $this->viewer->id
                ? 'ผู้รายงาน / เจ้าของ NCR'
                : 'Super Admin (ดำเนินการแทนเจ้าของ NCR)';
            [$result['action'], $result['next']] = match (true) {
                $this->canEditDraft && $this->canSubmitNcr => ['แก้ไขข้อมูล NCR และส่งตรวจสอบอีกครั้ง', 'เปิดแบบฟอร์มแก้ไข แล้วกดส่งตรวจสอบ'],
                $this->canEditDraft => ['แก้ไขข้อมูล NCR', 'เปิดแบบฟอร์มแก้ไข (ยังไม่มีสิทธิ์ส่งตรวจ)'],
                default => ['ส่ง NCR ตรวจสอบ', 'กดส่งตรวจเพื่อเข้าสู่ Initial Review'],
            };
        }

        if ($this->canEditDraft) {
            $result['href'] = route('ncr.edit', $this->ncr);
        }

        return $result;
    }

    /** @return array{role: string, action: string, next: string, href: ?string} */
    private function statusAction(): array
    {
        $can = fn (string $ability, ...$args) => $this->viewer->can($ability, ...$args);
        $hasDraftDisposition = $this->ncr->dispositions->where('status', 'DRAFT')->isNotEmpty();

        switch ($this->status) {
            case 'INITIAL_REVIEW':
                if (! $hasDraftDisposition) {
                    return $can('ncr.review')
                        ? $this->step('ผู้ตรวจสอบ Initial Review', 'ตรวจสอบและบันทึกผล Initial Review', 'บันทึกผลตรวจสอบและข้อเสนอแนะการจัดการเบื้องต้น', '#initial-review')
                        : $this->step('ผู้ตรวจสอบ Initial Review', 'รอผู้ตรวจสอบบันทึกผล Initial Review', 'ผู้ตรวจสอบบันทึกผลและข้อเสนอแนะการจัดการเบื้องต้น');
                }
                if ($can('ncr.disposition.manage')) {
                    return $this->step('ผู้จัดทำ / ทบทวน Disposition', 'ส่งข้อเสนอแนะการจัดการให้ผู้มีอำนาจพิจารณา', 'ตรวจสอบ Disposition แล้วกดส่งให้ผู้จัดการอนุมัติ', '#disposition-submit');
                }
                break;

            case 'PENDING_MANAGER_APPROVAL':
                if ($can('ncr.disposition.approve')) {
                    return $this->step('ผู้มีสิทธิ์อนุมัติ Disposition', 'พิจารณาอนุมัติ Disposition', 'อนุมัติหรือส่งกลับแก้ไขพร้อมเหตุผล', '#disposition-decision');
                }
                break;

            case 'RETURNED_FOR_DISPOSITION_REVISION':
                if ($can('ncr.disposition.manage')) {
                    return $this->step('ผู้จัดทำ / ทบทวน Disposition', 'ทบทวนและเสนอ Disposition ใหม่', 'สร้าง Revision แล้วส่งให้ผู้มีอำนาจพิจารณา', '#disposition-revision');
                }
                break;

            case 'PENDING_DESTRUCTION_APPROVAL':
                return $this->step('ผู้มีสิทธิ์อนุมัติการทำลาย', 'พิจารณาการทำลาย (SCRAP)', 'บันทึกผลอนุมัติหรือไม่อนุมัติการทำลาย',
                    $can('ncr.destruction.approve') ? '#destruction-decision' : null);

            case 'DISPOSITION_APPROVED':
                return $this->dispositionApprovedAction($can('ncr.corrective-action.approve', $this->ncr));

            case 'ACTION_IN_PROGRESS':
                return $this->step('หน่วยงานผู้รับผิดชอบ Corrective Action', 'ดำเนินการ Corrective Action', 'อัปเดตผลและหลักฐานของ Action ให้ครบ แล้วส่งตรวจยืนยัน',
                    $this->isCorrectiveActionResponsible ? '#corrective-action' : null);

            case 'RETURNED_FOR_REWORK':
                return $this->step('หน่วยงานผู้รับผิดชอบ Corrective Action', 'เริ่ม Rework Corrective Action', 'อ่านเหตุผลที่ส่งกลับ กดเริ่ม Rework แล้วแก้แผน Action รอบใหม่',
                    $this->isCorrectiveActionResponsible ? '#start-corrective-action-rework' : null);

            case 'PENDING_ACTION_VERIFICATION':
                if ($can('ncr.action.verify')) {
                    return $this->step('ผู้มีสิทธิ์ตรวจยืนยัน Corrective Action', 'ตรวจยืนยันผลและหลักฐาน Corrective Action', 'บันทึกผลผ่านเพื่อส่งต่อ QA หรือไม่ผ่านพร้อมระบุสิ่งที่ต้องแก้', '#action-verification');
                }
                break;

            case 'QA_VERIFIED':
                if ($can('ncr.qa.followup')) {
                    return $this->step('QA ผู้ติดตามประสิทธิผล', 'ประเมินว่า Corrective Action ได้ผลหรือไม่', 'มีประสิทธิผล: ปิด NCR · ยังไม่ได้ผล: ส่งกลับ Rework · ต้องติดตามต่อ: นัดวันติดตาม', '#qa-followup-form');
                }
                break;

            case 'CLOSED':
                return $this->step('ผู้รับผิดชอบตามขั้นตอน', 'ไม่มีงานที่ต้องดำเนินการ', 'ดูประวัติและเอกสารประกอบ', '#ncr-details');
        }

        // Viewer cannot act on this step: show who is expected to.
        return $this->step(
            self::WAITING_ROLES[$this->status] ?? 'ผู้รับผิดชอบตามขั้นตอน',
            'รอผู้รับผิดชอบดำเนินการ',
            'ขั้นตอนถัดไปจะเริ่มเมื่อผู้รับผิดชอบปัจจุบันบันทึกผล'
        );
    }

    private function dispositionApprovedAction(bool $canApprovePlan): array
    {
        if ($this->actionsAwaitingApproval) {
            return $canApprovePlan
                ? $this->step('หัวหน้าแผนกผู้รับผิดชอบ', 'พิจารณาแผน Corrective Action', 'อนุมัติแผนเพื่อเริ่มงาน หรือส่งกลับพร้อมเหตุผลให้แก้ไข', '#corrective-action')
                : $this->step('หัวหน้าแผนกผู้รับผิดชอบ', 'รออนุมัติแผน Corrective Action', 'หัวหน้าแผนกผู้รับผิดชอบพิจารณาแผน; หากอนุมัติ หน่วยงานจะเริ่มดำเนินการ');
        }

        if (! $this->isCorrectiveActionResponsible) {
            return $this->step('หน่วยงานรับผิดชอบ Corrective Action', 'รอหน่วยงานรับผิดชอบจัดทำ Corrective Action', 'หน่วยงานรับผิดชอบจัดทำ Corrective Action และระบุผู้รับผิดชอบ');
        }

        if ($this->currentCycleActions->contains(fn ($action) => $action->action_status === 'REJECTED')) {
            return $this->step('หน่วยงานรับผิดชอบ Corrective Action', 'แก้ไข Corrective Action ตามเหตุผลที่ส่งกลับ', 'เปิด Action ที่ถูกส่งกลับ แก้ไขแผน แล้วส่งอนุมัติใหม่', '#corrective-action');
        }

        return $this->step('หน่วยงานรับผิดชอบ', 'เสนอหรือแก้ไข Corrective Action และระยะเวลาดำเนินการ', 'ส่งให้หัวหน้าแผนกผู้รับผิดชอบพิจารณาอนุมัติ', '#corrective-action');
    }

    private function step(string $role, string $action, string $next, ?string $href = null): array
    {
        return compact('role', 'action', 'next', 'href');
    }

    private function currentOwnerLabel(string $role): string
    {
        if ($this->status === 'CLOSED') {
            return 'ไม่มีงานค้าง';
        }
        if ($this->actionsAwaitingApproval) {
            return $role;
        }
        if ((int) $this->ncr->current_owner_user_id === (int) $this->viewer->id) {
            return 'คุณ';
        }

        return $this->ncr->currentOwner?->name
            ?: ($this->ncr->currentOwnerDepartment?->name_th ?: $role);
    }

    private function returnReason(): string
    {
        if (! in_array($this->status, self::RETURN_STATUSES, true)) {
            return '';
        }

        return trim((string) $this->ncr->statusHistory->sortByDesc('id')->first()?->action_note);
    }

    private function actionPlanReturnReason(): string
    {
        if ($this->status !== 'DISPOSITION_APPROVED'
            || ! $this->currentCycleActions->contains(fn ($action) => $action->action_status === 'REJECTED')) {
            return '';
        }

        $approval = $this->ncr->dispositions
            ->flatMap(fn ($disposition) => $disposition->approvals)
            ->filter(fn ($approval) => $approval->approval_stage === 'CORRECTIVE_ACTION_APPROVAL'
                && (int) $approval->corrective_action_cycle_id === (int) $this->ncr->current_corrective_action_cycle_id
                && $approval->decision === 'REJECTED')
            ->sortByDesc('id')
            ->first();

        return trim((string) $approval?->decision_note);
    }

    private function sortDispositionTypes(Collection $types): Collection
    {
        $order = array_flip(array_keys(config('ncr.disposition_type_labels')));

        return $types->sortBy(fn ($type) => sprintf('%02d-%s', $order[$type->code] ?? 99, $type->code))->values();
    }
}
