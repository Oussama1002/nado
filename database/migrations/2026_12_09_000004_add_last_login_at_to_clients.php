<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trace de la dernière connexion client — affichée dans la liste admin et dans
 * la fiche détail. Mise à jour par Client\Auth\LoginController (email/mdp),
 * VerifyWhatsAppController (OTP WhatsApp) et RegisterController (login auto
 * après inscription).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clients', 'last_login_at')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->timestamp('last_login_at')->nullable()->after('tokens_balance');
                $table->unsignedInteger('login_count')->default(0)->after('last_login_at');
                $table->index('last_login_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('clients', 'last_login_at')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropIndex(['last_login_at']);
                $table->dropColumn(['last_login_at', 'login_count']);
            });
        }
    }
};
