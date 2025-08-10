<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Services;

use Mkhab7\InstagramGraph\Exceptions\{
    InstagramGraphException,
    ValidationException
};
use Mkhab7\InstagramGraph\Http\HttpClient;

/**
 * Comment service for Instagram Graph API comment operations.
 */
class CommentService
{
    public function __construct(
        private readonly HttpClient $httpClient
    ) {
    }

    /**
     * Get comment by ID.
     */
    public function getComment(string $commentId, array $fields = []): array
    {
        $this->validateCommentId($commentId);

        if (empty($fields)) {
            $fields = [
                'id',
                'text',
                'timestamp',
                'username',
                'like_count',
                'replies',
                'user',
                'parent_id',
            ];
        }

        return $this->httpClient->get($commentId, [
            'fields' => implode(',', $fields),
        ]);
    }

    /**
     * Get media comments.
     */
    public function getMediaComments(
        string $mediaId,
        array $fields = [],
        ?int $limit = null,
        ?string $before = null,
        ?string $after = null
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($fields)) {
            $fields = [
                'id',
                'text',
                'timestamp',
                'username',
                'like_count',
                'replies{id,text,timestamp,username,like_count}',
                'user{id,username}',
            ];
        }

        $params = [
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 100);
        }

        if ($before !== null) {
            $params['before'] = $before;
        }

        if ($after !== null) {
            $params['after'] = $after;
        }

        return $this->httpClient->get("{$mediaId}/comments", $params);
    }

    /**
     * Create a comment on media.
     */
    public function createComment(string $mediaId, string $message): array
    {
        $this->validateMediaId($mediaId);
        $this->validateCommentText($message);

        return $this->httpClient->post("{$mediaId}/comments", [
            'message' => $message,
        ]);
    }

    /**
     * Reply to a comment.
     */
    public function replyToComment(string $commentId, string $message): array
    {
        $this->validateCommentId($commentId);
        $this->validateCommentText($message);

        return $this->httpClient->post("{$commentId}/replies", [
            'message' => $message,
        ]);
    }

    /**
     * Update comment text.
     */
    public function updateComment(string $commentId, string $message): array
    {
        $this->validateCommentId($commentId);
        $this->validateCommentText($message);

        return $this->httpClient->post($commentId, [
            'message' => $message,
        ]);
    }

    /**
     * Delete a comment.
     */
    public function deleteComment(string $commentId): array
    {
        $this->validateCommentId($commentId);

        return $this->httpClient->delete($commentId);
    }

    /**
     * Hide a comment.
     */
    public function hideComment(string $commentId, bool $hide = true): array
    {
        $this->validateCommentId($commentId);

        return $this->httpClient->post($commentId, [
            'hide' => $hide,
        ]);
    }

    /**
     * Unhide a comment.
     */
    public function unhideComment(string $commentId): array
    {
        return $this->hideComment($commentId, false);
    }

    /**
     * Get comment replies.
     */
    public function getCommentReplies(
        string $commentId,
        array $fields = [],
        ?int $limit = null
    ): array {
        $this->validateCommentId($commentId);

        if (empty($fields)) {
            $fields = [
                'id',
                'text',
                'timestamp',
                'username',
                'like_count',
                'user{id,username}',
            ];
        }

        $params = [
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 100);
        }

        return $this->httpClient->get("{$commentId}/replies", $params);
    }

    /**
     * Like a comment.
     */
    public function likeComment(string $commentId): array
    {
        $this->validateCommentId($commentId);

        return $this->httpClient->post("{$commentId}/likes", []);
    }

    /**
     * Unlike a comment.
     */
    public function unlikeComment(string $commentId): array
    {
        $this->validateCommentId($commentId);

        return $this->httpClient->delete("{$commentId}/likes");
    }

    /**
     * Get comment likes.
     */
    public function getCommentLikes(string $commentId, ?int $limit = null): array
    {
        $this->validateCommentId($commentId);

        $params = [];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 100);
        }

        return $this->httpClient->get("{$commentId}/likes", $params);
    }

    /**
     * Moderate comments (bulk operations).
     */
    public function moderateComments(array $commentIds, string $action): array
    {
        if (empty($commentIds)) {
            throw new ValidationException('Comment IDs cannot be empty');
        }

        if (count($commentIds) > 50) {
            throw new ValidationException('Cannot moderate more than 50 comments at once');
        }

        $allowedActions = ['hide', 'unhide', 'delete'];
        if (!in_array($action, $allowedActions, true)) {
            throw new ValidationException(
                'Invalid action. Allowed actions: ' . implode(', ', $allowedActions)
            );
        }

        $results = [];
        foreach ($commentIds as $commentId) {
            try {
                $results[$commentId] = match ($action) {
                    'hide'   => $this->hideComment($commentId),
                    'unhide' => $this->unhideComment($commentId),
                    'delete' => $this->deleteComment($commentId)
                };
            } catch (InstagramGraphException $e) {
                $results[$commentId] = ['error' => $e->getMessage()];
            }
        }

        return $results;
    }

    /**
     * Get mentions in comments for a media.
     */
    public function getCommentMentions(
        string $mediaId,
        array $fields = [],
        ?int $limit = null
    ): array {
        $this->validateMediaId($mediaId);

        if (empty($fields)) {
            $fields = [
                'id',
                'text',
                'timestamp',
                'username',
                'user{id,username}',
            ];
        }

        $params = [
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 100);
        }

        return $this->httpClient->get("{$mediaId}/mentions", $params);
    }

    /**
     * Filter comments by keyword.
     */
    public function filterCommentsByKeyword(
        string $mediaId,
        string $keyword,
        array $fields = [],
        ?int $limit = null
    ): array {
        $comments = $this->getMediaComments($mediaId, $fields, $limit);

        if (!isset($comments['data'])) {
            return ['data' => []];
        }

        $filteredComments = array_filter($comments['data'], function ($comment) use ($keyword) {
            return isset($comment['text']) &&
                   str_contains(strtolower($comment['text']), strtolower($keyword));
        });

        return [
            'data'   => array_values($filteredComments),
            'paging' => $comments['paging'] ?? null,
        ];
    }

    /**
     * Get comment engagement statistics.
     */
    public function getCommentEngagementStats(string $mediaId): array
    {
        $comments = $this->getMediaComments($mediaId, [
            'id',
            'text',
            'like_count',
            'replies{id}',
        ], 100);

        if (!isset($comments['data'])) {
            return [
                'total_comments'            => 0,
                'total_likes'               => 0,
                'total_replies'             => 0,
                'average_likes_per_comment' => 0,
            ];
        }

        $totalComments = count($comments['data']);
        $totalLikes = array_sum(array_column($comments['data'], 'like_count'));
        $totalReplies = array_sum(array_map(function ($comment) {
            return isset($comment['replies']['data']) ? count($comment['replies']['data']) : 0;
        }, $comments['data']));

        return [
            'total_comments'            => $totalComments,
            'total_likes'               => $totalLikes,
            'total_replies'             => $totalReplies,
            'average_likes_per_comment' => $totalComments > 0 ? $totalLikes / $totalComments : 0,
        ];
    }

    /**
     * Check if comment exists and is accessible.
     */
    public function commentExists(string $commentId): bool
    {
        try {
            $this->httpClient->get($commentId, ['fields' => 'id']);

            return true;
        } catch (InstagramGraphException) {
            return false;
        }
    }

    /**
     * Get trending comments (most liked).
     */
    public function getTrendingComments(
        string $mediaId,
        ?int $limit = null,
        int $minLikes = 1
    ): array {
        $comments = $this->getMediaComments($mediaId, [
            'id',
            'text',
            'timestamp',
            'username',
            'like_count',
            'user{id,username}',
        ], $limit);

        if (!isset($comments['data'])) {
            return ['data' => []];
        }

        $filteredComments = array_filter($comments['data'], function ($comment) use ($minLikes) {
            return ($comment['like_count'] ?? 0) >= $minLikes;
        });

        // Sort by like count (descending)
        usort($filteredComments, function ($a, $b) {
            return ($b['like_count'] ?? 0) <=> ($a['like_count'] ?? 0);
        });

        return [
            'data'   => array_values($filteredComments),
            'paging' => $comments['paging'] ?? null,
        ];
    }

    /**
     * Validate comment ID format.
     */
    private function validateCommentId(string $commentId): void
    {
        if (empty($commentId)) {
            throw new ValidationException('Comment ID cannot be empty');
        }

        if (!preg_match('/^\d+(_\d+)?$/', $commentId)) {
            throw new ValidationException('Invalid comment ID format');
        }
    }

    /**
     * Validate media ID format.
     */
    private function validateMediaId(string $mediaId): void
    {
        if (empty($mediaId)) {
            throw new ValidationException('Media ID cannot be empty');
        }

        if (!preg_match('/^\d+_\d+$/', $mediaId)) {
            throw new ValidationException('Media ID must be in format: {media-id}_{user-id}');
        }
    }

    /**
     * Validate comment text.
     */
    private function validateCommentText(string $text): void
    {
        if (empty($text)) {
            throw new ValidationException('Comment text cannot be empty');
        }

        if (strlen($text) > 2200) {
            throw new ValidationException('Comment text cannot exceed 2200 characters');
        }

        // Check for suspicious patterns (basic spam detection)
        $suspiciousPatterns = [
            '/(.)\1{10,}/', // Repeated characters
            '/https?:\/\/[^\s]+\.(?:tk|ml|ga|cf)/i', // Suspicious domains
        ];

        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $text)) {
                throw new ValidationException('Comment text contains suspicious content');
            }
        }
    }
}
