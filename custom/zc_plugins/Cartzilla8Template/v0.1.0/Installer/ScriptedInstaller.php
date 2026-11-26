<?php

declare(strict_types=1);

use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    protected function validateInstall(): bool
    {
        return $this->ensurePageBuilderEnabled();
    }

    protected function validateEnable(): bool
    {
        return $this->ensurePageBuilderEnabled();
    }

    protected function executeInstall()
    {
        $this->loadPluginDefinitions();
        $this->ensureConfigurationKeys();
        $this->registerAdminPage();

        parent::executeInstall();
        return true;
    }

    protected function executeUpgrade($oldVersion)
    {
        $this->loadPluginDefinitions();
        $this->ensureConfigurationKeys();
        $this->registerAdminPage();

        parent::executeUpgrade($oldVersion);
        return true;
    }

    protected function executeUninstall()
    {
        $this->loadPluginDefinitions();

        zen_deregister_admin_pages(['toolsCartzilla8Theme']);
        $this->deleteConfigurationKeys([
            'CARTZILLA8_SETTINGS_JSON',
        ]);

        parent::executeUninstall();
        return true;
    }

    private function loadPluginDefinitions(): void
    {
        if (!defined('FILENAME_CARTZILLA8_THEME')) {
            require_once dirname(__DIR__) . '/filenames.php';
        }
    }

    private function ensurePageBuilderEnabled(): bool
    {
        $sql = 'SELECT status FROM ' . TABLE_PLUGIN_CONTROL . " WHERE unique_key = 'NarvinPageBuilder' AND status = 1";
        $result = $this->executeInstallerSelectQuery($sql, 1);
        if ($result !== false && !$result->EOF) {
            return true;
        }

        $message = defined('ERROR_CARTZILLA8_REQUIRES_PAGE_BUILDER')
            ? ERROR_CARTZILLA8_REQUIRES_PAGE_BUILDER
            : 'Cartzilla 8 Template requires Narvin Page Builder to be installed and enabled before installing or enabling.';
        $this->errorContainer->addError(0, $message, false, $message);
        return false;
    }

    private function ensureConfigurationKeys(): void
    {
        $groupId = $this->getOrCreateConfigGroupId(
            'Cartzilla 8 Template',
            'Configuration settings for Cartzilla 8 Template'
        );

        $this->addConfigurationKey('CARTZILLA8_SETTINGS_JSON', [
            'configuration_title' => 'Cartzilla 8 Theme Settings JSON',
            'configuration_value' => '{}',
            'configuration_description' => 'JSON payload storing Cartzilla 8 theme customization settings.',
            'configuration_group_id' => $groupId,
            'sort_order' => 10,
        ]);
    }

    private function registerAdminPage(): void
    {
        zen_deregister_admin_pages(['toolsCartzilla8Theme']);
        zen_register_admin_page(
            'toolsCartzilla8Theme',
            'BOX_TOOLS_CARTZILLA8_THEME',
            'FILENAME_CARTZILLA8_THEME',
            '',
            'tools',
            'Y',
            26
        );
    }
}
