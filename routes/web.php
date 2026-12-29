<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicRegistrationController;
use App\Http\Controllers\MasterData\ClinicController;
use App\Http\Controllers\MasterData\UserController;
use App\Http\Controllers\MasterData\DoctorController;
use App\Http\Controllers\MasterData\MedicineCategoryController;
use App\Http\Controllers\MasterData\MedicineController;
use App\Http\Controllers\MasterData\EmployeeController;

/*
|--------------------------------------------------------------------------
| Public Routes (Landing Page & Online Patient Registration)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicRegistrationController::class, 'index'])->name('landing');
Route::get('/cek-antrean', [PublicRegistrationController::class, 'queueStatus'])
    ->middleware('throttle:60,1')
    ->name('public.queue.status');
Route::post('/cek-pasien', [PublicRegistrationController::class, 'lookup'])
    ->middleware('throttle:30,1')
    ->name('public.patient.lookup');
Route::post('/daftar-periksa', [PublicRegistrationController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('public.register.store');

/*
|--------------------------------------------------------------------------
| Auth Routes (Guest Only)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'clinic.access'])->group(function () {

    // Logout
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /*
    |----------------------------------------------------------------------
    | Master Data (Super Admin, Manager)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:super_admin,manager')->prefix('master')->name('master.')->group(function () {

        // Clinics
        Route::get('clinics', [ClinicController::class, 'index'])->name('clinics.index');
        Route::post('clinics', [ClinicController::class, 'store'])->name('clinics.store');
        Route::put('clinics/{clinic}', [ClinicController::class, 'update'])->name('clinics.update');
        Route::delete('clinics/{clinic}', [ClinicController::class, 'destroy'])->name('clinics.destroy');

        // Users
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Doctors
        Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
        Route::post('doctors', [DoctorController::class, 'store'])->name('doctors.store');
        Route::put('doctors/{doctor}', [DoctorController::class, 'update'])->name('doctors.update');
        Route::delete('doctors/{doctor}', [DoctorController::class, 'destroy'])->name('doctors.destroy');


       });

    /*
    |----------------------------------------------------------------------
    | Pelayanan (Admin, Super Admin, Doctor, Manager)
    |----------------------------------------------------------------------
    | Patients, Visits, Medical Records are shared access.
    */
    Route::middleware('role:super_admin,admin,doctor,manager')->group(function () {
        Route::get('patients/import', [\App\Http\Controllers\PatientImportController::class, 'index'])->name('patients.import');
        Route::post('patients/import', [\App\Http\Controllers\PatientImportController::class, 'store'])->name('patients.import.store');
        Route::get('patients/import/template', [\App\Http\Controllers\PatientImportController::class, 'template'])->name('patients.import.template');
        Route::get('patients/search-code', [\App\Http\Controllers\PatientController::class, 'searchByCode'])->name('patients.search-code');
        Route::resource('patients', \App\Http\Controllers\PatientController::class);

        // Kunjungan / Antrean
        Route::get('visits', [\App\Http\Controllers\VisitController::class, 'index'])->name('visits.index');
        Route::post('visits', [\App\Http\Controllers\VisitController::class, 'store'])->name('visits.store');
        Route::put('visits/{visit}', [\App\Http\Controllers\VisitController::class, 'update'])->name('visits.update');
        Route::delete('visits/{visit}', [\App\Http\Controllers\VisitController::class, 'destroy'])->name('visits.destroy');
        Route::get('api/patients/search', [\App\Http\Controllers\VisitController::class, 'searchPatients'])->name('api.patients.search');

        // Rekam Medis (Medical Records) - Primarily for Doctor
        Route::get('visits/{visit}/medical-records', [\App\Http\Controllers\MedicalRecordController::class, 'edit'])->name('medical-records.edit');
        Route::post('visits/{visit}/medical-records', [\App\Http\Controllers\MedicalRecordController::class, 'store'])->name('medical-records.store');
        Route::get('api/rme/icd10', [\App\Http\Controllers\MedicalRecordController::class, 'searchIcd10'])->name('api.rme.icd10');
        Route::get('api/rme/icd9', [\App\Http\Controllers\MedicalRecordController::class, 'searchIcd9'])->name('api.rme.icd9');

        // Integrasi SATUSEHAT (FHIR R4)
        Route::prefix('integrations/satusehat')->name('satusehat.')->group(function () {
            Route::get('/', [\App\Http\Controllers\SatusehatController::class, 'index'])->name('index');
            Route::put('/config', [\App\Http\Controllers\SatusehatController::class, 'updateConfig'])->name('config.update');
            Route::post('/test-connection', [\App\Http\Controllers\SatusehatController::class, 'testConnection'])->name('test');
            Route::post('/patients/{patient}/lookup-ihs', [\App\Http\Controllers\SatusehatController::class, 'lookupPatientIhs'])->name('patients.lookup');
            Route::post('/doctors/{doctor}/lookup-ihs', [\App\Http\Controllers\SatusehatController::class, 'lookupDoctorIhs'])->name('doctors.lookup');
            Route::post('/visits/{visit}/sync', [\App\Http\Controllers\SatusehatController::class, 'syncVisit'])->name('visits.sync');
        });

        // Integrasi BPJS Kesehatan PCare (FKTP)
        Route::prefix('integrations/pcare')->name('pcare.')->group(function () {
            Route::get('/', [\App\Http\Controllers\PcareController::class, 'index'])->name('index');
            Route::put('/config', [\App\Http\Controllers\PcareController::class, 'updateConfig'])->name('config.update');
            Route::post('/test-connection', [\App\Http\Controllers\PcareController::class, 'testConnection'])->name('test');
            Route::post('/peserta/lookup', [\App\Http\Controllers\PcareController::class, 'lookupPeserta'])->name('peserta.lookup');
            Route::post('/patients/{patient}/check-bpjs', [\App\Http\Controllers\PcareController::class, 'checkPatientBpjs'])->name('patients.check');
            Route::put('/doctors/{doctor}/code', [\App\Http\Controllers\PcareController::class, 'updateDoctorCode'])->name('doctors.code');
            Route::post('/visits/{visit}/sync', [\App\Http\Controllers\PcareController::class, 'syncVisit'])->name('visits.sync');
        });

        // Dokter: Resep Obat API
        Route::post('visits/{visit}/prescriptions', [\App\Http\Controllers\Doctor\PrescriptionDraftController::class, 'store'])->name('prescriptions.draft');
        Route::get('api/medicines/search', [\App\Http\Controllers\Doctor\PrescriptionDraftController::class, 'searchMedicines'])->name('api.medicines.search');
        Route::get('api/medicines/{medicine}/batches', [\App\Http\Controllers\Doctor\PrescriptionDraftController::class, 'getBatches'])->name('api.medicines.batches');

             // Employees (Karyawan)
        Route::get('employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

    });

    /*
    |----------------------------------------------------------------------
    | Inventory (Farmasi / Gudang Obat)
    |----------------------------------------------------------------------
    | Shared by Admin, Super Admin, Manager, and Pharmacist.
    */
    /*
    |----------------------------------------------------------------------
    | Inventory (Farmasi / Gudang Obat)
    |----------------------------------------------------------------------
    | Shared by Admin, Super Admin, Manager, Pharmacist, and Doctor.
    */
    Route::middleware('role:super_admin,admin,pharmacist,manager,doctor')->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('stocks/export', [\App\Http\Controllers\Inventory\StockController::class, 'export'])->name('stocks.export');
        Route::get('stocks', [\App\Http\Controllers\Inventory\StockController::class, 'index'])->name('stocks.index');
        Route::post('stocks', [\App\Http\Controllers\Inventory\StockController::class, 'store'])->name('stocks.store');
        Route::put('stocks/{stock}/adjust', [\App\Http\Controllers\Inventory\StockController::class, 'adjust'])->name('stocks.adjust');
        // Resep
        Route::get('prescriptions', [\App\Http\Controllers\Inventory\PrescriptionController::class, 'index'])->name('prescriptions.index');
        Route::get('prescriptions/{prescription}/process', [\App\Http\Controllers\Inventory\PrescriptionController::class, 'edit'])->name('prescriptions.edit');
        Route::put('prescriptions/{prescription}/process', [\App\Http\Controllers\Inventory\PrescriptionController::class, 'finalize'])->name('prescriptions.finalize');

        // Fitur Tambahan Farmasi
        Route::get('other-clinics-stock', [\App\Http\Controllers\Inventory\StockController::class, 'otherClinics'])->name('other-clinics.index');
        Route::get('medicine-receipts', [\App\Http\Controllers\Inventory\StockController::class, 'receipts'])->name('receipts.index');
        Route::get('stock-reports', [\App\Http\Controllers\Inventory\StockController::class, 'reports'])->name('reports.index');
        Route::get('stocks/history', [\App\Http\Controllers\Inventory\StockController::class, 'history'])->name('stocks.history');

        // Medicine Categories
        Route::get('medicine-categories', [MedicineCategoryController::class, 'index'])->name('medicine-categories.index');
        Route::post('medicine-categories', [MedicineCategoryController::class, 'store'])->name('medicine-categories.store');
        Route::put('medicine-categories/{medicineCategory}', [MedicineCategoryController::class, 'update'])->name('medicine-categories.update');
        Route::delete('medicine-categories/{medicineCategory}', [MedicineCategoryController::class, 'destroy'])->name('medicine-categories.destroy');

        // Medicines
        Route::get('medicines', [MedicineController::class, 'index'])->name('medicines.index');
        Route::post('medicines', [MedicineController::class, 'store'])->name('medicines.store');
        Route::put('medicines/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');
        Route::delete('medicines/{medicine}', [MedicineController::class, 'destroy'])->name('medicines.destroy');
    });

    // Audit Logs (Super Admin only)
    Route::middleware('role:super_admin')->get('audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');

    // Monitoring & Settings
    Route::middleware('role:super_admin,admin,manager,doctor')->group(function() {
        Route::get('mcu/export', [\App\Http\Controllers\McuController::class, 'export'])->name('mcu.export');
        Route::get('mcu', [\App\Http\Controllers\McuController::class, 'index'])->name('mcu.index');
        Route::get('mcu/{patient}/history', [\App\Http\Controllers\McuController::class, 'history'])->name('mcu.history');
        Route::post('mcu', [\App\Http\Controllers\McuController::class, 'store'])->name('mcu.store');
        
        // Data Santri
        Route::resource('santri', \App\Http\Controllers\SantriController::class)->except(['create', 'show', 'edit']);
        
        Route::get('reports', [DashboardController::class, 'reports'])->name('reports.index');
        Route::get('settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
        Route::patch('settings/profile', [\App\Http\Controllers\SettingsController::class, 'updateProfile'])->name('settings.profile.update');
        Route::patch('settings/password', [\App\Http\Controllers\SettingsController::class, 'updatePassword'])->name('settings.password.update');
        Route::patch('settings/clinic', [\App\Http\Controllers\SettingsController::class, 'updateClinic'])->name('settings.clinic.update');
    });

    // Pilih / Switch Klinik
    Route::get('/select-clinic', [\App\Http\Controllers\ClinicSelectionController::class, 'show'])->name('clinic.select');
    Route::post('/set-clinic', [\App\Http\Controllers\ClinicSelectionController::class, 'set'])->name('clinic.set');
});
