<?php

namespace AgenDAV;

use DI\Container;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

class SessionHandlerTest extends TestCase
{
    /**
    * @requires extension pdo_sqlite
    */
    public function testSqliteSessionCanBeReadAndWritten(): void
    {
        $services = require __DIR__ . '/../../app/services.php';
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $container = new Container(['db' => $db]);

        $handler = $services['session.storage.handler']($container);
        $handler->createTable();

        // Reading locks the session, SQLite has no named locks (#405)
        $handler->open('', 'agendav_sess');
        $this->assertSame('', $handler->read('abc123'));
        $this->assertTrue($handler->write('abc123', 'user|s:4:"demo";'));
        $handler->close();

        $handler->open('', 'agendav_sess');
        $this->assertSame('user|s:4:"demo";', $handler->read('abc123'));
        $handler->close();
    }
}
