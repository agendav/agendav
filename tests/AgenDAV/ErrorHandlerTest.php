<?php

namespace AgenDAV;

use DI\Container;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Factory\ServerRequestFactory;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class ErrorHandlerTest extends TestCase
{
    private TestHandler $logHandler;
    private ErrorHandler $errorHandler;

    protected function setUp(): void
    {
        $this->logHandler = new TestHandler();
        $logger = new Logger('test', [$this->logHandler]);
        $twig = new Environment(new ArrayLoader(['errors/default.html' => '{{ code }} {{ error_id }} {{ details }}']));
        $this->errorHandler = new ErrorHandler(new Container(['monolog' => $logger, 'twig' => $twig, 'log.trace' => true]));
    }

    public function testLogsServerErrorsWithTrace(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/');

        $response = ($this->errorHandler)($request, new \RuntimeException('Broken'), false);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertTrue($this->logHandler->hasErrorThatContains('RuntimeException: Broken'));
        $this->assertArrayHasKey('trace', $this->logHandler->getRecords()[0]->context);

        // The error ID on the page matches the log entry
        preg_match('/^\[([0-9a-f]{8})\]/', $this->logHandler->getRecords()[0]->message, $matches);
        $this->assertStringContainsString($matches[1], (string) $response->getBody());
    }

    public function testShowsNoErrorIdWhenLogLevelFiltersEntry(): void
    {
        $logHandler = new TestHandler(Level::Info);
        $logger = new Logger('test', [$logHandler]);
        $twig = new Environment(new ArrayLoader(['errors/default.html' => '[{{ error_id }}]']));
        $errorHandler = new ErrorHandler(new Container(['monolog' => $logger, 'twig' => $twig, 'log.trace' => true]));
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/missing');

        $response = $errorHandler($request, new HttpNotFoundException($request), false);

        $this->assertSame('[]', (string) $response->getBody());
        $this->assertFalse($logHandler->hasRecords(Level::Debug));
    }

    public function testLogsClientErrorsAtDebugLevel(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/missing?term=jane');

        $response = ($this->errorHandler)($request, new HttpNotFoundException($request), false);

        $this->assertSame(404, $response->getStatusCode());
        $this->assertTrue($this->logHandler->hasDebugThatContains('GET /missing Slim\Exception\HttpNotFoundException'));
        $this->assertFalse($this->logHandler->hasDebugThatContains('jane'));
        $this->assertFalse($this->logHandler->hasRecords('error'));
    }

    public function testShowsExceptionMessageOnlyInDebugMode(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/');
        $exception = new \RuntimeException('Internal detail');

        $debugResponse = ($this->errorHandler)($request, $exception, true);
        $prodResponse = ($this->errorHandler)($request, $exception, false);

        $this->assertStringContainsString('Internal detail', (string) $debugResponse->getBody());
        $this->assertStringNotContainsString('Internal detail', (string) $prodResponse->getBody());
    }
}
