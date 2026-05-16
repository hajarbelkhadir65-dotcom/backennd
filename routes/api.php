<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Importation des contrôleurs
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\SinistreController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StatistiquesController;
use App\Http\Controllers\Api\ClientSinistreController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\EmployeController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ExpertController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. ROUTES PUBLIQUES
// ==========================================
Route::post('/login', [LoginController::class, 'login'])->name('login');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/chat', [ChatController::class, 'sendMessage'])
    ->middleware(['auth:sanctum']);







// ==========================================
// 2. ROUTES PROTÉGÉES (auth:sanctum)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {

    // --- AUTHENTIFICATION DE BASE ---
    Route::post('/logout', [LoginController::class, 'logout']);
    Route::get('/user-profile', function (Request $request) {
        return response()->json($request->user());
    });

    // --- Commun (tous les utilisateurs authentifiés) ---
    Route::get('/dashboard-stats', [StatistiquesController::class, 'getDashboardData']);
    Route::post('/sinistres', [SinistreController::class, 'store']);
    Route::put('/sinistres/{id}', [SinistreController::class, 'update']);
    Route::delete('/sinistres/{id}', [SinistreController::class, 'destroy']);
    Route::get('/photos/download', [ClientSinistreController::class, 'downloadPhoto']);


    // ==========================================
    // ESPACE CLIENT (role:client)
    // ==========================================
    Route::middleware('role:client')->prefix('client')->group(function () {
        Route::get('/dashboard', [ClientController::class, 'dashboard']);
        Route::get('/sinistres', [ClientController::class, 'mySinistres']);
        Route::get('/sinistres/{id}', [ClientController::class, 'showSinistre']);
        Route::get('/sinistres/{id}/pdf', [ClientController::class, 'downloadPDF']);
        Route::get('/sinistres-stats', [ClientSinistreController::class, 'index']);
    });

    // Profil Client (gardé en /user/... pour compatibilité)
    Route::middleware('role:client')->prefix('user')->group(function () {
        Route::get('/profile', [ClientController::class, 'profile']);
        Route::put('/update-profile', [ClientController::class, 'updateProfile']);
        Route::put('/update-password', [ClientController::class, 'updatePassword']);
    });


    // ==========================================
    // ESPACE ADMINISTRATEUR (role:admin)
    // ==========================================
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        // Statistiques & Dashboard
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/stats-globales', [AdminController::class, 'statsGlobales']);
        Route::get('/stats-mensuelles', [AdminController::class, 'statsMensuelles']);
        Route::get('/recent-users', [AdminController::class, 'recentUsers']);

        // Gestion des Sinistres
        Route::get('/sinistres', [AdminController::class, 'listSinistres']);
        Route::get('/sinistres/{id}', [AdminController::class, 'showSinistre']);
        Route::put('/sinistres/{id}/statut', [AdminController::class, 'updateStatut']);

        // Gestion des Utilisateurs
        Route::get('/users', [AdminController::class, 'indexUsers']);
        Route::post('/users', [AdminController::class, 'storeUser']);
        Route::put('/users/{id}', [AdminController::class, 'updateUser']);
        Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);
        Route::post('/users/expert', [AdminController::class, 'createExpert']);
        Route::post('/users/employe', [AdminController::class, 'createEmploye']);

        // Profil & Paramètres Admin
        Route::put('/update-password', [AdminController::class, 'updatePassword']);
        Route::put('/update-settings', [AdminController::class, 'updateSettings']);

        // Liste Clients
        Route::get('/clients', [ClientController::class, 'index']);
        Route::get('/clients/{id}', [ClientController::class, 'show']);
    });


    // ==========================================
    // ESPACE EMPLOYÉ (role:employe)
    // ==========================================
    Route::middleware('role:employe')->prefix('employe')->group(function () {
        // Dashboard
        Route::get('/stats', [EmployeController::class, 'stats']);

        // Clients
        Route::get('/clients', [EmployeController::class, 'listClients']);
        Route::get('/clients/{id}/historique', [EmployeController::class, 'clientHistorique']);

        Route::get('/experts', [EmployeController::class, 'getExperts']);  // Dropdown assignation
        
        // Sinistres à assigner (NULL expert_id + En attente)
        Route::get('/sinistres-a-assigner', [EmployeController::class, 'sinistresAassigner']);
        Route::put('/sinistres/{id}/assign-expert', [EmployeController::class, 'assignExpert']);
        
        Route::get('/sinistre/{id}', [EmployeController::class, 'showSinistre']);
        Route::put('/sinistre/{id}/statut', [EmployeController::class, 'updateStatut']);
        Route::get('/sinistre/{id}/export-pdf', [EmployeController::class, 'exportPdf']);
// Dans votre fichier routes/api.php
        Route::get('/sinistre/{id}/export-rapport', [EmployeController::class, 'exportRapportPdf']);
    });


    // ==========================================
    // ESPACE EXPERT (role:expert)
    // ==========================================
    Route::middleware('role:expert')->prefix('expert')->group(function () {
        Route::get('/sinistres', [ExpertController::class, 'myAssignments']);
        Route::get('/sinistres/{id}', [ExpertController::class, 'showSinistre']);
        Route::get('/missions-en-cours', [ExpertController::class, 'getMissionsEnCours']);
        Route::get('/archives', [ExpertController::class, 'archives']);
        Route::get('/sinistre-details/{id}', [ExpertController::class, 'getDetails']);

        // Rapport d'expertise
        Route::post('/sinistres/{id}/rapport', [ExpertController::class, 'submitReport']);
        Route::put('/sinistres/{id}/rapport', [ExpertController::class, 'updateReport']);
        Route::post('/save-rapport', [ExpertController::class, 'storeOrUpdateRapport']);
        Route::delete('/rapports/{id}', [ExpertController::class, 'deleteRapport']);

        // PDF
        Route::get('/generate-pdf/{id}', [ExpertController::class, 'generatePdf']);
     
    });


});
