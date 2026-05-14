<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sinistre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StatistiquesController extends Controller
{
    public function getDashboardData(Request $request)
    {
        try {
            // Récupération de l'utilisateur (via Token ou query param pour le test)
            $userId = Auth::id() ?? $request->query('user_id');

            if (!$userId) {
                return response()->json(['error' => 'Non autorisé'], 401);
            }

            // On récupère les sinistres une seule fois pour optimiser les performances
            $userSinistres = Sinistre::where('user_id', $userId)->get();

            return response()->json([
                'stats' => [
                    'total'      => $userSinistres->count(),
                    // Utilisation des labels exacts de la base de données
                    'en_cours'   => $userSinistres->where('statut', 'en cours')->count(),
                    'en_attente' => $userSinistres->where('statut', 'en attente')->count(),
                    'approuves'  => $userSinistres->where('statut', 'valide')->count(), 
                    'clotures'   => $userSinistres->where('statut', 'terminer')->count(),
                    'rejetes'    => $userSinistres->where('statut', 'rejete')->count(),
                ],
                'recents' => $userSinistres->sortByDesc('created_at')->take(10)->values()
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}