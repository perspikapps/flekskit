<?php

namespace Modules\Katalog\Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Katalog\Services\NpvCalculationService;
use Modules\Katalog\Models\Rating;
use Modules\Katalog\Models\Completion;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * NPV Calculation Service Test
 *
 * @package Modules\Katalog\Tests\Unit
 * @description Tests for NPV-weighted calculation service
 */
class NpvCalculationServiceTest extends TestCase
{
    use RefreshDatabase;
    
    protected NpvCalculationService $service;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NpvCalculationService(0.10); // 10% discount rate
    }
    
    /**
     * Test NPV weight calculation for recent data
     */
    public function test_calculates_weight_for_recent_data(): void
    {
        $timestamp = Carbon::now();
        $weight = $this->service->calculateWeight($timestamp);
        
        $this->assertEquals(1.0, $weight);
    }
    
    /**
     * Test NPV weight calculation for old data
     */
    public function test_calculates_weight_for_old_data(): void
    {
        $timestamp = Carbon::now()->subYear();
        $weight = $this->service->calculateWeight($timestamp);
        
        // Weight should be approximately 0.909 for 1 year old data with 10% discount
        $this->assertGreaterThan(0.9, $weight);
        $this->assertLessThan(0.92, $weight);
    }
    
    /**
     * Test weighted rating calculation
     */
    public function test_calculates_weighted_rating(): void
    {
        $ratings = new Collection([
            (object)['rating' => 5, 'created_at' => Carbon::now()],
            (object)['rating' => 4, 'created_at' => Carbon::now()->subDays(30)],
            (object)['rating' => 3, 'created_at' => Carbon::now()->subYear()],
        ]);
        
        $result = $this->service->calculateWeightedRating($ratings);
        
        $this->assertArrayHasKey('weighted_average', $result);
        $this->assertArrayHasKey('total_ratings', $result);
        $this->assertArrayHasKey('confidence', $result);
        $this->assertEquals(3, $result['total_ratings']);
        // Recent ratings should have more weight, so average should be closer to 4-5
        $this->assertGreaterThan(4.0, $result['weighted_average']);
    }
    
    /**
     * Test empty ratings collection
     */
    public function test_handles_empty_ratings(): void
    {
        $ratings = new Collection();
        
        $result = $this->service->calculateWeightedRating($ratings);
        
        $this->assertEquals(0.0, $result['weighted_average']);
        $this->assertEquals(0, $result['total_ratings']);
        $this->assertEquals('none', $result['confidence']);
    }
    
    /**
     * Test weighted duration calculation
     */
    public function test_calculates_weighted_duration(): void
    {
        $completions = new Collection([
            (object)[
                'duration_minutes' => 120, 
                'successful' => true, 
                'completed_at' => Carbon::now()
            ],
            (object)[
                'duration_minutes' => 150, 
                'successful' => true, 
                'completed_at' => Carbon::now()->subDays(30)
            ],
            (object)[
                'duration_minutes' => 200, 
                'successful' => true, 
                'completed_at' => Carbon::now()->subYear()
            ],
        ]);
        
        $result = $this->service->calculateWeightedDuration($completions);
        
        $this->assertArrayHasKey('weighted_average', $result);
        $this->assertArrayHasKey('total_completions', $result);
        $this->assertArrayHasKey('min', $result);
        $this->assertArrayHasKey('max', $result);
        $this->assertEquals(3, $result['total_completions']);
        $this->assertEquals(120, $result['min']);
        $this->assertEquals(200, $result['max']);
        // Recent completions should have more weight
        $this->assertLessThan(160, $result['weighted_average']);
    }
    
    /**
     * Test duration formatting
     */
    public function test_formats_duration_correctly(): void
    {
        $this->assertEquals('30 min', $this->service->formatDuration(30));
        $this->assertEquals('2 hours', $this->service->formatDuration(120));
        $this->assertEquals('1 days', $this->service->formatDuration(1440));
        $this->assertEquals('1 weeks', $this->service->formatDuration(10080));
    }
    
    /**
     * Test filters unsuccessful completions
     */
    public function test_filters_unsuccessful_completions(): void
    {
        $completions = new Collection([
            (object)[
                'duration_minutes' => 120, 
                'successful' => true, 
                'completed_at' => Carbon::now()
            ],
            (object)[
                'duration_minutes' => 999, 
                'successful' => false, 
                'completed_at' => Carbon::now()
            ],
        ]);
        
        $result = $this->service->calculateWeightedDuration($completions);
        
        // Should only count the successful completion
        $this->assertEquals(1, $result['total_completions']);
        $this->assertEquals(120, $result['weighted_average']);
    }
}
