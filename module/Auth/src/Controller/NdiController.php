<?php
namespace Auth\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Interop\Container\ContainerInterface;
use Laminas\Http\Client as HttpClient;
use Laminas\Http\Request as HttpRequest;
use Laminas\Db\Adapter\Adapter as DbAdapter;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\Writer\PngWriter;
use Auth\Service\NdiAuthService;
use Auth\Service\NdiWebhookService;
use Administration\Model as Administration;
use Academic\Model as Academic;
use Hr\Model as Hr;
use Laminas\View\Model\JsonModel;

class NdiController extends AbstractActionController
{
    private $container;
    private $dbAdapter;
    private $ndiAuthService;
    private $ndiWebhookService;
    private $config;
    protected $webhookPayload;
    protected $proofRequestPayload;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
        $this->dbAdapter = $this->container->get(DbAdapter::class);
        
        // Services will be lazy-loaded when needed
        $this->ndiAuthService = null;
        $this->ndiWebhookService = null;
        
        // Get configuration
        $this->config = $this->container->get('config');
        $ndiConfig = $this->config['ndi'] ?? [];
        
        // Webhook payload from config
        $this->webhookPayload = [
            'webhookId' => $ndiConfig['webhook']['id'] ?? 'ATHANG-DEMIS-STAGING_ND-03',
            'webhookURL' => $ndiConfig['webhook']['url'] ?? 'https://693e-150-228-179-191.ngrok-free.app/dims/public/ndi/webhook',
            'authentication' => [
                'type' => 'OAuth2',
                'version' => 'v1',
                'data' => $ndiConfig['authentication'] ?? []
            ]
        ];

        $this->proofRequestPayload = [
            'purpose' => 'login',
            'proofName' => 'Verify Foundational ID',
            'proofAttributes' => [
                [
                    'name' => 'ID Number',
                    'restrictions' => [
                        [
                            'schema_name' => 'https://dev-schema.ngotag.com/schemas/c7952a0a-e9b5-4a4b-a714-1e5d0a1ae076',
                        ]
                    ]
                ]
            ]
        ];
    }

    public function getDefinedTable($table)
    {
        $definedTable = $this->container->get($table);
        return $definedTable;
    }
    
    /**
     * Lazy-load NDI Auth Service
     */
    private function getNdiAuthService()
    {
        if ($this->ndiAuthService === null) {
            $this->ndiAuthService = $this->container->get(NdiAuthService::class);
        }
        return $this->ndiAuthService;
    }
    
    /**
     * Lazy-load NDI Webhook Service
     */
    private function getNdiWebhookService()
    {
        if ($this->ndiWebhookService === null) {
            $this->ndiWebhookService = $this->container->get(NdiWebhookService::class);
        }
        return $this->ndiWebhookService;
    }

    /**
     * Generate access token to use the Swagger APIs
     */
    private function authenticate($authData = null)
    {
        return $this->getNdiAuthService()->authenticate();
    }

    /** 
     * LOGIN VIA NDI-SCAN QR CODE SCANNER 
     */
    public function loginAction()
    {
        // Render immediately; QR generation and proof request now happen via AJAX for faster navigation
        $viewModel = new ViewModel([
            'title' => 'NDI-QRCODE',
        ]);
        $viewModel->setTemplate('ndi/ndi/login');
        $viewModel->setTerminal(false);
        return $viewModel;
    }

    /**
     * Generate the proof request payload and QR code for NDI login (AJAX entry point)
     */
    public function logindataAction()
    {
        try {
            $accessToken = $this->authenticate($this->webhookPayload['authentication']['data'] ?? []);

            if (!$accessToken) {
                return new JsonModel([
                    'success' => false,
                    'message' => 'Unable to authenticate with NDI.',
                ]);
            }

            $this->registerWebhook($accessToken, $this->webhookPayload);
            $responsePR = $this->proofRequest($accessToken, $this->proofRequestPayload);

            $requesturl = $responsePR['data']['proofRequestURL'] ?? null;
            $reqthreadId = $responsePR['data']['proofRequestThreadId'] ?? null;
            $deeplinkURL = $responsePR['data']['deepLinkURL'] ?? null;

            if (!$requesturl || !$reqthreadId) {
                return new JsonModel([
                    'success' => false,
                    'message' => 'Proof request could not be created.',
                ]);
            }

            $this->subscribeWebhook($accessToken, $this->webhookPayload['webhookId'], $reqthreadId);

            $result = Builder::create()
                ->writer(new PngWriter())
                ->writerOptions([])
                ->data($requesturl)
                ->encoding(new Encoding('UTF-8'))
                ->errorCorrectionLevel(new ErrorCorrectionLevelHigh())
                ->size(185)
                ->margin(10)
                ->build();

            $qrCodeDataUri = $result->getDataUri();

            return new JsonModel([
                'success' => true,
                'qrCode' => $qrCodeDataUri,
                'accessToken' => $accessToken,
                'reqThreadId' => $reqthreadId,
                'deeplink' => $deeplinkURL,
            ]);
        } catch (\Throwable $e) {
            error_log('[NDI logindataAction] Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            return new JsonModel([
                'success' => false,
                'message' => 'Unable to generate QR right now.',
                'debug' => $e->getMessage(),
            ]);
        }
    }

    /**
     * WEBHOOK-HANDLING
     */
    public function webhookAction()
    {
        header('Content-Type: application/json');
        error_log('[NDI Webhook] webhookAction called');
        $request = $this->getRequest();
        if (!$request->isPost()) {
            $response = $this->getResponse();
            $response->setStatusCode(405);
            $response->setContent('');
            return $response;
        }
        $body = file_get_contents("php://input");
        error_log('[NDI Webhook] Raw body: ' . $body);
        if($body){
            http_response_code(202);
        }else{
            $response = $this->getResponse();
            $response->setStatusCode(400);
            $response->setContent('');
            return $response;
        }
        $presentationResult = json_decode($body, true);
        error_log('[NDI Webhook] Decoded payload: ' . json_encode($presentationResult));
        
        // Use NDI Auth Service
        $accessToken = $this->authenticate();
        if ($presentationResult && isset($presentationResult['type'])) {
            // error_log removed
            switch ($presentationResult['type']) {
                // ==================== PROOF REQUEST RESPONSES ====================
                case 'present-proof/presentation-result':
                    if (isset($presentationResult['verification_result']) && $presentationResult['verification_result'] === 'ProofValidated') {
                        // error_log removed
                        
                        // Login flow only: extract cid from presented attributes.
                        $cid = null;
                        
                        // Check for cid across common NDI payload shapes.
                        if (isset($presentationResult['requested_presentation']['revealed_attrs']['cid'][0]['value'])) {
                            $cid = $presentationResult['requested_presentation']['revealed_attrs']['cid'][0]['value'];
                        } elseif (isset($presentationResult['requested_presentation']['revealed_attrs']['ID Number'][0]['value'])) {
                            $cid = $presentationResult['requested_presentation']['revealed_attrs']['ID Number'][0]['value'];
                        } elseif (isset($presentationResult['requested_presentation']['revealed_attrs']['id_number'][0]['value'])) {
                            $cid = $presentationResult['requested_presentation']['revealed_attrs']['id_number'][0]['value'];
                        } elseif (isset($presentationResult['revealed_attrs']['cid'])) {
                            $cid = $presentationResult['revealed_attrs']['cid'];
                        } elseif (isset($presentationResult['revealed_attrs']['ID Number'])) {
                            $cid = $presentationResult['revealed_attrs']['ID Number'];
                        } elseif (isset($presentationResult['revealed_attrs']['id_number'])) {
                            $cid = $presentationResult['revealed_attrs']['id_number'];
                        }
                        if ($cid) {
                            // error_log removed
                            $thid = $presentationResult['thid'] ?? ($presentationResult['threadId'] ?? null);
                            if (!$thid) {
                                $response = $this->getResponse();
                                $response->setStatusCode(202);
                                $response->setContent('');
                                return $response;
                            }
                            try {
                                $user = $this->getDefinedTable(Administration\UsersTable::class)->get(array('cid' => $cid));
                                
                                if ($user && isset($user[0])) {
                                    $userData = $user[0];
                                    $userId = $userData['id'];
                                    
                                    // Create persistent NDI session record with serialized user data
                                    try {
                                        $sessionData = new \stdClass();
                                        foreach ($userData as $key => $value) {
                                            if ($key !== 'password' && $key !== 'salt') {
                                                $sessionData->$key = $value;
                                            }
                                        }
                                        
                                        $connection = $this->dbAdapter->getDriver()->getConnection();
                                        $statement = $connection->prepare("
                                            INSERT INTO ndi_session (thid, user_id, monk_id, session_data, status, created_at, updated_at) 
                                            VALUES (?, ?, ?, ?, 'active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                                            ON DUPLICATE KEY UPDATE 
                                            user_id = ?, 
                                            session_data = ?,
                                            status = 'active',
                                            updated_at = CURRENT_TIMESTAMP
                                        ");
                                        // Keep using ndi_session.monk_id column as session identifier storage.
                                        $statement->execute(array($thid, $userId, (string)$cid, json_encode($sessionData), $userId, json_encode($sessionData)));
                                        // error_log removed
                                    } catch (\Exception $dbError) {
                                        // error_log removed
                                    }
                                    
                                    // Update login statistics in sys_users
                                    $login = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($userId, 'logins');
                                    $loginData = array(
                                        'id' => $userId,
                                        'last_login' => date('Y-m-d H:i:s'),
                                        'last_accessed_ip' => !empty($_SERVER['HTTP_CLIENT_IP']) ? $_SERVER['HTTP_CLIENT_IP'] : (!empty($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : $_SERVER['REMOTE_ADDR']),
                                        'logins' => $login + 1
                                    );
                                    $this->getDefinedTable(Administration\UsersTable::class)->save($loginData);
                                    
                                    // error_log removed
                                } else {
                                    // error_log removed
                                }
                            } catch (\Exception $e) {
                                // error_log removed
                            }
                            
                            // Return response
                            $response = $this->getResponse();
                            $response->setStatusCode(202);
                            $response->setContent('');
                            return $response;
                        }
                    } else {
                        // error_log removed
                    }
                    break;
                    
                case 'present-proof/rejected':
                    // error_log removed
                    http_response_code(202);
                    break;
                // ==================== RELATIONSHIP/CONNECTION RESPONSES ====================
                case 'relationship-status/accepted':
                    // error_log removed
                    
                    $relationshipDid = $presentationResult['relationshipDid'] ?? null;
                    $thid = $presentationResult['thid'] ?? null;
                    
                    if ($relationshipDid && $thid) {
                        // Store new relationship in database
                        // error_log removed
                        // Add your database insert logic here
                        // Example:
                        // $this->getDefinedTable(Administration\NdiRelationshipTable::class)->save([
                        //     'relationship_did' => $relationshipDid,
                        //     'thread_id' => $thid,
                        //     'status' => 'accepted',
                        //     'created' => date('Y-m-d H:i:s')
                        // ]);
                    }
                    http_response_code(202);
                    break;
                    
                case 'relationship-status/reused':
                    // error_log removed
                    
                    $relationshipDid = $presentationResult['relationshipDid'] ?? null;
                    if ($relationshipDid) {
                        // Update existing relationship timestamp
                        // error_log removed
                        // Add your database update logic here
                    }
                    http_response_code(202);
                    break;
                
                // ==================== DEFAULT/UNKNOWN ====================
                default:
                    // error_log removed
                    http_response_code(202);
                    break;
            }
        }
        
        // Return Response object to prevent view rendering - this is an API endpoint
        $response = $this->getResponse();
        $response->setStatusCode(202);
        $response->setContent('');
        return $response;
    }
    
    /**
     * Check login status - retrieves NDI session from database and creates PHP session
     */
    public function checkLoginStatusAction()
    {
        
        try {
            $authService = new \Laminas\Authentication\AuthenticationService();
            // First check if already authenticated
            if ($authService->hasIdentity()) {
                $identity = $authService->getIdentity();
                $role = $identity->role;
                
                // error_log removed
                
                // Determine redirect based on role
                $redirect = '/dims/public/application';
                switch($role) {
                    case 2:
                    case 3:
                        $redirect = '/dims/public/application/panel3';
                        break;
                    case 4:
                    case 5:
                        $redirect = '/dims/public/application/panel2';
                        break;
                    case 6:
                    case 7:
                    case 8:
                    case 99:
                    case 100:
                        $redirect = '/dims/public/application/panel1';
                        break;
                    default:
                        $redirect = '/dims/public/application/panel1';
                        break;
                }
                
                return new JsonModel([
                    'status' => 'authenticated',
                    'redirect' => $redirect,
                    'role' => $role,
                    'message' => 'Login successful'
                ]);
            }
            
            // Get threadId from POST data
            $threadId = $this->params()->fromPost('threadId') ?? $this->params()->fromQuery('threadId');
            
            if (!$threadId) {
                // error_log removed
                return new JsonModel([
                    'status' => 'processing',
                    'message' => 'Validating identity...'
                ]);
            }
            
            // error_log removed
            
            // Query database for NDI session record
            $connection = $this->dbAdapter->getDriver()->getConnection();
            $statement = $connection->prepare("
                SELECT user_id, session_data, status 
                FROM ndi_session 
                WHERE thid = ? AND status = 'active'
                LIMIT 1
            ");
            $result = $statement->execute(array($threadId));
            $row = $result->current();
            
            if ($row) {
                // error_log removed
                
                // Retrieve and deserialize session data
                $sessionData = json_decode($row['session_data'], true);
                
                if ($sessionData) {
                    // Convert array back to object and create PHP session
                    $sessionObj = (object)$sessionData;
                    
                    $storage = $authService->getStorage();
                    $storage->write($sessionObj);
                    
                    // error_log removed
                    
                    // Determine redirect based on role
                    $role = $sessionObj->role;
                    $redirect = '/dims/public/application';
                    
                    switch($role) {
                        case 2:
                        case 3:
                            $redirect = '/dims/public/application/panel3';
                            break;
                        case 4:
                        case 5:
                            $redirect = '/dims/public/application/panel2';
                            break;
                        case 6:
                        case 7:
                        case 8:
                        case 99:
                        case 100:
                            $redirect = '/dims/public/application/panel1';
                            break;
                        default:
                            $redirect = '/dims/public/application/panel1';
                            break;
                    }
                    
                    // error_log removed
                    
                    return new JsonModel([
                        'status' => 'authenticated',
                        'redirect' => $redirect,
                        'role' => $role,
                        'message' => 'Login successful'
                    ]);
                } else {
                    // error_log removed
                    return new JsonModel([
                        'status' => 'error',
                        'message' => 'Session data corrupted'
                    ]);
                }
            } else {
                // Webhook may be delayed/missed; fallback to verifier status polling.
                $accessToken = $this->authenticate();
                if ($accessToken) {
                    try {
                        $statusClient = new HttpClient();
                        $statusClient->setHeaders([
                            'Authorization' => 'Bearer ' . $accessToken,
                            'Content-Type' => 'application/json',
                        ]);
                        $statusClient->setMethod(HttpRequest::METHOD_GET);
                        $statusClient->setUri('https://demo-client.bhutanndi.com/verifier/v1/proof-request?id=10&threadId=' . urlencode((string)$threadId) . '&page=1&pageSize=10');

                        $statusResponse = $statusClient->send();
                        if ($statusResponse->isSuccess()) {
                            $statusPayload = json_decode($statusResponse->getBody(), true);
                            $proofStatus = $statusPayload['data']['status'] ?? null;

                            if ($proofStatus === 'verificationFailed') {
                                return new JsonModel([
                                    'status' => 'failed',
                                    'message' => 'Proof verification failed. Please try again.'
                                ]);
                            }

                            if ($proofStatus === 'done') {
                                $cid = null;
                                if (isset($statusPayload['data']['requested_presentation']['revealed_attrs']['cid'][0]['value'])) {
                                    $cid = $statusPayload['data']['requested_presentation']['revealed_attrs']['cid'][0]['value'];
                                } elseif (isset($statusPayload['data']['requested_presentation']['revealed_attrs']['ID Number'][0]['value'])) {
                                    $cid = $statusPayload['data']['requested_presentation']['revealed_attrs']['ID Number'][0]['value'];
                                } elseif (isset($statusPayload['data']['requested_presentation']['revealed_attrs']['id_number'][0]['value'])) {
                                    $cid = $statusPayload['data']['requested_presentation']['revealed_attrs']['id_number'][0]['value'];
                                } elseif (isset($statusPayload['data']['revealed_attrs']['cid'])) {
                                    $cid = $statusPayload['data']['revealed_attrs']['cid'];
                                } elseif (isset($statusPayload['data']['revealed_attrs']['ID Number'])) {
                                    $cid = $statusPayload['data']['revealed_attrs']['ID Number'];
                                } elseif (isset($statusPayload['data']['revealed_attrs']['id_number'])) {
                                    $cid = $statusPayload['data']['revealed_attrs']['id_number'];
                                }

                                if ($cid) {
                                    error_log('[NDI DEBUG] Entering user lookup for CID: ' . print_r($cid, true) . ' and threadId: ' . print_r($threadId, true));
                                    $user = $this->getDefinedTable(Administration\UsersTable::class)->get(array('cid' => $cid));
                                    error_log('[NDI DEBUG] User lookup result: ' . json_encode($user));
                                    if ($user && isset($user[0])) {
                                        $userData = $user[0];
                                        $userId = $userData['id'];

                                        $sessionData = new \stdClass();
                                        foreach ($userData as $key => $value) {
                                            if ($key !== 'password' && $key !== 'salt') {
                                                $sessionData->$key = $value;
                                            }
                                        }

                                        $saveStmt = $connection->prepare("\n                                            INSERT INTO ndi_session (thid, user_id, monk_id, session_data, status, created_at, updated_at)\n                                            VALUES (?, ?, ?, ?, 'active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)\n                                            ON DUPLICATE KEY UPDATE\n                                            user_id = ?,\n                                            session_data = ?,\n                                            status = 'active',\n                                            updated_at = CURRENT_TIMESTAMP\n                                        ");
                                        $saveStmt->execute(array($threadId, $userId, (string)$cid, json_encode($sessionData), $userId, json_encode($sessionData)));

                                        $storage = $authService->getStorage();
                                        $storage->write($sessionData);

                                        $role = $sessionData->role;
                                        $redirect = '/dims/public/application/panel1';
                                        switch($role) {
                                            case 2:
                                            case 3:
                                                $redirect = '/dims/public/application/panel3';
                                                break;
                                            case 4:
                                            case 5:
                                                $redirect = '/dims/public/application/panel2';
                                                break;
                                            case 6:
                                            case 7:
                                            case 8:
                                            case 99:
                                            case 100:
                                                $redirect = '/dims/public/application/panel1';
                                                break;
                                        }

                                        return new JsonModel([
                                            'status' => 'authenticated',
                                            'redirect' => $redirect,
                                            'role' => $role,
                                            'message' => 'Login successful'
                                        ]);
                                    }
                                }
                                // Always redirect to login page if user not found
                                $redirect = '/dims/public/ndi/login';
                                return new JsonModel([
                                    'status' => 'failed',
                                    'message' => 'User not found for provided credentials.'
                                ]);
                            }
                        }
                    } catch (\Exception $e) {
                        // Keep returning processing below.
                    }
                }

                return new JsonModel([
                    'status' => 'processing',
                    'message' => 'Validating identity...'
                ]);
            }
            
        } catch (\Exception $e) {
            // error_log removed
            return new JsonModel([
                'status' => 'error',
                'message' => 'Error checking login: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * REGISTER TO WEBHOOK
     */
    private function registerWebhook($accessToken, $webhookPayload)
    {   
        return $this->getNdiWebhookService()->registerWebhook(
            $webhookPayload['webhookId'],
            $webhookPayload['webhookURL'],
            $webhookPayload['authentication']
        );
    }

    /**
     * SUBSCRIBE TO WEBHOOK
     */
    private function subscribeWebhook($accessToken, $webhookId, $reqthreadId)
    {
        return $this->getNdiWebhookService()->subscribeToWebhook($webhookId, $reqthreadId);
    }

    /**
     * UNSUBSCRIBE FROM WEBHOOK
     */
    private function unsubscribeWebhook($accessToken, $reqthreadId)
    {
        return $this->getNdiWebhookService()->unsubscribeFromWebhook($reqthreadId);
    }

    /**
     * CREATING PROOF REQUEST-POST
     */
    public function proofRequest($accessToken, $proofRequestPayload)
    {
        $proofreqClient = new HttpClient();
        $proofreqClient->setHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $accessToken
        ]);
        $proofreqClient->setMethod(HttpRequest::METHOD_POST);
        $proofreqClient->setUri('https://demo-client.bhutanndi.com/verifier/v1/proof-request');
        $proofreqClient->setRawBody(json_encode($proofRequestPayload));

        error_log('[NDI Proof Request] Request Payload: ' . json_encode($proofRequestPayload, JSON_PRETTY_PRINT));

        $proofreqResponse = $proofreqClient->send();
        error_log('[NDI Proof Request] Response Status: ' . $proofreqResponse->getStatusCode());
        error_log('[NDI Proof Request] Response Body: ' . $proofreqResponse->getBody());
        if ($proofreqResponse->isSuccess()) {
            $result = json_decode($proofreqResponse->getBody(), true);
            return $result;
        } else {
            $statusCode = $proofreqResponse->getStatusCode();
            $error = $proofreqResponse->getBody();
            throw new \Exception('Proof request failed: ' . $statusCode . ' - ' . $error);
        }
    }
}
