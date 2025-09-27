<?php

class UrlHelper
{
    private static $baseUrl = null;
    
    /**
     * Get the base URL for the application
     * Loads from environment variables or defaults to localhost:3000
     */
    public static function getBaseUrl()
    {
        if (self::$baseUrl === null) {
            // Load environment variables
            self::loadEnvironmentVariables();
            
            // Get APP_URL from environment
            $appUrl = $_ENV['APP_URL'] ?? null;
            
            if ($appUrl) {
                // Remove trailing slash if present
                self::$baseUrl = rtrim($appUrl, '/');
            } else {
                // Default to localhost:3000 for development
                self::$baseUrl = 'http://localhost:3000';
            }
        }
        
        return self::$baseUrl;
    }
    
    /**
     * Generate a public profile URL
     */
    public static function getPublicProfileUrl($username)
    {
        $baseUrl = self::getBaseUrl();
        return $baseUrl . '/u/' . $username;
    }
    
    /**
     * Generate a backend API URL
     */
    public static function getBackendUrl($path = '')
    {
        $baseUrl = self::getBaseUrl();
        $backendPath = '/backend';
        
        // For development, use localhost/linksphere/backend
        if (strpos($baseUrl, 'localhost') !== false) {
            $backendPath = '/linksphere/backend';
        }
        
        return $baseUrl . $backendPath . ($path ? '/' . ltrim($path, '/') : '');
    }
    
    /**
     * Load environment variables from .env file
     */
    private static function loadEnvironmentVariables()
    {
        $envFile = __DIR__ . '/../../.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                    list($key, $value) = explode('=', $line, 2);
                    $_ENV[trim($key)] = trim($value);
                    putenv(trim($key) . '=' . trim($value));
                }
            }
        }
    }
    
    /**
     * Get current environment (development/production)
     */
    public static function getEnvironment()
    {
        self::loadEnvironmentVariables();
        return $_ENV['APP_ENV'] ?? 'development';
    }
    
    /**
     * Check if running in development mode
     */
    public static function isDevelopment()
    {
        return self::getEnvironment() === 'development';
    }
    
    /**
     * Check if running in production mode
     */
    public static function isProduction()
    {
        return self::getEnvironment() === 'production';
    }
}
