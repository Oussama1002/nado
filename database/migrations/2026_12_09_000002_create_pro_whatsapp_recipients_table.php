<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Carnet des numéros WhatsApp « Pros » destinataires des diffusions de
 * nouvelles demandes (acheteurs qui cherchent une voiture). Distinct de
 * `whatsapp_numbers` qui gère les numéros EXPÉDITEURS côté NADO (Meta Phone IDs).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pro_whatsapp_recipients')) {
            Schema::create('pro_whatsapp_recipients', function (Blueprint $table) {
                $table->id();
                $table->string('name', 160)->nullable();      // libellé interne (concessionnaire, mandataire…)
                $table->string('phone', 32)->unique();        // format +212XXXXXXXXX
                $table->string('city', 120)->nullable();      // option
                $table->string('specialty', 160)->nullable(); // option (marques favorites, ex "BMW, Audi")
                $table->text('notes')->nullable();
                $table->boolean('active')->default(true);
                $table->timestamp('last_broadcast_at')->nullable();
                $table->unsignedInteger('broadcast_count')->default(0);
                $table->timestamps();
                $table->index(['active']);
                $table->index(['last_broadcast_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pro_whatsapp_recipients');
    }
};
