<?php
/**
 * Configuration Manager
 * Loads environment variables and manages application configuration
 */

class Config {
    private static $config = [];
    
    public static function load($envFile = '.env') {
        if (!file_exists($envFile)) {
            throw new Exception(".env file not found. Copy .env.example to .env and configure it.");
        }
        
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            // Skip comments
            if (strpos(trim($line), '#') === 0) {
                continue;
            }
            
            // Parse key=value pairs
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                self::$config[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
    
    public static function get($key, $default = null) {
        return self::$config[$key] ?? getenv($key) ?: $default;
    }
    
    public static function all() {
        return self::$config;
    }
}
