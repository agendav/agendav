<?php
namespace AgenDAV;

use Monolog\Level;
use Monolog\Logger;
use Monolog\Handler\NullHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Processor\WebProcessor;
use Monolog\Formatter\LineFormatter;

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

/**
 * This utility class is used to assist when creating new log handlers
 */
class Log
{

    /**
    * Generates the application logger
    *
    * @param string|null $log_file  {date} is replaced, empty = no logs
    * @param string $level  Monolog level name, e.g. INFO
    * @param int $retention_days  Days with log entries to keep, 0 = keep all
    * @return \Monolog\Logger
    */
    public static function generateAppLogger($log_file, $level, $retention_days = 0)
    {
        return self::createLogger('agendav', $log_file, Logger::toMonologLevel($level), $retention_days);
    }

    /**
    * Generates a new HTTP logger
    *
    * @param string|null $log_file  {date} is replaced, empty = no logs
    * @param int $retention_days  Days with log entries to keep, 0 = keep all
    * @return \Monolog\Logger
    */
    public static function generateHttpLogger($log_file, $retention_days = 0)
    {
        $formatter = new LineFormatter(
            "[%datetime%] %channel%: %extra% %message%\n",
            null,                                           // Default date format
            true,                                           // Allow line breaks
            true                                            // Ignore empty contexts/extra
        );
        $logger = self::createLogger('http', $log_file, Level::Debug, $retention_days, $formatter);
        $logger->pushProcessor(self::hideAuthorizationHeader());
        $logger->pushProcessor(new WebProcessor());

        return $logger;
    }

    /**
    * Creates a logger writing to the log file
    *
    * @param string $name  Channel name
    * @param string|null $log_file  {date} is replaced, empty = no logs
    * @param \Monolog\Level $level
    * @param int $retention_days  Days with log entries to keep, 0 = keep all
    * @param \Monolog\Formatter\LineFormatter|null $formatter
    * @return \Monolog\Logger
    */
    private static function createLogger($name, $log_file, $level, $retention_days, $formatter = null)
    {
        $logger = new Logger($name);
        $log_file = (string) $log_file;

        // Don't log anything if the logfile setting is empty
        if ($log_file === '') {
            $logger->pushHandler(new NullHandler());
            return $logger;
        }

        // Create the directory of a log file, streams like php://stdout have none
        $log_dir = dirname($log_file);
        $is_stream = str_starts_with($log_file, 'php://');
        if (!$is_stream && !is_dir($log_dir) && !mkdir($log_dir, 0750, true) && !is_dir($log_dir)) {
            throw new \RuntimeException('Cannot create log directory: ' . $log_dir);
        }

        if (str_contains(basename($log_file), '{date}')) {
            $handler = self::createDatedFileHandler($log_file, $level, $retention_days);
        } else {
            $handler = new StreamHandler($log_file, $level);
        }
        if ($formatter !== null) {
            $handler->setFormatter($formatter);
        }
        $logger->pushHandler($handler);

        return $logger;
    }

    /**
    * Creates a handler writing one file per day, with the placeholder
    * {date} in the filename beeing replaced with the current date.
    * Only the files of the last $retention_days days with log entries are kept,
    * older files are deleted when the first entry of a day is written.
    *
    * @param string $log_file  For example var/log/agendav-{date}.log
    * @param \Monolog\Level $level
    * @param int $retention_days  Days with log entries to keep, 0 = keep all
    * @return \Monolog\Handler\RotatingFileHandler
    */
    private static function createDatedFileHandler($log_file, $level, $retention_days)
    {
        $path = pathinfo($log_file);
        $file = $path['dirname'] . '/agendav' . (isset($path['extension']) ? '.' . $path['extension'] : '');

        // One file per day: the number of files to keep is the number of days
        $handler = new RotatingFileHandler($file, $retention_days, $level);
        $handler->setFilenameFormat($path['filename'], 'Y-m-d');

        return $handler;
    }

    /**
    * Monolog processor to hide Authorization: headers
    *
    * @return \Closure
    */
    public static function hideAuthorizationHeader()
    {
        return function (\Monolog\LogRecord $record): \Monolog\LogRecord {
            return $record->with(message: preg_replace(
                '/^Authorization: .+$/m',
                'Authorization: ***HIDDEN***',
                $record->message
            ));
        };
    }
}
