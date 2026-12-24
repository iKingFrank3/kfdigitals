<?php
/**
 * KF Digitals 2.0 - Environment Variable Loader
 * 
 * Loads environment variables from .env file
 * Must be included before config.php
 */

/**
 * Load environment variables from .env file
 * @param string $path Path to .env file
 * @return bool True if loaded successfully
 */
function load_env($path) {
    if (!file_exists($path)) {
        return false;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes if present
            if (preg_match('/^(["\'])(.*)\\1$/', $value, $matches)) {
                $value = $matches[2];
            }
            
            // Set environment variable if not already set
            if (!array_key_exists($key, $_ENV) && !array_key_exists($key, $_SERVER)) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
    
    return true;
}

/**
 * Get environment variable with optional default
 * @param string $key Variable name
 * @param mixed $default Default value if not set
 * @return mixed
 */
if (!function_exists('env')) {
    function env($key, $default = null) {
        $value = getenv($key);

        if ($value === false) {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
        }

        // Handle boolean strings
        if (is_string($value)) {
            switch (strtolower($value)) {
                case 'true':
                case '(true)':
                    return true;
                case 'false':
                case '(false)':
                    return false;
                case 'null':
                case '(null)':
                    return null;
                case 'empty':
                case '(empty)':
                    return '';
            }
        }

        return $value;
    }
}

// Auto-load .env file from project root
$env_path = defined('ROOTPATH') ? ROOTPATH . '.env' : dirname(dirname(__DIR__)) . '/.env';
if (file_exists($env_path)) {
    load_env($env_path);
}
