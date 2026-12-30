<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 4 – caution (dépôt de garantie) déclarée par l'annonce.
 *
 * Montant d'argent remis EN ESPÈCES au moment de la remise (aucun
 * paiement en ligne – conforme au CDC), noté dans le procès-verbal
 * de remise, restitué après retour sauf litige justifié.
 * 0 = annonce sans caution.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->decimal('deposit_amount', 8, 2)->default(0)->after('price_per_day');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('deposit_amount');
        });
    }
};
