# PHP Mini MVC Framework

A lightweight, modern PHP MVC framework designed as a reusable starter template.

## Requirements

- PHP 8.0+
- Composer
- Apache with mod_rewrite (XAMPP recommended)

## Installation

1. Clone or copy this directory to your web server's document root (e.g., `htdocs/php-mvc-framework`)

2. Install dependencies:
   ```bash
   cd php-mvc-framework
   composer install
   ```

3. Configure environment:
   ```bash
   cp .env.example .env
   ```

4. Update `.env` with your settings (database credentials, etc.)

5. Start XAMPP Apache server and visit:
   ```
   http://localhost/php-mvc-framework/public/
   ```

## Directory Structure

```
php-mvc-framework/
├── app/
│   ├── Controllers/      # Application controllers
│   ├── Models/           # Database models
│   ├── Middleware/       # Request middleware
│   └── Views/            # View templates
│       ├── layouts/      # Layout templates
│       ├── home/         # Home views
│       └── errors/       # Error pages
├── config/
│   ├── app.php           # App configuration
│   └── database.php      # Database configuration
├── core/
│   ├── Application.php   # Main bootstrap
│   ├── Router.php        # URL routing
│   ├── Request.php       # HTTP request handler
│   ├── Response.php      # HTTP response handler
│   ├── Controller.php    # Base controller
│   ├── Model.php         # Base model with ORM
│   ├── View.php          # Template engine
│   ├── Database.php      # PDO wrapper
│   ├── Session.php       # Session management
│   ├── Validator.php     # Input validation
│   └── Middleware.php    # Base middleware
├── public/
│   ├── index.php         # Entry point
│   └── assets/           # CSS, JS, images
├── routes/
│   └── web.php           # Route definitions
├── storage/
│   └── logs/             # Log files
└── .env                  # Environment config
```

## Features

### Routing

```php
// Basic routes
$router->get('/', [HomeController::class, 'index']);
$router->post('/contact', [HomeController::class, 'submit']);

// Route parameters
$router->get('/users/{id}', [UserController::class, 'show']);

// Named routes
$router->get('/about', [PageController::class, 'about'], 'about');

// Route groups
$router->group(['prefix' => '/api'], function($router) {
    $router->get('/users', [ApiController::class, 'users']);
});

// Middleware
$router->get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('AuthMiddleware');
```

### Controllers

```php
class UserController extends Controller
{
    public function index()
    {
        return $this->view('users/index', [
            'users' => User::all()
        ]);
    }
    
    public function store()
    {
        $data = $this->validate([
            'name' => 'required|min:2',
            'email' => 'required|email|unique:users',
        ]);
        
        User::create($data);
        $this->redirect('/users');
    }
    
    public function api()
    {
        return $this->json(['status' => 'ok']);
    }
}
```

### Models

```php
class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = ['name', 'email', 'password'];
    protected static array $hidden = ['password'];
    
    // Find by ID
    $user = User::find(1);
    
    // Find all
    $users = User::all();
    
    // Query builder
    $admins = User::where('role', 'admin')->get();
    
    // Create
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    
    // Update
    $user->update(['name' => 'Jane']);
    
    // Delete
    $user->delete();
}
```

### Views

```php
// In controller
return $this->view('users/show', ['user' => $user]);

// In view (users/show.php)
<h1><?= \Core\View::e($user->name) ?></h1>

// CSRF token
<?= \Core\View::csrf() ?>

// Old input
<input value="<?= \Core\View::old('email') ?>">

// Validation errors
<?= \Core\View::error('email') ?>

// Assets
<link href="<?= \Core\View::asset('css/style.css') ?>">
```

### Validation

```php
$data = $this->validate([
    'name' => 'required|min:2|max:100',
    'email' => 'required|email|unique:users',
    'age' => 'numeric|min:18',
    'password' => 'required|min:8|confirmed',
]);
```

Available rules: `required`, `email`, `min`, `max`, `numeric`, `integer`, `alpha`, `alphanumeric`, `url`, `confirmed`, `unique`, `exists`, `in`, `regex`, `date`, `before`, `after`

### Session & Flash Messages

```php
// Set/Get session
$session->set('key', 'value');
$value = $session->get('key');

// Flash messages
$session->setFlash('success', 'Profile updated!');

// In view
<?php if ($success = \Core\View::flash('success')): ?>
    <div class="alert"><?= $success ?></div>
<?php endif; ?>
```

## Creating a New Project

1. Copy the entire `php-mvc-framework` folder
2. Run `composer install`
3. Configure `.env` with your database settings
4. Start building your controllers, models, and views!

## License

MIT License
