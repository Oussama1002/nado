<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Journal d'une diffusion sortante (WhatsApp, Facebook) : qui l'a envoyée,
 * qui l'a reçue, succès / échec et pourquoi. Lecture seule depuis l'admin.
 */
class WhatsappBroadcast extends Model
{
    protected $table = 'whatsapp_broadcasts';

    protected $fillable = [
        'channel', 'subject_type', 'subject_id',
        'recipient_phone', 'recipient_id',
        'template_name', 'status', 'error_code', 'error_text',
    ];

    protected $casts = [
        'subject_id'   => 'integer',
        'recipient_id' => 'integer',
    ];

    public function recipient()
    {
        return $this->belongsTo(ProWhatsappRecipient::class, 'recipient_id');
    }

    /**
     * Journalise un essai de diffusion, best-effort. Ne jette JAMAIS : si la
     * table d'audit crashe pour une raison X, on ne veut pas tuer la diffusion
     * elle-même.
     */
    public static function record(array $data): void
    {
        try {
            static::create($data);
        } catch (\Throwable $e) {
            // Dernier recours : log applicatif.
            \Log::warning('WhatsappBroadcast::record failed: ' . $e->getMessage());
        }
    }
}
