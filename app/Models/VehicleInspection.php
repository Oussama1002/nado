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
     * Postes de contrôle d'un PV complet (clé technique → libellé + icône).
     * Utilisé par le formulaire et par l'affichage. Toute nouvelle clé peut
     * être ajoutée ici sans migration : les anciens PV manquant la clé
     * tomberont sur le défaut OK/pas de note dans la vue.
     *
     * Les postes sont groupés par thème (mécanique / électrique / carrosserie
     * / habitacle / roulant / documents) pour que l'admin puisse cocher
     * rapidement un véhicule complet lors d'une réception.
     */
    public const CATEGORIES = [
        // Mécanique
        'moteur'           => ['label' => 'Moteur',                 'icon' => '🔧', 'group' => 'Mécanique'],
        'boite_vitesses'   => ['label' => 'Boîte de vitesses',      'icon' => '⚙️', 'group' => 'Mécanique'],
        'embrayage'        => ['label' => 'Embrayage',              'icon' => '🔗', 'group' => 'Mécanique'],
        'transmission'     => ['label' => 'Transmission / Cardans', 'icon' => '🛠️', 'group' => 'Mécanique'],
        'suspension'       => ['label' => 'Suspension',             'icon' => '🪝', 'group' => 'Mécanique'],
        'direction'        => ['label' => 'Direction',              'icon' => '🎯', 'group' => 'Mécanique'],
        'freinage'         => ['label' => 'Freinage',               'icon' => '🛑', 'group' => 'Mécanique'],
        'echappement'      => ['label' => 'Échappement',            'icon' => '💨', 'group' => 'Mécanique'],
        'fluides_niveaux'  => ['label' => 'Fluides & Niveaux',      'icon' => '💧', 'group' => 'Mécanique'],

        // Électrique
        'batterie_demarrage' => ['label' => 'Batterie & Démarrage', 'icon' => '🔋', 'group' => 'Électrique'],
        'electrique'         => ['label' => 'Électrique & Électronique', 'icon' => '⚡', 'group' => 'Électrique'],

        // Carrosserie
        'carrosserie'      => ['label' => 'Carrosserie',            'icon' => '🚗', 'group' => 'Carrosserie'],
        'vitrage'          => ['label' => 'Vitrage',                'icon' => '🪟', 'group' => 'Carrosserie'],
        'phares_feux'      => ['label' => 'Phares & Feux',          'icon' => '💡', 'group' => 'Carrosserie'],
        'retroviseurs'     => ['label' => 'Rétroviseurs',           'icon' => '🔍', 'group' => 'Carrosserie'],

        // Habitacle
        'habitacle'        => ['label' => 'Habitacle & Sellerie',   'icon' => '🪑', 'group' => 'Habitacle'],
        'tableau_de_bord'  => ['label' => 'Tableau de bord',        'icon' => '🎛️', 'group' => 'Habitacle'],
        'climatisation'    => ['label' => 'Climatisation',          'icon' => '❄️', 'group' => 'Habitacle'],

        // Roulant & Essai
        'pneumatiques'     => ['label' => 'Pneumatiques & Jantes',  'icon' => '🛞', 'group' => 'Roulant & Essai'],
        'essai_route'      => ['label' => 'Essai en route',         'icon' => '🛣️', 'group' => 'Roulant & Essai'],

        // Documents
        'documents'        => ['label' => 'Documents du véhicule',  'icon' => '📄', 'group' => 'Documents'],
    ];

    /**
     * Retourne les catégories groupées par thème pour l'affichage.
     * Préserve l'ordre de déclaration.
     *
     * @return array<string, array<string, array{label:string,icon:string,group:string}>>
     */
    public static function categoriesByGroup(): array
    {
        $out = [];
        foreach (self::CATEGORIES as $key => $meta) {
            $g = $meta['group'] ?? 'Autres';
            $out[$g][$key] = $meta;
        }
        return $out;
    }

    public function annonce()
    {
        return $this->belongsTo(Annonces::class, 'annonce_id');
    }
}
