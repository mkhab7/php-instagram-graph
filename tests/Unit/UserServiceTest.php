<?php

declare(strict_types=1);

use Mkhab7\InstagramGraph\Data\AccountType;
use Mkhab7\InstagramGraph\Data\User;
use Mkhab7\InstagramGraph\Exceptions\InstagramGraphException;
use Mkhab7\InstagramGraph\Exceptions\ValidationException;
use Mkhab7\InstagramGraph\Services\UserService;

beforeEach(function () {
    $this->httpClient = mockHttpClient();
    $this->userService = new UserService($this->httpClient);
});

describe('UserService', function () {
    describe('me()', function () {
        it('returns current user information with default fields', function () {
            $userData = sampleUserData();

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me', [
                    'fields' => 'id,username,account_type,name,biography,website,profile_picture_url,followers_count,follows_count,media_count',
                ])
                ->andReturn($userData);

            $user = $this->userService->me();

            expect($user)->toBeValidUser()
                ->and($user->id)->toBe('12345')
                ->and($user->username)->toBe('testuser')
                ->and($user->accountType)->toBe(AccountType::BUSINESS)
                ->and($user->name)->toBe('Test User')
                ->and($user->followersCount)->toBe(1000);
        });

        it('returns current user information with custom fields', function () {
            $userData = ['id' => '12345', 'username' => 'testuser', 'account_type' => 'BUSINESS'];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me', [
                    'fields' => 'id,username,account_type',
                ])
                ->andReturn($userData);

            $user = $this->userService->me(['id', 'username', 'account_type']);

            expect($user)->toBeValidUser()
                ->and($user->id)->toBe('12345')
                ->and($user->username)->toBe('testuser')
                ->and($user->accountType)->toBe(AccountType::BUSINESS);
        });
    });

    describe('getUser()', function () {
        it('returns user by ID with default fields', function () {
            $userData = sampleUserData();

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('12345', [
                    'fields' => 'id,username,account_type,name,biography,website,profile_picture_url,followers_count,follows_count,media_count',
                ])
                ->andReturn($userData);

            $user = $this->userService->getUser('12345');

            expect($user)->toBeValidUser()
                ->and($user->id)->toBe('12345')
                ->and($user->username)->toBe('testuser');
        });

        it('throws validation exception for empty user ID', function () {
            expect(fn () => $this->userService->getUser(''))
                ->toThrow(ValidationException::class, 'User ID cannot be empty');
        });

        it('throws validation exception for invalid user ID format', function () {
            expect(fn () => $this->userService->getUser('invalid_id'))
                ->toThrow(ValidationException::class, 'User ID must be numeric');
        });

        it('returns user with custom fields', function () {
            $userData = ['id' => '12345', 'username' => 'testuser', 'account_type' => 'PERSONAL'];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('12345', [
                    'fields' => 'id,username,account_type',
                ])
                ->andReturn($userData);

            $user = $this->userService->getUser('12345', ['id', 'username', 'account_type']);

            expect($user->accountType)->toBe(AccountType::PERSONAL);
        });
    });

    describe('getUserMedia()', function () {
        it('returns current user media with default parameters', function () {
            $mediaResponse = [
                'data'   => [sampleMediaData()],
                'paging' => ['next' => 'next_cursor'],
            ];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/media', [
                    'fields' => 'id,media_type,caption,media_url,permalink,thumbnail_url,timestamp,username',
                ])
                ->andReturn($mediaResponse);

            $result = $this->userService->getUserMedia();

            expect($result)->toHaveKey('data')
                ->and($result['data'])->toBeArray()
                ->and($result)->toHaveKey('paging');
        });

        it('returns specific user media with custom parameters', function () {
            $mediaResponse = ['data' => [sampleMediaData()]];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('67890/media', [
                    'fields' => 'id,media_type',
                    'limit'  => 10,
                    'before' => 'before_cursor',
                ])
                ->andReturn($mediaResponse);

            $result = $this->userService->getUserMedia(
                userId: '67890',
                fields: ['id', 'media_type'],
                limit: 10,
                before: 'before_cursor'
            );

            expect($result)->toHaveKey('data');
        });

        it('limits the maximum items per request', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/media', Mockery::on(function ($params) {
                    return $params['limit'] === 100;
                }))
                ->andReturn(['data' => []]);

            $this->userService->getUserMedia(limit: 150);
        });

        it('enforces minimum limit', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/media', Mockery::on(function ($params) {
                    return $params['limit'] === 1;
                }))
                ->andReturn(['data' => []]);

            $this->userService->getUserMedia(limit: 0);
        });
    });

    describe('getBusinessDiscovery()', function () {
        it('returns business discovery data for username', function () {
            $discoveryData = sampleUserData();

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me', [
                    'fields' => 'business_discovery.username(testuser){id,username,name,biography,website,profile_picture_url,followers_count,follows_count,media_count}',
                ])
                ->andReturn(['business_discovery' => $discoveryData]);

            $result = $this->userService->getBusinessDiscovery('testuser');

            expect($result)->toBe($discoveryData);
        });

        it('returns business discovery data with custom fields', function () {
            $discoveryData = ['id' => '12345', 'username' => 'testuser'];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me', [
                    'fields' => 'business_discovery.username(testuser){id,username}',
                ])
                ->andReturn(['business_discovery' => $discoveryData]);

            $result = $this->userService->getBusinessDiscovery('testuser', ['id', 'username']);

            expect($result)->toBe($discoveryData);
        });

        it('returns empty array when business_discovery is not in response', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->andReturn([]);

            $result = $this->userService->getBusinessDiscovery('testuser');

            expect($result)->toBe([]);
        });
    });

    describe('getUserStories()', function () {
        it('returns current user stories with default fields', function () {
            $storiesData = [
                'data' => [
                    [
                        'id'         => 'story_123',
                        'media_type' => 'IMAGE',
                        'media_url'  => 'https://example.com/story.jpg',
                        'timestamp'  => '2024-01-15T10:30:00+0000',
                    ],
                ],
            ];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/stories', [
                    'fields' => 'id,media_type,media_url,timestamp',
                ])
                ->andReturn($storiesData);

            $result = $this->userService->getUserStories();

            expect($result)->toHaveKey('data')
                ->and($result['data'])->toBeArray()
                ->and($result['data'][0])->toHaveKey('id');
        });

        it('returns specific user stories', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('67890/stories', Mockery::any())
                ->andReturn(['data' => []]);

            $this->userService->getUserStories('67890');
        });
    });

    describe('getTaggedMedia()', function () {
        it('returns current user tagged media', function () {
            $taggedData = ['data' => [sampleMediaData()]];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/tags', [
                    'fields' => 'id,media_type,caption,media_url,permalink,timestamp,username',
                ])
                ->andReturn($taggedData);

            $result = $this->userService->getTaggedMedia();

            expect($result)->toHaveKey('data');
        });

        it('returns specific user tagged media with limit', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('67890/tags', Mockery::on(function ($params) {
                    return $params['limit'] === 50;
                }))
                ->andReturn(['data' => []]);

            $this->userService->getTaggedMedia('67890', limit: 50);
        });
    });

    describe('getAccountInsights()', function () {
        it('returns account insights with default parameters', function () {
            $insightsData = sampleInsightsData();

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/insights', [
                    'metric' => 'impressions,reach,profile_views',
                    'period' => 'day',
                ])
                ->andReturn($insightsData);

            $result = $this->userService->getAccountInsights();

            expect($result)->toHaveKey('data')
                ->and($result['data'])->toBeArray();
        });

        it('returns account insights with custom parameters', function () {
            $since = new DateTime('2024-01-01');
            $until = new DateTime('2024-01-31');

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/insights', [
                    'metric' => 'reach,impressions',
                    'period' => 'week',
                    'since'  => '2024-01-01',
                    'until'  => '2024-01-31',
                ])
                ->andReturn(sampleInsightsData());

            $result = $this->userService->getAccountInsights(
                metric: 'reach,impressions',
                period: 'week',
                since: $since,
                until: $until
            );

            expect($result)->toHaveKey('data');
        });

        it('returns insights for specific user', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('67890/insights', Mockery::any())
                ->andReturn(sampleInsightsData());

            $this->userService->getAccountInsights(userId: '67890');
        });
    });

    describe('getAudienceInsights()', function () {
        it('returns audience insights with default parameters', function () {
            $audienceData = [
                'data' => [
                    [
                        'name'   => 'audience_gender_age',
                        'period' => 'lifetime',
                        'values' => [
                            [
                                'value' => [
                                    'F.25-34' => 250,
                                    'M.25-34' => 150,
                                ],
                            ],
                        ],
                    ],
                ],
            ];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/insights', [
                    'metric' => 'audience_gender_age,audience_locale,audience_country',
                    'period' => 'lifetime',
                ])
                ->andReturn($audienceData);

            $result = $this->userService->getAudienceInsights();

            expect($result)->toHaveKey('data')
                ->and($result['data'])->toBeArray();
        });
    });

    describe('userExists()', function () {
        it('returns true when user exists', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('12345', ['fields' => 'id'])
                ->andReturn(['id' => '12345']);

            $result = $this->userService->userExists('12345');

            expect($result)->toBeTrue();
        });

        it('returns false when user does not exist', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('12345', ['fields' => 'id'])
                ->andThrow(new InstagramGraphException('User not found'));

            $result = $this->userService->userExists('12345');

            expect($result)->toBeFalse();
        });
    });

    describe('getContentPublishingLimit()', function () {
        it('returns content publishing limit for current user', function () {
            $limitData = [
                'quota_usage' => 5,
                'config'      => [
                    'quota_total'    => 25,
                    'quota_duration' => 86400,
                ],
            ];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/content_publishing_limit', [
                    'fields' => 'quota_usage,config',
                ])
                ->andReturn($limitData);

            $result = $this->userService->getContentPublishingLimit();

            expect($result)->toHaveKey('quota_usage')
                ->and($result)->toHaveKey('config')
                ->and($result['quota_usage'])->toBe(5);
        });

        it('returns content publishing limit for specific user', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('67890/content_publishing_limit', [
                    'fields' => 'quota_usage,config',
                ])
                ->andReturn(['quota_usage' => 10]);

            $this->userService->getContentPublishingLimit('67890');
        });
    });

    describe('getRecentlySearchedHashtags()', function () {
        it('returns recently searched hashtags', function () {
            $hashtagData = [
                'data' => [
                    ['id' => '123', 'name' => 'travel'],
                    ['id' => '456', 'name' => 'food'],
                ],
            ];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/recently_searched_hashtags', [])
                ->andReturn($hashtagData);

            $result = $this->userService->getRecentlySearchedHashtags();

            expect($result)->toHaveKey('data')
                ->and($result['data'])->toBeArray();
        });

        it('returns recently searched hashtags with limit', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/recently_searched_hashtags', ['limit' => 10])
                ->andReturn(['data' => []]);

            $this->userService->getRecentlySearchedHashtags(10);
        });

        it('enforces maximum limit for recently searched hashtags', function () {
            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/recently_searched_hashtags', Mockery::on(function ($params) {
                    return $params['limit'] === 30;
                }))
                ->andReturn(['data' => []]);

            $this->userService->getRecentlySearchedHashtags(50);
        });
    });

    describe('getLiveMedia()', function () {
        it('returns live media for current user', function () {
            $liveData = [
                'data' => [
                    [
                        'id'            => 'live_123',
                        'status'        => 'LIVE',
                        'creation_time' => '2024-01-15T10:30:00+0000',
                        'stream_url'    => 'https://example.com/stream',
                    ],
                ],
            ];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/live_media', [
                    'fields' => 'id,status,creation_time,stream_url',
                ])
                ->andReturn($liveData);

            $result = $this->userService->getLiveMedia();

            expect($result)->toHaveKey('data')
                ->and($result['data'])->toBeArray();
        });
    });

    describe('getOnlineFollowers()', function () {
        it('returns online followers insights', function () {
            $onlineData = [
                'data' => [
                    [
                        'name'   => 'online_followers',
                        'period' => 'lifetime',
                        'values' => [
                            [
                                'value' => [
                                    '0' => 50,
                                    '1' => 75,
                                    '2' => 45,
                                ],
                            ],
                        ],
                    ],
                ],
            ];

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/insights', [
                    'metric' => 'online_followers',
                    'period' => 'lifetime',
                ])
                ->andReturn($onlineData);

            $result = $this->userService->getOnlineFollowers();

            expect($result)->toHaveKey('data');
        });

        it('returns online followers with date range', function () {
            $since = new DateTime('2024-01-01');
            $until = new DateTime('2024-01-31');

            $this->httpClient
                ->shouldReceive('get')
                ->once()
                ->with('me/insights', [
                    'metric' => 'online_followers',
                    'period' => 'lifetime',
                    'since'  => '2024-01-01',
                    'until'  => '2024-01-31',
                ])
                ->andReturn(['data' => []]);

            $this->userService->getOnlineFollowers(
                since: $since,
                until: $until
            );
        });
    });
});

describe('User Data Object', function () {
    it('creates user from array data', function () {
        $userData = sampleUserData();
        $user = User::fromArray($userData);

        expect($user)->toBeValidUser()
            ->and($user->id)->toBe('12345')
            ->and($user->username)->toBe('testuser')
            ->and($user->accountType)->toBe(AccountType::BUSINESS)
            ->and($user->followersCount)->toBe(1000);
    });

    it('handles different account types', function () {
        $personalUser = User::fromArray(['id' => '1', 'username' => 'user1', 'account_type' => 'PERSONAL']);
        $creatorUser = User::fromArray(['id' => '2', 'username' => 'user2', 'account_type' => 'MEDIA_CREATOR']);

        expect($personalUser->isPersonal())->toBeTrue()
            ->and($personalUser->isBusiness())->toBeFalse()
            ->and($creatorUser->isCreator())->toBeTrue()
            ->and($creatorUser->isPersonal())->toBeFalse();
    });

    it('provides display name fallback', function () {
        $userWithName = User::fromArray(['id' => '1', 'username' => 'user1', 'account_type' => 'PERSONAL', 'name' => 'John Doe']);
        $userWithoutName = User::fromArray(['id' => '2', 'username' => 'user2', 'account_type' => 'PERSONAL']);

        expect($userWithName->getDisplayName())->toBe('John Doe')
            ->and($userWithoutName->getDisplayName())->toBe('user2');
    });

    it('generates correct Instagram URL', function () {
        $user = User::fromArray(['id' => '1', 'username' => 'testuser', 'account_type' => 'PERSONAL']);

        expect($user->getInstagramUrl())->toBe('https://www.instagram.com/testuser/');
    });

    it('checks profile completeness', function () {
        $completeUser = User::fromArray([
            'id'                  => '1',
            'username'            => 'user1',
            'account_type'        => 'PERSONAL',
            'name'                => 'John Doe',
            'biography'           => 'Test bio',
            'has_profile_picture' => true,
        ]);

        $incompleteUser = User::fromArray([
            'id'           => '2',
            'username'     => 'user2',
            'account_type' => 'PERSONAL',
        ]);

        expect($completeUser->hasCompleteProfile())->toBeTrue()
            ->and($incompleteUser->hasCompleteProfile())->toBeFalse();
    });

    it('converts to array correctly', function () {
        $user = createUser();
        $array = $user->toArray();

        expect($array)->toHaveKey('id')
            ->and($array)->toHaveKey('username')
            ->and($array)->toHaveKey('account_type')
            ->and($array)->toHaveKey('display_name')
            ->and($array)->toHaveKey('instagram_url')
            ->and($array['is_business'])->toBeTrue();
    });

    it('converts to JSON correctly', function () {
        $user = createUser();
        $json = $user->toJson();

        $decoded = json_decode($json, true);
        expect($decoded)->toBeArray()
            ->and($decoded)->toHaveKey('id')
            ->and($decoded['id'])->toBe('12345');
    });

    it('provides string representation', function () {
        $user = createUser();

        expect((string) $user)->toBe('Test User (@testuser)');
    });
});

describe('AccountType Enum', function () {
    it('provides correct labels', function () {
        expect(AccountType::PERSONAL->getLabel())->toBe('Personal')
            ->and(AccountType::BUSINESS->getLabel())->toBe('Business')
            ->and(AccountType::MEDIA_CREATOR->getLabel())->toBe('Creator');
    });

    it('identifies business feature support', function () {
        expect(AccountType::PERSONAL->supportsBusinessFeatures())->toBeFalse()
            ->and(AccountType::BUSINESS->supportsBusinessFeatures())->toBeTrue()
            ->and(AccountType::MEDIA_CREATOR->supportsBusinessFeatures())->toBeTrue();
    });
});
