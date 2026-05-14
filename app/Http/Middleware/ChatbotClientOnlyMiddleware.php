<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ChatbotClientOnlyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $isClient = $user && (($user->role ?? null) === 'client');

        // Uniquement pour clients.
        if (!$isClient) {
            if (!$user) {
                return response()->json([
                    'reply' => "Pour commencer, vous devez d'abord vous inscrire ou vous connecter ✅\n\nEnsuite je pourrai vous guider pour : déclarer un sinistre, préparer les photos de preuve et suivre votre dossier."
], 200);
            }

            return response()->json([
                'reply' => "Désolé, le chatbot est réservé aux clients uniquement."
            ], 200);
        }

        return $next($request);
    }
}

