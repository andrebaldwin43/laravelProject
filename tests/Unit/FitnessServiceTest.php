<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\Fitness\FitnessService;
use App\Models\Fitness;

class FitnessServiceTest extends TestCase   
{
    public function testGetFitnessMetrics(): void
    {
        $fitnessData = new Fitness([
            'sex'            => 'male',
            'current_weight' => 180,
            'height_ft'      => 5,
            'height_in'      => 10,
            'age'            => 30,
            'fitness_level'  => 1.2
        ]);

        $service = new FitnessService();
        $metrics = $service->getFitnessMetrics($fitnessData);

        $this->assertEqualsWithDelta(25.82, $metrics['bmi'], 0.01);
        $this->assertEqualsWithDelta(21.60, $metrics['bodyFat'], 0.01);
        $this->assertEquals(2139, $metrics['dailyCalories']);
        $this->assertEquals(1889, $metrics['mildCut']);
        $this->assertEquals(1639, $metrics['cut']);
        $this->assertEquals(1389, $metrics['aggressiveCut']);
        $this->assertEquals(2389, $metrics['mildBulk']);
        $this->assertEquals(2639, $metrics['bulk']);
    }
}