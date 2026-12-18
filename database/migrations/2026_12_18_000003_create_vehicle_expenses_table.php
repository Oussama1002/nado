<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vehicle_expenses')) {
            return;
        }

        Schema::create('vehicle_expenses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('annonce_id')->index();
            $t->unsignedBigInteger('admin_id')->nullable()->index();
            $t->string('label');
            $t->decimal('amount', 10, 2)->default(0);
            $t->date('happened_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_expenses');
    }
};
