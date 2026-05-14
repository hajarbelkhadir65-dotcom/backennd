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
            // Évite l'erreur "Duplicate column name" si la colonne existe déjà.
            if (!Schema::hasColumn('rapports_expertise', 'marque_modele')) {
                $table->string('marque_modele')->nullable()->after('expert_id');
            }
        });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rapport_expertises', function (Blueprint $table) {
            //
        });
    }
};
