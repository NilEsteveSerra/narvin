<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Database;

use queryFactory;

class LayoutRepository
{
    public function __construct(private queryFactory $db) {}

    public function getDefaultLanguageId(): int
    {
        if (defined('DEFAULT_LANGUAGE')) {
            $sql = 'SELECT languages_id FROM ' . TABLE_LANGUAGES . ' WHERE code = :code: LIMIT 1';
            $sql = $this->db->bindVars($sql, ':code:', DEFAULT_LANGUAGE, 'string');
            $res = $this->db->Execute($sql);
            if (!$res->EOF) {
                return (int)$res->fields['languages_id'];
            }
        }
        return (int)($_SESSION['languages_id'] ?? 1);
    }

    public function getLanguages(): array
    {
        $sql = 'SELECT languages_id, name, code, directory FROM ' . TABLE_LANGUAGES . ' ORDER BY sort_order, languages_id';
        $res = $this->db->Execute($sql);
        $list = [];
        foreach ($res as $row) {
            $list[] = [
                'id' => (int)$row['languages_id'],
                'name' => (string)$row['name'],
                'code' => (string)$row['code'],
                'directory' => (string)$row['directory'],
            ];
        }
        return $list;
    }

    public function findAll(?string $layoutType = null): array
    {
        $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_LAYOUTS;
        if ($layoutType !== null && in_array($layoutType, ['zone', 'landing'], true)) {
            $sql .= ' WHERE layout_type = :layoutType:';
            $sql = $this->db->bindVars($sql, ':layoutType:', $layoutType, 'string');
        }
        $sql .= ' ORDER BY layout_type ASC, sort_order ASC, title ASC, layout_id ASC';

        $res = $this->db->Execute($sql);
        $rows = [];
        foreach ($res as $row) {
            $rows[] = $this->normalizeLayoutRow($row);
        }
        return $rows;
    }

    public function findById(int $layoutId): ?array
    {
        $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_LAYOUTS . ' WHERE layout_id = :id: LIMIT 1';
        $sql = $this->db->bindVars($sql, ':id:', $layoutId, 'integer');
        $res = $this->db->Execute($sql);
        if ($res->EOF) {
            return null;
        }
        return $this->normalizeLayoutRow($res->fields);
    }

    public function findActiveZone(string $zoneKey, string $templateKey = ''): ?array
    {
        // Specific template override first, then global ('')
        $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_LAYOUTS
            . ' WHERE layout_key = :layoutKey: AND layout_type = \'zone\' AND status = 1'
            . ' AND (template_key = :templateKey: OR template_key = \'\')'
            . ' ORDER BY (template_key = :templateKeyOrder:) DESC, layout_id DESC LIMIT 1';
        $sql = $this->db->bindVars($sql, ':layoutKey:', $zoneKey, 'string');
        $sql = $this->db->bindVars($sql, ':templateKey:', $templateKey, 'string');
        $sql = $this->db->bindVars($sql, ':templateKeyOrder:', $templateKey, 'string');

        $res = $this->db->Execute($sql);
        if ($res->EOF) {
            return null;
        }
        return $this->normalizeLayoutRow($res->fields);
    }

    public function findActiveLandingBySlug(string $slug, string $templateKey = ''): ?array
    {
        $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_LAYOUTS
            . ' WHERE slug = :slug: AND layout_type = \'landing\' AND status = 1'
            . ' AND (template_key = :templateKey: OR template_key = \'\')'
            . ' ORDER BY (template_key = :templateKeyOrder:) DESC, layout_id DESC LIMIT 1';
        $sql = $this->db->bindVars($sql, ':slug:', $slug, 'string');
        $sql = $this->db->bindVars($sql, ':templateKey:', $templateKey, 'string');
        $sql = $this->db->bindVars($sql, ':templateKeyOrder:', $templateKey, 'string');

        $res = $this->db->Execute($sql);
        if ($res->EOF) {
            return null;
        }
        return $this->normalizeLayoutRow($res->fields);
    }

    public function getContent(int $layoutId, int $languageId, bool $fallbackToDefault = true): array
    {
        $row = $this->fetchContentRow($layoutId, $languageId);
        if ($row === null && $fallbackToDefault) {
            $defaultLangId = $this->getDefaultLanguageId();
            if ($defaultLangId !== $languageId) {
                $row = $this->fetchContentRow($layoutId, $defaultLangId);
            }
        }
        if ($row === null && $fallbackToDefault) {
            $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_LAYOUT_CONTENT . ' WHERE layout_id = :layoutId: ORDER BY language_id ASC LIMIT 1';
            $sql = $this->db->bindVars($sql, ':layoutId:', $layoutId, 'integer');
            $res = $this->db->Execute($sql);
            if (!$res->EOF) {
                $row = $res->fields;
            }
        }

        if ($row === null) {
            return [
                'layout_id' => $layoutId,
                'language_id' => $languageId,
                'tree' => ['version' => 1, 'nodes' => []],
                'meta_title' => '',
                'meta_description' => '',
                'updated_at' => '',
            ];
        }

        $tree = json_decode((string)$row['tree_json'], true);
        if (!is_array($tree) || !isset($tree['nodes']) || !is_array($tree['nodes'])) {
            $tree = ['version' => 1, 'nodes' => []];
        }

        return [
            'layout_id' => $layoutId,
            'language_id' => (int)$row['language_id'],
            'tree' => $tree,
            'meta_title' => (string)$row['meta_title'],
            'meta_description' => (string)$row['meta_description'],
            'updated_at' => (string)$row['updated_at'],
        ];
    }

    public function create(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $layoutType = ($data['layout_type'] ?? 'zone') === 'landing' ? 'landing' : 'zone';
        $title = trim((string)($data['title'] ?? 'New Layout'));
        $slug = $this->sanitizeKey((string)($data['slug'] ?? ''));
        $layoutKey = $this->sanitizeKey((string)($data['layout_key'] ?? ''));
        if ($layoutType === 'landing') {
            if ($slug === '') {
                $slug = 'landing-' . bin2hex(random_bytes(3));
            }
            $layoutKey = 'landing:' . $slug;
        } elseif ($layoutKey === '') {
            $layoutKey = 'zone-' . bin2hex(random_bytes(3));
        }
        $templateKey = trim((string)($data['template_key'] ?? ''));
        $status = isset($data['status']) ? ((int)(bool)$data['status']) : 1;
        $sortOrder = (int)($data['sort_order'] ?? 0);

        $sqlData = [
            ['fieldName' => 'layout_key', 'value' => $layoutKey, 'type' => 'string'],
            ['fieldName' => 'layout_type', 'value' => $layoutType, 'type' => 'string'],
            ['fieldName' => 'title', 'value' => $title, 'type' => 'string'],
            ['fieldName' => 'slug', 'value' => $slug, 'type' => 'string'],
            ['fieldName' => 'template_key', 'value' => $templateKey, 'type' => 'string'],
            ['fieldName' => 'status', 'value' => $status, 'type' => 'integer'],
            ['fieldName' => 'sort_order', 'value' => $sortOrder, 'type' => 'integer'],
            ['fieldName' => 'created_at', 'value' => $now, 'type' => 'string'],
            ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
        ];
        $this->db->perform(TABLE_NARVIN_PB_LAYOUTS, $sqlData);
        return (int)$this->db->insert_ID();
    }

    public function updateMetadata(int $layoutId, array $data): void
    {
        $existing = $this->findById($layoutId);
        if ($existing === null) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $title = isset($data['title']) ? trim((string)$data['title']) : $existing['title'];
        $templateKey = isset($data['template_key']) ? trim((string)$data['template_key']) : $existing['template_key'];
        $status = isset($data['status']) ? (int)(bool)$data['status'] : $existing['status'];
        $sortOrder = isset($data['sort_order']) ? (int)$data['sort_order'] : $existing['sort_order'];
        $slug = isset($data['slug']) ? $this->sanitizeKey((string)$data['slug']) : $existing['slug'];
        $layoutKey = isset($data['layout_key']) ? $this->sanitizeKey((string)$data['layout_key']) : $existing['layout_key'];
        if ($existing['layout_type'] === 'landing' && $slug !== '') {
            $layoutKey = 'landing:' . $slug;
        }

        $sqlData = [
            ['fieldName' => 'layout_key', 'value' => $layoutKey, 'type' => 'string'],
            ['fieldName' => 'title', 'value' => $title, 'type' => 'string'],
            ['fieldName' => 'slug', 'value' => $slug, 'type' => 'string'],
            ['fieldName' => 'template_key', 'value' => $templateKey, 'type' => 'string'],
            ['fieldName' => 'status', 'value' => $status, 'type' => 'integer'],
            ['fieldName' => 'sort_order', 'value' => $sortOrder, 'type' => 'integer'],
            ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
        ];
        $this->db->perform(TABLE_NARVIN_PB_LAYOUTS, $sqlData, 'UPDATE', 'layout_id = ' . (int)$layoutId);
    }

    public function saveContent(int $layoutId, int $languageId, array $sanitizedTree, string $metaTitle = '', string $metaDescription = ''): void
    {
        $now = date('Y-m-d H:i:s');
        $json = json_encode($sanitizedTree, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            $json = '{"version":1,"nodes":[]}';
        }

        $existing = $this->fetchContentRow($layoutId, $languageId);
        if ($existing === null) {
            $sqlData = [
                ['fieldName' => 'layout_id', 'value' => $layoutId, 'type' => 'integer'],
                ['fieldName' => 'language_id', 'value' => $languageId, 'type' => 'integer'],
                ['fieldName' => 'tree_json', 'value' => $json, 'type' => 'string'],
                ['fieldName' => 'meta_title', 'value' => $metaTitle, 'type' => 'string'],
                ['fieldName' => 'meta_description', 'value' => $metaDescription, 'type' => 'string'],
                ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
            ];
            $this->db->perform(TABLE_NARVIN_PB_LAYOUT_CONTENT, $sqlData);
        } else {
            $sqlData = [
                ['fieldName' => 'tree_json', 'value' => $json, 'type' => 'string'],
                ['fieldName' => 'meta_title', 'value' => $metaTitle, 'type' => 'string'],
                ['fieldName' => 'meta_description', 'value' => $metaDescription, 'type' => 'string'],
                ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
            ];
            $this->db->perform(
                TABLE_NARVIN_PB_LAYOUT_CONTENT,
                $sqlData,
                'UPDATE',
                'layout_id = ' . (int)$layoutId . ' AND language_id = ' . (int)$languageId
            );
        }

        $this->db->perform(
            TABLE_NARVIN_PB_LAYOUTS,
            [['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string']],
            'UPDATE',
            'layout_id = ' . (int)$layoutId
        );
    }

    public function saveSeoMeta(int $layoutId, int $languageId, string $metaTitle, string $metaDescription): void
    {
        $now = date('Y-m-d H:i:s');
        $existing = $this->fetchContentRow($layoutId, $languageId);
        if ($existing === null) {
            $fallback = $this->getContent($layoutId, $languageId, true);
            $this->saveContent($layoutId, $languageId, $fallback['tree'], $metaTitle, $metaDescription);
            return;
        }

        $sqlData = [
            ['fieldName' => 'meta_title', 'value' => $metaTitle, 'type' => 'string'],
            ['fieldName' => 'meta_description', 'value' => $metaDescription, 'type' => 'string'],
            ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
        ];
        $this->db->perform(
            TABLE_NARVIN_PB_LAYOUT_CONTENT,
            $sqlData,
            'UPDATE',
            'layout_id = ' . (int)$layoutId . ' AND language_id = ' . (int)$languageId
        );

        $this->db->perform(
            TABLE_NARVIN_PB_LAYOUTS,
            [['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string']],
            'UPDATE',
            'layout_id = ' . (int)$layoutId
        );
    }

    public function duplicate(int $layoutId): ?int
    {
        $source = $this->findById($layoutId);
        if ($source === null) {
            return null;
        }

        $suffix = '-' . bin2hex(random_bytes(2));
        $newId = $this->create([
            'layout_type' => $source['layout_type'],
            'layout_key' => $source['layout_type'] === 'zone' ? $source['layout_key'] . $suffix : '',
            'slug' => $source['layout_type'] === 'landing' ? $source['slug'] . $suffix : '',
            'title' => $source['title'] . ' (Copy)',
            'template_key' => $source['template_key'],
            'status' => 0,
            'sort_order' => $source['sort_order'] + 1,
        ]);

        $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_LAYOUT_CONTENT . ' WHERE layout_id = :layoutId:';
        $sql = $this->db->bindVars($sql, ':layoutId:', $layoutId, 'integer');
        $rows = $this->db->Execute($sql);
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $this->db->perform(TABLE_NARVIN_PB_LAYOUT_CONTENT, [
                ['fieldName' => 'layout_id', 'value' => $newId, 'type' => 'integer'],
                ['fieldName' => 'language_id', 'value' => (int)$row['language_id'], 'type' => 'integer'],
                ['fieldName' => 'tree_json', 'value' => (string)$row['tree_json'], 'type' => 'string'],
                ['fieldName' => 'meta_title', 'value' => (string)$row['meta_title'], 'type' => 'string'],
                ['fieldName' => 'meta_description', 'value' => (string)$row['meta_description'], 'type' => 'string'],
                ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
            ]);
        }

        return $newId;
    }

    public function toggleStatus(int $layoutId): ?int
    {
        $layout = $this->findById($layoutId);
        if ($layout === null) {
            return null;
        }
        $next = $layout['status'] === 1 ? 0 : 1;
        $this->updateMetadata($layoutId, ['status' => $next]);
        return $next;
    }

    public function delete(int $layoutId): void
    {
        $sqlContent = 'DELETE FROM ' . TABLE_NARVIN_PB_LAYOUT_CONTENT . ' WHERE layout_id = :layoutId:';
        $sqlContent = $this->db->bindVars($sqlContent, ':layoutId:', $layoutId, 'integer');
        $this->db->Execute($sqlContent);

        $sqlLayout = 'DELETE FROM ' . TABLE_NARVIN_PB_LAYOUTS . ' WHERE layout_id = :layoutId: LIMIT 1';
        $sqlLayout = $this->db->bindVars($sqlLayout, ':layoutId:', $layoutId, 'integer');
        $this->db->Execute($sqlLayout);
    }

    private function fetchContentRow(int $layoutId, int $languageId): ?array
    {
        $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_LAYOUT_CONTENT
            . ' WHERE layout_id = :layoutId: AND language_id = :langId: LIMIT 1';
        $sql = $this->db->bindVars($sql, ':layoutId:', $layoutId, 'integer');
        $sql = $this->db->bindVars($sql, ':langId:', $languageId, 'integer');
        $res = $this->db->Execute($sql);
        return $res->EOF ? null : $res->fields;
    }

    private function normalizeLayoutRow(array $row): array
    {
        return [
            'layout_id' => (int)$row['layout_id'],
            'layout_key' => (string)$row['layout_key'],
            'layout_type' => (string)$row['layout_type'],
            'title' => (string)$row['title'],
            'slug' => (string)$row['slug'],
            'template_key' => (string)$row['template_key'],
            'status' => (int)$row['status'],
            'sort_order' => (int)$row['sort_order'],
            'created_at' => (string)$row['created_at'],
            'updated_at' => (string)$row['updated_at'],
        ];
    }

    private function sanitizeKey(string $raw): string
    {
        $clean = strtolower(trim($raw));
        $clean = preg_replace('/[^a-z0-9:_-]+/', '-', $clean) ?? '';
        return trim($clean, '-');
    }
}
