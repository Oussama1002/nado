<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleExpense extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'annonce_id',
        'admin_id',
        'label',
        'amount',
        'happened_at',
        'notes',
    ];

    protected $casts = [
        'happened_at' => 'date',
        'amount' => 'decimal:2',
    ];

    public function annonce()
    {
        return $this->belongsTo(Annonces::class, 'annonce_id');
    }
}
