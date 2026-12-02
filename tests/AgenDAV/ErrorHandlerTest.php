<?php

namespace AgenDAV;

use DI\Container;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Factory\ServerRequestFactory;

class ErrorHandlerTest extends TestCase
{
    private TestHandler $logHandler;
    private ErrorHandler $errorHandler;

    protected function setUp(): void
    {
        $this->logHandler = new TestHandler();
        $logger = new Logger('test', [$this->logHandler]);
        $this->errorHandler = new ErrorHandler(new Container(['monolog' => $logger]));
    }

    public function testLogsServerErrorsWithTrace(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/');

        $response = ($this->errorHandler)($request, new \RuntimeException('Broken'), true, true, true);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertTrue($this->logHandler->hasErrorThatContains('RuntimeException: Broken'));
        $this->assertArrayHasKey('trace', $this->logHandler->getRecords()[0]->context);
    }

    public function testDoesNotLogClientErrors(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/missing');

        $response = ($this->errorHandler)($request, new HttpNotFoundException($request), true, true, true);

        $this->assertSame(404, $response->getStatusCode());
        $this->assertFalse($this->logHandler->hasRecords('error'));
    }
}
