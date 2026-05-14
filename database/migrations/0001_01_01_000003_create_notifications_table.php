<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sinistre_id');
            $table->string('statut_annonce'); // ex: 'en attente', 'en cours', 'valide', 'rejete', 'terminer'
            $table->boolean('is_sent')->default(false);
            $table->timestamp('scheduled_at'); // Heure d'envoi prévue (ex: now()+5 min)
            $table->timestamp('cancelled_at')->nullable(); // Si un employé annule avant envoi
            $table->timestamps();

            $table->index(['sinistre_id', 'is_sent', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

