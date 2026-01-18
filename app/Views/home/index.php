<section class="hero">
    <h1><?= \Core\View::e($message) ?></h1>
    <p>A lightweight, modern PHP MVC framework designed as a reusable starter template.</p>
</section>

<section class="features">
    <h2>Features</h2>
    <div class="feature-grid">
        <div class="feature-card">
            <h3>🛣️ Routing</h3>
            <p>Powerful routing with parameters, groups, and middleware support.</p>
        </div>
        <div class="feature-card">
            <h3>🎮 Controllers</h3>
            <p>Base controller with view rendering, JSON responses, and validation.</p>
        </div>
        <div class="feature-card">
            <h3>📦 Models</h3>
            <p>Simple ORM with CRUD operations and query builder.</p>
        </div>
        <div class="feature-card">
            <h3>👁️ Views</h3>
            <p>PHP templates with layouts, partials, and helper functions.</p>
        </div>
        <div class="feature-card">
            <h3>🔒 Security</h3>
            <p>Built-in CSRF protection, input sanitization, and validation.</p>
        </div>
        <div class="feature-card">
            <h3>💾 Database</h3>
            <p>PDO wrapper with prepared statements and transaction support.</p>
        </div>
    </div>
</section>

<section class="getting-started">
    <h2>Getting Started</h2>
    <pre><code># Install dependencies
composer install

# Configure environment
cp .env.example .env

# Start developing!</code></pre>
</section>
