<?php

use App\Http\Controllers\Admin\AccessGroupController;
use App\Http\Controllers\Admin\FirstLoginController as AdministrativeFirstLoginController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admissions\AdmissionTrackingController;
use App\Http\Controllers\Admissions\PublicAdmissionController;
use App\Http\Controllers\Director\AcademicStructureController;
use App\Http\Controllers\Director\DirectorDashboardController;
use App\Http\Controllers\Director\StudentEnrollmentController;
use App\Http\Controllers\Director\SubjectController;
use App\Http\Controllers\Director\TeachingAssignmentController;
use App\Http\Controllers\Director\TeachingSessionController;
use App\Http\Controllers\Director\TeachingUnitController;
use App\Http\Controllers\Professor\TimetableController as ProfessorTimetableController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Secretariat\AdmissionApplicationController;
use App\Http\Controllers\Student\FirstLoginController;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Student\TimetableController as StudentTimetableController;
use App\Support\RedirectByRole;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/admissions/preinscription', [PublicAdmissionController::class, 'create'])
    ->name('admissions.create');
Route::post('/admissions/preinscription', [PublicAdmissionController::class, 'store'])
    ->middleware('throttle:admissions')
    ->name('admissions.store');
Route::post('/admissions/preinscription/renvoyer-verification', [PublicAdmissionController::class, 'resendVerification'])
    ->middleware('throttle:admissions')
    ->name('admissions.verification.resend');
Route::get('/admissions/verification/{admissionApplication}', [PublicAdmissionController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('admissions.verification.confirm');
Route::get('/admissions/suivi', [AdmissionTrackingController::class, 'show'])
    ->name('admissions.track.show');
Route::post('/admissions/suivi', [AdmissionTrackingController::class, 'check'])
    ->middleware('throttle:5,1')
    ->name('admissions.track.check');
Route::post('/admissions/suivi/pieces', [AdmissionTrackingController::class, 'storeAttachments'])
    ->middleware('throttle:admissions')
    ->name('admissions.track.attachments.store');

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/etudiant/premiere-connexion', [FirstLoginController::class, 'edit'])
        ->name('student.first-login.edit');
    Route::put('/etudiant/premiere-connexion', [FirstLoginController::class, 'update'])
        ->name('student.first-login.update');
    Route::get('/premiere-connexion', [AdministrativeFirstLoginController::class, 'edit'])
        ->name('account.first-login.edit');
    Route::put('/premiere-connexion', [AdministrativeFirstLoginController::class, 'update'])
        ->name('account.first-login.update');
});

// Route /dashboard : redirige vers le bon dashboard selon le rôle.
Route::get('/dashboard', function () {
    return redirect(RedirectByRole::routeFor(request()->user()));
})->middleware(['auth', 'active.user', 'verified', 'student.credentials.completed'])->name('dashboard');

Route::middleware(['auth', 'active.user', 'student.credentials.completed'])->group(function () {
    // Profil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dashboards protégés par rôle
    Route::get('/admin/dashboard', fn () => Inertia::render('Dashboard/Admin'))
        ->middleware('role:super-administrateur')
        ->name('admin.dashboard');

    Route::middleware(['role:super-administrateur', 'permission:roles.manage'])
        ->prefix('admin/roles')
        ->name('admin.roles.')
        ->controller(RolePermissionController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{role}', 'update')->name('update');
            Route::delete('/{role}', 'destroy')->name('destroy');
        });

    Route::middleware(['role:super-administrateur', 'permission:users.manage'])
        ->prefix('admin/utilisateurs')
        ->name('admin.users.')
        ->controller(UserManagementController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{user}', 'update')->name('update');
            Route::patch('/{user}/activation', 'updateActivation')->name('activation.update');
            Route::post('/{user}/identifiants', 'resendCredentials')->name('credentials.resend');
        });

    Route::middleware(['role:super-administrateur', 'permission:groups.manage'])
        ->prefix('admin/groupes')
        ->name('admin.groups.')
        ->controller(AccessGroupController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{accessGroup}', 'update')->name('update');
            Route::delete('/{accessGroup}', 'destroy')->name('destroy');
        });

    Route::get('/directeur/dashboard', DirectorDashboardController::class)
        ->middleware('role:directeur-academique')
        ->name('directeur.dashboard');

    Route::middleware('permission:academic_structure.manage')
        ->prefix('directeur/structure-pedagogique')
        ->name('academic-structure.')
        ->group(function () {
            Route::get('/', [AcademicStructureController::class, 'index'])->name('index');

            Route::post('/annees', [AcademicStructureController::class, 'storeAcademicYear'])->name('years.store');
            Route::put('/annees/{academicYear}', [AcademicStructureController::class, 'updateAcademicYear'])->name('years.update');
            Route::delete('/annees/{academicYear}', [AcademicStructureController::class, 'destroyAcademicYear'])->name('years.destroy');

            Route::post('/semestres', [AcademicStructureController::class, 'storeSemester'])->name('semesters.store');
            Route::put('/semestres/{semester}', [AcademicStructureController::class, 'updateSemester'])->name('semesters.update');
            Route::delete('/semestres/{semester}', [AcademicStructureController::class, 'destroySemester'])->name('semesters.destroy');

            Route::post('/formations', [AcademicStructureController::class, 'storeFormation'])->name('formations.store');
            Route::put('/formations/{formation}', [AcademicStructureController::class, 'updateFormation'])->name('formations.update');
            Route::delete('/formations/{formation}', [AcademicStructureController::class, 'destroyFormation'])->name('formations.destroy');

            Route::post('/classes', [AcademicStructureController::class, 'storeSchoolClass'])->name('classes.store');
            Route::put('/classes/{schoolClass}', [AcademicStructureController::class, 'updateSchoolClass'])->name('classes.update');
            Route::delete('/classes/{schoolClass}', [AcademicStructureController::class, 'destroySchoolClass'])->name('classes.destroy');

            Route::post('/salles', [AcademicStructureController::class, 'storeRoom'])->name('rooms.store');
            Route::put('/salles/{room}', [AcademicStructureController::class, 'updateRoom'])->name('rooms.update');
            Route::delete('/salles/{room}', [AcademicStructureController::class, 'destroyRoom'])->name('rooms.destroy');

            Route::post('/unites-enseignement', [TeachingUnitController::class, 'store'])->name('teaching-units.store');
            Route::put('/unites-enseignement/{teachingUnit}', [TeachingUnitController::class, 'update'])->name('teaching-units.update');
            Route::delete('/unites-enseignement/{teachingUnit}', [TeachingUnitController::class, 'destroy'])->name('teaching-units.destroy');

            Route::post('/matieres', [SubjectController::class, 'store'])->name('subjects.store');
            Route::put('/matieres/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
            Route::delete('/matieres/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

            Route::post('/inscriptions', [StudentEnrollmentController::class, 'store'])->name('enrollments.store');

            Route::post('/affectations-enseignement', [TeachingAssignmentController::class, 'store'])->name('teaching-assignments.store');
            Route::put('/affectations-enseignement/{teachingAssignment}', [TeachingAssignmentController::class, 'update'])->name('teaching-assignments.update');
            Route::delete('/affectations-enseignement/{teachingAssignment}', [TeachingAssignmentController::class, 'destroy'])->name('teaching-assignments.destroy');
        });

    Route::middleware(['role:directeur-academique', 'permission:timetable.manage'])
        ->prefix('directeur/emploi-du-temps')
        ->name('timetable.')
        ->controller(TeachingSessionController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/seances', 'store')->name('sessions.store');
        });

    Route::get('/professeur/dashboard', fn () => Inertia::render('Dashboard/Professeur'))
        ->middleware('role:professeur')
        ->name('professeur.dashboard');
    Route::get('/professeur/emploi-du-temps', [ProfessorTimetableController::class, 'index'])
        ->middleware('role:professeur')
        ->name('professeur.timetable.index');

    Route::get('/etudiant/dashboard', StudentDashboardController::class)
        ->middleware('role:etudiant')
        ->name('etudiant.dashboard');
    Route::get('/etudiant/emploi-du-temps', [StudentTimetableController::class, 'index'])
        ->middleware('role:etudiant')
        ->name('etudiant.timetable.index');

    Route::get('/candidat/dashboard', fn () => Inertia::render('Dashboard/Candidat'))
        ->middleware('role:candidat')
        ->name('candidat.dashboard');

    Route::get('/secretariat/dashboard', fn () => Inertia::render('Dashboard/Secretariat'))
        ->middleware('role:secretariat')
        ->name('secretariat.dashboard');

    Route::prefix('secretariat/admissions')
        ->name('secretariat.admissions.')
        ->group(function () {
            Route::get('/', [AdmissionApplicationController::class, 'index'])
                ->middleware('permission:admissions.view')
                ->name('index');
            Route::get('/{admissionApplication}', [AdmissionApplicationController::class, 'show'])
                ->middleware('permission:admissions.view')
                ->name('show');
            Route::put('/{admissionApplication}/statut', [AdmissionApplicationController::class, 'updateStatus'])
                ->middleware('permission:admissions.review')
                ->name('status.update');
            Route::get('/{admissionApplication}/pieces/{attachment}', [
                AdmissionApplicationController::class,
                'downloadAttachment',
            ])->scopeBindings()->middleware('permission:admissions.view')->name('attachments.download');
            Route::post('/{admissionApplication}/inscription', [AdmissionApplicationController::class, 'convert'])
                ->middleware('permission:admissions.enroll')
                ->name('enrollment.store');
            Route::post('/{admissionApplication}/identifiants', [
                AdmissionApplicationController::class,
                'resendCredentials',
            ])->middleware('permission:admissions.enroll')->name('credentials.resend');
        });

    Route::get('/comptabilite/dashboard', fn () => Inertia::render('Dashboard/Comptabilite'))
        ->middleware('role:comptabilite')
        ->name('comptabilite.dashboard');

    Route::get('/surveillance/dashboard', fn () => Inertia::render('Dashboard/Surveillance'))
        ->middleware('role:surveillance')
        ->name('surveillance.dashboard');

    Route::get('/communication/dashboard', fn () => Inertia::render('Dashboard/Communication'))
        ->middleware('role:communication')
        ->name('communication.dashboard');

    Route::get('/editeur/dashboard', fn () => redirect()->route('communication.dashboard'))
        ->middleware('role:communication')
        ->name('editeur.dashboard');
});

require __DIR__.'/auth.php';
