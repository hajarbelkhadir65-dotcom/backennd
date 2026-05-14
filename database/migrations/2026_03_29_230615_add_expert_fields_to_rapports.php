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
        // Ajout de colonnes en évitant les doublons (migrations rejouées)
        if (!Schema::hasColumn('rapports_expertise', 'maquette_path')) {
            $table->string('maquette_path')->nullable()->after('commentaires');
        }

        if (!Schema::hasColumn('rapports_expertise', 'score_carrosserie')) {
            $table->integer('score_carrosserie')->default(0);
        }
        if (!Schema::hasColumn('rapports_expertise', 'score_moteur')) {
            $table->integer('score_moteur')->default(0);
        }
        if (!Schema::hasColumn('rapports_expertise', 'score_interieur')) {
            $table->integer('score_interieur')->default(0);
        }
        if (!Schema::hasColumn('rapports_expertise', 'score_essai_routier')) {
            $table->integer('score_essai_routier')->default(0);
        }
    });
}

    public function down(): void
    {
        Schema::table('rapports_expertise', function (Blueprint $table) {
            $table->dropColumn(['maquette_path', 'score_carrosserie', 'score_moteur', 'score_interieur', 'score_essai_routier']);
        });
    }
};

