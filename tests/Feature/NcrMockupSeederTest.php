<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Database\Seeders\NcrFoundationSeeder;
use Database\Seeders\NcrMockupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NcrMockupSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        putenv('VERTEXPL_MOCK_PASSWORD=Mock-Seeder-Test-9!');
        $_ENV['VERTEXPL_MOCK_PASSWORD'] = $_SERVER['VERTEXPL_MOCK_PASSWORD'] = 'Mock-Seeder-Test-9!';
        $this->seed(NcrFoundationSeeder::class);
    }

    public function test_fresh_install_creates_active_mgmt_and_qc_departments(): void
    {
        $this->seed(NcrMockupSeeder::class);

        foreach (['MGMT', 'QC'] as $code) {
            $this->assertTrue((bool) Department::where('code', $code)->value('is_active'), "{$code} should be active");
        }
        foreach (['MOCK-NCR-PROD', 'MOCK-NCR-ENG', 'MOCK-NCR-WH', 'MOCK-NCR-PRC'] as $code) {
            $this->assertFalse((bool) Department::where('code', $code)->value('is_active'), "{$code} should stay inactive");
        }
        $this->assertDatabaseMissing('departments', ['code' => 'MOCK-NCR-MGMT']);
        $this->assertDatabaseMissing('departments', ['code' => 'MOCK-NCR-QA']);
        $this->assertSame('QC', User::where('email', 'qa.supervisor01@mock.vertexpl.local')->first()->department->code);
        $this->assertSame('MGMT', User::where('email', 'plant.manager01@mock.vertexpl.local')->first()->department->code);
    }

    public function test_existing_legacy_departments_are_renamed_and_reactivated_in_place(): void
    {
        $mgmt = Department::create(['code' => 'MOCK-NCR-MGMT', 'name_th' => 'ฝ่ายบริหาร', 'is_active' => false]);
        $qa = Department::create(['code' => 'MOCK-NCR-QA', 'name_th' => 'ฝ่ายควบคุมคุณภาพ / ประกันคุณภาพ', 'is_active' => false]);

        $this->seed(NcrMockupSeeder::class);

        $this->assertSame('MGMT', $mgmt->fresh()->code);
        $this->assertTrue((bool) $mgmt->fresh()->is_active);
        $this->assertSame('QC', $qa->fresh()->code);
        $this->assertTrue((bool) $qa->fresh()->is_active);
        $this->assertSame(1, Department::whereIn('code', ['MGMT', 'MOCK-NCR-MGMT'])->count());
        $this->assertSame(1, Department::whereIn('code', ['QC', 'MOCK-NCR-QA'])->count());
    }
}
