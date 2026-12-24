<?php

declare(strict_types=1);

namespace Serixa\Theme;

use Serixa\Contracts\ThemeInterface;

/**
 * Process-wide theme accessor.
 *
 * Convention: DefaultTheme until an app calls set().
 * Reset exists for isolated tests — not for application hot-swapping mid-request.
 */
final class ThemeManager
{
    private static ?ThemeInterface $theme = null;

    private function __construct()
    {
    }

    public static function set(ThemeInterface $theme): void
    {
        self::$theme = $theme;
    }

    public static function current(): ThemeInterface
    {
        return self::$theme ??= new DefaultTheme();
    }

    /**
     * Temporarily execute a callback under $theme, restoring the previous theme cleanly.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public static function withTheme(ThemeInterface $theme, callable $callback): mixed
    {
        $previous = self::$theme;
        self::$theme = $theme;

        try {
            return $callback();
        } finally {
            self::$theme = $previous;
        }
    }

    public static function reset(): void
    {
        self::$theme = null;
    }
}
