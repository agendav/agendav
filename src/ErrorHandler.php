<?php

namespace AgenDAV;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Random\RandomException;
use Slim\Exception\HttpException;
use Slim\Psr7\Response;

/**
 * Logs unhandled exceptions and renders the error pages.
 *
 * - The log level decides what is logged: server errors at level error,
 *   client errors (404, 401, …) at level debug
 * - The log.trace setting decides if the stack trace is logged
 * - The debug setting decides what the error page shows: details (class,
 *   message, file:line) below the generic text, never the stack trace
 *
 * Slim passes its own logErrors/logErrorDetails flags as further arguments,
 * they are ignored on purpose.
 */
class ErrorHandler
{
    public function __construct(private ContainerInterface $container)
    {
    }

    /**
     * Log the exception and render the error page
     *
     * @param ServerRequestInterface $request
     * @param \Throwable $exception
     * @param bool $displayErrorDetails Show exception details on the page (debug setting)
     * @return ResponseInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws RandomException
     */
    public function __invoke(
        ServerRequestInterface $request,
        \Throwable $exception,
        bool $displayErrorDetails
    ): ResponseInterface {
        // Only HttpExceptions carry an HTTP status code automatically
        // Note: We set the status code 500 for all other exceptions here
        // (internal errors in Slim, Guzzle, AgenDAV itself)
        $httpCode = $exception instanceof HttpException ? $exception->getCode() : 500;

        // Set client errors level back to the debug LEVEL,
        // so a flood of faulty URLs does not fill the log
        $errorLevel = $httpCode >= 500 ? 'error' : 'debug';

        // Log errors
        $errorId = $this->logError($request, $exception, $errorLevel);

        // Render the error page
        return $this->renderErrorPage($exception, $httpCode, $displayErrorDetails, $errorId);
    }

    /**
     * Render the error template
     *
     * An error ID is shown to all users, so they can report it and the
     * admin can find the log entry.
     *
     * @param \Throwable $exception
     * @param int $httpCode HTTP status code, selects the template
     * @param bool $displayErrorDetails Show exception details on the page
     * @param string $errorId Error ID of the log entry, empty if not logged
     * @return ResponseInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function renderErrorPage(
        \Throwable $exception,
        int $httpCode,
        bool $displayErrorDetails,
        string $errorId
    ): ResponseInterface {
        $templates = [
            sprintf('errors/%d.html', $httpCode),
            sprintf('errors/%dx.html', intdiv($httpCode, 10)),
            sprintf('errors/%dxx.html', intdiv($httpCode, 100)),
            'errors/default.html',
        ];

        // The exception message is internal, it is only shown in debug mode.
        // No stack trace, it may contain secrets, it is in the log
        $details = '';
        if ($displayErrorDetails) {
            $details = sprintf(
                '%s: %s' . PHP_EOL . '%s:%d',
                get_class($exception),
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            );
            if ($errorId !== '' && $this->container->get('log.trace')) {
                $details .= PHP_EOL . PHP_EOL . 'Stack trace: see the AgenDAV log';
            }
        }

        $body = $this->container->get('twig')->resolveTemplate($templates)->render([
            'code' => $httpCode,
            'details' => $details,
            'error_id' => $errorId,
        ]);

        $response = new Response();
        $response->getBody()->write($body);
        return $response->withStatus($httpCode);
    }

    /**
     * Pass errors to monolog
     *
     * @param ServerRequestInterface $request
     * @param \Throwable $exception
     * @param string $level
     * @return string Random error ID to find the entry in the log,
     *                empty if the log level filters the entry
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws RandomException
     */
    private function logError(ServerRequestInterface $request, \Throwable $exception, string $level): string
    {
        $logger = $this->container->get('monolog');
        if (!$logger->isHandling($level)) {
            return '';
        }

        $errorId = bin2hex(random_bytes(4));

        $message = sprintf(
            '[%s] %s %s %s: %s (%s:%d)',
            $errorId,
            $request->getMethod(),
            $request->getUri()->getPath(), // path only, avoid logging secrets etc. in query strings
            get_class($exception),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        );

        $context = [];
        if ($this->container->get('log.trace')) {
            $context['trace'] = $exception->getTraceAsString();
        }

        $logger->log($level, $message, $context);

        return $errorId;
    }
}
