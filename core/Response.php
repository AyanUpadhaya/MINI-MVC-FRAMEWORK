<?php

namespace Core;

/**
 * Response Class
 * Handles HTTP responses
 */
class Response
{
    protected int $statusCode = 200;
    
    /**
     * Set HTTP status code
     */
    public function setStatusCode(int $code): self
    {
        $this->statusCode = $code;
        http_response_code($code);
        return $this;
    }
    
    /**
     * Get current status code
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
    
    /**
     * Set response header
     */
    public function header(string $name, string $value): self
    {
        header("{$name}: {$value}");
        return $this;
    }
    
    /**
     * Send JSON response
     */
    public function json(mixed $data, int $status = 200): string
    {
        $this->setStatusCode($status);
        $this->header('Content-Type', 'application/json');
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * Redirect to URL
     */
    public function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }
    
    /**
     * Redirect back to previous page
     */
    public function back(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($referer);
    }
    
    /**
     * Send file download
     */
    public function download(string $filePath, ?string $fileName = null): void
    {
        if (!file_exists($filePath)) {
            throw new \Exception("File not found: {$filePath}");
        }
        
        $fileName = $fileName ?? basename($filePath);
        
        $this->header('Content-Type', 'application/octet-stream');
        $this->header('Content-Disposition', "attachment; filename=\"{$fileName}\"");
        $this->header('Content-Length', (string) filesize($filePath));
        
        readfile($filePath);
        exit;
    }
    
    /**
     * Set cookie
     */
    public function cookie(
        string $name, 
        string $value, 
        int $expires = 0, 
        string $path = '/', 
        string $domain = '', 
        bool $secure = false, 
        bool $httpOnly = true
    ): self {
        setcookie($name, $value, $expires, $path, $domain, $secure, $httpOnly);
        return $this;
    }
}
