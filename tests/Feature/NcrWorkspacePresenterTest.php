<?php

namespace Tests\Feature;

use App\Models\NcrCorrectiveAction;
use App\Models\NcrDisposition;
use App\Models\NcrReport;
use App\Models\User;
use App\Support\NcrWorkspacePresenter;
use Mockery;
use Tests\TestCase;

/** In-memory tests (no DB) for the NCR workspace "current action" / stepper state. */
class NcrWorkspacePresenterTest extends TestCase
{
    private function report(string $status, array $attributes = [], array $dispositions = [], array $actions = []): NcrReport
    {
        $ncr = new NcrReport();
        $ncr->forceFill(['id' => 10, 'current_status' => $status, 'reporter_id' => 1, 'current_corrective_action_cycle_id' => 5] + $attributes);
        $ncr->setRelation('dispositions', collect($dispositions));
        $ncr->setRelation('correctiveActions', collect($actions));
        $ncr->setRelation('initialReviews', collect());
        $ncr->setRelation('statusHistory', collect());
        $ncr->setRelation('currentOwner', null);
        $ncr->setRelation('currentOwnerDepartment', null);

        return $ncr;
    }

    private function viewer(array $abilities = [], int $id = 99, int $departmentId = 7): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill(['id' => $id, 'department_id' => $departmentId]);
        $user->shouldReceive('can')->andReturnUsing(fn ($ability) => in_array($ability, $abilities, true));
        $user->shouldReceive('hasRole')->andReturn(false);

        return $user;
    }

    private function disposition(string $status = 'APPROVED', int $departmentId = 7): NcrDisposition
    {
        $disposition = (new NcrDisposition())->forceFill(['status' => $status, 'responsible_department_id' => $departmentId]);
        $disposition->setRelation('approvals', collect());

        return $disposition;
    }

    private function action(string $status): NcrCorrectiveAction
    {
        return (new NcrCorrectiveAction())->forceFill(['action_status' => $status, 'corrective_action_cycle_id' => 5]);
    }

    private function present(NcrReport $ncr, User $viewer, bool $edit = false, bool $submit = false): array
    {
        return (new NcrWorkspacePresenter($ncr, $viewer, $edit, $submit))->toViewData(collect());
    }

    public function test_stepper_shows_main_path_and_places_return_states_on_current_step(): void
    {
        $data = $this->present($this->report('RETURNED_FOR_REWORK'), $this->viewer());

        $this->assertSame(NcrWorkspacePresenter::FLOW_STEPS, array_column($data['flowSteps'], 'status'));
        $this->assertSame('ACTION_IN_PROGRESS', $data['trackerStatus']);
        $this->assertSame(4, $data['currentFlowStep']);
        $this->assertTrue($data['isReturnedStatus']);

        $data = $this->present($this->report('PENDING_DESTRUCTION_APPROVAL'), $this->viewer());
        $this->assertSame(4, $data['currentFlowStep']);
        $this->assertFalse($data['isReturnedStatus']);
    }

    public function test_reporter_editing_draft_gets_edit_link(): void
    {
        $data = $this->present($this->report('DRAFT'), $this->viewer([], 1), true, true);

        $this->assertSame('ผู้รายงาน / เจ้าของ NCR', $data['currentActionRole']);
        $this->assertSame('แก้ไขข้อมูล NCR และส่งตรวจสอบอีกครั้ง', $data['currentAction']);
        $this->assertSame(route('ncr.edit', 10), $data['nextActionHref']);
    }

    public function test_submit_only_has_no_link(): void
    {
        $data = $this->present($this->report('DRAFT'), $this->viewer([], 1), false, true);

        $this->assertSame('ส่ง NCR ตรวจสอบ', $data['currentAction']);
        $this->assertNull($data['nextActionHref']);
    }

    public function test_initial_review_depends_on_review_permission(): void
    {
        $reviewer = $this->present($this->report('INITIAL_REVIEW'), $this->viewer(['ncr.review']));
        $this->assertSame('ตรวจสอบและบันทึกผล Initial Review', $reviewer['currentAction']);
        $this->assertSame('#initial-review', $reviewer['nextActionHref']);

        $other = $this->present($this->report('INITIAL_REVIEW'), $this->viewer());
        $this->assertSame('รอผู้ตรวจสอบบันทึกผล Initial Review', $other['currentAction']);
        $this->assertNull($other['nextActionHref']);
    }

    public function test_draft_disposition_links_to_submit_only_for_disposition_managers(): void
    {
        $ncr = fn () => $this->report('INITIAL_REVIEW', [], [$this->disposition('DRAFT')]);

        $manager = $this->present($ncr(), $this->viewer(['ncr.disposition.manage']));
        $this->assertSame('ส่งข้อเสนอแนะการจัดการให้ผู้มีอำนาจพิจารณา', $manager['currentAction']);
        $this->assertSame('#disposition-submit', $manager['nextActionHref']);

        $reviewer = $this->present($ncr(), $this->viewer(['ncr.review']));
        $this->assertSame('รอผู้รับผิดชอบดำเนินการ', $reviewer['currentAction']);
        $this->assertSame('ผู้ตรวจสอบ Initial Review', $reviewer['currentActionRole']);
        $this->assertNull($reviewer['nextActionHref']);
    }

    public function test_status_specific_actions_link_to_their_forms(): void
    {
        $cases = [
            ['PENDING_MANAGER_APPROVAL', 'ncr.disposition.approve', '#disposition-decision'],
            ['RETURNED_FOR_DISPOSITION_REVISION', 'ncr.disposition.manage', '#disposition-revision'],
            ['PENDING_DESTRUCTION_APPROVAL', 'ncr.destruction.approve', '#destruction-decision'],
            ['PENDING_ACTION_VERIFICATION', 'ncr.action.verify', '#action-verification'],
            ['QA_VERIFIED', 'ncr.qa.followup', '#qa-followup-form'],
        ];

        foreach ($cases as [$status, $ability, $href]) {
            $this->assertSame($href, $this->present($this->report($status), $this->viewer([$ability]))['nextActionHref'], $status);

            $waiting = $this->present($this->report($status), $this->viewer());
            $this->assertNull($waiting['nextActionHref'], $status);
        }
    }

    public function test_destruction_approval_text_is_shown_even_without_permission(): void
    {
        $data = $this->present($this->report('PENDING_DESTRUCTION_APPROVAL'), $this->viewer());

        $this->assertSame('พิจารณาการทำลาย (SCRAP)', $data['currentAction']);
        $this->assertNull($data['nextActionHref']);
    }

    public function test_corrective_action_states_follow_responsible_department(): void
    {
        $inDept = $this->viewer(['ncr.action.manage'], 99, 7);
        $outDept = $this->viewer(['ncr.action.manage'], 99, 8);

        $proposer = $this->present($this->report('DISPOSITION_APPROVED', [], [$this->disposition()]), $inDept);
        $this->assertTrue($proposer['isCorrectiveActionProposer']);
        $this->assertSame('เสนอหรือแก้ไข Corrective Action และระยะเวลาดำเนินการ', $proposer['currentAction']);
        $this->assertSame('#corrective-action', $proposer['nextActionHref']);

        $outsider = $this->present($this->report('DISPOSITION_APPROVED', [], [$this->disposition()]), $outDept);
        $this->assertFalse($outsider['isCorrectiveActionExecutor']);
        $this->assertSame('รอหน่วยงานรับผิดชอบจัดทำ Corrective Action', $outsider['currentAction']);
        $this->assertNull($outsider['nextActionHref']);

        $rejected = $this->present($this->report('DISPOSITION_APPROVED', [], [$this->disposition()], [$this->action('REJECTED')]), $inDept);
        $this->assertSame('แก้ไข Corrective Action ตามเหตุผลที่ส่งกลับ', $rejected['currentAction']);

        $rework = $this->present($this->report('RETURNED_FOR_REWORK', [], [$this->disposition()]), $inDept);
        $this->assertSame('#start-corrective-action-rework', $rework['nextActionHref']);

        $inProgress = $this->present($this->report('ACTION_IN_PROGRESS', [], [$this->disposition()]), $inDept);
        $this->assertSame('#corrective-action', $inProgress['nextActionHref']);
    }

    public function test_plan_awaiting_approval_shows_department_head_role(): void
    {
        $ncr = fn () => $this->report('DISPOSITION_APPROVED', [], [$this->disposition()], [$this->action('PENDING_APPROVAL')]);

        $head = $this->present($ncr(), $this->viewer(['ncr.corrective-action.approve']));
        $this->assertSame('พิจารณาแผน Corrective Action', $head['currentAction']);
        $this->assertSame('#corrective-action', $head['nextActionHref']);
        $this->assertSame('หัวหน้าแผนกผู้รับผิดชอบ', $head['currentOwnerLabel']);

        $other = $this->present($ncr(), $this->viewer());
        $this->assertSame('รออนุมัติแผน Corrective Action', $other['currentAction']);
        $this->assertNull($other['nextActionHref']);
    }

    public function test_closed_report_has_no_pending_work_and_shows_all_stages(): void
    {
        $data = $this->present($this->report('CLOSED'), $this->viewer());

        $this->assertSame('ไม่มีงานที่ต้องดำเนินการ', $data['currentAction']);
        $this->assertSame('ไม่มีงานค้าง', $data['currentOwnerLabel']);
        $this->assertSame('#ncr-details', $data['nextActionHref']);
        $this->assertTrue($data['showStageTwo'] && $data['showStageThree'] && $data['showStageFour'] && $data['showStageFive']);
        $this->assertTrue($data['showDispositionHistory']);
    }

    public function test_draft_hides_later_stages_and_owner_label_prefers_viewer(): void
    {
        $data = $this->present($this->report('DRAFT', ['current_owner_user_id' => 99]), $this->viewer());

        $this->assertFalse($data['showStageTwo']);
        $this->assertFalse($data['showStageThree']);
        $this->assertSame('คุณ', $data['currentOwnerLabel']);
    }
}
