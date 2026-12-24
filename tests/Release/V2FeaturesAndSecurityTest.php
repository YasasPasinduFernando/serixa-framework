<?php

declare(strict_types=1);

namespace Serixa\Tests\Release;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Serixa\Component\ActivityItem;
use Serixa\Component\AppBar;
use Serixa\Component\Avatar;
use Serixa\Component\Button;
use Serixa\Component\DataTable;
use Serixa\Component\EmptyState;
use Serixa\Component\Form;
use Serixa\Component\Grid;
use Serixa\Component\Link;
use Serixa\Component\Logo;
use Serixa\Component\Metric;
use Serixa\Component\Modal;
use Serixa\Component\PageHeader;
use Serixa\Component\Pagination;
use Serixa\Component\Row;
use Serixa\Component\Scaffold;
use Serixa\Component\SearchField;
use Serixa\Component\StatCard;
use Serixa\Component\Text;
use Serixa\Component\Toast;
use Serixa\Component\Toolbar;
use Serixa\Document\Asset\AssetBundle;
use Serixa\Document\Document;
use Serixa\Document\DocumentRenderer;
use Serixa\Document\Element\Script;
use Serixa\Registry\WidgetRegistry;
use Serixa\Runtime\ClientRuntime;
use Serixa\Runtime\RenderContext;
use Serixa\Serixa;
use Serixa\State\StateManager;
use Serixa\Styling\StyleCompiler;
use Serixa\Styling\ThemeCompiler;
use Serixa\Support\AttributeBag;
use Serixa\Theme\CustomTheme;
use Serixa\Theme\DefaultTheme;
use Serixa\Theme\ThemeManager;
use Serixa\Token\ColorToken;

final class V2FeaturesAndSecurityTest extends TestCase
{
    protected function tearDown(): void
    {
        ThemeManager::reset();
        StateManager::reset();
    }

    public function testVersionConstantsMatchRelease(): void
    {
        $this->assertSame('2.0.0', Serixa::VERSION);
        $this->assertSame('8.2.0', Serixa::MIN_PHP);
        $this->assertSame('2.0.0', (new AssetBundle('app'))->version());
    }

    public function testAttributeBagRejectsInlineEventHandlersSrcdocAndSvgDataUri(): void
    {
        $bag = new AttributeBag();

        foreach ([
            ['onclick' => 'alert(1)'],
            ['ONLOAD' => 'alert(1)'],
            ['srcdoc' => '<script>alert(1)</script>'],
            ['src' => 'data:image/svg+xml;base64,PHN2Zz4='],
            ['src' => 'data:text/html,<script>alert(1)</script>'],
            ['poster' => 'javascript:alert(1)'],
            ['cite' => 'vbscript:msgbox(1)'],
            ['background' => 'data:text/javascript,alert(1)'],
        ] as $unsafe) {
            try {
                $bag->build($unsafe);
                $this->fail('Expected InvalidArgumentException for ' . json_encode($unsafe));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        $safe = $bag->build(['src' => 'data:image/png;base64,iVBORw0KGgo=']);
        $this->assertStringContainsString('data:image/png;base64,', $safe);
    }

    public function testTextAsAllowsOnlySafeSemanticTags(): void
    {
        $this->assertSame('<blockquote class="text-base font-normal text-slate-900 dark:text-slate-100">Quote</blockquote>', Text::make('Quote')->as('blockquote')->render());

        $this->expectException(InvalidArgumentException::class);
        Text::make('Unsafe')->as('script');
    }

    public function testLogoHrefRejectsJavascriptSchemeAndIsolatesInnerAttributes(): void
    {
        $html = Logo::make()->text('SERIXA')->href('/docs')->id('brand-link')->render();
        $this->assertSame(1, substr_count($html, 'id="brand-link"'));
        $this->assertStringContainsString('<a', $html);
        $this->assertStringContainsString('href="/docs"', $html);

        $this->expectException(InvalidArgumentException::class);
        Logo::make()->text('Bad')->href('javascript:alert(1)')->render();
    }

    public function testScriptJsonLdEscapesScriptCloseTagAndHtmlComment(): void
    {
        $script = Script::jsonLd('{"bio":"</script><script>alert(1)</script><!--x"}')->render();
        $this->assertStringNotContainsString('</script><script>', $script);
        $this->assertStringContainsString('<\/script', $script);
        $this->assertStringContainsString('\u003c!--', $script);
    }

    public function testMultiNodeWidgetsDoNotLeakRootIdOntoInnerChrome(): void
    {
        $widgets = [
            'w-act' => ActivityItem::make('Deploy')->icon('✓')->description('Ok')->timestamp('1m')->id('w-act'),
            'w-appbar' => AppBar::make()->title('App')->actions([Button::make('Save')])->id('w-appbar'),
            'w-avatar' => Avatar::make('AL')->id('w-avatar'),
            'w-dt' => DataTable::make()->caption('Users')->headers(['Name'])->rows([['Ada']])->id('w-dt'),
            'w-empty' => EmptyState::make()->icon('?')->title('None')->description('Empty')->action(Button::make('Add'))->id('w-empty'),
            'w-metric' => Metric::make('Users', '42')->id('w-metric'),
            'w-ph' => PageHeader::make('Home')->subtitle('Sub')->actions(Button::make('Go'))->id('w-ph'),
            'w-pg' => Pagination::make()->currentPage(2)->totalPages(5)->urlForPage(static fn (int $p): string => '?p=' . $p)->id('w-pg'),
            'w-scaf' => Scaffold::make()->appBar('Top')->sidebar('Nav')->body('Main')->footer('Foot')->id('w-scaf'),
            'w-stat' => StatCard::make('Revenue', '$1k')->icon('$')->subtitle('MTD')->trend('+5%')->id('w-stat'),
            'w-tb' => Toolbar::make()->leading('L')->center('C')->trailing('T')->id('w-tb'),
        ];

        foreach ($widgets as $id => $widget) {
            $html = $widget->render();
            $this->assertSame(1, substr_count($html, 'id="' . $id . '"'), 'Duplicate root id rendered for ' . $widget::class);
        }
    }

    public function testPaginationCurrentPageIsNotAriaDisabled(): void
    {
        $html = Pagination::make()->currentPage(2)->totalPages(4)->urlForPage(static fn (int $p): string => '/p/' . $p)->render();
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('>2</span>', $html);
        $this->assertStringNotContainsString('aria-disabled="true"', $html);
    }

    public function testSearchFieldAddsIconPaddingAndClientRuntimeFixesInteractiveModules(): void
    {
        $html = SearchField::make('q')->icon('🔍')->render();
        $this->assertStringContainsString('pl-10', $html);

        $js = (string) file_get_contents(ClientRuntime::scriptPath());
        $this->assertStringContainsString("version: '2.0.0'", $js);
        $this->assertStringContainsString('selectorEscape', $js);
        $this->assertStringContainsString('data-serixa-toast-dismiss', $js);
        $this->assertStringContainsString('data-serixa-duration', $js);
        $this->assertStringNotContainsString("setOpen(rootEl, false);\n          if (panel)", $js);
    }

    public function testDefaultThemeIncludesDarkVariantsAndCompiledTabRules(): void
    {
        $theme = new DefaultTheme();
        $this->assertContains('dark:text-slate-200', $theme->buttonGhost());
        $this->assertContains('dark:hover:bg-slate-800', $theme->buttonGhost());
        $this->assertContains('dark:text-sky-400', $theme->classes('link'));
        $this->assertContains('dark:text-teal-400', $theme->classes('spinner'));
        $this->assertContains('dark:bg-slate-800', $theme->classes('progress'));
        $this->assertContains('dark:text-rose-400', $theme->classes('dropdownItem', ['danger' => true]));

        $css = implode("\n", array_map(static fn ($rule) => $rule->toCss(), (new ThemeCompiler())->compile()));
        $this->assertStringContainsString('[data-serixa-tab][aria-selected="true"]', $css);
        $this->assertStringContainsString(':is(.dark, [data-theme="dark"])', $css);

        $customCss = implode("\n", array_map(
            static fn ($rule) => $rule->toCss(),
            (new ThemeCompiler())->withTokenOverrides(['color.primary' => ['light' => '#112233', 'dark' => '#445566']])->compile(),
        ));
        $this->assertStringContainsString('--sx-color-primary:#112233', $customCss);
        $this->assertStringContainsString('--sx-color-primary:#445566', $customCss);
    }

    public function testGridRowWrapWidgetWhenLinkVariantsModalSizeToastAndFormCsrf(): void
    {
        $button = Button::make('Save')->when(false, static fn (Button $b) => $b->danger(), static fn (Button $b) => $b->secondary());
        $this->assertStringContainsString('sx-btn-secondary', $button->render());

        $row = Row::make('A', 'B')->wrap()->gap(4)->render();
        $this->assertStringContainsString('flex-wrap', $row);

        $grid = Grid::make('1', '2', '3')->columns(['base' => 1, 'md' => 2, 'lg' => 3])->gap('lg')->fill()->render();
        $this->assertStringContainsString('grid ', $grid);
        $this->assertStringContainsString('grid-cols-1 md:grid-cols-2 lg:grid-cols-3 w-full gap-6', $grid);
        $this->assertTrue(WidgetRegistry::withDefaults()->has('grid'));

        $link = Link::make('Docs')->href('/docs')->primary()->size('sm')->active()->render();
        $this->assertStringContainsString('sx-btn-primary', $link);
        $this->assertStringContainsString('sx-btn-sm', $link);
        $this->assertStringContainsString('aria-current="page"', $link);

        $modal = Modal::make()->title('Confirm')->size('lg')->render();
        $this->assertStringContainsString('max-w-2xl', $modal);

        $toast = Toast::make()->message('Done')->duration(6500)->dismissible(true)->render();
        $this->assertStringContainsString('fixed ', $toast);
        $this->assertStringContainsString('data-serixa-duration="6500"', $toast);
        $this->assertStringContainsString('data-serixa-toast-dismiss', $toast);

        $form = Form::make()->csrf('tok<1>', '_csrf')->action('/submit')->render();
        $this->assertStringContainsString('<input type="hidden" name="_csrf" value="tok&lt;1&gt;" />', $form);
    }

    public function testCustomThemeScopedDocumentRenderingStateAndManifestVersion(): void
    {
        $custom = CustomTheme::extend()
            ->withToken(ColorToken::primary(), ['bg-indigo-600'])
            ->withComponent('button', static fn (array $state, array $base): array => array_merge($base, ['tracking-wide']));

        $this->assertSame(['bg-indigo-600'], $custom->token(ColorToken::primary()));

        $doc = Document::make()
            ->title('Dark Custom')
            ->colorMode('dark')
            ->theme($custom)
            ->body(Button::make('Action'));

        $html = DocumentRenderer::make()->render($doc);
        $this->assertStringContainsString('class="dark"', $html);
        $this->assertStringContainsString('data-theme="dark"', $html);
        $this->assertStringContainsString('tracking-wide', $html);

        // ThemeManager must restore previous theme after DocumentRenderer finishes
        $this->assertNotSame($custom, ThemeManager::current());

        $state = new StateManager();
        $state->get('counter')->set('value', 9);
        $ctx = new RenderContext(stateManager: $state);
        $this->assertSame(9, $ctx->stateManager()->get('counter')->get('value'));

        $caught = false;
        try {
            ThemeManager::withTheme($custom, static function (): void {
                throw new RuntimeException('boom');
            });
        } catch (RuntimeException) {
            $caught = true;
        }
        $this->assertTrue($caught);
        $this->assertNotSame($custom, ThemeManager::current());

        $tmpDir = sys_get_temp_dir() . '/serixa-style-test-' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0777, true);
        try {
            $result = (new StyleCompiler())->compile($tmpDir);
            $this->assertSame('2.0.0', $result['manifest']->toArray()['version']);
        } finally {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($tmpDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($it as $item) {
                $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            }
            rmdir($tmpDir);
        }
    }
}
