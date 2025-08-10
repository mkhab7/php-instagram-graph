<?php

declare(strict_types=1);

use Mkhab7\InstagramGraph\Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

uses(TestCase::class)->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

expect()->extend('toBeInstagramGraphException', function () {
    return $this->toBeInstanceOf(\Mkhab7\InstagramGraph\Exceptions\InstagramGraphException::class);
});

expect()->extend('toBeValidAccessToken', function () {
    return $this->toBeInstanceOf(\Mkhab7\InstagramGraph\Auth\AccessToken::class)
        ->and($this->value->getToken())->not->toBeEmpty()
        ->and($this->value->getTokenType())->toBe('Bearer');
});

expect()->extend('toBeValidUser', function () {
    return $this->toBeInstanceOf(\Mkhab7\InstagramGraph\Data\User::class)
        ->and($this->value->id)->not->toBeEmpty()
        ->and($this->value->username)->not->toBeEmpty();
});

expect()->extend('toBeValidMedia', function () {
    return $this->toBeInstanceOf(\Mkhab7\InstagramGraph\Data\Media::class)
        ->and($this->value->id)->not->toBeEmpty()
        ->and($this->value->mediaType)->toBeInstanceOf(\Mkhab7\InstagramGraph\Data\MediaType::class);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function mockHttpClient(): Mockery\MockInterface
{
    return Mockery::mock(\Mkhab7\InstagramGraph\Http\HttpClient::class);
}

function mockGuzzleClient(): Mockery\MockInterface
{
    return Mockery::mock(\GuzzleHttp\Client::class);
}

function createAccessToken(
    string $token = 'test_access_token',
    ?int $expiresIn = 3600,
    array $scopes = ['instagram_business_basic']
): \Mkhab7\InstagramGraph\Auth\AccessToken {
    return new \Mkhab7\InstagramGraph\Auth\AccessToken(
        token: $token,
        expiresIn: $expiresIn,
        scopes: $scopes
    );
}

function createUser(
    string $id = '12345',
    string $username = 'testuser',
    \Mkhab7\InstagramGraph\Data\AccountType $accountType = \Mkhab7\InstagramGraph\Data\AccountType::BUSINESS
): \Mkhab7\InstagramGraph\Data\User {
    return new \Mkhab7\InstagramGraph\Data\User(
        id: $id,
        username: $username,
        accountType: $accountType,
        name: 'Test User',
        followersCount: 1000,
        followsCount: 500,
        mediaCount: 100
    );
}

function createMedia(
    string $id = '12345_67890',
    \Mkhab7\InstagramGraph\Data\MediaType $mediaType = \Mkhab7\InstagramGraph\Data\MediaType::IMAGE
): \Mkhab7\InstagramGraph\Data\Media {
    return new \Mkhab7\InstagramGraph\Data\Media(
        id: $id,
        mediaType: $mediaType,
        caption: 'Test caption',
        mediaUrl: 'https://example.com/image.jpg',
        permalink: 'https://instagram.com/p/test',
        timestamp: \Carbon\Carbon::now(),
        username: 'testuser',
        likesCount: 100,
        commentsCount: 10
    );
}

function mockApiResponse(array $data = [], int $statusCode = 200): \Psr\Http\Message\ResponseInterface
{
    $response = Mockery::mock(\Psr\Http\Message\ResponseInterface::class);
    $stream = Mockery::mock(\Psr\Http\Message\StreamInterface::class);

    $stream->shouldReceive('getContents')
        ->andReturn(json_encode($data));

    $response->shouldReceive('getBody')
        ->andReturn($stream);

    $response->shouldReceive('getStatusCode')
        ->andReturn($statusCode);

    return $response;
}

function sampleUserData(): array
{
    return [
        'id'                  => '12345',
        'username'            => 'testuser',
        'account_type'        => 'BUSINESS',
        'name'                => 'Test User',
        'biography'           => 'Test biography',
        'website'             => 'https://example.com',
        'profile_picture_url' => 'https://example.com/profile.jpg',
        'followers_count'     => 1000,
        'follows_count'       => 500,
        'media_count'         => 100,
    ];
}

function sampleMediaData(): array
{
    return [
        'id'             => '12345_67890',
        'media_type'     => 'IMAGE',
        'caption'        => 'Test caption #test',
        'media_url'      => 'https://example.com/image.jpg',
        'permalink'      => 'https://instagram.com/p/test',
        'thumbnail_url'  => 'https://example.com/thumb.jpg',
        'timestamp'      => '2024-01-15T10:30:00+0000',
        'username'       => 'testuser',
        'like_count'     => 100,
        'comments_count' => 10,
    ];
}

function sampleCommentData(): array
{
    return [
        'id'         => '12345',
        'text'       => 'Great post!',
        'timestamp'  => '2024-01-15T10:30:00+0000',
        'username'   => 'commenter',
        'like_count' => 5,
        'user'       => [
            'id'       => '67890',
            'username' => 'commenter',
        ],
    ];
}

function sampleInsightsData(): array
{
    return [
        'data' => [
            [
                'name'   => 'impressions',
                'period' => 'day',
                'values' => [
                    [
                        'value'    => 1000,
                        'end_time' => '2024-01-15T08:00:00+0000',
                    ],
                ],
                'title'       => 'Impressions',
                'description' => 'Total number of times the media object has been seen',
            ],
        ],
    ];
}

function sampleWebhookData(): array
{
    return [
        'object' => 'instagram',
        'entry'  => [
            [
                'id'        => '12345',
                'time'      => 1642234567,
                'messaging' => [
                    [
                        'sender'    => ['id' => '67890'],
                        'recipient' => ['id' => '12345'],
                        'timestamp' => 1642234567,
                        'message'   => [
                            'mid'  => 'm_test_message_id',
                            'text' => 'Hello World',
                        ],
                    ],
                ],
            ],
        ],
    ];
}
