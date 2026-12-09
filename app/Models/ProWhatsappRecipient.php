<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Numéro WhatsApp d'un professionnel (concessionnaire, mandataire…) qui reçoit
 * les diffusions de nouvelles demandes acheteurs (via template Meta).
 * Géré depuis Admin > Demandes > Pros WhatsApp.
 */
class ProWhatsappRecipient extends Model
{
    protected $table = 'pro_whatsapp_recipients';

    protected $fillable = [
        'name', 'phone', 'city', 'specialty', 'notes',
        'active', 'last_broadcast_at', 'broadcast_count',
    ];

    protected $casts = [
        'active'            => 'boolean',
        'last_broadcast_at' => 'datetime',
        'broadcast_count'   => 'integer',
    ];

    public function scopeActive($q)
    {
        return $q->where('active', true);
    }
}
