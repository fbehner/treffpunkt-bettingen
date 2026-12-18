<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paare mit gemeinsamer E-Mail-Adresse: jedes Konto bekommt einen eindeutigen
 * Benutzernamen; die E-Mail-Adresse darf deshalb mehrfach vorkommen.
 * Einladungen merken sich die eingeladene Person aus dem Backoffice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique()->after('name');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');
            $table->index('email');
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->foreignId('membership_person_id')->nullable()->after('name')
                ->constrained('membership_people')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('membership_person_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->unique('email');
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
