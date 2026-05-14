<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rapports_expertise', function (Blueprint $table) {
            // Ajout de la colonne manquante pour stocker les chemins des photos de l'expert
            if (!Schema::hasColumn('rapports_expertise', 'expert_photos')) {
                $table->json('expert_photos')->nullable()->after('commentaires');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rapports_expertise', function (Blueprint $table) {
            if (Schema::hasColumn('rapports_expertise', 'expert_photos')) {
                $table->dropColumn('expert_photos');
            }
        });
    }
};
