<?php

namespace AgenDAV;

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use PHPUnit\Framework\TestCase;

class LogTest extends TestCase
{
    public function testEmptyLogFileWritesNoLogs(): void
    {
        $appLogger = Log::generateAppLogger('', 'INFO');
        $httpLogger = Log::generateHttpLogger('');

        $this->assertInstanceOf(NullHandler::class, $appLogger->getHandlers()[0]);
        $this->assertInstanceOf(NullHandler::class, $httpLogger->getHandlers()[0]);
    }

    public function testBothLoggersWriteToTheSameFile(): void
    {
        $logFile = tempnam(sys_get_temp_dir(), 'agendav-log');

        Log::generateAppLogger($logFile, 'info')->info('app message');
        Log::generateHttpLogger($logFile)->debug('Authorization: Basic c2VjcmV0');

        $log = file_get_contents($logFile);
        unlink($logFile);
        $this->assertStringContainsString('agendav.INFO: app message', $log);
        $this->assertStringContainsString('http:', $log);
        $this->assertStringContainsString('Authorization: ***HIDDEN***', $log);
        $this->assertStringNotContainsString('c2VjcmV0', $log);
    }

    public function testDatePlaceholderIsReplacedAndDirectoryCreated(): void
    {
        $logDir = sys_get_temp_dir() . '/agendav-log-' . bin2hex(random_bytes(4));
        $logFile = $logDir . '/agendav-' . date('Y-m-d') . '.log';

        Log::generateAppLogger($logDir . '/agendav-{date}.log', 'INFO')->info('dated message');

        $this->assertFileExists($logFile);
        $this->assertStringContainsString('dated message', file_get_contents($logFile));
        unlink($logFile);
        rmdir($logDir);
    }

    public function testOldDatedLogFilesAreDeleted(): void
    {
        $logDir = sys_get_temp_dir() . '/agendav-log-' . bin2hex(random_bytes(4));
        mkdir($logDir);
        foreach (['2026-01-01', '2026-01-02', '2026-01-03'] as $day) {
            touch($logDir . '/agendav-' . $day . '.log');
        }
        touch($logDir . '/other.log');

        $logger = Log::generateAppLogger($logDir . '/agendav-{date}.log', 'INFO', 2);
        $logger->info('first entry of the day');
        $logger->close();

        $files = array_values(array_diff(scandir($logDir), ['.', '..']));
        $this->assertSame(['agendav-2026-01-03.log', 'agendav-' . date('Y-m-d') . '.log', 'other.log'], $files);

        array_map('unlink', glob($logDir . '/*'));
        rmdir($logDir);
    }

    public function testLogLevelFiltersMessages(): void
    {
        $logger = Log::generateAppLogger('php://memory', 'WARNING');

        $this->assertInstanceOf(StreamHandler::class, $logger->getHandlers()[0]);
        $this->assertFalse($logger->getHandlers()[0]->isHandling(
            new \Monolog\LogRecord(new \DateTimeImmutable(), 'agendav', \Monolog\Level::Info, 'info')
        ));
    }
}
