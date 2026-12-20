<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One photo of a cake design; with several, they are the views going around the cake. fit: where the cake sits in
 * this photo as DesignPhotoReader measured it (CakeDesign::DEFAULT_FIT keys), null when it couldn't be read.
 */
class CakeDesignFrame extends Model
{
    protected $fillable = [
        'cake_design_id',
        'image',
        'position',
        'fit',
    ];

    protected $casts = [
        'position' => 'integer',
        'fit' => 'array',
    ];

    /** @return BelongsTo<CakeDesign, $this> */
    public function design(): BelongsTo
    {
        return $this->belongsTo(CakeDesign::class, 'cake_design_id');
    }
}
