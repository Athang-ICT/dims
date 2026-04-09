<?php
/**
 * NDI Webhook Service (V1.2)
 * Handles webhook registration, subscription, and event processing
 */

namespace Auth\Service;

use Laminas\Http\Client as HttpClient;
use Laminas\Http\Request as HttpRequest;

use Exception;

class NdiWebhookService
{
    /**
     * @var NdiAuthService
     */
    protected $authService;

    /**
     * @var object|null
     */
    protected $logger;

    /**
     * @var array NDI Configuration
     */
    protected $config;

    /**
     * Webhook event types
     */
    const EVENT_RELATIONSHIP_ACCEPTED = 'relationship-status/accepted';
    const EVENT_RELATIONSHIP_REUSED = 'relationship-status/reused';
    const EVENT_PROOF_REJECTED = 'present-proof/rejected';
    const EVENT_PROOF_PRESENTED = 'present-proof/presentation-result';

    /**
     * Constructor
     * 
     * @param NdiAuthService $authService
     * @param array $config NDI Configuration
     * @param LoggerInterface $logger
     */
    public function __construct(NdiAuthService $authService, $config, $logger = null)
    {
        $this->authService = $authService;
        $this->config = $config;
        $this->logger = $logger;
    }

    /**
     * Register webhook with NDI
     * 
     * @param string $webhookId Unique webhook identifier
     * @param string $webhookUrl Public HTTPS URL for webhook endpoint
     * @param array $authentication Authentication configuration (OAuth2)
     * 
     * @return array Registration response
     * @throws Exception
     */
    public function registerWebhook($webhookId, $webhookUrl, $authentication = null)
    {
        try {
            // Use provided authentication or construct from config
            if ($authentication === null) {
                // Get webhook token from config
                $webhookToken = $this->config['webhook']['authentication']['data']['token'] ?? null;
                
                // If token is not set, use a placeholder (webhook should provide its own token)
                if (empty($webhookToken)) {
                    $webhookToken = 'oauth2-token';
                }
                
                $authentication = [
                    'type' => 'OAuth2',
                    'version' => 'v2',
                    'data' => [
                        'token' => $webhookToken
                    ]
                ];
            }

            $this->logger->info('Registering webhook with NDI', [
                'webhook_id' => $webhookId,
                'webhook_url' => $webhookUrl
            ]);

            $client = $this->authService->getAuthorizedClient();

            $endpoint = $this->config['endpoints']['webhook_register'];
            $client->setMethod(HttpRequest::METHOD_POST);
            $client->setUri($endpoint);

            $payload = [
                'webhookId' => $webhookId,
                'webhookURL' => $webhookUrl,
                'authentication' => $authentication
            ];

            $client->setRawBody(json_encode($payload));

            $response = $client->send();

            // Handle different response codes
            if ($response->getStatusCode() === 409) {
                // Webhook already exists - this is acceptable
                $this->logger->warning('Webhook already registered with NDI', [
                    'status_code' => 409,
                    'webhook_id' => $webhookId,
                    'webhook_url' => $webhookUrl
                ]);

                return [
                    'success' => true,
                    'already_registered' => true,
                    'webhook_id' => $webhookId,
                    'webhook_url' => $webhookUrl,
                    'timestamp' => date('Y-m-d H:i:s')
                ];
            }

            if (!$response->isSuccess()) {
                // Parse error response
                $responseBody = $response->getBody();
                try {
                    $errorData = json_decode($responseBody, true);
                    $errorMsg = $errorData['error_description'] ?? $errorData['message'] ?? $errorData['error'] ?? $responseBody;
                } catch (\Exception $e) {
                    $errorMsg = $responseBody;
                }

                $this->logger->error('Webhook registration failed', [
                    'status_code' => $response->getStatusCode(),
                    'error_message' => $errorMsg,
                    'webhook_id' => $webhookId
                ]);
                throw new Exception('Webhook registration failed: ' . $response->getStatusCode() . ' - ' . $errorMsg);
            }

            $result = json_decode($response->getBody(), true);

            $this->logger->info('Webhook registered successfully', [
                'webhook_id' => $webhookId,
                'response' => $result
            ]);

            return [
                'success' => true,
                'webhook_id' => $webhookId,
                'webhook_url' => $webhookUrl,
                'ndi_response' => $result,
                'timestamp' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            $this->logger->error('Webhook registration exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Subscribe to webhook events
     * 
     * @param string $webhookId Registered webhook ID
     * @param string $threadId Thread ID from NDI API response (proofRequestThreadId, issueCredThreadId, etc.)
     * 
     * @return array Subscription response
     * @throws Exception
     */
    public function subscribeToWebhook($webhookId, $threadId)
    {
        try {
            $this->logger->info('Subscribing to webhook events', [
                'webhook_id' => $webhookId,
                'thread_id' => $threadId
            ]);

            $client = $this->authService->getAuthorizedClient();

            $endpoint = $this->config['endpoints']['webhook_subscribe'];
            $client->setMethod(HttpRequest::METHOD_POST);
            $client->setUri($endpoint);

            $payload = [
                'webhookId' => $webhookId,
                'threadId' => $threadId
            ];

            $client->setRawBody(json_encode($payload));

            $response = $client->send();

            // Webhook subscription returns 202 Accepted, 200 OK is also acceptable
            if ($response->getStatusCode() !== 202 && $response->getStatusCode() !== 200 && !$response->isSuccess()) {
                // Parse error response
                $responseBody = $response->getBody();
                try {
                    $errorData = json_decode($responseBody, true);
                    $errorMsg = $errorData['error_description'] ?? $errorData['message'] ?? $errorData['error'] ?? $responseBody;
                } catch (\Exception $e) {
                    $errorMsg = $responseBody;
                }

                $this->logger->error('Webhook subscription failed', [
                    'status_code' => $response->getStatusCode(),
                    'error_message' => $errorMsg,
                    'thread_id' => $threadId
                ]);
                throw new Exception('Webhook subscription failed: ' . $response->getStatusCode() . ' - ' . $errorMsg);
            }

            $result = json_decode($response->getBody(), true);

            $this->logger->info('Webhook subscription successful', [
                'webhook_id' => $webhookId,
                'thread_id' => $threadId
            ]);

            return [
                'success' => true,
                'webhook_id' => $webhookId,
                'thread_id' => $threadId,
                'status_code' => $response->getStatusCode(),
                'ndi_response' => $result,
                'timestamp' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            $this->logger->error('Webhook subscription exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Unsubscribe from webhook events
     * 
     * @param string $threadId Thread ID to unsubscribe from
     * 
     * @return array Unsubscription response
     * @throws Exception
     */
    public function unsubscribeFromWebhook($threadId)
    {
        try {
            $this->logger->info('Unsubscribing from webhook events', [
                'thread_id' => $threadId
            ]);

            $client = $this->authService->getAuthorizedClient();

            $endpoint = $this->config['endpoints']['webhook_unsubscribe'];
            $client->setMethod(HttpRequest::METHOD_POST);
            $client->setUri($endpoint);

            $payload = [
                'threadId' => $threadId
            ];

            $client->setRawBody(json_encode($payload));

            $response = $client->send();

            if (!$response->isSuccess()) {
                // Parse error response
                $responseBody = $response->getBody();
                try {
                    $errorData = json_decode($responseBody, true);
                    $errorMsg = $errorData['error_description'] ?? $errorData['message'] ?? $errorData['error'] ?? $responseBody;
                } catch (\Exception $e) {
                    $errorMsg = $responseBody;
                }

                $this->logger->error('Webhook unsubscription failed', [
                    'status_code' => $response->getStatusCode(),
                    'error_message' => $errorMsg,
                    'thread_id' => $threadId
                ]);
                throw new Exception('Webhook unsubscription failed: ' . $response->getStatusCode() . ' - ' . $errorMsg);
            }

            $result = json_decode($response->getBody(), true);

            $this->logger->info('Webhook unsubscription successful', [
                'thread_id' => $threadId
            ]);

            return [
                'success' => true,
                'thread_id' => $threadId,
                'ndi_response' => $result,
                'timestamp' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            $this->logger->error('Webhook unsubscription exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Process incoming webhook event
     * 
     * @param array $eventData Webhook event payload
     * 
     * @return array Processed event
     */
    public function processWebhookEvent($eventData)
    {
        $eventType = $eventData['type'] ?? null;
        $threadId = $eventData['thid'] ?? null;

        $this->logger->info('Processing webhook event', [
            'event_type' => $eventType,
            'thread_id' => $threadId
        ]);

        $processedEvent = [
            'event_type' => $eventType,
            'thread_id' => $threadId,
            'raw_data' => $eventData,
            'processed_at' => date('Y-m-d H:i:s')
        ];

        // Process based on event type
        switch ($eventType) {
            case self::EVENT_RELATIONSHIP_ACCEPTED:
                $processedEvent['event_name'] = 'New Relationship Accepted';
                $processedEvent['relationship_did'] = $eventData['relationshipDid'] ?? null;
                break;

            case self::EVENT_RELATIONSHIP_REUSED:
                $processedEvent['event_name'] = 'Relationship Reused';
                $processedEvent['relationship_did'] = $eventData['relationshipDid'] ?? null;
                break;

            case self::EVENT_PROOF_REJECTED:
                $processedEvent['event_name'] = 'Proof Request Rejected by User';
                break;

            case self::EVENT_PROOF_PRESENTED:
                $processedEvent['event_name'] = 'Proof Successfully Presented';
                $processedEvent['verification_result'] = $eventData['verification_result'] ?? null;
                $processedEvent['relationship_did'] = $eventData['relationship_did'] ?? null;
                $processedEvent['holder_did'] = $eventData['holder_did'] ?? null;
                
                // Extract proof attributes
                if (isset($eventData['requested_presentation']['revealed_attrs'])) {
                    $processedEvent['revealed_attributes'] = $eventData['requested_presentation']['revealed_attrs'];
                }
                break;

            case self::EVENT_CRED_REJECTED:
                $processedEvent['event_name'] = 'Credential Offer Rejected by User';
                break;

            case self::EVENT_CRED_ACCEPTED:
                $processedEvent['event_name'] = 'Credential Offer Accepted by User';
                break;

            default:
                $processedEvent['event_name'] = 'Unknown Event Type';
                $this->logger->warning('Unknown webhook event type: ' . $eventType);
        }

        $this->logger->debug('Webhook event processed', $processedEvent);

        return $processedEvent;
    }

    /**
     * Acknowledge webhook event receipt
     * 
     * @return string HTTP response for webhook (202 Accepted)
     */
    public function acknowledgeWebhookEvent()
    {
        return json_encode(['status' => 'accepted']);
    }

    /**
     * Verify webhook authentication
     * OAuth2 v1: Validate Bearer token
     * OAuth2 v2: Validate fixed token
     * 
     * @param string $authHeader Authorization header value
     * 
     * @return bool
     */
    public function verifyWebhookAuthentication($authHeader)
    {
        try {
            $authVersion = $this->config['webhook']['authentication']['version'] ?? 'v2';

            if ($authVersion === 'v2') {
                // For OAuth2 v2, compare with fixed token
                $expectedToken = $this->config['webhook']['authentication']['data']['token'] ?? null;
                if (!$expectedToken) {
                    $this->logger->warning('OAuth2 v2 token not configured');
                    return false;
                }

                // Extract Bearer token from header
                if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                    $token = $matches[1];
                    return hash_equals($token, $expectedToken);
                }

                return false;
            }

            // For OAuth2 v1, token validation is handled by NDI
            // We just verify Bearer token format
            if (preg_match('/Bearer\s+.+$/i', $authHeader)) {
                return true;
            }

            return false;

        } catch (Exception $e) {
            $this->logger->error('Webhook authentication verification failed: ' . $e->getMessage());
            return false;
        }
    }
}
