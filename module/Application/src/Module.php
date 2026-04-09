<?php

/**
 * @see       https://github.com/laminas/laminas-mvc-skeleton for the canonical source repository
 * @copyright https://github.com/laminas/laminas-mvc-skeleton/blob/master/COPYRIGHT.md
 * @license   https://github.com/laminas/laminas-mvc-skeleton/blob/master/LICENSE.md New BSD License
 */

declare(strict_types=1);

namespace Application;

use Laminas\Http\PhpEnvironment\Request as HttpRequest;
use Laminas\Http\Response as HttpResponse;
use Laminas\Mvc\MvcEvent;

class Module
{
    public function onBootstrap(MvcEvent $e) : void
    {
        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }

        $app = $e->getApplication();
        $eventManager = $app->getEventManager();

        $eventManager->attach(MvcEvent::EVENT_ROUTE, function (MvcEvent $event) : void {
            $request = $event->getRequest();
            $response = $event->getResponse();

            if (! $request instanceof HttpRequest || ! $response instanceof HttpResponse) {
                return;
            }

            $path = (string) $request->getUri()->getPath();
            $isWebhookPath = preg_match('#/(?:dims/public/)?webhook(?:/.*)?$#i', $path) === 1;

            $headers = $request->getHeaders();
            $blockedHeaders = [
                'X-Original-URL',
                'X-Rewrite-URL',
                'X-Host',
                'X-HTTP-Method-Override',
            ];

            foreach ($blockedHeaders as $headerName) {
                if (! $isWebhookPath && $headers->has($headerName) && trim((string) $headers->get($headerName)->getFieldValue()) !== '') {
                    $response->setStatusCode(403);
                    $response->setContent('Forbidden');
                    $event->stopPropagation(true);
                    return;
                }
            }

            if (preg_match('#(?:\.\./|%2e%2e%2f|%2e%2e/|%2f\.\.%2f)#i', $path)) {
                $response->setStatusCode(403);
                $response->setContent('Forbidden');
                $event->stopPropagation(true);
            }
        }, 1000);

        $eventManager->attach(MvcEvent::EVENT_FINISH, function (MvcEvent $event) : void {
            $request = $event->getRequest();
            $response = $event->getResponse();
            if (! $request instanceof HttpRequest || ! $response instanceof HttpResponse) {
                return;
            }

            $headers = $response->getHeaders();
            if ($headers->has('X-Powered-By')) {
                $headers->removeHeader($headers->get('X-Powered-By'));
            }
            if ($headers->has('Server')) {
                $headers->removeHeader($headers->get('Server'));
            }
            if ($headers->has('Last-Modified')) {
                $headers->removeHeader($headers->get('Last-Modified'));
            }
            if ($headers->has('ETag')) {
                $headers->removeHeader($headers->get('ETag'));
            }
            $contentType = $headers->has('Content-Type')
                ? strtolower((string) $headers->get('Content-Type')->getFieldValue())
                : '';
            $isHtmlResponse = $contentType === '' || strpos($contentType, 'text/html') !== false;

            if ($isHtmlResponse) {
                $nonce = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
                $csp = "default-src 'self'; "
                    . "script-src 'self' 'nonce-{$nonce}'; "
                    . "style-src 'self' 'nonce-{$nonce}'; "
                    . "style-src-attr 'unsafe-inline'; "
                    . "img-src 'self' data: blob:; "
                    . "font-src 'self' data:; "
                    . "connect-src 'self'; "
                    . "frame-ancestors 'self'; "
                    . "base-uri 'self'; "
                    . "form-action 'self'";

                if ($headers->has('Content-Security-Policy')) {
                    $headers->removeHeader($headers->get('Content-Security-Policy'));
                }
                $headers->addHeaderLine('Content-Security-Policy', $csp);

                $body = (string) $response->getContent();
                if ($body !== '') {
                    $nonceAttr = ' nonce="' . $nonce . '"';
                    $body = preg_replace('/<script\b(?![^>]*\bnonce=)/i', '<script' . $nonceAttr, $body);
                    $body = preg_replace('/<style\b(?![^>]*\bnonce=)/i', '<style' . $nonceAttr, $body);
                    if (is_string($body)) {
                        $response->setContent($body);
                    }
                }
            }

            if (! $headers->has('Cache-Control')) {
                $headers->addHeaderLine('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            }

            if (! $headers->has('Pragma')) {
                $headers->addHeaderLine('Pragma', 'no-cache');
            }

            if (! $headers->has('Expires')) {
                $headers->addHeaderLine('Expires', '0');
            }
        }, -1000);
    }

    public function getConfig() : array
    {
        return include __DIR__ . '/../config/module.config.php';
    }
}
