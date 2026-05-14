<?php

namespace App\Mail;

use App\Models\Sinistre;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Sinistre $sinistre,
        public string $statutAnnonce,
    ) {
    }

    public function build(): self
    {
        return $this->subject("Statut de votre sinistre : {$this->statutAnnonce}")
            ->view('emails.status-updated')
            ->with([
                'sinistre' => $this->sinistre,
                'statutAnnonce' => $this->statutAnnonce,
            ]);
    }
}

