# Adikt - Advertisement Management Module

Adikt is a comprehensive advertisement management and tracking module for FleksKit that enables teams to create, distribute, and monitor advertisements with controlled registration and token-based access.

## Features

### 1. Ad Management
- Create and manage advertisements with:
  - Responsive banner images (web and mobile)
  - External links
  - Optional descriptions
  - Metadata: start/end dates, tags, status
  - Team-scoped visibility
- Ad statuses: draft, published, archived
- Automatic archiving when expired

### 2. Role-Based Access
- **Ad Admins**: Full CRUD operations for team ads, access to all endpoints
- **Ad Users**: Can register tokens and track their own analytics

### 3. Core Endpoints

#### `/register` (POST)
Register an external app to receive ads.

**Request:**
```json
{
  "app_name": "TripNow",
  "domain": "tripnow.com",
  "tags": ["travel", "winter"]
}
```

**Response:**
```json
{
  "success": true,
  "token": "tok_abc123...",
  "tracker_id": "trk_xyz789...",
  "app_name": "TripNow",
  "domain": "tripnow.com",
  "tags": ["travel", "winter"]
}
```

#### `/{token}` (GET)
Serves minimalist HTML ad content for embedding in iframe/div.
- Not indexed by robots
- Returns banner and link with embedded tracker ID
- Selects random ad matching tags, published, and within active date range
- Weighted toward newer and low-impression ads

**Example:**
```html
<iframe src="https://yourapp.com/adikt/tok_abc123..." width="100%" height="250"></iframe>
```

#### `/track` (GET)
View and manage tokens with analytics.

**Response:**
```json
{
  "success": true,
  "tokens": [
    {
      "id": 1,
      "app_name": "TripNow",
      "domain": "tripnow.com",
      "tags": ["travel"],
      "token": "tok_abc123...",
      "tracker_id": "trk_xyz789...",
      "status": "active",
      "analytics": {
        "impressions": 1500,
        "clicks": 75,
        "ctr": 5.0
      }
    }
  ]
}
```

#### `/track/{id}/refresh` (POST)
Refresh token and tracker ID for an existing registration.

#### `/track/{id}/revoke` (POST)
Revoke an active token.

#### `/click` (GET)
Track ad clicks via tracker ID. Redirects to the ad's target URL.

**Parameters:**
- `t`: tracker_id
- `url`: target URL

### 4. Analytics & Tracking
- Tracks impressions (views) with domain, datetime, and token
- Tracks clicks via tracker ID
- Calculates click-through rate (CTR)
- Token status: active, expired, revoked

## Installation

1. The module is already created in `modules/Adikt/`
2. Enable the module:
```bash
php artisan module:enable Adikt
```

3. Run migrations:
```bash
php artisan module:migrate Adikt
```

4. (Optional) Seed sample data:
```bash
php artisan module:seed Adikt
```

## Usage

### Admin Panel (Filament)
Access the Adikt cluster in the Filament admin panel at `/app/adikt`:
- **Ads**: Manage all advertisements (CRUD)
- **Tokens**: View and manage API tokens

### API Integration
1. Register your app to get a token:
```bash
curl -X POST https://yourapp.com/adikt/register \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -d '{
    "app_name": "My App",
    "domain": "myapp.com",
    "tags": ["travel", "technology"]
  }'
```

2. Embed the ad in your app:
```html
<iframe 
  src="https://yourapp.com/adikt/tok_YOUR_TOKEN" 
  width="100%" 
  height="250"
  frameborder="0">
</iframe>
```

3. Track your analytics:
```bash
curl https://yourapp.com/adikt/track \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN"
```

## Configuration

Edit `config/adikt.php` to customize:
- Default ad statuses
- Token statuses
- Default tags
- Ad selection algorithm parameters

## Database Structure

### Tables
- `adikt_ads`: Advertisement entities
- `adikt_tokens`: API tokens for external apps
- `adikt_impressions`: Ad impression tracking
- `adikt_clicks`: Click tracking

### Relationships
- Ads belong to teams
- Tokens belong to teams and users
- Impressions link tokens and ads
- Clicks track via tracker_id

## Security
- All tokens are securely generated and revocable
- Role-based access enforced at endpoint level
- Team-scoped data isolation
- Click tracking via separate tracker ID

## Example Flow

1. **Admin** creates ad "Holiday Offer" with tags `[travel, winter]` and status `published`
2. **External app** "TripNow" registers for tags `[travel]` → receives `tok_travel001` and `trk_tripnowA`
3. "TripNow" embeds iframe with token: `/adikt/tok_travel001`
4. System selects eligible ad, logs impression, displays ad
5. User clicks ad → system tracks click via `trk_tripnowA`
6. "TripNow" visits `/track` to view impressions, clicks, and CTR
7. **Admin** accesses `/track` to manage all team tokens

## Artisan Commands

### Archive Expired Ads
Automatically archive advertisements that have passed their end date:

```bash
php artisan adikt:archive-expired
```

You can schedule this command to run automatically by adding it to your `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    $schedule->command('adikt:archive-expired')->daily();
}
```

## API Reference

### Authentication
All authenticated endpoints require a Bearer token:
```
Authorization: Bearer YOUR_SANCTUM_TOKEN
```

### Endpoints

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `/adikt/register` | POST | ✓ | Register a new app token |
| `/adikt/{token}` | GET | - | Serve ad HTML (public) |
| `/adikt/click` | GET | - | Track click and redirect |
| `/adikt/track` | GET | ✓ | View token analytics |
| `/adikt/track/{id}/refresh` | POST | ✓ | Refresh token credentials |
| `/adikt/track/{id}/revoke` | POST | ✓ | Revoke a token |

## Performance Considerations

- Impressions and clicks are logged to separate tables for efficient querying
- Ad selection uses weighted random algorithm to balance impressions
- Database indexes on key fields for optimal query performance
- Team-scoped queries prevent cross-team data access

## Troubleshooting

### No ads are being served
- Check that ads have status "published"
- Verify start_date is in the past (or null)
- Verify end_date is in the future (or null)
- Ensure ads have matching tags with the token
- Confirm ads belong to the same team as the token

### Clicks not being tracked
- Verify tracker_id is correctly passed in the URL
- Check that the /click endpoint is accessible
- Ensure the Click model is recording entries

## License

Part of the FleksKit ecosystem.
