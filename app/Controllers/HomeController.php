<?php

namespace App\Controllers;

use Core\Controller;

/**
 * Home Controller
 * Example controller demonstrating basic usage
 */
class HomeController extends Controller
{
    /**
     * Display home page
     */
    public function index(): string
    {
        return $this->view('home/index', [
            'title' => 'Welcome',
            'message' => 'Welcome to PHP Mini MVC Framework!',
        ]);
    }
    
    /**
     * Display about page
     */
    public function about(): string
    {
        return $this->view('home/about', [
            'title' => 'About Us',
        ]);
    }
    
    /**
     * Display contact page
     */
    public function contact(): string
    {
        return $this->view('home/contact', [
            'title' => 'Contact Us',
        ]);
    }
    
    /**
     * Handle contact form submission
     */
    public function contactSubmit(): void
    {
        $data = $this->validate([
            'name' => 'required|min:2|max:100',
            'email' => 'required|email',
            'message' => 'required|min:10|max:1000',
        ]);
        
        // In a real app, you would send email or save to database here
        // For now, just flash a success message
        
        $this->request->session = $this->session ?? null;
        \Core\Application::$app->session->setFlash('success', 'Thank you for your message! We will get back to you soon.');
        
        $this->redirect('/contact');
    }
}
