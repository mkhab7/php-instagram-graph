# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Initial release of the Instagram Graph API PHP SDK
- Complete OAuth 2.0 authentication flow with token management
- Comprehensive user management service with business discovery
- Full media operations including publishing, insights, and hashtag search
- Comment management with moderation capabilities
- Direct messaging service with rich message types
- Analytics and insights service with detailed metrics
- Webhook management and processing
- Modern PHP 8.4 features: typed properties, enums, attributes, match expressions
- Clean architecture with SOLID principles and dependency injection
- Comprehensive error handling with specific exception types
- Rate limiting detection and retry suggestions
- Full test coverage with Pest PHP
- Rich data transfer objects with strict typing
- HTTP client abstraction with robust error handling
- Detailed documentation and usage examples

### Technical Features
- PHP 8.4+ compatibility with modern language features
- PSR-12 coding standards compliance
- PSR-4 autoloading
- PSR-3 logger interface support
- Guzzle HTTP client for reliable API communication
- Carbon for date/time handling
- Symfony Validator for input validation
- Comprehensive exception hierarchy
- Type-safe DTOs with validation
- Service-oriented architecture
- Mockery for comprehensive testing

### API Coverage
- **Authentication**: OAuth 2.0, token refresh, scope validation
- **Users**: Profile management, insights, business discovery
- **Media**: Publishing, insights, hashtag search, product tagging
- **Comments**: CRUD operations, moderation, engagement analytics
- **Messaging**: Text, media, templates, quick replies, reactions
- **Insights**: User metrics, media analytics, audience data
- **Webhooks**: Subscription management, payload processing, verification

### Developer Experience
- Intuitive fluent API design
- IDE autocompletion support
- Comprehensive documentation
- Rich code examples
- Detailed error messages
- Debug-friendly exception handling
- Easy configuration and setup

## [1.0.0] - 2024-01-15

### Added
- Initial stable release
- Complete Instagram Graph API v21.0 support
- Full documentation and examples
- Comprehensive test suite
- MIT license