<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up() {
    Schema::create('sinistres', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        
        // --- Informations Temporelles ---
        $table->date('date_accident');
        $table->time('heure_accident');
        
        // --- Localisation (Google Maps Ready) ---
        $table->string('ville');
        $table->string('lieu_precis')->nullable(); // L'adresse complète Google
        $table->decimal('latitude', 10, 8)->nullable();
        $table->decimal('longitude', 11, 8)->nullable();
        
        // --- Détails Techniques ---
        $table->string('type_accident'); 
        $table->string('police')->default('Non'); // Nouveau : Intervention police (Oui/Non)
        $table->text('description');
        
        // --- Gestion Expert & Statut ---
        $table->foreignId('expert_id')->nullable()->constrained('experts');

        $table->string('statut')->default('en cours'); 

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sinistres');
    }
};
