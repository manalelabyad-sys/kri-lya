<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CDC – litiges (contestations) : RG6.
 *
 * Ouvert par une des deux parties (pièces manquantes, dommages…),
 * il bloque la clôture de la location tant qu'il n'est pas résolu.
 * Décision par un administrateur (EF13), avec éventuelle retenue
 * sur la caution – toujours justifiée par les photos des deux côtés.
 *
 * Fenêtre : pendant la location, ou 48 h après la confirmation du retour.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_request_id')->constrained('rental_requests')->cascadeOnDelete();

            $table->foreignId('opened_by')->constrained('users');
            $table->string('reason', 30);       // missing_part | damaged | not_returned | other
            $table->text('description');
            $table->json('photos')->nullable(); // preuves du demandeur

            // Réponse de l'autre partie (contre-preuves).
            $table->foreignId('responded_by')->nullable()->constrained('users');
            $table->text('response_description')->nullable();
            $table->json('response_photos')->nullable();
            $table->timestamp('responded_at')->nullable();

            // Décision (administrateur).
            $table->string('status', 20)->default('open');   // open | resolved
            $table->string('resolution', 30)->nullable();   // deposit_deducted | no_fault | amicable
            $table->decimal('deposit_deducted', 8, 2)->default(0);
            $table->text('resolution_note')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->timestamp('resolved_at')->nullable();

            $table->string('previous_status', 20); // statut à restaurer après résolution (RG6)

            $table->timestamps();

            $table->index(['status']);
            $table->index('rental_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
    }
};
