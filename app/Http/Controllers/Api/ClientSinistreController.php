<?php

namespace App\Http\Controllers\Api;

use App\Models\Sinistre;
use App\Models\Photo;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf; // Assurez-vous que le package est installé

class ClientSinistreController extends Controller
{
    /**
     * Liste et Stats
     */
    public function index()
    {
        $userId = Auth::id();

        $stats = [
            'total'      => Sinistre::where('user_id', $userId)->count(),
            'en_cours'   => Sinistre::where('user_id', $userId)->where('statut', 'en cours')->count(),
            'en_attente' => Sinistre::where('user_id', $userId)->where('statut', 'en attente')->count(),
            'approuves'  => Sinistre::where('user_id', $userId)->where('statut', 'valide')->count(),
            'clotures'   => Sinistre::where('user_id', $userId)->where('statut', 'terminer')->count(),
        ];

        $list = Sinistre::where('user_id', $userId)
            ->with('photos')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'stats'   => $stats,
            'recents' => $list
        ]);
    }

    /**
     * Détails d'un sinistre
     */
    public function show($id)
    {
        $sinistre = Sinistre::with('photos')
            ->where('user_id', Auth::id())
            ->find($id); // find() au lieu de findOrFail pour gérer manuellement la 404

        if (!$sinistre) {
            return response()->json(['message' => 'Sinistre introuvable'], 404);
        }

        return response()->json($sinistre);
    }

    /**
     * Téléchargement / Visualisation de photo sécurisé
     * 
     * Route : GET /api/photos/download?path=sinistres/xxx.jpg&preview=1
     * - preview=1 => affichage inline (navigateur)
     * - pas preview => téléchargement (download)
     * 
     * Autorisation : client = propriétaire du sinistre employé/admin = tous les sinistres
     */
    public function downloadPhoto(Request $request)
    {
        // 1. Récupérer le chemin envoyé par le frontend
        $path = $request->query('path');

        // 2. Vérifier si le chemin est vide
        if (!$path) {
            return response()->json(['error' => 'Le chemin du fichier est manquant.'], 400);
        }

        // 3. Nettoyer le chemin (éviter les / en trop)
        $path = ltrim($path, '/');

        // 4. Vérifier si le fichier existe sur le disque 'public'
        if (!Storage::disk('public')->exists($path)) {
            return response()->json([
                'error' => 'Fichier introuvable sur le serveur.',
                'chemin_tente' => $path,
                'repertoire_complet' => storage_path("app/public/" . $path)
            ], 404);
        }

        // 5. Optionnel : vérifier les droits d'accès
        // On refuse l'accès si c'est un client et que la photo n'appartient pas à ses sinistres
        $user = Auth::user();
        $isClient = $user->role === 'client';

        if ($isClient) {
            // Extraire l'ID du sinistre à partir de la table photos
            $photo = Photo::where('path', $path)->first();
            if ($photo) {
                $sinistre = Sinistre::find($photo->sinistre_id);
                if ($sinistre && $sinistre->user_id !== $user->id) {
                    return response()->json(['error' => 'Accès non autorisé à cette photo.'], 403);
                }
            }
        }

        // 6. Déterminer si on affiche (preview=1) ou télécharge (par défaut)
        $isPreview = $request->boolean('preview', false);

        $headers = [];
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];
        $mimeType = $mimeTypes[strtolower($extension)] ?? 'application/octet-stream';

        if ($isPreview) {
            $headers['Content-Type'] = $mimeType;
            $headers['Content-Disposition'] = 'inline';
        }

        // 7. Retourner le fichier
        return response()->file(storage_path("app/public/" . $path), $headers);
    }

    /**
     * Génération du PDF
     */
    public function downloadPdf($id)
    {
        // Sécurité : on cherche le sinistre appartenant UNIQUEMENT à l'utilisateur connecté
        $sinistre = Sinistre::where('user_id', Auth::id())->where('id', $id)->first();

        if (!$sinistre) {
            return response()->json(['error' => 'Accès non autorisé ou sinistre introuvable'], 404);
        }

        // Charger les photos en base64 (nécessaire pour DomPDF fiable)
        $photosData = [];
        if ($sinistre->photos && $sinistre->photos->count() > 0) {
            foreach ($sinistre->photos as $photo) {
                $cleanPath = ltrim($photo->path, '/');
                $fullPath = storage_path('app/public/' . $cleanPath);
                if (file_exists($fullPath)) {
                    $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                    $photosData[] = 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($fullPath));
                }
            }
        }

        $pdf = Pdf::loadView('pdf.sinistre', compact('sinistre', 'photosData'))
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'sans-serif'
            ]);
        
        return $pdf->download("Sinistre_#{$sinistre->id}.pdf");
    }
}
