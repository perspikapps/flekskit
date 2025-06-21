<!-- @format -->

# Changelog

All notable changes to `laravel-github-app` will be documented in this file.

## 0.2.0 - 2025-06-20

- Added new `/github/event` endpoint for GitHub webhook events
- Added webhook secret storage in installation model
- Added specific event classes for different webhook event types (PushEvent, PullRequestEvent, etc.)
- Added EventHandlerService for dispatching typed events
- Added new methods to GithubApp facade for managing installation webhook secrets
- Added comprehensive webhook documentation

## 0.1.1 - 2025-06-16

- Added webhook handling and controller
- Added GitHubWebhookReceived event
- Added comprehensive documentation and sample implementation
- Added test suite

## 0.1.0 - 2025-06-16

- Initial release
- Basic GitHub App registration and installation model
- Support for OAuth flow
- Support for tenant metadata
