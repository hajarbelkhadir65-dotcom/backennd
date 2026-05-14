<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function sendMessage(Request $request)
    {
        // On tente de récupérer l'utilisateur via le token s'il existe
        $user = $request->user();
        $isClient = $user && (($user->role ?? null) === 'client');

        // Policy: le chatbot est réservé aux clients uniquement.
        // - non connecté => guider vers connexion
        // - connecté mais rôle != client (admin/employé/expert) => refus
        if (!$isClient) {
            if (!$user) {
                return response()->json([
                    'reply' => "Pour commencer, vous devez d'abord vous inscrire ou vous connecter ✅\n\nEnsuite je pourrai vous guider pour : déclarer un sinistre, préparer les photos de preuve et suivre votre dossier."
                ]);
            }

            return response()->json([
                'reply' => "Désolé, le chatbot est réservé aux clients uniquement."
            ], 200);
        }

        $message = trim((string) $request->input('message', ''));
        $lower = mb_strtolower($message, 'UTF-8');

        // --- Logique de réponse ---
        if (preg_match('/sinistre|déclar|declar|accident/', $lower)) {
            $reply = "Pour déclarer un sinistre, suivez ces étapes :\n\n" .
                "1) Allez dans : Déclaration de sinistre.\n" .
                "2) Remplissez les détails (Date, Lieu, Description).\n" .
                "3) Ajoutez des photos claires.\n" .
                "4) Validez la soumission.";
        } elseif (preg_match('/photo|preuve|document/', $lower)) {
            $reply = "Pour vos photos : utilisez une bonne lumière, photographiez l'ensemble de la scène et les dégâts précis en format JPG/PNG.";
        } elseif (preg_match('/suivi|statut|etat|où en est/', $lower)) {
            $reply = "Consultez votre tableau de bord :\n- en_attente (reçu)\n- en_cours (expertise)\n- valide/rejete (décision).";
        } else {
            $reply = "Je peux vous aider pour : déclarer un sinistre, envoyer des photos ou suivre l'état de votre dossier. Que voulez-vous faire ?";
        }

        return response()->json(['reply' => $reply]);
    }
}

