<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nutrition extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'calories',
        'protein',
        'carbohydrate',
        'fat',
        'fiber',
        'sugar',
        'cholesterol',
        'sodium',
        'saturated_fat'
    ];

    protected $table = 'nutrition';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function getDailyNutritionForUser($userId)
    {
        $totals = self::where('user_id', $userId)
            ->whereDate('created_at', now()->toDateString())
            ->selectRaw('
                COUNT(*) as record_count,
                COALESCE(SUM(calories), 0) as calories,
                COALESCE(SUM(protein), 0) as protein,
                COALESCE(SUM(carbohydrate), 0) as carbohydrate,
                COALESCE(SUM(fat), 0) as fat,
                COALESCE(SUM(fiber), 0) as fiber,
                COALESCE(SUM(sugar), 0) as sugar,
                COALESCE(SUM(cholesterol), 0) as cholesterol,
                COALESCE(SUM(sodium), 0) as sodium,
                COALESCE(SUM(saturated_fat), 0) as saturated_fat
            ')
            ->first();

        if ((int) $totals->record_count === 0) {
            return [];
        }

        $totals = $totals->getAttributes();
        unset($totals['record_count']);

        return array_map('intval', $totals);
    }
}