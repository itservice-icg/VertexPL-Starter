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
use Closure;
use Database\Seeders\NcrFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Full-system workflow test using every active user in an active department of the dev database
 * (snapshot in tests/fixtures/system-users.json). Every workflow case is run
 * over HTTP; at each step every user attempts the action and the outcome is
 * compared with the expected permission rule. Refresh the fixture after
 * changing users or roles (see tests/fixtures/README.md).
 */
class NcrFullSystemTest extends TestCase
{
    use RefreshDatabase;

    private array $fixture;
    /** @var Collection<string, User> */
    private Collection $users;
    private array $rolePermissions = [];
    private array $mismatches = [];
    private int $attempts = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = json_decode(file_get_contents(base_path('tests/fixtures/system-users.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->seed(NcrFoundationSeeder::class);
        foreach ($this->fixture['department_roles'] as $role) {
            DB::table('department_roles')->updateOrInsert(['code' => $role['code']], ['name_th' => $role['name_th'], 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach ($this->fixture['departments'] as $department) {
            Department::create($department);
        }
        foreach ($this->fixture['roles'] as $roleName => $permissions) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
            }
            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
            $this->rolePermissions[$roleName] = $permissions;
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $departments = Department::pluck('id', 'code');
        $activeDepartments = collect($this->fixture['departments'])->where('is_active', true)->pluck('code')->all();
        $this->users = collect($this->fixture['users'])
            ->filter(fn (array $row) => $row['is_active'] && in_array($row['department'], $activeDepartments, true))
            ->mapWithKeys(function (array $row) use ($departments) {
            $user = User::factory()->create([
                'name' => $row['name'],
                'email' => $row['email'],
                'department_id' => $row['department'] ? $departments[$row['department']] : null,
                'department_role' => $row['department_role'],
                'is_active' => $row['is_active'],
            ]);
            $user->syncRoles($row['roles']);

            return [$row['email'] => $user];
        });

        Customer::create(['code' => 'SYS-C', 'name_th' => 'ลูกค้าทดสอบระบบ', 'is_active' => true]);
        Product::create(['code' => 'SYS-P', 'name_th' => 'สินค้าทดสอบระบบ', 'is_active' => true]);
    }

    public static function cases(): array
    {
        return [
            'happy path + NEED_MORE_TIME' => ['happy', 'she.member@mock.vertexpl.local', 'PUR'],
            'return for correction' => ['correction', 'pur.member@mock.vertexpl.local', 'HRD'],
            'disposition rejected and revised' => ['dispositionRejected', 'hrd.member@mock.vertexpl.local', 'IT'],
            'corrective action plan rejected' => ['planRejected', 'it.member@mock.vertexpl.local', 'ACC'],
            'SCRAP destruction rejected then approved' => ['scrap', 'acc.member@mock.vertexpl.local', 'QA'],
            'verification failed then rework' => ['verificationFailed', 'qa.member@mock.vertexpl.local', 'PROD'],
            'QA not effective then rework' => ['qaNotEffective', 'prod.member@mock.vertexpl.local', 'LOG'],
            'QA returns for rework directly' => ['qaReturn', 'log.member@mock.vertexpl.local', 'RND'],
            'SCRAP rework needs destruction approval again' => ['scrapRework', 'rnd.head@mock.vertexpl.local', 'ENG'],
        ];
    }

    /**
     * @dataProvider cases
     */
    public function test_workflow_case_with_every_system_user(string $case, string $reporterEmail, string $responsibleCode): void
    {
        $ctx = (object) [
            'reporter' => $this->users[$reporterEmail],
            'reviewer' => $this->users['qa.supervisor01@mock.vertexpl.local'],
            'manager' => $this->users['deputy.managing.director01@mock.vertexpl.local'],
            'destroyer' => $this->users['plant.manager01@mock.vertexpl.local'],
            'verifier' => $this->users['qa.supervisor02@mock.vertexpl.local'],
            'qa' => $this->users['qa.supervisor01@mock.vertexpl.local'],
            'department' => Department::where('code', $responsibleCode)->firstOrFail(),
            'scrap' => in_array($case, ['scrap', 'scrapRework'], true),
        ];
        $ctx->head = $this->users->first(fn (User $u) => (int) $u->department_id === $ctx->department->id && $u->department_role === 'DEPARTMENT_HEAD' && $u->hasRole('Responsible Department'));
        $this->assertNotNull($ctx->head, "No responsible head for {$responsibleCode}");

        $report = $this->create($ctx);
        $report = $this->submit($report, $ctx);

        if ($case === 'correction') {
            $report = $this->initialReview($report, $ctx, 'INCOMPLETE');
            $this->assertSame('RETURNED_FOR_CORRECTION', $report->current_status);
            $report = $this->submit($report, $ctx);
        }

        $report = $this->initialReview($report, $ctx, 'COMPLETE');

        if ($case === 'dispositionRejected') {
            $report = $this->managerDecision($report, $ctx, 'REJECTED');
            $this->assertSame('RETURNED_FOR_DISPOSITION_REVISION', $report->current_status);
            $report = $this->reviseDisposition($report, $ctx);
        }

        $report = $this->managerDecision($report, $ctx, 'APPROVED');
        $this->assertSame('DISPOSITION_APPROVED', $report->current_status);
        $report = $this->createPlan($report, $ctx);
        $report = $this->submitPlan($report, $ctx);

        if ($case === 'planRejected') {
            $report = $this->planDecision($report, $ctx, 'REJECTED');
            $this->assertSame('REJECTED', $report->currentCorrectiveActionCycle->status);
            $report = $this->submitPlan($report, $ctx);
        }

        $report = $this->planDecision($report, $ctx, 'APPROVED');

        if ($ctx->scrap) {
            $this->assertSame('PENDING_DESTRUCTION_APPROVAL', $report->current_status);
            if ($case === 'scrap') {
                $report = $this->destructionDecision($report, $ctx, 'REJECTED');
                $this->assertSame('DISPOSITION_APPROVED', $report->current_status);
                $report = $this->submitPlan($report, $ctx);
                $report = $this->planDecision($report, $ctx, 'APPROVED');
            }
            $report = $this->destructionDecision($report, $ctx, 'APPROVED');
        }

        $this->assertSame('ACTION_IN_PROGRESS', $report->current_status);
        $report = $this->completeAndSubmit($report, $ctx);

        if (in_array($case, ['verificationFailed', 'scrapRework'], true)) {
            $report = $this->verify($report, $ctx, 'FAILED');
            $report = $this->rework($report, $ctx);
            $report = $this->completeAndSubmit($report, $ctx);
        }

        $report = $this->verify($report, $ctx, 'PASSED');
        $this->assertSame('QA_VERIFIED', $report->current_status);

        if ($case === 'happy') {
            $report = $this->followup($report, $ctx, 'NEED_MORE_TIME');
            $this->assertSame('QA_VERIFIED', $report->current_status);
        }
        if ($case === 'qaNotEffective') {
            $report = $this->followup($report, $ctx, 'NOT_EFFECTIVE');
            $report = $this->rework($report, $ctx);
            $report = $this->completeAndSubmit($report, $ctx);
            $report = $this->verify($report, $ctx, 'PASSED');
        }
        if ($case === 'qaReturn') {
            $report = $this->qaReturn($report, $ctx);
            $report = $this->rework($report, $ctx);
            $report = $this->completeAndSubmit($report, $ctx);
            $report = $this->verify($report, $ctx, 'PASSED');
        }

        $report = $this->followup($report, $ctx, 'EFFECTIVE');
        $this->assertSame('CLOSED', $report->current_status);
        $this->checkVisibility($report, $ctx);

        $this->assertSame([], $this->mismatches, sprintf(
            "%d of %d user attempts did not match the expected permission rules:\n%s",
            count($this->mismatches), $this->attempts, implode("\n", $this->mismatches)
        ));
    }

    public function test_qa_return_for_rework_requires_reason_with_thai_message(): void
    {
        $report = NcrReport::create([
            'ncr_no' => 'NCR-2026-REASON', 'report_date' => now()->toDateString(), 'found_date' => now()->toDateString(),
            'reporter_id' => $this->users['qa.supervisor01@mock.vertexpl.local']->id,
            'reporter_department_id' => $this->users['qa.supervisor01@mock.vertexpl.local']->department_id,
            'defect_quantity' => 1, 'total_quantity' => 1, 'problem_description' => 'reason message',
            'current_status' => 'QA_VERIFIED', 'version_no' => 1,
            'created_by' => $this->users['qa.supervisor01@mock.vertexpl.local']->id,
            'updated_by' => $this->users['qa.supervisor01@mock.vertexpl.local']->id,
        ]);

        $this->actingAs($this->users['qa.supervisor01@mock.vertexpl.local'])
            ->post(route('ncr.qa-followup.return', $report), ['version_no' => 1, 'reason' => ''])
            ->assertSessionHasErrors(['reason' => 'กรุณาระบุเหตุผลที่ส่งกลับให้ทำ Rework']);
        $this->assertSame('QA_VERIFIED', $report->fresh()->current_status);
    }

    // ---- Workflow steps: every user attempts, then the designated actor performs it ----

    private function create(object $ctx): NcrReport
    {
        $payload = [
            'report_date' => now()->format('Y-m-d'),
            'found_date' => now()->format('Y-m-d'),
            'problem_type_id' => ProblemType::where('code', 'FINISHED_GOODS')->value('id'),
            'severity_level_id' => SeverityLevel::where('code', 'MEDIUM')->value('id'),
            'related_department_id' => $ctx->reporter->department_id,
            'customer_id' => Customer::where('code', 'SYS-C')->value('id'),
            'problem_description' => 'ทดสอบระบบทั้งหมด',
            'items' => [['product_id' => Product::where('code', 'SYS-P')->value('id'), 'product_name' => 'สินค้าทดสอบระบบ', 'defect_quantity' => 1, 'total_quantity' => 10, 'unit_name' => 'PCS']],
        ];
        $this->everyone('create NCR', null,
            fn (User $u) => $this->actingAs($u)->post(route('ncr.store'), $payload),
            fn (User $u) => $this->has($u, 'ncr.create') && $u->department_id && Department::whereKey($u->department_id)->where('is_active', true)->exists(),
            fn () => NcrReport::count());
        $this->actingAs($ctx->reporter)->post(route('ncr.store'), $payload)->assertSessionHasNoErrors();

        return NcrReport::latest('id')->firstOrFail();
    }

    private function submit(NcrReport $r, object $ctx): NcrReport
    {
        return $this->step('submit NCR', $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.submit', $r), ['version_no' => $r->version_no]),
            fn (User $u) => $this->has($u, 'ncr.submit') && ($u->is($ctx->reporter) || $this->superAdmin($u)),
            $ctx->reporter);
    }

    private function initialReview(NcrReport $r, object $ctx, string $result): NcrReport
    {
        $type = $ctx->scrap ? 'SCRAP' : 'REWORK';

        return $this->step("initial review {$result}", $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.initial-review', $r), $result === 'COMPLETE'
                ? ['version_no' => $r->version_no, 'review_result' => 'COMPLETE', 'disposition_type_id' => DispositionType::where('code', $type)->value('id'), 'disposition_detail' => "Disposition {$type}", 'responsible_department_id' => $ctx->department->id]
                : ['version_no' => $r->version_no, 'review_result' => 'INCOMPLETE', 'completeness_note' => 'ข้อมูลไม่ครบ กรุณาแก้ไข']),
            fn (User $u) => $this->has($u, 'ncr.review'),
            $ctx->reviewer);
    }

    private function managerDecision(NcrReport $r, object $ctx, string $decision): NcrReport
    {
        return $this->step("disposition {$decision}", $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.manager-decision', $r), ['version_no' => $r->version_no, 'decision' => $decision, 'decision_note' => 'เหตุผลผู้จัดการ']),
            fn (User $u) => $this->has($u, 'ncr.disposition.approve'),
            $ctx->manager);
    }

    private function reviseDisposition(NcrReport $r, object $ctx): NcrReport
    {
        return $this->step('revise disposition', $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.disposition.revise', $r), ['version_no' => $r->version_no, 'disposition_type_id' => DispositionType::where('code', 'REWORK')->value('id'), 'disposition_detail' => 'Disposition ฉบับแก้ไข', 'responsible_department_id' => $ctx->department->id]),
            fn (User $u) => $this->has($u, 'ncr.disposition.manage'),
            $ctx->reviewer);
    }

    private function createPlan(NcrReport $r, object $ctx): NcrReport
    {
        return $this->step('create corrective action', $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.corrective-actions.store', $r), $this->plan($r, $ctx)),
            fn (User $u) => $this->manages($u, $ctx),
            $ctx->head);
    }

    private function submitPlan(NcrReport $r, object $ctx): NcrReport
    {
        return $this->step('submit plan for approval', $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.corrective-actions.submit-approval', $r), ['version_no' => $r->version_no]),
            fn (User $u) => $this->manages($u, $ctx),
            $ctx->head);
    }

    private function planDecision(NcrReport $r, object $ctx, string $decision): NcrReport
    {
        return $this->step("plan {$decision}", $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.corrective-actions.decision', $r), ['version_no' => $r->version_no, 'decision' => $decision, 'decision_note' => 'เหตุผลการพิจารณาแผน']),
            fn (User $u) => $this->superAdmin($u) || ($this->has($u, 'ncr.action.manage') && (int) $u->department_id === $ctx->department->id && in_array($u->department_role, ['DEPARTMENT_HEAD', 'ADMIN'], true)),
            $ctx->head);
    }

    private function destructionDecision(NcrReport $r, object $ctx, string $decision): NcrReport
    {
        return $this->step("destruction {$decision}", $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.destruction-decision', $r), ['version_no' => $r->version_no, 'decision' => $decision, 'decision_note' => 'เหตุผลการทำลาย']),
            fn (User $u) => $this->has($u, 'ncr.destruction.approve'),
            $ctx->destroyer);
    }

    private function completeAndSubmit(NcrReport $r, object $ctx): NcrReport
    {
        $action = $r->correctiveActions()->where('corrective_action_cycle_id', $r->current_corrective_action_cycle_id)->firstOrFail();
        $r = $this->step('mark action completed', $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->put(route('ncr.corrective-actions.update', [$r, $action]), array_merge($this->plan($r, $ctx), ['action_status' => 'COMPLETED', 'completed_date' => now()->toDateString(), 'completion_note' => 'ดำเนินการเสร็จ'])),
            fn (User $u) => $this->manages($u, $ctx),
            $ctx->head);

        return $this->step('submit for verification', $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.corrective-actions.submit', $r), ['version_no' => $r->version_no]),
            fn (User $u) => $this->manages($u, $ctx),
            $ctx->head);
    }

    private function verify(NcrReport $r, object $ctx, string $result): NcrReport
    {
        return $this->step("verification {$result}", $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.corrective-actions.verify', $r), ['version_no' => $r->version_no, 'result' => $result, 'verification_detail' => "ผลตรวจ {$result}", 'return_reason' => 'แก้ไขใหม่']),
            fn (User $u) => $this->has($u, 'ncr.action.verify'),
            $ctx->verifier);
    }

    private function rework(NcrReport $r, object $ctx): NcrReport
    {
        $this->assertSame('RETURNED_FOR_REWORK', $r->current_status);
        $r = $this->step('start rework', $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.corrective-actions.start-rework', $r), ['version_no' => $r->version_no]),
            fn (User $u) => $this->manages($u, $ctx),
            $ctx->head);
        $r = $this->submitPlan($r, $ctx);
        $r = $this->planDecision($r, $ctx, 'APPROVED');
        if ($ctx->scrap) {
            $this->assertSame('PENDING_DESTRUCTION_APPROVAL', $r->current_status);
            $r = $this->destructionDecision($r, $ctx, 'APPROVED');
        }

        return $r;
    }

    private function followup(NcrReport $r, object $ctx, string $result): NcrReport
    {
        return $this->step("QA follow-up {$result}", $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.qa-followup.store', $r), ['version_no' => $r->version_no, 'followup_date' => now()->toDateString(), 'effectiveness_result' => $result, 'checklist_confirmed' => '1', 'followup_detail' => 'ติดตามผล', 'return_reason' => 'ยังไม่ได้ผล', 'next_followup_date' => now()->addDays(7)->toDateString()]),
            fn (User $u) => $this->has($u, 'ncr.qa.followup') && ($result !== 'EFFECTIVE' || $this->has($u, 'ncr.close')),
            $ctx->qa);
    }

    private function qaReturn(NcrReport $r, object $ctx): NcrReport
    {
        return $this->step('QA return for rework', $r,
            fn (User $u, NcrReport $r) => $this->actingAs($u)->post(route('ncr.qa-followup.return', $r), ['version_no' => $r->version_no, 'reason' => 'QA ส่งกลับ']),
            fn (User $u) => $this->has($u, 'ncr.qa.followup'),
            $ctx->qa);
    }

    private function checkVisibility(NcrReport $r, object $ctx): void
    {
        $r->refresh();
        $reviewerIds = $r->initialReviews()->pluck('reviewed_by')->map(fn ($id) => (int) $id)->all();
        $ownerIds = $r->correctiveActions()->pluck('owner_user_id')->map(fn ($id) => (int) $id)->all();
        foreach ($this->users as $email => $user) {
            $expected = $this->superAdmin($user) || $this->has($user, 'ncr.view.all')
                || ($this->has($user, 'ncr.view') && (
                    in_array($user->id, array_merge([(int) $r->reporter_id], $reviewerIds, $ownerIds), true)
                    || in_array((int) $user->department_id, [(int) $r->related_department_id, $ctx->department->id], true)
                    || $this->has($user, 'ncr.close') || $this->has($user, 'ncr.disposition.approve')
                ));
            $status = $this->actingAs($user)->get(route('ncr.show', $r))->status();
            $this->attempts++;
            if (($status === 200) !== $expected) {
                $this->mismatches[] = sprintf('[view CLOSED NCR] %s: expected %s, got HTTP %d', $email, $expected ? 'visible' : 'hidden', $status);
            }
        }
    }

    // ---- Matrix helpers ----

    private function step(string $label, NcrReport $r, Closure $request, Closure $expected, User $actor): NcrReport
    {
        $r->refresh();
        $this->everyone($label, $r, $request, $expected, fn () => (int) NcrReport::whereKey($r->id)->value('version_no'));
        $response = $request($actor, $r->fresh());
        $response->assertSessionHasNoErrors();
        $this->assertContains($response->status(), [302], "{$label} by {$actor->email} failed with HTTP {$response->status()}");

        return $r->fresh();
    }

    private function everyone(string $label, ?NcrReport $r, Closure $request, Closure $expected, Closure $state): void
    {
        foreach ($this->users as $email => $user) {
            $before = $state();
            DB::beginTransaction();
            try {
                $response = $request($user, $r?->fresh());
                $allowed = $state() !== $before;
            } finally {
                DB::rollBack();
            }
            $this->attempts++;
            $should = (bool) $expected($user);
            if ($allowed !== $should) {
                $this->mismatches[] = sprintf('[%s] %s (%s): expected %s, got %s (HTTP %d%s)',
                    $label, $email, implode('+', $user->getRoleNames()->all()) ?: 'no role',
                    $should ? 'ALLOW' : 'DENY', $allowed ? 'ALLOW' : 'DENY', $response->status(),
                    session('errors') ? ' '.implode(' | ', session('errors')->all()) : '');
            }
        }
        $this->flushSession();
    }

    private function has(User $user, string $permission): bool
    {
        if ($this->superAdmin($user)) {
            return true;
        }
        foreach ($user->getRoleNames() as $role) {
            if (in_array($permission, $this->rolePermissions[$role] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    private function superAdmin(User $user): bool
    {
        return $user->hasRole('Super Admin');
    }

    private function manages(User $user, object $ctx): bool
    {
        return $this->has($user, 'ncr.action.manage') && ($this->superAdmin($user) || (int) $user->department_id === $ctx->department->id);
    }

    private function plan(NcrReport $r, object $ctx): array
    {
        return [
            'version_no' => $r->version_no,
            'action_type' => 'CORRECTIVE',
            'root_cause_detail' => 'สาเหตุจากกระบวนการ',
            'immediate_correction' => 'แยกสินค้าที่ผิดปกติ',
            'corrective_action_detail' => 'ปรับปรุงขั้นตอนการทำงาน',
            'preventive_action_detail' => 'เพิ่มจุดตรวจยืนยัน',
            'responsible_department_id' => $ctx->department->id,
            'owner_user_id' => $ctx->head->id,
            'assignee_ids' => [$ctx->head->id],
            'start_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'progress_percent' => 0,
            'action_status' => 'OPEN',
        ];
    }
}
