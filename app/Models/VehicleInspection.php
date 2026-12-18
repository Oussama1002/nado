<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleInspection extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'annonce_id',
        'admin_id',
        'inspector_name',
        'inspected_at',
        'categories',
        'photos_generales',
        'notes_general',
        'anomalies_count',
    ];

    protected $casts = [
        'inspected_at' => 'datetime',
        'categories' => 'array',
        'photos_generales' => 'array',
    ];

    /**
     * Les 6 postes de contrôle (clé technique → libellé affiché).
     * Utilisé par le formulaire et par l'affichage.
     */
    public const CATEGORIES = [
        'moteur'              => ['label' => 'Moteur',               'icon' => '🔧'],
        'habitacle'           => ['label' => 'Habitacle',            'icon' => '🪑'],
        'tableau_de_bord'     => ['label' => 'Tableau de bord',      'icon' => '🎛️'],
        'vitres_retroviseurs' => ['label' => 'Vitres & Rétroviseurs', 'icon' => '🪟'],
        'phares_feux'         => ['label' => 'Phares & Feux',        'icon' => '💡'],
        'carrosserie'         => ['label' => 'Carrosserie',          'icon' => '🚗'],
    ];

    public function annonce()
    {
        return $this->belongsTo(Annonces::class, 'annonce_id');
    }
}
