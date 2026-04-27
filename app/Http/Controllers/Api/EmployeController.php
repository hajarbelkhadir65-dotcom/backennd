<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sinistre;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class EmployeController extends Controller
{
    /**
     * Liste des clients avec alias pour le téléphone et compte des sinistres
     */
    public function getClients()
{
    // On récupère TOUTES les colonnes pour être sûr de ne rien rater
    $clients = User::where('role', 'client')
        ->withCount('sinistres')
        ->orderBy('name', 'asc')
        ->get(); // On ne met pas de restriction pour le test

    return response()->json($clients);
}

    public function getDashboardStats()
    {
        return response()->json([
            'sinistres_a_traiter' => Sinistre::whereIn('statut', ['En cours', 'en_attente', 'En attente'])->count(),
            'clients_actifs' => User::where('role', 'client')->count(),
            'traites_aujourdhui' => Sinistre::whereIn('statut', ['valide', 'rejete'])
                                    ->whereDate('updated_at', Carbon::today())
                                    ->count(),
            'temps_moyen' => '6j'
        ]);
    }

    public function getSinistresAValider()
    {
        return response()->json(Sinistre::with('client')->orderBy('created_at', 'desc')->get());
    }

    public function getClientHistorique($id) 
    {
        $client = User::select('id', 'name', 'email', 'telephone as phone', 'num_police')->findOrFail($id);
        $sinistres = Sinistre::where('user_id', $id)->orderBy('created_at', 'desc')->get();
        return response()->json(['client' => $client, 'sinistres' => $sinistres]);
    }

    public function show($id)
    {
        return response()->json(Sinistre::with(['client', 'photos'])->findOrFail($id));
    }

    public function updateStatut(Request $request, $id)
    {
        $sinistre = Sinistre::findOrFail($id);
        $sinistre->update([
            'statut' => $request->statut,
            'commentaire_agent' => $request->commentaire,
            'updated_by' => auth()->id()
        ]);
        return response()->json(['message' => 'Statut mis à jour']);
    }

    public function exportPdf($id)
    {
        $sinistre = Sinistre::with(['client', 'photos'])->findOrFail($id);
        $pdf = Pdf::loadView('pdf.fiche-sinistre', compact('sinistre'));
        return $pdf->download("Sinistre_{$id}.pdf");
    }

    /* ==================== ALIAS POUR NOUVELLES ROUTES ==================== */

    public function stats()
    {
        return $this->getDashboardStats();
    }

    public function listClients()
    {
        return $this->getClients();
    }

    public function clientHistorique($id)
    {
        return $this->getClientHistorique($id);
    }

    public function listSinistres()
    {
        return $this->getSinistresAValider();
    }

    public function showSinistre($id)
    {
        return $this->show($id);
    }
}
