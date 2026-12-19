<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CDC 10.1 – collection "items" (annonces), champs du CDC 5.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();

            // Champs obligatoires (CDC 5.2)
            $table->string('name', 150);
            $table->text('description');
            $table->decimal('price_per_day', 8, 2);
            $table->string('city', 100);

            // Détails de l'annonce
            $table->string('address', 255)->nullable();      // lieu de remise précis
            $table->json('photos')->nullable();              // une ou plusieurs
            $table->date('available_from')->nullable();      // période de disponibilité
            $table->date('available_to')->nullable();
            $table->text('conditions')->nullable();          // texte libre du propriétaire
            $table->text('apparent_state')->nullable();      // état apparent
            $table->json('accessories')->nullable();         // pièces et accessoires remis
            $table->string('serial_number', 100)->nullable();// optionnel (EF12)

            $table->string('status', 20)->default('published'); // draft | published | suspended
            $table->unsignedInteger('views_count')->default(0);

            $table->timestamps();

            $table->index(['status', 'city']);
            $table->index(['status', 'price_per_day']);
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
