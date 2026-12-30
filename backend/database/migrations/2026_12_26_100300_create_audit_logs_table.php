<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RG7 – journal d'audit : toute modification de statut est journalisée
 * (qui, quoi, quoi, quand, d'où). Table en INSERT seul : jamais mise
 * à jour ni supprimée par l'application.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);        // ex. request.accepted, dispute.resolved
            $table->string('subject_type', 60);  // ex. RentalRequest, Item
            $table->unsignedBigInteger('subject_id');
            $table->string('ip', 45)->nullable();
            $table->json('changes')->nullable(); // anciennes/nouvelles valeurs
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id']);
            $table->index('actor_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
