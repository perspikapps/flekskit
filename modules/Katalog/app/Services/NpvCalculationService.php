<?php

namespace Modules\Katalog\Services;

use Illuminate\Support\Collection;
use Carbon\Carbon;

/**
 * NPV Calculation Service
 *
 * @package Modules\Katalog\Services
 * @description Service for calculating Net Present Value weighted averages for ratings and durations
 */
class NpvCalculationService
{
    /**
     * Default discount rate (10% annual)
     *
     * @var float
     */
    protected float $discountRate;
    
    /**
     * Constructor
     *
     * @param float|null $discountRate Optional discount rate override
     */
    public function __construct(?float $discountRate = null)
    {
        $this->discountRate = $discountRate ?? config('katalog.npv_discount_rate', 0.10);
    }
    
    /**
     * Calculate NPV weight for a given timestamp
     *
     * @param Carbon $timestamp
     * @return float
     */
    public function calculateWeight(Carbon $timestamp): float
    {
        $yearsAgo = $timestamp->diffInYears(now(), false);
        
        // weight = 1 / (1 + discountRate) ^ yearsAgo
        return 1 / pow(1 + $this->discountRate, abs($yearsAgo));
    }
    
    /**
     * Calculate NPV-weighted average for ratings
     *
     * @param Collection $ratings Collection of Rating models
     * @return array ['weighted_average' => float, 'total_ratings' => int, 'confidence' => string]
     */
    public function calculateWeightedRating(Collection $ratings): array
    {
        if ($ratings->isEmpty()) {
            return [
                'weighted_average' => 0.0,
                'total_ratings' => 0,
                'confidence' => 'none',
            ];
        }
        
        $weightedSum = 0;
        $weightSum = 0;
        
        foreach ($ratings as $rating) {
            $weight = $this->calculateWeight($rating->created_at);
            $weightedSum += $rating->rating * $weight;
            $weightSum += $weight;
        }
        
        $average = $weightSum > 0 ? $weightedSum / $weightSum : 0;
        
        return [
            'weighted_average' => round($average, 2),
            'total_ratings' => $ratings->count(),
            'confidence' => $this->determineConfidence($ratings->count(), $ratings->max('created_at')),
        ];
    }
    
    /**
     * Calculate NPV-weighted average duration
     *
     * @param Collection $completions Collection of Completion models
     * @return array ['weighted_average' => float, 'total_completions' => int, 'confidence' => string, 'min' => int, 'max' => int]
     */
    public function calculateWeightedDuration(Collection $completions): array
    {
        // Filter only successful completions
        $successfulCompletions = $completions->where('successful', true);
        
        if ($successfulCompletions->isEmpty()) {
            return [
                'weighted_average' => 0,
                'total_completions' => 0,
                'confidence' => 'none',
                'min' => 0,
                'max' => 0,
            ];
        }
        
        $weightedSum = 0;
        $weightSum = 0;
        
        foreach ($successfulCompletions as $completion) {
            $weight = $this->calculateWeight($completion->completed_at ?? $completion->created_at);
            $weightedSum += $completion->duration_minutes * $weight;
            $weightSum += $weight;
        }
        
        $average = $weightSum > 0 ? $weightedSum / $weightSum : 0;
        
        return [
            'weighted_average' => round($average, 0),
            'total_completions' => $successfulCompletions->count(),
            'confidence' => $this->determineConfidence(
                $successfulCompletions->count(),
                $successfulCompletions->max('completed_at')
            ),
            'min' => $successfulCompletions->min('duration_minutes') ?? 0,
            'max' => $successfulCompletions->max('duration_minutes') ?? 0,
        ];
    }
    
    /**
     * Determine confidence level based on sample size and recency
     *
     * @param int $count
     * @param Carbon|null $mostRecent
     * @return string 'high', 'medium', 'low', or 'none'
     */
    protected function determineConfidence(int $count, ?Carbon $mostRecent): string
    {
        if ($count < 5) {
            return 'low';
        }
        
        $monthsSinceRecent = $mostRecent ? $mostRecent->diffInMonths(now()) : 999;
        
        if ($count >= 50 && $monthsSinceRecent <= 6) {
            return 'high';
        }
        
        if ($count >= 10 && $monthsSinceRecent <= 12) {
            return 'medium';
        }
        
        return 'low';
    }
    
    /**
     * Format duration for display
     *
     * @param int $minutes
     * @return string
     */
    public function formatDuration(int $minutes): string
    {
        if ($minutes < 60) {
            return "{$minutes} min";
        }
        
        if ($minutes < 1440) { // Less than a day
            $hours = round($minutes / 60, 1);
            return "{$hours} hours";
        }
        
        if ($minutes < 10080) { // Less than a week
            $days = round($minutes / 1440, 1);
            return "{$days} days";
        }
        
        if ($minutes < 43200) { // Less than a month
            $weeks = round($minutes / 10080, 1);
            return "{$weeks} weeks";
        }
        
        $months = round($minutes / 43200, 1);
        return "{$months} months";
    }
}
