<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CDC 10.1 – collection "rental_requests" :
 * objet, locataire, propriétaire, dates, prix estimatif, statut,
 * dates de création et de mise à jour.
 *
 * RG4 : deux réservations confirmées ne peuvent pas se chevaucher
 *       sur le même objet (contrainte appliquée dans le contrôleur,
 *       cf. RentalRequestController::hasConflict()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();

            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days');            // durée en jours (inclusifs)
            $table->decimal('price_per_day', 8, 2);          // prix figé à l'envoi
            $table->decimal('estimated_price', 8, 2);        // prix estimatif affiché

            $table->string('status', 20)->default('pending');
            $table->text('owner_note')->nullable();          // motif de refus
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(['item_id', 'status', 'start_date', 'end_date']);
            $table->index(['tenant_id', 'status']);
            $table->index(['owner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_requests');
    }
};
