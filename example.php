<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use Mkhab7\InstagramGraph\InstagramGraph;
use Mkhab7\InstagramGraph\Auth\AccessToken;
use Mkhab7\InstagramGraph\Data\AccountType;
use Mkhab7\InstagramGraph\Exceptions\InstagramGraphException;

// Example usage of the Instagram Graph API SDK

echo "🚀 Instagram Graph API SDK Example\n";
echo "==================================\n\n";

try {
    // 1. Create client for authentication flow
    echo "1. Setting up authentication...\n";

    $instagram = InstagramGraph::forAuthentication(
        appId: 'your_app_id',
        appSecret: 'your_app_secret',
        redirectUri: 'https://yourapp.com/callback'
    );

    // Generate authorization URL
    $authUrl = $instagram->auth()->getAuthorizationUrl(
        scopes: ['instagram_business_basic', 'instagram_business_manage_messages'],
        state: 'random_state_' . bin2hex(random_bytes(8))
    );

    echo "   Authorization URL: {$authUrl}\n\n";

    // 2. Simulate having an access token (in real app, you'd get this from OAuth flow)
    echo "2. Creating authenticated client...\n";

    $accessToken = AccessToken::longLived(
        token: 'your_long_lived_access_token',
        userId: '12345',
        scopes: ['instagram_business_basic']
    );

    $authenticatedInstagram = InstagramGraph::withAccessToken(
        appId: 'your_app_id',
        appSecret: 'your_app_secret',
        redirectUri: 'https://yourapp.com/callback',
        accessToken: $accessToken
    );

    echo "   ✅ Client authenticated successfully\n";
    echo "   Token expires: " . ($accessToken->isExpired() ? 'Yes' : 'No') . "\n";
    echo "   Token scopes: " . implode(', ', $accessToken->getScopes()) . "\n\n";

    // 3. Example: Get current user (this would fail without real token)
    echo "3. Getting user information...\n";
    echo "   ⚠️  Note: This will fail without a real access token\n\n";

    // In a real scenario with valid token:
    /*
    $user = $authenticatedInstagram->users()->me();

    echo "   Welcome {$user->getDisplayName()}!\n";
    echo "   Account Type: {$user->accountType->getLabel()}\n";
    echo "   Followers: {$user->followersCount}\n";
    echo "   Media Count: {$user->mediaCount}\n";
    echo "   Instagram URL: {$user->getInstagramUrl()}\n\n";

    // 4. Example: Get user's media
    echo "4. Getting user's recent media...\n";

    $mediaResponse = $authenticatedInstagram->users()->getUserMedia(limit: 5);

    foreach ($mediaResponse['data'] as $mediaData) {
        $media = \Mkhab7\InstagramGraph\Data\Media::fromArray($mediaData);

        echo "   📸 Media: {$media->id}\n";
        echo "      Type: {$media->mediaType->getLabel()}\n";
        echo "      Caption: " . substr($media->caption ?? 'No caption', 0, 50) . "...\n";
        echo "      Likes: {$media->likesCount}\n";
        echo "      Comments: {$media->commentsCount}\n";
        echo "      Posted: {$media->timestamp?->format('Y-m-d H:i:s')}\n";
        echo "      ---\n";
    }
    */

    // 5. Example: Available services
    echo "4. Available SDK services:\n";
    echo "   👤 Users: Profile management, insights, business discovery\n";
    echo "   📸 Media: Publishing, insights, hashtag search\n";
    echo "   💬 Comments: CRUD operations, moderation\n";
    echo "   📩 Messaging: Direct messages, templates, quick replies\n";
    echo "   📊 Insights: Analytics, audience data, performance metrics\n";
    echo "   🔔 Webhooks: Event processing, subscription management\n\n";

    // 6. Example: Error handling patterns
    echo "5. Error handling examples:\n";

    try {
        // This will throw a validation exception
        $authenticatedInstagram->users()->getUser('');
    } catch (\Mkhab7\InstagramGraph\Exceptions\ValidationException $e) {
        echo "   ✅ Validation error caught: {$e->getMessage()}\n";
    }

    try {
        // This will throw an authentication exception (invalid token)
        $invalidToken = AccessToken::permanent('invalid_token');
        $invalidClient = InstagramGraph::withAccessToken(
            appId: 'test',
            appSecret: 'test',
            redirectUri: 'https://test.com',
            accessToken: $invalidToken
        );
        // $invalidClient->users()->me(); // This would fail in real usage
        echo "   ✅ Authentication error handling ready\n";
    } catch (InstagramGraphException $e) {
        echo "   ⚠️  Instagram API error: {$e->getMessage()}\n";
    }

    echo "\n";

    // 7. Example: Data objects
    echo "6. Working with data objects:\n";

    $sampleUserData = [
        'id' => '12345',
        'username' => 'example_user',
        'account_type' => 'BUSINESS',
        'name' => 'Example Business',
        'biography' => 'We are an example business on Instagram',
        'website' => 'https://example.com',
        'followers_count' => 5000,
        'follows_count' => 100,
        'media_count' => 250,
    ];

    $user = \Mkhab7\InstagramGraph\Data\User::fromArray($sampleUserData);

    echo "   👤 User: {$user}\n";
    echo "      Display Name: {$user->getDisplayName()}\n";
    echo "      Is Business: " . ($user->isBusiness() ? 'Yes' : 'No') . "\n";
    echo "      Profile Complete: " . ($user->hasCompleteProfile() ? 'Yes' : 'No') . "\n";
    echo "      Instagram URL: {$user->getInstagramUrl()}\n\n";

    // 8. Example: Account types
    echo "7. Account type examples:\n";

    foreach (['PERSONAL', 'BUSINESS', 'MEDIA_CREATOR'] as $type) {
        $accountType = AccountType::from($type);
        echo "   📋 {$type}: {$accountType->getLabel()}\n";
        echo "      Supports business features: " .
             ($accountType->supportsBusinessFeatures() ? 'Yes' : 'No') . "\n";
    }

    echo "\n✅ Example completed successfully!\n";
    echo "\n📚 For more examples, check the README.md file.\n";
    echo "🔗 Documentation: https://github.com/mkhab7/php-instagram-graph\n";

} catch (Exception $e) {
    echo "❌ Error: {$e->getMessage()}\n";
    echo "   File: {$e->getFile()}:{$e->getLine()}\n";
}
