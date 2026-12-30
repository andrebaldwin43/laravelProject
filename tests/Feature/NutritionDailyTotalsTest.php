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

    public function test_dashboard_highlights_zero_remaining_in_red(): void
    {
        $user = User::factory()->create();

        $user->macro()->create([
            'daily_calories'     => 2000,
            'daily_protein'      => 150,
            'daily_carbohydrate' => 250,
            'daily_fat'          => 70,
        ]);

        Nutrition::create([
            'user_id'  => $user->id,
            'calories' => 1500,
            'fat'      => 80,
        ]);

        $response = $this->withoutVite()->actingAs($user)->get(route('dashboard'));
        $response->assertOk();

        foreach (['calories' => ['500', false], 'fat' => ['0', true]] as $ring => [$remaining, $isRed]) {
            $pattern = '/id="ring-' . $ring . '"(?:(?!id="ring-)[\s\S])*?<div data-value class="([^"]*)">'
                . preg_quote($remaining, '/') . '<\/div>\s*<div data-remaining-label class="([^"]*)">Remaining<\/div>/';
            $this->assertMatchesRegularExpression($pattern, $response->getContent());
            preg_match($pattern, $response->getContent(), $matches);
            $this->assertSame($isRed, str_contains($matches[1], 'text-red-600'));
            $this->assertSame($isRed, str_contains($matches[2], 'text-red-600'));
        }
    }

    public function test_food_nutrition_details_are_shown_in_an_accessible_dialog(): void
    {
        $user = User::factory()->create();

        $this->withoutVite()->actingAs($user)->get(route('dashboard'))
            ->assertDontSee('id="nutrition-data"', false);

        $this->withSession(['nutritionData' => ['calories' => 250, 'protein' => 20]])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                '<dialog id="nutrition-data" open aria-labelledby="nutrition-data-title"',
                '<h2 id="nutrition-data-title"',
                'method="dialog"',
                'aria-label="Close nutrition details"',
                'id="add-nutrition-form"',
                'data-nutrition-error',
                'name="calories" value="250"',
                'name="protein" value="20"',
            ], false);
    }

    public function test_a_user_can_save_a_dish_without_adding_it_to_daily_nutrition(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)->post(route('dishes.store'), [
            'name'         => 'Chicken and rice',
            'calories'     => 300,
            'protein'      => 25,
            'carbohydrate' => 30,
            'user_id'      => $otherUser->id,
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('dishes', [
            'user_id'      => $user->id,
            'name'         => 'Chicken and rice',
            'calories'     => 300,
            'protein'      => 25,
            'carbohydrate' => 30,
            'fat'          => null,
        ]);
        
        $this->assertDatabaseCount('nutrition', 0);
    }

    public function test_dish_form_requires_calories_but_not_optional_nutrients(): void
    {
        $user = User::factory()->create();

        $response = $this->withoutVite()->actingAs($user)->get(route('dishes.create'));
        $response->assertOk()->assertSee('Calories (kcal)')->assertSee('Protein (g)');

        $this->assertMatchesRegularExpression('/<input\s+[^>]*name="calories"[^>]*\brequired\b/s', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<input\s+[^>]*name="protein"[^>]*\brequired\b/s', $response->getContent());
    }

    public function test_dashboard_lists_only_the_current_users_dishes(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $user->dishes()->create(['name' => 'My lunch', 'calories' => 300]);
        $otherUser->dishes()->create(['name' => 'Someone else\'s lunch', 'calories' => 400]);

        $this->withoutVite()->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My lunch')
            ->assertSee('name="dish_id"', false)
            ->assertSee('name="servings"', false)
            ->assertDontSee('Someone else&#039;s lunch', false);
    }

    public function test_adding_a_dish_records_a_scaled_snapshot_in_todays_totals(): void
    {
        $user = User::factory()->create();

        $dish = $user->dishes()->create([
            'name'         => 'Lunch',
            'calories'     => 301,
            'protein'      => 15,
            'carbohydrate' => 20,
            'sodium'       => 120,
        ]);

        $this->actingAs($user)->post(route('dishes.addToDaily'), [
            'dish_id'  => $dish->id,
            'servings' => '1.50',
        ])->assertRedirect(route('dashboard'));

        $this->post(route('dishes.addToDaily'), [
            'dish_id'  => $dish->id,
            'servings' => '0.50',
        ])->assertRedirect(route('dashboard'));

        $dish->update(['calories' => 100]);
        $dish->delete();

        $this->assertDatabaseHas('nutrition', [
            'user_id'      => $user->id,
            'calories'     => 452,
            'protein'      => 23,
            'carbohydrate' => 30,
            'sodium'       => 180,
            'fat'          => null,
        ]);

        $totals = Nutrition::getDailyNutritionForUser($user->id);

        $this->assertSame(603, $totals['calories']);
        $this->assertSame(31, $totals['protein']);
        $this->assertSame(40, $totals['carbohydrate']);
    }

    public function test_a_user_cannot_add_another_users_dish(): void
    {
        $user = User::factory()->create();
        $dish = User::factory()->create()->dishes()->create(['name' => 'Private', 'calories' => 200]);

        $this->actingAs($user)->post(route('dishes.addToDaily'), [
            'dish_id'  => $dish->id,
            'servings' => 1,
        ])->assertNotFound();

        $this->assertDatabaseCount('nutrition', 0);
    }

    public function test_dish_and_serving_inputs_are_validated(): void
    {
        $user = User::factory()->create();
        $dish = $user->dishes()->create(['name' => 'Lunch', 'calories' => 200]);

        $this->actingAs($user)->post(route('dishes.store'), [
            'name'     => '',
            'calories' => -1,
            'protein'  => 1.5,
        ])->assertSessionHasErrors(['name', 'calories', 'protein']);

        foreach (['0', '-1', '0.001', '101'] as $servings) {
            $this->post(route('dishes.addToDaily'), [
                'dish_id'  => $dish->id,
                'servings' => $servings,
            ])->assertSessionHasErrors('servings');
        }

        $this->assertDatabaseCount('dishes', 1);
        $this->assertDatabaseCount('nutrition', 0);
    }

    public function test_guests_cannot_create_or_add_dishes(): void
    {
        $this->get(route('dishes.create'))->assertRedirect(route('login'));
        $this->post(route('dishes.store'))->assertRedirect(route('login'));
        $this->post(route('dishes.addToDaily'))->assertRedirect(route('login'));
    }
}
