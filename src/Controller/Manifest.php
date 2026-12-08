<?php

namespace AgenDAV\Controller;

/*
 *  This file is part of AgenDAV.
 *
 *  AgenDAV is free software: you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation, either version 3 of the License, or
 *  any later version.
 *
 *  AgenDAV is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with AgenDAV.  If not, see <http://www.gnu.org/licenses/>.
 */

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /manifest.webmanifest - web app manifest, lets users install
 * AgenDAV on the home screen of their phone or desktop.
 *
 * Browsers load the manifest without cookies, so no login is required.
 * All URLs contain the base path (setting app.base_path), so they work in
 * a subdirectory installation as well.
 */
class Manifest
{
    // Primary color of the light color scheme (--pico-primary), same as theme-color in layout.html
    private const THEME_COLOR = '#6550b9';

    public function __construct(private ContainerInterface $container)
    {
    }

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $title = (string) $this->container->get('site.title');
        $startUrl = rtrim((string) $this->container->get('app.base_path'), '/') . '/';
        $assets = $this->container->get('asset.packages');
        $icon192 = $assets->getUrl('app-icon-192.png', 'img');
        $icon512 = $assets->getUrl('app-icon-512.png', 'img');

        $manifest = [
            'name' => $title,
            'short_name' => $title,
            'start_url' => $startUrl,
            'scope' => $startUrl,
            'display' => 'standalone',
            'theme_color' => self::THEME_COLOR,
            'background_color' => '#ffffff',
            'icons' => [
                ['src' => $icon192, 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => $icon512, 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => $icon512, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];

        $response->getBody()->write((string) json_encode($manifest, JSON_UNESCAPED_SLASHES));
        return $response->withHeader('Content-Type', 'application/manifest+json');
    }
}
