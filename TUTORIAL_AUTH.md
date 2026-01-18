# PHP Mini MVC Framework - Authentication Tutorial

## Adding User Authentication to Your Application

This tutorial teaches you how to implement user authentication in the PHP Mini MVC Framework, covering both traditional web sessions and API token authentication.

---

## Table of Contents

1. [Introduction](#introduction)
2. [Database Setup](#database-setup)
3. [Understanding CSRF Protection](#understanding-csrf-protection)
4. [Part 1: Web Authentication (Session-Based)](#part-1-web-authentication-session-based)
   - [Creating the Auth Controller](#step-1-creating-the-auth-controller)
   - [Creating Auth Views](#step-2-creating-auth-views)
   - [Setting Up Auth Routes](#step-3-setting-up-auth-routes)
   - [Protecting Web Routes](#step-4-protecting-web-routes)
5. [Part 2: API Authentication (Token-Based)](#part-2-api-authentication-token-based)
   - [Understanding API Tokens](#understanding-api-tokens)
   - [Creating Token Middleware](#step-5-creating-token-middleware)
   - [Adding API Auth Endpoints](#step-6-adding-api-auth-endpoints)
   - [Protecting API Routes](#step-7-protecting-api-routes)
6. [Helper Functions](#helper-functions)
7. [Security Best Practices](#security-best-practices)
8. [Complete Code Reference](#complete-code-reference)

---

## Introduction

### Authentication Types

| Type | Best For | How It Works |
|------|----------|--------------|
| **Session-Based** | Web applications | User logs in, server stores session, browser gets cookie |
| **Token-Based** | APIs, Mobile apps | User logs in, gets token, sends token with each request |

### What You'll Build

- User registration and login
- Protected routes that require login
- Session-based auth for web pages
- Token-based auth for API endpoints
- Logout functionality

---

## Database Setup

### Create Users Table

If you haven't already, create the users table:

```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    api_token VARCHAR(64) NULL UNIQUE,
    remember_token VARCHAR(64) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create index for faster token lookups
CREATE INDEX idx_users_api_token ON users(api_token);
CREATE INDEX idx_users_email ON users(email);
```

### Update User Model

Update your `app/Models/User.php`:

```php
<?php

namespace App\Models;

use Core\Model;

/**
 * User Model
 */
class User extends Model
{
    protected static string $table = 'users';
    
    protected static array $fillable = [
        'name',
        'email',
        'password',
        'api_token',
        'remember_token',
    ];
    
    /**
     * Fields hidden from toArray() output
     * Never expose passwords or tokens!
     */
    protected static array $hidden = [
        'password',
        'api_token',
        'remember_token',
    ];
    
    /**
     * Find user by email
     */
    public static function findByEmail(string $email): ?static
    {
        return static::where('email', $email)->first();
    }
    
    /**
     * Find user by API token
     */
    public static function findByToken(string $token): ?static
    {
        return static::where('api_token', $token)->first();
    }
    
    /**
     * Verify password
     */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password);
    }
    
    /**
     * Generate API token
     */
    public function generateApiToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->update(['api_token' => $token]);
        return $token;
    }
    
    /**
     * Revoke API token
     */
    public function revokeApiToken(): void
    {
        $this->update(['api_token' => null]);
    }
    
    /**
     * Register a new user
     */
    public static function register(array $data): static
    {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        return static::create($data);
    }
}
```

---

## Understanding CSRF Protection

### What is CSRF?

**CSRF** (Cross-Site Request Forgery) is a type of attack where a malicious website tricks a user's browser into making unwanted requests to your website while the user is logged in.

### Example Attack Scenario

```
1. User logs into your banking site
2. User visits a malicious website (in another tab)
3. Malicious site has hidden form that submits to your bank
4. Browser automatically includes user's session cookie
5. Bank processes the request thinking it's legitimate
6. Money is transferred without user knowing!
```

### How CSRF Tokens Prevent This

A CSRF token is a random, unique value that:
- Is generated for each user session
- Must be included in every form submission
- Is validated by the server before processing
- Cannot be guessed by attackers

---

## Using CSRF Tokens in Forms

### Basic Usage

Every form that submits data (POST, PUT, DELETE) must include a CSRF token:

```php
<form action="/tasks" method="POST">
    <?= \Core\View::csrf() ?>
    
    <!-- Your form fields here -->
    <input type="text" name="title">
    
    <button type="submit">Submit</button>
</form>
```

### What `View::csrf()` Outputs

The `\Core\View::csrf()` helper generates a hidden input field:

```html
<input type="hidden" name="_csrf" value="a1b2c3d4e5f6...">
```

### Complete Form Example

Here's a complete example showing CSRF token usage:

```php
<form action="/contact" method="POST" class="contact-form">
    <!-- CSRF Token - ALWAYS include this first! -->
    <?= \Core\View::csrf() ?>
    
    <div class="form-group">
        <label for="name">Name</label>
        <input 
            type="text" 
            id="name" 
            name="name" 
            value="<?= \Core\View::old('name') ?>"
            required
        >
    </div>
    
    <div class="form-group">
        <label for="email">Email</label>
        <input 
            type="email" 
            id="email" 
            name="email" 
            value="<?= \Core\View::old('email') ?>"
            required
        >
    </div>
    
    <div class="form-group">
        <label for="message">Message</label>
        <textarea id="message" name="message" rows="5"><?= \Core\View::old('message') ?></textarea>
    </div>
    
    <button type="submit" class="btn btn-primary">Send Message</button>
</form>
```

### Method Override with CSRF

HTML forms only support GET and POST. For PUT, PATCH, and DELETE requests, use the method override helper along with CSRF:

```php
<!-- UPDATE form (PUT request) -->
<form action="/tasks/<?= $task->id ?>" method="POST">
    <?= \Core\View::csrf() ?>
    <?= \Core\View::method('PUT') ?>
    
    <input type="text" name="title" value="<?= \Core\View::e($task->title) ?>">
    <button type="submit">Update Task</button>
</form>

<!-- DELETE form -->
<form action="/tasks/<?= $task->id ?>" method="POST">
    <?= \Core\View::csrf() ?>
    <?= \Core\View::method('DELETE') ?>
    
    <button type="submit" onclick="return confirm('Are you sure?')">Delete</button>
</form>
```

The `\Core\View::method('PUT')` outputs:
```html
<input type="hidden" name="_method" value="PUT">
```

### Inline Forms (Delete Buttons, Toggle Actions)

For small inline forms like delete buttons:

```php
<div class="task-actions">
    <!-- Toggle completion -->
    <form action="/tasks/<?= $task->id ?>/toggle" method="POST" style="display: inline;">
        <?= \Core\View::csrf() ?>
        <button type="submit" class="btn btn-success">
            <?= $task->is_completed ? 'Undo' : 'Complete' ?>
        </button>
    </form>
    
    <!-- Delete task -->
    <form action="/tasks/<?= $task->id ?>" method="POST" style="display: inline;">
        <?= \Core\View::csrf() ?>
        <?= \Core\View::method('DELETE') ?>
        <button type="submit" class="btn btn-danger">Delete</button>
    </form>
</div>
```

### Logout Button with CSRF

Logout should be a POST request with CSRF protection:

```php
<form action="/logout" method="POST" style="display: inline;">
    <?= \Core\View::csrf() ?>
    <button type="submit" class="nav-btn">Logout</button>
</form>
```

> **Warning**: Never use a simple `<a href="/logout">` link for logout. GET requests should not change state, and links can be prefetched by browsers, accidentally logging users out!

### AJAX Requests with CSRF

For JavaScript/AJAX requests, include the CSRF token in the request:

**Option 1: Meta Tag Approach**

Add a meta tag in your layout:
```php
<meta name="csrf-token" content="<?= \Core\Application::$app->session->getCsrfToken() ?>">
```

Then in JavaScript:
```javascript
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

fetch('/api/tasks', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
    },
    body: JSON.stringify({ title: 'New Task' }),
});
```

**Option 2: Include in Request Body**

```javascript
const csrfToken = document.querySelector('input[name="_csrf"]').value;

fetch('/tasks', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `_csrf=${csrfToken}&title=New Task`,
});
```

### Validating CSRF in Middleware

The framework includes CSRF middleware. Here's how it works:

```php
// app/Middleware/CsrfMiddleware.php

class CsrfMiddleware extends Middleware
{
    public function handle(Request $request): mixed
    {
        // Skip GET and HEAD requests (they shouldn't change data)
        if (in_array($request->method(), ['GET', 'HEAD'])) {
            return true;
        }
        
        // Get token from form or header
        $token = $request->get('_csrf') 
            ?? $request->header('X-CSRF-TOKEN');
        
        // Validate token
        if (!$token || !Application::$app->session->validateCsrf($token)) {
            Application::$app->response->setStatusCode(403);
            return 'CSRF token validation failed';
        }
        
        return true;
    }
}
```

### Common CSRF Mistakes to Avoid

| ❌ Wrong | ✅ Correct |
|----------|-----------|
| Forget CSRF token in form | Always include `<?= \Core\View::csrf() ?>` |
| Use GET for state-changing actions | Use POST/PUT/DELETE for mutations |
| Logout with `<a href>` link | Logout with POST form |
| Skip CSRF for "simple" actions | Every POST needs CSRF protection |

### Quick Reference

| Helper | Output | Use Case |
|--------|--------|----------|
| `\Core\View::csrf()` | `<input type="hidden" name="_csrf" ...>` | All POST/PUT/DELETE forms |
| `\Core\View::method('PUT')` | `<input type="hidden" name="_method" value="PUT">` | PUT/PATCH/DELETE forms |
| `session->getCsrfToken()` | Raw token string | Meta tags, AJAX headers |
| `session->validateCsrf($token)` | boolean | Middleware validation |

---

# Part 1: Web Authentication (Session-Based)

Session-based authentication is ideal for traditional web applications where users interact through a browser.

### How It Works

```
1. User submits login form with email/password
2. Server verifies credentials
3. Server creates session and stores user ID
4. Server sends session cookie to browser
5. Browser sends cookie with every request
6. Server reads session to identify user
```

---

## Step 1: Creating the Auth Controller

Create file: `app/Controllers/AuthController.php`

```php
<?php

namespace App\Controllers;

use Core\Controller;
use Core\Application;
use App\Models\User;

/**
 * Auth Controller
 * 
 * Handles user authentication for web interface.
 */
class AuthController extends Controller
{
    /**
     * Show registration form
     * 
     * GET /register
     */
    public function showRegister(): string
    {
        // If already logged in, redirect to home
        if ($this->isLoggedIn()) {
            $this->redirect('/');
        }
        
        return $this->view('auth/register', [
            'title' => 'Create Account',
        ]);
    }
    
    /**
     * Handle registration
     * 
     * POST /register
     */
    public function register(): void
    {
        // Validate input
        $data = $this->validate([
            'name' => 'required|min:2|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
        ]);
        
        // Create user with hashed password
        $user = User::register($data);
        
        // Log the user in immediately
        $this->loginUser($user);
        
        Application::$app->session->setFlash('success', 'Welcome! Your account has been created.');
        $this->redirect('/');
    }
    
    /**
     * Show login form
     * 
     * GET /login
     */
    public function showLogin(): string
    {
        if ($this->isLoggedIn()) {
            $this->redirect('/');
        }
        
        return $this->view('auth/login', [
            'title' => 'Login',
        ]);
    }
    
    /**
     * Handle login
     * 
     * POST /login
     */
    public function login(): void
    {
        $data = $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
        
        // Find user by email
        $user = User::findByEmail($data['email']);
        
        // Check if user exists and password is correct
        if (!$user || !$user->verifyPassword($data['password'])) {
            Application::$app->session->setFlash('error', 'Invalid email or password.');
            Application::$app->session->setFlash('old', ['email' => $data['email']]);
            $this->redirect('/login');
            return;
        }
        
        // Log the user in
        $this->loginUser($user);
        
        // Regenerate session ID for security
        Application::$app->session->regenerate();
        
        Application::$app->session->setFlash('success', 'Welcome back, ' . $user->name . '!');
        
        // Redirect to intended URL or home
        $intended = Application::$app->session->get('intended_url', '/');
        Application::$app->session->remove('intended_url');
        $this->redirect($intended);
    }
    
    /**
     * Handle logout
     * 
     * POST /logout
     */
    public function logout(): void
    {
        // Clear user session data
        Application::$app->session->remove('user_id');
        Application::$app->session->remove('user');
        
        // Regenerate session ID
        Application::$app->session->regenerate();
        
        Application::$app->session->setFlash('success', 'You have been logged out.');
        $this->redirect('/login');
    }
    
    /**
     * Check if user is logged in
     */
    protected function isLoggedIn(): bool
    {
        return Application::$app->session->has('user_id');
    }
    
    /**
     * Log a user in
     */
    protected function loginUser(User $user): void
    {
        Application::$app->session->set('user_id', $user->id);
        Application::$app->session->set('user', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }
}
```

### Understanding the Auth Controller

**Registration Flow:**
1. Validate form data (including password confirmation)
2. Check email is unique using `unique:users,email` validation
3. Hash password and create user
4. Automatically log user in

**Login Flow:**
1. Find user by email
2. Verify password matches
3. Store user ID in session
4. Regenerate session ID (prevents session fixation attacks)
5. Redirect to intended URL

**Security Features:**
- Password hashing with `password_hash()` (uses bcrypt by default)
- Session regeneration after login
- Intended URL tracking for redirects

---

## Step 2: Creating Auth Views

### Registration View

Create file: `app/Views/auth/register.php`

```php
<section class="page-header">
    <h1><?= \Core\View::e($title) ?></h1>
</section>

<section class="content">
    <div class="auth-container">
        <form action="/register" method="POST" class="auth-form">
            <?= \Core\View::csrf() ?>
            
            <div class="form-group">
                <label for="name">Full Name</label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    value="<?= \Core\View::old('name') ?>"
                    class="<?= \Core\View::hasError('name') ? 'error' : '' ?>"
                    placeholder="John Doe"
                    autofocus
                >
                <?php if ($error = \Core\View::error('name')): ?>
                    <span class="error-message"><?= $error ?></span>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    value="<?= \Core\View::old('email') ?>"
                    class="<?= \Core\View::hasError('email') ? 'error' : '' ?>"
                    placeholder="john@example.com"
                >
                <?php if ($error = \Core\View::error('email')): ?>
                    <span class="error-message"><?= $error ?></span>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password"
                    class="<?= \Core\View::hasError('password') ? 'error' : '' ?>"
                    placeholder="Minimum 8 characters"
                >
                <?php if ($error = \Core\View::error('password')): ?>
                    <span class="error-message"><?= $error ?></span>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="password_confirmation">Confirm Password</label>
                <input 
                    type="password" 
                    id="password_confirmation" 
                    name="password_confirmation"
                    placeholder="Repeat your password"
                >
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
            
            <p class="auth-footer">
                Already have an account? <a href="/login">Login here</a>
            </p>
        </form>
    </div>
</section>

<style>
.auth-container {
    max-width: 400px;
    margin: 0 auto;
}

.auth-form {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
}

.btn-block {
    width: 100%;
    margin-top: 1rem;
}

.auth-footer {
    text-align: center;
    margin-top: 1.5rem;
    color: var(--gray);
}

.auth-footer a {
    color: var(--primary);
}
</style>
```

### Login View

Create file: `app/Views/auth/login.php`

```php
<section class="page-header">
    <h1><?= \Core\View::e($title) ?></h1>
</section>

<section class="content">
    <div class="auth-container">
        <form action="/login" method="POST" class="auth-form">
            <?= \Core\View::csrf() ?>
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    value="<?= \Core\View::old('email') ?>"
                    class="<?= \Core\View::hasError('email') ? 'error' : '' ?>"
                    placeholder="john@example.com"
                    autofocus
                >
                <?php if ($error = \Core\View::error('email')): ?>
                    <span class="error-message"><?= $error ?></span>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password"
                    class="<?= \Core\View::hasError('password') ? 'error' : '' ?>"
                    placeholder="Your password"
                >
                <?php if ($error = \Core\View::error('password')): ?>
                    <span class="error-message"><?= $error ?></span>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">Login</button>
            
            <p class="auth-footer">
                Don't have an account? <a href="/register">Register here</a>
            </p>
        </form>
    </div>
</section>

<style>
.auth-container { max-width: 400px; margin: 0 auto; }
.auth-form { background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
.btn-block { width: 100%; margin-top: 1rem; }
.auth-footer { text-align: center; margin-top: 1.5rem; color: var(--gray); }
.auth-footer a { color: var(--primary); }
</style>
```

### Update Layout for Auth Status

Update `app/Views/layouts/main.php` navigation to show login status:

```php
<nav class="navbar">
    <div class="container">
        <a href="<?= \Core\View::url('/') ?>" class="logo">PHP MVC</a>
        <ul class="nav-links">
            <li><a href="<?= \Core\View::url('/') ?>">Home</a></li>
            <li><a href="<?= \Core\View::url('/tasks') ?>">Tasks</a></li>
            <li><a href="<?= \Core\View::url('/about') ?>">About</a></li>
            
            <?php 
            // Get user from session
            $user = \Core\Application::$app->session->get('user');
            ?>
            
            <?php if ($user): ?>
                <!-- Logged in: Show user name and logout -->
                <li class="user-menu">
                    <span class="user-name">Hello, <?= htmlspecialchars($user['name']) ?></span>
                </li>
                <li>
                    <form action="/logout" method="POST" style="display: inline;">
                        <?= \Core\View::csrf() ?>
                        <button type="submit" class="nav-btn">Logout</button>
                    </form>
                </li>
            <?php else: ?>
                <!-- Not logged in: Show login/register -->
                <li><a href="<?= \Core\View::url('/login') ?>">Login</a></li>
                <li><a href="<?= \Core\View::url('/register') ?>" class="nav-btn">Register</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
```

Add this CSS to your `style.css`:

```css
.user-name {
    color: rgba(255,255,255,0.9);
    font-weight: 500;
}

.nav-btn {
    background: rgba(255,255,255,0.2);
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1rem;
    text-decoration: none;
}

.nav-btn:hover {
    background: rgba(255,255,255,0.3);
}
```

---

## Step 3: Setting Up Auth Routes

Add these routes to `routes/web.php`:

```php
// =====================================================
// AUTHENTICATION ROUTES
// =====================================================

// Registration
$router->get('/register', [App\Controllers\AuthController::class, 'showRegister'], 'register');
$router->post('/register', [App\Controllers\AuthController::class, 'register'], 'register.submit');

// Login
$router->get('/login', [App\Controllers\AuthController::class, 'showLogin'], 'login');
$router->post('/login', [App\Controllers\AuthController::class, 'login'], 'login.submit');

// Logout (POST only for security)
$router->post('/logout', [App\Controllers\AuthController::class, 'logout'], 'logout');
```

---

## Step 4: Protecting Web Routes

### Update Auth Middleware

Update `app/Middleware/AuthMiddleware.php`:

```php
<?php

namespace App\Middleware;

use Core\Middleware;
use Core\Request;
use Core\Application;

/**
 * Auth Middleware
 * 
 * Protects routes that require authentication.
 * Redirects unauthenticated users to login page.
 */
class AuthMiddleware extends Middleware
{
    /**
     * Handle the request
     */
    public function handle(Request $request): mixed
    {
        $session = Application::$app->session;
        
        // Check if user is logged in
        if (!$session->has('user_id')) {
            // Store the intended URL for redirect after login
            $currentPath = $request->path();
            $session->set('intended_url', $currentPath);
            
            // Set flash message
            $session->setFlash('error', 'Please login to access this page.');
            
            // Redirect to login
            Application::$app->response->redirect('/login');
            exit;
        }
        
        // User is authenticated, continue
        return true;
    }
}
```

### Create Guest Middleware

Create `app/Middleware/GuestMiddleware.php` for routes that should only be accessible to guests (not logged in):

```php
<?php

namespace App\Middleware;

use Core\Middleware;
use Core\Request;
use Core\Application;

/**
 * Guest Middleware
 * 
 * For routes that should only be accessible to non-authenticated users.
 * Example: login and register pages.
 */
class GuestMiddleware extends Middleware
{
    public function handle(Request $request): mixed
    {
        if (Application::$app->session->has('user_id')) {
            // Already logged in, redirect to home
            Application::$app->response->redirect('/');
            exit;
        }
        
        return true;
    }
}
```

### Apply Middleware to Routes

Update your routes to use middleware:

```php
// Auth routes (guests only)
$router->get('/register', [App\Controllers\AuthController::class, 'showRegister'])
    ->middleware('GuestMiddleware');
$router->post('/register', [App\Controllers\AuthController::class, 'register'])
    ->middleware('GuestMiddleware');
$router->get('/login', [App\Controllers\AuthController::class, 'showLogin'])
    ->middleware('GuestMiddleware');
$router->post('/login', [App\Controllers\AuthController::class, 'login'])
    ->middleware('GuestMiddleware');

// Protected routes (authenticated users only)
$router->get('/tasks', [App\Controllers\TaskController::class, 'index'])
    ->middleware('AuthMiddleware');
$router->get('/tasks/create', [App\Controllers\TaskController::class, 'create'])
    ->middleware('AuthMiddleware');
// ... add middleware to other task routes
```

### Using Route Groups for Protection

A cleaner approach using route groups:

```php
// Protected task routes
$router->group(['prefix' => '/tasks', 'middleware' => ['AuthMiddleware']], function($router) {
    $router->get('/', [App\Controllers\TaskController::class, 'index']);
    $router->get('/create', [App\Controllers\TaskController::class, 'create']);
    $router->post('/', [App\Controllers\TaskController::class, 'store']);
    $router->get('/{id}', [App\Controllers\TaskController::class, 'show']);
    $router->get('/{id}/edit', [App\Controllers\TaskController::class, 'edit']);
    $router->put('/{id}', [App\Controllers\TaskController::class, 'update']);
    $router->post('/{id}/toggle', [App\Controllers\TaskController::class, 'toggle']);
    $router->delete('/{id}', [App\Controllers\TaskController::class, 'destroy']);
});
```

---

# Part 2: API Authentication (Token-Based)

Token-based authentication is ideal for APIs consumed by mobile apps, JavaScript frontends, or third-party applications.

---

## Understanding API Tokens

### How Token Authentication Works

```
1. Client sends login request with email/password
2. Server verifies credentials
3. Server generates unique token and stores it
4. Server returns token to client
5. Client stores token (localStorage, etc.)
6. Client sends token in Authorization header with each request
7. Server validates token and identifies user
```

### Authorization Header Format

```
Authorization: Bearer your_api_token_here
```

---

## Step 5: Creating Token Middleware

Create file: `app/Middleware/ApiAuthMiddleware.php`

```php
<?php

namespace App\Middleware;

use Core\Middleware;
use Core\Request;
use Core\Application;
use App\Models\User;

/**
 * API Auth Middleware
 * 
 * Validates API tokens for protected API routes.
 */
class ApiAuthMiddleware extends Middleware
{
    public function handle(Request $request): mixed
    {
        // Get token from Authorization header
        $token = $request->bearerToken();
        
        if (!$token) {
            return $this->unauthorized('No token provided');
        }
        
        // Find user by token
        $user = User::findByToken($token);
        
        if (!$user) {
            return $this->unauthorized('Invalid token');
        }
        
        // Store user in the application for later use
        Application::$app->session->set('api_user', $user);
        
        return true;
    }
    
    /**
     * Return unauthorized JSON response
     */
    protected function unauthorized(string $message): string
    {
        Application::$app->response->setStatusCode(401);
        Application::$app->response->header('Content-Type', 'application/json');
        
        return json_encode([
            'success' => false,
            'message' => $message,
            'error' => 'Unauthorized',
        ]);
    }
}
```

### Understanding the Middleware

**`$request->bearerToken()`** - Extracts the token from the `Authorization: Bearer xxx` header.

**User Lookup** - We find the user by their API token in the database.

**Storing User** - We store the authenticated user so controllers can access it.

---

## Step 6: Adding API Auth Endpoints

Create file: `app/Controllers/AuthApiController.php`

```php
<?php

namespace App\Controllers;

use Core\Controller;
use Core\Application;
use App\Models\User;

/**
 * Auth API Controller
 * 
 * Handles API authentication endpoints.
 */
class AuthApiController extends Controller
{
    /**
     * Register a new user
     * 
     * POST /api/auth/register
     * 
     * Request body:
     * {
     *   "name": "John Doe",
     *   "email": "john@example.com",
     *   "password": "password123",
     *   "password_confirmation": "password123"
     * }
     */
    public function register(): string
    {
        $data = $this->request->all();
        $errors = [];
        
        // Validation
        if (empty($data['name'])) {
            $errors['name'] = 'Name is required';
        } elseif (strlen($data['name']) < 2) {
            $errors['name'] = 'Name must be at least 2 characters';
        }
        
        if (empty($data['email'])) {
            $errors['email'] = 'Email is required';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format';
        } elseif (User::findByEmail($data['email'])) {
            $errors['email'] = 'Email already registered';
        }
        
        if (empty($data['password'])) {
            $errors['password'] = 'Password is required';
        } elseif (strlen($data['password']) < 8) {
            $errors['password'] = 'Password must be at least 8 characters';
        } elseif ($data['password'] !== ($data['password_confirmation'] ?? '')) {
            $errors['password'] = 'Passwords do not match';
        }
        
        if (!empty($errors)) {
            return $this->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $errors,
            ], 422);
        }
        
        // Create user
        $user = User::register([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        
        // Generate API token
        $token = $user->generateApiToken();
        
        return $this->json([
            'success' => true,
            'message' => 'Registration successful',
            'data' => [
                'user' => $user->toArray(),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }
    
    /**
     * Login and get token
     * 
     * POST /api/auth/login
     * 
     * Request body:
     * {
     *   "email": "john@example.com",
     *   "password": "password123"
     * }
     */
    public function login(): string
    {
        $data = $this->request->all();
        
        // Validation
        if (empty($data['email']) || empty($data['password'])) {
            return $this->json([
                'success' => false,
                'message' => 'Email and password are required',
            ], 422);
        }
        
        // Find user
        $user = User::findByEmail($data['email']);
        
        // Verify credentials
        if (!$user || !$user->verifyPassword($data['password'])) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }
        
        // Generate new token (revokes old one)
        $token = $user->generateApiToken();
        
        return $this->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => $user->toArray(),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }
    
    /**
     * Get current user info
     * 
     * GET /api/auth/user
     * Requires: Bearer token
     */
    public function user(): string
    {
        $user = Application::$app->session->get('api_user');
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Not authenticated',
            ], 401);
        }
        
        return $this->json([
            'success' => true,
            'data' => $user->toArray(),
        ]);
    }
    
    /**
     * Logout (revoke token)
     * 
     * POST /api/auth/logout
     * Requires: Bearer token
     */
    public function logout(): string
    {
        $user = Application::$app->session->get('api_user');
        
        if ($user) {
            $user->revokeApiToken();
        }
        
        return $this->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }
    
    /**
     * Refresh token
     * 
     * POST /api/auth/refresh
     * Requires: Bearer token
     */
    public function refresh(): string
    {
        $user = Application::$app->session->get('api_user');
        
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Not authenticated',
            ], 401);
        }
        
        // Generate new token
        $token = $user->generateApiToken();
        
        return $this->json([
            'success' => true,
            'message' => 'Token refreshed',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }
}
```

### API Auth Endpoints Summary

| Method | Endpoint | Auth Required | Description |
|--------|----------|---------------|-------------|
| POST | `/api/auth/register` | No | Register new user |
| POST | `/api/auth/login` | No | Login, get token |
| GET | `/api/auth/user` | Yes | Get current user |
| POST | `/api/auth/logout` | Yes | Revoke token |
| POST | `/api/auth/refresh` | Yes | Get new token |

---

## Step 7: Protecting API Routes

Update `routes/web.php` to add authenticated API routes:

```php
// =====================================================
// API AUTHENTICATION ROUTES
// =====================================================

$router->group(['prefix' => '/api/auth'], function($router) {
    // Public routes (no auth required)
    $router->post('/register', [App\Controllers\AuthApiController::class, 'register'])
        ->middleware('CorsMiddleware');
    
    $router->post('/login', [App\Controllers\AuthApiController::class, 'login'])
        ->middleware('CorsMiddleware');
    
    // Protected routes (token required)
    $router->get('/user', [App\Controllers\AuthApiController::class, 'user'])
        ->middleware(['CorsMiddleware', 'ApiAuthMiddleware']);
    
    $router->post('/logout', [App\Controllers\AuthApiController::class, 'logout'])
        ->middleware(['CorsMiddleware', 'ApiAuthMiddleware']);
    
    $router->post('/refresh', [App\Controllers\AuthApiController::class, 'refresh'])
        ->middleware(['CorsMiddleware', 'ApiAuthMiddleware']);
    
    // Handle OPTIONS preflight
    $router->options('/register', fn() => null)->middleware('CorsMiddleware');
    $router->options('/login', fn() => null)->middleware('CorsMiddleware');
    $router->options('/user', fn() => null)->middleware('CorsMiddleware');
    $router->options('/logout', fn() => null)->middleware('CorsMiddleware');
    $router->options('/refresh', fn() => null)->middleware('CorsMiddleware');
});

// =====================================================
// PROTECTED API TASK ROUTES
// =====================================================

$router->group(['prefix' => '/api/tasks'], function($router) {
    $router->get('/', [App\Controllers\TaskApiController::class, 'index'])
        ->middleware(['CorsMiddleware', 'ApiAuthMiddleware']);
    
    $router->get('/{id}', [App\Controllers\TaskApiController::class, 'show'])
        ->middleware(['CorsMiddleware', 'ApiAuthMiddleware']);
    
    $router->post('/', [App\Controllers\TaskApiController::class, 'store'])
        ->middleware(['CorsMiddleware', 'ApiAuthMiddleware']);
    
    $router->put('/{id}', [App\Controllers\TaskApiController::class, 'update'])
        ->middleware(['CorsMiddleware', 'ApiAuthMiddleware']);
    
    $router->patch('/{id}/toggle', [App\Controllers\TaskApiController::class, 'toggle'])
        ->middleware(['CorsMiddleware', 'ApiAuthMiddleware']);
    
    $router->delete('/{id}', [App\Controllers\TaskApiController::class, 'destroy'])
        ->middleware(['CorsMiddleware', 'ApiAuthMiddleware']);
    
    // OPTIONS routes for CORS
    $router->options('/', fn() => null)->middleware('CorsMiddleware');
    $router->options('/{id}', fn() => null)->middleware('CorsMiddleware');
    $router->options('/{id}/toggle', fn() => null)->middleware('CorsMiddleware');
});
```

---

## Testing API Authentication

### Using cURL

**Register a new user:**
```bash
curl -X POST http://localhost/php-mvc-framework/public/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

**Login:**
```bash
curl -X POST http://localhost/php-mvc-framework/public/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

**Access protected route:**
```bash
curl http://localhost/php-mvc-framework/public/api/auth/user \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

**Access protected tasks:**
```bash
curl http://localhost/php-mvc-framework/public/api/tasks \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Using JavaScript

```javascript
const API_URL = 'http://localhost/php-mvc-framework/public/api';

// Store token after login
let authToken = null;

// Login function
async function login(email, password) {
    const response = await fetch(`${API_URL}/auth/login`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ email, password }),
    });
    
    const data = await response.json();
    
    if (data.success) {
        authToken = data.data.token;
        // Store in localStorage for persistence
        localStorage.setItem('auth_token', authToken);
    }
    
    return data;
}

// Make authenticated request
async function fetchTasks() {
    const token = authToken || localStorage.getItem('auth_token');
    
    const response = await fetch(`${API_URL}/tasks`, {
        headers: {
            'Authorization': `Bearer ${token}`,
        },
    });
    
    return response.json();
}

// Create task (authenticated)
async function createTask(title, description) {
    const token = authToken || localStorage.getItem('auth_token');
    
    const response = await fetch(`${API_URL}/tasks`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`,
        },
        body: JSON.stringify({ title, description }),
    });
    
    return response.json();
}

// Logout
async function logout() {
    const token = authToken || localStorage.getItem('auth_token');
    
    await fetch(`${API_URL}/auth/logout`, {
        method: 'POST',
        headers: {
            'Authorization': `Bearer ${token}`,
        },
    });
    
    authToken = null;
    localStorage.removeItem('auth_token');
}
```

---

## Helper Functions

Add helper functions to make auth easier to use. Create `core/helpers.php`:

```php
<?php

use Core\Application;
use App\Models\User;

/**
 * Get the currently authenticated user
 */
function auth(): ?User
{
    // For web requests
    $userId = Application::$app->session->get('user_id');
    if ($userId) {
        return User::find($userId);
    }
    
    // For API requests
    $apiUser = Application::$app->session->get('api_user');
    if ($apiUser) {
        return $apiUser;
    }
    
    return null;
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool
{
    return auth() !== null;
}

/**
 * Get authenticated user's ID
 */
function authId(): ?int
{
    $user = auth();
    return $user ? $user->id : null;
}
```

Include in your `public/index.php`:

```php
// After autoloader
require BASE_PATH . '/core/helpers.php';
```

**Usage in controllers:**
```php
$user = auth();          // Get logged in user
$userId = authId();      // Get user ID
if (isLoggedIn()) { }    // Check if logged in
```

---

## Security Best Practices

### 1. Password Security

```php
// ALWAYS hash passwords
$hash = password_hash($password, PASSWORD_DEFAULT);

// ALWAYS use password_verify
$isValid = password_verify($password, $hash);
```

### 2. Session Security

```php
// Regenerate session ID after login
session_regenerate_id(true);

// Set secure session cookie options (in php.ini or runtime)
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1); // HTTPS only
ini_set('session.cookie_samesite', 'Lax');
```

### 3. Token Security

- Use cryptographically secure random tokens: `bin2hex(random_bytes(32))`
- Store tokens hashed if possible
- Implement token expiration
- Allow users to revoke tokens

### 4. CSRF Protection

Always use CSRF tokens for forms:
```php
<?= \Core\View::csrf() ?>
```

### 5. Rate Limiting

Prevent brute force attacks by limiting login attempts:

```php
// Simple rate limiting example
$attempts = Application::$app->session->get('login_attempts', 0);
if ($attempts >= 5) {
    return $this->json(['error' => 'Too many attempts'], 429);
}
Application::$app->session->set('login_attempts', $attempts + 1);
```

### 6. Input Validation

Always validate and sanitize input:
```php
$email = filter_var($email, FILTER_VALIDATE_EMAIL);
$data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
```

---

## Summary

### What You Learned

| Topic | Key Points |
|-------|------------|
| **Session Auth** | Store user ID in session, use cookies |
| **Token Auth** | Generate tokens, send in Authorization header |
| **Middleware** | Check auth before controller runs |
| **Password Security** | Use `password_hash()` and `password_verify()` |
| **CORS** | Required for cross-origin API access |

### Authentication Flow Diagram

**Web (Session-Based):**
```
Browser → Login Form → Server validates → Creates session → Cookie sent
Browser → Request with cookie → Server reads session → Identifies user
```

**API (Token-Based):**
```
Client → POST /login → Server validates → Returns token
Client → Request with "Authorization: Bearer token" → Server validates → Identifies user
```

### Files Created

```
app/
├── Controllers/
│   ├── AuthController.php      # Web auth
│   └── AuthApiController.php   # API auth
├── Middleware/
│   ├── AuthMiddleware.php      # Protects web routes
│   ├── GuestMiddleware.php     # Guest-only routes
│   └── ApiAuthMiddleware.php   # Protects API routes
└── Views/
    └── auth/
        ├── login.php
        └── register.php
```

Happy authenticating! 🔐
