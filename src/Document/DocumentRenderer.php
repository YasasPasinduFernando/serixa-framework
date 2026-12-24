<?php

declare(strict_types=1);

namespace Serixa\Document;

use Serixa\Contracts\DocumentInterface;
use Serixa\Contracts\WidgetInterface;
use Serixa\Pipeline\RenderPipeline;
use Serixa\Rendering\Renderer;
use Serixa\Runtime\RenderContext;
use Serixa\Runtime\WidgetContext;
use Serixa\Theme\ThemeManager;

/**
 * Coordinates Html -> Head (SEO + Assets) -> Body (widgets) into a complete HTML document.
 */
final class DocumentRenderer
{
    public function __construct(
        private readonly ?Renderer $fragmentRenderer = null,
        private readonly ?RenderPipeline $pipeline = null,
        private readonly ?WidgetContext $widgetContext = null,
    ) {
    }

    public static function make(?Renderer $fragmentRenderer = null): self
    {
        return new self($fragmentRenderer);
    }

    public static function usingPipeline(?RenderPipeline $pipeline = null, ?WidgetContext $context = null): self
    {
        return new self(null, $pipeline ?? RenderPipeline::default(), $context);
    }

    public static function withContext(WidgetContext $context): self
    {
        return self::usingPipeline(RenderPipeline::default(), $context);
    }

    public function render(DocumentInterface $document): string
    {
        $head = Head::make();
        $document->seo()->applyTo($head);
        $document->assets()->applyTo($head);

        $renderChildren = function () use ($document): string {
            $bodyInner = '';

            foreach ($document->bodyChildren() as $child) {
                $bodyInner .= $child instanceof WidgetInterface
                    ? $this->renderFragment($child, $document)
                    : $child;
            }

            return $bodyInner;
        };

        $theme = $document instanceof Document ? $document->getTheme() : null;
        $bodyInner = $theme !== null
            ? ThemeManager::withTheme($theme, $renderChildren)
            : $renderChildren();

        $body = $document instanceof Document
            ? $document->getBody()
            : Body::make(...$document->bodyChildren());

        $dir = $document instanceof Document ? $document->textDirection() : 'ltr';
        $colorMode = $document instanceof Document ? $document->getColorMode() : 'light';
        $htmlClass = $colorMode === 'dark' ? 'dark' : '';
        $htmlAttrs = $colorMode !== 'light' ? ['data-theme' => $colorMode] : [];
        $html = Html::make($document->getLanguage(), $dir, $htmlClass, $htmlAttrs);

        return $html->wrap($head->render() . $body->wrap($bodyInner));
    }

    private function renderFragment(WidgetInterface $widget, ?DocumentInterface $document = null): string
    {
        if ($this->fragmentRenderer !== null) {
            return $this->fragmentRenderer->renderWidget($widget);
        }

        $widgetContext = $this->widgetContext;
        if ($widgetContext === null) {
            $widgetContext = $document instanceof Document
                ? new WidgetContext(
                    theme: $document->getTheme() ?? ThemeManager::current(),
                    locale: $document->getLanguage(),
                    textDirection: $document->textDirection(),
                    colorMode: $document->getColorMode(),
                )
                : WidgetContext::defaults();
        }

        $context = new RenderContext(
            widgetContext: $widgetContext,
        );
        $context->setRoot($widget);
        $context->setHtml('');

        ($this->pipeline ?? RenderPipeline::default())->run($context);

        return $context->html();
    }
}
