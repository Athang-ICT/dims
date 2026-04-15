<?php
namespace Auth;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;
use Laminas\Authentication\AuthenticationService;
use Laminas\ServiceManager\Factory\InvokableFactory;
use Laminas\Session\SessionManager;
use Auth\Factory\SessionManagerFactory;
use Auth\Storage\AuthStorage;
use Auth\Factory\AuthenticationServiceFactory;
use Auth\Service\NdiAuthService;
use Auth\Service\NdiUserService;
use Auth\Service\NdiWebhookService;
use Auth\Service\Factory\NdiAuthServiceFactory;
use Auth\Service\Factory\NdiUserServiceFactory;
use Auth\Service\Factory\NdiWebhookServiceFactory;
use Application\Factory\NatsServiceFactory;
use Auth\Service\NatsService;


return [
    'router' => [
        'routes' => [
            'auth' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/auth[/:action[/:id]]',
                    'constraints' => [
                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                        'id'     => '[a-zA-Z][a-zA-Z0-9_-]*',
                    ],
                    'defaults' => [
                        'controller' => Controller\AuthController::class,
                        'action'     => 'index',
                    ],
                ],
            ],
            'webhook' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/webhook[/:action[/:id]]',
                    'defaults' => [
                        'controller' => Controller\NdiController::class,
                        'action'     => 'webhook',
                    ],
                ],
            ],
            'ndi' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/ndi[/:action[/:id]]',
                    'constraints' => [
                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                        'id'     => '[a-zA-Z][a-zA-Z0-9_-]*',
                    ],
                    'defaults' => [
                        'controller' => Controller\NdiController::class,
                        'action'     => 'login',
                    ],
                ],
            ],
        ],
    ],
    'view_manager' => [
        'template_path_stack' => [
            __DIR__ . '/../view',
        ],
        'strategies' => [
            'ViewJsonStrategy',
        ],
    ],
    
    // NDI Configuration (V1.2)
    // Environment Variables (set in .env or Kubernetes Secrets):
    // - NDI_AUTH_URL, NDI_CLIENT_ID, NDI_CLIENT_SECRET
    // - NDI_REVOKE_ENDPOINT, NDI_VERIFIER_ENDPOINT, NDI_WEBHOOK_ENDPOINT
    // - NDI_WEBHOOK_ID, NDI_WEBHOOK_URL, NDI_WEBHOOK_TOKEN
    // - NATS_URL, NATS_SEED, NATS_ENABLED
    'ndi' => [
        // Revocation method: 'service' (new V1.2) or 'legacy' (old hardcoded)
        'revoke_method' => getenv('NDI_REVOKE_METHOD') ?: 'service',
        
        // Authentication configuration (OAuth2 Client Credentials)
        'authentication' => [
            'url' => getenv('NDI_AUTH_URL') ?: 'https://staging.bhutanndi.com/authentication/v1/authenticate',
            'grant_type' => 'client_credentials',
            'client_id' => getenv('NDI_CLIENT_ID') ?: '3tq7ho23g5risndd90a76jre5f',
            'client_secret' => getenv('NDI_CLIENT_SECRET') ?: '111rvn964mucumr6c3qq3n2poilvq5v92bkjh58p121nmoverquh',
        ],

        // API Endpoints (V1.2)
        'endpoints' => [
            'revoke_suspend' => getenv('NDI_REVOKE_ENDPOINT') ?: 'https://demo-client.bhutanndi.com/issuer/v1/revoke_suspend',
            'issue_credential' => getenv('NDI_ISSUE_CRED') ?: 'https://demo-client.bhutanndi.com/issuer/v1/issue-credential',
            'connection' => getenv('NDI_CONNECTION') ?: 'https://demo-client.bhutanndi.com/issuer/v1/connection',
            'verifier' => getenv('NDI_VERIFIER_ENDPOINT') ?: 'https://demo-client.bhutanndi.com/verifier/v1',
            'proof_request' => getenv('NDI_PROOF_REQUEST') ?: 'https://demo-client.bhutanndi.com/verifier/v1/proof-request',
            'webhook' => getenv('NDI_WEBHOOK_ENDPOINT') ?: 'https://demo-client.bhutanndi.com/webhook/v1',
            'webhook_register' => getenv('NDI_WEBHOOK_REGISTER') ?: 'https://demo-client.bhutanndi.com/webhook/v1/register',
            'webhook_subscribe' => getenv('NDI_WEBHOOK_SUBSCRIBE') ?: 'https://demo-client.bhutanndi.com/webhook/v1/subscribe',
            'webhook_unsubscribe' => getenv('NDI_WEBHOOK_UNSUBSCRIBE') ?: 'https://demo-client.bhutanndi.com/webhook/v1/unsubscribe',
        ],

        // Token configuration
        'token' => [
            'cache_enabled' => true,
            'cache_ttl' => 3600,
            'refresh_before_expiration' => 300,
        ],
        // Webhook configuration (V1.2)
        'webhook' => [
            // Use a new default ID so NDI does not keep an old registration pointing to /webhook.
            'id' => getenv('NDI_WEBHOOK_ID') ?: 'ATHANG-DEMIS-STAGING_ND-2026-09-30T12:00:00Z', // Unique ID for this webhook registration
            'url' => getenv('NDI_WEBHOOK_URL') ?: 'http://172.30.3.10:31880/ndi/webhook',
            'authentication' => [
                'type' => 'OAuth2',
                'version' => getenv('NDI_WEBHOOK_AUTH_VERSION') ?: 'v2',
                'data' => [
                    'token' => getenv('NDI_WEBHOOK_TOKEN'),
                ]
            ],
            'timeout' => 30,
            'retry_attempts' => 10,
            'retry_delay' => 2,
        ],
        // NATS Configuration (V1.2)
        'nats' => [
            'url' => getenv('NATS_URL') ?: 'wss://natsdemoclient.bhutanndi.com',
            'seed' => getenv('NATS_SEED'),
            'enabled' => getenv('NATS_ENABLED') ?: false,
        ],
        // Request configuration
        'request' => [
            'timeout' => 30,
            'verify_ssl' => !getenv('NDI_VERIFY_SSL') ?: true,
            'user_agent' => 'DIMS-NDI-Client/1.2',
        ],

        // Logging configuration
        'logging' => [
            'enabled' => true,
            'level' => getenv('NDI_LOG_LEVEL') ?: 'info',
            'log_requests' => getenv('NDI_LOG_REQUESTS') ?: false,
            'log_responses' => getenv('NDI_LOG_RESPONSES') ?: false,
        ],

        // Feature flags
        'features' => [
            'token_caching' => true,
            'webhook_verification' => true,
            'webhook_enabled' => true,
            'nats_enabled' => getenv('NATS_ENABLED') ?: false,
            'audit_logging' => true,
            'error_notifications' => true,
        ],
        
        // Credential Status Values (V1.2)
        'credential_statuses' => [
            'ACTIVE' => 'Active and can share proofs',
            'SUSPENDED' => 'Temporarily suspended, cannot share proofs',
            'REVOKED' => 'Permanently revoked, cannot share proofs',
        ],
    ],
    
    'service_manager' => [
        'factories' => [
            AuthStorage::class => InvokableFactory::class,
            SessionManager::class => SessionManagerFactory::class,
            NatsService::class => NatsServiceFactory::class,
            NdiAuthService::class => NdiAuthServiceFactory::class,
            NdiUserService::class => NdiUserServiceFactory::class,
            NdiWebhookService::class => NdiWebhookServiceFactory::class,
        ],
    ],
    'controllers' => [
        'factories' => [
            Controller\NdiController::class => Factory\NdiControllerFactory::class,
        ],
    ],
];
