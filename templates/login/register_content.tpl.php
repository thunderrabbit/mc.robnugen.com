<div class="form-container">
    <h2 style="margin-top: 0;">Create Account</h2>
    <form action="" method="POST">
        <div class="form-row">
            <label for="username">Username:</label>
            <input type="text" name="username" id="username" required>
        </div>

        <div class="form-row">
            <label for="password">Password:</label>
            <input type="password" data-send-as-hex name="pass" id="password" required minlength="<?= \Auth\PasswordPolicy::MIN_CHARACTERS ?>" autocomplete="new-password">
            <small>At least <?= \Auth\PasswordPolicy::MIN_CHARACTERS ?> characters. Several unrelated words work well.</small>
        </div>

        <div class="form-row">
            <input type="submit" value="Create Account">
        </div>
    </form>

    <p style="margin-top: 20px; color: #7f8c8d;">
        Already have an account? <a href="/login/" style="color: #3498db;">Log in</a>
    </p>
</div>
<script src="/js/send-as-hex.js" defer></script>
