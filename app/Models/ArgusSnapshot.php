<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArgusSnapshot extends Model
{
    protected $fillable = [
        'brand_slug', 'model_slug', 'year', 'city_slug',
        'listings_count', 'price_median', 'price_p25', 'price_p75',
        'km_median', 'snapshot_at',
    ];

    protected $casts = [
        'year'           => 'integer',
        'listings_count' => 'integer',
        'price_median'   => 'float',
        'price_p25'      => 'float',
        'price_p75'      => 'float',
        'km_median'      => 'float',
        'snapshot_at'    => 'datetime',
    ];
}
