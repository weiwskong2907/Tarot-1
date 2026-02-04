<?php

namespace Modules\Settings;

use Core\Database;
use PDO;

class SettingService
{
    private static $settings = [];
    private static $loaded = false;

    /**
     * Load all settings from database into memory
     */
    public static function load()
    {
        if (self::$loaded) {
            return;
        }

        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->query("SELECT setting_key, setting_value, type FROM system_settings");
            $rows = $stmt->fetchAll();

            foreach ($rows as $row) {
                $value = $row['setting_value'];
                
                // Cast value based on type
                switch ($row['type']) {
                    case 'BOOLEAN':
                        $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                        break;
                    case 'JSON':
                        $value = json_decode($value, true);
                        break;
                    // STRING and IMAGE remain as strings
                }

                self::$settings[$row['setting_key']] = $value;
            }

            self::$loaded = true;
        } catch (\Exception $e) {
            // Fallback or log error if DB is not accessible (e.g. during setup)
            error_log("Failed to load settings: " . $e->getMessage());
        }
    }

    /**
     * Get a setting value by key
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        if (!self::$loaded) {
            self::load();
        }

        return self::$settings[$key] ?? $default;
    }

    /**
     * Set/Update a setting value
     * 
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    public static function set($key, $value)
    {
        $pdo = Database::getInstance()->getConnection();
        
        // Determine type based on value if not explicitly known, 
        // but typically we should look up the existing type or strict type.
        // For simplicity, we update the value.
        
        // Prepare value for storage
        $dbValue = $value;
        if (is_bool($value)) {
            $dbValue = $value ? 'true' : 'false';
        } elseif (is_array($value) || is_object($value)) {
            $dbValue = json_encode($value);
        }

        $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = :value, updated_at = CURRENT_TIMESTAMP WHERE setting_key = :key");
        $stmt->execute([':value' => $dbValue, ':key' => $key]);
        $updated = $stmt->rowCount();
        if ($updated === 0) {
            $type = is_bool($value) ? 'BOOLEAN' : (is_array($value) ? 'JSON' : 'STRING');
            $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value, type, created_at) VALUES (:key, :value, :type, CURRENT_TIMESTAMP)");
            $stmt->execute([':key' => $key, ':value' => $dbValue, ':type' => $type]);
        }

        if ($stmt) {
            self::$settings[$key] = $value;
            return true;
        }
        return false;
    }

    public static function getFlag($key, $default = false)
    {
        $val = self::get($key, $default);
        if (is_bool($val)) return $val;
        if (is_string($val)) return strtolower($val) === 'true' || $val === '1';
        return (bool)$val;
    }

    public static function variant($experiment, $seed)
    {
        $ratio = self::get("exp_{$experiment}_ratio", 0.5);
        $hash = crc32((string)$seed . (string)$experiment);
        $bucket = ($hash % 1000) / 1000;
        return $bucket < $ratio ? 'A' : 'B';
    }
}
