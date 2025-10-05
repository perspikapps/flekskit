# Adikt Integration Guide

This guide walks you through integrating Adikt advertisements into your external application.

## Quick Start

### Step 1: Register Your Application

First, register your application to receive an API token and tracker ID:

```bash
curl -X POST https://your-flekskit-app.com/adikt/register \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_SANCTUM_TOKEN" \
  -d '{
    "app_name": "My Awesome App",
    "domain": "myapp.com",
    "tags": ["travel", "technology", "entertainment"]
  }'
```

Response:
```json
{
  "success": true,
  "token": "tok_abc123def456...",
  "tracker_id": "trk_xyz789uvw012...",
  "app_name": "My Awesome App",
  "domain": "myapp.com",
  "tags": ["travel", "technology", "entertainment"]
}
```

**Important**: Save both the `token` and `tracker_id` securely!

### Step 2: Embed Ads in Your Application

#### Option A: Using an iframe (Recommended)

The simplest way to display ads:

```html
<div class="ad-container">
  <iframe 
    src="https://your-flekskit-app.com/adikt/tok_YOUR_TOKEN_HERE"
    width="100%"
    height="250"
    frameborder="0"
    scrolling="no"
    loading="lazy">
  </iframe>
</div>
```

#### Option B: Using JavaScript

For more control over ad loading:

```html
<div id="adikt-ad"></div>

<script>
  fetch('https://your-flekskit-app.com/adikt/tok_YOUR_TOKEN_HERE')
    .then(response => response.text())
    .then(html => {
      document.getElementById('adikt-ad').innerHTML = html;
    })
    .catch(error => {
      console.error('Failed to load ad:', error);
    });
</script>
```

#### Option C: Server-Side Integration

For server-side rendering:

**PHP Example:**
```php
<?php
$token = 'tok_YOUR_TOKEN_HERE';
$adUrl = "https://your-flekskit-app.com/adikt/{$token}";
$adHtml = file_get_contents($adUrl);
echo $adHtml;
?>
```

**Node.js Example:**
```javascript
const axios = require('axios');

async function loadAd(token) {
  try {
    const response = await axios.get(`https://your-flekskit-app.com/adikt/${token}`);
    return response.data;
  } catch (error) {
    console.error('Failed to load ad:', error);
    return '<div>No ad available</div>';
  }
}

// Use in your template
app.get('/page', async (req, res) => {
  const adHtml = await loadAd('tok_YOUR_TOKEN_HERE');
  res.render('page', { ad: adHtml });
});
```

### Step 3: Style Your Ad Container (Optional)

Add custom styling to match your application:

```css
.ad-container {
  max-width: 728px;
  margin: 20px auto;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.ad-container iframe {
  display: block;
  width: 100%;
  border: none;
}
```

### Step 4: Monitor Analytics

Check your ad performance:

```bash
curl -X GET https://your-flekskit-app.com/adikt/track \
  -H "Authorization: Bearer YOUR_SANCTUM_TOKEN"
```

Response:
```json
{
  "success": true,
  "tokens": [
    {
      "id": 1,
      "app_name": "My Awesome App",
      "domain": "myapp.com",
      "tags": ["travel", "technology"],
      "token": "tok_abc123...",
      "tracker_id": "trk_xyz789...",
      "status": "active",
      "created_at": "2025-01-01T00:00:00.000000Z",
      "analytics": {
        "impressions": 5000,
        "clicks": 250,
        "ctr": 5.0
      }
    }
  ]
}
```

## Advanced Integration

### Responsive Ad Sizes

The ads are automatically responsive, but you can adjust the container size:

```html
<!-- Mobile: 320x100 -->
<div class="ad-container" style="max-width: 320px; height: 100px;">
  <iframe src="..." width="100%" height="100"></iframe>
</div>

<!-- Desktop: 728x90 (Leaderboard) -->
<div class="ad-container" style="max-width: 728px; height: 90px;">
  <iframe src="..." width="100%" height="90"></iframe>
</div>

<!-- Large Desktop: 970x250 (Billboard) -->
<div class="ad-container" style="max-width: 970px; height: 250px;">
  <iframe src="..." width="100%" height="250"></iframe>
</div>
```

### Multiple Ad Placements

You can use the same token for multiple ad placements:

```html
<!-- Header Ad -->
<div class="ad-header">
  <iframe src="https://your-flekskit-app.com/adikt/tok_YOUR_TOKEN" width="728" height="90"></iframe>
</div>

<!-- Sidebar Ad -->
<div class="ad-sidebar">
  <iframe src="https://your-flekskit-app.com/adikt/tok_YOUR_TOKEN" width="300" height="250"></iframe>
</div>

<!-- Footer Ad -->
<div class="ad-footer">
  <iframe src="https://your-flekskit-app.com/adikt/tok_YOUR_TOKEN" width="728" height="90"></iframe>
</div>
```

Each impression will be tracked separately.

### Lazy Loading Ads

Improve page performance by lazy-loading ads:

```html
<iframe 
  src="https://your-flekskit-app.com/adikt/tok_YOUR_TOKEN"
  width="100%"
  height="250"
  loading="lazy"
  importance="low">
</iframe>
```

### Token Management

#### Refresh Your Token

If your token is compromised, refresh it:

```bash
curl -X POST https://your-flekskit-app.com/adikt/track/1/refresh \
  -H "Authorization: Bearer YOUR_SANCTUM_TOKEN"
```

Response:
```json
{
  "success": true,
  "token": "tok_NEW_TOKEN_HERE",
  "tracker_id": "trk_NEW_TRACKER_HERE"
}
```

Update your application to use the new credentials.

#### Revoke a Token

Permanently disable a token:

```bash
curl -X POST https://your-flekskit-app.com/adikt/track/1/revoke \
  -H "Authorization: Bearer YOUR_SANCTUM_TOKEN"
```

## Best Practices

### 1. Cache Considerations
- Don't cache ad HTML on your server
- Allow the iframe to make fresh requests
- Ads may change based on availability and rotation

### 2. Privacy
- The ad server collects minimal data (domain, timestamp)
- No personal user data is transmitted
- Click tracking happens via the tracker_id only

### 3. Performance
- Use lazy loading for below-the-fold ads
- Consider async loading for non-critical placements
- Monitor your analytics to optimize ad placement

### 4. Fallbacks
Always provide a fallback if ads fail to load:

```javascript
function loadAdWithFallback(token, containerId) {
  const container = document.getElementById(containerId);
  const iframe = document.createElement('iframe');
  
  iframe.src = `https://your-flekskit-app.com/adikt/${token}`;
  iframe.width = '100%';
  iframe.height = '250';
  
  iframe.onerror = () => {
    container.innerHTML = '<div class="ad-fallback">Advertisement</div>';
  };
  
  container.appendChild(iframe);
}
```

## Troubleshooting

### Ad not displaying
1. Check that your token is valid and active
2. Verify there are published ads with matching tags
3. Ensure the iframe URL is correct
4. Check browser console for errors

### Analytics not updating
1. Verify clicks are being tracked (check network tab)
2. Ensure tracker_id is correctly embedded in ad links
3. Check that the /click endpoint is accessible
4. Wait a few minutes for analytics to update

### Token issues
1. Verify your Sanctum token is valid
2. Check that you're authenticated as the correct user
3. Ensure your team has access to the token
4. Try refreshing the token if compromised

## Support

For issues or questions:
1. Check the main README.md
2. Review your team's ad configuration
3. Contact your FleksKit administrator

## Examples Repository

For more examples and sample implementations, check the `examples/` directory in the main FleksKit repository.
