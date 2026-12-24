<?php

declare(strict_types=1);

namespace Serixa\Component;

use InvalidArgumentException;
use Serixa\Component\Concerns\HasChildren;
use Serixa\Component\Concerns\HasFill;
use Serixa\Component\Concerns\ResolvesTheme;
use Serixa\Contracts\WidgetInterface;

/**
 * Responsive CSS Grid container supporting scalar or breakpoint column counts.
 *
 * @example Grid::make($cards)->columns(['base' => 1, 'md' => 2, 'lg' => 3])->gap('md')
 */
final class Grid extends Component
{
    use HasChildren;
    use HasFill;
    use ResolvesTheme;

    private string $columnsSpec = '1';

    private int|float|string $gap = 'md';

    private function __construct()
    {
        parent::__construct();
    }

    /**
     * @param WidgetInterface|string|list<WidgetInterface|string> ...$children
     */
    public static function make(WidgetInterface|string|array ...$children): self
    {
        $grid = new self();
        $grid->setChildren(self::normalizeChildren($children));

        return $grid;
    }

    /**
     * Set column count (`1`..`12`) or breakpoint map (`['base' => 1, 'md' => 2, 'lg' => 3]`).
     *
     * @param int|array<string, int> $columns
     */
    public function columns(int|array $columns): self
    {
        if (is_int($columns)) {
            $this->assertColumnCount($columns);
            $this->columnsSpec = (string) $columns;

            return $this;
        }

        if ($columns === []) {
            throw new InvalidArgumentException('Grid columns array cannot be empty.');
        }

        $allowedBreakpoints = ['base', 'sm', 'md', 'lg', 'xl', '2xl'];
        $parts = [];

        foreach ($columns as $breakpoint => $count) {
            if (! in_array($breakpoint, $allowedBreakpoints, true)) {
                throw new InvalidArgumentException(sprintf(
                    'Invalid grid breakpoint "%s". Allowed: %s.',
                    $breakpoint,
                    implode(', ', $allowedBreakpoints),
                ));
            }

            $this->assertColumnCount($count);
            $parts[] = $breakpoint === 'base' ? (string) $count : $breakpoint . ':' . $count;
        }

        $this->columnsSpec = implode(',', $parts);

        return $this;
    }

    public function gap(int|float|string $gap): self
    {
        $this->gap = $gap;

        return $this;
    }

    public function render(): string
    {
        $attrs = $this->buildAttributeString(
            $this->theme()->classes('grid', [
                'columns' => $this->columnsSpec,
                'gap' => $this->gap,
                'fill' => $this->isFill(),
            ]),
        );

        return sprintf('<div%s>%s</div>', $attrs, $this->renderChildren($this->getChildren()));
    }

    private function assertColumnCount(int $count): void
    {
        if ($count < 1 || $count > 12) {
            throw new InvalidArgumentException(sprintf(
                'Grid column count must be between 1 and 12, got %d.',
                $count,
            ));
        }
    }
}
