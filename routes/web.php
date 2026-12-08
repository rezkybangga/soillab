<?php

use App\Http\Controllers\AnalysisParameterController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ChemicalController;
use App\Http\Controllers\ClearanceFormController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentFineController;
use App\Http\Controllers\EquipmentReportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LabEquipmentController;
use App\Http\Controllers\LabRegistrationController;
use App\Http\Controllers\LabRoomController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SystemMetricsController;
use App\Http\Controllers\TvMonitoringController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\UserNoteController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    return Auth::user()->isStaff()
        ? redirect()->route('dashboard')
        : redirect()->route('calendar.index');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/api/system-metrics', SystemMetricsController::class)->name('system.metrics');

// TV Monitoring Lab (Tampilan Layar Kiosk Publik 24/7 untuk Ruang Lab)
Route::get('/tv-monitoring', [TvMonitoringController::class, 'index'])->name('tv.monitoring');
Route::get('/api/tv-monitoring', [TvMonitoringController::class, 'data'])->name('tv.monitoring.data');
Route::get('/tv-monitoring/photo/{user}', [TvMonitoringController::class, 'userPhoto'])
    ->middleware('signed')
    ->name('tv.user-photo');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Kalender Monitoring Pengguna Lab (Semua Level)
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/calendar/events', [CalendarController::class, 'events'])->name('calendar.events');

    // Profil & Foto Profil (Semua Level Pengguna)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.delete');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Penyajian Media Foto Tersimpan (Menghindari HTML Payload Terlalu Besar di Serverless)
    Route::get('/media/users/{user}/photo', [MediaController::class, 'userPhoto'])->name('media.user-photo');
    Route::get('/media/equipments/{equipment}/photo', [MediaController::class, 'equipmentPhoto'])->name('media.equipment-photo');

    // Alur Pendaftaran & Analisa Lab Tanah
    Route::get('/registrations', [LabRegistrationController::class, 'index'])->name('registrations.index');
    Route::get('/registrations/create', [LabRegistrationController::class, 'create'])->name('registrations.create');
    Route::post('/registrations', [LabRegistrationController::class, 'store'])->name('registrations.store');
    Route::get('/registrations/export/excel', [LabRegistrationController::class, 'exportExcel'])->name('registrations.export.excel');
    Route::get('/registrations/{registration}', [LabRegistrationController::class, 'show'])->name('registrations.show');
    Route::post('/registrations/{registration}/approve-plp', [LabRegistrationController::class, 'approvePlp'])->name('registrations.approve-plp');
    Route::post('/registrations/{registration}/approve-kps', [LabRegistrationController::class, 'approveKps'])->name('registrations.approve-kps');
    Route::post('/registrations/{registration}/reject', [LabRegistrationController::class, 'reject'])->name('registrations.reject');
    Route::get('/registrations/{registration}/form', [LabRegistrationController::class, 'editForm'])->name('registrations.form');
    Route::post('/registrations/{registration}/results', [LabRegistrationController::class, 'saveResults'])->name('registrations.results');
    Route::get('/registrations/{registration}/certificate/pdf', [LabRegistrationController::class, 'exportPdfCertificate'])->name('registrations.certificate.pdf');

    // Logbook Lab Wajib
    Route::get('/logbooks', [LogbookController::class, 'index'])->name('logbooks.index');
    Route::post('/logbooks', [LogbookController::class, 'store'])->name('logbooks.store');
    Route::post('/logbooks/{logbook}/verify', [LogbookController::class, 'verify'])->name('logbooks.verify');
    Route::delete('/logbooks/{logbook}', [LogbookController::class, 'destroy'])->name('logbooks.destroy');
    Route::get('/logbooks/export/pdf', [LogbookController::class, 'exportPdf'])->name('logbooks.export.pdf');
    Route::get('/logbooks/export/excel', [LogbookController::class, 'exportExcel'])->name('logbooks.export.excel');

    // Invoice dari Prodi untuk Mahasiswa
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/export/excel', [InvoiceController::class, 'exportExcel'])->name('invoices.export.excel');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/mark-paid', [InvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'exportPdf'])->name('invoices.pdf');

    // Laporan Alat & Kondisinya
    Route::get('/equipment-reports', [EquipmentReportController::class, 'index'])->name('equipment-reports.index');
    Route::post('/equipment-reports', [EquipmentReportController::class, 'store'])->name('equipment-reports.store');
    Route::post('/equipment-reports/{equipmentReport}/verify', [EquipmentReportController::class, 'verify'])->name('equipment-reports.verify');
    Route::get('/equipment-reports/export/excel', [EquipmentReportController::class, 'exportExcel'])->name('equipment-reports.export.excel');

    // Aset Alat Lab (Dropdown Logbook)
    Route::get('/equipments', [LabEquipmentController::class, 'index'])->name('equipments.index');
    Route::post('/equipments', [LabEquipmentController::class, 'store'])->name('equipments.store');
    Route::put('/equipments/{equipment}', [LabEquipmentController::class, 'update'])->name('equipments.update');
    Route::delete('/equipments/{equipment}', [LabEquipmentController::class, 'destroy'])->name('equipments.destroy');

    // Master Ruang Lab (Admin / PLP / Kepala Lab)
    Route::get('/lab-rooms', [LabRoomController::class, 'index'])->name('lab-rooms.index');
    Route::post('/lab-rooms', [LabRoomController::class, 'store'])->name('lab-rooms.store');
    Route::put('/lab-rooms/{labRoom}', [LabRoomController::class, 'update'])->name('lab-rooms.update');
    Route::delete('/lab-rooms/{labRoom}', [LabRoomController::class, 'destroy'])->name('lab-rooms.destroy');

    // Denda Kerusakan Alat (Khusus PLP, Ka.Lab, Bendahara, Admin)
    Route::get('/fines', [EquipmentFineController::class, 'index'])->name('fines.index');
    Route::post('/fines', [EquipmentFineController::class, 'store'])->name('fines.store');
    Route::post('/fines/{fine}/mark-paid', [EquipmentFineController::class, 'markPaid'])->name('fines.mark-paid');
    Route::delete('/fines/{fine}', [EquipmentFineController::class, 'destroy'])->name('fines.destroy');

    // Form Bebas Tanggungan (Paraf PLP, Bendahara, KPS)
    Route::get('/clearance', [ClearanceFormController::class, 'index'])->name('clearance.index');
    Route::post('/clearance', [ClearanceFormController::class, 'store'])->name('clearance.store');
    Route::get('/clearance/{clearance}', [ClearanceFormController::class, 'show'])->name('clearance.show');
    Route::post('/clearance/{clearance}/paraf/{role}', [ClearanceFormController::class, 'signParaf'])->name('clearance.paraf');
    Route::get('/clearance/{clearance}/pdf', [ClearanceFormController::class, 'exportPdf'])->name('clearance.pdf');

    // Stok Bahan Kimia, Satuan, Harga
    Route::get('/chemicals', [ChemicalController::class, 'index'])->name('chemicals.index');
    Route::get('/chemicals/create', [ChemicalController::class, 'create'])->name('chemicals.create');
    Route::post('/chemicals', [ChemicalController::class, 'store'])->name('chemicals.store');
    Route::get('/chemicals/logs', [ChemicalController::class, 'logs'])->name('chemicals.logs');
    Route::get('/chemicals/export/excel', [ChemicalController::class, 'exportExcel'])->name('chemicals.export.excel');
    Route::get('/chemicals/{chemical}/edit', [ChemicalController::class, 'edit'])->name('chemicals.edit');
    Route::put('/chemicals/{chemical}', [ChemicalController::class, 'update'])->name('chemicals.update');
    Route::delete('/chemicals/{chemical}', [ChemicalController::class, 'destroy'])->name('chemicals.destroy');

    // Parameter & Tarif Uji Tanah
    Route::get('/parameters', [AnalysisParameterController::class, 'index'])->name('parameters.index');
    Route::post('/parameters', [AnalysisParameterController::class, 'store'])->name('parameters.store');
    Route::put('/parameters/{parameter}', [AnalysisParameterController::class, 'update'])->name('parameters.update');
    Route::delete('/parameters/{parameter}', [AnalysisParameterController::class, 'destroy'])->name('parameters.destroy');

    // Catatan Pengguna
    Route::get('/notes', [UserNoteController::class, 'index'])->name('notes.index');
    Route::post('/notes', [UserNoteController::class, 'store'])->name('notes.store');
    Route::post('/notes/{note}/pin', [UserNoteController::class, 'togglePin'])->name('notes.pin');
    Route::delete('/notes/{note}', [UserNoteController::class, 'destroy'])->name('notes.destroy');

    // Manajemen Pengguna & Approval Akun (Admin / PLP)
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::post('/users/{user}/approve', [UserManagementController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [UserManagementController::class, 'reject'])->name('users.reject');
    Route::post('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle');
});
