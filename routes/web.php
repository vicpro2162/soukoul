<?php

use App\Http\Controllers\ProfileController;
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

// Route /dashboard : redirige vers le bon dashboard selon le rôle.
Route::get('/dashboard', function () {
    return redirect(RedirectByRole::routeFor(request()->user()));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // Profil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dashboards protégés par rôle
    Route::get('/admin/dashboard', fn () => Inertia::render('Dashboard/Admin'))
        ->middleware('role:super-administrateur')
        ->name('admin.dashboard');

    Route::get('/directeur/dashboard', fn () => Inertia::render('Dashboard/Directeur'))
        ->middleware('role:directeur-academique')
        ->name('directeur.dashboard');

    Route::get('/professeur/dashboard', fn () => Inertia::render('Dashboard/Professeur'))
        ->middleware('role:professeur')
        ->name('professeur.dashboard');

    Route::get('/etudiant/dashboard', fn () => Inertia::render('Dashboard/Etudiant'))
        ->middleware('role:etudiant')
        ->name('etudiant.dashboard');

    Route::get('/candidat/dashboard', fn () => Inertia::render('Dashboard/Candidat'))
        ->middleware('role:candidat')
        ->name('candidat.dashboard');

    Route::get('/secretariat/dashboard', fn () => Inertia::render('Dashboard/Secretariat'))
        ->middleware('role:secretariat')
        ->name('secretariat.dashboard');

    Route::get('/comptabilite/dashboard', fn () => Inertia::render('Dashboard/Comptabilite'))
        ->middleware('role:comptabilite')
        ->name('comptabilite.dashboard');

    Route::get('/surveillance/dashboard', fn () => Inertia::render('Dashboard/Surveillance'))
        ->middleware('role:surveillance')
        ->name('surveillance.dashboard');

    Route::get('/editeur/dashboard', fn () => Inertia::render('Dashboard/Editeur'))
        ->middleware('role:editeur')
        ->name('editeur.dashboard');
});

require __DIR__.'/auth.php';