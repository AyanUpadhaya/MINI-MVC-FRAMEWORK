<?php

namespace Core;

/**
 * Base Controller Class
 * All controllers should extend this class
 */
abstract class Controller
{
    protected Request $request;
    protected Response $response;
    protected array $middlewares = [];
    
    public function __construct()
    {
        $this->request = Application::$app->request;
        $this->response = Application::$app->response;
    }
    
    /**
     * Render a view
     */
    protected function view(string $view, array $data = [], ?string $layout = 'main'): string
    {
        return View::render($view, $data, $layout);
    }
    
    /**
     * Return JSON response
     */
    protected function json(mixed $data, int $status = 200): string
    {
        return $this->response->json($data, $status);
    }
    
    /**
     * Redirect to URL
     */
    protected function redirect(string $url): void
    {
        $this->response->redirect($url);
    }
    
    /**
     * Redirect back
     */
    protected function back(): void
    {
        $this->response->back();
    }
    
    /**
     * Validate request data
     */
    protected function validate(array $rules): array
    {
        $validator = new Validator($this->request->all(), $rules);
        
        if (!$validator->validate()) {
            Application::$app->session->setFlash('errors', $validator->errors());
            Application::$app->session->setFlash('old', $this->request->all());
            $this->back();
            exit;
        }
        
        return $validator->validated();
    }
    
    /**
     * Get validated data or validate inline
     */
    protected function validated(array $rules): array
    {
        return $this->validate($rules);
    }
    
    /**
     * Set controller middlewares
     */
    public function setMiddlewares(array $middlewares): void
    {
        $this->middlewares = $middlewares;
    }
    
    /**
     * Get controller middlewares
     */
    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }
}
