<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\Nutrition\NutritionService;
use App\Models\Macro;

class NutritionServiceTest extends TestCase
{
    public function testGetTotalsForUser(): void
    {
        $macroData = new Macro([
            'daily_calories'     => 2000,
            'daily_protein'      => 150,
            'daily_carbohydrate' => 250,
            'daily_fat'          => 70,
        ]);

        $nutritionData = [
            'calories'     => 500,
            'protein'      => 40,
            'carbohydrate' => 60,
            'fat'          => 20,
        ];

        $service = new NutritionService();
        $totals = $service->totalsForUser($macroData, $nutritionData);

        $this->assertSame([
            'goalCalories'      => 2000,
            'proteinGoal'       => 150,
            'carbsGoal'         => 250,
            'fatGoal'           => 70,
            'remainingCalories' => 1500,
            'remainingProtein'  => 110,
            'remainingCarbs'    => 190,
            'remainingFat'      => 50,
        ], $totals);
    }

    // Test to ensure remaining amounts remain at zero and do not go negative when nutrition exceeds macros
    public function testRemainingAmountsDoNotGoBelowZero(): void
    {
        $macroData = new Macro([
            'daily_calories'     => 2000,
            'daily_protein'      => 150,
            'daily_carbohydrate' => 250,
            'daily_fat'          => 70,
        ]);
        $nutritionData = [
            'calories'     => 2100,
            'protein'      => 160,
            'carbohydrate' => 260,
            'fat'          => 80,
        ];

        $totals = (new NutritionService())->totalsForUser($macroData, $nutritionData);

        $this->assertSame(0, $totals['remainingCalories']);
        $this->assertSame(0, $totals['remainingProtein']);
        $this->assertSame(0, $totals['remainingCarbs']);
        $this->assertSame(0, $totals['remainingFat']);
    }
}