<?php

declare(strict_types=1);

namespace Mkhab7\InstagramGraph\Services;

use Mkhab7\InstagramGraph\Exceptions\{
    ValidationException
};
use Mkhab7\InstagramGraph\Http\HttpClient;

/**
 * Webhook service for Instagram Graph API webhook operations.
 */
class WebhookService
{
    public function __construct(
        private readonly HttpClient $httpClient
    ) {
    }

    /**
     * Subscribe to webhook.
     */
    public function subscribeWebhook(
        string $object = 'instagram',
        array $fields = [],
        ?string $callbackUrl = null,
        ?string $verifyToken = null
    ): array {
        if (empty($fields)) {
            $fields = ['messages', 'messaging_postbacks', 'messaging_optins', 'message_deliveries', 'message_reads'];
        }

        $this->validateWebhookFields($fields);

        $params = [
            'object'         => $object,
            'callback_url'   => $callbackUrl,
            'fields'         => implode(',', $fields),
            'include_values' => true,
            'verify_token'   => $verifyToken,
        ];

        return $this->httpClient->post('me/subscribed_apps', $params);
    }

    /**
     * Unsubscribe from webhook.
     */
    public function unsubscribeWebhook(string $object = 'instagram'): array
    {
        return $this->httpClient->delete('me/subscribed_apps', [
            'object' => $object,
        ]);
    }

    /**
     * Get webhook subscriptions.
     */
    public function getWebhookSubscriptions(): array
    {
        return $this->httpClient->get('me/subscribed_apps');
    }

    /**
     * Update webhook subscription.
     */
    public function updateWebhookSubscription(
        string $object = 'instagram',
        array $fields = [],
        ?string $callbackUrl = null
    ): array {
        if (empty($fields)) {
            $fields = ['messages', 'messaging_postbacks', 'messaging_optins'];
        }

        $this->validateWebhookFields($fields);

        $params = [
            'object'         => $object,
            'fields'         => implode(',', $fields),
            'include_values' => true,
        ];

        if ($callbackUrl !== null) {
            $params['callback_url'] = $callbackUrl;
        }

        return $this->httpClient->post('me/subscribed_apps', $params);
    }

    /**
     * Verify webhook signature.
     */
    public function verifySignature(
        string $payload,
        string $signature,
        string $appSecret
    ): bool {
        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $appSecret);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Process webhook payload.
     */
    public function processWebhookPayload(string $payload): array
    {
        $data = json_decode($payload, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ValidationException('Invalid JSON payload: ' . json_last_error_msg());
        }

        if (!isset($data['object'])) {
            throw new ValidationException('Missing object field in webhook payload');
        }

        return $this->normalizeWebhookData($data);
    }

    /**
     * Handle message webhook.
     */
    public function handleMessageWebhook(array $webhookData): array
    {
        $this->validateMessageWebhook($webhookData);

        $processedMessages = [];

        foreach ($webhookData['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $messaging) {
                $processedMessages[] = $this->processMessageEvent($messaging);
            }
        }

        return $processedMessages;
    }

    /**
     * Handle postback webhook.
     */
    public function handlePostbackWebhook(array $webhookData): array
    {
        $this->validatePostbackWebhook($webhookData);

        $processedPostbacks = [];

        foreach ($webhookData['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $messaging) {
                if (isset($messaging['postback'])) {
                    $processedPostbacks[] = $this->processPostbackEvent($messaging);
                }
            }
        }

        return $processedPostbacks;
    }

    /**
     * Handle delivery webhook.
     */
    public function handleDeliveryWebhook(array $webhookData): array
    {
        $processedDeliveries = [];

        foreach ($webhookData['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $messaging) {
                if (isset($messaging['delivery'])) {
                    $processedDeliveries[] = $this->processDeliveryEvent($messaging);
                }
            }
        }

        return $processedDeliveries;
    }

    /**
     * Handle read webhook.
     */
    public function handleReadWebhook(array $webhookData): array
    {
        $processedReads = [];

        foreach ($webhookData['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $messaging) {
                if (isset($messaging['read'])) {
                    $processedReads[] = $this->processReadEvent($messaging);
                }
            }
        }

        return $processedReads;
    }

    /**
     * Handle optin webhook.
     */
    public function handleOptinWebhook(array $webhookData): array
    {
        $processedOptins = [];

        foreach ($webhookData['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $messaging) {
                if (isset($messaging['optin'])) {
                    $processedOptins[] = $this->processOptinEvent($messaging);
                }
            }
        }

        return $processedOptins;
    }

    /**
     * Handle referral webhook.
     */
    public function handleReferralWebhook(array $webhookData): array
    {
        $processedReferrals = [];

        foreach ($webhookData['entry'] ?? [] as $entry) {
            foreach ($entry['messaging'] ?? [] as $messaging) {
                if (isset($messaging['referral'])) {
                    $processedReferrals[] = $this->processReferralEvent($messaging);
                }
            }
        }

        return $processedReferrals;
    }

    /**
     * Get webhook event type from payload.
     */
    public function getWebhookEventType(array $webhookData): string
    {
        if (!isset($webhookData['entry'][0]['messaging'][0])) {
            return 'unknown';
        }

        $messaging = $webhookData['entry'][0]['messaging'][0];

        return match (true) {
            isset($messaging['message'])  => 'message',
            isset($messaging['postback']) => 'postback',
            isset($messaging['delivery']) => 'delivery',
            isset($messaging['read'])     => 'read',
            isset($messaging['optin'])    => 'optin',
            isset($messaging['referral']) => 'referral',
            default                       => 'unknown'
        };
    }

    /**
     * Validate webhook challenge.
     */
    public function validateWebhookChallenge(
        string $mode,
        string $challenge,
        string $verifyToken,
        string $expectedToken
    ): ?string {
        if ($mode === 'subscribe' && hash_equals($expectedToken, $verifyToken)) {
            return $challenge;
        }

        return null;
    }

    /**
     * Create webhook response.
     */
    public function createWebhookResponse(
        bool $success = true,
        ?string $message = null,
        array $data = []
    ): array {
        return [
            'success'   => $success,
            'message'   => $message,
            'data'      => $data,
            'timestamp' => time(),
        ];
    }

    /**
     * Normalize webhook data.
     */
    private function normalizeWebhookData(array $data): array
    {
        return [
            'object'       => $data['object'] ?? 'unknown',
            'entry'        => $data['entry'] ?? [],
            'event_type'   => $this->getWebhookEventType($data),
            'processed_at' => time(),
        ];
    }

    /**
     * Process message event.
     */
    private function processMessageEvent(array $messaging): array
    {
        return [
            'type'         => 'message',
            'sender_id'    => $messaging['sender']['id'] ?? null,
            'recipient_id' => $messaging['recipient']['id'] ?? null,
            'timestamp'    => $messaging['timestamp'] ?? null,
            'message'      => $messaging['message'] ?? null,
            'raw_data'     => $messaging,
        ];
    }

    /**
     * Process postback event.
     */
    private function processPostbackEvent(array $messaging): array
    {
        return [
            'type'         => 'postback',
            'sender_id'    => $messaging['sender']['id'] ?? null,
            'recipient_id' => $messaging['recipient']['id'] ?? null,
            'timestamp'    => $messaging['timestamp'] ?? null,
            'postback'     => $messaging['postback'] ?? null,
            'raw_data'     => $messaging,
        ];
    }

    /**
     * Process delivery event.
     */
    private function processDeliveryEvent(array $messaging): array
    {
        return [
            'type'         => 'delivery',
            'sender_id'    => $messaging['sender']['id'] ?? null,
            'recipient_id' => $messaging['recipient']['id'] ?? null,
            'delivery'     => $messaging['delivery'] ?? null,
            'raw_data'     => $messaging,
        ];
    }

    /**
     * Process read event.
     */
    private function processReadEvent(array $messaging): array
    {
        return [
            'type'         => 'read',
            'sender_id'    => $messaging['sender']['id'] ?? null,
            'recipient_id' => $messaging['recipient']['id'] ?? null,
            'read'         => $messaging['read'] ?? null,
            'raw_data'     => $messaging,
        ];
    }

    /**
     * Process optin event.
     */
    private function processOptinEvent(array $messaging): array
    {
        return [
            'type'         => 'optin',
            'sender_id'    => $messaging['sender']['id'] ?? null,
            'recipient_id' => $messaging['recipient']['id'] ?? null,
            'timestamp'    => $messaging['timestamp'] ?? null,
            'optin'        => $messaging['optin'] ?? null,
            'raw_data'     => $messaging,
        ];
    }

    /**
     * Process referral event.
     */
    private function processReferralEvent(array $messaging): array
    {
        return [
            'type'         => 'referral',
            'sender_id'    => $messaging['sender']['id'] ?? null,
            'recipient_id' => $messaging['recipient']['id'] ?? null,
            'timestamp'    => $messaging['timestamp'] ?? null,
            'referral'     => $messaging['referral'] ?? null,
            'raw_data'     => $messaging,
        ];
    }

    /**
     * Validate webhook fields.
     */
    private function validateWebhookFields(array $fields): void
    {
        $allowedFields = [
            'messages',
            'messaging_postbacks',
            'messaging_optins',
            'message_deliveries',
            'message_reads',
            'messaging_referrals',
            'messaging_handovers',
            'messaging_policy_enforcement',
        ];

        foreach ($fields as $field) {
            if (!in_array($field, $allowedFields, true)) {
                throw new ValidationException(
                    "Invalid webhook field: {$field}. Allowed: " . implode(', ', $allowedFields)
                );
            }
        }
    }

    /**
     * Validate message webhook.
     */
    private function validateMessageWebhook(array $webhookData): void
    {
        if (!isset($webhookData['entry']) || !is_array($webhookData['entry'])) {
            throw new ValidationException('Invalid message webhook: missing or invalid entry field');
        }

        foreach ($webhookData['entry'] as $entry) {
            if (!isset($entry['messaging']) || !is_array($entry['messaging'])) {
                throw new ValidationException('Invalid message webhook: missing or invalid messaging field');
            }
        }
    }

    /**
     * Validate postback webhook.
     */
    private function validatePostbackWebhook(array $webhookData): void
    {
        if (!isset($webhookData['entry']) || !is_array($webhookData['entry'])) {
            throw new ValidationException('Invalid postback webhook: missing or invalid entry field');
        }

        foreach ($webhookData['entry'] as $entry) {
            if (!isset($entry['messaging']) || !is_array($entry['messaging'])) {
                throw new ValidationException('Invalid postback webhook: missing or invalid messaging field');
            }
        }
    }
}
