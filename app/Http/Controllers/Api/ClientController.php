<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Sinistre;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;

class ClientController extends Controller
{
    // Récupérer le profil du client connecté (Utilisé par MonEspaceClient.js)
    public function profile(Request $request)
    {
        return response()->json($request->user());
    }

    // Mettre à jour les informations du profil
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'nom' => 'required|string|max:255', // Ce que React envoie
            'telephone' => 'nullable|string|max:20',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->update([
            'name'      => $request->nom,
            'telephone' => $request->telephone,
            'email'     => $request->email,
        ]);

        return response()->json([
            'message' => 'Profil mis à jour avec succès',
            'user' => $user,
        ]);
    }

    // Changer le mot de passe
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'currentPassword' => 'required',
            'newPassword' => 'required|min:8',
            'confirmPassword' => 'required|same:newPassword',
        ]);

        // Vérifier si l'ancien mot de passe est correct
        if (!Hash::check($request->currentPassword, $user->password)) {
            return response()->json(['message' => 'Le mot de passe actuel est incorrect'], 401);
        }

        // Mettre à jour
        $user->update([
            'password' => Hash::make($request->newPassword),
        ]);

        return response()->json(['message' => 'Mot de passe modifié avec succès']);
    }


    // --- Tes méthodes existantes ---

    public function show($id) {
        $client = User::where('role', 'client')
                      ->with(['sinistres' => function($query) {
                          $query->latest();
                      }])
                      ->findOrFail($id);
                      
        return response()->json($client);
    }

    public function index() {
        $clients = User::where('role', 'client')->get();
        return response()->json($clients);
    }

    /* ==================== ALIAS POUR NOUVELLES ROUTES ==================== */

    public function dashboard()
    {
        $userId = Auth::id();

        $stats = [
            'total'      => Sinistre::where('user_id', $userId)->count(),
            'en_cours'   => Sinistre::where('user_id', $userId)->where('statut', 'en cours')->count(),
            'en_attente' => Sinistre::where('user_id', $userId)->where('statut', 'en attente')->count(),
            'approuves'  => Sinistre::where('user_id', $userId)->where('statut', 'valide')->count(),
            'clotures'   => Sinistre::where('user_id', $userId)->where('statut', 'terminer')->count(),
        ];

        $recents = Sinistre::where('user_id', $userId)
            ->with('photos')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'stats'   => $stats,
            'recents' => $recents
        ]);
    }

    public function mySinistres()
    {
        $userId = Auth::id();
        $sinistres = Sinistre::where('user_id', $userId)
            ->with('photos')
            ->orderBy('created_at', 'desc')
            ->get();
        return response()->json($sinistres);
    }

    public function showSinistre($id)
    {
        $sinistre = Sinistre::with('photos')
            ->where('user_id', Auth::id())
            ->find($id);

        if (!$sinistre) {
            return response()->json(['message' => 'Sinistre introuvable'], 404);
        }

        return response()->json($sinistre);
    }

    public function downloadPDF($id)
    {
        $sinistre = Sinistre::where('user_id', Auth::id())->where('id', $id)->first();

        if (!$sinistre) {
            return response()->json(['error' => 'Accès non autorisé ou sinistre introuvable'], 404);
        }

        // Charger les photos en base64 pour DomPDF fiable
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

    public function dashboardStats()
    {
        return $this->dashboard();
    }
}
