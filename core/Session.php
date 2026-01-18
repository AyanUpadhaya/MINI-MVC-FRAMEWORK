<?php

namespace Core;

/**
 * Session Class
 * Handles session management, flash messages, and CSRF
 */
class Session
{
    protected const FLASH_KEY = '_flash';
    protected const CSRF_KEY = '_csrf_token';
    
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Handle flash messages
        $this->handleFlashMessages();
    }
    
    /**
     * Handle flash messages - mark for removal
     */
    protected function handleFlashMessages(): void
    {
        $flash = $_SESSION[self::FLASH_KEY] ?? [];
        
        foreach ($flash as $key => &$value) {
            $value['remove'] = true;
        }
        
        $_SESSION[self::FLASH_KEY] = $flash;
    }
    
    /**
     * Set session value
     */
    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }
    
    /**
     * Get session value
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Check if session key exists
     */
    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }
    
    /**
     * Remove session value
     */
    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }
    
    /**
     * Set flash message
     */
    public function setFlash(string $key, mixed $value): void
    {
        $_SESSION[self::FLASH_KEY][$key] = [
            'value' => $value,
            'remove' => false,
        ];
    }
    
    /**
     * Get flash message
     */
    public function getFlash(string $key): mixed
    {
        return $_SESSION[self::FLASH_KEY][$key]['value'] ?? null;
    }
    
    /**
     * Generate CSRF token
     */
    public function getCsrfToken(): string
    {
        if (!$this->has(self::CSRF_KEY)) {
            $this->set(self::CSRF_KEY, bin2hex(random_bytes(32)));
        }
        
        return $this->get(self::CSRF_KEY);
    }
    
    /**
     * Validate CSRF token
     */
    public function validateCsrf(string $token): bool
    {
        return hash_equals($this->getCsrfToken(), $token);
    }
    
    /**
     * Regenerate session ID
     */
    public function regenerate(): void
    {
        session_regenerate_id(true);
    }
    
    /**
     * Destroy session
     */
    public function destroy(): void
    {
        session_destroy();
        $_SESSION = [];
    }
    
    /**
     * Clean up flash messages after request
     */
    public function __destruct()
    {
        $flash = $_SESSION[self::FLASH_KEY] ?? [];
        
        foreach ($flash as $key => $value) {
            if ($value['remove']) {
                unset($flash[$key]);
            }
        }
        
        $_SESSION[self::FLASH_KEY] = $flash;
    }
}
