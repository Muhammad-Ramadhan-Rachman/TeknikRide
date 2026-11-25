<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Makassar');

define('APP_NAME', 'TeknikRide');
define('APP_ROOT', dirname(__DIR__));

function configured_base_url(): string
{
    $configured = getenv('TEKNIKRIDE_BASE_URL');
    if ($configured !== false && $configured !== '') {
        return rtrim($configured, '/');
    }

    $projectRoot = realpath(APP_ROOT);
    $scriptFile = isset($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($projectRoot && $scriptFile && $scriptName !== false) {
        $projectRoot = str_replace('\\', '/', $projectRoot);
        $scriptFile = str_replace('\\', '/', $scriptFile);
        if (strncasecmp($scriptFile, $projectRoot . '/', strlen($projectRoot) + 1) === 0) {
            $relativeScript = substr($scriptFile, strlen($projectRoot) + 1);
            $relativeDirectory = dirname(str_replace('\\', '/', $relativeScript));
            $depth = $relativeDirectory === '.' ? 0 : count(explode('/', $relativeDirectory));
            $scriptDirectory = dirname($scriptName);
            for ($index = 0; $index < $depth; $index++) {
                $scriptDirectory = dirname($scriptDirectory);
            }
            $segments = array_filter(explode('/', trim($scriptDirectory, '/')), 'strlen');
            $segments = array_map(static fn(string $segment): string => rawurlencode(rawurldecode($segment)), $segments);
            return $segments ? '/' . implode('/', $segments) : '';
        }
    }

    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($documentRoot && $projectRoot) {
        $projectRoot = str_replace('\\', '/', $projectRoot);
        $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
        if (strncasecmp($projectRoot, $documentRoot, strlen($documentRoot)) === 0) {
            $relative = trim(substr($projectRoot, strlen($documentRoot)), '/');
            if ($relative === '') {
                return '';
            }
            return '/' . implode('/', array_map('rawurlencode', explode('/', $relative)));
        }
    }
    return '/TeknikRide';
}

define('BASE_URL', configured_base_url());

function app_url(string $path = ''): string
{
    $base = BASE_URL;
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . '/' . ltrim($path, '/');
}
