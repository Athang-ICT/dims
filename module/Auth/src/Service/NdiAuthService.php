<?php
/**
 * NDI Authentication Service
 * Handles OAuth2 token management and authentication
 */

namespace Auth\Service;

use Laminas\Http\Client as HttpClient;
use Laminas\Http\Request as HttpRequest;
use Exception;

class NdiAuthService
{
    /**
     * @var HttpClient
     */
    protected $httpClient;

    /**
     * @var object|null
     */
    protected $logger;

    /**
     * @var array NDI Configuration
     */
    protected $config;

    /**
     * @var array Token cache
     */
    protected $tokenCache = [];

    /**
     * Constructor
     * 
     * @param array $config NDI Configuration
     * @param object|null $logger Any logger object (optional)
     * @param HttpClient $httpClient
     */
    public function __construct($config, $logger = null, HttpClient $httpClient = null)
    {
        $this->config = $config;
        $this->logger = $logger;
        $this->httpClient = $httpClient ?? new HttpClient();
    }

    /**
     * Authenticate with NDI and get access token
     * 
     * @return string Access token
     * @throws Exception
     */
    public function authenticate()
    {
        try {
            // Log config for debugging
            $this->logger->info('NDI Authentication config check', [
                'url' => $this->config['authentication']['url'] ?? 'MISSING',
                'grant_type' => $this->config['authentication']['grant_type'] ?? 'MISSING',
                'client_id_length' => strlen($this->config['authentication']['client_id'] ?? ''),
                'client_secret_length' => strlen($this->config['authentication']['client_secret'] ?? ''),
            ]);

            // Check cache first
            $cacheKey = $this->getCacheKey();
            if (isset($this->tokenCache[$cacheKey]) && !$this->isTokenExpired($this->tokenCache[$cacheKey])) {
                $this->logger->info('Using cached NDI access token');
                return $this->tokenCache[$cacheKey]['access_token'];
            }

            $this->logger->info('Requesting new NDI access token', [
                'url' => $this->config['authentication']['url']
            ]);

            $this->httpClient->reset();
            $this->httpClient->setMethod(HttpRequest::METHOD_POST);
            $this->httpClient->setUri($this->config['authentication']['url']);
            $this->httpClient->setHeaders([
                'Content-Type' => 'application/json',
            ]);

            $authData = [
                'grant_type' => $this->config['authentication']['grant_type'],
                'client_id' => $this->config['authentication']['client_id'],
                'client_secret' => $this->config['authentication']['client_secret'],
            ];

            // Log the request (redact sensitive data)
            $this->logger->info('Sending NDI authentication request', [
                'url' => $this->config['authentication']['url'],
                'grant_type' => $authData['grant_type'],
                'client_id' => substr($authData['client_id'], 0, 10) . '...',
            ]);

            $this->httpClient->setRawBody(json_encode($authData));

            $response = $this->httpClient->send();

            if (!$response->isSuccess()) {
                $responseBody = $response->getBody();
                try {
                    $errorData = json_decode($responseBody, true);
                    $errorMsg = $errorData['error_description'] ?? $errorData['error'] ?? $responseBody;
                } catch (\Exception $e) {
                    $errorMsg = $responseBody;
                }
                
                $this->logger->error('NDI authentication failed', [
                    'status' => $response->getStatusCode(),
                    'error' => $errorMsg,
                    'body' => $responseBody
                ]);
                throw new Exception('NDI Authentication failed: ' . $response->getStatusCode() . ' - ' . $errorMsg);
            }

            $result = json_decode($response->getBody(), true);

            if (!isset($result['access_token'])) {
                $this->logger->error('Invalid NDI response - missing access_token', [
                    'response' => $result
                ]);
                throw new Exception('Invalid NDI response format');
            }

            // Cache the token
            $this->tokenCache[$cacheKey] = [
                'access_token' => $result['access_token'],
                'expires_in' => $result['expires_in'] ?? 3600,
                'timestamp' => time()
            ];

            $this->logger->info('Successfully obtained NDI access token', [
                'expires_in' => $result['expires_in'] ?? 3600
            ]);

            return $result['access_token'];

        } catch (Exception $e) {
            $this->logger->error('NDI authentication exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get HTTP client with authorization header
     * 
     * @return HttpClient
     * @throws Exception
     */
    public function getAuthorizedClient()
    {
        $token = $this->authenticate();
        
        $client = new HttpClient();
        $client->setHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $token
        ]);

        return $client;
    }

    /**
     * Check if token is expired
     * 
     * @param array $token Token data
     * @return bool
     */
    protected function isTokenExpired($token)
    {
        if (!isset($token['timestamp']) || !isset($token['expires_in'])) {
            return true;
        }

        // Refresh token 5 minutes before expiration
        $bufferTime = 300;
        $expirationTime = $token['timestamp'] + $token['expires_in'] - $bufferTime;

        return time() >= $expirationTime;
    }

    /**
     * Get cache key
     * 
     * @return string
     */
    protected function getCacheKey()
    {
        return md5(
            $this->config['authentication']['client_id'] . 
            $this->config['authentication']['client_secret']
        );
    }

    /**
     * Clear token cache
     */
    public function clearCache()
    {
        $this->tokenCache = [];
        $this->logger->info('NDI token cache cleared');
    }
}
