<?php

declare(strict_types=1);

namespace Serixa\Component;

use Serixa\Component\Concerns\AssertsOption;
use Serixa\Component\Concerns\ResolvesTheme;

/**
 * Anchor navigation primitive, optionally styled as a button variant.
 *
 * @example Link::make('Dashboard')->href('/')->active()
 */
final class Link extends Component
{
    use AssertsOption;
    use ResolvesTheme;

    private string $label;

    private string $href = '#';

    private ?string $target = null;

    private ?string $rel = null;

    private bool $active = false;

    private ?string $variant = null;

    private string $size = 'md';

    private function __construct(string $label)
    {
        parent::__construct();
        $this->label = $label;
    }

    public static function make(string $label): self
    {
        return new self($label);
    }

    public function href(string $href): self
    {
        $this->href = $href;

        return $this;
    }

    public function target(string $target): self
    {
        $this->target = $target;

        if ($target === '_blank' && $this->rel === null) {
            $this->rel = 'noopener noreferrer';
        }

        return $this;
    }

    public function rel(string $rel): self
    {
        $this->rel = $rel;

        return $this;
    }

    public function active(bool $active = true): self
    {
        $this->active = $active;

        return $this;
    }

    public function variant(?string $variant): self
    {
        if ($variant !== null) {
            $this->assertOption($variant, ['primary', 'secondary', 'danger', 'ghost'], 'variant');
        }

        $this->variant = $variant;

        return $this;
    }

    public function size(string $size): self
    {
        $this->assertOption($size, ['sm', 'md', 'lg'], 'size');
        $this->size = $size;

        return $this;
    }

    public function primary(): self
    {
        return $this->variant('primary');
    }

    public function secondary(): self
    {
        return $this->variant('secondary');
    }

    public function ghost(): self
    {
        return $this->variant('ghost');
    }

    public function render(): string
    {
        $classes = $this->variant !== null
            ? $this->theme()->classes('button', [
                'variant' => $this->variant,
                'size' => $this->size,
            ])
            : $this->theme()->classes('link', ['active' => $this->active]);

        $attrs = $this->buildAttributeString(
            $classes,
            [
                'href' => $this->href,
                'target' => $this->target,
                'rel' => $this->rel,
                'aria-current' => $this->active ? 'page' : null,
            ],
        );

        return sprintf('<a%s>%s</a>', $attrs, $this->escape($this->label));
    }
}
