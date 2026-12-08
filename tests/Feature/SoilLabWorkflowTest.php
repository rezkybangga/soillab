<?php

namespace Tests\Feature;

use App\Livewire\AnalysisFormBuilder;
use App\Livewire\ChemicalInventoryTable;
use App\Models\AnalysisChemicalItem;
use App\Models\AnalysisParameter;
use App\Models\Chemical;
use App\Models\ClearanceForm;
use App\Models\EquipmentFine;
use App\Models\EquipmentReport;
use App\Models\Invoice;
use App\Models\LabEquipment;
use App\Models\LabLogbook;
use App\Models\LabRegistration;
use App\Models\LabRoom;
use App\Models\User;
use App\Models\UserNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

        // 1. Mahasiswa daftar (dari Universitas luar)
        $this->actingAs($mhs)->post('/registrations', [
            'student_name' => $mhs->name,
            'student_nim' => '210301001',
            'prodi' => 'Ilmu Tanah',
            'institution_type' => 'other',
            'university_other' => 'Universitas Brawijaya',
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
        $this->assertSame('Universitas Brawijaya', $reg->university);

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

        // 4. Isi FORM Analisis + pilih bahan kimia dari stok via Livewire (otomatis hitung & terbit Invoice Prodi)
        $this->actingAs($mhs);
        Livewire::test(AnalysisFormBuilder::class, ['registration' => $reg])
            ->set('rows', [[
                'analysis_parameter_id' => (string) $param->id,
                'sample_code' => 'GMB-01..04',
                'sample_quantity' => 4,
                'unit_price' => (float) $param->price,
                'notes' => '',
            ]])
            ->call('addChemicalRow')
            ->set('chemicalRows.0.chemical_id', (string) $chemical->id)
            ->set('chemicalRows.0.quantity', 5)
            ->call('saveForm')
            ->assertHasNoErrors();

        $reg->refresh();
        $expectedChemFee = 5 * (float) $chemical->unit_price;
        $this->assertSame('in_lab', $reg->status);
        $this->assertNotNull($reg->invoice);
        $this->assertEquals(1, $reg->chemicalItems()->count());
        $this->assertEquals($expectedChemFee, (float) $reg->invoice->chemical_fee);
        $this->assertEquals(4 * (float) $param->price + $expectedChemFee, (float) $reg->invoice->total_amount);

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

    public function test_student_registration_requires_admin_or_plp_approval_before_login(): void
    {
        // Mahasiswa luar UNEJ mendaftar akun baru
        $this->post('/register', [
            'name' => 'Bima Sakti',
            'username' => 'bima_ugm',
            'email' => 'bima@ugm.ac.id',
            'nim_nip' => '22009911',
            'institution_type' => 'other',
            'university_other' => 'Universitas Gadjah Mada',
            'prodi' => 'Ilmu Tanah',
            'phone' => '081299998888',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/login');

        $this->assertGuest();

        $newUser = User::where('username', 'bima_ugm')->firstOrFail();
        $this->assertSame('pending', $newUser->approval_status);
        $this->assertFalse($newUser->is_active);
        $this->assertSame('Universitas Gadjah Mada', $newUser->university);

        // Belum di-approve -> login gagal
        $this->post('/login', [
            'login' => 'bima_ugm',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // Approve oleh PLP (bisa juga oleh Admin)
        $plp = User::where('username', 'plp')->firstOrFail();
        $this->actingAs($plp)->post("/users/{$newUser->id}/approve")->assertRedirect();
        $this->post('/logout');

        $newUser->refresh();
        $this->assertSame('approved', $newUser->approval_status);
        $this->assertTrue($newUser->is_active);

        // Setelah di-approve -> mahasiswa bisa login dan diarahkan ke Kalender Lab (bukan Dashboard)
        $this->post('/login', [
            'login' => 'bima_ugm',
            'password' => 'rahasia123',
        ])->assertRedirect('/calendar');
        $this->assertAuthenticatedAs($newUser);
    }

    public function test_chemical_role_permissions_mahasiswa_readonly_plp_and_admin_can_crud(): void
    {
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();
        $plp = User::where('username', 'plp')->firstOrFail();
        $chem = Chemical::firstOrFail();

        // Mahasiswa tidak dapat mengakses menu Stok Bahan Kimia (halaman maupun mutasi)
        $this->actingAs($mhs)->get('/chemicals')->assertForbidden();
        $this->actingAs($mhs)->get('/chemicals/logs')->assertForbidden();
        $this->actingAs($mhs)->get('/chemicals/export/excel')->assertForbidden();
        $this->actingAs($mhs)->get('/chemicals/create')->assertForbidden();
        $this->actingAs($mhs)->post('/chemicals', ['code' => 'X1'])->assertForbidden();
        $this->actingAs($mhs)->get("/chemicals/{$chem->id}/edit")->assertForbidden();
        $this->actingAs($mhs)->delete("/chemicals/{$chem->id}")->assertForbidden();

        // PLP dapat mengakses stok, tambah bahan & kurangi stok
        $this->actingAs($plp)->get('/chemicals')->assertOk();
        $this->actingAs($plp)->post('/chemicals', [
            'code' => 'CHM-PLP-01',
            'name' => 'Reagen PLP Test',
            'formula' => 'KOH',
            'category' => 'Basa Kuat',
            'stock_qty' => 200,
            'min_stock' => 50,
            'unit' => 'gram',
            'unit_price' => 1100,
        ])->assertRedirect('/chemicals');

        $plpChem = Chemical::where('code', 'CHM-PLP-01')->firstOrFail();
        Livewire::actingAs($plp)->test(ChemicalInventoryTable::class)
            ->call('openAdjust', $plpChem->id, 'out')
            ->set('adjustQty', '30')
            ->call('saveAdjust')
            ->assertHasNoErrors();

        $this->assertEquals(170, (float) $plpChem->fresh()->stock_qty);

        // Mahasiswa tidak bisa render/mutasi stok via Livewire
        Livewire::actingAs($mhs)->test(ChemicalInventoryTable::class)
            ->assertForbidden();
    }

    public function test_analysis_parameters_crud_for_admin_and_plp(): void
    {
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();
        $plp = User::where('username', 'plp')->firstOrFail();

        // Mahasiswa tidak boleh tambah/edit/hapus parameter
        $this->actingAs($mhs)->post('/parameters', ['code' => 'NO'])->assertForbidden();

        // PLP tambah parameter baru
        $this->actingAs($plp)->post('/parameters', [
            'code' => 'SL-DHL',
            'name' => 'Daya Hantar Listrik',
            'method' => 'EC Meter 1:5',
            'unit' => 'dS/m',
            'price' => 40000,
            'estimated_days' => 2,
        ])->assertRedirect();

        $param = AnalysisParameter::where('code', 'SL-DHL')->firstOrFail();

        // PLP edit parameter
        $this->actingAs($plp)->put("/parameters/{$param->id}", [
            'code' => 'SL-DHL',
            'name' => 'Daya Hantar Listrik (EC)',
            'method' => 'EC Meter 1:5',
            'unit' => 'dS/m',
            'price' => 45000,
            'estimated_days' => 2,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('Daya Hantar Listrik (EC)', $param->fresh()->name);
        $this->assertEquals(45000, (float) $param->fresh()->price);

        // PLP delete parameter yang belum dipakai
        $this->actingAs($plp)->delete("/parameters/{$param->id}")->assertRedirect();
        $this->assertNull(AnalysisParameter::find($param->id));

        // Parameter yang sudah dipakai di FORM Analisis tidak boleh terhapus
        $usedParam = AnalysisParameter::where('code', 'SL-PH')->firstOrFail();
        $this->actingAs($plp)->delete("/parameters/{$usedParam->id}")->assertRedirect();
        $this->assertNotNull(AnalysisParameter::find($usedParam->id));
    }

    public function test_calendar_monitoring_accessible_by_all_roles_with_green_and_yellow_statuses(): void
    {
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        // Semua role dapat mengakses halaman kalender dan endpoint events
        $this->actingAs($mhs)->get('/calendar')->assertOk()
            ->assertSee('Kalender Monitoring Pengguna Laboratorium')
            ->assertSee('Sudah di-ACC PLP');

        $this->actingAs($admin)->get('/calendar')->assertOk();

        $eventsResp = $this->actingAs($mhs)->getJson('/calendar/events')->assertOk();
        $events = collect($eventsResp->json());

        // SL-2026-0001 sudah ACC PLP -> hijau (#16a34a)
        $approvedEvent = $events->firstWhere('extendedProps.registration_code', 'SL-2026-0001');
        $this->assertNotNull($approvedEvent);
        $this->assertSame('#16a34a', $approvedEvent['backgroundColor']);
        $this->assertSame('approved', $approvedEvent['extendedProps']['acc_status']);

        // SL-2026-0004 belum ACC PLP -> kuning (#f59e0b)
        $pendingEvent = $events->firstWhere('extendedProps.registration_code', 'SL-2026-0004');
        $this->assertNotNull($pendingEvent);
        $this->assertSame('#f59e0b', $pendingEvent['backgroundColor']);
        $this->assertSame('pending', $pendingEvent['extendedProps']['acc_status']);
    }

    public function test_profile_photo_upload_on_register_and_profile_page_for_all_roles(): void
    {
        $photo = UploadedFile::fake()->image('avatar.png', 400, 400);

        // Mahasiswa mendaftar dengan unggah foto
        $this->post('/register', [
            'name' => 'Rani Kusuma',
            'username' => 'rani_foto',
            'email' => 'rani@unej.ac.id',
            'nim_nip' => '230301099',
            'institution_type' => 'unej',
            'prodi' => 'Ilmu Tanah',
            'profile_photo' => $photo,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/login');

        $newUser = User::where('username', 'rani_foto')->firstOrFail();
        $this->assertNotNull($newUser->profile_photo);
        $this->assertStringStartsWith('data:image/', $newUser->profile_photo);

        // Admin & Mahasiswa bisa mengakses /profile serta unggah & hapus foto
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/profile')->assertOk()->assertSee('Foto Profil Saya');
        $this->actingAs($admin)->post('/profile/photo', [
            'profile_photo' => UploadedFile::fake()->image('admin_pic.jpg', 300, 300),
        ])->assertRedirect();

        $admin->refresh();
        $this->assertNotNull($admin->profile_photo);
        $this->assertStringStartsWith('data:image/', $admin->profile_photo);

        $this->actingAs($admin)->get('/profile')
            ->assertOk()
            ->assertSee("/media/users/{$admin->id}/photo", false)
            ->assertDontSee('src="data:image/', false);

        $mediaRes = $this->actingAs($admin)->get("/media/users/{$admin->id}/photo")->assertOk();
        $this->assertStringStartsWith('image/', (string) $mediaRes->headers->get('content-type'));

        $this->actingAs($admin)->delete('/profile/photo')->assertRedirect();
        $this->assertNull($admin->fresh()->profile_photo);

        // Mahasiswa yang sudah di-approve juga bisa unggah foto di /profile
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();
        $this->actingAs($mhs)->post('/profile/photo', [
            'profile_photo' => UploadedFile::fake()->image('mhs_pic.png', 250, 250),
        ])->assertRedirect();
        $this->assertNotNull($mhs->fresh()->profile_photo);
    }

    public function test_equipment_assets_and_logbook_dropdown_with_extra_chemicals_auto_updates_invoice(): void
    {
        $plp = User::where('username', 'plp')->firstOrFail();
        $mhs2 = User::where('username', 'mahasiswa2')->firstOrFail();

        // PLP menambahkan aset alat lab baru
        $this->actingAs($plp)->post('/equipments', [
            'code' => 'ALT-TEST-09',
            'name' => 'Flame Photometer Digital',
            'category' => 'Instrumen Kimia',
            'quantity' => 2,
            'available_qty' => 2,
            'condition' => 'baik',
            'location' => 'Meja C2',
            'replacement_cost' => 3500000,
        ])->assertRedirect('/equipments');

        $eq = LabEquipment::where('code', 'ALT-TEST-09')->firstOrFail();

        // Mahasiswa melihat halaman logbook (ada dropdown aset alat & bahan FORM Analisis otomatis)
        $reg2 = LabRegistration::where('registration_code', 'SL-2026-0002')->firstOrFail();
        $initialInvoiceTotal = (float) $reg2->invoice->total_amount;

        $this->actingAs($mhs2)->get('/logbooks')->assertOk()
            ->assertSee('ALT-TEST-09')
            ->assertSee('+ Tambah Bahan');

        // Mahasiswa mengisi logbook dengan memilih aset alat + kondisi + tambahan bahan (+)
        $chem = Chemical::where('code', 'CHM-001')->firstOrFail();
        $initialStock = (float) $chem->stock_qty;

        $this->actingAs($mhs2)->post('/logbooks', [
            'lab_registration_id' => $reg2->id,
            'log_date' => now()->toDateString(),
            'check_in_time' => '10:00',
            'check_out_time' => '12:00',
            'activity' => 'Pengukuran kalium tambahan',
            'lab_equipment_id' => $eq->id,
            'equipment_condition' => 'baik',
            'lab_condition' => 'Bersih & Rapi',
            'extra_chemicals' => [
                ['chemical_id' => $chem->id, 'quantity' => 100],
            ],
        ])->assertRedirect();

        $chem->refresh();
        $this->assertEquals($initialStock - 100, (float) $chem->stock_qty);

        $expectedExtraFee = 100 * (float) $chem->unit_price;
        $invoice = $reg2->invoice->fresh();
        $this->assertEquals($expectedExtraFee, (float) $invoice->extra_chemical_fee);
        $this->assertEquals($initialInvoiceTotal + $expectedExtraFee, (float) $invoice->total_amount);

        // Invoice Web & PDF menampilkan nama, NIM, prodi, universitas, tambahan bahan, & TTD mahasiswa
        $this->actingAs($mhs2)->get("/invoices/{$invoice->id}")
            ->assertOk()
            ->assertSee($reg2->student_name)
            ->assertSee($reg2->student_nim)
            ->assertSee($reg2->university)
            ->assertSee('Mahasiswa Yang Bersangkutan')
            ->assertSee($chem->name);

        $this->actingAs($mhs2)->get("/invoices/{$invoice->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_equipment_fines_access_control_and_invoice_dashboard_sync(): void
    {
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();
        $kps = User::where('username', 'kps')->firstOrFail();
        $plp = User::where('username', 'plp')->firstOrFail();
        $kalab = User::where('username', 'kalab')->firstOrFail();
        $bendahara = User::where('username', 'bendahara')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        // Mahasiswa & KPS tidak dapat mengakses menu denda; mahasiswa tidak mengakses dashboard
        $this->actingAs($mhs)->get('/fines')->assertForbidden();
        $this->actingAs($kps)->get('/fines')->assertForbidden();
        $this->actingAs($mhs)->get('/dashboard')->assertRedirect('/calendar');
        $this->actingAs($mhs)->get('/calendar')->assertOk()->assertDontSee('Denda Alat');

        // PLP, Kepala Lab, Bendahara, Admin bisa mengakses /fines
        $this->actingAs($plp)->get('/fines')->assertOk();
        $this->actingAs($kalab)->get('/fines')->assertOk();
        $this->actingAs($bendahara)->get('/fines')->assertOk();
        $this->actingAs($admin)->get('/fines')->assertOk();

        // PLP membebankan denda kerusakan alat ke SL-2026-0002
        $reg2 = LabRegistration::where('registration_code', 'SL-2026-0002')->firstOrFail();
        $eq = LabEquipment::firstOrFail();
        $beforeTotal = (float) $reg2->invoice->total_amount;

        $this->actingAs($plp)->post('/fines', [
            'lab_registration_id' => $reg2->id,
            'lab_equipment_id' => $eq->id,
            'damage_level' => 'rusak_ringan',
            'description' => 'Elektroda retak saat digunakan',
            'amount' => 250000,
        ])->assertRedirect('/fines');

        $fine = EquipmentFine::where('lab_registration_id', $reg2->id)->firstOrFail();
        $this->assertEquals(250000, (float) $fine->amount);
        $this->assertEquals(250000, (float) $reg2->invoice->fresh()->fine_fee);
        $this->assertEquals($beforeTotal + 250000, (float) $reg2->invoice->fresh()->total_amount);

        // Dashboard menampilkan total denda
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Total Denda Kerusakan Alat Lab')
            ->assertSee('250.000');

        // Bendahara melunasi denda
        $this->actingAs($bendahara)->post("/fines/{$fine->id}/mark-paid", [
            'payment_method' => 'Tunai Bendahara Prodi',
        ])->assertRedirect('/fines');

        $this->assertSame('paid', $fine->fresh()->status);
    }

    public function test_login_page_shows_unej_logo_and_hides_quick_access_accounts(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('/images/logo-unej.png', false)
            ->assertSee('Masuk ke SoilLab')
            ->assertDontSee('Akun Akses Cepat')
            ->assertDontSee('qwerty');

        $this->get('/register')
            ->assertOk()
            ->assertSee('/images/logo-unej.png', false);
    }

    public function test_mahasiswa_hidden_menus_and_blocked_routes(): void
    {
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();

        $this->actingAs($mhs)->get('/')->assertRedirect('/calendar');
        $this->actingAs($mhs)->get('/dashboard')->assertRedirect('/calendar');
        $this->actingAs($mhs)->get('/chemicals')->assertForbidden();
        $this->actingAs($mhs)->get('/parameters')->assertForbidden();

        $calendarRes = $this->actingAs($mhs)->get('/calendar')->assertOk();
        $calendarRes->assertSee('Kalender Lab')
            ->assertSee('Aset Alat Lab')
            ->assertSee('Laporan Alat')
            ->assertSee('Catatan Pengguna')
            ->assertDontSee('Stok Bahan Kimia')
            ->assertDontSee('Parameter & Tarif Uji')
            ->assertDontSee('route(\'dashboard\')')
            ->assertDontSee('href="http://localhost/dashboard"', false);
    }

    public function test_lab_equipment_photo_upload_update_and_removal(): void
    {
        $plp = User::where('username', 'plp')->firstOrFail();
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();
        $photo = UploadedFile::fake()->image('alat_foto.png', 240, 180);

        $this->actingAs($plp)->post('/equipments', [
            'code' => 'ALT-FOTO-01',
            'name' => 'Spektrofotometer Foto Test',
            'category' => 'Instrumen Analitik',
            'quantity' => 2,
            'available_qty' => 2,
            'condition' => 'baik',
            'location' => 'Meja A2',
            'replacement_cost' => 1250000,
            'photo' => $photo,
        ])->assertRedirect('/equipments');

        $eq = LabEquipment::where('code', 'ALT-FOTO-01')->firstOrFail();
        $this->assertNotNull($eq->photo);
        $this->assertStringStartsWith('data:image/', $eq->photo);

        $this->actingAs($mhs)->get('/equipments')
            ->assertOk()
            ->assertSee('ALT-FOTO-01')
            ->assertSee('photoEqModal' . $eq->id)
            ->assertSee("/media/equipments/{$eq->id}/photo", false)
            ->assertDontSee('src="data:image/', false);

        $eqMediaRes = $this->actingAs($mhs)->get("/media/equipments/{$eq->id}/photo")->assertOk();
        $this->assertStringStartsWith('image/', (string) $eqMediaRes->headers->get('content-type'));

        $this->actingAs($plp)->put("/equipments/{$eq->id}", [
            'code' => $eq->code,
            'name' => $eq->name,
            'category' => $eq->category,
            'quantity' => $eq->quantity,
            'available_qty' => $eq->available_qty,
            'condition' => $eq->condition,
            'location' => $eq->location,
            'replacement_cost' => 1250000,
            'remove_photo' => '1',
        ])->assertRedirect('/equipments');

        $this->assertNull($eq->fresh()->photo);
    }

    public function test_notes_and_equipment_reports_render_modal_triggers(): void
    {
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();

        $this->actingAs($mhs)->get('/notes')
            ->assertOk()
            ->assertSee('data-bs-target="#createNoteModal"', false)
            ->assertSee('id="createNoteModal"', false);

        $this->actingAs($mhs)->get('/equipment-reports')
            ->assertOk()
            ->assertSee('data-bs-target="#createEquipmentReportModal"', false)
            ->assertSee('id="createEquipmentReportModal"', false);

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/users')
            ->assertOk()
            ->assertSee('Buat Pengguna Baru')
            ->assertSee('data-bs-target="#createUserModal"', false)
            ->assertSee('id="createUserModal"', false);

        $this->actingAs($admin)->get('/parameters')
            ->assertOk()
            ->assertSee('Buat Parameter')
            ->assertSee('data-bs-target="#createParameterModal"', false)
            ->assertSee('id="createParameterModal"', false);

        $this->actingAs($admin)->get('/equipments')
            ->assertOk()
            ->assertSee('Tambah Alat Baru')
            ->assertSee('data-bs-target="#createEquipmentModal"', false)
            ->assertSee('id="createEquipmentModal"', false);

        $this->actingAs($admin)->get('/fines')
            ->assertOk()
            ->assertSee('Buat Denda')
            ->assertSee('data-bs-target="#createFineModal"', false)
            ->assertSee('id="createFineModal"', false);

        $this->actingAs($mhs)->get('/logbooks')
            ->assertOk()
            ->assertSee('Isi Entri Logbook')
            ->assertSee('data-bs-target="#createLogbookModal"', false)
            ->assertSee('id="createLogbookModal"', false);

        $this->actingAs($admin)->get('/profile')
            ->assertOk()
            ->assertSee('Biodata &amp; Informasi Profil', false)
            ->assertSee('Edit Profil')
            ->assertSee('data-bs-target="#editProfileModal"', false)
            ->assertSee('id="editProfileModal"', false)
            ->assertSee('data-bs-target="#photoProfileModal"', false)
            ->assertSee('id="photoProfileModal"', false)
            ->assertSee('id="changePasswordModal"', false);
    }

    public function test_tv_monitoring_display_and_json_api_work_without_login(): void
    {
        // Unggah foto profil untuk mahasiswa2 (Siti Rahmawati - status in_lab pada seed)
        $mhs2 = User::where('username', 'mahasiswa2')->firstOrFail();
        $this->actingAs($mhs2)->post('/profile/photo', [
            'profile_photo' => UploadedFile::fake()->image('siti_tv.png', 240, 240),
        ])->assertRedirect();
        $this->post('/logout');

        // Akses publik tanpa login (kiosk TV)
        $this->get('/tv-monitoring')
            ->assertOk()
            ->assertSee('Monitoring Praktikum Lab')
            ->assertSee('Siti Rahmawati')
            ->assertSee('DI DALAM LAB')
            ->assertSee('Andi Pratama')
            ->assertSee('SELESAI');

        // Endpoint JSON API untuk auto-refresh TV
        $api = $this->getJson('/api/tv-monitoring')
            ->assertOk()
            ->assertJsonStructure([
                'cards' => [
                    '*' => [
                        'id',
                        'registration_code',
                        'student_name',
                        'student_nim',
                        'university',
                        'state',
                        'status_label',
                        'time_label',
                        'equipment_summary',
                        'chemical_summary',
                    ],
                ],
                'summary' => [
                    'total',
                    'in_lab_count',
                    'finished_count',
                    'scheduled_count',
                    'equipment_ready_count',
                    'equipment_total_count',
                ],
                'ticker_messages',
                'server_time',
            ]);

        $summary = $api->json('summary');
        $this->assertGreaterThanOrEqual(1, $summary['in_lab_count']);
        $this->assertGreaterThanOrEqual(1, $summary['finished_count']);

        $sitiCard = collect($api->json('cards'))->firstWhere('student_name', 'Siti Rahmawati');
        $this->assertNotNull($sitiCard);
        $this->assertSame('in_lab', $sitiCard['state']);
        $this->assertNotEmpty($sitiCard['photo_url']);

        // Signed photo URL dapat dimuat oleh layar TV tanpa login
        $photoRes = $this->get($sitiCard['photo_url'])->assertOk();
        $this->assertStringStartsWith('image/', (string) $photoRes->headers->get('content-type'));
    }

    public function test_lab_rooms_crud_and_student_room_selection_on_registration(): void
    {
        $this->assertSame(3, LabRoom::count());

        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();
        $plp = User::where('username', 'plp')->firstOrFail();

        // Mahasiswa tidak dapat mengakses master ruang lab
        $this->actingAs($mhs)->get('/lab-rooms')->assertForbidden();

        // PLP dapat menambah dan mengedit ruang lab
        $this->actingAs($plp)->post('/lab-rooms', [
            'code' => 'RL-04',
            'name' => 'Ruang Lab 4 — Spektroskopi Tanah',
            'capacity' => 8,
            'location' => 'Gedung Lab Lt. 2',
            'description' => 'Khusus instrumen spektrofotometer.',
        ])->assertRedirect();

        $room4 = LabRoom::where('code', 'RL-04')->firstOrFail();
        $this->assertTrue($room4->is_active);

        $this->actingAs($plp)->put("/lab-rooms/{$room4->id}", [
            'code' => 'RL-04',
            'name' => 'Ruang Lab 4 — Spektroskopi & AAS',
            'capacity' => 10,
            'location' => 'Gedung Lab Lt. 2',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('Ruang Lab 4 — Spektroskopi & AAS', $room4->fresh()->name);

        // Mahasiswa melihat dropdown ruang lab di halaman Daftar & Analisa dan memilih ruang lab
        $room2 = LabRoom::where('code', 'RL-02')->firstOrFail();
        $this->actingAs($mhs)->get('/registrations/create')
            ->assertOk()
            ->assertSee('Pilih Ruang Laboratorium')
            ->assertSee('RL-01')
            ->assertSee('RL-02')
            ->assertSee('RL-03');

        $this->actingAs($mhs)->post('/registrations', [
            'student_name' => $mhs->name,
            'student_nim' => $mhs->nim_nip,
            'prodi' => 'Ilmu Tanah',
            'institution_type' => 'unej',
            'phone' => '081311112222',
            'research_title' => 'Pengujian Fisika Tanah Ruang 2',
            'supervisor_name' => 'Dr. Ahmad',
            'sample_type' => 'Tanah Utuh',
            'sample_origin' => 'Jember',
            'sample_count' => 4,
            'lab_room_id' => $room2->id,
            'planned_start_date' => now()->addDay()->toDateString(),
            'planned_end_date' => now()->addDays(10)->toDateString(),
        ])->assertRedirect();

        $newReg = LabRegistration::where('research_title', 'Pengujian Fisika Tanah Ruang 2')->firstOrFail();
        $this->assertSame($room2->id, $newReg->lab_room_id);

        $this->actingAs($mhs)->get("/registrations/{$newReg->id}")
            ->assertOk()
            ->assertSee($room2->name);

        // Ruang lab juga tampil di TV Monitoring
        $this->post('/logout');
        $this->get('/tv-monitoring')
            ->assertOk()
            ->assertSee('Ruang Lab 2')
            ->assertSee('Ruang Lab 1');
    }

    public function test_multi_parameter_analysis_form_with_per_parameter_chemicals(): void
    {
        $mhs = User::where('username', 'mahasiswa1')->firstOrFail();
        $plp = User::where('username', 'plp')->firstOrFail();
        $kps = User::where('username', 'kps')->firstOrFail();
        $room1 = LabRoom::where('code', 'RL-01')->firstOrFail();

        $this->actingAs($mhs)->post('/registrations', [
            'student_name' => $mhs->name,
            'student_nim' => $mhs->nim_nip,
            'prodi' => 'Ilmu Tanah',
            'institution_type' => 'unej',
            'research_title' => 'Analisis Multi Parameter & Bahan Kimia',
            'supervisor_name' => 'Dr. Ir. Ahmad Fauzi',
            'sample_type' => 'Tanah Komposit',
            'sample_origin' => 'Bondowoso',
            'sample_count' => 3,
            'lab_room_id' => $room1->id,
            'planned_start_date' => now()->toDateString(),
            'planned_end_date' => now()->addDays(7)->toDateString(),
        ])->assertRedirect();

        $reg = LabRegistration::where('research_title', 'Analisis Multi Parameter & Bahan Kimia')->firstOrFail();
        $this->actingAs($plp)->post("/registrations/{$reg->id}/approve-plp", ['plp_note' => 'OK'])->assertRedirect();
        $this->actingAs($kps)->post("/registrations/{$reg->id}/approve-kps", ['kps_note' => 'OK'])->assertRedirect();

        $param1 = AnalysisParameter::where('code', 'SL-PH')->firstOrFail();
        $param2 = AnalysisParameter::where('code', 'SL-NTOT')->firstOrFail();
        $extraChem = Chemical::where('code', 'CHM-008')->firstOrFail();

        // Mahasiswa membuka FORM Analisis dan memilih 2 parameter sekaligus bahan kimia masing-masing parameter
        $this->actingAs($mhs);
        $component = Livewire::test(AnalysisFormBuilder::class, ['registration' => $reg])
            ->call('addRow')
            ->set('rows.0.analysis_parameter_id', (string) $param1->id)
            ->set('rows.0.sample_code', 'BND-01..03')
            ->set('rows.0.sample_quantity', 3)
            ->set('rows.1.analysis_parameter_id', (string) $param2->id)
            ->set('rows.1.sample_code', 'BND-01..03')
            ->set('rows.1.sample_quantity', 3)
            ->call('addParameterChemical', 1)
            ->set('rows.1.chemicals.3.chemical_id', (string) $extraChem->id)
            ->set('rows.1.chemicals.3.quantity', 12)
            ->call('saveForm')
            ->assertHasNoErrors();

        $reg->refresh();
        $this->assertSame('in_lab', $reg->status);
        $this->assertSame(2, $reg->items()->count());
        $this->assertGreaterThanOrEqual(4, $reg->chemicalItems()->count());

        $linkedToParam2 = AnalysisChemicalItem::where('lab_registration_id', $reg->id)
            ->where('analysis_parameter_id', $param2->id)
            ->count();
        $this->assertGreaterThanOrEqual(3, $linkedToParam2);

        $expectedAnalysisFee = (3 * (float) $param1->price) + (3 * (float) $param2->price);
        $this->assertEquals($expectedAnalysisFee, (float) $reg->invoice->analysis_fee);
        $this->assertGreaterThan(0, (float) $reg->invoice->chemical_fee);
        $this->assertEquals(
            (float) $reg->invoice->analysis_fee + (float) $reg->invoice->chemical_fee,
            (float) $reg->invoice->total_amount
        );
    }
}
