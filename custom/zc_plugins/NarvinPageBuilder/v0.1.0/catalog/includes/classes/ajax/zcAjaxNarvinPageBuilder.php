<?php

declare(strict_types=1);

use Zencart\Plugins\Catalog\NarvinPageBuilder\Database\LayoutRepository;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Database\TemplateRepository;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Media\MediaManager;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\TreeSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry;

if (!defined('IS_ADMIN_FLAG') && !defined('IS_AJAX_REQUEST')) {
    die('Illegal Access');
}

class zcAjaxNarvinPageBuilder extends base
{
    public const ALLOWED_METHODS = [
        'getLayout',
        'saveLayout',
        'createLayout',
        'updateLayoutMeta',
        'deleteLayout',
        'duplicateLayout',
        'toggleLayout',
        'listTemplates',
        'saveTemplate',
        'deleteTemplate',
        'getTemplate',
        'listMedia',
        'uploadMedia',
        'searchProducts',
        'listCategories',
    ];

    public function getLayout(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new LayoutRepository($db);
        $layoutId = (int)($_POST['layout_id'] ?? 0);
        $layout = $repo->findById($layoutId);
        if ($layout === null) {
            return $this->fail('Layout not found.', 404);
        }

        $languageId = (int)($_POST['language_id'] ?? $repo->getDefaultLanguageId());
        $fallback = !isset($_POST['strict_lang']) || $_POST['strict_lang'] !== '1';
        $content = $repo->getContent($layoutId, $languageId, $fallback);

        return [
            'ok' => true,
            'layout' => $layout,
            'content' => $content,
        ];
    }

    public function saveLayout(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new LayoutRepository($db);
        $layoutId = (int)($_POST['layout_id'] ?? 0);
        if ($repo->findById($layoutId) === null) {
            return $this->fail('Layout not found.', 404);
        }

        $languageId = (int)($_POST['language_id'] ?? $repo->getDefaultLanguageId());
        $rawTreeJson = (string)($_POST['npb_tree_json'] ?? '{"version":1,"nodes":[]}');
        $decoded = json_decode($rawTreeJson, true);
        if (!is_array($decoded)) {
            return $this->fail('Invalid JSON layout payload.');
        }

        $registry = WidgetRegistry::getInstance();
        $sanitizedTree = TreeSanitizer::sanitize($decoded, $registry);
        $metaTitle = HtmlSanitizer::sanitizePlainText($_POST['meta_title'] ?? '', 255);
        $metaDescription = HtmlSanitizer::sanitizePlainText($_POST['meta_description'] ?? '', 500);

        $repo->saveContent($layoutId, $languageId, $sanitizedTree, $metaTitle, $metaDescription);
        $content = $repo->getContent($layoutId, $languageId, false);

        return [
            'ok' => true,
            'content' => $content,
        ];
    }

    public function createLayout(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new LayoutRepository($db);
        $title = HtmlSanitizer::sanitizePlainText($_POST['title'] ?? '', 191);
        if ($title === '') {
            return $this->fail('Layout title is required.');
        }

        $layoutType = ($_POST['layout_type'] ?? 'zone') === 'landing' ? 'landing' : 'zone';
        $slug = (string)($_POST['slug'] ?? '');
        $layoutKey = (string)($_POST['layout_key'] ?? '');
        $templateKey = HtmlSanitizer::sanitizePlainText($_POST['template_key'] ?? '', 80);
        $status = !empty($_POST['status']) ? 1 : 0;

        $newId = $repo->create([
            'layout_type' => $layoutType,
            'layout_key' => $layoutKey,
            'slug' => $slug,
            'title' => $title,
            'template_key' => $templateKey,
            'status' => $status,
        ]);

        // Optional starter template clone
        $starterTemplateId = (int)($_POST['starter_template_id'] ?? 0);
        if ($starterTemplateId > 0) {
            $tplRepo = new TemplateRepository($db);
            $tpl = $tplRepo->findById($starterTemplateId);
            if ($tpl !== null) {
                $sanitized = TreeSanitizer::sanitize($tpl['tree'], WidgetRegistry::getInstance());
                $repo->saveContent($newId, $repo->getDefaultLanguageId(), $sanitized, $title, '');
            }
        }

        return [
            'ok' => true,
            'layout' => $repo->findById($newId),
        ];
    }

    public function updateLayoutMeta(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new LayoutRepository($db);
        $layoutId = (int)($_POST['layout_id'] ?? 0);
        if ($repo->findById($layoutId) === null) {
            return $this->fail('Layout not found.', 404);
        }

        $repo->updateMetadata($layoutId, [
            'title' => HtmlSanitizer::sanitizePlainText($_POST['title'] ?? '', 191),
            'slug' => (string)($_POST['slug'] ?? ''),
            'layout_key' => (string)($_POST['layout_key'] ?? ''),
            'template_key' => HtmlSanitizer::sanitizePlainText($_POST['template_key'] ?? '', 80),
            'status' => !empty($_POST['status']) ? 1 : 0,
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
        ]);

        $languageId = (int)($_POST['language_id'] ?? $repo->getDefaultLanguageId());
        if (array_key_exists('meta_title', $_POST) || array_key_exists('meta_description', $_POST)) {
            $metaTitle = HtmlSanitizer::sanitizePlainText($_POST['meta_title'] ?? '', 255);
            $metaDescription = HtmlSanitizer::sanitizePlainText($_POST['meta_description'] ?? '', 500);
            $repo->saveSeoMeta($layoutId, $languageId, $metaTitle, $metaDescription);
        }

        return [
            'ok' => true,
            'layout' => $repo->findById($layoutId),
            'content' => $repo->getContent($layoutId, $languageId, false),
        ];
    }

    public function deleteLayout(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new LayoutRepository($db);
        $layoutId = (int)($_POST['layout_id'] ?? 0);
        if ($repo->findById($layoutId) === null) {
            return $this->fail('Layout not found.', 404);
        }
        $repo->delete($layoutId);

        return ['ok' => true];
    }

    public function duplicateLayout(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new LayoutRepository($db);
        $layoutId = (int)($_POST['layout_id'] ?? 0);
        $newId = $repo->duplicate($layoutId);
        if ($newId === null) {
            return $this->fail('Layout not found.', 404);
        }

        return [
            'ok' => true,
            'layout' => $repo->findById($newId),
        ];
    }

    public function toggleLayout(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new LayoutRepository($db);
        $layoutId = (int)($_POST['layout_id'] ?? 0);
        $next = $repo->toggleStatus($layoutId);
        if ($next === null) {
            return $this->fail('Layout not found.', 404);
        }

        return [
            'ok' => true,
            'status' => $next,
        ];
    }

    public function listTemplates(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new TemplateRepository($db);
        $scope = isset($_POST['scope']) && in_array($_POST['scope'], ['page', 'section'], true)
            ? (string)$_POST['scope']
            : null;
        $onlyGlobal = isset($_POST['only_global']) && $_POST['only_global'] === '1' ? true : null;

        return [
            'ok' => true,
            'templates' => $repo->findAll($scope, $onlyGlobal),
        ];
    }

    public function getTemplate(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new TemplateRepository($db);
        $templateId = (int)($_POST['template_id'] ?? 0);
        $tpl = $repo->findById($templateId);
        if ($tpl === null) {
            return $this->fail('Template not found.', 404);
        }

        return [
            'ok' => true,
            'template' => $tpl,
        ];
    }

    public function saveTemplate(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new TemplateRepository($db);
        $name = HtmlSanitizer::sanitizePlainText($_POST['name'] ?? '', 191);
        if ($name === '') {
            return $this->fail('Template name is required.');
        }

        $rawTreeJson = (string)($_POST['npb_tree_json'] ?? '{"version":1,"nodes":[]}');
        $decoded = json_decode($rawTreeJson, true);
        if (!is_array($decoded)) {
            return $this->fail('Invalid JSON template payload.');
        }

        $sanitizedTree = TreeSanitizer::sanitize($decoded, WidgetRegistry::getInstance());
        $newId = $repo->save([
            'template_id' => (int)($_POST['template_id'] ?? 0),
            'name' => $name,
            'scope' => ($_POST['scope'] ?? 'section') === 'page' ? 'page' : 'section',
            'category' => HtmlSanitizer::sanitizePlainText($_POST['category'] ?? 'custom', 80),
            'is_global' => !empty($_POST['is_global']) ? 1 : 0,
        ], $sanitizedTree);

        return [
            'ok' => true,
            'template' => $repo->findById($newId),
        ];
    }

    public function deleteTemplate(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $repo = new TemplateRepository($db);
        $templateId = (int)($_POST['template_id'] ?? 0);
        if ($repo->findById($templateId) === null) {
            return $this->fail('Template not found.', 404);
        }
        $repo->delete($templateId);

        return ['ok' => true];
    }

    public function listMedia(): array
    {
        $this->assertAdminAuthorized();

        $media = new MediaManager();
        return [
            'ok' => true,
            'items' => $media->listImages(),
        ];
    }

    public function uploadMedia(): array
    {
        $this->assertAdminAuthorized();

        if (empty($_FILES['image'])) {
            return $this->fail('No image file uploaded.');
        }

        try {
            $media = new MediaManager();
            $item = $media->handleUpload($_FILES['image']);
            return [
                'ok' => true,
                'item' => $item,
            ];
        } catch (Throwable $e) {
            return $this->fail($e->getMessage());
        }
    }

    public function searchProducts(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $term = HtmlSanitizer::sanitizePlainText($_POST['query'] ?? '', 100);
        $langId = (int)($_SESSION['languages_id'] ?? 1);

        $sql = 'SELECT p.products_id, p.products_model, pd.products_name '
            . 'FROM ' . TABLE_PRODUCTS . ' p '
            . 'INNER JOIN ' . TABLE_PRODUCTS_DESCRIPTION . ' pd ON pd.products_id = p.products_id AND pd.language_id = :langId: ';
        if ($term !== '') {
            $sql .= 'WHERE (pd.products_name LIKE :term: OR p.products_model LIKE :term:) ';
        }
        $sql .= 'ORDER BY pd.products_name ASC LIMIT 25';
        $sql = $db->bindVars($sql, ':langId:', $langId, 'integer');
        if ($term !== '') {
            $sql = $db->bindVars($sql, ':term:', '%' . $term . '%', 'string');
        }

        $res = $db->Execute($sql);
        $items = [];
        foreach ($res as $row) {
            $items[] = [
                'id' => (int)$row['products_id'],
                'model' => (string)$row['products_model'],
                'name' => (string)$row['products_name'],
            ];
        }

        return [
            'ok' => true,
            'items' => $items,
        ];
    }

    public function listCategories(): array
    {
        $this->assertAdminAuthorized();

        global $db;
        $langId = (int)($_SESSION['languages_id'] ?? 1);
        $sql = 'SELECT c.categories_id, c.parent_id, cd.categories_name '
            . 'FROM ' . TABLE_CATEGORIES . ' c '
            . 'INNER JOIN ' . TABLE_CATEGORIES_DESCRIPTION . ' cd ON cd.categories_id = c.categories_id AND cd.language_id = :langId: '
            . 'ORDER BY c.parent_id ASC, c.sort_order ASC, cd.categories_name ASC LIMIT 200';
        $sql = $db->bindVars($sql, ':langId:', $langId, 'integer');

        $res = $db->Execute($sql);
        $items = [];
        foreach ($res as $row) {
            $items[] = [
                'id' => (int)$row['categories_id'],
                'parent_id' => (int)$row['parent_id'],
                'name' => (string)$row['categories_name'],
            ];
        }

        return [
            'ok' => true,
            'items' => $items,
        ];
    }

    private function assertAdminAuthorized(): void
    {
        if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG !== true) {
            $this->abortUnauthorized();
        }
        if (empty($_SESSION['admin_id'])) {
            $this->abortUnauthorized();
        }
        if (function_exists('zen_is_admin_password_session_valid') && !zen_is_admin_password_session_valid()) {
            $this->abortUnauthorized();
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->abortUnauthorized('POST required.');
        }
        if (!function_exists('zen_request_has_valid_csrf_token') || !zen_request_has_valid_csrf_token()) {
            $this->abortUnauthorized('Invalid CSRF token.');
        }

        $isAuthorized = (function_exists('zen_is_superuser') && zen_is_superuser())
            || (function_exists('check_page') && defined('FILENAME_NARVIN_PAGE_BUILDER') && check_page(FILENAME_NARVIN_PAGE_BUILDER, []));
        if (!$isAuthorized) {
            $this->abortUnauthorized('Insufficient permissions.');
        }
    }

    private function abortUnauthorized(string $message = 'Unauthorized'): never
    {
        http_response_code(403);
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $message]);
        exit();
    }

    private function fail(string $message, int $code = 400): array
    {
        http_response_code($code);
        return ['ok' => false, 'error' => $message];
    }
}
