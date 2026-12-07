<?php

namespace Tests\Feature;

use App\Livewire\AnalysisFormBuilder;
use App\Livewire\ChemicalInventoryTable;
use App\Models\AnalysisParameter;
use App\Models\Chemical;
use App\Models\ClearanceForm;
use App\Models\EquipmentReport;
use App\Models\Invoice;
use App\Models\LabLogbook;
use App\Models\LabRegistration;
use App\Models\User;
use App\Models\UserNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SoilLabWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_login_with_qwerty_and_view_dashboard_with_header_metrics(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'qwerty',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk()
            ->assertSee('CPU Usage')
            ->assertSee('Storage')
            ->assertSee('id="cpu-percent"', false)
            ->assertSee('id="storage-percent"', false)
            ->assertSee('id="live-clock"', false);
    }

    public function test_system_metrics_api_returns_expected_json(): void
    {
        $response = $this->getJson('/api/system-metrics');

        $response->assertOk()
            ->assertJsonStructure([
                'cpu_percent',
                'storage_percent',
                'storage_used_gb',
                'storage_total_gb',
                'server_date',
                'server_time',
                'updated_at',
            ]);
    }

    public function test_full_soil_lab_workflow_end_to_end(): void
    {
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();
        $plp = User::where('username', 'plp')->firstOrFail();
        $kps = User::where('username', 'kps')->firstOrFail();
        $bendahara = User::where('username', 'bendahara')->firstOrFail();
        $param = AnalysisParameter::where('code', 'SL-PH')->firstOrFail();
        $chemical = Chemical::where('code', 'CHM-008')->firstOrFail();
        $initialChemStock = (float) $chemical->stock_qty;

        // 1. Mahasiswa daftar
        $this->actingAs($mhs)->post('/registrations', [
            'student_name' => $mhs->name,
            'student_nim' => '210301001',
            'prodi' => 'Ilmu Tanah',
            'phone' => '081311112222',
            'research_title' => 'Pengujian pH Tanah Gambut Rawa',
            'supervisor_name' => 'Dr. Ir. Ahmad Fauzi',
            'sample_type' => 'Tanah Gambut',
            'sample_origin' => 'Ogan Ilir',
            'sample_count' => 4,
            'planned_start_date' => now()->toDateString(),
            'planned_end_date' => now()->addDays(10)->toDateString(),
        ])->assertRedirect();

        $reg = LabRegistration::where('research_title', 'Pengujian pH Tanah Gambut Rawa')->firstOrFail();
        $this->assertSame('pending_plp', $reg->status);

        // 2. Approve PLP
        $this->actingAs($plp)->post("/registrations/{$reg->id}/approve-plp", [
            'plp_note' => 'Jadwal tersedia',
        ])->assertRedirect();
        $reg->refresh();
        $this->assertSame('pending_kps', $reg->status);

        // 3. Approve KPS
        $this->actingAs($kps)->post("/registrations/{$reg->id}/approve-kps", [
            'kps_note' => 'Silakan isi form',
        ])->assertRedirect();
        $reg->refresh();
        $this->assertSame('approved_for_form', $reg->status);

        // 4. Isi FORM Analisis via Livewire (otomatis masuk in_lab & terbit Invoice Prodi)
        $this->actingAs($mhs);
        Livewire::test(AnalysisFormBuilder::class, ['registration' => $reg])
            ->set('rows', [[
                'analysis_parameter_id' => (string) $param->id,
                'sample_code' => 'GMB-01..04',
                'sample_quantity' => 4,
                'unit_price' => (float) $param->price,
                'notes' => '',
            ]])
            ->set('chemicalFee', 25000)
            ->call('saveForm')
            ->assertHasNoErrors();

        $reg->refresh();
        $this->assertSame('in_lab', $reg->status);
        $this->assertNotNull($reg->invoice);
        $this->assertEquals(4 * (float) $param->price + 25000, (float) $reg->invoice->total_amount);

        // 5. Wajib mengisi Logbook (otomatis potong stok kimia)
        $this->actingAs($mhs)->post('/logbooks', [
            'lab_registration_id' => $reg->id,
            'log_date' => now()->toDateString(),
            'check_in_time' => '09:00',
            'check_out_time' => '11:30',
            'activity' => 'Kalibrasi dan pengukuran pH H2O & KCl',
            'equipment_used' => 'pH Meter Digital',
            'chemical_id' => $chemical->id,
            'chemical_qty_used' => 10,
            'lab_condition' => 'Bersih & Rapi',
        ])->assertRedirect();

        $chemical->refresh();
        $this->assertEquals($initialChemStock - 10, (float) $chemical->stock_qty);

        $logbook = LabLogbook::where('lab_registration_id', $reg->id)->firstOrFail();
        $this->actingAs($plp)->post("/logbooks/{$logbook->id}/verify")->assertRedirect();
        $this->assertNotNull($logbook->fresh()->plp_verified_at);

        // 6. Input Hasil Analisa & Selesaikan
        $item = $reg->items()->firstOrFail();
        $this->actingAs($plp)->post("/registrations/{$reg->id}/results", [
            'results' => [
                $item->id => [
                    'result_value' => '4.12',
                    'result_interpretation' => 'Sangat Masam',
                ],
            ],
            'analysis_summary' => 'Tanah gambut sangat masam.',
            'mark_completed' => '1',
        ])->assertRedirect();

        $reg->refresh();
        $this->assertSame('analysis_completed', $reg->status);
        $this->assertNotNull($reg->certificate_number);

        // 7. Bendahara verifikasi pembayaran Invoice Prodi
        $invoice = $reg->invoice;
        $this->actingAs($bendahara)->post("/invoices/{$invoice->id}/mark-paid", [
            'paid_amount' => (float) $invoice->total_amount,
            'payment_method' => 'Transfer Virtual Account Prodi',
        ])->assertRedirect();
        $this->assertSame('paid', $invoice->fresh()->status);

        // 8. Serahkan Laporan Alat Lengkap & Kondisinya + Verifikasi PLP
        $this->actingAs($mhs)->post('/equipment-reports', [
            'lab_registration_id' => $reg->id,
            'equipment_name' => 'pH Meter Digital & Gelas Piala',
            'equipment_code' => 'ALT-PH-01',
            'quantity' => 4,
            'condition_before' => 'baik',
            'condition_after' => 'baik',
            'condition_notes' => 'Alat lengkap dan bersih',
        ])->assertRedirect();

        $report = EquipmentReport::where('lab_registration_id', $reg->id)->firstOrFail();
        $this->actingAs($plp)->post("/equipment-reports/{$report->id}/verify", [
            'verification_status' => 'verified',
        ])->assertRedirect();
        $this->assertSame('verified', $report->fresh()->verification_status);

        // 9. Form Bebas Tanggungan + 3 Paraf (PLP, Bendahara, KPS)
        $this->actingAs($mhs)->post('/clearance', [
            'lab_registration_id' => $reg->id,
        ])->assertRedirect();

        $clearance = ClearanceForm::where('lab_registration_id', $reg->id)->firstOrFail();
        $this->actingAs($plp)->post("/clearance/{$clearance->id}/paraf/plp")->assertRedirect();
        $this->actingAs($bendahara)->post("/clearance/{$clearance->id}/paraf/bendahara")->assertRedirect();
        $this->actingAs($kps)->post("/clearance/{$clearance->id}/paraf/kps")->assertRedirect();

        $clearance->refresh();
        $reg->refresh();
        $this->assertTrue($clearance->isFullySigned());
        $this->assertSame('approved', $clearance->status);
        $this->assertSame('completed', $reg->status);
    }

    public function test_pdf_and_excel_exports_succeed(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $reg = LabRegistration::where('registration_code', 'SL-2026-0001')->firstOrFail();
        $invoice = Invoice::firstOrFail();
        $clearance = ClearanceForm::firstOrFail();

        $this->actingAs($admin);

        // 4 DomPDF routes
        $this->get("/registrations/{$reg->id}/certificate/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get("/invoices/{$invoice->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get("/clearance/{$clearance->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get('/logbooks/export/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 5 Laravel Excel routes
        $this->get('/registrations/export/excel')->assertOk();
        $this->get('/logbooks/export/excel')->assertOk();
        $this->get('/chemicals/export/excel')->assertOk();
        $this->get('/invoices/export/excel')->assertOk();
        $this->get('/equipment-reports/export/excel')->assertOk();
    }

    public function test_chemicals_and_user_notes_crud_work(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $this->post('/chemicals', [
            'code' => 'CHM-TEST-99',
            'name' => 'Reagen Uji Baru',
            'formula' => 'Na2CO3',
            'category' => 'Garam',
            'stock_qty' => 500,
            'min_stock' => 100,
            'unit' => 'gram',
            'unit_price' => 1500,
        ])->assertRedirect('/chemicals');

        $chem = Chemical::where('code', 'CHM-TEST-99')->firstOrFail();
        Livewire::test(ChemicalInventoryTable::class)
            ->call('openAdjust', $chem->id, 'in')
            ->set('adjustQty', '50')
            ->call('saveAdjust')
            ->assertHasNoErrors();

        $this->assertEquals(550, (float) $chem->fresh()->stock_qty);

        $this->post('/notes', [
            'category' => 'catatan',
            'title' => 'Catatan Uji Lab',
            'content' => 'Semua alat terkalibrasi.',
            'priority' => 'normal',
            'is_pinned' => '1',
        ])->assertRedirect();

        $this->assertTrue(UserNote::where('title', 'Catatan Uji Lab')->exists());
    }
}
