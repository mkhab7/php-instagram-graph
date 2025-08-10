<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Services;

use Mkhab7\InstagramGraph\Exceptions\{
    InstagramGraphException,
    ValidationException
};
use Mkhab7\InstagramGraph\Http\HttpClient;

/**
 * Messaging service for Instagram Graph API direct messaging operations.
 */
class MessagingService
{
    public function __construct(
        private readonly HttpClient $httpClient
    ) {
    }

    /**
     * Get message by ID.
     */
    public function getMessage(string $messageId, array $fields = []): array
    {
        $this->validateMessageId($messageId);

        if (empty($fields)) {
            $fields = [
                'id',
                'created_time',
                'from',
                'to',
                'message',
                'attachments',
                'sticker',
                'reaction',
            ];
        }

        return $this->httpClient->get($messageId, [
            'fields' => implode(',', $fields),
        ]);
    }

    /**
     * Get conversation messages.
     */
    public function getConversationMessages(
        string $conversationId,
        array $fields = [],
        ?int $limit = null,
        ?string $before = null,
        ?string $after = null
    ): array {
        $this->validateConversationId($conversationId);

        if (empty($fields)) {
            $fields = [
                'id',
                'created_time',
                'from',
                'message',
                'attachments',
                'sticker',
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

        return $this->httpClient->get("{$conversationId}/messages", $params);
    }

    /**
     * Send text message.
     */
    public function sendTextMessage(string $recipientId, string $text): array
    {
        $this->validateRecipientId($recipientId);
        $this->validateMessageText($text);

        return $this->httpClient->post('me/messages', [
            'recipient' => [
                'id' => $recipientId,
            ],
            'message' => [
                'text' => $text,
            ],
        ]);
    }

    /**
     * Send media message (image/video).
     */
    public function sendMediaMessage(
        string $recipientId,
        string $mediaUrl,
        string $mediaType = 'image'
    ): array {
        $this->validateRecipientId($recipientId);
        $this->validateMediaUrl($mediaUrl);
        $this->validateMediaType($mediaType);

        return $this->httpClient->post('me/messages', [
            'recipient' => [
                'id' => $recipientId,
            ],
            'message' => [
                'attachment' => [
                    'type'    => $mediaType,
                    'payload' => [
                        'url' => $mediaUrl,
                    ],
                ],
            ],
        ]);
    }

    /**
     * Send image message.
     */
    public function sendImageMessage(string $recipientId, string $imageUrl): array
    {
        return $this->sendMediaMessage($recipientId, $imageUrl, 'image');
    }

    /**
     * Send video message.
     */
    public function sendVideoMessage(string $recipientId, string $videoUrl): array
    {
        return $this->sendMediaMessage($recipientId, $videoUrl, 'video');
    }

    /**
     * Send audio message.
     */
    public function sendAudioMessage(string $recipientId, string $audioUrl): array
    {
        return $this->sendMediaMessage($recipientId, $audioUrl, 'audio');
    }

    /**
     * Send file message.
     */
    public function sendFileMessage(string $recipientId, string $fileUrl): array
    {
        return $this->sendMediaMessage($recipientId, $fileUrl, 'file');
    }

    /**
     * Send quick reply message.
     */
    public function sendQuickReplyMessage(
        string $recipientId,
        string $text,
        array $quickReplies
    ): array {
        $this->validateRecipientId($recipientId);
        $this->validateMessageText($text);
        $this->validateQuickReplies($quickReplies);

        return $this->httpClient->post('me/messages', [
            'recipient' => [
                'id' => $recipientId,
            ],
            'message' => [
                'text'          => $text,
                'quick_replies' => $quickReplies,
            ],
        ]);
    }

    /**
     * Send template message.
     */
    public function sendTemplateMessage(
        string $recipientId,
        array $template
    ): array {
        $this->validateRecipientId($recipientId);
        $this->validateTemplate($template);

        return $this->httpClient->post('me/messages', [
            'recipient' => [
                'id' => $recipientId,
            ],
            'message' => [
                'attachment' => [
                    'type'    => 'template',
                    'payload' => $template,
                ],
            ],
        ]);
    }

    /**
     * Send generic template message.
     */
    public function sendGenericTemplate(
        string $recipientId,
        array $elements
    ): array {
        $template = [
            'template_type' => 'generic',
            'elements'      => $elements,
        ];

        return $this->sendTemplateMessage($recipientId, $template);
    }

    /**
     * Send button template message.
     */
    public function sendButtonTemplate(
        string $recipientId,
        string $text,
        array $buttons
    ): array {
        $template = [
            'template_type' => 'button',
            'text'          => $text,
            'buttons'       => $buttons,
        ];

        return $this->sendTemplateMessage($recipientId, $template);
    }

    /**
     * Send receipt template message.
     */
    public function sendReceiptTemplate(
        string $recipientId,
        array $receipt
    ): array {
        $template = [
            'template_type' => 'receipt',
            ...$receipt,
        ];

        return $this->sendTemplateMessage($recipientId, $template);
    }

    /**
     * Send typing indicator.
     */
    public function sendTypingIndicator(string $recipientId, string $action = 'typing_on'): array
    {
        $this->validateRecipientId($recipientId);

        $allowedActions = ['typing_on', 'typing_off', 'mark_seen'];
        if (!in_array($action, $allowedActions, true)) {
            throw new ValidationException(
                'Invalid action. Allowed: ' . implode(', ', $allowedActions)
            );
        }

        return $this->httpClient->post('me/messages', [
            'recipient' => [
                'id' => $recipientId,
            ],
            'sender_action' => $action,
        ]);
    }

    /**
     * Mark message as seen.
     */
    public function markMessageSeen(string $recipientId): array
    {
        return $this->sendTypingIndicator($recipientId, 'mark_seen');
    }

    /**
     * Get conversations list.
     */
    public function getConversations(
        array $fields = [],
        ?int $limit = null,
        ?string $before = null,
        ?string $after = null
    ): array {
        if (empty($fields)) {
            $fields = [
                'id',
                'updated_time',
                'participants',
                'message_count',
                'unread_count',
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

        return $this->httpClient->get('me/conversations', $params);
    }

    /**
     * Get conversation details.
     */
    public function getConversation(string $conversationId, array $fields = []): array
    {
        $this->validateConversationId($conversationId);

        if (empty($fields)) {
            $fields = [
                'id',
                'updated_time',
                'participants',
                'message_count',
                'unread_count',
                'can_reply',
            ];
        }

        return $this->httpClient->get($conversationId, [
            'fields' => implode(',', $fields),
        ]);
    }

    /**
     * Delete message.
     */
    public function deleteMessage(string $messageId): array
    {
        $this->validateMessageId($messageId);

        return $this->httpClient->delete($messageId);
    }

    /**
     * React to message.
     */
    public function reactToMessage(string $messageId, string $reaction): array
    {
        $this->validateMessageId($messageId);
        $this->validateReaction($reaction);

        return $this->httpClient->post("{$messageId}/reactions", [
            'reaction' => $reaction,
        ]);
    }

    /**
     * Remove reaction from message.
     */
    public function removeReaction(string $messageId, string $reaction): array
    {
        $this->validateMessageId($messageId);
        $this->validateReaction($reaction);

        return $this->httpClient->delete("{$messageId}/reactions", [
            'reaction' => $reaction,
        ]);
    }

    /**
     * Get message reactions.
     */
    public function getMessageReactions(string $messageId): array
    {
        $this->validateMessageId($messageId);

        return $this->httpClient->get("{$messageId}/reactions");
    }

    /**
     * Search conversations.
     */
    public function searchConversations(
        string $query,
        array $fields = [],
        ?int $limit = null
    ): array {
        if (empty($query)) {
            throw new ValidationException('Search query cannot be empty');
        }

        if (empty($fields)) {
            $fields = [
                'id',
                'updated_time',
                'participants',
                'message_count',
            ];
        }

        $params = [
            'q'      => $query,
            'fields' => implode(',', $fields),
        ];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 50);
        }

        return $this->httpClient->get('me/conversations/search', $params);
    }

    /**
     * Get unread messages count.
     */
    public function getUnreadCount(): array
    {
        return $this->httpClient->get('me/conversations', [
            'fields' => 'unread_count',
            'limit'  => 1,
        ]);
    }

    /**
     * Archive conversation.
     */
    public function archiveConversation(string $conversationId): array
    {
        $this->validateConversationId($conversationId);

        return $this->httpClient->post("{$conversationId}/archive");
    }

    /**
     * Unarchive conversation.
     */
    public function unarchiveConversation(string $conversationId): array
    {
        $this->validateConversationId($conversationId);

        return $this->httpClient->post("{$conversationId}/unarchive");
    }

    /**
     * Block user.
     */
    public function blockUser(string $userId): array
    {
        $this->validateUserId($userId);

        return $this->httpClient->post('me/blocked', [
            'user' => $userId,
        ]);
    }

    /**
     * Unblock user.
     */
    public function unblockUser(string $userId): array
    {
        $this->validateUserId($userId);

        return $this->httpClient->delete('me/blocked', [
            'user' => $userId,
        ]);
    }

    /**
     * Get blocked users.
     */
    public function getBlockedUsers(?int $limit = null): array
    {
        $params = [];

        if ($limit !== null) {
            $params['limit'] = min(max($limit, 1), 100);
        }

        return $this->httpClient->get('me/blocked', $params);
    }

    /**
     * Check if message exists and is accessible.
     */
    public function messageExists(string $messageId): bool
    {
        try {
            $this->httpClient->get($messageId, ['fields' => 'id']);

            return true;
        } catch (InstagramGraphException) {
            return false;
        }
    }

    /**
     * Get message delivery status.
     */
    public function getMessageDeliveryStatus(string $messageId): array
    {
        $this->validateMessageId($messageId);

        return $this->httpClient->get($messageId, [
            'fields' => 'delivery,read',
        ]);
    }

    /**
     * Validate message ID format.
     */
    private function validateMessageId(string $messageId): void
    {
        if (empty($messageId)) {
            throw new ValidationException('Message ID cannot be empty');
        }
    }

    /**
     * Validate conversation ID format.
     */
    private function validateConversationId(string $conversationId): void
    {
        if (empty($conversationId)) {
            throw new ValidationException('Conversation ID cannot be empty');
        }
    }

    /**
     * Validate recipient ID.
     */
    private function validateRecipientId(string $recipientId): void
    {
        if (empty($recipientId)) {
            throw new ValidationException('Recipient ID cannot be empty');
        }

        if (!preg_match('/^\d+$/', $recipientId)) {
            throw new ValidationException('Recipient ID must be numeric');
        }
    }

    /**
     * Validate user ID.
     */
    private function validateUserId(string $userId): void
    {
        if (empty($userId)) {
            throw new ValidationException('User ID cannot be empty');
        }

        if (!preg_match('/^\d+$/', $userId)) {
            throw new ValidationException('User ID must be numeric');
        }
    }

    /**
     * Validate message text.
     */
    private function validateMessageText(string $text): void
    {
        if (empty($text)) {
            throw new ValidationException('Message text cannot be empty');
        }

        if (strlen($text) > 1000) {
            throw new ValidationException('Message text cannot exceed 1000 characters');
        }
    }

    /**
     * Validate media URL.
     */
    private function validateMediaUrl(string $url): void
    {
        if (empty($url)) {
            throw new ValidationException('Media URL cannot be empty');
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new ValidationException('Invalid media URL format');
        }

        if (!str_starts_with($url, 'https://')) {
            throw new ValidationException('Media URL must use HTTPS protocol');
        }
    }

    /**
     * Validate media type.
     */
    private function validateMediaType(string $mediaType): void
    {
        $allowedTypes = ['image', 'video', 'audio', 'file'];

        if (!in_array($mediaType, $allowedTypes, true)) {
            throw new ValidationException(
                'Invalid media type. Allowed: ' . implode(', ', $allowedTypes)
            );
        }
    }

    /**
     * Validate quick replies.
     */
    private function validateQuickReplies(array $quickReplies): void
    {
        if (empty($quickReplies)) {
            throw new ValidationException('Quick replies cannot be empty');
        }

        if (count($quickReplies) > 13) {
            throw new ValidationException('Cannot have more than 13 quick replies');
        }

        foreach ($quickReplies as $quickReply) {
            if (!isset($quickReply['content_type'])) {
                throw new ValidationException('Quick reply must have content_type');
            }

            if (!isset($quickReply['title']) && $quickReply['content_type'] === 'text') {
                throw new ValidationException('Text quick reply must have title');
            }
        }
    }

    /**
     * Validate template.
     */
    private function validateTemplate(array $template): void
    {
        if (!isset($template['template_type'])) {
            throw new ValidationException('Template must have template_type');
        }

        $allowedTypes = ['generic', 'button', 'receipt', 'list'];
        if (!in_array($template['template_type'], $allowedTypes, true)) {
            throw new ValidationException(
                'Invalid template type. Allowed: ' . implode(', ', $allowedTypes)
            );
        }
    }

    /**
     * Validate reaction.
     */
    private function validateReaction(string $reaction): void
    {
        $allowedReactions = ['love', 'haha', 'wow', 'sad', 'angry', 'like', 'dislike'];

        if (!in_array($reaction, $allowedReactions, true)) {
            throw new ValidationException(
                'Invalid reaction. Allowed: ' . implode(', ', $allowedReactions)
            );
        }
    }
}
