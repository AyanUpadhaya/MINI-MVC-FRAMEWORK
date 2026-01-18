<?php

namespace Core;

/**
 * View Class
 * Handles view rendering with layouts
 */
class View
{
    protected static string $viewPath = '';
    
    /**
     * Render a view with optional layout
     */
    public static function render(string $view, array $data = [], ?string $layout = 'main'): string
    {
        self::$viewPath = BASE_PATH . '/app/Views/';
        
        $viewContent = self::renderView($view, $data);
        
        if ($layout) {
            return self::renderLayout($layout, $viewContent, $data);
        }
        
        return $viewContent;
    }
    
    /**
     * Render view file
     */
    protected static function renderView(string $view, array $data): string
    {
        $viewFile = self::$viewPath . str_replace('.', '/', $view) . '.php';
        
        if (!file_exists($viewFile)) {
            throw new \Exception("View not found: {$view}");
        }
        
        // Extract data to local variables
        extract($data);
        
        // Start output buffering
        ob_start();
        include $viewFile;
        return ob_get_clean();
    }
    
    /**
     * Render layout with view content
     */
    protected static function renderLayout(string $layout, string $content, array $data): string
    {
        $layoutFile = self::$viewPath . 'layouts/' . $layout . '.php';
        
        if (!file_exists($layoutFile)) {
            throw new \Exception("Layout not found: {$layout}");
        }
        
        // Add content to data
        $data['content'] = $content;
        
        // Extract data to local variables
        extract($data);
        
        // Start output buffering
        ob_start();
        include $layoutFile;
        return ob_get_clean();
    }
    
    /**
     * Escape HTML
     */
    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Include a partial view
     */
    public static function partial(string $partial, array $data = []): string
    {
        return self::renderView('partials/' . $partial, $data);
    }
    
    /**
     * Get flash message
     */
    public static function flash(string $key): mixed
    {
        return Application::$app->session->getFlash($key);
    }
    
    /**
     * Get old input value
     */
    public static function old(string $key, mixed $default = ''): mixed
    {
        $old = Application::$app->session->getFlash('old') ?? [];
        return $old[$key] ?? $default;
    }
    
    /**
     * Get error for field
     */
    public static function error(string $field): ?string
    {
        $errors = Application::$app->session->getFlash('errors') ?? [];
        return $errors[$field][0] ?? null;
    }
    
    /**
     * Check if field has error
     */
    public static function hasError(string $field): bool
    {
        $errors = Application::$app->session->getFlash('errors') ?? [];
        return isset($errors[$field]);
    }
    
    /**
     * Generate CSRF token field
     */
    public static function csrf(): string
    {
        $token = Application::$app->session->getCsrfToken();
        return '<input type="hidden" name="_csrf" value="' . $token . '">';
    }
    
    /**
     * Generate method override field
     */
    public static function method(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . strtoupper($method) . '">';
    }
    
    /**
     * Asset URL helper
     */
    public static function asset(string $path): string
    {
        $baseUrl = $_ENV['APP_URL'] ?? '';
        return rtrim($baseUrl, '/') . '/assets/' . ltrim($path, '/');
    }
    
    /**
     * URL helper
     */
    public static function url(string $path = ''): string
    {
        $baseUrl = $_ENV['APP_URL'] ?? '';
        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }
}
