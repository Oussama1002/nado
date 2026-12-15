<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal des diffusions sortantes (WhatsApp, Facebook) — pour que l'admin
 * puisse voir qui a reçu quoi, quand, et pourquoi un envoi a échoué. Sans
 * cette table, les échecs partaient uniquement dans `storage/logs/laravel.log`,
 * illisible côté admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_broadcasts')) {
            Schema::create('whatsapp_broadcasts', function (Blueprint $table) {
                $table->id();
                // 'whatsapp' | 'facebook'
                $table->string('channel', 20);
                // 'demande' | 'annonce'
                $table->string('subject_type', 20);
                $table->unsignedBigInteger('subject_id');
                // Destinataire WhatsApp au format +212… (null pour un post FB
                // ou canal sans destinataire individuel).
                $table->string('recipient_phone', 32)->nullable();
                // FK facultative vers pro_whatsapp_recipients.
                $table->unsignedBigInteger('recipient_id')->nullable();
                // Nom du template Meta utilisé, s'il y en a un.
                $table->string('template_name', 120)->nullable();
                // 'sent' | 'failed' | 'skipped'
                $table->string('status', 20);
                // Code HTTP ou code d'erreur Meta/Graph quand disponible.
                $table->string('error_code', 32)->nullable();
                $table->text('error_text')->nullable();
                $table->timestamps();

                $table->index(['subject_type', 'subject_id']);
                $table->index(['channel', 'status']);
                $table->index(['created_at']);
                $table->index(['recipient_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_broadcasts');
    }
};
