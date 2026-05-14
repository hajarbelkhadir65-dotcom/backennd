<?php

namespace App\Http\Controllers\Api;

use App\Models\Sinistre;
use App\Models\Photo;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SinistreController extends Controller
{
    // --- CRÉATION (Déjà existant) ---
    
public function store(Request $request)
    {
        try {
            $userId = Auth::id(); 

            // 1. Création du sinistre
            $sinistre = Sinistre::create([
                'user_id'        => $userId,
                'date_accident'  => $request->date_accident,
                'heure_accident' => $request->heure_accident,
                'ville'          => $request->ville,
                'type_accident'  => $request->type_accident,
                'description'    => $request->description,
                'lieu_precis'    => $request->lieu_precis,
                'latitude'       => $request->latitude,
                'longitude'      => $request->longitude,
                'police'         => $request->police,
                'statut'         => 'en attente',
            ]);

            // 2. GESTION DES PHOTOS (Correction ici)
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $file) {
                    // Stockage physique dans storage/app/public/sinistres
                    $path = $file->store('sinistres', 'public');

                    // Création de la ligne dans la table 'photos'
                    Photo::create([
                        'sinistre_id' => $sinistre->id,
                        'path'        => $path
                    ]);
                }
            }

            return response()->json(['status' => 'success', 'data' => $sinistre], 201);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    // --- RÉCUPÉRER UN SEUL (Pour charger le formulaire de modif) ---
    public function show($id)
    {
        $sinistre = Sinistre::with('photos')->findOrFail($id);
        return response()->json($sinistre);
    }

    // --- MISE À JOUR (Update) ---
    public function update(Request $request, $id)
    {
        try {
            $sinistre = Sinistre::findOrFail($id);
            
            // On met à jour les champs envoyés par ton formulaire React
            $sinistre->update($request->all());

            return response()->json([
                'status' => 'success',
                'message' => 'Sinistre mis à jour avec succès',
                'data' => $sinistre
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // --- SUPPRESSION (Destroy) ---
    public function destroy($id)
    {
        try {
            $sinistre = Sinistre::findOrFail($id);

            // Supprimer les photos du dossier 'storage' avant de supprimer la ligne en base
            if ($sinistre->photos) {
                foreach ($sinistre->photos as $photo) {
                    Storage::disk('public')->delete($photo->path);
                    $photo->delete();
                }
            }

            $sinistre->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Sinistre supprimé définitivement'
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function aTraiter() {
    // Récupérer uniquement les sinistres en attente avec les infos clients
    $sinistres = Sinistre::where('statut', 'en cours')
                ->with('client')
                ->orderBy('created_at', 'desc')
                ->get();
    return response()->json($sinistres);
}
}