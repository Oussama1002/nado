<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('argus_snapshots')) {
            return;
        }

        Schema::create('argus_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('brand_slug', 80)->index();
            $table->string('model_slug', 120);
            $table->unsignedSmallInteger('year')->nullable()->comment('NULL = all years');
            $table->string('city_slug', 80)->nullable()->comment('NULL = national');
            $table->unsignedInteger('listings_count');
            $table->decimal('price_median', 12, 2)->nullable();
            $table->decimal('price_p25', 12, 2)->nullable();
            $table->decimal('price_p75', 12, 2)->nullable();
            $table->decimal('km_median', 10, 0)->nullable();
            $table->timestamp('snapshot_at')->index();
            $table->timestamps();

            $table->index(
                ['brand_slug', 'model_slug', 'year', 'city_slug', 'snapshot_at'],
                'argus_lookup'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('argus_snapshots');
    }
};
