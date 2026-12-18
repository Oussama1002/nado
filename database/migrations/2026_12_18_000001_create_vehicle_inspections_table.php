<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vehicle_inspections')) {
            return;
        }

        Schema::create('vehicle_inspections', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('annonce_id')->index();
            $t->unsignedBigInteger('admin_id')->nullable()->index();

            $t->string('inspector_name')->nullable();
            $t->dateTime('inspected_at')->nullable();

            // Catégories de contrôle (6 postes).
            // Chaque clé stocke: {status: 'ok'|'anomalie', notes: string|null, photos: array<string>}
            $t->json('categories')->nullable();

            // Photos générales (jusqu'à 3)
            $t->json('photos_generales')->nullable();

            // Note globale libre
            $t->text('notes_general')->nullable();

            // Compteur pré-calculé pour listing rapide
            $t->unsignedInteger('anomalies_count')->default(0);

            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_inspections');
    }
};
