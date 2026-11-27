<?php
declare(strict_types=1);

namespace App\Config;

class AppConfig
{
    private static bool $loaded = false;
    private static array $env = [];

    public static function load(string $rootPath): void
    {
        if (self::$loaded) {
            return;
        }

        $envFile = rtrim($rootPath, '/\\') . DIRECTORY_SEPARATOR . '.env';
        if (is_file($envFile) && is_readable($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (str_contains($line, '=')) {
                    [$key, $val] = explode('=', $line, 2);
                    $key = trim($key);
                    $val = trim($val);
                    $val = trim($val, "\"'");
                    self::$env[$key] = $val;
                    if (!isset($_ENV[$key]) && getenv($key) === false) {
                        $_ENV[$key] = $val;
                        putenv("$key=$val");
                    }
                }
            }
        }
        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $val = getenv($key);
        if ($val !== false) {
            return $val;
        }
        return $_ENV[$key] ?? self::$env[$key] ?? $default;
    }

    public static function rootPath(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function storagePath(string $subdir = ''): string
    {
        $base = self::get('STORAGE_PATH', '../storage/private');
        if (!str_starts_with($base, '/') && !preg_match('/^[A-Za-z]:\\\\/', $base)) {
            $base = self::rootPath() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . $base;
        }
        $resolved = realpath($base) ?: $base;
        return $subdir !== '' ? $resolved . DIRECTORY_SEPARATOR . ltrim($subdir, '/\\') : $resolved;
    }
}

