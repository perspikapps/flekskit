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

## License

Part of the FleksKit ecosystem.
