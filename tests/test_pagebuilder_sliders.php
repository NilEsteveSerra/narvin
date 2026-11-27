<?php

declare(strict_types=1);

/**
 * CLI unit & security tests for NarvinPageBuilder v0.1.0 + Cartzilla8Template v0.1.0:
 * - StyleSanitizer: layout.mode, layout.slider clamping, layout.height_desktop/tablet/mobile + XSS/CSS-injection rejection
 * - CssCompiler: responsive desktop/tablet/mobile heights and slider CSS custom properties
 * - PageBuilderRenderer: Container Slider mode (2-column row with 3-image slider + fixed heading/text/button,
 *   heading slider, empty container slider) across both default and cartzilla8 templates
 * - SliderWidget v0.1.0: multi-item responsive carousel, step_mode one vs group, responsive heights,
 *   clickable image-only slide, LCP/lazy image priority, XSS/URL sanitization
 * - Static security & storefront contract scans on NarvinPageBuilder v0.1.0 JS/templates
 */

namespace Zencart\ResourceLoaders {
    class TemplateResolver
    {
        public function getTemplateInheritanceChain(string $templateKey): array
        {
            if ($templateKey === 'cartzilla8') {
                return ['cartzilla8', 'template_default'];
            }
            return [$templateKey];
        }

        public function getTemplateFilesystemPath(string $templateKey): ?string
        {
            $root = dirname(__DIR__, 1);
            if ($templateKey === 'cartzilla8') {
                return $root . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8';
            }
            if ($templateKey === 'template_default') {
                return $root . '/zencart/includes/templates/template_default';
            }
            return null;
        }
    }
}

namespace {
    define('IS_ADMIN_FLAG', false);
    define('IS_AJAX_REQUEST', false);
    define('DIR_FS_CATALOG', dirname(__DIR__) . '/zencart/');
    define('DIR_FS_ADMIN', dirname(__DIR__) . '/zencart/admin/');
    define('DIR_WS_CATALOG', '/');
    define('DIR_WS_IMAGES', 'images/');
    define('DIR_WS_TEMPLATE', 'includes/templates/template_default/');
    define('CHARSET', 'utf-8');

    define('TABLE_LANGUAGES', 'languages');
    define('TABLE_NARVIN_PB_LAYOUTS', 'narvin_pb_layouts');
    define('TABLE_NARVIN_PB_LAYOUT_CONTENT', 'narvin_pb_layout_content');
    define('TABLE_NARVIN_PB_TEMPLATES', 'narvin_pb_templates');
    define('TEXT_NPB_PREV_SLIDE', 'Previous slide');
    define('TEXT_NPB_NEXT_SLIDE', 'Next slide');
    define('TEXT_NPB_GO_TO_SLIDE', 'Go to slide');

    if (!class_exists('queryFactory')) {
        class queryFactory {}
    }

    if (!class_exists('base')) {
        class base
        {
            /** @var array<string, list<object>> */
            public static array $listeners = [];

            public function attach(object $observer, array $events): void
            {
                foreach ($events as $event) {
                    self::$listeners[$event][] = $observer;
                }
            }

            public function notify(string $eventID, mixed $param1 = [], mixed &$param2 = null, mixed &$param3 = null): void
            {
                foreach (self::$listeners[$eventID] ?? [] as $obs) {
                    $snake = strtolower($eventID);
                    if (method_exists($obs, $snake)) {
                        $obs->{$snake}($this, $eventID, $param1, $param2, $param3);
                        continue;
                    }
                    if (method_exists($obs, 'update')) {
                        $obs->update($this, $eventID, $param1, $param2, $param3);
                    }
                }
            }
        }
    }

    if (!function_exists('zen_output_string_protected')) {
        function zen_output_string_protected(mixed $string): string
        {
            return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
    }

    $repoRoot = dirname(__DIR__);
    $npbV010 = $repoRoot . '/custom/zc_plugins/NarvinPageBuilder/v0.1.0';
    $npbClasses = $npbV010 . '/catalog/includes/classes';

    foreach ([
        $npbClasses . '/Database/LayoutRepository.php',
        $npbClasses . '/Schema/HtmlSanitizer.php',
        $npbClasses . '/Schema/StyleSanitizer.php',
        $npbClasses . '/Schema/CssCompiler.php',
        $npbClasses . '/Schema/TreeSanitizer.php',
        $npbClasses . '/Widgets/WidgetInterface.php',
        $npbClasses . '/Widgets/AbstractWidget.php',
        $npbClasses . '/Widgets/Core/HeadingWidget.php',
        $npbClasses . '/Widgets/Core/TextWidget.php',
        $npbClasses . '/Widgets/Core/ImageWidget.php',
        $npbClasses . '/Widgets/Core/ButtonWidget.php',
        $npbClasses . '/Widgets/Core/HtmlWidget.php',
        $npbClasses . '/Widgets/Core/SpacerDividerWidget.php',
        $npbClasses . '/Widgets/Core/SliderWidget.php',
        $npbClasses . '/Widgets/Core/BannerCountdownWidget.php',
        $npbClasses . '/Widgets/Core/ProductGridWidget.php',
        $npbClasses . '/Widgets/Core/CategoryGridWidget.php',
        $npbClasses . '/Widgets/Core/GlobalTemplateWidget.php',
        $npbClasses . '/Widgets/WidgetRegistry.php',
        $npbClasses . '/Renderer/PageBuilderRenderer.php',
    ] as $file) {
        require_once $file;
    }

    $failures = 0;
    $assert = static function (bool $cond, string $msg) use (&$failures): void {
        if (!$cond) {
            fwrite(STDERR, "FAIL: {$msg}\n");
            $failures++;
        } else {
            echo "PASS: {$msg}\n";
        }
    };

    $GLOBALS['zco_notifier'] = new base();
    \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::reset();
    $registry = \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::getInstance();

    // -------------------------------------------------------------------------
    // 1. StyleSanitizer: layout.mode, slider clamping, heights & injection checks
    // -------------------------------------------------------------------------
    $cleanStyle = \Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\StyleSanitizer::sanitize([
        'layout' => [
            'mode' => 'slider',
            'height_desktop' => '420px',
            'height_tablet' => '50vh',
            'height_mobile' => 'auto',
            'min_height' => '240px',
            'slider' => [
                'slides_desktop' => 99,
                'slides_tablet' => 0,
                'slides_mobile' => 5,
                'step_mode' => 'group',
                'space_between' => 200,
                'autoplay' => '1',
                'interval_ms' => 500,
                'loop' => false,
                'show_arrows' => true,
                'show_dots' => '0',
            ],
        ],
    ]);

    $assert(($cleanStyle['layout']['mode'] ?? '') === 'slider', 'StyleSanitizer keeps layout.mode=slider');
    $assert(($cleanStyle['layout']['height_desktop'] ?? '') === '420px', 'StyleSanitizer keeps valid px height_desktop');
    $assert(($cleanStyle['layout']['height_tablet'] ?? '') === '50vh', 'StyleSanitizer keeps valid vh height_tablet');
    $assert(($cleanStyle['layout']['height_mobile'] ?? '') === 'auto', 'StyleSanitizer keeps auto height_mobile');
    $assert(($cleanStyle['layout']['slider']['slides_desktop'] ?? 0) === 6, 'StyleSanitizer clamps slides_desktop to max 6');
    $assert(($cleanStyle['layout']['slider']['slides_tablet'] ?? 0) === 1, 'StyleSanitizer clamps slides_tablet to min 1');
    $assert(($cleanStyle['layout']['slider']['slides_mobile'] ?? 0) === 3, 'StyleSanitizer clamps slides_mobile to max 3');
    $assert(($cleanStyle['layout']['slider']['step_mode'] ?? '') === 'group', 'StyleSanitizer preserves step_mode=group');
    $assert(($cleanStyle['layout']['slider']['space_between'] ?? -1) === 64, 'StyleSanitizer clamps space_between to 64');
    $assert(($cleanStyle['layout']['slider']['autoplay'] ?? false) === true, 'StyleSanitizer parses autoplay string "1"');
    $assert(($cleanStyle['layout']['slider']['interval_ms'] ?? 0) === 2000, 'StyleSanitizer clamps interval_ms to min 2000');
    $assert(($cleanStyle['layout']['slider']['loop'] ?? true) === false, 'StyleSanitizer preserves loop=false');
    $assert(($cleanStyle['layout']['slider']['show_dots'] ?? true) === false, 'StyleSanitizer parses show_dots "0" as false');

    $badStyle = \Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\StyleSanitizer::sanitize([
        'layout' => [
            'mode' => 'invalid_mode',
            'height_desktop' => '-20px',
            'height_tablet' => '100px;background:red',
            'height_mobile' => 'expression(alert(1))',
            'min_height' => '</style><script>alert(1)</script>',
            'slider' => [
                'step_mode' => 'hack',
            ],
        ],
    ]);

    $assert(!isset($badStyle['layout']['mode']), 'StyleSanitizer omits invalid layout.mode');
    $assert(!isset($badStyle['layout']['height_desktop']), 'StyleSanitizer rejects negative height_desktop');
    $assert(!isset($badStyle['layout']['height_tablet']), 'StyleSanitizer rejects CSS semicolon injection in height_tablet');
    $assert(!isset($badStyle['layout']['height_mobile']), 'StyleSanitizer rejects expression() in height_mobile');
    $assert(!isset($badStyle['layout']['min_height']), 'StyleSanitizer rejects </style><script> in min_height');
    $assert(($badStyle['layout']['slider']['step_mode'] ?? '') === 'one', 'StyleSanitizer falls back invalid step_mode to one');

    // -------------------------------------------------------------------------
    // 2. CssCompiler: responsive desktop/tablet/mobile rules
    // -------------------------------------------------------------------------
    $compiledCss = \Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\CssCompiler::compileTree([
        'version' => 1,
        'nodes' => [
            [
                'id' => 'npb_slider_box',
                'node_type' => 'container',
                'style' => $cleanStyle,
                'children' => [],
            ],
            [
                'id' => 'npb_regular_box',
                'node_type' => 'container',
                'style' => [
                    'layout' => [
                        'height_desktop' => '300px',
                        'height_tablet' => '240px',
                        'height_mobile' => '180px',
                    ],
                ],
                'children' => [],
            ],
        ],
    ]);

    $assert(str_contains($compiledCss, '[data-npb-id="npb_slider_box"] { --npb-slide-min-height: 240px; --npb-slide-height: 420px; }'), 'CssCompiler emits slider CSS variables for desktop');
    $assert(str_contains($compiledCss, '[data-npb-id="npb_regular_box"] { height: 300px; }'), 'CssCompiler emits regular container height for desktop');
    $assert(str_contains($compiledCss, "@media (max-width: 991.98px) {\n  [data-npb-id=\"npb_slider_box\"] { --npb-slide-height: 50vh; }\n  [data-npb-id=\"npb_regular_box\"] { height: 240px; }\n}"), 'CssCompiler emits tablet media query height rules');
    $assert(str_contains($compiledCss, "@media (max-width: 767.98px) {\n  [data-npb-id=\"npb_slider_box\"] { --npb-slide-height: auto; }\n  [data-npb-id=\"npb_regular_box\"] { height: 180px; }\n}"), 'CssCompiler emits mobile media query height rules');

    // 2b. CssCompiler scopes parent row gap to direct .npb-col children via --npb-parent-gap so nested column gaps do not shadow it
    $rowGapCss = \Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\CssCompiler::compileTree([
        'nodes' => [
            [
                'id' => 'npb_sec_row',
                'node_type' => 'container',
                'style' => ['layout' => ['direction' => 'row', 'gap' => '24px']],
                'children' => [
                    [
                        'id' => 'npb_col_a',
                        'node_type' => 'container',
                        'style' => ['layout' => ['direction' => 'column', 'gap' => '12px']],
                        'children' => [],
                    ],
                ],
            ],
        ],
    ]);
    $assert(
        str_contains($rowGapCss, '[data-npb-id="npb_sec_row"] > .npb-col { --npb-parent-gap: 24px; }')
        && str_contains($rowGapCss, '[data-npb-id="npb_sec_row"] { gap: 24px; }')
        && str_contains($rowGapCss, '[data-npb-id="npb_col_a"] { gap: 12px; }')
        && !str_contains($rowGapCss, '--npb-gap:'),
        'CssCompiler scopes row gap via --npb-parent-gap without shadowing nested column gaps'
    );

    // -------------------------------------------------------------------------
    // 3. PageBuilderRenderer: 2-column row (Col 1: 3-image Container Slider, Col 2: Fixed Heading/Text/Button)
    // -------------------------------------------------------------------------
    $renderer = new \Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer\PageBuilderRenderer(new queryFactory());
    $twoColTree = [
        'version' => 1,
        'nodes' => [
            [
                'id' => 'npb_sec_two_col',
                'node_type' => 'container',
                'style' => [
                    'layout' => ['width' => 'container', 'direction' => 'row', 'wrap' => 'wrap', 'gap' => '24px'],
                ],
                'children' => [
                    [
                        'id' => 'npb_col_slider',
                        'node_type' => 'container',
                        'style' => [
                            'layout' => [
                                'col_xs' => 12,
                                'col_lg' => 6,
                                'mode' => 'slider',
                                'height_desktop' => '360px',
                                'height_tablet' => '280px',
                                'height_mobile' => '200px',
                                'slider' => [
                                    'slides_desktop' => 3,
                                    'slides_tablet' => 2,
                                    'slides_mobile' => 1,
                                    'step_mode' => 'group',
                                    'space_between' => 12,
                                    'autoplay' => true,
                                    'interval_ms' => 4000,
                                    'loop' => true,
                                    'show_arrows' => true,
                                    'show_dots' => true,
                                ],
                            ],
                        ],
                        'children' => [
                            [
                                'id' => 'npb_img_1',
                                'node_type' => 'widget',
                                'widget_type' => 'image',
                                'settings' => ['src' => 'images/pagebuilder/s1.webp', 'alt' => 'Slide 1'],
                            ],
                            [
                                'id' => 'npb_img_2',
                                'node_type' => 'widget',
                                'widget_type' => 'image',
                                'settings' => ['src' => 'images/pagebuilder/s2.webp', 'alt' => 'Slide 2'],
                            ],
                            [
                                'id' => 'npb_img_3',
                                'node_type' => 'widget',
                                'widget_type' => 'image',
                                'settings' => ['src' => 'images/pagebuilder/s3.webp', 'alt' => 'Slide 3'],
                            ],
                        ],
                    ],
                    [
                        'id' => 'npb_col_fixed',
                        'node_type' => 'container',
                        'style' => [
                            'layout' => ['col_xs' => 12, 'col_lg' => 6, 'direction' => 'column', 'gap' => '12px'],
                        ],
                        'children' => [
                            [
                                'id' => 'npb_fixed_h',
                                'node_type' => 'widget',
                                'widget_type' => 'heading',
                                'settings' => ['tag' => 'h2', 'text' => 'Coleccion Destacada'],
                            ],
                            [
                                'id' => 'npb_fixed_t',
                                'node_type' => 'widget',
                                'widget_type' => 'text',
                                'settings' => ['content' => '<p>Texto fijo a la derecha.</p>'],
                            ],
                            [
                                'id' => 'npb_fixed_b',
                                'node_type' => 'widget',
                                'widget_type' => 'button',
                                'settings' => ['label' => 'Ver mas', 'url' => 'index.php?main_page=products_new'],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $defaultHtml = $renderer->renderTree($twoColTree, ['template_key' => '']);
    $assert(str_contains($defaultHtml, 'npb-container-slider npb-has-slide-height'), 'Default template marks Col 1 as container slider with responsive height');
    $assert(str_contains($defaultHtml, 'data-npb-slider') && str_contains($defaultHtml, 'data-slides-desktop="3"') && str_contains($defaultHtml, 'data-step-mode="group"'), 'Default container slider emits multi-item & group data attributes');
    $assert(substr_count($defaultHtml, 'class="npb-slide npb-container-slide"') === 3, 'Default container slider wraps all 3 child image widgets as slides');
    $assert(str_contains($defaultHtml, '<svg ') && !str_contains($defaultHtml, 'ci-chevron'), 'Default container slider uses inline SVG icons instead of template icon fonts');
    $assert(str_contains($defaultHtml, 'Coleccion Destacada') && str_contains($defaultHtml, 'Ver mas'), 'Col 2 fixed heading/text/button rendered alongside Col 1 slider');

    $cz8Html = $renderer->renderTree($twoColTree, ['template_key' => 'cartzilla8']);
    $assert(str_contains($cz8Html, 'cz8-container-slider'), 'Cartzilla 8 resolves container_slider.php override');
    $assert(substr_count($cz8Html, 'class="swiper-slide h-auto cz8-container-slide"') === 3, 'Cartzilla 8 container slider wraps all 3 slides');
    if (preg_match('/data-swiper="([^"]+)"/', $cz8Html, $m)) {
        $decodedSwiper = json_decode(htmlspecialchars_decode($m[1], ENT_QUOTES), true);
        $assert(is_array($decodedSwiper), 'Cartzilla 8 container slider data-swiper JSON decodes cleanly');
        $assert(($decodedSwiper['breakpoints'][992]['slidesPerView'] ?? 0) === 3, 'Cartzilla 8 container slider desktop slidesPerView=3');
        $assert(($decodedSwiper['breakpoints'][992]['slidesPerGroup'] ?? 0) === 3, 'Cartzilla 8 container slider desktop slidesPerGroup=3');
        $assert(($decodedSwiper['breakpoints'][768]['slidesPerView'] ?? 0) === 2, 'Cartzilla 8 container slider tablet slidesPerView=2');
        $assert(($decodedSwiper['slidesPerView'] ?? 0) === 1, 'Cartzilla 8 container slider mobile slidesPerView=1');
    } else {
        $assert(false, 'Cartzilla 8 container slider emits data-swiper attribute');
    }

    // Heading slider & empty container slider
    $headingSliderTree = [
        'version' => 1,
        'nodes' => [
            [
                'id' => 'npb_head_slider',
                'node_type' => 'container',
                'style' => [
                    'layout' => ['mode' => 'slider', 'slider' => ['slides_desktop' => 1, 'slides_tablet' => 1, 'slides_mobile' => 1]],
                ],
                'children' => [
                    ['id' => 'h1', 'node_type' => 'widget', 'widget_type' => 'heading', 'settings' => ['tag' => 'h2', 'text' => 'Titulo A']],
                    ['id' => 'h2', 'node_type' => 'widget', 'widget_type' => 'heading', 'settings' => ['tag' => 'h2', 'text' => 'Titulo B']],
                ],
            ],
            [
                'id' => 'npb_empty_slider',
                'node_type' => 'container',
                'style' => ['layout' => ['mode' => 'slider']],
                'children' => [],
            ],
        ],
    ];
    $headingSliderHtml = $renderer->renderTree($headingSliderTree, ['template_key' => '']);
    $assert(substr_count($headingSliderHtml, 'class="npb-slide npb-container-slide"') === 2 && str_contains($headingSliderHtml, 'Titulo A') && str_contains($headingSliderHtml, 'Titulo B'), 'Container slider renders Heading widgets as slides');
    $assert(str_contains($headingSliderHtml, 'data-npb-id="npb_empty_slider"></div>'), 'Empty container slider renders cleanly without arrows or dots');

    // -------------------------------------------------------------------------
    // 4. SliderWidget v0.1.0: multi-item, responsive heights, clickable image-only, LCP/lazy, XSS
    // -------------------------------------------------------------------------
    $sliderWidget = $registry->get('slider');
    $assert($sliderWidget !== null, 'SliderWidget registered');
    if ($sliderWidget !== null) {
        $sanitizedSlider = $sliderWidget->sanitizeSettings([
            'is_lcp' => true,
            'slides_desktop' => 3,
            'slides_tablet' => 2,
            'slides_mobile' => 1,
            'step_mode' => 'group',
            'space_between' => 20,
            'height_desktop' => '400px',
            'height_tablet' => '300px',
            'height_mobile' => 'javascript:alert(1)',
            'slides' => [
                ['image' => 'images/a.webp', 'alt' => 'A', 'cta_url' => 'index.php?main_page=specials', 'overlay_opacity' => '0'],
                ['image' => 'images/b.webp', 'alt' => 'B', 'cta_url' => 'javascript:alert(1)', 'overlay_opacity' => '0'],
                ['image' => 'images/c.webp', 'alt' => 'C', 'overlay_opacity' => '0'],
                ['image' => 'images/d.webp', 'alt' => 'D', 'overlay_opacity' => '0'],
            ],
        ]);
        $assert($sanitizedSlider['height_desktop'] === '400px', 'SliderWidget keeps valid height_desktop');
        $assert($sanitizedSlider['height_mobile'] === '', 'SliderWidget rejects invalid height_mobile');
        $assert($sanitizedSlider['slides'][1]['cta_url'] === '', 'SliderWidget strips javascript: cta_url');

        $defSliderHtml = $sliderWidget->render([
            'id' => 'w_slider_1',
            'node_type' => 'widget',
            'widget_type' => 'slider',
            'settings' => $sanitizedSlider,
        ], ['template_key' => '']);
        $assert(str_contains($defSliderHtml, '--npb-slide-height: 400px;') && str_contains($defSliderHtml, '@media (max-width: 991.98px)'), 'Default slider.php emits responsive height CSS');
        $assert(str_contains($defSliderHtml, '<a class="npb-slide-link" href="index.php?main_page=specials">'), 'Default slider.php wraps image-only slide with clickable link');
        $assert(!str_contains($defSliderHtml, 'npb-slide-content'), 'Default slider.php omits empty slide content for image-only slides');
        preg_match_all('/<img\b[^>]*>/i', $defSliderHtml, $defImgs);
        $assert(str_contains($defImgs[0][0] ?? '', 'fetchpriority="high"') && !str_contains($defImgs[0][0] ?? '', 'loading="lazy"'), 'SliderWidget slide 0 has LCP fetchpriority="high"');
        $assert(str_contains($defImgs[0][3] ?? '', 'fetchpriority="low"') && str_contains($defImgs[0][3] ?? '', 'loading="lazy"'), 'SliderWidget slide 3 (>= slides_desktop=3) has lazy loading');

        $cz8SliderHtml = $sliderWidget->render([
            'id' => 'w_slider_cz8',
            'node_type' => 'widget',
            'widget_type' => 'slider',
            'settings' => $sanitizedSlider,
        ], ['template_key' => 'cartzilla8']);
        $assert(str_contains($cz8SliderHtml, 'npb-has-slide-height') && str_contains($cz8SliderHtml, '--npb-slide-height: 400px;'), 'Cartzilla 8 slider.php emits responsive height rules');
        $assert(str_contains($cz8SliderHtml, 'href="index.php?main_page=specials"'), 'Cartzilla 8 slider.php wraps image-only slide with clickable link');
        if (preg_match('/data-swiper="([^"]+)"/', $cz8SliderHtml, $m2)) {
            $cfg2 = json_decode(htmlspecialchars_decode($m2[1], ENT_QUOTES), true);
            $assert(($cfg2['breakpoints'][992]['slidesPerView'] ?? 0) === 3 && ($cfg2['breakpoints'][992]['slidesPerGroup'] ?? 0) === 3, 'Cartzilla 8 slider.php configures 3-by-3 desktop carousel');
        } else {
            $assert(false, 'Cartzilla 8 slider.php emits data-swiper JSON');
        }
    }

    // -------------------------------------------------------------------------
    // 5. Static Security & Storefront Contract Checks on NarvinPageBuilder v0.1.0
    // -------------------------------------------------------------------------
    $jsFiles = [
        $npbV010 . '/admin/includes/javascript/narvin_page_builder.js',
        $npbV010 . '/catalog/includes/templates/default/jscript/narvin_page_builder.js',
    ];
    foreach ($jsFiles as $jsFile) {
        $jsSrc = (string)file_get_contents($jsFile);
        $hasUnsafeDom = (bool)preg_match('/\b(innerHTML|outerHTML|insertAdjacentHTML|document\.write|eval)\b|\b(alert|confirm|prompt)\s*\(/', $jsSrc);
        $assert(!$hasUnsafeDom, 'No unsafe DOM/dialog sinks in ' . basename(dirname($jsFile, 2)) . '/' . basename($jsFile));
    }

    $defaultTplFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($npbV010 . '/catalog/includes/templates/default'));
    $forbiddenHits = [];
    foreach ($defaultTplFiles as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }
        $content = (string)file_get_contents($fileInfo->getPathname());
        if (preg_match('/--bs-|--cz-|\bci-[a-z0-9-]+|\bbi-[a-z0-9-]+|\bfa-[a-z0-9-]+/', $content, $hit)) {
            $forbiddenHits[] = $fileInfo->getFilename() . ':' . $hit[0];
        }
    }
    $assert($forbiddenHits === [], 'NarvinPageBuilder v0.1.0 default templates/CSS contain zero template-specific tokens/icon classes' . ($forbiddenHits !== [] ? ' (' . implode(', ', $forbiddenHits) . ')' : ''));

    // -------------------------------------------------------------------------
    // 6. Admin 3-Panel WYSIWYG Editor & EN/ES Translation Parity Checks
    // -------------------------------------------------------------------------
    $adminTpl = (string)file_get_contents($npbV010 . '/admin/narvin_page_builder.php');
    $assert(
        str_contains($adminTpl, 'id="npb-sidebar-left"')
            && str_contains($adminTpl, 'id="npb-sidebar-right"')
            && str_contains($adminTpl, 'id="npb-preview-toggle-btn"'),
        'Admin editor ships 3-panel workspace (left Elements, right Inspector, topbar Preview toggle)'
    );

    $enLang = require $npbV010 . '/admin/includes/languages/english/lang.narvin_page_builder.php';
    $esLang = require $npbV010 . '/admin/includes/languages/spanish/lang.narvin_page_builder.php';
    $missingInEs = array_keys(array_diff_key($enLang, $esLang));
    $missingInEn = array_keys(array_diff_key($esLang, $enLang));
    $assert($missingInEs === [] && $missingInEn === [], 'Admin EN/ES language files have identical keys');

    $pbAdminJsSrc = (string)file_get_contents($npbV010 . '/admin/includes/javascript/narvin_page_builder.js');
    $savePos = strpos($pbAdminJsSrc, "apiPost('saveLayout'");
    $saveSlice = $savePos !== false ? substr($pbAdminJsSrc, $savePos, 700) : '';
    $assert(
        str_contains($saveSlice, 'tree = r.content.tree || tree;') && str_contains($saveSlice, 'renderInspector();'),
        'saveLayout handler re-renders Inspector after replacing tree with server response'
    );
    $assert(
        str_contains($pbAdminJsSrc, 'function resolveLiveNode(node)')
        && str_contains($pbAdminJsSrc, 'var target = resolveLiveNode(node);'),
        'Inspector callbacks resolve live nodes via resolveLiveNode() across tree replacements'
    );

    if ($failures > 0) {
        fwrite(STDERR, "\n{$failures} test(s) FAILED.\n");
        exit(1);
    }

    echo "\nAll NarvinPageBuilder v0.1.0 + Cartzilla8 slider tests PASSED.\n";
    exit(0);
}
