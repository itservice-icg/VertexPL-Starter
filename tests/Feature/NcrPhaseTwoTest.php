<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Department;
use App\Models\AuditLog;
use App\Models\NcrReport;
use App\Models\ProblemType;
use App\Models\Product;
use App\Models\SeverityLevel;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NcrPhaseTwoTest extends TestCase
{
    use RefreshDatabase;
    private Department $department; private ProblemType $problemType; private SeverityLevel $severity; private Product $product; private Customer $customer;
    protected function setUp():void{parent::setUp();Unit::create(['code'=>'PCS','name_th'=>'ชิ้น','is_active'=>true]);$this->product=Product::create(['code'=>'P001','name_th'=>'Product A','is_active'=>true]);$this->customer=Customer::create(['code'=>'C001','name_th'=>'Customer A','is_active'=>true]);$this->department=Department::create(['code'=>'QA','name_th'=>'ประกันคุณภาพ','is_active'=>true]);$this->problemType=ProblemType::create(['code'=>'PROCESS','name_th'=>'กระบวนการ','is_active'=>true]);$this->severity=SeverityLevel::create(['code'=>'HIGH','name_th'=>'สูง','is_active'=>true]);}

    public function test_reporter_can_create_draft_with_number_item_history_and_attachment():void
    {
        Storage::fake('local');$user=$this->user(['ncr.create']);
        $this->actingAs($user)->get(route('ncr.create'))
            ->assertOk()
            ->assertSee('สร้างรายงาน NCR ใหม่')
            ->assertSee('name="items[0][product_code]"', false)
            ->assertSee('name="items[0][product_name]"', false)
            ->assertSee('name="items[0][product_id]"', false)
            ->assertSee('name="customer_id"', false)
            ->assertSee('กรอกข้อมูลสินค้าและจำนวนที่พบ พร้อมรายละเอียดความผิดปกติ')
            ->assertSee('กรอกช่องที่มี * ให้ครบก่อนบันทึกเป็นฉบับร่าง')
            ->assertDontSee('name="reference_no"', false)
            ->assertDontSee('name="machine_or_process"', false)
            ->assertDontSee('reference_customer_name', false)
            ->assertDontSee('เพิ่มรายการสินค้า')
            ->assertDontSee('สูงสุด 50 รายการ')
            ->assertDontSee('<dialog x-ref="itemDialog"', false)
            ->assertSee('required', false)
            ->assertSee('selectProduct($event.target.value)', false)
            ->assertSee('name="items[0][defect_quantity]"', false)
            ->assertSee('name="items[0][total_quantity]"', false)
            ->assertSee('x-text="percentage()"', false);
        $this->actingAs($user)->post(route('ncr.store'),$this->payload()+['attachments'=>[UploadedFile::fake()->create('proof.pdf',50,'application/pdf')]])->assertRedirect();
        $report=NcrReport::firstOrFail();$this->assertMatchesRegularExpression('/^NCR-\d{4}-00001$/',$report->ncr_no);$this->assertSame('DRAFT',$report->current_status);
        $this->assertDatabaseHas('ncr_items',['ncr_report_id'=>$report->id,'line_no'=>1]);$this->assertDatabaseHas('ncr_status_history',['ncr_report_id'=>$report->id,'action_code'=>'CREATE_DRAFT']);
        $attachment=$report->attachments()->firstOrFail();Storage::disk('local')->assertExists($attachment->storage_path);
    }

    public function test_manual_product_values_and_customer_master_are_saved_at_their_single_levels(): void
    {
        $user = $this->user(['ncr.create']);
        $payload = $this->payload([
            'items' => [[
                'product_code' => 'CUSTOM-CODE',
                'product_name' => 'Custom reference product',
                'defect_quantity' => 1,
                'total_quantity' => 10,
            ]],
        ]);

        $this->actingAs($user)->post(route('ncr.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $report = NcrReport::firstOrFail();
        $this->assertSame('CUSTOM-CODE', $report->items()->firstOrFail()->product_code);
        $this->assertSame('Custom reference product', $report->items()->firstOrFail()->product_name);
        $this->assertSame(1, $report->items()->count());
        $this->assertSame($this->customer->id, $report->customer_id);
        $this->assertNull($report->items()->firstOrFail()->customer_id);
        $this->assertDatabaseHas('ncr_reports', [
            'id' => $report->id,
            'company_name' => 'Customer A',
        ]);
    }

    public function test_request_rejects_more_than_one_item(): void
    {
        $user = $this->user(['ncr.create']);
        $payload = $this->payload();
        $payload['items'][] = $payload['items'][0];

        $this->actingAs($user)->post(route('ncr.store'), $payload)->assertSessionHasErrors('items');
        $this->assertDatabaseCount('ncr_reports', 0);
    }

    public function test_request_with_a_malformed_item_returns_validation_errors_instead_of_server_error(): void
    {
        $user = $this->user(['ncr.create']);
        $payload = $this->payload(['items' => ['malformed-item']]);

        $this->actingAs($user)->post(route('ncr.store'), $payload)
            ->assertSessionHasErrors(['items.0.product_name', 'items.0.defect_quantity', 'items.0.total_quantity']);

        $this->assertDatabaseCount('ncr_reports', 0);
    }

    public function test_required_fields_and_invalid_quantity_are_reported_without_creating_a_report(): void
    {
        $user = $this->user(['ncr.create']);
        $payload = $this->payload();
        $payload['customer_id'] = '';
        $payload['items'][0]['product_name'] = '';
        $payload['items'][0]['defect_quantity'] = '';
        $payload['items'][0]['total_quantity'] = 0;

        $this->actingAs($user)->post(route('ncr.store'), $payload)
            ->assertSessionHasErrors(['customer_id', 'items.0.product_name', 'items.0.defect_quantity', 'items.0.total_quantity']);
        $this->assertDatabaseCount('ncr_reports', 0);
    }

    public function test_quantity_precision_and_storage_range_are_enforced(): void
    {
        $user = $this->user(['ncr.create']);
        $payload = $this->payload();
        $payload['items'][0]['defect_quantity'] = '1.12345';

        $this->actingAs($user)->post(route('ncr.store'), $payload)
            ->assertSessionHasErrors('items.0.defect_quantity');

        $payload['items'][0]['defect_quantity'] = '100000000000000';
        $this->actingAs($user)->post(route('ncr.store'), $payload)
            ->assertSessionHasErrors('items.0.defect_quantity');

        $this->assertDatabaseCount('ncr_reports', 0);
    }

    public function test_customer_master_selection_is_saved_on_report_and_item_is_updated_in_place(): void
    {
        $user = $this->user(['ncr.create', 'ncr.update']);
        $firstCustomer = Customer::create(['code' => 'C-001', 'name_th' => 'ลูกค้าหนึ่ง', 'is_active' => true]);
        $secondCustomer = Customer::create(['code' => 'C-002', 'name_th' => 'ลูกค้าสอง', 'is_active' => true]);

        $this->actingAs($user)->post(route('ncr.store'), $this->payload([
            'customer_id' => $firstCustomer->id,
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $report = NcrReport::firstOrFail();
        $itemId = $report->items()->value('id');
        $this->assertSame($firstCustomer->name_th, $report->company_name);
        $this->assertSame($firstCustomer->id, $report->customer_id);
        $this->actingAs($user)->get(route('ncr.edit', $report))
            ->assertOk()
            ->assertSee('<option value="'.$firstCustomer->id.'" selected', false)
            ->assertDontSee('name="reference_no"', false)
            ->assertDontSee('name="machine_or_process"', false)
            ->assertSee('name="customer_id"', false);

        $update = $this->payload([
            'version_no' => $report->version_no,
            'customer_id' => $secondCustomer->id,
        ]);
        $update['items'][0]['item_id'] = $report->items()->firstOrFail()->id;
        $this->actingAs($user)->put(route('ncr.update', $report), $update)
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($secondCustomer->name_th, $report->fresh()->company_name);
        $this->assertSame($secondCustomer->id, $report->fresh()->customer_id);
        $this->assertSame($itemId, $report->fresh()->items()->value('id'));
        $this->assertSame(1, $report->fresh()->items()->count());
        $this->assertNull($report->fresh()->items()->firstOrFail()->customer_id);
    }

    public function test_customer_master_selection_rejects_inactive_customer(): void
    {
        $user = $this->user(['ncr.create']);
        $customer = Customer::create(['code' => 'C-003', 'name_th' => 'ลูกค้าจริง', 'is_active' => false]);

        $this->actingAs($user)->post(route('ncr.store'), $this->payload([
            'customer_id' => $customer->id,
        ]))->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('ncr_reports', 0);
    }

    public function test_reporter_can_create_draft_without_a_severity_level(): void
    {
        $user = $this->user(['ncr.create']);
        $payload = $this->payload();
        unset($payload['severity_level_id']);

        $this->actingAs($user)->post(route('ncr.store'), $payload)
            ->assertRedirect();

        $report = NcrReport::firstOrFail();
        $this->assertNull($report->severity_level_id);
    }

    public function test_reporter_can_create_draft_without_an_overall_summary(): void
    {
        $user = $this->user(['ncr.create']);
        $payload = $this->payload();
        unset($payload['problem_description']);

        $this->actingAs($user)->post(route('ncr.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ncr_reports', ['problem_description' => '']);
    }

    public function test_reporter_can_select_one_form_scope(): void
    {
        $user = $this->user(['ncr.create']);

        $this->actingAs($user)->get(route('ncr.create'))
            ->assertOk()
            ->assertSee('name="legacy_form_scope_code"', false)
            ->assertDontSee('name="legacy_form_scope_codes[]"', false);

        $this->actingAs($user)->post(route('ncr.store'), $this->payload([
            'legacy_form_scope_codes' => ['AI'],
        ]))->assertRedirect();

        $this->assertDatabaseHas('ncr_reports', ['legacy_form_scope_code' => 'AI']);

        $this->actingAs($user)->post(route('ncr.store'), $this->payload([
            'legacy_form_scope_codes' => ['AI', 'UP'],
        ]))->assertSessionHasErrors('legacy_form_scope_codes');
    }

    public function test_product_section_has_one_static_item_form_without_add_controls(): void
    {
        $user = $this->user(['ncr.create']);

        $this->actingAs($user)->get(route('ncr.create'))
            ->assertOk()
            ->assertSee('กรอกข้อมูลสินค้าและจำนวนที่พบ พร้อมรายละเอียดความผิดปกติ')
            ->assertDontSee('เพิ่มรายการสินค้า')
            ->assertDontSee('สูงสุด 50 รายการ')
            ->assertDontSee('<dialog x-ref="itemDialog"', false);
    }

    public function test_problem_department_defaults_to_reporter_department(): void
    {
        $user = $this->user(['ncr.create']);

        $response = $this->actingAs($user)->get(route('ncr.create'));

        $response->assertOk()->assertSee('หน่วยงานที่พบปัญหา');
        $this->assertMatchesRegularExpression(
            '/<select\b(?=[^>]*\bid="related_department_id")(?=[^>]*\bname="related_department_id")[^>]*>.*?<option\s+value="'.$this->department->id.'"[^>]*selected/s',
            $response->getContent()
        );
    }

    public function test_report_update_keeps_one_existing_item_and_rejects_a_second_item():void
    {
        $user=$this->user(['ncr.create','ncr.update','ncr.view']);
        $productA = Product::create(['code'=>'A','name_th'=>'สินค้า A','is_active'=>true]);
        $productB = Product::create(['code'=>'B','name_th'=>'สินค้า B','is_active'=>true]);
        $this->actingAs($user)->post(route('ncr.store'),$this->payload(['product_id'=>$productA->id,'product_name'=>'สินค้า A','product_code'=>'A']))->assertRedirect()->assertSessionHasNoErrors();
        $report=NcrReport::firstOrFail();
        $itemId = $report->items()->value('id');
        $this->assertSame(1,$report->items()->count());
        $update = $this->payload(['version_no'=>$report->version_no,'product_id'=>$productB->id,'product_name'=>'สินค้า B','product_code'=>'B']);
        $update['items'][0]['item_id'] = $itemId;
        $this->actingAs($user)->put(route('ncr.update',$report),$update)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($itemId, $report->fresh()->items()->value('id'));
        $this->assertSame('สินค้า B',$report->fresh()->items()->firstOrFail()->product_name);
        $this->actingAs($user)->get(route('ncr.show', $report))
            ->assertOk()
            ->assertSee('สินค้า B')
            ->assertSee('Customer A');
        $update['version_no'] = $report->fresh()->version_no;
        $update['items'][] = $update['items'][0];
        $this->actingAs($user)->put(route('ncr.update',$report),$update)->assertSessionHasErrors('items');
        $this->assertSame(1,$report->fresh()->items()->count());
    }

    public function test_report_does_not_store_a_duplicate_product_snapshot(): void
    {
        foreach (['reference_no', 'machine_or_process'] as $column) {
            $this->assertFalse(Schema::hasColumn('ncr_reports', $column), "ncr_reports.{$column} should be removed");
        }

        foreach (['product_code', 'product_name', 'lot_no', 'po_no', 'batch_no', 'customer_name', 'defect_quantity', 'defect_unit_name', 'total_quantity', 'total_unit_name', 'unit_name'] as $column) {
            $this->assertFalse(Schema::hasColumn('ncr_reports', $column), "ncr_reports.{$column} should be stored on ncr_items only");
        }

        $this->assertTrue(Schema::hasColumn('ncr_reports', 'customer_id'));
        $this->assertTrue(Schema::hasColumn('ncr_reports', 'company_name'));
    }


    public function test_each_item_rejects_defect_quantity_greater_than_total():void
    {
        $user=$this->user(['ncr.create']);
        $this->actingAs($user)->post(route('ncr.store'),$this->payload(['items'=>[['product_id'=>$this->product->id,'product_name'=>'ผิด','defect_quantity'=>11,'total_quantity'=>10]]]))
            ->assertSessionHasErrors('items.0.defect_quantity');
        $this->assertDatabaseCount('ncr_reports',0);
    }
    public function test_list_supports_search_status_and_department_filters():void
    {
        $user=$this->user(['ncr.create','ncr.view']);$target=Product::create(['code'=>'TARGET','name_th'=>'Target Product','is_active'=>true]);$this->actingAs($user)->post(route('ncr.store'),$this->payload(['product_id'=>$target->id,'product_name'=>'Target Product','product_code'=>'TARGET','related_department_id'=>$this->department->id]));
        $this->actingAs($user)->get(route('ncr.index',['search'=>'Target','status'=>'DRAFT','department_id'=>$this->department->id]))->assertOk()->assertSee('Target Product')->assertSee($user->name)->assertSee($user->email)->assertSee('20/08/2569');
    }
    public function test_list_has_pdf_download_and_visible_user_can_download_it():void
    {
        $user=$this->user(['ncr.create','ncr.view']);
        $this->actingAs($user)->post(route('ncr.store'),$this->payload());
        $report=NcrReport::firstOrFail();

        $this->actingAs($user)->get(route('ncr.index'))
            ->assertOk()
            ->assertDontSee('href="'.route('ncr.pdf',$report).'"', false)
            ->assertSee('ดาวน์โหลดได้เมื่อปิด NCR แล้ว');
        $this->actingAs($user)->get(route('ncr.pdf',$report))->assertStatus(409);
        $this->actingAs($user)->get(route('ncr.pdf',['ncr'=>$report,'preview'=>1]))->assertStatus(409);

        $report->update(['current_status'=>'CLOSED']);

        $this->actingAs($user)->get(route('ncr.index'))
            ->assertOk()
            ->assertSee('โหลด PDF')
            ->assertSee('ดู PDF')
            ->assertSee(route('ncr.pdf',['ncr'=>$report,'preview'=>1]),false)
            ->assertSee(route('ncr.pdf',$report),false);

        $this->actingAs($user)->get(route('ncr.pdf',$report))
            ->assertOk()
            ->assertHeader('content-type','application/pdf')
            ->assertHeader('content-disposition','attachment; filename="'.$report->ncr_no.'.pdf"');

        $this->actingAs($user)->get(route('ncr.pdf',['ncr'=>$report,'preview'=>1]))
            ->assertOk()
            ->assertHeader('content-type','application/pdf')
            ->assertHeader('content-disposition','inline; filename="'.$report->ncr_no.'.pdf"');
    }
    public function test_user_without_profile_department_can_select_active_reporter_department():void
    {
        $user=User::factory()->create(['department_id'=>null]);$user->givePermissionTo(Permission::findOrCreate('ncr.create'));
        $this->actingAs($user)->get(route('ncr.create'))->assertOk()->assertSee('หน่วยงานผู้รายงาน');
        $this->actingAs($user)->post(route('ncr.store'),$this->payload(['reporter_department_id'=>$this->department->id]))->assertRedirect();
        $this->assertDatabaseHas('ncr_reports',['reporter_id'=>$user->id,'reporter_department_id'=>$this->department->id]);
    }
    public function test_owner_can_update_and_submit_while_other_user_cannot_update():void
    {
        $owner=$this->user(['ncr.create','ncr.update','ncr.submit']);$this->actingAs($owner)->post(route('ncr.store'),$this->payload());$report=NcrReport::firstOrFail();
        $other=$this->user(['ncr.update', 'ncr.submit']);$this->actingAs($other)->put(route('ncr.update',$report),$this->payload(['version_no'=>$report->version_no]))->assertNotFound();
        $this->actingAs($other)->post(route('ncr.submit', $report), ['version_no' => $report->version_no])->assertNotFound();
        $this->assertSame('DRAFT', $report->fresh()->current_status);
        $this->assertSame($report->version_no, $report->fresh()->version_no);
        $this->actingAs($owner)->put(route('ncr.update',$report),$this->payload(['product_name'=>'Updated','version_no'=>$report->version_no]))->assertRedirect();$report->refresh();
        $this->actingAs($owner)->post(route('ncr.submit',$report),['version_no'=>$report->version_no])->assertRedirect();
        $this->assertSame('INITIAL_REVIEW',$report->fresh()->current_status);$this->assertDatabaseHas('ncr_status_history',['ncr_report_id'=>$report->id,'from_status'=>'DRAFT','to_status'=>'INITIAL_REVIEW','action_code'=>'SUBMIT']);
    }

    public function test_super_admin_can_edit_another_reporters_draft_without_changing_ownership_and_is_audited(): void
    {
        $owner = $this->user(['ncr.create', 'ncr.update']);
        $this->actingAs($owner)->post(route('ncr.store'), $this->payload())->assertRedirect();
        $report = NcrReport::firstOrFail();
        $admin = $this->user(['ncr.update']);
        $admin->assignRole(Role::findOrCreate('Super Admin'));

        $this->actingAs($admin)->get(route('ncr.edit', $report))->assertOk();
        $this->actingAs($admin)->put(route('ncr.update', $report), $this->payload([
            'problem_description' => 'Edited by Super Admin',
            'version_no' => $report->version_no,
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $report->refresh();
        $this->assertSame($owner->id, $report->reporter_id);
        $this->assertSame($owner->id, $report->created_by);
        $this->assertSame($owner->department_id, $report->reporter_department_id);
        $this->assertSame($admin->id, $report->updated_by);
        $this->assertSame(2, $report->version_no);
        $this->assertSame('Edited by Super Admin', $report->problem_description);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'ncr.updated',
            'auditable_type' => NcrReport::class,
            'auditable_id' => $report->id,
        ]);
        $audit = AuditLog::where('action', 'ncr.updated')->where('auditable_id', $report->id)->latest('id')->firstOrFail();
        $this->assertSame('DRAFT', $audit->old_values['current_status']);
        $this->assertSame('DRAFT', $audit->new_values['current_status']);
        $this->assertSame('Edited by Super Admin', $audit->new_values['problem_description']);
    }

    public function test_super_admin_can_edit_another_reporters_returned_draft(): void
    {
        $owner = $this->user(['ncr.create']);
        $this->actingAs($owner)->post(route('ncr.store'), $this->payload())->assertRedirect();
        $report = NcrReport::firstOrFail();
        $report->update(['current_status' => 'RETURNED_FOR_CORRECTION']);
        $admin = $this->user(['ncr.update']);
        $admin->assignRole(Role::findOrCreate('Super Admin'));

        $this->actingAs($admin)->get(route('ncr.edit', $report))->assertOk();
        $this->actingAs($admin)->put(route('ncr.update', $report), $this->payload([
            'problem_description' => 'Returned draft updated',
            'version_no' => $report->version_no,
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('RETURNED_FOR_CORRECTION', $report->fresh()->current_status);
        $this->assertSame('Returned draft updated', $report->fresh()->problem_description);
    }

    public function test_super_admin_with_submit_permission_can_submit_another_reporters_draft(): void
    {
        $owner = $this->user(['ncr.create']);
        $this->actingAs($owner)->post(route('ncr.store'), $this->payload())->assertRedirect();
        $report = NcrReport::firstOrFail();
        $admin = $this->user(['ncr.update', 'ncr.submit']);
        $admin->assignRole(Role::findOrCreate('Super Admin'));

        $this->actingAs($admin)->post(route('ncr.submit', $report), ['version_no' => $report->version_no])->assertRedirect();
        $report->refresh();
        $this->assertSame('INITIAL_REVIEW', $report->current_status);
        $this->assertSame(2, $report->version_no);
        $this->assertDatabaseHas('ncr_status_history', [
            'ncr_report_id' => $report->id,
            'action_code' => 'SUBMIT',
            'changed_by' => $admin->id,
        ]);
    }

    public function test_super_admin_uses_effective_submit_permission_from_gate_before(): void
    {
        Permission::findOrCreate('ncr.submit');
        $owner = $this->user(['ncr.create']);
        $this->actingAs($owner)->post(route('ncr.store'), $this->payload())->assertRedirect();
        $report = NcrReport::firstOrFail();
        $admin = $this->user(['ncr.view']);
        $admin->assignRole(Role::findOrCreate('Super Admin'));

        $this->actingAs($admin)->get(route('ncr.show', $report))
            ->assertOk()
            ->assertSee(route('ncr.submit', $report), false);
        $this->actingAs($admin)->post(route('ncr.submit', $report), ['version_no' => $report->version_no])->assertRedirect();
        $this->assertSame('INITIAL_REVIEW', $report->fresh()->current_status);
    }

    public function test_super_admin_can_submit_another_reporters_returned_draft(): void
    {
        $owner = $this->user(['ncr.create']);
        $this->actingAs($owner)->post(route('ncr.store'), $this->payload())->assertRedirect();
        $report = NcrReport::firstOrFail();
        $report->update(['current_status' => 'RETURNED_FOR_CORRECTION']);
        $admin = $this->user(['ncr.update']);
        $admin->assignRole(Role::findOrCreate('Super Admin'));

        $this->actingAs($admin)->post(route('ncr.submit', $report), ['version_no' => $report->version_no])->assertRedirect();
        $this->assertSame('INITIAL_REVIEW', $report->fresh()->current_status);
    }

    public function test_visible_non_owner_cannot_update_or_submit_draft(): void
    {
        $owner = $this->user(['ncr.create', 'ncr.update', 'ncr.submit']);
        $this->actingAs($owner)->post(route('ncr.store'), $this->payload())->assertRedirect();
        $report = NcrReport::firstOrFail();
        $viewer = $this->user(['ncr.view', 'ncr.view.all', 'ncr.update', 'ncr.submit']);

        $this->actingAs($viewer)->get(route('ncr.show', $report))->assertOk();
        $this->actingAs($viewer)->put(route('ncr.update', $report), $this->payload(['version_no' => $report->version_no]))->assertForbidden();
        $this->actingAs($viewer)->post(route('ncr.submit', $report), ['version_no' => $report->version_no])->assertForbidden();
        $this->assertSame('DRAFT', $report->fresh()->current_status);
        $this->assertSame($report->version_no, $report->fresh()->version_no);
    }

    public function test_owner_without_submit_permission_does_not_see_or_use_submit_action(): void
    {
        Permission::findOrCreate('ncr.submit');
        $owner = $this->user(['ncr.create', 'ncr.view']);
        $this->actingAs($owner)->post(route('ncr.store'), $this->payload())->assertRedirect();
        $report = NcrReport::firstOrFail();

        $this->actingAs($owner)->get(route('ncr.show', $report))
            ->assertOk()
            ->assertDontSee(route('ncr.submit', $report), false);
        $this->actingAs($owner)->post(route('ncr.submit', $report), ['version_no' => $report->version_no])->assertForbidden();
        $this->assertSame('DRAFT', $report->fresh()->current_status);
    }

    public function test_super_admin_cannot_open_or_update_draft_form_in_other_workflow_states(): void
    {
        $owner = $this->user(['ncr.create']);
        $this->actingAs($owner)->post(route('ncr.store'), $this->payload())->assertRedirect();
        $report = NcrReport::firstOrFail();
        $admin = $this->user(['ncr.update']);
        $admin->assignRole(Role::findOrCreate('Super Admin'));

        foreach (['INITIAL_REVIEW', 'PENDING_MANAGER_APPROVAL', 'CLOSED'] as $status) {
            $report->update(['current_status' => $status]);
            $this->actingAs($admin)->get(route('ncr.edit', $report))->assertStatus(409);
            $this->actingAs($admin)->put(route('ncr.update', $report), $this->payload([
                'version_no' => $report->version_no,
            ]))->assertStatus(409);
            $report->refresh();
            $this->assertSame($status, $report->current_status);
            $this->assertSame(1, $report->version_no);
        }
    }
    public function test_draft_is_hidden_from_everyone_except_its_creator():void
    {
        Storage::fake('local');
        $owner=$this->user(['ncr.create','ncr.view']);
        $this->actingAs($owner)->post(route('ncr.store'),$this->payload()+['attachments'=>[UploadedFile::fake()->create('private.pdf',10,'application/pdf')]]);
        $report=NcrReport::firstOrFail();$attachment=$report->attachments()->firstOrFail();
        $this->actingAs($owner)->get(route('ncr.edit', $report))->assertForbidden();
        $other=$this->user(['ncr.view']);
        $this->actingAs($other)->get(route('ncr.index'))->assertOk()->assertDontSee($report->ncr_no);
        $this->actingAs($other)->get(route('ncr.show',$report))->assertNotFound();
        $this->actingAs($other)->get(route('ncr.edit', $report))->assertNotFound();
        $this->actingAs($other)->get(route('ncr.pdf',$report))->assertNotFound();
        $this->actingAs($other)->get(route('ncr.pdf',['ncr'=>$report,'preview'=>1]))->assertNotFound();
        $this->actingAs($other)->get(route('ncr.attachments.download',[$report,$attachment]))->assertNotFound();
        $this->actingAs($owner)->get(route('ncr.index'))->assertOk()->assertSee($report->ncr_no);
        $this->actingAs($owner)->get(route('ncr.show',$report))->assertOk();
    }
    public function test_report_attachment_preview_is_inline_for_images_only_to_visible_users():void
    {
        Storage::fake('local');
        $owner=$this->user(['ncr.create','ncr.view']);
        $this->actingAs($owner)->post(route('ncr.store'),$this->payload()+['attachments'=>[UploadedFile::fake()->image('defect.png',20,20)]]);
        $report=NcrReport::firstOrFail();$attachment=$report->attachments()->firstOrFail();
        $previewUrl=route('ncr.attachments.download',[$report,$attachment,'preview'=>1]);

        $this->actingAs($owner)->get(route('ncr.show',$report))->assertOk()
            ->assertSee('ncr-report-attachment__thumb',false)
            ->assertSee(e($previewUrl),false)
            ->assertSee('data-ncr-dialog-open="attachment-preview-'.$attachment->id.'"',false)
            ->assertSee('id="attachment-preview-'.$attachment->id.'"',false);

        $preview=$this->actingAs($owner)->get($previewUrl)->assertOk();
        $this->assertStringStartsWith('inline',(string)$preview->headers->get('Content-Disposition'));
        $this->assertSame('image/png',$preview->headers->get('Content-Type'));
        $this->assertSame('nosniff',$preview->headers->get('X-Content-Type-Options'));

        $download=$this->actingAs($owner)->get(route('ncr.attachments.download',[$report,$attachment]))->assertOk();
        $this->assertStringStartsWith('attachment',(string)$download->headers->get('Content-Disposition'));

        $this->actingAs($this->user(['ncr.view']))->get($previewUrl)->assertNotFound();
    }
    public function test_stale_version_is_rejected_with_conflict():void
    {
        $user=$this->user(['ncr.create','ncr.update']);$this->actingAs($user)->post(route('ncr.store'),$this->payload());$report=NcrReport::firstOrFail();
        $this->actingAs($user)->put(route('ncr.update',$report),$this->payload(['version_no'=>999]))->assertStatus(409);
    }
    private function user(array $permissions):User{$u=User::factory()->create(['department_id'=>$this->department->id]);foreach($permissions as $p)$u->givePermissionTo(Permission::findOrCreate($p));return $u;}
    private function payload(array $overrides=[]):array
    {
        $item=['product_id'=>$this->product->id,'product_code'=>'P001','product_name'=>'Product A','lot_no'=>'LOT-1','defect_quantity'=>2,'total_quantity'=>10,'unit_name'=>'PCS','problem_description'=>'พบความผิดปกติ'];
        foreach(['product_id','product_code','product_name','lot_no','po_no','batch_no','defect_quantity','total_quantity','unit_name'] as $field)if(array_key_exists($field,$overrides))$item[$field]=$overrides[$field];
        return array_merge(['report_date'=>'2026-08-20','found_date'=>'2026-08-20','related_department_id' => \App\Models\Department::query()->value('id'), 'problem_type_id'=>$this->problemType->id,'severity_level_id'=>$this->severity->id,'problem_description'=>'พบความผิดปกติ','customer_id'=>$this->customer->id,'items'=>[$item]],$overrides);
    }
}
