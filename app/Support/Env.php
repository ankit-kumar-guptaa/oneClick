<?php
declare(strict_types=1);

namespace OneClick\Support;

/**
 * Reads configuration from .env once, at startup.
 *
 * Nothing in this codebase may hardcode a credential. If a value is missing we fail loudly
 * at boot rather than silently falling back, because a silent fallback is how a development
 * password ends up talking to a production database.
 */
final class Env
{
    private static array $values = [];
    private static bool $loaded = false;

    public static function load(string $path): void
    {
        if (self::$loaded) {
            return;
        }

        if (!is_readable($path)) {
            throw new \RuntimeException(
                "Configuration file not found: {$path}\n" .
                "Copy .env.example to .env and fill it in."
            );
        }

        // INI_SCANNER_RAW keeps values exactly as written: no 'true'/'on'/'yes' coercion,
        // no mangling of passwords that contain ini-significant characters.
        $parsed = @parse_ini_file($path, false, INI_SCANNER_RAW);
        if ($parsed === false) {
            throw new \RuntimeException("Could not parse {$path}. Check for unquoted special characters.");
        }

        foreach ($parsed as $key => $value) {
            // RAW leaves surrounding quotes in place; strip one matched pair.
            if (is_string($value) && strlen($value) >= 2) {
                $first = $value[0];
                if (($first === '"' || $first === "'") && substr($value, -1) === $first) {
                    $value = substr($value, 1, -1);
                }
            }
            self::$values[$key] = $value;
        }

        self::$loaded = true;
    }

    /** A value that the application cannot run without. */
    public static function required(string $key): string
    {
        $value = self::$values[$key] ?? '';
        if ($value === '') {
            throw new \RuntimeException(
                "Missing required configuration: {$key}. Set it in .env (see .env.example)."
            );
        }
        return (string) $value;
    }

    /** A value with a sensible default. */
    public static function get(string $key, string $default = ''): string
    {
        $value = self::$values[$key] ?? '';
        return $value === '' ? $default : (string) $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = strtolower(self::get($key, $default ? 'true' : 'false'));
        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }

    public static function int(string $key, int $default): int
    {
        $value = self::get($key);
        return $value === '' ? $default : (int) $value;
    }

    public static function isProduction(): bool
    {
        return self::get('APP_ENV', 'local') === 'production';
    }
}
