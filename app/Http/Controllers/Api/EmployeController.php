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
        ->with(['client'])
        ->withCount('sinistres')
        ->orderBy('name', 'asc')
        ->get();

    // Harmoniser le champ attendu côté frontend : num_police doit venir de la table client
    $clients->transform(function ($user) {
        $user->num_police = $user->client->num_police ?? null;
        return $user;
    });

    return response()->json($clients);
}

    /**
     * Liste tous les experts pour dropdown assignation
     */
    public function getExperts()
    {
        $experts = User::where('role', 'expert')
            ->with('expert')  // Charge num_agrement
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
        
        return response()->json($experts);
    }

    public function getDashboardStats()
    {
        return response()->json([
            'sinistres_a_traiter' => Sinistre::whereIn('statut', ['en attente', 'En attente'])->count(),
            'clients_actifs' => User::where('role', 'client')->count(),
            'traites_aujourdhui' => Sinistre::whereIn('statut', ['en cours','valide', 'rejete'])
                                    ->whereDate('updated_at', Carbon::today())
                                    ->count(),
            'temps_moyen' => '6j'
        ]);
    }

    public function getSinistresAValider()
    {
        return response()->json(Sinistre::with(['client', 'photos'])->orderBy('created_at', 'desc')->get());
    }

    public function getClientHistorique($id) 
{
    // 1. On récupère l'utilisateur avec sa relation 'client' pour avoir le num_police
    $user = User::with(['client'])->where('role', 'client')->find($id);

    if (!$user) {
        return response()->json(['message' => 'Client non trouvé'], 404);
    }

    // 2. On formate l'objet pour qu'il corresponde à ce que le frontend attend
    $clientFormatted = [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'phone' => $user->telephone ?? $user->phone, // Gère les deux noms de colonnes possibles
        'num_police' => $user->client->num_police ?? 'Non assigné'
    ];

    // 3. On récupère les sinistres
    $sinistres = Sinistre::where('user_id', $id)->orderBy('created_at', 'desc')->get();

    return response()->json([
        'client' => $clientFormatted, 
        'sinistres' => $sinistres
    ]);
}

    public function show($id)
    {
        return response()->json(Sinistre::with(['client', 'photos'])->findOrFail($id));
    }

    public function updateStatut(Request $request, $id)
    {
        $sinistre = Sinistre::findOrFail($id);

        // Droit à l'erreur : annuler toute notification en attente non envoyée
        \App\Models\Notification::where('sinistre_id', $id)
            ->where('is_sent', false)
            ->whereNull('cancelled_at')
            ->update(['cancelled_at' => now()]);

        $sinistre->update([
            'statut' => $request->statut,
            'commentaire_agent' => $request->commentaire,
            'updated_by' => auth()->id()
        ]);

        // Programmer l'email (délai 5 minutes)
        \App\Models\Notification::create([
            'sinistre_id' => $id,
            'statut_annonce' => $request->statut,
            'is_sent' => false,
            'scheduled_at' => now()->addMinutes(5),
            'cancelled_at' => null,
        ]);

        return response()->json(['message' => 'Statut mis à jour']);
    }


    public function exportRapportPdf($id)
    {
        try {
            $sinistre = Sinistre::with(['client', 'rapport', 'expert'])->findOrFail($id);

            $statut = strtolower((string) $sinistre->statut);
            if ($statut !== 'valide' && $statut !== 'termine') {
                return response()->json([
                    'error' => 'unauthorized_status',
                    'message' => "Le rapport n'est disponible que pour les sinistres validés ou terminés.",
                ], 403);
            }

            $rapport = $sinistre->rapport;
            if (!$rapport) {
                return response()->json([
                    'error' => 'rapport_missing',
                    'message' => 'Aucun rapport d’expertise trouvé pour ce sinistre.',
                ], 404);
            }

            // Logo (base64)
            $logoBase64 = null;
            $logoPath = public_path('images/logo.png');
            if (file_exists($logoPath) && is_readable($logoPath)) {
                $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
            }

            // Maquette (base64)
            $maquetteBase64 = null;
            if ($rapport->maquette_path) {
                $mFullPath = storage_path('app/public/' . ltrim($rapport->maquette_path, '/'));
                if (file_exists($mFullPath) && is_readable($mFullPath)) {
                    $mExt = strtolower(pathinfo($mFullPath, PATHINFO_EXTENSION));
                    $maquetteBase64 = 'data:image/' . $mExt . ';base64,' . base64_encode(file_get_contents($mFullPath));
                }
            }

            // Photos rapport (base64)
            $photosData = [];
            $expertPhotos = $rapport->expert_photos ?? [];

            // La vue consomme $photosData, on privilégie expert_photos puis fallback sur photos du sinistre
            $allPaths = !empty($expertPhotos) ? $expertPhotos : ($sinistre->photos ? $sinistre->photos->pluck('path')->toArray() : []);

            foreach (array_slice($allPaths, 0, 10) as $path) {
                $fullPath = storage_path('app/public/' . ltrim($path, '/'));
                if (file_exists($fullPath) && is_readable($fullPath)) {
                    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                    $photosData[] = 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($fullPath));
                }
            }

            // Données expert (pour la vue)
            $expertName = optional($sinistre->expert)->name ?? 'Expert SANLAM';
            $expertId = optional($sinistre->expert)->id ?? 0;

            $pdf = Pdf::loadView('pdf.rapport', compact(
                'sinistre',
                'rapport',
                'maquetteBase64',
                'photosData',
                'expertName',
                'expertId',
                'logoBase64'
            ))
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'defaultFont' => 'sans-serif',
                ]);

            return $pdf->download("Rapport_Expertise_SIN_{$id}.pdf");
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'exportRapportPdf_failed',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function exportPdf($id)
{
    try {
        $sinistre = Sinistre::with(['client', 'photos'])->findOrFail($id);
        $photosData = [];


        if ($sinistre->photos) {
            foreach ($sinistre->photos as $photo) {

                // Utilisation de storage_path pour pointer au bon endroit
                $fullPath = storage_path('app/public/' . $photo->path);
                
                if (file_exists($fullPath) && is_readable($fullPath)) {
                    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                    $data = base64_encode(file_get_contents($fullPath));
                    $photosData[] = 'data:image/' . $ext . ';base64,' . $data;
                }

            }
        }

        $pdf = Pdf::loadView('pdf.fiche-sinistre', compact('sinistre', 'photosData'))
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'sans-serif',
            ]);

        return $pdf->download("Sinistre_{$id}.pdf");

    } catch (\Throwable $e) {
        // En cas d'erreur, on retourne le message pour débugger
        return response()->json([
            'error' => 'exportPdf_failed',
            'exception' => get_class($e),
            'message' => $e->getMessage(),
        ], 500);
    }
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

    /**
     * Sinistres à assigner (en attente d'expert)
     */
  public function sinistresAassigner()
{
    // On récupère tous les sinistres. 
    // On utilise leftJoin ou on s'assure que with() ne filtre pas les résultats.
    $sinistres = Sinistre::with(['client', 'photos']) // On retire 'expert.user' pour le test
        ->orderBy('created_at', 'desc')
        ->get();
    return response()->json($sinistres);
}
    /**
     * Liste tous sinistres pour employé (tous statuts)
     */
    public function listSinistres()
    {
        return $this->getSinistresAValider();
    }

    /**
     * Assigner un expert à un sinistre
     */
public function assignExpert(Request $request, $id)
{
    try {
        $request->validate([
            'expert_id' => 'required|exists:users,id'
        ]);

        $sinistre = Sinistre::findOrFail($id);

        // Frontend envoie l'id côté table users (User::id). Or la FK sinistres.expert_id pointe vers la table experts.
        $userExpert = User::where('id', $request->expert_id)->where('role', 'expert')->first();
        if (!$userExpert) {
            return response()->json(['error' => "L'utilisateur sélectionné n'est pas un expert"], 400);
        }

        $expertRow = \App\Models\Expert::where('user_id', $request->expert_id)->first();
        if (!$expertRow) {
            return response()->json(['error' => 'Profil expert introuvable (table experts)'], 404);
        }

        $sinistre->update([
            'expert_id' => $expertRow->id,
            'statut' => 'en cours',
        ]);


        \App\Models\Notification::where('sinistre_id', $id)
            ->where('is_sent', false)
            ->whereNull('cancelled_at')
            ->update(['cancelled_at' => now()]);

        \App\Models\Notification::create([
            'sinistre_id' => $id,
            'statut_annonce' => 'en cours',
            'is_sent' => false,
            'scheduled_at' => now()->addMinutes(5),
            'cancelled_at' => null,
        ]);

        $sinistre->load('expert');

        return response()->json([
            'success' => true,
            'message' => 'Expert assigné avec succès',
            'sinistre' => $sinistre,
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'error' => 'assignExpert_failed',
            'message' => $e->getMessage(),
            'exception' => get_class($e),
        ], 500);
    }
}

    public function showSinistre($id)
    {
        return $this->show($id);
    }
}
