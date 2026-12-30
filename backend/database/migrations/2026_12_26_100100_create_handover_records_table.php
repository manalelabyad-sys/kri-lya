<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CDC – « remise et retour documentés » : procès-verbal d'état des lieux.
 *
 * UN enregistrement « pickup » (remise) et UN « return » (retour)
 * maximum par location, chacun :
 *   - établi par une des deux parties (check-list + photos + notes),
 *   - CONFIRMÉ par l'autre partie (double validation) → preuve partagée.
 *
 * Les photos sont téléversées côté serveur : l'horodatage est celui de
 * la base (created_at / confirmed_at), pas celui du téléphone.
 * Unique (rental_request_id, type) : un seul constat par étape.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handover_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_request_id')->constrained('rental_requests')->cascadeOnDelete();

            $table->string('type', 10);                     // pickup | return
            $table->json('checklist');                      // [{label, checked}] – pièces et état
            $table->json('photos')->nullable();             // preuves téléversées (serveur)
            $table->text('notes')->nullable();              // observations libres
            $table->decimal('deposit_amount', 8, 2)->default(0); // caution remise (pickup) / retenue (retour)

            $table->foreignId('recorded_by')->constrained('users');   // qui a établi le constat
            $table->foreignId('confirmed_by')->nullable()->constrained('users'); // qui l'a confirmé
            $table->timestamp('confirmed_at')->nullable();

            $table->timestamps();

            $table->unique(['rental_request_id', 'type']);
            $table->index('recorded_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_records');
    }
};
