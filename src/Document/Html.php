<?php

declare(strict_types=1);

namespace Serixa\Document;

use Serixa\Support\AttributeBag;
use Serixa\Support\HtmlEscaper;

/**
 * Root &lt;html&gt; element wrapper.
 */
final class Html
{
    /**
     * @param array<string, string|bool|null> $attributes
     */
    public function __construct(
        private readonly string $language = 'en',
        private readonly string $dir = 'ltr',
        private readonly HtmlEscaper $escaper = new HtmlEscaper(),
        private readonly string $class = '',
        private readonly array $attributes = [],
    ) {
    }

    /**
     * @param array<string, string|bool|null> $attributes
     */
    public static function make(
        string $language = 'en',
        string $dir = 'ltr',
        string $class = '',
        array $attributes = [],
    ): self {
        return new self($language, $dir, new HtmlEscaper(), $class, $attributes);
    }

    public function language(): string
    {
        return $this->language;
    }

    public function dir(): string
    {
        return $this->dir;
    }

    public function wrap(string $innerHtml): string
    {
        $attrs = array_merge($this->attributes, [
            'lang' => $this->language,
            'dir' => $this->dir,
            'class' => $this->class !== '' ? $this->class : null,
        ]);

        return sprintf(
            '<!DOCTYPE html><html%s>%s</html>',
            (new AttributeBag($this->escaper))->build($attrs),
            $innerHtml,
        );
    }
}
