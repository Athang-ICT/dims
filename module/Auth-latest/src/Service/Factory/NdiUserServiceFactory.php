<?php
/**
 * NDI User Service Factory
 * Creates NdiUserService instances with proper configuration
 */

namespace Auth\Service\Factory;

use Auth\Service\NdiAuthService;
use Auth\Service\NdiUserService;
use Auth\Service\DummyLogger;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;

class NdiUserServiceFactory implements FactoryInterface
{
    /**
     * @param ContainerInterface $container
     * @param string $requestedName
     * @param array|null $options
     * @return NdiUserService
     */
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $config = $container->get('config');
        $ndiConfig = $config['ndi'] ?? [];

        // Get authentication service
        $authService = $container->get(NdiAuthService::class);

        // Get logger if available, otherwise use DummyLogger
        $logger = null;
        if ($container->has('Laminas\\Logging\\Logger')) {
            $logger = $container->get('Laminas\Logging\Logger');
        } else {
            $logger = new DummyLogger();
        }

        // Create and return service
        return new NdiUserService($authService, $ndiConfig, $logger);
    }
}
