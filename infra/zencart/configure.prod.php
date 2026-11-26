<?php
/**
 * Production Zen Cart configuration for Narvin Docker runtime.
 * Reads database credentials from Docker secrets and host settings from environment variables.
 */

(static function (): void {
    $siteDomain = getenv('SITE_DOMAIN');
    if ($siteDomain === false || trim($siteDomain) === '') {
        $siteDomain = 'localhost';
    } else {
        $siteDomain = trim($siteDomain);
        $siteDomain = (string) preg_replace('#^https?://#i', '', $siteDomain);
        $siteDomain = rtrim($siteDomain, '/');
    }

    define('HTTP_SERVER', 'https://' . $siteDomain);
    define('DIR_WS_CATALOG', '/');
    define('DIR_FS_CATALOG', '/var/www/html/');

    $dbHost = getenv('DB_HOST');
    $dbUser = getenv('DB_USER');
    $dbName = getenv('DB_NAME');

    $dbPasswordFile = '/run/secrets/db_app_password';
    $dbPassword = '';
    if (is_readable($dbPasswordFile)) {
        $rawPassword = file_get_contents($dbPasswordFile);
        if ($rawPassword !== false) {
            $dbPassword = trim($rawPassword);
        }
    }

    define('DB_TYPE', 'mysql');
    define('DB_PREFIX', '');
    define('DB_CHARSET', 'utf8mb4');
    define('DB_SERVER', ($dbHost !== false && $dbHost !== '') ? $dbHost : 'mariadb');
    define('DB_SERVER_USERNAME', ($dbUser !== false) ? $dbUser : '');
    define('DB_SERVER_PASSWORD', $dbPassword);
    define('DB_DATABASE', ($dbName !== false) ? $dbName : '');

    define('SQL_CACHE_METHOD', 'database');
    define('TRUSTED_PROXIES', ['172.28.20.2']);
    define('SESSION_STORAGE', 'database');
})();
