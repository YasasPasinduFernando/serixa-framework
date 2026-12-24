<?php

declare(strict_types=1);

namespace Serixa\Theme;

use Serixa\Contracts\ThemeInterface;
use Serixa\Token\DesignToken;

/**
 * Composable theme wrapper for overriding component classes and tokens
 * while delegating everything else to a base theme (DefaultTheme by default).
 */
final class CustomTheme implements ThemeInterface
{
    /** @var array<string, list<string>|callable(array<string, scalar|bool|null>, list<string>): list<string>> */
    private array $componentOverrides = [];

    /** @var array<string, list<string>> */
    private array $tokenOverrides = [];

    public function __construct(
        private readonly ThemeInterface $base = new DefaultTheme(),
    ) {
    }

    public static function extend(?ThemeInterface $base = null): self
    {
        return new self($base ?? new DefaultTheme());
    }

    /**
     * Override classes for a component key with a static list or a resolver callback.
     *
     * @param list<string>|callable(array<string, scalar|bool|null>, list<string>): list<string> $classes
     */
    public function withComponent(string $component, array|callable $classes): self
    {
        $this->componentOverrides[$component] = $classes;

        return $this;
    }

    /**
     * Override utility classes for a design token.
     *
     * @param list<string> $classes
     */
    public function withToken(DesignToken|string $token, array $classes): self
    {
        $name = $token instanceof DesignToken ? $token->name() : $token;
        $this->tokenOverrides[$name] = array_values($classes);

        return $this;
    }

    public function classes(string $component, array $state = []): array
    {
        $baseClasses = $this->base->classes($component, $state);

        if (! isset($this->componentOverrides[$component])) {
            return $baseClasses;
        }

        $override = $this->componentOverrides[$component];

        return is_callable($override)
            ? array_values($override($state, $baseClasses))
            : array_values($override);
    }

    public function token(DesignToken|string $token): array
    {
        $name = $token instanceof DesignToken ? $token->name() : $token;

        if (isset($this->tokenOverrides[$name])) {
            return $this->tokenOverrides[$name];
        }

        return $this->base->token($token);
    }

    public function buttonPrimary(): array
    {
        return $this->classes('button', ['variant' => 'primary']);
    }

    public function buttonSecondary(): array
    {
        return $this->classes('button', ['variant' => 'secondary']);
    }

    public function buttonDanger(): array
    {
        return $this->classes('button', ['variant' => 'danger']);
    }

    public function buttonGhost(): array
    {
        return $this->classes('button', ['variant' => 'ghost']);
    }
}
