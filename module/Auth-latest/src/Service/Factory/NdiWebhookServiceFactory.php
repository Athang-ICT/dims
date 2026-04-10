<?php
/**
 * NDI Webhook Service Factory
 * Creates NdiWebhookService instances with proper configuration
 */

namespace Auth\Service\Factory;

use Auth\Service\NdiAuthService;
use Auth\Service\NdiWebhookService;
use Auth\Service\DummyLogger;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;

class NdiWebhookServiceFactory implements FactoryInterface
{
    /**
     * @param ContainerInterface $container
     * @param string $requestedName
     * @param array|null $options
     * @return NdiWebhookService
     */
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $config = $container->get('config');
        $ndiConfig = $config['ndi'] ?? [];

        // Get authentication service
        $authService = $container->get(NdiAuthService::class);

        // Get logger if available, otherwise use DummyLogger
        $logger = null;
        if ($container->has('Laminas\Logging\Logger')) {
            $logger = $container->get('Laminas\Logging\Logger');
        } else {
            $logger = new DummyLogger();
        }

        // Create and return service
        return new NdiWebhookService($authService, $ndiConfig, $logger);
    }
}
