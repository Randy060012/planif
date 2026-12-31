<?php

use App\Http\Controllers\ActiveBusinessController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\ContractTypeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\ShiftTemplateController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tableau-de-bord');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'create'])->name('login');
    Route::post('/connexion', [AuthController::class, 'store'])->name('login.store');
    Route::get('/mot-de-passe-oublie', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordController::class, 'email'])->name('password.email');
});

// Accessible même connecté : un responsable peut tester le lien qu'il transmet.
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/mot-de-passe/definir/{token}', [PasswordController::class, 'edit'])->name('password.define');
    Route::post('/mot-de-passe/definir/{token}', [PasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/choix-entreprise', [ActiveBusinessController::class, 'create'])->name('business.choose');
    Route::post('/choix-entreprise', [ActiveBusinessController::class, 'store'])->name('business.activate');

    // Propriétaire : aucune entreprise active n'est nécessaire.
    Route::prefix('entreprises')->name('businesses.')->controller(BusinessController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/creer', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{business}/modifier', 'edit')->name('edit');
        Route::put('/{business}', 'update')->name('update');
    });

    // Toute page qui lit ou écrit des données d'une entreprise va dans ce groupe.
    Route::middleware('business')->group(function () {
        Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');

        Route::prefix('planning')->name('planning.')->group(function () {
            Route::get('/', [PlanningController::class, 'index'])->name('index');
            Route::get('/dupliquer', [PlanningController::class, 'duplicate'])->name('duplicate');
            Route::post('/dupliquer', [PlanningController::class, 'copy'])->name('copy');

            Route::prefix('affectations')->name('shifts.')->controller(ShiftController::class)->group(function () {
                Route::get('/creer', 'create')->name('create');
                Route::get('/apercu', 'preview')->name('preview');
                Route::post('/', 'store')->name('store');
                Route::get('/{shift}', 'show')->name('show');
                Route::put('/{shift}', 'update')->name('update');
                Route::post('/{shift}/valider', 'validateShift')->name('validate');
                Route::post('/{shift}/brouillon', 'revert')->name('revert');
                Route::post('/{shift}/annuler', 'cancel')->name('cancel');
            });
        });

        Route::prefix('sites')->name('sites.')->controller(SiteController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/creer', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{site}', 'show')->name('show');
            Route::get('/{site}/modifier', 'edit')->name('edit');
            Route::put('/{site}', 'update')->name('update');
        });

        Route::prefix('employes')->name('employees.')->controller(EmployeeController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/donnees', 'data')->name('data');
            Route::get('/creer', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{employee}', 'show')->name('show');
            Route::get('/{employee}/modifier', 'edit')->name('edit');
            Route::put('/{employee}', 'update')->name('update');
        });

        Route::prefix('contrats')->name('contract-types.')->controller(ContractTypeController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/creer', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{contractType}/modifier', 'edit')->name('edit');
            Route::put('/{contractType}', 'update')->name('update');
        });

        Route::prefix('modeles-creneaux')->name('shift-templates.')->controller(ShiftTemplateController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/creer', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{shiftTemplate}/modifier', 'edit')->name('edit');
            Route::put('/{shiftTemplate}', 'update')->name('update');
        });

        Route::prefix('imports')->name('imports.')->controller(ImportController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/creer', 'create')->name('create');
            Route::get('/modele', 'template')->name('template');
            Route::post('/', 'store')->name('store');
            Route::get('/{import}', 'show')->name('show');
            Route::get('/{import}/progress', 'progress')->name('progress');
            Route::put('/{import}/feuille', 'sheet')->name('sheet');
            Route::get('/{import}/colonnes', 'columns')->name('columns');
            Route::put('/{import}/colonnes', 'updateColumns')->name('columns.update');
            Route::get('/{import}/valeurs', 'values')->name('values');
            Route::put('/{import}/valeurs', 'updateValues')->name('values.update');
            Route::get('/{import}/apercu', 'preview')->name('preview');
            Route::get('/{import}/donnees', 'data')->name('data');
            Route::get('/{import}/erreurs', 'errors')->name('errors');
            Route::put('/{import}/doublons', 'policy')->name('policy');
            Route::get('/{import}/confirmation', 'confirm')->name('confirm');
            Route::post('/{import}/confirmation', 'start')->name('start');
            Route::post('/{import}/annuler', 'undo')->name('undo');
        });

        Route::prefix('rapports')->name('reports.')->controller(ReportController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/pdf', 'pdf')->name('pdf');
            Route::get('/excel', 'excel')->name('excel');
            Route::get('/imprimer', 'print')->name('print');
        });

        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/donnees', [AuditController::class, 'data'])->name('audit.data');

        Route::prefix('parametres')->name('settings.')->group(function () {
            Route::get('/', [SettingController::class, 'edit'])->name('edit');
            Route::put('/', [SettingController::class, 'update'])->name('update');

            Route::prefix('utilisateurs')->name('users.')->controller(UserController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/inviter', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::post('/invitations/{invitation}/renvoyer', 'resend')->name('resend');
                Route::delete('/invitations/{invitation}', 'revoke')->name('revoke');
                Route::put('/{member}/role', 'updateRole')->name('role');
                Route::put('/{member}/statut', 'updateStatus')->name('status');
                Route::post('/{member}/lien', 'resetLink')->name('reset-link');
                Route::delete('/{member}', 'detach')->name('detach');
            });
        });
    });
});
