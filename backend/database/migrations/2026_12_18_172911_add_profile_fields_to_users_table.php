<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Champs ajoutés au profil (CDC 10.1 – users : coordonnées).
     * 'role' permet d'activer plus tard l'administration (EF13, section 13.2).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('password');
            $table->string('city', 100)->nullable()->after('phone');
            $table->string('address', 255)->nullable()->after('city');
            $table->string('role', 20)->default('user')->after('address');
            $table->string('avatar_path', 255)->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'city', 'address', 'role', 'avatar_path']);
        });
    }
};
