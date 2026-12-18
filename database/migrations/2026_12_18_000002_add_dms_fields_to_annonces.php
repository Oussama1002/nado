<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('annonces', function (Blueprint $t) {
            // Type d'acquisition : depot_vente | achat_revente
            if (!Schema::hasColumn('annonces', 'acquisition_type')) {
                $t->string('acquisition_type', 32)->nullable()->after('type');
            }
            // Montants
            if (!Schema::hasColumn('annonces', 'purchase_price')) {
                $t->decimal('purchase_price', 12, 2)->nullable()->after('acquisition_type');
            }
            if (!Schema::hasColumn('annonces', 'sale_price')) {
                $t->decimal('sale_price', 12, 2)->nullable()->after('purchase_price');
            }
            // Dates
            if (!Schema::hasColumn('annonces', 'entry_date')) {
                $t->date('entry_date')->nullable()->after('sale_price');
            }
            if (!Schema::hasColumn('annonces', 'sale_date')) {
                $t->date('sale_date')->nullable()->after('entry_date');
            }
            // Canal : salle_de_vente | en_ligne | telephonique | autre
            if (!Schema::hasColumn('annonces', 'sale_channel')) {
                $t->string('sale_channel', 32)->nullable()->after('sale_date');
            }
            // Statut deal : en_stock | reserve | vendu
            if (!Schema::hasColumn('annonces', 'deal_status')) {
                $t->string('deal_status', 16)->nullable()->after('sale_channel');
            }
            // Acheteur
            if (!Schema::hasColumn('annonces', 'buyer_name')) {
                $t->string('buyer_name', 160)->nullable()->after('deal_status');
            }
            if (!Schema::hasColumn('annonces', 'buyer_phone')) {
                $t->string('buyer_phone', 40)->nullable()->after('buyer_name');
            }
            if (!Schema::hasColumn('annonces', 'buyer_email')) {
                $t->string('buyer_email', 160)->nullable()->after('buyer_phone');
            }
            if (!Schema::hasColumn('annonces', 'buyer_cin')) {
                $t->string('buyer_cin', 40)->nullable()->after('buyer_email');
            }
            if (!Schema::hasColumn('annonces', 'buyer_address')) {
                $t->string('buyer_address', 255)->nullable()->after('buyer_cin');
            }
            // Notes libres pour le dossier véhicule (différent de 'description' publique)
            if (!Schema::hasColumn('annonces', 'deal_notes')) {
                $t->text('deal_notes')->nullable()->after('buyer_address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('annonces', function (Blueprint $t) {
            foreach ([
                'acquisition_type','purchase_price','sale_price',
                'entry_date','sale_date','sale_channel','deal_status',
                'buyer_name','buyer_phone','buyer_email','buyer_cin','buyer_address',
                'deal_notes',
            ] as $col) {
                if (Schema::hasColumn('annonces', $col)) {
                    $t->dropColumn($col);
                }
            }
        });
    }
};
