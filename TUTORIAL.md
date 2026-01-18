# PHP Mini MVC Framework Tutorial

## Building a Task Manager Application

This tutorial will teach you how to use the PHP Mini MVC Framework by building a complete Task Manager application. We'll cover everything from basic concepts to advanced API development.

---

## Table of Contents

1. [Introduction](#introduction)
2. [Phase 1: Building with Templates](#phase-1-building-with-templates)
   - [Setting Up the Database](#step-1-setting-up-the-database)
   - [Creating the Task Model](#step-2-creating-the-task-model)
   - [Creating the Task Controller](#step-3-creating-the-task-controller)
   - [Setting Up Routes](#step-4-setting-up-routes)
   - [Creating Views](#step-5-creating-views)
3. [Phase 2: Building REST API](#phase-2-building-rest-api)
   - [Understanding CORS](#understanding-cors)
   - [Creating CORS Middleware](#step-6-creating-cors-middleware)
   - [Creating the API Controller](#step-7-creating-the-api-controller)
   - [Setting Up API Routes](#step-8-setting-up-api-routes)
   - [Testing the API](#step-9-testing-the-api)
4. [Summary](#summary)

---

## Introduction

### What You'll Build

A Task Manager application where users can:
- View all tasks
- Create new tasks
- Mark tasks as complete
- Delete tasks
- Access tasks via REST API

### Prerequisites

- XAMPP installed and running
- Basic understanding of PHP
- The PHP Mini MVC Framework installed (see README.md)

### Framework Concepts

Before we start, let's understand the key concepts:

| Concept | Description |
|---------|-------------|
| **Model** | Represents data and handles database operations |
| **View** | Displays data to the user (HTML templates) |
| **Controller** | Handles user requests, processes data, returns responses |
| **Router** | Maps URLs to controller actions |
| **Middleware** | Code that runs before/after requests |

---

# Phase 1: Building with Templates

In this phase, we'll build a traditional web application with HTML templates.

---

## Step 1: Setting Up the Database

First, we need to create a database table for our tasks.

### 1.1 Create the Database

Open phpMyAdmin (`http://localhost/phpmyadmin`) and create a database called `php_mvc` if it doesn't exist.

### 1.2 Create the Tasks Table

Run this SQL query:

```sql
CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    is_completed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert some sample data
INSERT INTO tasks (title, description) VALUES
('Learn PHP MVC', 'Complete the tutorial to understand the framework'),
('Build Task Manager', 'Create a task manager application'),
('Add API Support', 'Implement REST API with CORS');
```

### 1.3 Configure Database Connection

Open `.env` file and ensure your database settings are correct:

```env
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=php_mvc
DB_USERNAME=root
DB_PASSWORD=
```

---

## Step 2: Creating the Task Model

Models represent your data and handle database operations. Let's create a Task model.

### 2.1 Create the Model File

Create a new file: `app/Models/Task.php`

```php
<?php

namespace App\Models;

use Core\Model;

/**
 * Task Model
 * 
 * This model represents a task in our application.
 * It extends the base Model class which provides CRUD operations.
 */
class Task extends Model
{
    /**
     * The database table name
     * 
     * If not specified, the framework will automatically
     * convert the class name to snake_case and pluralize it.
     * Task -> tasks
     */
    protected static string $table = 'tasks';
    
    /**
     * Fields that can be mass-assigned
     * 
     * This is a security feature! Only fields listed here
     * can be set when creating or updating records.
     * This prevents users from modifying fields they shouldn't.
     */
    protected static array $fillable = [
        'title',
        'description',
        'is_completed',
    ];
    
    /**
     * Get all incomplete tasks
     * 
     * Custom method to fetch only pending tasks.
     * You can add any custom methods your application needs.
     */
    public static function pending(): array
    {
        return static::where('is_completed', 0)->get();
    }
    
    /**
     * Get all completed tasks
     */
    public static function completed(): array
    {
        return static::where('is_completed', 1)->get();
    }
    
    /**
     * Mark this task as complete
     */
    public function markComplete(): bool
    {
        return $this->update(['is_completed' => 1]);
    }
    
    /**
     * Mark this task as incomplete
     */
    public function markIncomplete(): bool
    {
        return $this->update(['is_completed' => 0]);
    }
}
```

### Understanding the Model

Let's break down what each part does:

**`$table`** - Tells the model which database table to use.

**`$fillable`** - Lists which fields can be set. This is important for security! If someone tries to inject extra fields (like `id` or `created_at`), they will be ignored.

**Custom Methods** - You can add any methods you need. The `pending()` and `completed()` methods are examples of custom queries.

### How to Use the Model

Here are examples of how to use the Task model:

```php
// Get all tasks
$tasks = Task::all();

// Find a specific task by ID
$task = Task::find(1);

// Find or throw an exception if not found
$task = Task::findOrFail(1);

// Create a new task
$task = Task::create([
    'title' => 'My New Task',
    'description' => 'Task description here',
]);

// Update a task
$task->update(['title' => 'Updated Title']);

// Delete a task
$task->delete();

// Query with conditions
$pendingTasks = Task::where('is_completed', 0)->get();
$urgentTask = Task::where('title', 'LIKE', '%urgent%')->first();
```

---

## Step 3: Creating the Task Controller

Controllers handle incoming requests and return responses. They act as the "middleman" between the Model and View.

### 3.1 Create the Controller File

Create a new file: `app/Controllers/TaskController.php`

```php
<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\Task;
use Core\Application;

/**
 * Task Controller
 * 
 * Handles all task-related HTTP requests.
 * Each public method corresponds to a route action.
 */
class TaskController extends Controller
{
    /**
     * Display all tasks
     * 
     * This is the "index" action - typically shows a list of all records.
     * Route: GET /tasks
     */
    public function index(): string
    {
        // Fetch all tasks from the database
        $tasks = Task::all();
        
        // Render the view and pass the tasks data
        // The 'tasks/index' corresponds to: app/Views/tasks/index.php
        return $this->view('tasks/index', [
            'title' => 'All Tasks',
            'tasks' => $tasks,
        ]);
    }
    
    /**
     * Show the form to create a new task
     * 
     * Route: GET /tasks/create
     */
    public function create(): string
    {
        return $this->view('tasks/create', [
            'title' => 'Create New Task',
        ]);
    }
    
    /**
     * Store a new task in the database
     * 
     * This handles the form submission.
     * Route: POST /tasks
     */
    public function store(): void
    {
        // Validate the incoming request data
        // If validation fails, the user is automatically redirected back
        // with error messages and old input values preserved
        $data = $this->validate([
            'title' => 'required|min:3|max:255',
            'description' => 'max:1000',
        ]);
        
        // Create the task in the database
        Task::create($data);
        
        // Set a success flash message
        Application::$app->session->setFlash('success', 'Task created successfully!');
        
        // Redirect to the tasks list
        $this->redirect('/tasks');
    }
    
    /**
     * Show a single task
     * 
     * The $id parameter comes from the route: /tasks/{id}
     * Route: GET /tasks/{id}
     */
    public function show(string $id): string
    {
        // Find the task or show 404 if not found
        $task = Task::findOrFail($id);
        
        return $this->view('tasks/show', [
            'title' => $task->title,
            'task' => $task,
        ]);
    }
    
    /**
     * Show the form to edit a task
     * 
     * Route: GET /tasks/{id}/edit
     */
    public function edit(string $id): string
    {
        $task = Task::findOrFail($id);
        
        return $this->view('tasks/edit', [
            'title' => 'Edit Task',
            'task' => $task,
        ]);
    }
    
    /**
     * Update a task in the database
     * 
     * Route: PUT /tasks/{id}
     */
    public function update(string $id): void
    {
        $task = Task::findOrFail($id);
        
        // Validate the data
        $data = $this->validate([
            'title' => 'required|min:3|max:255',
            'description' => 'max:1000',
        ]);
        
        // Update the task
        $task->update($data);
        
        Application::$app->session->setFlash('success', 'Task updated successfully!');
        $this->redirect('/tasks');
    }
    
    /**
     * Toggle task completion status
     * 
     * Route: POST /tasks/{id}/toggle
     */
    public function toggle(string $id): void
    {
        $task = Task::findOrFail($id);
        
        // Toggle the completion status
        if ($task->is_completed) {
            $task->markIncomplete();
            $message = 'Task marked as incomplete.';
        } else {
            $task->markComplete();
            $message = 'Task marked as complete!';
        }
        
        Application::$app->session->setFlash('success', $message);
        $this->redirect('/tasks');
    }
    
    /**
     * Delete a task
     * 
     * Route: DELETE /tasks/{id}
     */
    public function destroy(string $id): void
    {
        $task = Task::findOrFail($id);
        $task->delete();
        
        Application::$app->session->setFlash('success', 'Task deleted successfully!');
        $this->redirect('/tasks');
    }
}
```

### Understanding the Controller

Let's break down the key concepts:

**`$this->view()`** - Renders an HTML template. The first argument is the view path (without `.php`), the second is data to pass to the view.

```php
// This renders: app/Views/tasks/index.php
return $this->view('tasks/index', ['tasks' => $tasks]);
```

**`$this->validate()`** - Validates incoming data. If validation fails, it automatically redirects back with errors.

```php
$data = $this->validate([
    'title' => 'required|min:3|max:255',  // Must be 3-255 characters
    'description' => 'max:1000',           // Optional, max 1000 chars
]);
```

**`$this->redirect()`** - Redirects to another URL.

**Route Parameters** - When a route has `{id}`, that value is passed to the method:

```php
// Route: /tasks/{id}
// URL: /tasks/5
public function show(string $id)  // $id will be "5"
```

---

## Step 4: Setting Up Routes

Routes connect URLs to controller actions. Open `routes/web.php` and add the task routes:

```php
<?php

use Core\Application;

$router = Application::$app->router;

// Existing routes...
$router->get('/', [App\Controllers\HomeController::class, 'index'], 'home');
$router->get('/about', [App\Controllers\HomeController::class, 'about'], 'about');
$router->get('/contact', [App\Controllers\HomeController::class, 'contact'], 'contact');
$router->post('/contact', [App\Controllers\HomeController::class, 'contactSubmit'], 'contact.submit');

// =====================================================
// TASK ROUTES - Add these lines
// =====================================================

// List all tasks
// GET /tasks -> TaskController@index
$router->get('/tasks', [App\Controllers\TaskController::class, 'index'], 'tasks.index');

// Show create form
// GET /tasks/create -> TaskController@create
$router->get('/tasks/create', [App\Controllers\TaskController::class, 'create'], 'tasks.create');

// Store new task
// POST /tasks -> TaskController@store
$router->post('/tasks', [App\Controllers\TaskController::class, 'store'], 'tasks.store');

// Show single task
// GET /tasks/{id} -> TaskController@show
$router->get('/tasks/{id}', [App\Controllers\TaskController::class, 'show'], 'tasks.show');

// Show edit form
// GET /tasks/{id}/edit -> TaskController@edit
$router->get('/tasks/{id}/edit', [App\Controllers\TaskController::class, 'edit'], 'tasks.edit');

// Update task (uses PUT method via hidden _method field)
// PUT /tasks/{id} -> TaskController@update
$router->put('/tasks/{id}', [App\Controllers\TaskController::class, 'update'], 'tasks.update');

// Toggle completion status
// POST /tasks/{id}/toggle -> TaskController@toggle
$router->post('/tasks/{id}/toggle', [App\Controllers\TaskController::class, 'toggle'], 'tasks.toggle');

// Delete task (uses DELETE method via hidden _method field)
// DELETE /tasks/{id} -> TaskController@destroy
$router->delete('/tasks/{id}', [App\Controllers\TaskController::class, 'destroy'], 'tasks.destroy');

// API routes (we'll add more in Phase 2)
$router->group(['prefix' => '/api'], function($router) {
    $router->get('/test', [App\Controllers\ApiController::class, 'test']);
    $router->get('/info', [App\Controllers\ApiController::class, 'info']);
});
```

### Understanding Routes

**Basic Route Syntax:**
```php
$router->get('/path', [ControllerClass::class, 'method'], 'route.name');
//       ^     ^              ^                   ^            ^
//       |     |              |                   |            |
//   method   URL          Controller          Action      Name (optional)
```

**HTTP Methods:**
- `GET` - Retrieve data (viewing pages)
- `POST` - Create new data
- `PUT/PATCH` - Update existing data
- `DELETE` - Remove data

**Route Parameters:**
```php
$router->get('/tasks/{id}', [...]);  // {id} becomes a parameter
```

**Named Routes** allow you to generate URLs:
```php
// In routes: 'tasks.show'
// Generate URL: /tasks/5
$url = Application::$app->router->url('tasks.show', ['id' => 5]);
```

---

## Step 5: Creating Views

Views are the HTML templates that display data to users.

### 5.1 Create the Tasks Directory

Create folder: `app/Views/tasks/`

### 5.2 Task List View (index.php)

Create file: `app/Views/tasks/index.php`

```php
<section class="page-header">
    <h1><?= \Core\View::e($title) ?></h1>
</section>

<section class="content">
    <!-- Action Button -->
    <div style="margin-bottom: 1.5rem;">
        <a href="/tasks/create" class="btn btn-primary">+ New Task</a>
    </div>
    
    <!-- Task List -->
    <?php if (empty($tasks)): ?>
        <div class="alert" style="background: #e2e8f0; color: #4a5568; border: none;">
            <p>No tasks yet. <a href="/tasks/create">Create your first task!</a></p>
        </div>
    <?php else: ?>
        <div class="task-list">
            <?php foreach ($tasks as $task): ?>
                <div class="task-card <?= $task->is_completed ? 'completed' : '' ?>">
                    <!-- Task Content -->
                    <div class="task-content">
                        <h3 class="task-title">
                            <a href="/tasks/<?= $task->id ?>">
                                <?= \Core\View::e($task->title) ?>
                            </a>
                        </h3>
                        <?php if ($task->description): ?>
                            <p class="task-description">
                                <?= \Core\View::e(substr($task->description, 0, 100)) ?>
                                <?= strlen($task->description) > 100 ? '...' : '' ?>
                            </p>
                        <?php endif; ?>
                        <small class="task-date">
                            Created: <?= date('M j, Y', strtotime($task->created_at)) ?>
                        </small>
                    </div>
                    
                    <!-- Task Actions -->
                    <div class="task-actions">
                        <!-- Toggle Completion -->
                        <form action="/tasks/<?= $task->id ?>/toggle" method="POST" style="display: inline;">
                            <?= \Core\View::csrf() ?>
                            <button type="submit" class="btn btn-small <?= $task->is_completed ? 'btn-warning' : 'btn-success' ?>">
                                <?= $task->is_completed ? '↩ Undo' : '✓ Complete' ?>
                            </button>
                        </form>
                        
                        <!-- Edit Button -->
                        <a href="/tasks/<?= $task->id ?>/edit" class="btn btn-small btn-secondary">
                            ✏ Edit
                        </a>
                        
                        <!-- Delete Button -->
                        <form action="/tasks/<?= $task->id ?>" method="POST" style="display: inline;" 
                              onsubmit="return confirm('Are you sure you want to delete this task?')">
                            <?= \Core\View::csrf() ?>
                            <?= \Core\View::method('DELETE') ?>
                            <button type="submit" class="btn btn-small btn-danger">
                                🗑 Delete
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<style>
.task-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.task-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    border-left: 4px solid var(--primary);
    transition: transform 0.2s, box-shadow 0.2s;
}

.task-card:hover {
    transform: translateX(5px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.task-card.completed {
    border-left-color: var(--success);
    opacity: 0.7;
}

.task-card.completed .task-title {
    text-decoration: line-through;
    color: var(--gray);
}

.task-title {
    margin: 0 0 0.5rem;
}

.task-title a {
    color: var(--dark);
    text-decoration: none;
}

.task-title a:hover {
    color: var(--primary);
}

.task-description {
    color: var(--gray);
    margin: 0 0 0.5rem;
}

.task-date {
    color: var(--gray);
}

.task-actions {
    display: flex;
    gap: 0.5rem;
    flex-shrink: 0;
}

.btn-small {
    padding: 0.4rem 0.8rem;
    font-size: 0.85rem;
}

.btn-secondary {
    background: var(--gray);
    color: white;
}

.btn-success {
    background: var(--success);
    color: white;
}

.btn-warning {
    background: var(--warning);
    color: white;
}

.btn-danger {
    background: var(--danger);
    color: white;
}

@media (max-width: 768px) {
    .task-card {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .task-actions {
        width: 100%;
        justify-content: flex-start;
    }
}
</style>
```

### Understanding View Concepts

**Escaping Output:**
```php
<?= \Core\View::e($task->title) ?>
```
Always use `e()` to escape user data. This prevents XSS (Cross-Site Scripting) attacks.

**CSRF Protection:**
```php
<?= \Core\View::csrf() ?>
```
Adds a hidden field with a security token. Required for all POST/PUT/DELETE forms.

**Method Override:**
```php
<?= \Core\View::method('DELETE') ?>
```
Since HTML forms only support GET/POST, we use a hidden field to tell the router to treat this as a DELETE request.

### 5.3 Create Task View (create.php)

Create file: `app/Views/tasks/create.php`

```php
<section class="page-header">
    <h1><?= \Core\View::e($title) ?></h1>
</section>

<section class="content">
    <form action="/tasks" method="POST" class="task-form">
        <?= \Core\View::csrf() ?>
        
        <div class="form-group">
            <label for="title">Task Title *</label>
            <input 
                type="text" 
                id="title" 
                name="title" 
                value="<?= \Core\View::old('title') ?>"
                class="<?= \Core\View::hasError('title') ? 'error' : '' ?>"
                placeholder="Enter task title..."
                autofocus
            >
            <?php if ($error = \Core\View::error('title')): ?>
                <span class="error-message"><?= $error ?></span>
            <?php endif; ?>
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea 
                id="description" 
                name="description" 
                rows="4"
                class="<?= \Core\View::hasError('description') ? 'error' : '' ?>"
                placeholder="Add a description (optional)..."
            ><?= \Core\View::old('description') ?></textarea>
            <?php if ($error = \Core\View::error('description')): ?>
                <span class="error-message"><?= $error ?></span>
            <?php endif; ?>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create Task</button>
            <a href="/tasks" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</section>

<style>
.task-form {
    max-width: 600px;
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 1.5rem;
}

.btn-secondary {
    background: var(--gray);
    color: white;
    text-decoration: none;
}
</style>
```

### Understanding Form Helpers

**`\Core\View::old('field')`** - Returns the previous input value if validation failed. This preserves user input so they don't have to retype everything.

**`\Core\View::hasError('field')`** - Returns true if the field has a validation error.

**`\Core\View::error('field')`** - Returns the first error message for a field.

### 5.4 Edit Task View (edit.php)

Create file: `app/Views/tasks/edit.php`

```php
<section class="page-header">
    <h1><?= \Core\View::e($title) ?></h1>
</section>

<section class="content">
    <form action="/tasks/<?= $task->id ?>" method="POST" class="task-form">
        <?= \Core\View::csrf() ?>
        <?= \Core\View::method('PUT') ?>
        
        <div class="form-group">
            <label for="title">Task Title *</label>
            <input 
                type="text" 
                id="title" 
                name="title" 
                value="<?= \Core\View::old('title') ?: \Core\View::e($task->title) ?>"
                class="<?= \Core\View::hasError('title') ? 'error' : '' ?>"
            >
            <?php if ($error = \Core\View::error('title')): ?>
                <span class="error-message"><?= $error ?></span>
            <?php endif; ?>
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea 
                id="description" 
                name="description" 
                rows="4"
                class="<?= \Core\View::hasError('description') ? 'error' : '' ?>"
            ><?= \Core\View::old('description') ?: \Core\View::e($task->description) ?></textarea>
            <?php if ($error = \Core\View::error('description')): ?>
                <span class="error-message"><?= $error ?></span>
            <?php endif; ?>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Task</button>
            <a href="/tasks" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</section>

<style>
.task-form { max-width: 600px; }
.form-actions { display: flex; gap: 1rem; margin-top: 1.5rem; }
.btn-secondary { background: var(--gray); color: white; text-decoration: none; }
</style>
```

### 5.5 Show Task View (show.php)

Create file: `app/Views/tasks/show.php`

```php
<section class="page-header">
    <h1><?= \Core\View::e($task->title) ?></h1>
</section>

<section class="content">
    <div class="task-detail">
        <div class="task-status">
            <span class="status-badge <?= $task->is_completed ? 'completed' : 'pending' ?>">
                <?= $task->is_completed ? '✓ Completed' : '○ Pending' ?>
            </span>
        </div>
        
        <?php if ($task->description): ?>
            <div class="task-description-full">
                <h3>Description</h3>
                <p><?= nl2br(\Core\View::e($task->description)) ?></p>
            </div>
        <?php endif; ?>
        
        <div class="task-meta">
            <p><strong>Created:</strong> <?= date('F j, Y \a\t g:i A', strtotime($task->created_at)) ?></p>
            <p><strong>Last Updated:</strong> <?= date('F j, Y \a\t g:i A', strtotime($task->updated_at)) ?></p>
        </div>
        
        <div class="task-actions-large">
            <a href="/tasks/<?= $task->id ?>/edit" class="btn btn-primary">Edit Task</a>
            
            <form action="/tasks/<?= $task->id ?>/toggle" method="POST" style="display: inline;">
                <?= \Core\View::csrf() ?>
                <button type="submit" class="btn <?= $task->is_completed ? 'btn-warning' : 'btn-success' ?>">
                    <?= $task->is_completed ? 'Mark Incomplete' : 'Mark Complete' ?>
                </button>
            </form>
            
            <a href="/tasks" class="btn btn-secondary">Back to List</a>
        </div>
    </div>
</section>

<style>
.task-detail { max-width: 800px; }

.status-badge {
    display: inline-block;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 500;
    margin-bottom: 1.5rem;
}

.status-badge.completed {
    background: #c6f6d5;
    color: #276749;
}

.status-badge.pending {
    background: #feebc8;
    color: #c05621;
}

.task-description-full {
    background: #f7fafc;
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
}

.task-description-full h3 {
    margin-bottom: 0.5rem;
    color: var(--gray);
    font-size: 0.9rem;
    text-transform: uppercase;
}

.task-meta {
    color: var(--gray);
    margin-bottom: 1.5rem;
}

.task-meta p {
    margin: 0.25rem 0;
}

.task-actions-large {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.btn-success { background: var(--success); color: white; }
.btn-warning { background: var(--warning); color: white; }
.btn-secondary { background: var(--gray); color: white; text-decoration: none; }
</style>
```

### 5.6 Update Navigation

Open `app/Views/layouts/main.php` and add a Tasks link to the navigation:

Find the `<ul class="nav-links">` section and update it:

```php
<ul class="nav-links">
    <li><a href="<?= \Core\View::url('/') ?>">Home</a></li>
    <li><a href="<?= \Core\View::url('/tasks') ?>">Tasks</a></li>
    <li><a href="<?= \Core\View::url('/about') ?>">About</a></li>
    <li><a href="<?= \Core\View::url('/contact') ?>">Contact</a></li>
</ul>
```

---

## Phase 1 Complete! 🎉

You can now test your Task Manager:

1. Visit: `http://localhost/php-mvc-framework/public/tasks`
2. Create new tasks
3. Edit, complete, and delete tasks

---

# Phase 2: Building REST API

In this phase, we'll create a REST API that other applications (mobile apps, JavaScript frontends) can use to interact with our task data.

---

## Understanding CORS

### What is CORS?

**CORS** (Cross-Origin Resource Sharing) is a security feature that prevents websites from making requests to different domains.

**Example:** If your API is at `http://localhost/api` and your React app is at `http://localhost:3000`, the browser will block API requests because they're on different "origins" (different ports).

### Why Do We Need to Handle CORS?

When building an API, you want other applications to access it. Without proper CORS headers, browsers will block these requests for security.

### CORS Headers Explained

| Header | Purpose |
|--------|---------|
| `Access-Control-Allow-Origin` | Which domains can access the API |
| `Access-Control-Allow-Methods` | Which HTTP methods are allowed |
| `Access-Control-Allow-Headers` | Which headers can be sent |
| `Access-Control-Max-Age` | How long to cache preflight results |

---

## Step 6: Creating CORS Middleware

Middleware runs before your controller code, perfect for adding CORS headers to all API responses.

### 6.1 Create the CORS Middleware

Create file: `app/Middleware/CorsMiddleware.php`

```php
<?php

namespace App\Middleware;

use Core\Middleware;
use Core\Request;
use Core\Application;

/**
 * CORS Middleware
 * 
 * Handles Cross-Origin Resource Sharing (CORS) for API requests.
 * This allows other domains/applications to access our API.
 */
class CorsMiddleware extends Middleware
{
    /**
     * Allowed origins (domains that can access our API)
     * 
     * In production, you should list specific domains:
     * ['https://myapp.com', 'https://admin.myapp.com']
     * 
     * '*' allows any domain (use only for public APIs or development)
     */
    protected array $allowedOrigins = ['*'];
    
    /**
     * Allowed HTTP methods
     */
    protected array $allowedMethods = [
        'GET',
        'POST',
        'PUT',
        'PATCH',
        'DELETE',
        'OPTIONS',
    ];
    
    /**
     * Allowed headers that clients can send
     */
    protected array $allowedHeaders = [
        'Content-Type',
        'Authorization',
        'X-Requested-With',
        'Accept',
        'Origin',
    ];
    
    /**
     * Handle the incoming request
     */
    public function handle(Request $request): mixed
    {
        $response = Application::$app->response;
        
        // Get the origin of the request
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        
        // Check if origin is allowed
        if ($this->isOriginAllowed($origin)) {
            $response->header('Access-Control-Allow-Origin', $origin);
        }
        
        // Set CORS headers
        $response->header(
            'Access-Control-Allow-Methods', 
            implode(', ', $this->allowedMethods)
        );
        
        $response->header(
            'Access-Control-Allow-Headers', 
            implode(', ', $this->allowedHeaders)
        );
        
        // Allow credentials (cookies, authorization headers)
        $response->header('Access-Control-Allow-Credentials', 'true');
        
        // Cache preflight request for 1 hour
        $response->header('Access-Control-Max-Age', '3600');
        
        // Handle preflight OPTIONS request
        // Browsers send OPTIONS request first to check if CORS is allowed
        if ($request->method() === 'OPTIONS') {
            $response->setStatusCode(204); // No Content
            exit;
        }
        
        // Continue to the next middleware/controller
        return true;
    }
    
    /**
     * Check if the origin is in our allowed list
     */
    protected function isOriginAllowed(string $origin): bool
    {
        // If '*' is in allowed origins, allow all
        if (in_array('*', $this->allowedOrigins)) {
            return true;
        }
        
        return in_array($origin, $this->allowedOrigins);
    }
}
```

### Understanding the CORS Flow

1. **Browser Request**: JavaScript makes a request to your API
2. **Preflight (OPTIONS)**: Browser first sends OPTIONS request to check permissions
3. **CORS Headers**: Server responds with allowed origins/methods
4. **Actual Request**: If allowed, browser sends the real request

### Configuring Allowed Origins

For production, restrict origins to your specific domains:

```php
protected array $allowedOrigins = [
    'https://myapp.com',
    'https://www.myapp.com',
    'http://localhost:3000',  // React dev server
];
```

---

## Step 7: Creating the API Controller

Create file: `app/Controllers/TaskApiController.php`

```php
<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\Task;

/**
 * Task API Controller
 * 
 * Handles REST API requests for tasks.
 * All responses are JSON format.
 */
class TaskApiController extends Controller
{
    /**
     * Get all tasks
     * 
     * GET /api/tasks
     * 
     * Optional query parameters:
     * - status: 'pending' or 'completed'
     */
    public function index(): string
    {
        // Check for status filter in query string
        $status = $this->request->get('status');
        
        if ($status === 'pending') {
            $tasks = Task::pending();
        } elseif ($status === 'completed') {
            $tasks = Task::completed();
        } else {
            $tasks = Task::all();
        }
        
        // Convert models to arrays for JSON response
        $data = array_map(fn($task) => $task->toArray(), $tasks);
        
        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data),
        ]);
    }
    
    /**
     * Get a single task
     * 
     * GET /api/tasks/{id}
     */
    public function show(string $id): string
    {
        try {
            $task = Task::findOrFail($id);
            
            return $this->json([
                'success' => true,
                'data' => $task->toArray(),
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }
    }
    
    /**
     * Create a new task
     * 
     * POST /api/tasks
     * 
     * Request body (JSON):
     * {
     *   "title": "Task title",
     *   "description": "Optional description"
     * }
     */
    public function store(): string
    {
        $data = $this->request->all();
        
        // Manual validation for API
        $errors = [];
        
        if (empty($data['title'])) {
            $errors['title'] = 'Title is required';
        } elseif (strlen($data['title']) < 3) {
            $errors['title'] = 'Title must be at least 3 characters';
        }
        
        if (!empty($errors)) {
            return $this->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $errors,
            ], 422);
        }
        
        // Create the task
        $task = Task::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
        ]);
        
        return $this->json([
            'success' => true,
            'message' => 'Task created successfully',
            'data' => $task->toArray(),
        ], 201);
    }
    
    /**
     * Update a task
     * 
     * PUT /api/tasks/{id}
     * 
     * Request body (JSON):
     * {
     *   "title": "Updated title",
     *   "description": "Updated description",
     *   "is_completed": true
     * }
     */
    public function update(string $id): string
    {
        try {
            $task = Task::findOrFail($id);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }
        
        $data = $this->request->all();
        
        // Build update data (only include provided fields)
        $updateData = [];
        
        if (isset($data['title'])) {
            if (strlen($data['title']) < 3) {
                return $this->json([
                    'success' => false,
                    'message' => 'Title must be at least 3 characters',
                ], 422);
            }
            $updateData['title'] = $data['title'];
        }
        
        if (isset($data['description'])) {
            $updateData['description'] = $data['description'];
        }
        
        if (isset($data['is_completed'])) {
            $updateData['is_completed'] = $data['is_completed'] ? 1 : 0;
        }
        
        if (!empty($updateData)) {
            $task->update($updateData);
        }
        
        // Refresh task data
        $task = Task::find($id);
        
        return $this->json([
            'success' => true,
            'message' => 'Task updated successfully',
            'data' => $task->toArray(),
        ]);
    }
    
    /**
     * Delete a task
     * 
     * DELETE /api/tasks/{id}
     */
    public function destroy(string $id): string
    {
        try {
            $task = Task::findOrFail($id);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }
        
        $task->delete();
        
        return $this->json([
            'success' => true,
            'message' => 'Task deleted successfully',
        ]);
    }
    
    /**
     * Toggle task completion
     * 
     * PATCH /api/tasks/{id}/toggle
     */
    public function toggle(string $id): string
    {
        try {
            $task = Task::findOrFail($id);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Task not found',
            ], 404);
        }
        
        if ($task->is_completed) {
            $task->markIncomplete();
            $message = 'Task marked as incomplete';
        } else {
            $task->markComplete();
            $message = 'Task marked as complete';
        }
        
        $task = Task::find($id);
        
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $task->toArray(),
        ]);
    }
}
```

### API Response Format

Our API uses a consistent JSON response format:

**Success Response:**
```json
{
    "success": true,
    "message": "Task created successfully",
    "data": {
        "id": 1,
        "title": "My Task",
        "description": "Description here",
        "is_completed": 0,
        "created_at": "2025-01-15 10:30:00"
    }
}
```

**Error Response:**
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "title": "Title is required"
    }
}
```

### HTTP Status Codes

| Code | Meaning | When to Use |
|------|---------|-------------|
| 200 | OK | Successful GET, PUT requests |
| 201 | Created | Successful POST (new resource) |
| 204 | No Content | Successful with no response body |
| 400 | Bad Request | Invalid request format |
| 404 | Not Found | Resource doesn't exist |
| 422 | Unprocessable Entity | Validation errors |
| 500 | Server Error | Something went wrong |

---

## Step 8: Setting Up API Routes

Update `routes/web.php` to add API routes with CORS middleware:

Add this at the end of the file:

```php
// =====================================================
// REST API ROUTES
// =====================================================

// API routes with CORS middleware
$router->group(['prefix' => '/api'], function($router) {
    
    // Existing API routes
    $router->get('/test', [App\Controllers\ApiController::class, 'test']);
    $router->get('/info', [App\Controllers\ApiController::class, 'info']);
    
    // Task API endpoints
    $router->get('/tasks', [App\Controllers\TaskApiController::class, 'index'])
        ->middleware('CorsMiddleware');
    
    $router->get('/tasks/{id}', [App\Controllers\TaskApiController::class, 'show'])
        ->middleware('CorsMiddleware');
    
    $router->post('/tasks', [App\Controllers\TaskApiController::class, 'store'])
        ->middleware('CorsMiddleware');
    
    $router->put('/tasks/{id}', [App\Controllers\TaskApiController::class, 'update'])
        ->middleware('CorsMiddleware');
    
    $router->patch('/tasks/{id}/toggle', [App\Controllers\TaskApiController::class, 'toggle'])
        ->middleware('CorsMiddleware');
    
    $router->delete('/tasks/{id}', [App\Controllers\TaskApiController::class, 'destroy'])
        ->middleware('CorsMiddleware');
    
    // Handle preflight OPTIONS requests for CORS
    $router->options('/tasks', function() {
        // CORS middleware handles this
    })->middleware('CorsMiddleware');
    
    $router->options('/tasks/{id}', function() {
        // CORS middleware handles this
    })->middleware('CorsMiddleware');
    
    $router->options('/tasks/{id}/toggle', function() {
        // CORS middleware handles this
    })->middleware('CorsMiddleware');
});
```

### API Endpoints Summary

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/tasks` | List all tasks |
| GET | `/api/tasks?status=pending` | List pending tasks |
| GET | `/api/tasks?status=completed` | List completed tasks |
| GET | `/api/tasks/{id}` | Get single task |
| POST | `/api/tasks` | Create new task |
| PUT | `/api/tasks/{id}` | Update a task |
| PATCH | `/api/tasks/{id}/toggle` | Toggle completion |
| DELETE | `/api/tasks/{id}` | Delete a task |

---

## Step 9: Testing the API

### Using Browser

Visit these URLs in your browser:
- `http://localhost/php-mvc-framework/public/api/tasks`
- `http://localhost/php-mvc-framework/public/api/tasks/1`

### Using cURL (Command Line)

**Get all tasks:**
```bash
curl http://localhost/php-mvc-framework/public/api/tasks
```

**Get pending tasks:**
```bash
curl "http://localhost/php-mvc-framework/public/api/tasks?status=pending"
```

**Create a task:**
```bash
curl -X POST http://localhost/php-mvc-framework/public/api/tasks \
  -H "Content-Type: application/json" \
  -d '{"title": "New Task", "description": "Created via API"}'
```

**Update a task:**
```bash
curl -X PUT http://localhost/php-mvc-framework/public/api/tasks/1 \
  -H "Content-Type: application/json" \
  -d '{"title": "Updated Title", "is_completed": true}'
```

**Toggle completion:**
```bash
curl -X PATCH http://localhost/php-mvc-framework/public/api/tasks/1/toggle
```

**Delete a task:**
```bash
curl -X DELETE http://localhost/php-mvc-framework/public/api/tasks/1
```

### Using JavaScript (Frontend Example)

Here's how you would call the API from a JavaScript application:

```javascript
// Base URL of your API
const API_URL = 'http://localhost/php-mvc-framework/public/api';

// Get all tasks
async function getTasks() {
    const response = await fetch(`${API_URL}/tasks`);
    const data = await response.json();
    console.log(data);
    return data;
}

// Create a task
async function createTask(title, description = '') {
    const response = await fetch(`${API_URL}/tasks`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ title, description }),
    });
    return response.json();
}

// Update a task
async function updateTask(id, updates) {
    const response = await fetch(`${API_URL}/tasks/${id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(updates),
    });
    return response.json();
}

// Toggle task completion
async function toggleTask(id) {
    const response = await fetch(`${API_URL}/tasks/${id}/toggle`, {
        method: 'PATCH',
    });
    return response.json();
}

// Delete a task
async function deleteTask(id) {
    const response = await fetch(`${API_URL}/tasks/${id}`, {
        method: 'DELETE',
    });
    return response.json();
}

// Example usage
getTasks().then(data => console.log('Tasks:', data));

createTask('API Task', 'Created from JavaScript')
    .then(data => console.log('Created:', data));
```

---

## Summary

Congratulations! 🎉 You've built a complete Task Manager application with both a web interface and a REST API.

### What You Learned

| Phase | Topics Covered |
|-------|----------------|
| **Phase 1** | Models, Controllers, Views, Routes, Validation, Forms, CSRF |
| **Phase 2** | REST API, JSON responses, CORS, HTTP methods, Middleware |

### Project Structure Created

```
app/
├── Controllers/
│   ├── TaskController.php      # Web UI controller
│   └── TaskApiController.php   # API controller
├── Models/
│   └── Task.php                # Task model
├── Middleware/
│   └── CorsMiddleware.php      # CORS handling
└── Views/
    └── tasks/
        ├── index.php           # Task list
        ├── create.php          # Create form
        ├── edit.php            # Edit form
        └── show.php            # Task detail
```

### Key Takeaways

1. **Models** handle database operations
2. **Controllers** process requests and return responses
3. **Views** render HTML templates
4. **Routes** map URLs to controllers
5. **Middleware** runs before/after requests
6. **CORS** allows cross-origin API access

### Next Steps

- Add user authentication
- Create a React/Vue frontend using the API
- Add task categories or tags
- Implement task due dates
- Add task search functionality

Happy coding! 🚀
