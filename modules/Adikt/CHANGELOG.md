# Changelog

All notable changes to the Adikt module will be documented in this file.

## [1.0.0] - 2025-01-05

### Added
- Initial release of Adikt advertisement management module
- Complete database schema with 4 tables (ads, tokens, impressions, clicks)
- Business logic with 6 actions following the Action Pattern:
  - RegisterToken: Register external apps and issue tokens
  - ServeAd: Weighted random ad selection algorithm
  - TrackImpression: Log ad impressions
  - TrackClick: Track ad clicks
  - RefreshToken: Regenerate token credentials
  - RevokeToken: Deactivate tokens
- RESTful API endpoints:
  - POST /adikt/register - Register app token
  - GET /adikt/{token} - Serve ad HTML
  - GET /adikt/click - Track clicks
  - GET /adikt/track - View analytics
  - POST /adikt/track/{id}/refresh - Refresh token
  - POST /adikt/track/{id}/revoke - Revoke token
- Filament admin panel integration:
  - AdResource with full CRUD operations
  - TokenResource with token management
  - Analytics display with impressions, clicks, and CTR
- Authorization and security:
  - Team-scoped policies for Ads and Tokens
  - Token-based authentication for external apps
  - Secure token and tracker ID generation
- Tracking and analytics:
  - Impression tracking with domain and timestamp
  - Click tracking with tracker ID
  - CTR (Click-Through Rate) calculation
  - Analytics aggregation per token
- Automation:
  - ArchiveExpiredAdsCommand for automatic ad archiving
  - Scheduled task support
- Testing:
  - Feature tests for RegisterToken action
  - Feature tests for ServeAd action
  - Feature tests for TrackImpression action
- Documentation:
  - Comprehensive README with usage examples
  - Detailed INTEGRATION guide for external apps
  - HTML integration example
  - API reference and troubleshooting guide
- Configuration:
  - Customizable ad statuses
  - Customizable token statuses
  - Default tags for targeting
  - Ad selection algorithm parameters
- Database seeder with sample data

### Technical Details
- Built on Laravel 11 + Filament 3
- Team-scoped multi-tenancy support
- Weighted ad selection favoring newer and low-impression ads
- Responsive ad delivery with minimal HTML
- SEO-friendly with noindex meta tag for ad pages
- Database indexes for optimal query performance

### Security
- All authentication enforced via Sanctum
- Team isolation at database level
- Policies enforce ownership checks
- Tokens are revocable and refreshable
- No personal user data in tracking

### Performance
- Efficient impression and click tracking
- Indexed database queries
- Lazy loading support for ads
- Minimal HTTP overhead for ad serving
