<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sinistre;
use App\Models\Expert;
use App\Models\Employe;
use App\Models\Admin;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
class AdminController extends Controller
{
    // --- SECTION STATISTIQUES ---

    /**
     * Statistiques globales pour les cartes du dashboard
     */
    public function stats()
{
    try {
        return response()->json([
            // On utilise les noms exacts attendus par ton React
            'total_users'      => User::where('role', 'client')->count(),
            'active_sinistres' => Sinistre::where('statut', 'en cours')->count(),
            'resolution_rate'  => 85, // Exemple statique ou calculé
            'avg_time'         => 3,  // Exemple statique
        ], 200);
    } catch (Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

    // --- SECTION SINISTRES ---

    /**
     * Liste de TOUS les sinistres
     */
    public function index()
    {
        try {
            $sinistres = Sinistre::with('client')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json($sinistres, 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Afficher un sinistre précis avec ses photos
     */
    public function show($id)
    {
        try {
            $sinistre = Sinistre::with(['client', 'photos'])->findOrFail($id);
            return response()->json($sinistre, 200);
        } catch (Exception $e) {
            return response()->json(['message' => 'Sinistre introuvable'], 404);
        }
    }

    /**
     * Mettre à jour le statut du sinistre
     */
    public function updateStatut(Request $request, $id)
    {
        try {
            $sinistre = Sinistre::findOrFail($id);
            $sinistre->update([
                'statut' => $request->input('statut')
            ]);

            return response()->json([
                'status'  => 'success',
                'data'    => $sinistre
            ], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // --- SECTION UTILISATEURS (Pour corriger ta liste vide) ---

    /**
     * Liste de TOUS les utilisateurs pour AdminUserList
     */
    public function listUsers()
    {
        try {
            $users = User::with(['admin', 'employe', 'expert', 'client'])
                ->orderBy('created_at', 'desc')
                ->get();
            return response()->json($users, 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Supprimer un utilisateur (cascade vers rôles)
     */
    public function deleteUser($id)
    {
        try {
            $user = User::with(['admin', 'employe', 'expert', 'client'])->findOrFail($id);
            
            // Supprimer les rôles associés en cascade
            $user->admin()->delete();
            $user->employe()->delete();
            $user->expert()->delete();
            $user->client()->delete();
            
            // Supprimer l'utilisateur base
            if ($user->id !== auth()->id()) {
                $user->delete();
                return response()->json(['message' => 'Utilisateur supprimé avec ses rôles'], 200);
            } else {
                return response()->json(['error' => 'Impossible de supprimer son propre compte admin'], 403);
            }
        } catch (Exception $e) {
            return response()->json(['error' => 'Erreur suppression: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Créer un nouvel expert
     */
    public function createExpert(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'telephone' => 'nullable|string',
            'num_agrement' => 'required|string|unique:experts,num_agrement',
            'password' => 'required|confirmed|min:8',
        ]);

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'telephone' => $request->telephone,
                'password' => Hash::make($request->password),
                'role' => 'expert',
            ]);

            $expert = Expert::create([
                'user_id' => $user->id,
                'num_agrement' => $request->num_agrement,
            ]);

            return response()->json([
                'message' => 'Expert créé avec succès',
                'user' => $user->load('expert'),
            ], 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Créer un nouvel employé
     */
    public function createEmploye(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'telephone' => 'nullable|string',
            'employe_id' => 'required|string|unique:employes,employe_id',
            'password' => 'required|confirmed|min:8',
        ]);

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'telephone' => $request->telephone,
                'password' => Hash::make($request->password),
                'role' => 'employe',
            ]);

            Employe::create([
                'user_id' => $user->id,
                'employe_id' => $request->employe_id,
            ]);

            return response()->json([
                'message' => 'Employé créé avec succès',
                'user' => $user->load('employe'),
            ], 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    // --- Dans AdminController.php ---

/**
 * Statistiques mensuelles pour le graphique BarChart
 */
public function monthlyStats()
{
    try {
        // Simulation de données par mois (Tu peux les calculer avec COUNT() et GROUP BY created_at)
        $data = [
            ['name' => 'Jan', 'sinistres' => Sinistre::whereMonth('created_at', 1)->count()],
            ['name' => 'Fév', 'sinistres' => Sinistre::whereMonth('created_at', 2)->count()],
            ['name' => 'Mar', 'sinistres' => Sinistre::whereMonth('created_at', 3)->count()],
            ['name' => 'Avr', 'sinistres' => Sinistre::whereMonth('created_at', 4)->count()],
            ['name' => 'Mai', 'sinistres' => Sinistre::whereMonth('created_at', 5)->count()],
        ];

        return response()->json($data, 200);
    } catch (Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

/**
 * Récupérer les 5 derniers utilisateurs inscrits
 */
public function recentUsers()
{
    try {
        $users = User::orderBy('created_at', 'desc')->take(5)->get(['id', 'name', 'role']);
        return response()->json($users, 200);
    } catch (Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}


// ... dans la classe AdminController

/**
 * Mettre à jour le mot de passe de l'admin
 */
public function updatePassword(Request $request)
{
    $request->validate([
        'current_password' => 'required',
        'new_password' => ['required', 'confirmed', Password::min(8)],
    ]);

    $user = auth()->user();

    // Vérifier si l'ancien mot de passe est correct
    if (!Hash::check($request->current_password, $user->password)) {
        return response()->json(['message' => 'L\'ancien mot de passe est incorrect'], 422);
    }

    // Mettre à jour
    $user->update([
        'password' => Hash::make($request->new_password)
    ]);

    return response()->json(['message' => 'Mot de passe mis à jour avec succès']);
}

/**
 * Mettre à jour les réglages de l'agence (Nom, etc.)
 */
    public function updateSettings(Request $request)
{
    // Ici, tu peux soit mettre à jour une table 'settings',
    // soit simplement renvoyer un message de succès pour le test
    $request->validate([
        'agency_name' => 'required|string|max:255',
    ]);

    return response()->json(['message' => 'Paramètres de l\'agence enregistrés']);
}

    /* ==================== ALIAS POUR NOUVELLES ROUTES ==================== */

    public function indexUsers()
    {
        return $this->listUsers();
    }

    public function storeUser(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role'     => 'required|in:admin,employe,expert,client',
            'telephone' => 'nullable|string|max:20',
            // Champs optionnels selon le rôle
            'admin_id'     => 'nullable|string|unique:admins,admin_id',
            'employe_id'   => 'nullable|string|unique:employes,employe_id',
            'num_agrement' => 'nullable|string|unique:experts,num_agrement',
            'num_police'   => 'nullable|string|unique:clients,num_police',
        ]);

        try {
            // 1. Création de l'utilisateur
            $user = User::create([
                'name'      => $request->name,
                'email'     => $request->email,
                'telephone' => $request->telephone,
                'password'  => Hash::make($request->password),
                'role'      => $request->role,
            ]);

            // 2. Création de l'enregistrement rôle selon le type
            switch ($request->role) {
                case 'admin':
                    Admin::create([
                        'user_id'  => $user->id,
                        'admin_id' => $request->admin_id ?? 'ADMIN' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                    ]);
                    break;

                case 'employe':
                    Employe::create([
                        'user_id'    => $user->id,
                        'employe_id' => $request->employe_id ?? 'EMP' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                    ]);
                    break;

                case 'expert':
                    Expert::create([
                        'user_id'      => $user->id,
                        'num_agrement' => $request->num_agrement ?? 'EXP' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                    ]);
                    break;

                case 'client':
                    Client::create([
                        'user_id'    => $user->id,
                        'num_police' => $request->num_police ?? 'CLT' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                    ]);
                    break;
            }

            return response()->json([
                'message' => ucfirst($request->role) . ' créé avec succès',
                'user'    => $user->load(['admin', 'employe', 'expert', 'client']),
            ], 201);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'email'    => 'sometimes|email|unique:users,email,' . $id,
            'password' => 'sometimes|string|min:8',
            'role'     => 'sometimes|in:admin,employe,expert,client',
            'telephone' => 'nullable|string|max:20',
            'admin_id'     => 'nullable|string|unique:admins,admin_id,' . optional($user->admin)->id,
            'employe_id'   => 'nullable|string|unique:employes,employe_id,' . optional($user->employe)->id,
            'num_agrement' => 'nullable|string|unique:experts,num_agrement,' . optional($user->expert)->id,
            'num_police'   => 'nullable|string|unique:clients,num_police,' . optional($user->client)->id,
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $oldRole = $user->role;
        $newRole = $validated['role'] ?? $oldRole;

        // Mise à jour de l'utilisateur
        $user->update($validated);

        // Si le rôle change, supprimer l'ancien et créer le nouveau
        if ($newRole !== $oldRole) {
            $user->admin()->delete();
            $user->employe()->delete();
            $user->expert()->delete();
            $user->client()->delete();

            switch ($newRole) {
                case 'admin':
                    Admin::create([
                        'user_id'  => $user->id,
                        'admin_id' => $request->admin_id ?? 'ADMIN' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                    ]);
                    break;
                case 'employe':
                    Employe::create([
                        'user_id'    => $user->id,
                        'employe_id' => $request->employe_id ?? 'EMP' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                    ]);
                    break;
                case 'expert':
                    Expert::create([
                        'user_id'      => $user->id,
                        'num_agrement' => $request->num_agrement ?? 'EXP' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                    ]);
                    break;
                case 'client':
                    Client::create([
                        'user_id'    => $user->id,
                        'num_police' => $request->num_police ?? 'CLT' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                    ]);
                    break;
            }
        } else {
            // Même rôle : mettre à jour l'ID si fourni
            switch ($newRole) {
                case 'admin':
                    if ($request->has('admin_id') && $user->admin) {
                        $user->admin->update(['admin_id' => $request->admin_id]);
                    }
                    break;
                case 'employe':
                    if ($request->has('employe_id') && $user->employe) {
                        $user->employe->update(['employe_id' => $request->employe_id]);
                    }
                    break;
                case 'expert':
                    if ($request->has('num_agrement') && $user->expert) {
                        $user->expert->update(['num_agrement' => $request->num_agrement]);
                    }
                    break;
                case 'client':
                    if ($request->has('num_police') && $user->client) {
                        $user->client->update(['num_police' => $request->num_police]);
                    }
                    break;
            }
        }

        return response()->json([
            'message' => 'Utilisateur mis à jour',
            'user'    => $user->load(['admin', 'employe', 'expert', 'client'])
        ]);
    }

    public function statsGlobales()
    {
        return $this->stats();
    }

    public function statsMensuelles()
    {
        return $this->monthlyStats();
    }

    public function listSinistres()
    {
        return $this->index();
    }

    public function showSinistre($id)
    {
        return $this->show($id);
    }
}
