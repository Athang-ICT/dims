<?php
/**
 * NDI User Management Service
 * Handles user revocation, suspension, and credential management
 */

namespace Auth\Service;

use Laminas\Http\Client as HttpClient;
use Laminas\Http\Request as HttpRequest;

use Exception;

class NdiUserService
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
     * User status constants
     * As per NDI V1.2: ACTIVE, SUSPENDED, REVOKED
     */
    const STATUS_REVOKED = 'REVOKED';
    const STATUS_SUSPENDED = 'SUSPENDED';
    const STATUS_ACTIVE = 'ACTIVE';
    const STATUS_RESUMED = 'RESUMED';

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
     * Revoke a user's credentials
     * 
     * @param string $revocationId NDI Revocation ID
     * @param string $userId System User ID
     * @param string $status Status to set (revoked|suspended)
     * @param array $metadata Additional metadata
     * 
     * @return array API Response
     * @throws Exception
     */
    public function revokeUser($revocationId, $userId, $status = self::STATUS_REVOKED, $metadata = [])
    {
        try {
            $this->logger->info('Initiating user revocation', [
                'revocation_id' => $revocationId,
                'user_id' => $userId,
                'status' => $status,
                'timestamp' => date('Y-m-d H:i:s')
            ]);

            // Validate status
            // Allowed transitions: ACTIVE -> SUSPENDED/REVOKED, SUSPENDED -> ACTIVE/REVOKED, REVOKED (no transitions)
            if (!in_array($status, [self::STATUS_REVOKED, self::STATUS_SUSPENDED, self::STATUS_ACTIVE])) {
                throw new Exception('Invalid status: ' . $status);
            }

            // Get authorized client
            $client = $this->authService->getAuthorizedClient();

            // Build request
            $endpoint = $this->config['endpoints']['revoke_suspend'];
            $uri = $endpoint . '?status=' . urlencode($status) . '&revocationId=' . urlencode($revocationId);

            $client->setMethod(HttpRequest::METHOD_POST);
            $client->setUri($uri);

            // Build payload
            $payload = [
                'revocation_id' => $revocationId,
                'user_id' => $userId,
                'status' => $status,
                'timestamp' => time(),
                'metadata' => $metadata
            ];

            $client->setRawBody(json_encode($payload));

            $this->logger->debug('Sending revocation request', [
                'uri' => $uri,
                'payload' => $payload
            ]);

            $response = $client->send();

            if (!$response->isSuccess()) {
                $this->logger->error('User revocation failed', [
                    'status_code' => $response->getStatusCode(),
                    'response_body' => $response->getBody(),
                    'revocation_id' => $revocationId
                ]);
                throw new Exception('Revocation failed: ' . $response->getStatusCode() . ' - ' . $response->getReasonPhrase());
            }

            $result = json_decode($response->getBody(), true);

            $this->logger->info('User revocation successful', [
                'revocation_id' => $revocationId,
                'user_id' => $userId,
                'status' => $status,
                'response' => $result
            ]);

            return [
                'success' => true,
                'revocation_id' => $revocationId,
                'user_id' => $userId,
                'status' => $status,
                'ndi_response' => $result,
                'timestamp' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            $this->logger->error('User revocation exception: ' . $e->getMessage(), [
                'revocation_id' => $revocationId,
                'user_id' => $userId
            ]);
            throw $e;
        }
    }

    /**
     * Suspend a user's credentials (temporary)
     * 
     * @param string $revocationId
     * @param string $userId
     * @param array $metadata
     * 
     * @return array API Response
     * @throws Exception
     */
    public function suspendUser($revocationId, $userId, $metadata = [])
    {
        return $this->revokeUser($revocationId, $userId, self::STATUS_SUSPENDED, $metadata);
    }

    /**
     * Resume a suspended user's credentials
     * 
     * @param string $revocationId
     * @param string $userId
     * @param array $metadata
     * 
     * @return array API Response
     * @throws Exception
     */
    public function resumeUser($revocationId, $userId, $metadata = [])
    {
        try {
            $this->logger->info('Initiating user resumption', [
                'revocation_id' => $revocationId,
                'user_id' => $userId
            ]);

            $client = $this->authService->getAuthorizedClient();

            $endpoint = $this->config['endpoints']['resume'] ?? $this->config['endpoints']['revoke_suspend'];
            $uri = $endpoint . '?status=' . urlencode(self::STATUS_RESUMED) . '&revocationId=' . urlencode($revocationId);

            $client->setMethod(HttpRequest::METHOD_POST);
            $client->setUri($uri);

            $payload = [
                'revocation_id' => $revocationId,
                'user_id' => $userId,
                'status' => self::STATUS_RESUMED,
                'timestamp' => time(),
                'metadata' => $metadata
            ];

            $client->setRawBody(json_encode($payload));

            $response = $client->send();

            if (!$response->isSuccess()) {
                $this->logger->error('User resumption failed', [
                    'status_code' => $response->getStatusCode(),
                    'response_body' => $response->getBody()
                ]);
                throw new Exception('Resumption failed: ' . $response->getStatusCode());
            }

            $result = json_decode($response->getBody(), true);

            $this->logger->info('User resumption successful', [
                'revocation_id' => $revocationId,
                'user_id' => $userId
            ]);

            return [
                'success' => true,
                'revocation_id' => $revocationId,
                'user_id' => $userId,
                'status' => self::STATUS_RESUMED,
                'ndi_response' => $result,
                'timestamp' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            $this->logger->error('User resumption exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get user credential status
     * 
     * @param string $revocationId
     * 
     * @return array Status information
     * @throws Exception
     */
    public function getUserStatus($revocationId)
    {
        try {
            $this->logger->info('Fetching user status', [
                'revocation_id' => $revocationId
            ]);

            $client = $this->authService->getAuthorizedClient();

            $endpoint = $this->config['endpoints']['user_status'] ?? $this->config['endpoints']['verifier'];
            $uri = $endpoint . '/user/' . urlencode($revocationId);

            $client->setMethod(HttpRequest::METHOD_GET);
            $client->setUri($uri);

            $response = $client->send();

            if (!$response->isSuccess()) {
                $this->logger->error('Failed to fetch user status', [
                    'status_code' => $response->getStatusCode()
                ]);
                throw new Exception('Failed to fetch user status: ' . $response->getStatusCode());
            }

            $result = json_decode($response->getBody(), true);

            $this->logger->info('User status fetched successfully', [
                'revocation_id' => $revocationId,
                'status' => $result['status'] ?? 'unknown'
            ]);

            return $result;

        } catch (Exception $e) {
            $this->logger->error('Get user status exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Verify user credentials
     * 
     * @param string $revocationId
     * @param array $credentialData
     * 
     * @return array Verification result
     * @throws Exception
     */
    public function verifyCredentials($revocationId, $credentialData = [])
    {
        try {
            $this->logger->info('Verifying user credentials', [
                'revocation_id' => $revocationId
            ]);

            $client = $this->authService->getAuthorizedClient();

            $endpoint = $this->config['endpoints']['verifier'];
            $uri = $endpoint . '/verify';

            $client->setMethod(HttpRequest::METHOD_POST);
            $client->setUri($uri);

            $payload = [
                'revocation_id' => $revocationId,
                'credential_data' => $credentialData,
                'timestamp' => time()
            ];

            $client->setRawBody(json_encode($payload));

            $response = $client->send();

            if (!$response->isSuccess()) {
                $this->logger->error('Credential verification failed', [
                    'status_code' => $response->getStatusCode()
                ]);
                return [
                    'valid' => false,
                    'reason' => 'verification_failed',
                    'status_code' => $response->getStatusCode()
                ];
            }

            $result = json_decode($response->getBody(), true);

            $this->logger->info('Credentials verified', [
                'revocation_id' => $revocationId,
                'valid' => $result['valid'] ?? false
            ]);

            return $result;

        } catch (Exception $e) {
            $this->logger->error('Credential verification exception: ' . $e->getMessage());
            throw $e;
        }
    }
}
