<?php

namespace AgenDAV\Controller;

/*
 * Copyright (C) Jorge López Pérez <jorge@adobo.org>
 *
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

use AgenDAV\UserContext;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

/**
 * GET /config - site settings, user preferences and the CSRF token the
 * frontend needs to start. Translations are served by GET /translations.
 */
class Config
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $payload = [
            'config' => $this->getSiteConfig(),
            'preferences' => $this->getPreferences(),
            'csrf_token' => $this->getCsrfToken(),
        ];

        $response->getBody()->write((string) json_encode($payload));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
    * @return array<string, mixed>
    */
    protected function getSiteConfig(): array
    {
        // Derive base URLs from Slim's RouteParser rather than $_SERVER['SCRIPT_NAME'].
        // Behind a misconfigured reverse proxy SCRIPT_NAME can be attacker-
        // controlled (X-Original-URL, X-Rewrite-URL, path traversal); urlFor
        // honours the App's configured basePath, which is set explicitly in
        // index.php and not derived from request headers.
        /** @var RouteParserInterface $routeParser */
        $routeParser = $this->container->get(RouteParserInterface::class);
        $appUrl = $routeParser->urlFor('calendar');
        $baseUrl = rtrim($appUrl, '/');

        $settings = [
            'base_url' => $baseUrl,
            'base_app_url' => $appUrl,
            'agendav_version' => \AgenDAV\Version::V,
            'enable_calendar_sharing_acl' => $this->container->get('calendar.sharing') === "acl",
            'enable_calendar_sharing_webdav' => $this->container->get('calendar.sharing') === "webdav",
            'enable_calendar_sharing' => $this->container->get('calendar.sharing') !== "",
            'enable_calendar_subscriptions' => $this->container->get('calendar.subscriptions'),
            'enable_calendar_export' => $this->container->get('calendar.export') === true,
            'enable_calendar_import' => $this->container->get('calendar.import') === true,
            'calendar_import_max_size' => (int) $this->container->get('calendar.import.max_size'),
            'calendar_colors' => array_map(
                fn ($c) => '#' . ltrim($c, '#'),
                $this->container->get('calendar.colors')
            ),
            'default_calendar_color' => '#' . ltrim($this->container->get('calendar.colors')[0], '#'),
            'caldav_public_base_url' => (string) $this->container->get('caldav.baseurl.public'),
            'calendar_read_only' => $this->container->get('calendar.read_only') === true,
            'calendar_kiosk_mode' => $this->container->get('calendar.kiosk_mode') === true,
            'calendar_start_hidden' => $this->container->get('calendar.start_hidden') === true,
        ];

        return $settings;
    }

    /**
    * @return array<string, mixed>
    */
    protected function getPreferences(): array
    {
        return $this->container->get(UserContext::class)->getPreferences()->getAll();
    }

    protected function getCsrfToken(): string
    {
        return $this->container->get('csrf.manager')
            ->getToken($this->container->get('csrf.secret'))
            ->getValue();
    }
}
