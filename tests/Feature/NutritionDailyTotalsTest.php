<?php

namespace Tests\Feature;

use App\Models\Nutrition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NutritionDailyTotalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sums_only_the_users_nutrition_records_for_today(): void
    {
        $user = User::create([
            'name'     => 'Test User',
            'email'    => 'user@example.com',
            'password' => 'password',
        ]);

        $otherUser = User::create([
            'name'     => 'Other User',
            'email'    => 'other@example.com',
            'password' => 'password',
        ]);

        Nutrition::create([
            'user_id'      => $user->id,
            'calories'     => 120,
            'protein'      => 10,
            'carbohydrate' => 15,
        ]);

        Nutrition::create([
            'user_id' => $user->id,
            'calories'     => 80,
            'protein'      => 5,
            'carbohydrate' => 20,
        ]);

        Nutrition::forceCreate([
            'user_id'      => $user->id,
            'calories'     => 500,
            'created_at'   => now()->subDay(),
            'updated_at'   => now()->subDay(),
        ]);

        Nutrition::create([
            'user_id'      => $otherUser->id,
            'calories'     => 900,
        ]);

        $dailyTotals = Nutrition::getDailyNutritionForUser($user->id);

        $this->assertSame(200, $dailyTotals['calories']);
        $this->assertSame(15, $dailyTotals['protein']);
        $this->assertSame(35, $dailyTotals['carbohydrate']);
        $this->assertSame(0, $dailyTotals['fat']);
    }

    public function test_it_returns_an_empty_array_when_the_user_has_no_nutrition_records_today(): void
    {
        $user = User::create([
            'name'     => 'Test User',
            'email'    => 'user@example.com',
            'password' => 'password',
        ]);

        $this->assertSame([], Nutrition::getDailyNutritionForUser($user->id));
    }
}
