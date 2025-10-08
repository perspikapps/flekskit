# Katalog Module

**Katalog** is a comprehensive e-learning style catalogue module for browsing and managing tasks and programs with community-validated performance metrics and rankings.

## Overview

The Katalog module provides a structured catalogue interface that presents committed tasks organized into coherent programs (sessions) with community-validated performance metrics. Users can efficiently discover, navigate, and bookmark proven task sequences similar to exploring an e-learning course catalog.

## Features

### Three-Tier Presentation Hierarchy

1. **Tier 1: Programs (Learning Paths)**
   - Featured prominently at the top of the catalogue
   - Large card format with comprehensive metadata
   - Aggregate quality ratings from all contained tasks
   - NPV-weighted completion time estimates
   - Completion statistics and task counts

2. **Tier 2: High-Convergence Tasks**
   - Tasks with significant link convergence (frequently reused)
   - Medium-sized cards with convergence badges
   - Visual heat indicators showing popularity
   - Sorted by convergence count

3. **Tier 3: All Tasks**
   - Comprehensive listing of all available tasks
   - Compact card format optimized for browsing
   - Full search and filtering capabilities

### Key Capabilities

- **NPV-Weighted Metrics**: All ratings and duration estimates use Net Present Value calculation to weight recent data more heavily than older data
- **Star Rating System**: 5-star rating system with half-star precision
- **Completion Tracking**: Track actual completion times and success rates
- **Bookmark Management**: Save favorite programs and tasks for quick access
- **Search & Filter**: Comprehensive search with multiple filter options
- **Responsive Design**: Mobile-first design that adapts seamlessly to all screen sizes
- **Data Confidence Indicators**: Visual indicators showing reliability of estimates based on sample size and recency

## Database Structure

### Tables

- **`katalog_bookmarks`**: User bookmarks for tasks and programs
- **`katalog_ratings`**: User ratings (1-5 stars) with NPV weighting
- **`katalog_completions`**: Completion time tracking and success rates

### Models

- **`Bookmark`**: Polymorphic relationship to tasks/programs
- **`Rating`**: User ratings with timestamps for NPV calculation
- **`Completion`**: Duration tracking with start/end timestamps

## NPV Calculation

The module implements Net Present Value (NPV) weighting for all metrics:

- **Default Discount Rate**: 10% annual (configurable)
- **Weight Formula**: `weight = 1 / (1 + discountRate) ^ yearsAgo`
- **Application**: Applied to both ratings and completion durations
- **Purpose**: Ensures recent feedback has more influence than older data

Example NPV weights (10% discount rate):
- Today: weight = 1.0
- 1 year ago: weight = 0.909
- 2 years ago: weight = 0.826
- 5 years ago: weight = 0.621

## Configuration

Configuration is available in `config/config.php`:

```php
return [
    // NPV discount rate (default: 10%)
    'npv_discount_rate' => 0.10,
    
    // Convergence threshold for high-convergence tasks
    'high_convergence_threshold' => 10,
    
    // Confidence level thresholds
    'confidence' => [
        'high_sample_size' => 50,
        'medium_sample_size' => 10,
        'minimum_sample_size' => 5,
        'high_recency_months' => 6,
        'medium_recency_months' => 12,
    ],
    
    // Pagination
    'items_per_page' => 24,
];
```

## Installation

1. Enable the module in `modules_statuses.json`:
```json
{
    "Katalog": true
}
```

2. Run migrations:
```bash
php artisan module:migrate Katalog
```

3. (Optional) Seed sample data:
```bash
php artisan module:seed Katalog
```

4. Clear caches:
```bash
php artisan optimize:clear
```

## Usage

### Accessing the Catalogue

Navigate to the Katalog cluster in the Filament admin panel. The main catalogue page displays all three tiers of content with search and filter capabilities.

### Recording Ratings

When a task or program is completed (typically triggered by external modules like Taskadabra), create a rating:

```php
use Modules\Katalog\Models\Rating;

Rating::create([
    'user_id' => $userId,
    'ratable_type' => 'Task', // or 'Program'
    'ratable_id' => $taskId,
    'rating' => 5, // 1-5 stars
    'comment' => 'Excellent task!',
    'context' => 'Part of Development Program',
]);
```

### Recording Completions

Track completion times for NPV-weighted duration calculations:

```php
use Modules\Katalog\Models\Completion;

Completion::create([
    'user_id' => $userId,
    'completable_type' => 'Task',
    'completable_id' => $taskId,
    'duration_minutes' => 120, // 2 hours
    'successful' => true,
    'started_at' => $startTime,
    'completed_at' => now(),
]);
```

### Managing Bookmarks

Create and manage user bookmarks:

```php
use Modules\Katalog\Models\Bookmark;

// Create bookmark
Bookmark::create([
    'user_id' => $userId,
    'bookmarkable_type' => 'Program',
    'bookmarkable_id' => $programId,
]);

// Check if bookmarked
$isBookmarked = Bookmark::where('user_id', $userId)
    ->where('bookmarkable_type', 'Task')
    ->where('bookmarkable_id', $taskId)
    ->exists();
```

### Calculating NPV-Weighted Metrics

Use the NPV Calculation Service:

```php
use Modules\Katalog\Services\NpvCalculationService;
use Modules\Katalog\Models\Rating;

$service = new NpvCalculationService();

// Get ratings for a task
$ratings = Rating::where('ratable_type', 'Task')
    ->where('ratable_id', $taskId)
    ->get();

// Calculate weighted average
$result = $service->calculateWeightedRating($ratings);
// Returns: ['weighted_average' => 4.5, 'total_ratings' => 127, 'confidence' => 'high']
```

## Responsive Design

All UI components are fully responsive and follow mobile-first design principles:

- **Mobile**: Stacked layouts, full-width cards, touch-friendly targets (44x44px minimum)
- **Tablet**: 2-3 column grids, improved spacing
- **Desktop**: 3-5 column grids, optimal reading widths, hover effects

Breakpoints:
- `sm:` 640px
- `md:` 768px
- `lg:` 1024px
- `xl:` 1280px
- `2xl:` 1536px

## Components

### Star Rating Component

Display star ratings with optional count:

```blade
<x-katalog::star-rating 
    :rating="4.5" 
    :total="127" 
    size="md" 
    :showCount="true" 
/>
```

Props:
- `rating` (float): Rating value (0-5)
- `total` (int): Total number of ratings
- `size` ('sm'|'md'|'lg'): Display size
- `showCount` (bool): Show rating count

## Integration with Other Modules

### Reflekt Module (Future Integration)

When the Reflekt module is available, Katalog will:
- Display only tasks with status "selected"
- Exclude candidate tasks from the catalogue
- Pull program data from committed sessions
- Calculate convergence counts based on task linking

### Taskadabra Module

Integration points for task instantiation:
- "Play" button instantiates tasks/programs in Taskadabra
- Completion signals trigger rating prompts
- Duration tracking feeds into NPV calculations

## Data Quality & Confidence

The module provides visual indicators of data quality:

### High Confidence
- Large sample size (50+ completions/ratings)
- Recent data (within 6 months)
- Low variance in measurements

### Medium Confidence
- Moderate sample size (10-49 completions/ratings)
- Data within last year
- Moderate variance

### Low Confidence
- Small sample size (5-9 completions/ratings)
- Older data or high variance
- Visual: outlined badge or muted colors

### Insufficient Data
- Less than 5 samples
- Visual: "Insufficient data" message

## Architecture

### Service Providers

- **`KatalogServiceProvider`**: Main service provider, registers views, config, and routes
- **`EventServiceProvider`**: Event listeners and observers
- **`RouteServiceProvider`**: Route registration and middleware

### Services

- **`NpvCalculationService`**: Calculates NPV-weighted averages for ratings and durations

### Filament Resources

- **`Katalog`**: Filament plugin for module integration
- **`Katalog` (Cluster)**: Groups Katalog resources in Filament navigation
- **`CataloguePage`**: Main catalogue browsing interface

## Future Enhancements

- [ ] Advanced search with synonym matching
- [ ] Filter by verb/action type
- [ ] Hierarchy depth indicators
- [ ] Program detail view with task lists
- [ ] Task detail view with metrics and trends
- [ ] Rating distribution histograms
- [ ] Historical trend visualizations
- [ ] Export catalogue data
- [ ] Bulk bookmark operations
- [ ] Personalized recommendations

## Testing

Run tests for the module:

```bash
php artisan test --filter=Katalog
```

## Contributing

Follow FleksKit coding standards:
- PSR-4 autoloading with proper namespaces
- PHPDoc required for all classes and methods
- Action pattern for business logic
- Responsive UI components (mobile-first)
- Comprehensive test coverage

## License

Part of the FleksKit ecosystem.
