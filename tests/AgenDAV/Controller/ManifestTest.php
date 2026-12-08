<?php

namespace AgenDAV\Controller;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Asset\PathPackage;
use Symfony\Component\Asset\VersionStrategy\EmptyVersionStrategy;

class ManifestTest extends TestCase
{
    public static function basePaths(): array
    {
        return [
            'root' => ['', '/'],
            'subdirectory' => ['/agendav', '/agendav/'],
            'subdirectory with trailing slash' => ['/agendav/', '/agendav/'],
        ];
    }

    /**
    * @dataProvider basePaths
    */
    public function testManifestUsesSiteTitleAndBasePath(string $basePath, string $startUrl)
    {
        $manifest = $this->requestManifest($basePath);

        $this->assertSame('Team Calendar', $manifest['name']);
        $this->assertSame($startUrl, $manifest['start_url']);
        $this->assertSame($startUrl, $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame($startUrl . 'assets/img/app-icon-192.png', $manifest['icons'][0]['src']);
    }

    public function testIconFilesExist()
    {
        $manifest = $this->requestManifest('');

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(__DIR__ . '/../../../public' . $icon['src']);
        }
    }

    private function requestManifest(string $basePath): array
    {
        $imgPath = rtrim($basePath, '/') . '/assets/img';
        $services = [
            'site.title' => 'Team Calendar',
            'app.base_path' => $basePath,
            'asset.packages' => new Packages(null, [
                'img' => new PathPackage($imgPath, new EmptyVersionStrategy()),
            ]),
        ];
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')->willReturnCallback(fn (string $id) => $services[$id]);

        $response = (new Manifest($container))->__invoke(
            (new ServerRequestFactory())->createServerRequest('GET', '/manifest.webmanifest'),
            (new ResponseFactory())->createResponse()
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/manifest+json', $response->getHeaderLine('Content-Type'));
        return json_decode((string) $response->getBody(), true);
    }
}
