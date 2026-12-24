<?php

declare(strict_types=1);

namespace Serixa\Support;

use Serixa\Exception\InvalidArgumentException;

/**
 * Builds a space-prefixed HTML attribute string from a name/value map.
 *
 * Boolean true emits a minimized attribute (e.g. disabled).
 * Null or false omits the attribute.
 */
final class AttributeBag
{
    public function __construct(
        private readonly HtmlEscaper $escaper = new HtmlEscaper(),
    ) {
    }

    /**
     * @param array<string, string|bool|null> $attributes
     */
    public function build(array $attributes): string
    {
        $parts = [];

        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false) {
                continue;
            }

            if (preg_match('/^[a-zA-Z_:][a-zA-Z0-9_.:-]*$/D', $name) !== 1) {
                throw new InvalidArgumentException('Invalid HTML attribute name.');
            }

            $lowerName = strtolower($name);
            if (preg_match('/^on[a-z]/', $lowerName) === 1 || $lowerName === 'srcdoc') {
                throw new InvalidArgumentException(sprintf('Unsafe HTML attribute "%s" is not allowed.', $name));
            }

            $urlAttributes = ['href', 'src', 'action', 'formaction', 'xlink:href', 'poster', 'cite', 'background'];
            if (is_string($value) && in_array($lowerName, $urlAttributes, true)) {
                $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', $value) ?? '';
                if (preg_match('/^(javascript|vbscript):/i', $normalized) === 1) {
                    throw new InvalidArgumentException('Executable URL schemes are not allowed.');
                }

                if (preg_match('/^data:/i', $normalized) === 1) {
                    $safeRaster = in_array($lowerName, ['src', 'poster'], true)
                        && preg_match('/^data:image\/(?:png|jpe?g|gif|webp|avif)(?:;base64|,)/i', $normalized) === 1;
                    if (! $safeRaster) {
                        throw new InvalidArgumentException('Executable URL schemes are not allowed.');
                    }
                }
            }

            $safeName = $this->escaper->escape($name);

            if ($value === true) {
                $parts[] = $safeName;
                continue;
            }

            $parts[] = sprintf('%s="%s"', $safeName, $this->escaper->escape($value));
        }

        if ($parts === []) {
            return '';
        }

        return ' ' . implode(' ', $parts);
    }
}
