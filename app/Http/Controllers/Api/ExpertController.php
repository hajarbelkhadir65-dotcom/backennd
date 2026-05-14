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

        ->whereIn('statut', ['en cours', 'En cours'])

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

 
    $missions = Sinistre::where('expert_id', auth()->id())
        ->where('statut', 'en cours')
        ->with(['client.client']) // IMPORTANT: Charge l'utilisateur ET son profil client
        ->get();

    // On harmonise pour simplifier le travail du React
    $missions->transform(function ($mission) {
        if ($mission->client && $mission->client->client) {
            // On injecte num_police directement dans l'objet client pour le front
            $mission->client->num_police = $mission->client->client->num_police;
        }
        return $mission;
    });

    return response()->json([
        'success' => true,
        'data' => $missions
    ]);


}



    /**

     * Détails d'un sinistre

     */

    public function getDetails($id)

    {

$sinistre = Sinistre::with(['client', 'rapport', 'photos'])->findOrFail($id);



        if (!$sinistre) {

            return response()->json(['message' => 'Dossier introuvable'], 404);

        }



$sinistre->load('photos');

   

// S’assurer que l’API renvoie les URLs calculées (Photo::getUrlAttribute) pour éviter un problème de baseURL côté frontend

$sinistre->photos->each(function ($photo) {

    $photo->append('url');

});



return response()->json($sinistre);

    }



    /**

     * Archives

     */

    /**
 * Archives des expertises validées
 */
public function archives()
{
    $expertId = Auth::id();

    $archives = Sinistre::where('expert_id', $expertId)
        ->where('statut', 'valide')
        ->with(['client.client', 'rapport', 'photos']) // Charge la relation User -> Profil Client
        ->orderBy('updated_at', 'desc')
        ->get();

    // On harmonise les données comme pour getMissionsEnCours
    $archives->transform(function ($sinistre) {
        if ($sinistre->client && $sinistre->client->client) {
            // On injecte les infos du profil client directement dans l'utilisateur
            $sinistre->client->num_police = $sinistre->client->client->num_police;
           
        }
        return $sinistre;
    });

    return response()->json($archives);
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

        $sinistre->update(['statut' => 'valide']);

        // Droit à l'erreur : annuler les notifications en attente non envoyées
        \App\Models\Notification::where('sinistre_id', $request->sinistre_id)
            ->where('is_sent', false)
            ->whereNull('cancelled_at')
            ->update(['cancelled_at' => now()]);

        // Programmer l'email au client : statut valide
        \App\Models\Notification::create([
            'sinistre_id' => $request->sinistre_id,
            'statut_annonce' => 'valide',
            'is_sent' => false,
            'scheduled_at' => now()->addMinutes(5),
            'cancelled_at' => null,
        ]);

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

        if (!$sinistre->client || !$rapport) {
            return response()->json(['error' => 'Données incomplètes.'], 404);
        }

        $user = Auth::user();
        $expertId = $user ? $user->id : 0;
        $expertName = $user ? $user->name : "Expert SANLAM";

        // 1. Logo
        $logoBase64 = null;
        $logoPath = public_path('images/logo.png');
        if (File::exists($logoPath)) {
            // CORRECTION ICI : File::get() au lieu de File::get_contents()
            $logoBase64 = 'data:image/png;base64,' . base64_encode(File::get($logoPath));
        }

        // 2. Maquette
        $maquetteBase64 = null;
        if ($rapport->maquette_path) {
            $mFullPath = storage_path('app/public/' . ltrim($rapport->maquette_path, '/'));
            if (File::exists($mFullPath)) {
                $mExt = pathinfo($mFullPath, PATHINFO_EXTENSION);
                // CORRECTION ICI : File::get()
                $maquetteBase64 = 'data:image/' . $mExt . ';base64,' . base64_encode(File::get($mFullPath));
            }
        }

        // 3. Photos
        $photosData = [];
        $expertPhotos = $rapport->expert_photos ?? [];
        $clientPhotos = $sinistre->photos->pluck('path')->toArray();
        $allPaths = !empty($expertPhotos) ? $expertPhotos : $clientPhotos;

        if (!empty($allPaths)) {
            foreach (array_slice($allPaths, 0, 4) as $path) {
                $fullPath = storage_path('app/public/' . ltrim($path, '/'));
                if (File::exists($fullPath)) {
                    $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                    // CORRECTION ICI : File::get()
                    $photosData[] = 'data:image/' . $ext . ';base64,' . base64_encode(File::get($fullPath));
                }
            }
        }

        $pdf = Pdf::loadView('pdf.rapport', compact(
            'sinistre', 'rapport', 'maquetteBase64', 'photosData', 'expertName', 'expertId', 'logoBase64'
        ))
        ->setPaper('a4', 'portrait');

        return $pdf->download("Rapport_{$sinistre->numero_sinistre}.pdf");

    } catch (\Exception $e) {
        \Log::error("Erreur critique PDF : " . $e->getMessage());
        return response()->json(['error' => 'Erreur serveur', 'message' => $e->getMessage()], 500);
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