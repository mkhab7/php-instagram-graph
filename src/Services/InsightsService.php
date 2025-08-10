<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Services;

use DateTime;
use Mkhab7\InstagramGraph\Exceptions\{
    InstagramGraphException,
    ValidationException
};
use Mkhab7\InstagramGraph\Http\HttpClient;

/**
 * Insights service for Instagram Graph API analytics and insights operations.
 */
class InsightsService
{
    public function __construct(
        private readonly HttpClient $httpClient
    ) {
    }

    /**
     * Get user insights (account-level analytics).
     */
    public function getUserInsights(
        array $metrics = [],
        string $period = 'day',
        ?DateTime $since = null,
        ?DateTime $until = null,
        ?string $userId = null
    ): array {
        $endpoint = $userId ? "{$userId}/insights" : 'me/insights';

        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'profile_views'];
        }

        $this->validateUserMetrics($metrics);
        $this->validatePeriod($period);

        $params = [
            'metric' => implode(',', $metrics),
            'period' => $period,
        ];

        if ($since !== null) {
            $params['since'] = $since->format('Y-m-d');
        }

        if ($until !== null) {
            $params['until'] = $until->format('Y-m-d');
        }

        return $this->httpClient->get($endpoint, $params);
    }

    /**
     * Get media insights (post-level analytics).
     */
    public function getMediaInsights(
        string $mediaId,
        array $metrics = []
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'engagement'];
        }

        $this->validateMediaMetrics($metrics);

        return $this->httpClient->get("{$mediaId}/insights", [
            'metric' => implode(',', $metrics),
        ]);
    }

    /**
     * Get story insights.
     */
    public function getStoryInsights(
        string $storyId,
        array $metrics = []
    ): array {
        $this->validateMediaId($storyId);

        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'replies', 'taps_forward', 'taps_back', 'exits'];
        }

        $this->validateStoryMetrics($metrics);

        return $this->httpClient->get("{$storyId}/insights", [
            'metric' => implode(',', $metrics),
        ]);
    }

    /**
     * Get audience insights.
     */
    public function getAudienceInsights(
        array $metrics = [],
        string $period = 'lifetime',
        ?string $userId = null
    ): array {
        $endpoint = $userId ? "{$userId}/insights" : 'me/insights';

        if (empty($metrics)) {
            $metrics = ['audience_gender_age', 'audience_locale', 'audience_country'];
        }

        $this->validateAudienceMetrics($metrics);

        return $this->httpClient->get($endpoint, [
            'metric' => implode(',', $metrics),
            'period' => $period,
        ]);
    }

    /**
     * Get online followers insights.
     */
    public function getOnlineFollowersInsights(
        ?DateTime $since = null,
        ?DateTime $until = null,
        ?string $userId = null
    ): array {
        $endpoint = $userId ? "{$userId}/insights" : 'me/insights';

        $params = [
            'metric' => 'online_followers',
            'period' => 'lifetime',
        ];

        if ($since !== null) {
            $params['since'] = $since->format('Y-m-d');
        }

        if ($until !== null) {
            $params['until'] = $until->format('Y-m-d');
        }

        return $this->httpClient->get($endpoint, $params);
    }

    /**
     * Get hashtag insights.
     */
    public function getHashtagInsights(
        string $hashtagId,
        array $metrics = []
    ): array {
        $this->validateHashtagId($hashtagId);

        if (empty($metrics)) {
            $metrics = ['impressions'];
        }

        return $this->httpClient->get("{$hashtagId}/insights", [
            'metric' => implode(',', $metrics),
        ]);
    }

    /**
     * Get video insights.
     */
    public function getVideoInsights(
        string $mediaId,
        array $metrics = []
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'video_views', 'plays'];
        }

        $this->validateVideoMetrics($metrics);

        return $this->httpClient->get("{$mediaId}/insights", [
            'metric' => implode(',', $metrics),
        ]);
    }

    /**
     * Get carousel insights.
     */
    public function getCarouselInsights(
        string $mediaId,
        array $metrics = []
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'carousel_album_impressions', 'carousel_album_reach'];
        }

        return $this->httpClient->get("{$mediaId}/insights", [
            'metric' => implode(',', $metrics),
        ]);
    }

    /**
     * Get reel insights.
     */
    public function getReelInsights(
        string $mediaId,
        array $metrics = []
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'plays', 'likes', 'comments', 'shares', 'saves'];
        }

        return $this->httpClient->get("{$mediaId}/insights", [
            'metric' => implode(',', $metrics),
        ]);
    }

    /**
     * Get live video insights.
     */
    public function getLiveVideoInsights(
        string $mediaId,
        array $metrics = []
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'video_views', 'comments'];
        }

        return $this->httpClient->get("{$mediaId}/insights", [
            'metric' => implode(',', $metrics),
        ]);
    }

    /**
     * Get engagement insights summary.
     */
    public function getEngagementSummary(
        ?DateTime $since = null,
        ?DateTime $until = null,
        ?string $userId = null
    ): array {
        $insights = $this->getUserInsights(
            ['impressions', 'reach', 'profile_views', 'website_clicks'],
            'day',
            $since,
            $until,
            $userId
        );

        $summary = [
            'total_impressions'         => 0,
            'total_reach'               => 0,
            'total_profile_views'       => 0,
            'total_website_clicks'      => 0,
            'average_daily_impressions' => 0,
            'average_daily_reach'       => 0,
            'engagement_rate'           => 0,
            'period_days'               => 0,
        ];

        if (isset($insights['data']) && !empty($insights['data'])) {
            $dayCount = 0;
            foreach ($insights['data'] as $metric) {
                $metricName = $metric['name'] ?? '';
                $values = $metric['values'] ?? [];

                foreach ($values as $value) {
                    $metricValue = $value['value'] ?? 0;

                    switch ($metricName) {
                        case 'impressions':
                            $summary['total_impressions'] += $metricValue;
                            break;
                        case 'reach':
                            $summary['total_reach'] += $metricValue;
                            break;
                        case 'profile_views':
                            $summary['total_profile_views'] += $metricValue;
                            break;
                        case 'website_clicks':
                            $summary['total_website_clicks'] += $metricValue;
                            break;
                    }
                }

                if ($metricName === 'impressions') {
                    $dayCount = count($values);
                }
            }

            $summary['period_days'] = $dayCount;

            if ($dayCount > 0) {
                $summary['average_daily_impressions'] = $summary['total_impressions'] / $dayCount;
                $summary['average_daily_reach'] = $summary['total_reach'] / $dayCount;
            }

            if ($summary['total_reach'] > 0) {
                $totalEngagement = $summary['total_profile_views'] + $summary['total_website_clicks'];
                $summary['engagement_rate'] = ($totalEngagement / $summary['total_reach']) * 100;
            }
        }

        return $summary;
    }

    /**
     * Get top performing content.
     */
    public function getTopPerformingContent(
        string $metric = 'engagement',
        ?int $limit = null,
        ?DateTime $since = null,
        ?DateTime $until = null
    ): array {
        $this->validateTopContentMetric($metric);

        // This would typically require multiple API calls to get media and their insights
        // For now, we'll return the structure that would be expected
        return [
            'metric' => $metric,
            'period' => [
                'since' => $since?->format('Y-m-d'),
                'until' => $until?->format('Y-m-d'),
            ],
            'data' => [],
        ];
    }

    /**
     * Get content performance comparison.
     */
    public function getContentPerformanceComparison(
        array $mediaIds,
        array $metrics = []
    ): array {
        if (empty($mediaIds)) {
            throw new ValidationException('Media IDs cannot be empty');
        }

        if (count($mediaIds) > 25) {
            throw new ValidationException('Cannot compare more than 25 media items at once');
        }

        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'engagement'];
        }

        $results = [];
        foreach ($mediaIds as $mediaId) {
            try {
                $results[$mediaId] = $this->getMediaInsights($mediaId, $metrics);
            } catch (InstagramGraphException $e) {
                $results[$mediaId] = ['error' => $e->getMessage()];
            }
        }

        return $results;
    }

    /**
     * Get follower growth insights.
     */
    public function getFollowerGrowthInsights(
        ?DateTime $since = null,
        ?DateTime $until = null,
        ?string $userId = null
    ): array {
        return $this->getUserInsights(
            ['follower_count'],
            'day',
            $since,
            $until,
            $userId
        );
    }

    /**
     * Get website clicks insights.
     */
    public function getWebsiteClicksInsights(
        ?DateTime $since = null,
        ?DateTime $until = null,
        ?string $userId = null
    ): array {
        return $this->getUserInsights(
            ['website_clicks', 'get_directions_clicks', 'phone_call_clicks', 'text_message_clicks', 'email_contacts'],
            'day',
            $since,
            $until,
            $userId
        );
    }

    /**
     * Validate media ID format.
     */
    private function validateMediaId(string $mediaId): void
    {
        if (empty($mediaId)) {
            throw new ValidationException('Media ID cannot be empty');
        }
    }

    /**
     * Validate hashtag ID.
     */
    private function validateHashtagId(string $hashtagId): void
    {
        if (empty($hashtagId)) {
            throw new ValidationException('Hashtag ID cannot be empty');
        }
    }

    /**
     * Validate user metrics.
     */
    private function validateUserMetrics(array $metrics): void
    {
        $allowedUserMetrics = [
            'impressions',
            'reach',
            'profile_views',
            'website_clicks',
            'get_directions_clicks',
            'phone_call_clicks',
            'text_message_clicks',
            'email_contacts',
            'follower_count',
            'accounts_engaged',
            'accounts_reached',
        ];

        foreach ($metrics as $metric) {
            if (!in_array($metric, $allowedUserMetrics, true)) {
                throw new ValidationException("Invalid user metric: {$metric}");
            }
        }
    }

    /**
     * Validate media metrics.
     */
    private function validateMediaMetrics(array $metrics): void
    {
        $allowedMediaMetrics = [
            'impressions',
            'reach',
            'engagement',
            'saved',
            'video_views',
            'likes',
            'comments',
            'shares',
        ];

        foreach ($metrics as $metric) {
            if (!in_array($metric, $allowedMediaMetrics, true)) {
                throw new ValidationException("Invalid media metric: {$metric}");
            }
        }
    }

    /**
     * Validate story metrics.
     */
    private function validateStoryMetrics(array $metrics): void
    {
        $allowedStoryMetrics = [
            'impressions',
            'reach',
            'replies',
            'taps_forward',
            'taps_back',
            'exits',
        ];

        foreach ($metrics as $metric) {
            if (!in_array($metric, $allowedStoryMetrics, true)) {
                throw new ValidationException("Invalid story metric: {$metric}");
            }
        }
    }

    /**
     * Validate audience metrics.
     */
    private function validateAudienceMetrics(array $metrics): void
    {
        $allowedAudienceMetrics = [
            'audience_gender_age',
            'audience_locale',
            'audience_country',
            'audience_city',
        ];

        foreach ($metrics as $metric) {
            if (!in_array($metric, $allowedAudienceMetrics, true)) {
                throw new ValidationException("Invalid audience metric: {$metric}");
            }
        }
    }

    /**
     * Validate video metrics.
     */
    private function validateVideoMetrics(array $metrics): void
    {
        $allowedVideoMetrics = [
            'impressions',
            'reach',
            'video_views',
            'plays',
            'likes',
            'comments',
            'shares',
            'saved',
        ];

        foreach ($metrics as $metric) {
            if (!in_array($metric, $allowedVideoMetrics, true)) {
                throw new ValidationException("Invalid video metric: {$metric}");
            }
        }
    }

    /**
     * Validate period.
     */
    private function validatePeriod(string $period): void
    {
        $allowedPeriods = ['day', 'week', 'days_28', 'lifetime'];

        if (!in_array($period, $allowedPeriods, true)) {
            throw new ValidationException(
                'Invalid period. Allowed: ' . implode(', ', $allowedPeriods)
            );
        }
    }

    /**
     * Validate top content metric.
     */
    private function validateTopContentMetric(string $metric): void
    {
        $allowedMetrics = ['engagement', 'impressions', 'reach', 'likes', 'comments', 'shares', 'saves'];

        if (!in_array($metric, $allowedMetrics, true)) {
            throw new ValidationException(
                'Invalid top content metric. Allowed: ' . implode(', ', $allowedMetrics)
            );
        }
    }
}
