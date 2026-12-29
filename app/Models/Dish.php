<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dish extends Model
{
    public const NUTRIENTS = [
        'calories',
        'protein',
        'carbohydrate',
        'fat',
        'fiber',
        'sugar',
        'cholesterol',
        'sodium',
        'saturated_fat',
    ];

    protected $fillable = ['user_id', 'name', ...self::NUTRIENTS];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
