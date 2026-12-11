<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AircraftInspectionController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BerhiasInspectionController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DataMigrationController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FlightMedicalInspectionController;
use App\Http\Controllers\Inertia\DashboardController;
use App\Http\Controllers\JenazahInspectionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PrlController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShipBoardingInspectionController;
use App\Http\Controllers\ShipHealthSurveillanceController;
use App\Http\Controllers\ShipInspectionController;
use App\Http\Controllers\SinkarkesController;
use App\Http\Controllers\SinkarkesDailyController;
use App\Http\Controllers\SiveraController;
use App\Http\Controllers\SurveyIpakController;
use App\Http\Controllers\SurveyKepuasanMasyarakatController;
use App\Http\Controllers\TravelConsentController;
use App\Http\Controllers\TravelConsentHubController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hybrid Architecture Web Routes
|--------------------------------------------------------------------------
| Enterprise Master Boilerplate Routes:
| 1. Guest Authentication & Password Reset Routes
| 2. Logout Route (GET & POST)
| 3. Protected Dashboard, Profile, Audit Log, Export, and SPA Routes
*/

// --- Guest Authentication Routes ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    // Password Reset
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

// --- Convenient Top-Level Shortcut & Alias Routes (Redirect to travelconsent & ship-surveillance) ---
Route::redirect('/public_aircraft', '/travelconsent/public_aircraft');
Route::redirect('/public_sanitasi', '/travelconsent/public_sanitasi');
Route::redirect('/public_alat', '/travelconsent/public_alat');
Route::redirect('/public_obat', '/travelconsent/public_obat');
Route::redirect('/public_jenazah', '/travelconsent/public_jenazah');
Route::redirect('/aircraft', '/travelconsent/public_aircraft');
Route::redirect('/sanitasi', '/travelconsent/public_sanitasi');
Route::redirect('/kapal', '/travelconsent/public_sanitasi');
Route::redirect('/alkes', '/travelconsent/public_alat');
Route::redirect('/obat', '/travelconsent/public_obat');
Route::redirect('/jenazah', '/travelconsent/public_jenazah');
Route::redirect('/public_berhias', '/travelconsent/public_berhias');
Route::redirect('/berhias', '/travelconsent/public_berhias');
Route::redirect('/quarantine', '/ship-surveillance/assessment/domestic');
Route::redirect('/quarantine/english', '/ship-surveillance/assessment/international');
Route::redirect('/selfassessment', '/ship-surveillance/portal');
Route::redirect('/tangkap', '/ship-surveillance/portal');

// --- Public Komorbid Vaksinasi Routes (PELATUK • Komorbid) ---
Route::controller(\App\Http\Controllers\PelatukKomorbidController::class)->group(function () {
    Route::get('/komorbid', 'publicForm')->name('komorbid.public');
    Route::redirect('/public_komorbid', '/komorbid');
    Route::post('/komorbid/submit', 'publicStore')
        ->middleware('throttle:public-submit')
        ->name('komorbid.public.submit');
    Route::get('/komorbid/receipt/{registration_no}', 'publicReceipt')->name('komorbid.public.receipt');
    Route::get('/komorbid/pdf/{registration_no}', 'publicPdf')->name('komorbid.public.pdf');
});

// --- Public Skrining Terintegrasi Routes ---
Route::controller(\App\Http\Controllers\SkriningTerintegrasiController::class)->group(function () {
    Route::get('/skrining-terintegrasi', 'publicForm')->name('skrining-terintegrasi.public');
    Route::redirect('/public_skrining_terintegrasi', '/skrining-terintegrasi');
    Route::redirect('/public_skrining', '/skrining-terintegrasi');
    Route::post('/skrining-terintegrasi/submit', 'publicStore')
        ->middleware('throttle:public-submit')
        ->name('skrining-terintegrasi.public.submit');
    Route::get('/skrining-terintegrasi/receipt/{registration_no}', 'publicReceipt')->name('skrining-terintegrasi.public.receipt');
    Route::get('/skrining-terintegrasi/pdf/{registration_no}', 'publicPdf')->name('skrining-terintegrasi.public.pdf');
});

// --- Public Ship Health Quarantine Assessment Routes (TANGKAP - Native Sadaya) ---
Route::prefix('ship-surveillance')->name('ship-surveillance.')->group(function () {
    Route::get('/portal', [ShipHealthSurveillanceController::class, 'publicPortal'])->name('portal');
    Route::get('/assessment/domestic', [ShipHealthSurveillanceController::class, 'publicDomestic'])->name('assessment.domestic');
    Route::get('/assessment/international', [ShipHealthSurveillanceController::class, 'publicInternational'])->name('assessment.international');
    Route::post('/assessment/submit', [ShipHealthSurveillanceController::class, 'submitAssessment'])
        ->middleware('throttle:public-submit')
        ->name('assessment.submit');
    Route::get('/receipt/{registration_no}', [ShipHealthSurveillanceController::class, 'receipt'])->name('receipt');
});

// --- Public Travel Consent & Sanitation Inspection Routes ---
Route::prefix('travelconsent')->name('travelconsent.')->group(function () {
    // Public Landing Page / Hub Pelayanan
    Route::get('/home', [TravelConsentController::class, 'publicHome'])->name('home');
    Route::get('/', [TravelConsentController::class, 'publicHome'])->name('index');

    // Aircraft Sanitation
    Route::get('/public_aircraft', [TravelConsentController::class, 'publicAircraft'])->name('public_aircraft');
    Route::get('/aircraft', [TravelConsentController::class, 'publicAircraft'])->name('aircraft');
    Route::post('/submit_aircraft', [TravelConsentController::class, 'submitAircraft'])
        ->middleware('throttle:public-submit')
        ->name('submit_aircraft');
    Route::get('/receipt/{registration_no}', [TravelConsentController::class, 'receipt'])->name('receipt');
    Route::get('/pdf/{registration_no}', [TravelConsentController::class, 'downloadPdf'])->name('public_pdf');

    // Ship Sanitation (SSCC / SSCEC - Sertifikat Pengendalian Sanitasi Kapal)
    Route::get('/public_sanitasi', [TravelConsentController::class, 'publicSanitasi'])->name('public_sanitasi');
    Route::post('/submit_sanitasi', [TravelConsentController::class, 'submitSanitasi'])
        ->middleware('throttle:public-submit')
        ->name('submit_sanitasi');
    Route::get('/receipt_sanitasi/{registration_no}', [TravelConsentController::class, 'receiptSanitasi'])->name('receipt_sanitasi');
    Route::get('/doc_sanitasi/{id}', [TravelConsentController::class, 'docSanitasi'])->name('doc_sanitasi');

    // Pemakaian Alat Kesehatan Kotak P3K & Emergensi Pesawat
    Route::get('/public_alat', [TravelConsentController::class, 'publicAlat'])->name('public_alat');
    Route::post('/submit_alat', [TravelConsentController::class, 'submitAlat'])
        ->middleware('throttle:public-submit')
        ->name('submit_alat');
    Route::get('/receipt_alat/{registration_no}', [TravelConsentController::class, 'receiptAlat'])->name('receipt_alat');

    // Pemakaian Obat-obatan Kotak P3K & Emergensi Pesawat
    Route::get('/public_obat', [TravelConsentController::class, 'publicObat'])->name('public_obat');
    Route::post('/submit_obat', [TravelConsentController::class, 'submitObat'])
        ->middleware('throttle:public-submit')
        ->name('submit_obat');
    Route::get('/receipt_obat/{registration_no}', [TravelConsentController::class, 'receiptObat'])->name('receipt_obat');

    // Checklist Dokumen Persyaratan Izin Angkut Jenazah / Abu Jenazah / Kerangka Jenazah (TANGKAP -> BARANG)
    Route::get('/public_jenazah', [TravelConsentController::class, 'publicJenazah'])->name('public_jenazah');
    Route::get('/jenazah', [TravelConsentController::class, 'publicJenazah'])->name('jenazah');
    Route::post('/submit_jenazah', [TravelConsentController::class, 'submitJenazah'])
        ->middleware('throttle:public-submit')
        ->name('submit_jenazah');
    Route::get('/receipt_jenazah/{registration_no}', [TravelConsentController::class, 'receiptJenazah'])->name('receipt_jenazah');
    Route::get('/pdf_jenazah/{registration_no}', [TravelConsentController::class, 'downloadPdfJenazah'])->name('pdf_jenazah');

    // Pemeriksaan Kebersihan & Kerapian Kantor (BERHIAS)
    Route::get('/public_berhias', [BerhiasInspectionController::class, 'publicForm'])->name('public_berhias');
    Route::get('/berhias', [BerhiasInspectionController::class, 'publicForm'])->name('berhias');
    Route::post('/submit_berhias', [BerhiasInspectionController::class, 'publicStore'])
        ->middleware('throttle:public-submit')
        ->name('submit_berhias');
    Route::get('/receipt_berhias/{registration_no}', [BerhiasInspectionController::class, 'publicReceipt'])->name('receipt_berhias');
    Route::get('/pdf_berhias/{registration_no}', [BerhiasInspectionController::class, 'publicPdf'])->name('pdf_berhias');
});

// --- Logout Route (GET & POST) ---
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// --- Protected Enterprise Routes (Requires Authentication) ---
Route::middleware('auth')->group(function () {
    // Primary Dashboard (Landing post-login)
    Route::get('/', [DashboardController::class, 'dashboard'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/flight-radar', [DashboardController::class, 'flightRadar'])->name('dashboard.flight-radar');
    Route::get('/dashboard/vessel-radar', [DashboardController::class, 'vesselRadar'])->name('dashboard.vessel-radar');
    Route::get('/dashboard/transport-news', [DashboardController::class, 'transportNews'])->name('dashboard.transport-news');

    // Inertia.js Bridge Routes
    Route::prefix('inertia')->name('inertia.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard');
    });

    // Profile & Account Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');

    // Manajemen User & Role Akses per Modul berdasarkan Tim Kerja
    Route::prefix('manajemen-user')
        ->middleware('module:user-management')
        ->name('manajemen-user.')
        ->controller(UserManagementController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::post('/users', 'store')->name('users.store');
            Route::put('/users/{user}', 'update')->whereNumber('user')->name('users.update');
            Route::patch('/users/{user}/toggle-status', 'toggleStatus')->whereNumber('user')->name('users.toggle-status');
            Route::delete('/users/{user}', 'destroy')->whereNumber('user')->name('users.destroy');
            Route::post('/roles', 'storeRole')->name('roles.store');
            Route::put('/roles/{role}', 'updateRolePermissions')->whereNumber('role')->name('roles.update');
            Route::post('/roles/{role}/reset-defaults', 'resetRoleDefaults')->whereNumber('role')->name('roles.reset');
            Route::delete('/roles/{role}', 'destroyRole')->whereNumber('role')->name('roles.destroy');
            Route::post('/sync-duk', 'syncDuk')->name('sync-duk');
            Route::put('/live-chat/settings', [ChatController::class, 'updateSettings'])->name('live-chat.settings.update');
            Route::post('/live-chat/settings/reset', [ChatController::class, 'resetSettings'])->name('live-chat.settings.reset');
            Route::delete('/live-chat/history', [ChatController::class, 'clearHistory'])->name('live-chat.history.clear');
        });

    // System Activity & Audit Trail
    Route::get('/audit-logs', [ActivityLogController::class, 'index'])
        ->middleware('module:audit-logs')
        ->name('audit.index');

    // Unified Travel Consent Multi-Tab Hub
    Route::prefix('travel-consent')->middleware('module:travel-consent')->name('travel-consent.')->group(function () {
        Route::get('/', [TravelConsentHubController::class, 'index'])->name('index');
        Route::redirect('/portal', '/travel-consent')->name('portal');
        Route::get('/aircraft', [TravelConsentHubController::class, 'aircraftTab'])->name('aircraft');
        Route::get('/ship', [TravelConsentHubController::class, 'shipTab'])->name('ship');
        Route::get('/alat', [TravelConsentHubController::class, 'alatTab'])->name('alat');
        Route::get('/obat', [TravelConsentHubController::class, 'obatTab'])->name('obat');
        Route::get('/jenazah', [TravelConsentHubController::class, 'jenazahTab'])->name('jenazah');
    });

    // Aircraft Sanitation Inspection Management
    Route::prefix('aircraft-inspections')->middleware('module:travel-consent')->name('aircraft-inspections.')->group(function () {
        Route::get('/', [AircraftInspectionController::class, 'index'])->name('index');
        Route::redirect('/dashboard', '/dashboard');
        Route::put('/{id}/status', [AircraftInspectionController::class, 'updateStatus'])->name('updateStatus');
        Route::delete('/{id}', [AircraftInspectionController::class, 'destroy'])->name('destroy');
        Route::get('/export', [AircraftInspectionController::class, 'export'])->name('export');
        Route::get('/{id}/pdf', [AircraftInspectionController::class, 'downloadPdf'])->name('pdf');
        Route::get('/{id}', [AircraftInspectionController::class, 'show'])->whereNumber('id')->name('show');
    });

    // Flight Medical Kit Inspection Management (Alkes & Obat P3K / Emergensi)
    Route::prefix('flight-medical-inspections')->middleware('module:travel-consent')->name('flight-medical-inspections.')->group(function () {
        Route::get('/alat', [FlightMedicalInspectionController::class, 'indexAlat'])->name('alat.index');
        Route::get('/obat', [FlightMedicalInspectionController::class, 'indexObat'])->name('obat.index');
        Route::put('/{id}/status', [FlightMedicalInspectionController::class, 'updateStatus'])->name('updateStatus');
        Route::delete('/{id}', [FlightMedicalInspectionController::class, 'destroy'])->name('destroy');
        Route::get('/export', [FlightMedicalInspectionController::class, 'export'])->name('export');
    });

    // Ship Sanitation Inspection Management (Karantina Kesehatan Laut - SSCC / SSCEC)
    Route::prefix('ship-inspections')->middleware('module:ship-surveillance')->name('ship-inspections.')->group(function () {
        Route::get('/', [ShipInspectionController::class, 'index'])->name('index');
        Route::put('/{id}/status', [ShipInspectionController::class, 'updateStatus'])->name('updateStatus');
        Route::delete('/{id}', [ShipInspectionController::class, 'destroy'])->name('destroy');
        Route::get('/export', [ShipInspectionController::class, 'export'])->name('export');
        Route::get('/{id}/pdf', [ShipInspectionController::class, 'downloadPdf'])->name('pdf');
        Route::get('/{id}', [ShipInspectionController::class, 'show'])->whereNumber('id')->name('show');
    });

    // Pengawasan Barang (TANGKAP -> BARANG: Izin Angkut Jenazah / Abu / Kerangka)
    Route::get('/barang', [JenazahInspectionController::class, 'index'])
        ->middleware('module:barang')
        ->name('barang.index');

    // Izin Angkut Jenazah / Abu Jenazah / Kerangka Jenazah Management
    Route::prefix('jenazah-inspections')->middleware('module:barang')->name('jenazah-inspections.')->group(function () {
        Route::get('/', [JenazahInspectionController::class, 'index'])->name('index');
        Route::put('/{id}/status', [JenazahInspectionController::class, 'updateStatus'])->name('updateStatus');
        Route::delete('/{id}', [JenazahInspectionController::class, 'destroy'])->name('destroy');
        Route::get('/export', [JenazahInspectionController::class, 'export'])->name('export');
        Route::get('/{id}/pdf', [JenazahInspectionController::class, 'downloadPdf'])->name('pdf');
    });

    // Pengawasan Kekarantinaan Kedatangan Kapal (Maritime Declaration of Health / MDH)
    Route::prefix('ship-surveillance')->middleware('module:ship-surveillance')->name('ship-surveillance.')->group(function () {
        Route::get('/', [ShipHealthSurveillanceController::class, 'index'])->name('index');
        Route::get('/export/csv', [ShipHealthSurveillanceController::class, 'export'])->name('export');
        Route::post('/import/test-connection', [ShipHealthSurveillanceController::class, 'testImportConnection'])->name('import.test');
        Route::post('/import/direct', [ShipHealthSurveillanceController::class, 'importDirect'])->name('import.direct');
        Route::post('/import/file', [ShipHealthSurveillanceController::class, 'importFile'])->name('import.file');

        // Manajemen & Import Negara Zona Merah (PDF Kemenkes)
        Route::prefix('red-zones')->name('red-zones.')->group(function () {
            Route::get('/', [ShipHealthSurveillanceController::class, 'redZonesIndex'])->name('index');
            Route::post('/preview-pdf', [ShipHealthSurveillanceController::class, 'previewRedZonePdf'])->name('preview');
            Route::post('/apply', [ShipHealthSurveillanceController::class, 'applyRedZoneUpdate'])->name('apply');
            Route::post('/country', [ShipHealthSurveillanceController::class, 'storeRedZoneCountry'])->name('store');
            Route::patch('/{country}/toggle', [ShipHealthSurveillanceController::class, 'toggleRedZoneCountry'])->whereNumber('country')->name('toggle');
            Route::post('/reset', [ShipHealthSurveillanceController::class, 'resetRedZoneDefaults'])->name('reset');
        });

        // 4 Formulir Pemeriksaan Lapangan Kapal TANGKAP
        Route::prefix('boarding-inspections')->name('boarding.')->group(function () {
            Route::get('/export', [ShipBoardingInspectionController::class, 'export'])->name('export');
            Route::post('/', [ShipBoardingInspectionController::class, 'store'])->name('store');
            Route::put('/{id}', [ShipBoardingInspectionController::class, 'update'])->whereNumber('id')->name('update');
            Route::delete('/{id}', [ShipBoardingInspectionController::class, 'destroy'])->whereNumber('id')->name('destroy');
            Route::get('/{id}/pdf', [ShipBoardingInspectionController::class, 'downloadPdf'])->whereNumber('id')->name('pdf');
        });

        Route::get('/{id}', [ShipHealthSurveillanceController::class, 'show'])->whereNumber('id')->name('show');
        Route::patch('/{id}/gross-tonnage', [ShipHealthSurveillanceController::class, 'updateGrossTonnage'])->whereNumber('id')->name('updateGrossTonnage');
        Route::put('/{id}/verify', [ShipHealthSurveillanceController::class, 'verify'])->whereNumber('id')->name('verify');
        Route::delete('/{id}', [ShipHealthSurveillanceController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    // SINKARKES - Laporan Karantina Kesehatan Terpadu BKK Kelas I Bandung
    Route::prefix('sinkarkes')->middleware('module:sinkarkes')->name('sinkarkes.')->group(function () {
        Route::get('/dashboard', [SinkarkesController::class, 'dashboard'])->name('dashboard');
        Route::get('/', [SinkarkesController::class, 'index'])->name('index');
        Route::post('/', [SinkarkesController::class, 'store'])->name('store');
        Route::get('/export', [SinkarkesController::class, 'exportExcel'])->name('export');
        Route::post('/import', [SinkarkesController::class, 'importExcel'])->name('import');
    });

    // SINKARKES Harian - Rekap Data Harian Kapal & Pesawat (akumulasi ke SINKARKES)
    Route::prefix('sinkarkes-daily')->middleware('module:sinkarkes-daily')->name('sinkarkes-daily.')->group(function () {
        Route::get('/', [SinkarkesDailyController::class, 'index'])->name('index');
        Route::post('/', [SinkarkesDailyController::class, 'store'])->name('store');
        Route::delete('/{id}', [SinkarkesDailyController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::post('/sync', [SinkarkesDailyController::class, 'sync'])->name('sync');
        Route::post('/import', [SinkarkesDailyController::class, 'importExcel'])->name('import');
        Route::get('/export', [SinkarkesDailyController::class, 'exportExcel'])->name('export');
    });

    // Sanitasi Lingkungan (Pengawasan TPP, SAB, HSBU)
    Route::prefix('sanitasi-lingkungan')->middleware('module:sanitasi-lingkungan')->name('sanitasi.')->group(function () {
        Route::get('/', [PrlController::class, 'sanitasiIndex'])->name('index');
        Route::get('/tpp', [PrlController::class, 'tppTab'])->name('tpp');
        Route::get('/sab', [PrlController::class, 'sabTab'])->name('sab');
        Route::get('/hsbu', [PrlController::class, 'hsbuTab'])->name('hsbu');
        Route::get('/export/{type}', [PrlController::class, 'exportExcel'])->name('export');
        Route::get('/inspeksi/{type}/{id}/pdf', [PrlController::class, 'printPdf'])->name('pdf');
        Route::post('/tpp', [PrlController::class, 'storeTpp'])->name('storeTpp');
        Route::post('/sab', [PrlController::class, 'storeSab'])->name('storeSab');
        Route::post('/hsbu', [PrlController::class, 'storeHsbu'])->name('storeHsbu');
        Route::post('/inspeksi/tpp', [PrlController::class, 'storeInspeksiTpp'])->name('storeInspeksiTpp');
        Route::put('/inspeksi/tpp/{id}', [PrlController::class, 'updateInspeksiTpp'])->name('updateInspeksiTpp');
        Route::post('/inspeksi/sab', [PrlController::class, 'storeInspeksiSab'])->name('storeInspeksiSab');
        Route::put('/inspeksi/sab/{id}', [PrlController::class, 'updateInspeksiSab'])->name('updateInspeksiSab');
        Route::post('/inspeksi/hsbu', [PrlController::class, 'storeInspeksiHsbu'])->name('storeInspeksiHsbu');
        Route::put('/inspeksi/hsbu/{id}', [PrlController::class, 'updateInspeksiHsbu'])->name('updateInspeksiHsbu');
        Route::delete('/inspeksi/{type}/{id}', [PrlController::class, 'destroyInspeksi'])->name('destroyInspeksi');
        Route::delete('/sarana/{type}/{id}', [PrlController::class, 'destroySarana'])->name('destroySarana');
    });

    // Surveilans Vektor dan Reservoar (SIVERA)
    Route::prefix('sivera')->middleware('module:sivera')->name('sivera.')->group(function () {
        Route::get('/', [SiveraController::class, 'index'])->name('index');
        Route::get('/dashboard', [SiveraController::class, 'index'])->name('dashboard');
        Route::get('/vektor/{vektor}', [SiveraController::class, 'index'])->name('vektor');
        Route::get('/export', [SiveraController::class, 'exportExcel'])->name('export');
        Route::get('/{id}/pdf/{tipe?}', [SiveraController::class, 'printPdf'])->name('pdf');
        Route::get('/jentik/pdf/{id}/{tipe?}', [SiveraController::class, 'printJentikPdf'])->name('jentik.pdf');
        Route::get('/lalat/pdf/{id}', [SiveraController::class, 'printLalatPdf'])->name('lalat.pdf');
        Route::post('/', [SiveraController::class, 'store'])->name('store');
        Route::put('/{id}', [SiveraController::class, 'update'])->name('update');
        Route::post('/{id}/pengendalian', [SiveraController::class, 'updatePengendalian'])->name('pengendalian');
        Route::delete('/{id}', [SiveraController::class, 'destroy'])->name('destroy');
    });

    // Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang
    Route::inertia('/kesehatan-orang/stok-vaksin', 'KesehatanOrang/StokVaksin')
        ->middleware('module:stok-vaksin')
        ->name('kesehatan-orang.stok-vaksin');
    Route::get('/kesehatan-orang/pelatuk', [\App\Http\Controllers\KesehatanOrangController::class, 'pelatuk'])
        ->middleware('module:pelatuk')
        ->name('kesehatan-orang.pelatuk');
    Route::get('/kesehatan-orang/icd10-search', [\App\Http\Controllers\KesehatanOrangController::class, 'searchIcd10'])->name('kesehatan-orang.icd10-search');

    Route::prefix('/kesehatan-orang/form-rujukan')
        ->middleware('module:pelatuk')
        ->name('kesehatan-orang.form-rujukan.')
        ->controller(\App\Http\Controllers\PelatukRujukanController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::get('/{record}/pdf', 'pdf')->name('pdf');
            Route::post('/', 'store')->name('store');
            Route::put('/{record}', 'update')->name('update');
            Route::delete('/{record}', 'destroy')->name('destroy');
        });

    Route::prefix('/kesehatan-orang/komorbid')
        ->middleware('module:pelatuk')
        ->name('kesehatan-orang.komorbid.')
        ->controller(\App\Http\Controllers\PelatukKomorbidController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::post('/import', 'import')->name('import');
            Route::post('/medicines', 'storeMedicine')->name('medicines.store');
            Route::put('/medicines/{medicine}', 'updateMedicine')->name('medicines.update');
            Route::delete('/medicines/{medicine}', 'destroyMedicine')->name('medicines.destroy');
            Route::get('/{record}/pdf', 'pdf')->name('pdf');
            Route::post('/', 'store')->name('store');
            Route::put('/{record}', 'update')->name('update');
            Route::delete('/{record}', 'destroy')->name('destroy');
        });

    Route::prefix('/kesehatan-orang/skrining-terintegrasi')
        ->middleware('module:skrining-terintegrasi')
        ->name('kesehatan-orang.skrining-terintegrasi.')
        ->controller(\App\Http\Controllers\SkriningTerintegrasiController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::get('/{record}/pdf', 'pdf')->name('pdf');
            Route::post('/', 'store')->name('store');
            Route::put('/{record}', 'update')->name('update');
            Route::delete('/{record}', 'destroy')->name('destroy');
        });

    foreach (\App\Models\KesehatanOrangRecord::CATEGORY_CONFIGS as $kategoriKey => $kategoriCfg) {
        $slug = $kategoriCfg['slug'];
        Route::prefix("/kesehatan-orang/{$slug}")
            ->middleware('module:pelatuk')
            ->name("kesehatan-orang.{$slug}")
            ->controller(\App\Http\Controllers\KesehatanOrangController::class)
            ->group(function () use ($kategoriKey) {
                Route::get('/', 'index')->defaults('kategori', $kategoriKey);
                Route::get('/export', 'export')->name('.export')->defaults('kategori', $kategoriKey);
                Route::post('/import', 'import')->name('.import')->defaults('kategori', $kategoriKey);
                Route::post('/', 'store')->name('.store')->defaults('kategori', $kategoriKey);
                Route::put('/{record}', 'update')->name('.update')->defaults('kategori', $kategoriKey);
                Route::delete('/{record}', 'destroy')->name('.destroy')->defaults('kategori', $kategoriKey);
            });
    }

    // Tim Kerja Layanan Publik & Zona Integritas — SKM & IPAK (SUKMA)
    Route::prefix('layanan-publik/skm')->middleware('module:skm')->name('layanan-publik.skm.')->group(function () {
        Route::get('/', [SurveyKepuasanMasyarakatController::class, 'index'])->name('index');
        Route::get('/export', [SurveyKepuasanMasyarakatController::class, 'export'])->name('export');
    });

    Route::prefix('layanan-publik/ipak')->middleware('module:ipak')->name('layanan-publik.ipak.')->group(function () {
        Route::get('/', [SurveyIpakController::class, 'index'])->name('index');
        Route::get('/export', [SurveyIpakController::class, 'export'])->name('export');
    });

    Route::prefix('layanan-publik/berhias')->middleware('module:berhias')->name('layanan-publik.berhias.')->group(function () {
        Route::get('/', [BerhiasInspectionController::class, 'index'])->name('index');
        Route::post('/', [BerhiasInspectionController::class, 'store'])->name('store');
        Route::put('/{id}', [BerhiasInspectionController::class, 'update'])->name('update');
        Route::patch('/{id}/follow-up', [BerhiasInspectionController::class, 'updateFollowUp'])->name('follow-up');
        Route::delete('/{id}', [BerhiasInspectionController::class, 'destroy'])->name('destroy');
        Route::get('/export', [BerhiasInspectionController::class, 'export'])->name('export');
        Route::get('/{id}/pdf', [BerhiasInspectionController::class, 'pdf'])->name('pdf');
    });

    // Pengendalian Risiko Lingkungan (PRL / KESLING - Backwards Compatibility Aliases)
    Route::prefix('prl')->name('prl.')->group(function () {
        Route::get('/', [PrlController::class, 'index'])->name('index');
        Route::get('/tpp', [PrlController::class, 'tppTab'])->name('tpp');
        Route::get('/sab', [PrlController::class, 'sabTab'])->name('sab');
        Route::get('/hsbu', [PrlController::class, 'hsbuTab'])->name('hsbu');
        Route::get('/sivera', [PrlController::class, 'siveraTab'])->name('sivera');
        Route::get('/export/{type}', [PrlController::class, 'exportExcel'])->name('export');
        Route::get('/inspeksi/{type}/{id}/pdf', [PrlController::class, 'printPdf'])->name('pdf');
        Route::get('/sivera/{id}/pdf/{tipe?}', [PrlController::class, 'printSiveraPdf'])->name('sivera.pdf');
        Route::get('/sivera_jentik/pdf/{id}/{tipe?}', [PrlController::class, 'printSiveraJentikPdf'])->name('sivera.jentik.pdf');
        Route::get('/sivera_lalat/pdf/{id}', [PrlController::class, 'printSiveraLalatPdf'])->name('sivera.lalat.pdf');
        Route::post('/tpp', [PrlController::class, 'storeTpp'])->name('storeTpp');
        Route::post('/sab', [PrlController::class, 'storeSab'])->name('storeSab');
        Route::post('/hsbu', [PrlController::class, 'storeHsbu'])->name('storeHsbu');
        Route::post('/inspeksi/tpp', [PrlController::class, 'storeInspeksiTpp'])->name('storeInspeksiTpp');
        Route::put('/inspeksi/tpp/{id}', [PrlController::class, 'updateInspeksiTpp'])->name('updateInspeksiTpp');
        Route::post('/inspeksi/sab', [PrlController::class, 'storeInspeksiSab'])->name('storeInspeksiSab');
        Route::put('/inspeksi/sab/{id}', [PrlController::class, 'updateInspeksiSab'])->name('updateInspeksiSab');
        Route::post('/inspeksi/hsbu', [PrlController::class, 'storeInspeksiHsbu'])->name('storeInspeksiHsbu');
        Route::put('/inspeksi/hsbu/{id}', [PrlController::class, 'updateInspeksiHsbu'])->name('updateInspeksiHsbu');
        Route::post('/sivera', [PrlController::class, 'storeSivera'])->name('storeSivera');
        Route::put('/sivera/{id}', [PrlController::class, 'updateSivera'])->name('updateSivera');
        Route::post('/sivera/{id}/pengendalian', [PrlController::class, 'updatePengendalianSivera'])->name('updatePengendalianSivera');
        Route::delete('/inspeksi/{type}/{id}', [PrlController::class, 'destroyInspeksi'])->name('destroyInspeksi');
        Route::delete('/sarana/{type}/{id}', [PrlController::class, 'destroySarana'])->name('destroySarana');
        Route::post('/sync', [PrlController::class, 'syncFromSimply'])->name('sync');
        Route::post('/test-connection', [PrlController::class, 'testSimplyConnection'])->name('testConnection');
    });

    // System Data Exports (Excel, CSV, PDF)
    Route::prefix('exports/audit-logs')
        ->middleware(['module:audit-logs', 'throttle:exports'])
        ->name('exports.audit.')
        ->group(function () {
            Route::get('/excel', [ExportController::class, 'exportExcel'])->name('excel');
            Route::get('/csv', [ExportController::class, 'exportCsv'])->name('csv');
            Route::get('/pdf', [ExportController::class, 'exportPdf'])->name('pdf');
        });

    // Dokumentasi Manual Book PDF
    Route::get('/docs/manual-book/download', [ExportController::class, 'exportManualBookPdf'])->name('docs.manual-book.download');

    // Pusat Migrasi & Import Database Simply (CI4) -> Sadaya
    Route::prefix('database-import')->middleware('module:database-import')->name('database-import.')->group(function () {
        Route::get('/', [DataMigrationController::class, 'index'])->name('index');
        Route::post('/save-config', [DataMigrationController::class, 'saveConfig'])->name('saveConfig');
        Route::post('/save-auto-sync', [DataMigrationController::class, 'saveAutoSync'])->name('saveAutoSync');
        Route::post('/sync-now', [DataMigrationController::class, 'runAutoSyncNow'])->name('syncNow');
        Route::post('/test-connection', [DataMigrationController::class, 'testConnection'])->name('test');
        Route::post('/migrate', [DataMigrationController::class, 'migrate'])->name('migrate');
        Route::post('/import-file', [DataMigrationController::class, 'importFile'])->name('importFile');
    });

    // In-App & Real-Time Notifications (Reverb WebSocket Powered)
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('readAll');
    });

    // Real-Time Live Chat (Reverb WebSocket Powered + Online Presence & Personal DM)
    Route::get('/chat/messages', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/contacts', [ChatController::class, 'contacts'])->name('chat.contacts');
    Route::post('/chat/heartbeat', [ChatController::class, 'heartbeat'])->name('chat.heartbeat');
    Route::post('/chat/messages', [ChatController::class, 'send'])->name('chat.send');
    Route::get('/chat/messages/{chatMessage}/attachment', [ChatController::class, 'attachment'])
        ->whereNumber('chatMessage')
        ->name('chat.attachment');
    Route::delete('/chat/messages/{chatMessage}', [ChatController::class, 'destroy'])
        ->whereNumber('chatMessage')
        ->name('chat.destroy');

    // User Impersonation Routes (/impersonate/take/{id} & /impersonate/leave)
    Route::impersonate();
});
