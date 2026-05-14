<?php

namespace App\Console\Commands;

use App\Mail\StatusUpdatedMail;
use App\Models\Notification;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendSinistreStatusNotifications extends Command
{
    protected $signature = 'sinistres:send-status-notifications';
    protected $description = 'Envoie les emails différés de statut sinistre au client';

    public function handle(): int
    {
        $notifications = Notification::query()
            ->where('is_sent', false)
            ->whereNull('cancelled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at', 'asc')
            ->get();

        $sent = 0;

        foreach ($notifications as $notif) {
            $sinistre = $notif->sinistre()->with('client')->first();

            if (!$sinistre || !$sinistre->client || empty($sinistre->client->email)) {
                // On annule silencieusement si pas de client email
                $notif->cancelled_at = $notif->cancelled_at ?? now();
                $notif->save();
                continue;
            }

            Mail::to($sinistre->client->email)
                ->send(new StatusUpdatedMail($sinistre, $notif->statut_annonce));

            $notif->update([
                'is_sent' => true,
                'cancelled_at' => null,
            ]);

            $sent++;
        }

        $this->info("Emails envoyés: {$sent}");

        return 0;
    }
}

