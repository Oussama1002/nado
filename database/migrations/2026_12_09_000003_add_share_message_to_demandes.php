<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Message prêt-à-partager (copier-coller) stocké sur la demande pour :
 *   - la chaîne WhatsApp NADO (pas d'API Channels côté WhatsApp),
 *   - les groupes Facebook (Meta a retiré `publish_to_groups` en 2020).
 * Généré automatiquement à la création de la demande par DemandeBroadcaster.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('demandes', 'share_message')) {
            Schema::table('demandes', function (Blueprint $table) {
                $table->text('share_message')->nullable()->after('comment');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('demandes', 'share_message')) {
            Schema::table('demandes', function (Blueprint $table) {
                $table->dropColumn('share_message');
            });
        }
    }
};
