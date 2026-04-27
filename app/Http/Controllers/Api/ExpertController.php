<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sinistre;
use App\Models\RapportExpertise;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf; 
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class ExpertController extends Controller
{
    /**
     * Liste des missions en cours
     */
   public function index()
{
    // On utilise la même logique que le dashboard qui affiche déjà 6 missions
    $expertId = Auth::id();

    if (!$expertId) {
        return response()->json(['success' => false, 'message' => 'Non authentifié'], 401);
    }

    $missions = Sinistre::where('expert_id', $expertId)
        ->whereIn('statut', ['en attente', 'en cours'])
        ->with(['client']) 
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json([
        'success' => true,
        'data' => $missions
    ], 200);
}

public function getMissionsEnCours()
{
    return $this->index();
}

    /**
     * Détails d'un sinistre
     */
    public function getDetails($id)
    {
        $sinistre = Sinistre::with(['client', 'rapport', 'photos'])->find($id);

        if (!$sinistre) {
            return response()->json(['message' => 'Dossier introuvable'], 404);
        }

        return response()->json($sinistre);
    }

    /**
     * Archives
     */
    public function archives()
    {
        return Sinistre::where('statut', 'expertisé')
            ->with(['client', 'rapport', 'photos'])
            ->orderBy('updated_at', 'desc')
            ->get();
    }

    /**
     * Enregistrement / Mise à jour du Rapport
     */
    public function storeOrUpdateRapport(Request $request)
    {
        $request->validate([
            'sinistre_id' => 'required|exists:sinistres,id',
            'expert_id'   => 'required',
            'marque_modele' => 'required|string',
            'estimation_degats' => 'required|numeric',
            'expert_photos.*' => 'image|mimes:jpeg,png,jpg|max:5120',
            'maquette_image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        // 1. Gestion des photos de l'examen visuel
        $expertPhotoPaths = [];
        if ($request->hasFile('expert_photos')) {
            foreach ($request->file('expert_photos') as $photo) {
                $expertPhotoPaths[] = $photo->store('rapports/expert', 'public');
            }
        }

        // 2. Gestion de la maquette
        $maquettePath = null;
        if ($request->hasFile('maquette_image')) {
            $maquettePath = $request->file('maquette_image')->store('rapports/maquettes', 'public');
        }

        // 3. Création/Mise à jour
        $rapport = RapportExpertise::updateOrCreate(
            ['sinistre_id' => $request->sinistre_id],
            [
                'expert_id'         => $request->expert_id, 
                'marque_modele'     => $request->marque_modele,
                'vin'               => $request->vin,
                'immatriculation'   => $request->immatriculation,
                'km_compteur'       => $request->km_compteur,
                'energie'           => $request->energie,
                'pieces_rechange'   => $request->pieces_rechange ?? 0,
                'main_doeuvre'      => $request->main_doeuvre ?? 0,
                'peinture'          => $request->peinture ?? 0,
                'total_ht'          => $request->estimation_degats, 
                'commentaires'      => $request->commentaires,
                'expert_photos'     => $expertPhotoPaths, 
                'maquette_path'     => $maquettePath, 
                'score_carrosserie' => $request->score_carrosserie ?? 5,
                'score_moteur'      => $request->score_moteur ?? 5,
                'score_interieur'   => $request->score_interieur ?? 5,
                'score_essai_routier' => $request->score_essai_routier ?? 5,
            ]
        );

        $sinistre = Sinistre::find($request->sinistre_id);
        $sinistre->update(['statut' => 'expertisé']);

        return response()->json([
            'message' => 'Rapport enregistré avec succès',
            'rapport' => $rapport
        ]);
    }

    /**
     * Génération PDF avec conversion Base64 sécurisée
     */
    public function generatePdf($id)
    {
        try {
            ini_set('memory_limit', '512M');
            set_time_limit(300);

            $sinistre = Sinistre::with(['client', 'rapport', 'photos'])->findOrFail($id);
            $rapport = $sinistre->rapport;

            if (!$rapport) {
                return response()->json(['error' => 'Rapport introuvable'], 404);
            }

            $expertName = Auth::user() ? Auth::user()->name : "Expert SANLAM";

            // 1. Logo
            $logoBase64 = null;
            $logoPath = public_path('images/logo.png'); 
            if (file_exists($logoPath)) {
                $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
            }

           // 2. Traitement Maquette (Base64 sécurisé)
          // 2. Traitement Maquette (Base64 sécurisé)
         // Dans generatePdf($id)
$maquetteBase64 = null;
if ($rapport && $rapport->maquette_path) {
    // Nettoyage rigoureux du chemin
    $pathFromDb = $rapport->maquette_path;
    $cleanPath = ltrim($pathFromDb, '/');
    
    // On construit le chemin absolu vers storage/app/public/
    $mFullPath = storage_path('app/public/' . $cleanPath);

    if (File::exists($mFullPath)) {
        $mContent = File::get_contents($mFullPath);
        $mExt = pathinfo($mFullPath, PATHINFO_EXTENSION);
        $maquetteBase64 = 'data:image/' . $mExt . ';base64,' . base64_encode($mContent);
    } else {
        // Log pour debug : vérifiez ce chemin dans votre explorateur de fichiers
        \Log::error("MAQUETTE MANQUANTE AU CHEMIN : " . $mFullPath);
    }
}

            // 3. Traitement Photos Expert/Client
            $photosData = [];
            $expertPhotos = is_array($rapport->expert_photos) ? $rapport->expert_photos : json_decode($rapport->expert_photos, true);
            $clientPhotos = $sinistre->photos->pluck('path')->toArray();
            
            $allPaths = !empty($expertPhotos) ? $expertPhotos : $clientPhotos;

            if (!empty($allPaths)) {
                $limit = array_slice($allPaths, 0, 4); 
                foreach ($limit as $path) {
                    $cleanPath = ltrim($path, '/');
                    $fullPath = storage_path('app/public/' . $cleanPath);
                    
                    if (file_exists($fullPath)) {
                        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                        $photosData[] = 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($fullPath));
                    }
                }
            }

            // Génération du PDF
            $pdf = Pdf::loadView('pdf.rapport', compact(
                'sinistre', 'rapport', 'maquetteBase64', 'photosData', 'expertName', 'logoBase64'
            ))
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true, 
                'isRemoteEnabled' => true,
                'defaultFont' => 'sans-serif'
            ]);

            return $pdf->download("Rapport_{$sinistre->numero_sinistre}.pdf");

        } catch (\Exception $e) {
            \Log::error("Erreur critique PDF : " . $e->getMessage());
            return response()->json(['error' => 'Erreur lors de la génération du PDF.'], 500);
        }
    }

    public function deleteRapport($id)
    {
        $rapport = RapportExpertise::findOrFail($id);
        $sinistre = Sinistre::find($rapport->sinistre_id);
        
        if ($sinistre) {
            $sinistre->update(['statut' => 'en cours']); 
        }

        $rapport->delete();
        return response()->json(['message' => 'Rapport supprimé.']);
    }

    /* ==================== ALIAS POUR NOUVELLES ROUTES ==================== */

    public function myAssignments()
    {
        return $this->index();
    }

    public function showSinistre($id)
    {
        return $this->getDetails($id);
    }

    public function submitReport(Request $request)
    {
        return $this->storeOrUpdateRapport($request);
    }

    public function updateReport(Request $request, $id)
    {
        // On fusionne l'ID dans la requête si besoin
        $request->merge(['sinistre_id' => $id]);
        return $this->storeOrUpdateRapport($request);
    }

}
