<?php
/**
 * NDI Configuration Factory
 * Creates NDI service instances with proper configuration
 */

namespace Auth\Service\Factory;

use Auth\Service\NdiAuthService;
use Auth\Service\NdiUserService;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Log\LoggerInterface;

class NdiAuthServiceFactory implements FactoryInterface
{
    /**
     * @param ContainerInterface $container
     * @param string $requestedName
     * @param array|null $options
     * @return NdiAuthService
     */
    public function __invoke(ContainerInterface $container, $requestedName, array $options = null)
    {
        $config = $container->get('config');
        $ndiConfig = $config['ndi'] ?? [];

        // Get logger
        $logger = $container->has(LoggerInterface::class) 
            ? $container->get(LoggerInterface::class)
            : $container->get('Laminas\Log');

        // Create and return service
        return new NdiAuthService($ndiConfig, $logger);
    }
}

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

        // Get logger
        $logger = $container->has(LoggerInterface::class)
            ? $container->get(LoggerInterface::class)
            : $container->get('Laminas\Log');

        // Create and return service
        return new NdiUserService($authService, $ndiConfig, $logger);
    }
}
