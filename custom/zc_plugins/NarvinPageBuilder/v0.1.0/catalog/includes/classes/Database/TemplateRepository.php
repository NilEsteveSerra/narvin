<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Database;

use queryFactory;

class TemplateRepository
{
    public function __construct(private queryFactory $db) {}

    public function findAll(?string $scope = null, ?bool $onlyGlobal = null): array
    {
        $conditions = [];
        if ($scope !== null && in_array($scope, ['page', 'section'], true)) {
            $cond = 'scope = :scope:';
            $conditions[] = $this->db->bindVars($cond, ':scope:', $scope, 'string');
        }
        if ($onlyGlobal !== null) {
            $cond = 'is_global = :isGlobal:';
            $conditions[] = $this->db->bindVars($cond, ':isGlobal:', $onlyGlobal ? 1 : 0, 'integer');
        }

        $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_TEMPLATES;
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY scope ASC, is_global DESC, category ASC, name ASC';

        $res = $this->db->Execute($sql);
        $list = [];
        foreach ($res as $row) {
            $list[] = $this->normalizeRow($row);
        }
        return $list;
    }

    public function findById(int $templateId): ?array
    {
        $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_TEMPLATES . ' WHERE template_id = :id: LIMIT 1';
        $sql = $this->db->bindVars($sql, ':id:', $templateId, 'integer');
        $res = $this->db->Execute($sql);
        return $res->EOF ? null : $this->normalizeRow($res->fields);
    }

    public function findByKey(string $templateKey): ?array
    {
        $sql = 'SELECT * FROM ' . TABLE_NARVIN_PB_TEMPLATES . ' WHERE template_key = :key: LIMIT 1';
        $sql = $this->db->bindVars($sql, ':key:', $templateKey, 'string');
        $res = $this->db->Execute($sql);
        return $res->EOF ? null : $this->normalizeRow($res->fields);
    }

    public function save(array $data, array $sanitizedTree): int
    {
        $now = date('Y-m-d H:i:s');
        $templateId = (int)($data['template_id'] ?? 0);
        $name = trim((string)($data['name'] ?? 'Saved Template'));
        $scope = ($data['scope'] ?? 'section') === 'page' ? 'page' : 'section';
        $category = preg_replace('/[^a-z0-9_-]+/', '-', strtolower(trim((string)($data['category'] ?? 'custom')))) ?: 'custom';
        $sourcePlugin = preg_replace('/[^a-zA-Z0-9_-]+/', '', trim((string)($data['source_plugin'] ?? 'NarvinPageBuilder'))) ?: 'NarvinPageBuilder';
        $isGlobal = ($scope === 'section' && !empty($data['is_global'])) ? 1 : 0;
        $treeJson = json_encode($sanitizedTree, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{"version":1,"nodes":[]}';

        $templateKey = trim((string)($data['template_key'] ?? ''));
        $templateKey = preg_replace('/[^a-z0-9_-]+/', '-', strtolower($templateKey)) ?: '';
        if ($templateKey === '') {
            $templateKey = 'tpl-' . bin2hex(random_bytes(4));
        }

        if ($templateId > 0 && $this->findById($templateId) !== null) {
            $sqlData = [
                ['fieldName' => 'name', 'value' => $name, 'type' => 'string'],
                ['fieldName' => 'scope', 'value' => $scope, 'type' => 'string'],
                ['fieldName' => 'category', 'value' => $category, 'type' => 'string'],
                ['fieldName' => 'tree_json', 'value' => $treeJson, 'type' => 'string'],
                ['fieldName' => 'is_global', 'value' => $isGlobal, 'type' => 'integer'],
                ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
            ];
            $this->db->perform(TABLE_NARVIN_PB_TEMPLATES, $sqlData, 'UPDATE', 'template_id = ' . $templateId);
            return $templateId;
        }

        // Upsert by template_key if seed/template key collides
        $existingByKey = $this->findByKey($templateKey);
        if ($existingByKey !== null) {
            $existingId = (int)$existingByKey['template_id'];
            $sqlData = [
                ['fieldName' => 'name', 'value' => $name, 'type' => 'string'],
                ['fieldName' => 'scope', 'value' => $scope, 'type' => 'string'],
                ['fieldName' => 'category', 'value' => $category, 'type' => 'string'],
                ['fieldName' => 'source_plugin', 'value' => $sourcePlugin, 'type' => 'string'],
                ['fieldName' => 'tree_json', 'value' => $treeJson, 'type' => 'string'],
                ['fieldName' => 'is_global', 'value' => $isGlobal, 'type' => 'integer'],
                ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
            ];
            $this->db->perform(TABLE_NARVIN_PB_TEMPLATES, $sqlData, 'UPDATE', 'template_id = ' . $existingId);
            return $existingId;
        }

        $sqlData = [
            ['fieldName' => 'template_key', 'value' => $templateKey, 'type' => 'string'],
            ['fieldName' => 'name', 'value' => $name, 'type' => 'string'],
            ['fieldName' => 'scope', 'value' => $scope, 'type' => 'string'],
            ['fieldName' => 'category', 'value' => $category, 'type' => 'string'],
            ['fieldName' => 'source_plugin', 'value' => $sourcePlugin, 'type' => 'string'],
            ['fieldName' => 'tree_json', 'value' => $treeJson, 'type' => 'string'],
            ['fieldName' => 'is_global', 'value' => $isGlobal, 'type' => 'integer'],
            ['fieldName' => 'created_at', 'value' => $now, 'type' => 'string'],
            ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
        ];
        $this->db->perform(TABLE_NARVIN_PB_TEMPLATES, $sqlData);
        return (int)$this->db->insert_ID();
    }

    public function delete(int $templateId): void
    {
        $sql = 'DELETE FROM ' . TABLE_NARVIN_PB_TEMPLATES . ' WHERE template_id = :id: LIMIT 1';
        $sql = $this->db->bindVars($sql, ':id:', $templateId, 'integer');
        $this->db->Execute($sql);
    }

    private function normalizeRow(array $row): array
    {
        $tree = json_decode((string)$row['tree_json'], true);
        if (!is_array($tree) || !isset($tree['nodes']) || !is_array($tree['nodes'])) {
            $tree = ['version' => 1, 'nodes' => []];
        }

        return [
            'template_id' => (int)$row['template_id'],
            'template_key' => (string)$row['template_key'],
            'name' => (string)$row['name'],
            'scope' => (string)$row['scope'],
            'category' => (string)$row['category'],
            'source_plugin' => (string)$row['source_plugin'],
            'tree' => $tree,
            'is_global' => (int)$row['is_global'],
            'created_at' => (string)$row['created_at'],
            'updated_at' => (string)$row['updated_at'],
        ];
    }
}
