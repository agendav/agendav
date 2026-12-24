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

use AgenDAV\CalDAV\Client;
use AgenDAV\Data\Helper\Color;
use AgenDAV\Event\RecurrenceId;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\InvalidDataException;
use Symfony\Component\HttpFoundation\ParameterBag;

/**
 * Base class for JSON-returning controllers. Slim invokes __invoke per route.
 */
abstract class JSONController
{
    /** @var \AgenDAV\CalDAV\Client */
    protected $client;

    /** @var string HTTP method (used to pick parsed body vs query params) */
    protected $method = 'POST';

    /** @var array<string, string> */
    protected $headers = [];

    /** @var ContainerInterface */
    protected $container;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
        $this->client = $container->get('caldav.client');
    }

    /**
    * Slim entry point.
    */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        if ($this->method === 'POST') {
            $raw = $request->getParsedBody() ?? [];
        } elseif ($this->method === 'GET') {
            $raw = $request->getQueryParams();
        } else {
            throw new \InvalidArgumentException('Unknown method: ' . $this->method);
        }

        $input = new ParameterBag(is_array($raw) ? $raw : []);

        if ($this->method === 'POST' && $this->container->get('calendar.read_only') === true) {
            return $this->generateException(
                $response,
                $this->container->get('translator')->trans('messages.error_denied'),
                403
            );
        }

        if (!$this->validateInput($input)) {
            return $this->generateException(
                $response,
                $this->container->get('translator')->trans('messages.error_invalidinput')
            );
        }

        return $this->controlledExecution($input, $request, $response);
    }

    /**
    * Catches the exceptions our controllers commonly raise and converts them
    * to user-facing JSON errors.
    */
    protected function controlledExecution(
        ParameterBag $input,
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $translator = $this->container->get('translator');

        try {
            return $this->execute($input, $request, $response);
        } catch (\AgenDAV\Exception\NotAuthenticated $exception) {
            // The CalDAV server rejects the stored credentials: the password
            // was changed on the server, or the session encryption key was
            // replaced. End the session, the frontend shows the login page
            $this->container->get('session')->invalidate();
            return $this->generateException($response, $translator->trans('messages.error_sessexpired'), 401);
        } catch (\AgenDAV\Exception\PermissionDenied $exception) {
            return $this->generateException($response, $translator->trans('messages.error_denied'), 403);
        } catch (\AgenDAV\Exception\NotFound $exception) {
            return $this->generateException($response, $translator->trans('messages.error_element_not_found'), 404);
        } catch (\AgenDAV\Exception\ElementModified $exception) {
            return $this->generateException($response, $translator->trans('messages.error_element_changed'), 412);
        } catch (\AgenDAV\Exception\ConnectionProblem $exception) {
            $this->container->get('monolog')->error(sprintf(
                'Having issues contacting the CalDAV server: %s',
                var_export($exception->getMessage(), true)
            ));
            return $this->generateError($response, $translator->trans('messages.error_network_issues'), 503);
        } catch (\AgenDAV\Exception $exception) {
            $this->container->get('monolog')->warning(sprintf(
                'Received unexpected HTTP code %d (%s) for input: %s',
                $exception->getCode(),
                $exception->getMessage(),
                var_export($input->all(), true)
            ));
            return $this->generateError(
                $response,
                $translator->trans('messages.error_unexpectedhttpcode', ['%code%' => $exception->getCode()])
            );
        } catch (\Exception $exception) {
            $this->container->get('monolog')->critical(
                sprintf(
                    'Received unexpected exception %s (%s:%d): %s',
                    get_class($exception),
                    $exception->getFile(),
                    $exception->getLine(),
                    $exception->getMessage()
                ),
                ['input' => $input->all()]
            );
            return $this->generateError($response, $translator->trans('messages.internal_server_error'));
        }
    }

    /**
    * @return bool true if $input passes validation
    */
    protected function validateInput(ParameterBag $input)
    {
        return true;
    }

    /**
    * Performs the action.
    */
    abstract protected function execute(
        ParameterBag $input,
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface;

    /*
    * Input checks shared by validateInput() implementations
    */

    /**
    * True if every named field is a non-empty string
    */
    protected function hasStrings(ParameterBag $input, array $names): bool
    {
        foreach ($names as $name) {
            $value = $input->get($name);
            if (!is_string($value) || $value === '') {
                return false;
            }
        }
        return true;
    }

    /**
    * True if every named field is missing or a string
    */
    protected function hasOptionalStrings(ParameterBag $input, array $names): bool
    {
        foreach ($names as $name) {
            $value = $input->get($name);
            if ($value !== null && !is_string($value)) {
                return false;
            }
        }
        return true;
    }

    /**
    * True if every named field is missing or a boolean (see parseBool())
    */
    protected function hasOptionalBools(ParameterBag $input, array $names): bool
    {
        foreach ($names as $name) {
            if ($input->has($name) && $this->parseBool($input->get($name)) === null) {
                return false;
            }
        }
        return true;
    }

    /**
    * Accepts true/false from JSON and "true"/"false", "1"/"0" from forms.
    *
    * @return bool|null null if the value is missing or not a boolean
    */
    protected function parseBool(mixed $value): ?bool
    {
        if ($value === null) {
            return null;
        }
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    /**
    * Accepts non-negative integers from JSON and digit strings from forms.
    */
    protected function parseInt(mixed $value): ?int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }
        return null;
    }

    /**
    * Safety check for a given calendar path
    *
    * True for an absolute path like /cal.php/calendars/demo/work/,
    * false for external URLs. Without this check an attacker
    * could prepare a calendar link with an external URL (https://evil.example/
    * or //evil.example/) which would suppress the CalDAV base URL
    * and then receive user credentials.
    */
    protected function isServerPath(mixed $value): bool
    {
        return is_string($value)
            && str_starts_with($value, '/')
            && !str_starts_with($value, '//');
    }

    protected function isTimezone(mixed $value): bool
    {
        if (!is_string($value) || $value === '') {
            return false;
        }
        try {
            new \DateTimeZone($value);
        } catch (\Exception $exception) {
            return false;
        }
        return true;
    }

    protected function isColor(mixed $value): bool
    {
        return is_string($value) && preg_match(Color::HEX_PATTERN, $value) === 1;
    }

    /**
    * True if the value is missing, empty or an iCalendar date-time like 20261123T100000Z
    */
    protected function isOptionalRecurrenceId(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (!is_string($value)) {
            return false;
        }
        try {
            RecurrenceId::buildFromString($value);
        } catch (InvalidDataException $exception) {
            return false;
        }
        return true;
    }

    /**
    * "following" needs a repetition to start from. Without this check a
    * missing recurrence_id would change the whole series
    */
    protected function isValidFollowing(ParameterBag $input): bool
    {
        if (!$this->hasOptionalBools($input, ['following'])) {
            return false;
        }

        return $this->parseBool($input->get('following')) !== true
            || $this->hasStrings($input, ['recurrence_id']);
    }

    protected function generateException(ResponseInterface $response, string $message, int $code = 400): ResponseInterface
    {
        return $this->jsonResponse($response, ['result' => 'EXCEPTION', 'message' => $message], $code);
    }

    protected function generateError(ResponseInterface $response, string $message, int $code = 500): ResponseInterface
    {
        return $this->jsonResponse($response, ['result' => 'ERROR', 'message' => $message], $code);
    }

    /**
    * @param array $data Named values for the client, always sent as JSON object
    */
    protected function generateSuccess(ResponseInterface $response, array $data = []): ResponseInterface
    {
        return $this->jsonResponse(
            $response,
            ['result' => 'SUCCESS', 'message' => '', 'data' => (object) $data],
            200
        );
    }

    protected function jsonResponse(ResponseInterface $response, array $payload, int $code): ResponseInterface
    {
        $response->getBody()->write((string) json_encode($payload));
        $response = $response->withStatus($code)->withHeader('Content-Type', 'application/json');
        foreach ($this->headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }
        return $response;
    }

    /**
    * iCalendar file download, used by the calendar and the event export
    *
    * @param string $name File name without extension, for example the calendar name
    * @param string $fallback File name if $name has no safe characters
    */
    protected function icsDownload(
        ResponseInterface $response,
        VCalendar $vcalendar,
        string $name,
        string $fallback
    ): ResponseInterface {
        // Only safe characters, the name goes into a header
        $filename = trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');
        if ($filename === '') {
            $filename = $fallback;
        }

        $response->getBody()->write($vcalendar->serialize());

        return $response
            ->withHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '.ics"');
    }

    /**
    * Adds a header to be applied on the JSON response.
    */
    protected function addHeader(string $name, string $value): void
    {
        $this->headers[$name] = $value;
    }
}
