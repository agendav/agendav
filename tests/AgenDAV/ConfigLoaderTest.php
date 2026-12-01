<?php

namespace AgenDAV;

use PHPUnit\Framework\TestCase;

class ConfigLoaderTest extends TestCase
{
    public function testMergesNestedMapsKeyByKey(): void
    {
        $loader = new ConfigLoader('');
        $base = ['session' => ['name' => 'agendav', 'secure' => true]];
        $override = ['session' => ['secure' => false]];

        $this->assertSame(
            ['session' => ['name' => 'agendav', 'secure' => false]],
            $loader->merge($base, $override)
        );
    }

    public function testReplacesLists(): void
    {
        $loader = new ConfigLoader('');
        $base = ['stylesheets' => ['agendav.css'], 'proxies' => []];
        $override = ['stylesheets' => ['custom.css', 'more.css'], 'proxies' => ['10.0.0.1']];

        $this->assertSame($override, $loader->merge($base, $override));
    }

    public function testReplacesScalarsAndAddsNewKeys(): void
    {
        $loader = new ConfigLoader('');
        $base = ['site.title' => 'Our calendar'];
        $override = ['site.title' => 'Mine', 'csrf.secret' => 'abc'];

        $this->assertSame($override, $loader->merge($base, $override));
    }

    public function testDefaultsFollowDevelopmentEnvironment(): void
    {
        $defaultsFile = __DIR__ . '/../../config/default.settings.php';
        $original = getenv('AGENDAV_ENVIRONMENT');

        putenv('AGENDAV_ENVIRONMENT=prod');
        $prod = require $defaultsFile;
        putenv('AGENDAV_ENVIRONMENT=dev');
        $dev = require $defaultsFile;
        putenv($original === false ? 'AGENDAV_ENVIRONMENT' : 'AGENDAV_ENVIRONMENT=' . $original);

        $this->assertFalse($prod['debug']);
        $this->assertTrue($prod['session.storage.options']['cookie_secure']);
        $this->assertTrue($dev['debug']);
        $this->assertFalse($dev['session.storage.options']['cookie_secure']);
    }
}
