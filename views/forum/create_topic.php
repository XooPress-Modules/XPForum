<div class="xpforum-create-topic">
    <nav class="xpforum-breadcrumb">
        <a href="/forum"><?= $this->__('Forum Index') ?></a>
        &raquo; <a href="<?= htmlspecialchars("/forum/forum/{$forum['id']}") ?>"><?= htmlspecialchars($forum['title']) ?></a>
        &raquo; <span><?= $this->__('Create Topic') ?></span>
    </nav>

    <h1><?= $this->__('Create New Topic') ?></h1>
    <p class="xpforum-create-info"><?= $this->__('Forum') ?>: <strong><?= htmlspecialchars($forum['title']) ?></strong></p>

    <form method="POST" action="/forum/create-topic" class="xpforum-form">
        <input type="hidden" name="forum_id" value="<?= (int)$forum['id'] ?>">

        <div class="xpforum-form-group">
            <label for="topic-title"><?= $this->__('Title') ?></label>
            <input type="text" id="topic-title" name="title" required maxlength="255"
                   placeholder="<?= $this->__('Enter your topic title...') ?>"
                   class="xpforum-input">
        </div>

        <div class="xpforum-form-group">
            <label for="topic-content"><?= $this->__('Content') ?></label>
            <textarea id="topic-content" name="content" rows="12" required
                      placeholder="<?= $this->__('Write your post content...') ?>"
                      class="xpforum-textarea"></textarea>
        </div>

        <div class="xpforum-form-actions">
            <button type="submit" class="xpforum-btn xpforum-btn-primary">
                <?= $this->__('Create Topic') ?>
            </button>
            <a href="<?= htmlspecialchars("/forum/forum/{$forum['id']}") ?>" class="xpforum-btn xpforum-btn-cancel">
                <?= $this->__('Cancel') ?>
            </a>
        </div>
    </form>
</div>

<style>
.xpforum-create-topic {
    max-width: 800px;
    margin: 0 auto;
}
.xpforum-create-topic h1 {
    margin-bottom: 5px;
}
.xpforum-create-info {
    color: #888;
    margin-bottom: 20px;
}
.xpforum-form {
    background: #f8f8f8;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 4px;
}
.xpforum-form-group {
    margin-bottom: 15px;
}
.xpforum-form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
}
.xpforum-input {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1em;
    font-family: inherit;
    box-sizing: border-box;
}
.xpforum-textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-family: inherit;
    font-size: 1em;
    line-height: 1.5;
    box-sizing: border-box;
}
.xpforum-form-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}
.xpforum-btn {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.9em;
    cursor: pointer;
    border: none;
}
.xpforum-btn-primary {
    background: #0073aa;
    color: #fff;
}
.xpforum-btn-primary:hover {
    background: #005a87;
}
.xpforum-btn-cancel {
    background: #f0f0f0;
    color: #666;
    border: 1px solid #ddd;
}
.xpforum-btn-cancel:hover {
    background: #e0e0e0;
}
</style>