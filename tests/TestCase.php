<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Tests;

use Mkhab7\InstagramGraph\Auth\AccessToken;
use Mkhab7\InstagramGraph\Http\HttpClient;
use Mkhab7\InstagramGraph\InstagramGraph;
use Mockery;
use PHPUnit\Framework\TestCase as BaseTestCase;
use Psr\Log\NullLogger;

/**
 * Base test case for Instagram Graph API SDK tests.
 */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mockery::getConfiguration()->allowMockingNonExistentMethods(false);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Create a mock Instagram Graph client.
     */
    protected function createMockInstagramGraph(): InstagramGraph
    {
        return new InstagramGraph(
            appId: 'test_app_id',
            appSecret: 'test_app_secret',
            redirectUri: 'https://example.com/callback',
            accessToken: $this->createTestAccessToken(),
            logger: new NullLogger()
        );
    }

    /**
     * Create a test access token.
     */
    protected function createTestAccessToken(
        string $token = 'test_access_token',
        ?int $expiresIn = 3600,
        array $scopes = ['instagram_business_basic']
    ): AccessToken {
        return new AccessToken(
            token: $token,
            expiresIn: $expiresIn,
            scopes: $scopes,
            userId: 'test_user_id'
        );
    }

    /**
     * Create a mock HTTP client.
     */
    protected function createMockHttpClient(): Mockery\MockInterface
    {
        return Mockery::mock(HttpClient::class);
    }

    /**
     * Assert that an array has the expected structure.
     */
    protected function assertArrayStructure(array $expected, array $actual): void
    {
        foreach ($expected as $key => $value) {
            if (is_array($value)) {
                $this->assertIsArray($actual[$key] ?? null, "Key {$key} should be an array");
                $this->assertArrayStructure($value, $actual[$key]);
            } else {
                $this->assertArrayHasKey($key, $actual, "Array should have key {$key}");

                if ($value !== null) {
                    $this->assertEquals($value, $actual[$key], "Key {$key} should have value {$value}");
                }
            }
        }
    }

    /**
     * Assert that a response has pagination structure.
     */
    protected function assertHasPagination(array $response): void
    {
        $this->assertArrayHasKey('data', $response);
        $this->assertIsArray($response['data']);

        if (isset($response['paging'])) {
            $this->assertIsArray($response['paging']);

            if (isset($response['paging']['cursors'])) {
                $this->assertIsArray($response['paging']['cursors']);
            }
        }
    }

    /**
     * Assert that an exception has the expected properties.
     */
    protected function assertExceptionProperties(
        \Throwable $exception,
        ?string $expectedMessage = null,
        ?int $expectedCode = null,
        ?string $expectedClass = null
    ): void {
        if ($expectedClass !== null) {
            $this->assertInstanceOf($expectedClass, $exception);
        }

        if ($expectedMessage !== null) {
            $this->assertStringContainsString($expectedMessage, $exception->getMessage());
        }

        if ($expectedCode !== null) {
            $this->assertEquals($expectedCode, $exception->getCode());
        }
    }

    /**
     * Create sample API response data.
     */
    protected function createSampleApiResponse(array $data = [], ?array $paging = null): array
    {
        $response = ['data' => $data];

        if ($paging !== null) {
            $response['paging'] = $paging;
        }

        return $response;
    }

    /**
     * Create sample user data.
     */
    protected function createSampleUserData(array $overrides = []): array
    {
        return array_merge([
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
        ], $overrides);
    }

    /**
     * Create sample media data.
     */
    protected function createSampleMediaData(array $overrides = []): array
    {
        return array_merge([
            'id'             => '12345_67890',
            'media_type'     => 'IMAGE',
            'caption'        => 'Test caption #test @testuser',
            'media_url'      => 'https://example.com/image.jpg',
            'permalink'      => 'https://instagram.com/p/test',
            'thumbnail_url'  => 'https://example.com/thumb.jpg',
            'timestamp'      => '2024-01-15T10:30:00+0000',
            'username'       => 'testuser',
            'like_count'     => 100,
            'comments_count' => 10,
        ], $overrides);
    }

    /**
     * Create sample comment data.
     */
    protected function createSampleCommentData(array $overrides = []): array
    {
        return array_merge([
            'id'         => '12345',
            'text'       => 'Great post!',
            'timestamp'  => '2024-01-15T10:30:00+0000',
            'username'   => 'commenter',
            'like_count' => 5,
            'user'       => [
                'id'       => '67890',
                'username' => 'commenter',
            ],
        ], $overrides);
    }

    /**
     * Create sample insights data.
     */
    protected function createSampleInsightsData(array $overrides = []): array
    {
        return array_merge([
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
        ], $overrides);
    }

    /**
     * Create sample webhook data.
     */
    protected function createSampleWebhookData(array $overrides = []): array
    {
        return array_merge([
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
        ], $overrides);
    }

    /**
     * Mock HTTP response.
     */
    protected function mockHttpResponse(array $data = [], int $statusCode = 200): \Psr\Http\Message\ResponseInterface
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

    /**
     * Assert that a value is a valid timestamp.
     */
    protected function assertValidTimestamp($timestamp): void
    {
        $this->assertIsString($timestamp);
        $this->assertNotFalse(\DateTime::createFromFormat('Y-m-d\TH:i:sP', $timestamp));
    }

    /**
     * Assert that a value is a valid URL.
     */
    protected function assertValidUrl($url): void
    {
        $this->assertIsString($url);
        $this->assertNotFalse(filter_var($url, FILTER_VALIDATE_URL));
    }

    /**
     * Assert that an array contains only specific keys.
     */
    protected function assertArrayContainsOnlyKeys(array $expected, array $actual): void
    {
        $actualKeys = array_keys($actual);
        $unexpectedKeys = array_diff($actualKeys, $expected);

        $this->assertEmpty(
            $unexpectedKeys,
            'Array contains unexpected keys: ' . implode(', ', $unexpectedKeys)
        );
    }

    /**
     * Assert that all items in array are of specific type.
     */
    protected function assertArrayItemsInstanceOf(string $expectedType, array $items): void
    {
        foreach ($items as $index => $item) {
            $this->assertInstanceOf(
                $expectedType,
                $item,
                "Item at index {$index} is not instance of {$expectedType}"
            );
        }
    }
}
