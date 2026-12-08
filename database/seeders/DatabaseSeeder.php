<?php

namespace Database\Seeders;

use App\Models\AnalysisChemicalItem;
use App\Models\AnalysisFormItem;
use App\Models\AnalysisParameter;
use App\Models\Chemical;
use App\Models\ChemicalStockLog;
use App\Models\ClearanceForm;
use App\Models\EquipmentReport;
use App\Models\Invoice;
use App\Models\LabEquipment;
use App\Models\LabLogbook;
use App\Models\LabRegistration;
use App\Models\LabRoom;
use App\Models\User;
use App\Models\UserNote;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('qwerty');

        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator SoilLab',
                'email' => 'admin@soillab.id',
                'role' => 'admin',
                'nim_nip' => '198501012010011001',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081200000001',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $plp = User::updateOrCreate(
            ['username' => 'plp'],
            [
                'name' => 'Budi Santoso, S.P. (PLP)',
                'email' => 'plp@soillab.id',
                'role' => 'plp',
                'nim_nip' => '198803122014041002',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081200000002',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $kalab = User::updateOrCreate(
            ['username' => 'kalab'],
            [
                'name' => 'Dr. Ir. Sari Wulandari, M.P.',
                'email' => 'kalab@soillab.id',
                'role' => 'kepala_lab',
                'nim_nip' => '197609212003122001',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081200000003',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $kps = User::updateOrCreate(
            ['username' => 'kps'],
            [
                'name' => 'Prof. Dr. Hendra Wijaya, M.Si.',
                'email' => 'kps@soillab.id',
                'role' => 'kps',
                'nim_nip' => '197205141999031001',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081200000004',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $bendahara = User::updateOrCreate(
            ['username' => 'bendahara'],
            [
                'name' => 'Rina Kartika, S.E. (Bendahara)',
                'email' => 'bendahara@soillab.id',
                'role' => 'bendahara',
                'nim_nip' => '199011052018012003',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081200000005',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $mhs1 = User::updateOrCreate(
            ['username' => 'mahasiswa1'],
            [
                'name' => 'Andi Pratama',
                'email' => 'mhs1@soillab.id',
                'role' => 'mahasiswa',
                'nim_nip' => '210301001',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081311112222',
                'is_active' => true,
                'password' => $password,
            ]
        );

        $mhs2 = User::updateOrCreate(
            ['username' => 'mahasiswa2'],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'mhs2@soillab.id',
                'role' => 'mahasiswa',
                'nim_nip' => '210301014',
                'prodi' => 'Ilmu Tanah',
                'university' => 'Universitas Jember',
                'phone' => '081333334444',
                'is_active' => true,
                'approval_status' => 'approved',
                'password' => $password,
            ]
        );

        $parameters = [
            ['code' => 'SL-PH', 'name' => 'pH Tanah (H2O & KCl 1N)', 'method' => 'Elektrometri pH Meter (1:2.5)', 'unit' => 'pH', 'price' => 35000, 'estimated_days' => 1],
            ['code' => 'SL-NTOT', 'name' => 'Nitrogen Total (N-Total)', 'method' => 'Destruksi & Destilasi Kjeldahl', 'unit' => '%', 'price' => 85000, 'estimated_days' => 3],
            ['code' => 'SL-PBRAY', 'name' => 'Fosfor Tersedia (P2O5)', 'method' => 'Bray & Kurtz I / Olsen Spektrofotometri', 'unit' => 'ppm', 'price' => 75000, 'estimated_days' => 3],
            ['code' => 'SL-KDD', 'name' => 'Kalium Dapat Ditukar (K-dd)', 'method' => 'Ekstraksi NH4OAc 1N pH 7.0 (Flame/AAS)', 'unit' => 'me/100g', 'price' => 70000, 'estimated_days' => 3],
            ['code' => 'SL-CORG', 'name' => 'Karbon Organik (C-Organik)', 'method' => 'Walkley & Black (Spektro/Titrasi)', 'unit' => '%', 'price' => 65000, 'estimated_days' => 2],
            ['code' => 'SL-TEK', 'name' => 'Tekstur Tanah (Pasir, Debu, Liat)', 'method' => 'Metode Pipet / Hidrometer Bouyoucos', 'unit' => '% Fraksi', 'price' => 95000, 'estimated_days' => 5],
            ['code' => 'SL-KTK', 'name' => 'Kapasitas Tukar Kation (KTK)', 'method' => 'Perkolasi NH4OAc 1N pH 7.0', 'unit' => 'cmol(+)/kg', 'price' => 110000, 'estimated_days' => 4],
            ['code' => 'SL-BD', 'name' => 'Bulk Density & Kadar Air Tanah', 'method' => 'Gravimetri Ring Sampel', 'unit' => 'g/cm3', 'price' => 45000, 'estimated_days' => 2],
        ];

        $paramModels = [];
        foreach ($parameters as $param) {
            $paramModels[$param['code']] = AnalysisParameter::updateOrCreate(
                ['code' => $param['code']],
                array_merge($param, ['is_active' => true])
            );
        }

        $chemicals = [
            ['code' => 'CHM-001', 'name' => 'Asam Sulfat Pekat', 'formula' => 'H2SO4 (98%)', 'category' => 'Asam Kuat', 'stock_qty' => 4500, 'min_stock' => 1500, 'unit' => 'mL', 'unit_price' => 450, 'storage_location' => 'Lemari Asam A1', 'expired_at' => '2028-06-30', 'supplier' => 'Merck Indonesia'],
            ['code' => 'CHM-002', 'name' => 'Kalium Dikromat', 'formula' => 'K2Cr2O7 p.a.', 'category' => 'Oksidator', 'stock_qty' => 320, 'min_stock' => 500, 'unit' => 'gram', 'unit_price' => 2800, 'storage_location' => 'Rak Oksidator B2', 'expired_at' => '2027-12-31', 'supplier' => 'Merck Indonesia'],
            ['code' => 'CHM-003', 'name' => 'Natrium Hidroksida', 'formula' => 'NaOH Pellet p.a.', 'category' => 'Basa Kuat', 'stock_qty' => 2500, 'min_stock' => 1000, 'unit' => 'gram', 'unit_price' => 950, 'storage_location' => 'Rak Basa C1', 'expired_at' => '2028-03-15', 'supplier' => 'SmartLab'],
            ['code' => 'CHM-004', 'name' => 'Amonium Asetat', 'formula' => 'CH3COONH4', 'category' => 'Garam Ekstraktan', 'stock_qty' => 1800, 'min_stock' => 800, 'unit' => 'gram', 'unit_price' => 1250, 'storage_location' => 'Rak Garam D1', 'expired_at' => '2027-10-20', 'supplier' => 'Merck Indonesia'],
            ['code' => 'CHM-005', 'name' => 'Asam Klorida Pekat', 'formula' => 'HCl (37%)', 'category' => 'Asam Kuat', 'stock_qty' => 3000, 'min_stock' => 1000, 'unit' => 'mL', 'unit_price' => 380, 'storage_location' => 'Lemari Asam A2', 'expired_at' => '2028-08-01', 'supplier' => 'SmartLab'],
            ['code' => 'CHM-006', 'name' => 'Amonium Fluorida', 'formula' => 'NH4F', 'category' => 'Pereaksi Bray', 'stock_qty' => 180, 'min_stock' => 250, 'unit' => 'gram', 'unit_price' => 3400, 'storage_location' => 'Rak Pereaksi E1', 'expired_at' => '2027-09-15', 'supplier' => 'Merck Indonesia'],
            ['code' => 'CHM-007', 'name' => 'Asam Borat', 'formula' => 'H3BO3', 'category' => 'Penangkap Destilasi', 'stock_qty' => 1400, 'min_stock' => 500, 'unit' => 'gram', 'unit_price' => 820, 'storage_location' => 'Rak Pereaksi E2', 'expired_at' => '2028-11-30', 'supplier' => 'Pudak Scientific'],
            ['code' => 'CHM-008', 'name' => 'Kalium Klorida', 'formula' => 'KCl p.a.', 'category' => 'Elektrolit pH', 'stock_qty' => 2200, 'min_stock' => 500, 'unit' => 'gram', 'unit_price' => 760, 'storage_location' => 'Rak Garam D2', 'expired_at' => '2029-01-10', 'supplier' => 'Merck Indonesia'],
            ['code' => 'CHM-009', 'name' => 'Hidrogen Peroksida', 'formula' => 'H2O2 (30%)', 'category' => 'Oksidator', 'stock_qty' => 2000, 'min_stock' => 1000, 'unit' => 'mL', 'unit_price' => 410, 'storage_location' => 'Kulkas Reagen F1', 'expired_at' => '2027-05-01', 'supplier' => 'SmartLab'],
            ['code' => 'CHM-010', 'name' => 'Aquades / Air Bebas Ion', 'formula' => 'H2O', 'category' => 'Pelarut', 'stock_qty' => 80, 'min_stock' => 25, 'unit' => 'Liter', 'unit_price' => 12000, 'storage_location' => 'Gudang Pelarut G1', 'expired_at' => '2028-12-31', 'supplier' => 'Lab Internal'],
        ];

        $chemModels = [];
        foreach ($chemicals as $chem) {
            $model = Chemical::updateOrCreate(['code' => $chem['code']], $chem);
            $chemModels[$chem['code']] = $model;

            if ($model->stockLogs()->count() === 0) {
                ChemicalStockLog::create([
                    'chemical_id' => $model->id,
                    'user_id' => $plp->id,
                    'type' => 'in',
                    'quantity' => $chem['stock_qty'],
                    'stock_before' => 0,
                    'stock_after' => $chem['stock_qty'],
                    'reference' => 'STOK-AWAL-2026',
                    'notes' => 'Stok awal inventaris Laboratorium Ilmu Tanah',
                ]);
            }
        }

        // Master Aset Alat Laboratorium
        $equipments = [
            ['code' => 'ALT-PH-01', 'name' => 'pH Meter Digital Hanna HI-2211', 'category' => 'Instrumen Elektrometri', 'quantity' => 3, 'available_qty' => 3, 'condition' => 'baik', 'location' => 'Meja Instrumen A1', 'replacement_cost' => 4500000],
            ['code' => 'ALT-SPK-01', 'name' => 'Spektrofotometer UV-Vis Shimadzu', 'category' => 'Instrumen Optik', 'quantity' => 1, 'available_qty' => 1, 'condition' => 'baik', 'location' => 'Ruang Instrumen B1', 'replacement_cost' => 15000000],
            ['code' => 'ALT-KJD-01', 'name' => 'Unit Destruksi & Destilasi Kjeldahl', 'category' => 'Alat Analisis Nitrogen', 'quantity' => 2, 'available_qty' => 2, 'condition' => 'baik', 'location' => 'Ruang Asam C1', 'replacement_cost' => 8500000],
            ['code' => 'ALT-NRC-01', 'name' => 'Neraca Analitik Ketelitian 0.1 mg', 'category' => 'Timbangan Presisi', 'quantity' => 4, 'available_qty' => 4, 'condition' => 'baik', 'location' => 'Ruang Timbang D1', 'replacement_cost' => 6000000],
            ['code' => 'ALT-SHK-01', 'name' => 'Orbital / Reciprocal Shaker Mekanik', 'category' => 'Alat Ekstraksi', 'quantity' => 2, 'available_qty' => 2, 'condition' => 'baik', 'location' => 'Meja Ekstraksi E1', 'replacement_cost' => 5200000],
            ['code' => 'ALT-OVN-01', 'name' => 'Oven Pengering Memmert 105°C', 'category' => 'Alat Fisika Tanah', 'quantity' => 2, 'available_qty' => 2, 'condition' => 'baik', 'location' => 'Ruang Fisika F1', 'replacement_cost' => 7500000],
            ['code' => 'ALT-AYK-01', 'name' => 'Set Ayakan Tanah 2 mm & 0.5 mm', 'category' => 'Alat Preparasi', 'quantity' => 6, 'available_qty' => 6, 'condition' => 'baik', 'location' => 'Ruang Preparasi G1', 'replacement_cost' => 750000],
            ['code' => 'ALT-BRT-01', 'name' => 'Buret Kaca 50 mL & Erlenmeyer Set', 'category' => 'Alat Gelas Titrasi', 'quantity' => 10, 'available_qty' => 9, 'condition' => 'rusak_ringan', 'location' => 'Lemari Alat Gelas H1', 'replacement_cost' => 350000],
        ];
        foreach ($equipments as $eq) {
            LabEquipment::updateOrCreate(['code' => $eq['code']], $eq);
        }

        // Master 3 Ruang Lab
        $roomsData = [
            [
                'code' => 'RL-01',
                'name' => 'Ruang Lab 1 — Kimia & Kesuburan Tanah',
                'capacity' => 12,
                'location' => 'Gedung Lab Ilmu Tanah Lt. 1',
                'description' => 'Ruang pengujian pH, N-Total, P, K, C-Organik, dan KTK tanah.',
                'is_active' => true,
            ],
            [
                'code' => 'RL-02',
                'name' => 'Ruang Lab 2 — Fisika & Konservasi Tanah',
                'capacity' => 10,
                'location' => 'Gedung Lab Ilmu Tanah Lt. 1',
                'description' => 'Ruang analisis tekstur tanah, bulk density, permeabilitas, dan kadar air.',
                'is_active' => true,
            ],
            [
                'code' => 'RL-03',
                'name' => 'Ruang Lab 3 — Biologi & Preparasi Sampel Tanah',
                'capacity' => 12,
                'location' => 'Gedung Lab Ilmu Tanah Lt. 2',
                'description' => 'Ruang pengeringan, pengayakan, preparasi sampel, dan analisis biologi tanah.',
                'is_active' => true,
            ],
        ];
        $roomModels = [];
        foreach ($roomsData as $rData) {
            $roomModels[$rData['code']] = LabRoom::updateOrCreate(['code' => $rData['code']], $rData);
        }

        // Relasi Parameter Uji <-> Bahan Kimia Standar (Per 1 Sampel)
        $paramChemMap = [
            'SL-PH' => [
                $chemModels['CHM-008']->id => ['default_quantity' => 10, 'notes' => 'Larutan pengekstrak KCl 1N per sampel'],
                $chemModels['CHM-010']->id => ['default_quantity' => 0.25, 'notes' => 'Aquades pembilas elektroda & pengencer'],
            ],
            'SL-NTOT' => [
                $chemModels['CHM-001']->id => ['default_quantity' => 15, 'notes' => 'Destruksi Kjeldahl H2SO4 pekat'],
                $chemModels['CHM-003']->id => ['default_quantity' => 10, 'notes' => 'Destilasi NaOH'],
                $chemModels['CHM-007']->id => ['default_quantity' => 5, 'notes' => 'Penangkap amonia H3BO3'],
            ],
            'SL-PBRAY' => [
                $chemModels['CHM-006']->id => ['default_quantity' => 2, 'notes' => 'Pereaksi Bray I NH4F'],
                $chemModels['CHM-005']->id => ['default_quantity' => 10, 'notes' => 'Pengasaman larutan pengekstrak HCl'],
            ],
            'SL-KDD' => [
                $chemModels['CHM-004']->id => ['default_quantity' => 15, 'notes' => 'Ekstraktan NH4OAc 1N'],
            ],
            'SL-CORG' => [
                $chemModels['CHM-002']->id => ['default_quantity' => 3, 'notes' => 'Oksidator K2Cr2O7 Walkley & Black'],
                $chemModels['CHM-001']->id => ['default_quantity' => 10, 'notes' => 'Asam Sulfat pekat reaksi eksoterm'],
            ],
            'SL-TEK' => [
                $chemModels['CHM-009']->id => ['default_quantity' => 20, 'notes' => 'Penghancur bahan organik H2O2'],
                $chemModels['CHM-010']->id => ['default_quantity' => 0.50, 'notes' => 'Aquades dispersi hidrometer/pipet'],
            ],
            'SL-KTK' => [
                $chemModels['CHM-004']->id => ['default_quantity' => 20, 'notes' => 'Perkolasi NH4OAc 1N'],
                $chemModels['CHM-003']->id => ['default_quantity' => 5, 'notes' => 'Destilasi penetapan KTK'],
            ],
        ];
        foreach ($paramChemMap as $pCode => $syncChems) {
            if (isset($paramModels[$pCode])) {
                $paramModels[$pCode]->chemicals()->syncWithoutDetaching($syncChems);
            }
        }

        // 1. Registrasi Selesai Penuh (Full Workflow Completed)
        $reg1 = LabRegistration::updateOrCreate(
            ['registration_code' => 'SL-2026-0001'],
            [
                'user_id' => $mhs1->id,
                'student_name' => $mhs1->name,
                'student_nim' => '210301001',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081311112222',
                'research_title' => 'Karakterisasi Sifat Kimia dan Kesuburan Tanah Ultisol pada Lahan Agroforestri Kopi',
                'supervisor_name' => 'Dr. Ir. Ahmad Fauzi, M.Sc.',
                'sample_type' => 'Tanah Terganggu & Utuh',
                'sample_origin' => 'Kec. Sumberjaya, Lampung Barat',
                'sample_count' => 6,
                'lab_room_id' => $roomModels['RL-01']->id,
                'planned_start_date' => now()->subDays(25)->toDateString(),
                'planned_end_date' => now()->subDays(5)->toDateString(),
                'status' => 'completed',
                'plp_approved_by' => $plp->id,
                'plp_approved_at' => now()->subDays(24),
                'plp_note' => 'Jadwal ruang kimia & alat tersedia, disetujui masuk lab.',
                'kps_approved_by' => $kps->id,
                'kps_approved_at' => now()->subDays(23),
                'kps_note' => 'Sesuai topik skripsi, lanjutkan pengisian FORM analisis.',
                'form_submitted_at' => now()->subDays(22),
                'analysis_summary' => 'Tanah tergolong masam (pH 4.85) dengan kandungan C-Organik sedang (2.14%) dan N-Total rendah (0.16%). Disarankan pengapuran dolomit dan penambahan bahan organik.',
                'certificate_number' => 'SERT/SL-IT/2026/0001',
                'analysis_completed_at' => now()->subDays(8),
            ]
        );

        if ($reg1->items()->count() === 0) {
            AnalysisFormItem::create([
                'lab_registration_id' => $reg1->id,
                'analysis_parameter_id' => $paramModels['SL-PH']->id,
                'sample_code' => 'ULT-K1..K6',
                'sample_quantity' => 6,
                'unit_price' => 35000,
                'subtotal' => 210000,
                'result_value' => '4.85',
                'result_unit' => 'pH',
                'result_interpretation' => 'Masam',
                'tested_by' => $plp->id,
                'tested_at' => now()->subDays(12),
            ]);
            AnalysisFormItem::create([
                'lab_registration_id' => $reg1->id,
                'analysis_parameter_id' => $paramModels['SL-NTOT']->id,
                'sample_code' => 'ULT-K1..K6',
                'sample_quantity' => 6,
                'unit_price' => 85000,
                'subtotal' => 510000,
                'result_value' => '0.16',
                'result_unit' => '%',
                'result_interpretation' => 'Rendah',
                'tested_by' => $plp->id,
                'tested_at' => now()->subDays(10),
            ]);
            AnalysisFormItem::create([
                'lab_registration_id' => $reg1->id,
                'analysis_parameter_id' => $paramModels['SL-CORG']->id,
                'sample_code' => 'ULT-K1..K6',
                'sample_quantity' => 6,
                'unit_price' => 65000,
                'subtotal' => 390000,
                'result_value' => '2.14',
                'result_unit' => '%',
                'result_interpretation' => 'Sedang',
                'tested_by' => $plp->id,
                'tested_at' => now()->subDays(9),
            ]);
        }

        if ($reg1->logbooks()->count() === 0) {
            LabLogbook::create([
                'lab_registration_id' => $reg1->id,
                'user_id' => $mhs1->id,
                'log_date' => now()->subDays(18)->toDateString(),
                'check_in_time' => '08:30',
                'check_out_time' => '12:00',
                'activity' => 'Preparasi sampel tanah kering angin, pengayakan lolos 2 mm & 0.5 mm, serta kalibrasi pH meter.',
                'equipment_used' => 'Ayakan 2mm, Ayakan 0.5mm, pH Meter Digital Hanna, Neraca Analitik',
                'chemicals_used' => 'Larutan Buffer pH 4 & 7, KCl 1N',
                'chemical_id' => $chemModels['CHM-008']->id,
                'chemical_qty_used' => 50,
                'lab_condition' => 'Bersih & Rapi',
                'plp_verified_by' => $plp->id,
                'plp_verified_at' => now()->subDays(18),
            ]);
            LabLogbook::create([
                'lab_registration_id' => $reg1->id,
                'user_id' => $mhs1->id,
                'log_date' => now()->subDays(15)->toDateString(),
                'check_in_time' => '09:00',
                'check_out_time' => '15:30',
                'activity' => 'Destruksi sampel N-Total metode Kjeldahl dan analisis C-Organik Walkley & Black.',
                'equipment_used' => 'Labu Kjeldahl, Blok Digester, Unit Destilasi, Spektrofotometer UV-Vis',
                'chemicals_used' => 'H2SO4 Pekat 120 mL, K2Cr2O7 25 g',
                'chemical_id' => $chemModels['CHM-001']->id,
                'chemical_qty_used' => 120,
                'lab_condition' => 'Lemari asam dibilas bersih',
                'plp_verified_by' => $plp->id,
                'plp_verified_at' => now()->subDays(15),
            ]);
        }

        Invoice::updateOrCreate(
            ['invoice_number' => 'INV/PRODI-IT/2026/0001'],
            [
                'lab_registration_id' => $reg1->id,
                'issued_by' => $kps->id,
                'issued_at' => now()->subDays(20)->toDateString(),
                'due_date' => now()->subDays(6)->toDateString(),
                'analysis_fee' => 1110000,
                'chemical_fee' => 150000,
                'equipment_fee' => 50000,
                'discount' => 100000,
                'total_amount' => 1210000,
                'status' => 'paid',
                'paid_amount' => 1210000,
                'paid_at' => now()->subDays(7),
                'payment_method' => 'Transfer Virtual Account Prodi',
                'verified_by' => $bendahara->id,
                'notes' => 'Lunas diverifikasi Bendahara Prodi.',
            ]
        );

        if ($reg1->equipmentReports()->count() === 0) {
            EquipmentReport::create([
                'lab_registration_id' => $reg1->id,
                'submitted_by' => $mhs1->id,
                'submitted_at' => now()->subDays(7),
                'equipment_name' => 'pH Meter Digital & Labu Kjeldahl Set',
                'equipment_code' => 'ALT-PH-02 / ALT-KJ-05',
                'quantity' => 6,
                'condition_before' => 'baik',
                'condition_after' => 'baik',
                'condition_notes' => 'Seluruh alat dikembalikan lengkap, dicuci bersih, dan elektroda pH direndam KCl 3M.',
                'verified_by' => $plp->id,
                'verified_at' => now()->subDays(6),
                'verification_status' => 'verified',
            ]);
        }

        ClearanceForm::updateOrCreate(
            ['lab_registration_id' => $reg1->id],
            [
                'clearance_number' => 'BT/SL-IT/2026/0001',
                'requested_at' => now()->subDays(6),
                'plp_signed_by' => $plp->id,
                'plp_signed_at' => now()->subDays(6),
                'plp_paraf_code' => 'PRF-PLP-20260001',
                'plp_note' => 'Alat lengkap & kondisi baik, ruang bersih.',
                'bendahara_signed_by' => $bendahara->id,
                'bendahara_signed_at' => now()->subDays(5),
                'bendahara_paraf_code' => 'PRF-BND-20260001',
                'bendahara_note' => 'Invoice INV/PRODI-IT/2026/0001 telah lunas.',
                'kps_signed_by' => $kps->id,
                'kps_signed_at' => now()->subDays(5),
                'kps_paraf_code' => 'PRF-KPS-20260001',
                'kps_note' => 'Disetujui bebas tanggungan laboratorium.',
                'status' => 'approved',
            ]
        );

        // 2. Registrasi Aktif di Lab (Sudah Disetujui PLP & KPS, Form terisi, Invoice belum lunas)
        $reg2 = LabRegistration::updateOrCreate(
            ['registration_code' => 'SL-2026-0002'],
            [
                'user_id' => $mhs2->id,
                'student_name' => $mhs2->name,
                'student_nim' => '210301014',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081333334444',
                'research_title' => 'Dinamika Ketersediaan Fosfor dan KTK Tanah Sawah Intensif dengan Aplikasi Biochar',
                'supervisor_name' => 'Dr. Ir. Sari Wulandari, M.P.',
                'sample_type' => 'Tanah Sawah Komposit',
                'sample_origin' => 'Kec. Kalasan, Sleman',
                'sample_count' => 8,
                'lab_room_id' => $roomModels['RL-01']->id,
                'planned_start_date' => now()->subDays(5)->toDateString(),
                'planned_end_date' => now()->addDays(12)->toDateString(),
                'status' => 'in_lab',
                'plp_approved_by' => $kalab->id,
                'plp_approved_at' => now()->subDays(4),
                'plp_note' => 'Disetujui Kepala Lab, gunakan lemari asam B saat ekstraksi.',
                'kps_approved_by' => $kps->id,
                'kps_approved_at' => now()->subDays(3),
                'kps_note' => 'Disetujui KPS.',
                'form_submitted_at' => now()->subDays(2),
            ]
        );

        if ($reg2->items()->count() === 0) {
            AnalysisFormItem::create([
                'lab_registration_id' => $reg2->id,
                'analysis_parameter_id' => $paramModels['SL-PBRAY']->id,
                'sample_code' => 'SWH-B1..B8',
                'sample_quantity' => 8,
                'unit_price' => 75000,
                'subtotal' => 600000,
            ]);
            AnalysisFormItem::create([
                'lab_registration_id' => $reg2->id,
                'analysis_parameter_id' => $paramModels['SL-KTK']->id,
                'sample_code' => 'SWH-B1..B8',
                'sample_quantity' => 8,
                'unit_price' => 110000,
                'subtotal' => 880000,
            ]);
        }

        if ($reg2->chemicalItems()->count() === 0) {
            AnalysisChemicalItem::create([
                'lab_registration_id' => $reg2->id,
                'chemical_id' => $chemModels['CHM-006']->id,
                'quantity' => 20,
                'unit' => $chemModels['CHM-006']->unit,
                'unit_price' => $chemModels['CHM-006']->unit_price,
                'subtotal' => 20 * (float) $chemModels['CHM-006']->unit_price,
            ]);
            AnalysisChemicalItem::create([
                'lab_registration_id' => $reg2->id,
                'chemical_id' => $chemModels['CHM-004']->id,
                'quantity' => 25,
                'unit' => $chemModels['CHM-004']->unit,
                'unit_price' => $chemModels['CHM-004']->unit_price,
                'subtotal' => 25 * (float) $chemModels['CHM-004']->unit_price,
            ]);
        }

        if ($reg2->logbooks()->count() === 0) {
            LabLogbook::create([
                'lab_registration_id' => $reg2->id,
                'user_id' => $mhs2->id,
                'log_date' => now()->subDays(1)->toDateString(),
                'check_in_time' => '09:00',
                'check_out_time' => '13:30',
                'activity' => 'Penimbangan sampel 5 gram dan ekstraksi P-Tersedia Bray I menggunakan shaker mekanik.',
                'equipment_used' => 'Shaker Mekanik, Erlenmeyer 100 mL, Neraca Analitik',
                'chemicals_used' => 'NH4F + HCl',
                'chemical_id' => $chemModels['CHM-006']->id,
                'chemical_qty_used' => 15,
                'lab_condition' => 'Bersih & Rapi',
            ]);
        }

        Invoice::updateOrCreate(
            ['invoice_number' => 'INV/PRODI-IT/2026/0002'],
            [
                'lab_registration_id' => $reg2->id,
                'issued_by' => $kps->id,
                'issued_at' => now()->subDays(2)->toDateString(),
                'due_date' => now()->addDays(12)->toDateString(),
                'analysis_fee' => 1480000,
                'chemical_fee' => 100000,
                'equipment_fee' => 0,
                'discount' => 0,
                'total_amount' => 1580000,
                'status' => 'unpaid',
                'paid_amount' => 0,
                'notes' => 'Tagihan resmi Prodi Ilmu Tanah untuk analisis sampel penelitian.',
            ]
        );

        // 3. Menunggu Persetujuan KPS
        LabRegistration::updateOrCreate(
            ['registration_code' => 'SL-2026-0003'],
            [
                'user_id' => $mhs1->id,
                'student_name' => $mhs1->name,
                'student_nim' => '210301001',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081311112222',
                'research_title' => 'Evaluasi Tekstur dan Bulk Density Tanah Lahan Reklamasi Pasca Tambang',
                'supervisor_name' => 'Dr. Ir. Ahmad Fauzi, M.Sc.',
                'sample_type' => 'Tanah Utuh (Ring Sample)',
                'sample_origin' => 'Kab. Tanjung Enim',
                'sample_count' => 10,
                'lab_room_id' => $roomModels['RL-02']->id,
                'planned_start_date' => now()->addDays(2)->toDateString(),
                'planned_end_date' => now()->addDays(16)->toDateString(),
                'status' => 'pending_kps',
                'plp_approved_by' => $plp->id,
                'plp_approved_at' => now()->subHours(6),
                'plp_note' => 'Ring sampel dan oven pengering siap digunakan.',
            ]
        );

        // 4. Pendaftaran Baru (Menunggu PLP / Kepala Lab)
        LabRegistration::updateOrCreate(
            ['registration_code' => 'SL-2026-0004'],
            [
                'user_id' => $mhs2->id,
                'student_name' => $mhs2->name,
                'student_nim' => '210301014',
                'prodi' => 'Ilmu Tanah',
                'phone' => '081333334444',
                'research_title' => 'Analisis Retensi Kalium Tanah Andisol di Lereng Merapi',
                'supervisor_name' => 'Dr. Ir. Sari Wulandari, M.P.',
                'sample_type' => 'Tanah Andisol Komposit',
                'sample_origin' => 'Kec. Cangkringan, Sleman',
                'sample_count' => 5,
                'lab_room_id' => $roomModels['RL-03']->id,
                'planned_start_date' => now()->addDays(3)->toDateString(),
                'planned_end_date' => now()->addDays(14)->toDateString(),
                'status' => 'pending_plp',
            ]
        );

        // Catatan Pengguna Awal
        if (UserNote::count() === 0) {
            UserNote::create([
                'user_id' => $kalab->id,
                'category' => 'pengumuman',
                'title' => 'Kewajiban Pengisian Logbook & SOP Keselamatan Lab',
                'content' => 'Setiap mahasiswa yang telah disetujui masuk ke Laboratorium Ilmu Tanah wajib mengisi Logbook harian setiap kali bekerja, memakai jas lab, dan melaporkan kondisi alat saat selesai.',
                'priority' => 'urgent',
                'is_pinned' => true,
            ]);
            UserNote::create([
                'user_id' => $plp->id,
                'category' => 'peringatan',
                'title' => 'Stok K2Cr2O7 dan NH4F Menipis',
                'content' => 'Stok Kalium Dikromat (320 g) dan Amonium Fluorida (180 g) berada di bawah batas minimum. Mohon segera ajukan pengadaan ke Bendahara Prodi.',
                'priority' => 'high',
                'is_pinned' => true,
            ]);
            UserNote::create([
                'user_id' => $admin->id,
                'category' => 'catatan',
                'title' => 'Kalibrasi Spektrofotometer & pH Meter Jadwal Rutin',
                'content' => 'Kalibrasi rutin alat analitik dijadwalkan setiap hari Senin pukul 08.00 WIB oleh PLP.',
                'priority' => 'normal',
                'is_pinned' => false,
            ]);
        }
    }
}
