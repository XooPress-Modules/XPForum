<div class="xpforum-error">
    <h1><?= htmlspecialchars($title ?? 'Error') ?></h1>
    <p class="xpforum-error-message"><?= htmlspecialchars($message ?? 'An error occurred.') ?></p>
    <p><a href="/forum" class="xpforum-btn xpforum-btn-primary"><?= $this->__('Return to Forum Index') ?></a></p>
</div>

<style>
.xpforum-error {
    text-align: center;
    padding: 60px 20px;
}
.xpforum-error h1 {
    font-size: 2.5em;
    color: #dc3545;
    margin-bottom: 20px;
}
.xpforum-error-message {
    font-size: 1.2em;
    color: #666;
    margin-bottom: 30px;
}
</style>