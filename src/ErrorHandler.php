<?php

namespace AgenDAV;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpException;
use Slim\Psr7\Response;

/**
 * Render custom error pages for unhandled exceptions and logs server.
 * In debug mode renders the exception details inline so stack traces show up.
 */
class ErrorHandler
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function __invoke(
        ServerRequestInterface $request,
        \Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails
    ): ResponseInterface {
        // Only HttpExceptions carry an HTTP status code automatically
        // Note: We set the status code 500 for all other exceptions here
        // (internal errors in Slim, Guzzle, AgenDAV itself)
        $code = $exception instanceof HttpException ? $exception->getCode() : 500;

        // Log server errors
        if ($logErrors && $code >= 500) {
            $this->logError($exception, $logErrorDetails);
        }

        if ($displayErrorDetails) {
            $body = sprintf(
                '<h1>%d %s</h1><pre>%s</pre>',
                $code,
                htmlspecialchars(get_class($exception) . ': ' . $exception->getMessage()),
                htmlspecialchars(sprintf('%s:%d', $exception->getFile(), $exception->getLine()))
            );
            $response = new Response();
            $response->getBody()->write($body);
            return $response->withStatus($code)->withHeader('Content-Type', 'text/html; charset=utf-8');
        }

        $templates = [
            sprintf('errors/%d.html', $code),
            sprintf('errors/%dx.html', intdiv($code, 10)),
            sprintf('errors/%dxx.html', intdiv($code, 100)),
            'errors/default.html',
        ];

        $body = $this->container->get('twig')->resolveTemplate($templates)->render([
            'code' => $code,
            'message' => $exception->getMessage(),
        ]);

        $response = new Response();
        $response->getBody()->write($body);
        return $response->withStatus($code);
    }

    /**
     * Pass errors to monolog
     */
    private function logError(\Throwable $exception, bool $withTrace): void
    {
        $message = sprintf(
            '%s: %s (%s:%d)',
            get_class($exception),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        );
        $context = $withTrace ? ['trace' => $exception->getTraceAsString()] : [];

        $this->container->get('monolog')->error($message, $context);
    }
}
