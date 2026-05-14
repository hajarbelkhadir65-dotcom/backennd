<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

//use App\Http\Controllers\Web\ExpertRapportPrintController;

/* // Rapport imprimable (bypass DomPDF instable)
Route::get('/expert/sinistres/{id}/rapport/print', [ExpertRapportPrintController::class, 'print'])
    ->middleware('auth:sanctum')
    ->name('expert.rapport.print');
 */
// Route pour l'impression (plus simple à appeler via window.open)
//Route::get('/expert/print-rapport/{id}', [ExpertRapportPrintController::class, 'print'])->name('expert.rapport.print');

