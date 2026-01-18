<?php

namespace Core;

/**
 * Request Class
 * Wraps HTTP request data
 */
class Request
{
    /**
     * Get the request path
     */
    public function path(): string
    {
        $path = $_SERVER['REQUEST_URI'] ?? '/';
        
        // Remove query string
        $position = strpos($path, '?');
        if ($position !== false) {
            $path = substr($path, 0, $position);
        }
        
        // Remove base path if present
        $basePath = dirname($_SERVER['SCRIPT_NAME']);
        if ($basePath !== '/' && $basePath !== '\\') {
            $path = substr($path, strlen($basePath));
        }
        
        return $path ?: '/';
    }
    
    /**
     * Get the request method
     */
    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }
    
    /**
     * Check if request is GET
     */
    public function isGet(): bool
    {
        return $this->method() === 'GET';
    }
    
    /**
     * Check if request is POST
     */
    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }
    
    /**
     * Check if request is AJAX
     */
    public function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) 
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Get all input data (both GET and POST)
     */
    public function all(): array
    {
        $data = [];
        
        // GET data
        foreach ($_GET as $key => $value) {
            $data[$key] = $this->sanitize($value);
        }
        
        // POST data
        foreach ($_POST as $key => $value) {
            $data[$key] = $this->sanitize($value);
        }
        
        // JSON body
        if ($this->isJson()) {
            $json = json_decode(file_get_contents('php://input'), true) ?? [];
            foreach ($json as $key => $value) {
                $data[$key] = $this->sanitize($value);
            }
        }
        
        return $data;
    }
    
    /**
     * Get specific input value
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();
        return $all[$key] ?? $default;
    }
    
    /**
     * Get only specified keys
     */
    public function only(array $keys): array
    {
        $all = $this->all();
        return array_intersect_key($all, array_flip($keys));
    }
    
    /**
     * Check if input exists
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }
    
    /**
     * Get uploaded file
     */
    public function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }
    
    /**
     * Get header value
     */
    public function header(string $key, mixed $default = null): mixed
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $_SERVER[$key] ?? $default;
    }
    
    /**
     * Get bearer token from Authorization header
     */
    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization');
        if ($header && preg_match('/Bearer\s+(.*)$/i', $header, $matches)) {
            return $matches[1];
        }
        return null;
    }
    
    /**
     * Check if content type is JSON
     */
    public function isJson(): bool
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        return str_contains($contentType, 'application/json');
    }
    
    /**
     * Get client IP address
     */
    public function ip(): string
    {
        return $_SERVER['HTTP_X_FORWARDED_FOR'] 
            ?? $_SERVER['HTTP_CLIENT_IP'] 
            ?? $_SERVER['REMOTE_ADDR'] 
            ?? '0.0.0.0';
    }
    
    /**
     * Sanitize input value
     */
    protected function sanitize(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map([$this, 'sanitize'], $value);
        }
        
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }
}
