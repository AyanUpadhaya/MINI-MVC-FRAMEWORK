<section class="page-header">
    <h1>Contact Us</h1>
</section>

<section class="content">
    <form action="<?= \Core\View::url('/contact') ?>" method="POST" class="contact-form">
        <?= \Core\View::csrf() ?>
        
        <div class="form-group">
            <label for="name">Name</label>
            <input 
                type="text" 
                id="name" 
                name="name" 
                value="<?= \Core\View::old('name') ?>"
                class="<?= \Core\View::hasError('name') ? 'error' : '' ?>"
            >
            <?php if ($error = \Core\View::error('name')): ?>
                <span class="error-message"><?= $error ?></span>
            <?php endif; ?>
        </div>
        
        <div class="form-group">
            <label for="email">Email</label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                value="<?= \Core\View::old('email') ?>"
                class="<?= \Core\View::hasError('email') ? 'error' : '' ?>"
            >
            <?php if ($error = \Core\View::error('email')): ?>
                <span class="error-message"><?= $error ?></span>
            <?php endif; ?>
        </div>
        
        <div class="form-group">
            <label for="message">Message</label>
            <textarea 
                id="message" 
                name="message" 
                rows="5"
                class="<?= \Core\View::hasError('message') ? 'error' : '' ?>"
            ><?= \Core\View::old('message') ?></textarea>
            <?php if ($error = \Core\View::error('message')): ?>
                <span class="error-message"><?= $error ?></span>
            <?php endif; ?>
        </div>
        
        <button type="submit" class="btn btn-primary">Send Message</button>
    </form>
</section>
