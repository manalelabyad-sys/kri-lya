<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DisputeController;
use App\Http\Controllers\Api\HandoverController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RentalRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes API  (prefixe : /api)
|--------------------------------------------------------------------------
| US1 – inscription, US2 – connexion / profil.
| US3/US4/US5 – annonces (CRUD + recherche et filtres).
| US6/US7/US8 – demandes de location, prix estimatif, statuts.
| Sprint 4 – état des lieux (remise/retour), litiges (RG6), audit (RG7).
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Annonces : consultation publique (visiteur non inscrit inclus).
Route::get('/items', [ItemController::class, 'index']);
Route::get('/items/{item}', [ItemController::class, 'show'])->whereNumber('item');
Route::get('/items/{item}/estimate', [RentalRequestController::class, 'estimate'])->whereNumber('item');
Route::get('/categories', [CategoryController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::patch('/profile', [ProfileController::class, 'update']);

    // US3 / US4 – CRUD de ses propres annonces (RG1 vérifié par ItemPolicy).
    Route::post('/items', [ItemController::class, 'store']);
    Route::patch('/items/{item}', [ItemController::class, 'update'])->whereNumber('item');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->whereNumber('item');

    // US6 – envoi d'une demande (RG2, RG3, RG4).
    Route::post('/items/{item}/requests', [RentalRequestController::class, 'store'])->whereNumber('item');

    // US7 / US8 – tableau de bord et suivi des demandes.
    Route::get('/requests', [RentalRequestController::class, 'index']);
    Route::get('/requests/{rental}', [RentalRequestController::class, 'show'])->whereNumber('rental');
    Route::patch('/requests/{rental}/accept', [RentalRequestController::class, 'accept'])->whereNumber('rental');
    Route::patch('/requests/{rental}/refuse', [RentalRequestController::class, 'refuse'])->whereNumber('rental');
    Route::patch('/requests/{rental}/cancel', [RentalRequestController::class, 'cancel'])->whereNumber('rental');
    Route::patch('/requests/{rental}/complete', [RentalRequestController::class, 'complete'])->whereNumber('rental');

    // Sprint 4 – état des lieux documenté (remise puis retour).
    Route::get('/requests/{rental}/handovers', [HandoverController::class, 'index'])->whereNumber('rental');
    Route::post('/requests/{rental}/handovers', [HandoverController::class, 'store'])->whereNumber('rental');
    Route::post('/handovers/{handover}/confirm', [HandoverController::class, 'confirm'])->whereNumber('handover');

    // Sprint 4 – contestations (RG6) et arbitrage (EF13).
    Route::get('/disputes', [DisputeController::class, 'index']);
    Route::get('/disputes/{dispute}', [DisputeController::class, 'show'])->whereNumber('dispute');
    Route::post('/requests/{rental}/disputes', [DisputeController::class, 'store'])->whereNumber('rental');
    Route::post('/disputes/{dispute}/respond', [DisputeController::class, 'respond'])->whereNumber('dispute');
    Route::patch('/disputes/{dispute}/resolve', [DisputeController::class, 'resolve'])->whereNumber('dispute');
});
