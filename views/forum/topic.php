<div class="xpforum-topic-view">
    <nav class="xpforum-breadcrumb">
        <a href="/forum"><?= $this->__('Forum Index') ?></a>
        &raquo; <a href="<?= htmlspecialchars("/forum/forum/{$forum['id']}") ?>"><?= htmlspecialchars($forum['title']) ?></a>
        &raquo; <span><?= htmlspecialchars($topic['title']) ?></span>
    </nav>

    <div class="xpforum-topic-header">
        <h1><?= htmlspecialchars($topic['title']) ?></h1>
        <div class="xpforum-topic-meta">
            <small>
                <?= $this->__('Started by') ?> <strong><?= htmlspecialchars($topic['username'] ?? '—') ?></strong>
                &middot; <?= date('M j, Y, g:i a', strtotime($topic['created_at'])) ?>
                &middot; <?= (int)$topic['views'] ?> <?= $this->__('views') ?>
                &middot; <?= (int)$topic['replies'] ?> <?= $this->__('replies') ?>
            </small>
        </div>

        <?php if ($user): ?>
            <div class="xpforum-topic-actions">
                <?php if ($caps['pin_topic'] ?? false): ?>
                    <form method="POST" action="<?= htmlspecialchars("/forum/topic/{$topic['id']}/pin") ?>" style="display:inline">
                        <button type="submit" class="xpforum-btn xpforum-btn-sm">
                            <?= $topic['is_sticky'] ? $this->__('Unpin') : $this->__('Pin') ?>
                        </button>
                    </form>
                <?php endif; ?>
                <?php if ($caps['lock_topic'] ?? false): ?>
                    <form method="POST" action="<?= htmlspecialchars("/forum/topic/{$topic['id']}/lock") ?>" style="display:inline">
                        <button type="submit" class="xpforum-btn xpforum-btn-sm">
                            <?= $topic['is_locked'] ? $this->__('Unlock') : $this->__('Lock') ?>
                        </button>
                    </form>
                <?php endif; ?>
                <?php if ($caps['delete_topic'] ?? false): ?>
                    <form method="POST" action="<?= htmlspecialchars("/forum/topic/{$topic['id']}/delete") ?>" style="display:inline" 
                          onsubmit="return confirm('<?= $this->__('Delete this entire topic? This cannot be undone.') ?>')">
                        <button type="submit" class="xpforum-btn xpforum-btn-sm xpforum-btn-danger">
                            <?= $this->__('Delete Topic') ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($topic['is_locked']): ?>
        <div class="xpforum-notice xpforum-notice-warning">
            &#128274; <?= $this->__('This topic has been locked. No new replies can be posted.') ?>
        </div>
    <?php endif; ?>

    <?php if (empty($posts)): ?>
        <div class="xpforum-empty">
            <p><?= $this->__('No posts in this topic.') ?></p>
        </div>
    <?php else: ?>
        <div class="xpforum-posts">
            <?php foreach ($posts as $post): ?>
                <div class="xpforum-post" id="post-<?= (int)$post['id'] ?>">
                    <div class="xpforum-post-author">
                        <div class="xpforum-author-name">
                            <strong><?= htmlspecialchars($post['username'] ?? '—') ?></strong>
                        </div>
                        <?php if (!empty($post['forumRole']) && $post['forumRole'] !== 'Member'): ?>
                            <div class="xpforum-author-role xpforum-role-badge">
                                <?= htmlspecialchars($post['forumRole']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($post['titles'])): ?>
                            <div class="xpforum-author-titles">
                                <?php foreach ($post['titles'] as $title): ?>
                                    <span class="xpforum-title-badge <?= htmlspecialchars($title['css_class'] ?? '') ?>">
                                        <?= htmlspecialchars($title['title']) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="xpforum-author-stats">
                            <small><?= $this->__('Posts') ?>: <?= $postCounts[$post['user_id']] ?? '—' ?></small>
                        </div>
                    </div>
                    <div class="xpforum-post-content">
                        <div class="xpforum-post-header">
                            <a href="#post-<?= (int)$post['id'] ?>" class="xpforum-post-number">#<?= (int)$post['id'] ?></a>
                            <span class="xpforum-post-date"><?= date('M j, Y, g:i a', strtotime($post['created_at'])) ?></span>
                            <?php if ($post['created_at'] !== $post['updated_at']): ?>
                                <span class="xpforum-post-edited">(<?= $this->__('edited') ?>)</span>
                            <?php endif; ?>
                        </div>
                        <div class="xpforum-post-body">
                            <?= nl2br(htmlspecialchars($post['content'])) ?>
                        </div>
                        <?php if ($user): ?>
                            <div class="xpforum-post-footer">
                                <?php 
                                $canEdit = ($caps['edit_any_post'] ?? false) || 
                                           ((int)$post['user_id'] === (int)$user['id'] && ($caps['edit_own_post'] ?? false));
                                $canDelete = ($caps['delete_any_post'] ?? false) || 
                                             ((int)$post['user_id'] === (int)$user['id'] && ($caps['delete_own_post'] ?? false));
                                ?>
                                <?php if ($canEdit): ?>
                                    <button class="xpforum-btn xpforum-btn-xs xpforum-btn-edit" 
                                            onclick="editPost(<?= (int)$post['id'] ?>)">
                                        <?= $this->__('Edit') ?>
                                    </button>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="POST" action="<?= htmlspecialchars("/forum/post/{$post['id']}/delete") ?>" style="display:inline"
                                          onsubmit="return confirm('<?= $this->__('Delete this post?') ?>')">
                                        <button type="submit" class="xpforum-btn xpforum-btn-xs xpforum-btn-danger">
                                            <?= $this->__('Delete') ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="xpforum-pagination">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="xpforum-page current"><?= $p ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $p ?>" class="xpforum-page"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($user && !$topic['is_locked'] && ($caps['reply_topic'] ?? false)): ?>
        <div class="xpforum-reply-form">
            <h3><?= $this->__('Post a Reply') ?></h3>
            <form method="POST" action="<?= htmlspecialchars("/forum/topic/{$topic['id']}/post") ?>">
                <div class="xpforum-form-group">
                    <textarea name="content" rows="8" required 
                              placeholder="<?= $this->__('Write your reply...') ?>"
                              class="xpforum-textarea"></textarea>
                </div>
                <button type="submit" class="xpforum-btn xpforum-btn-primary">
                    <?= $this->__('Submit Reply') ?>
                </button>
            </form>
        </div>
    <?php elseif ($topic['is_locked']): ?>
        <div class="xpforum-notice xpforum-notice-info">
            <?= $this->__('This topic is locked.') ?>
        </div>
    <?php elseif ($user === null): ?>
        <div class="xpforum-notice xpforum-notice-info">
            <a href="/login?redirect=<?= urlencode("/forum/topic/{$topic['id']}") ?>">
                <?= $this->__('Log in') ?>
            </a> <?= $this->__('to post a reply.') ?>
        </div>
    <?php endif; ?>
</div>

<script>
function editPost(postId) {
    const postBody = document.querySelector(`#post-${postId} .xpforum-post-body`);
    if (!postBody) return;
    
    const currentContent = postBody.innerText;
    const textarea = document.createElement('textarea');
    textarea.className = 'xpforum-textarea';
    textarea.rows = 6;
    textarea.value = currentContent;
    
    const saveBtn = document.createElement('button');
    saveBtn.className = 'xpforum-btn xpforum-btn-primary xpforum-btn-sm';
    saveBtn.textContent = '<?= $this->__('Save') ?>';
    
    const cancelBtn = document.createElement('button');
    cancelBtn.className = 'xpforum-btn xpforum-btn-sm';
    cancelBtn.textContent = '<?= $this->__('Cancel') ?>';
    cancelBtn.style.marginLeft = '5px';
    cancelBtn.onclick = () => {
        editDiv.innerHTML = '';
        editDiv.appendChild(originalContent);
    };
    
    const editDiv = document.createElement('div');
    editDiv.className = 'xpforum-edit-form';
    const originalContent = postBody.cloneNode(true);
    postBody.innerHTML = '';
    postBody.appendChild(textarea);
    postBody.appendChild(saveBtn);
    postBody.appendChild(cancelBtn);
    
    saveBtn.onclick = async () => {
        const content = textarea.value.trim();
        if (!content) return;
        
        const formData = new FormData();
        formData.append('content', content);
        
        try {
            const response = await fetch(`/forum/post/${postId}/edit`, {
                method: 'POST',
                body: formData,
            });
            const result = await response.json();
            if (result.success) {
                postBody.innerHTML = '<div class="xpforum-post-body">' + nl2br(escapeHtml(content)) + '</div>';
            } else {
                alert(result.error || '<?= $this->__('Error saving post.') ?>');
            }
        } catch (e) {
            alert('<?= $this->__('Network error.') ?>');
        }
    };
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function nl2br(text) {
    return text.replace(/\n/g, '<br>');
}
</script>

<style>
.xpforum-topic-view {
    max-width: 100%;
}
.xpforum-topic-header {
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ddd;
}
.xpforum-topic-header h1 {
    margin: 0 0 5px;
    font-size: 1.5em;
}
.xpforum-topic-meta {
    color: #888;
}
.xpforum-topic-actions {
    margin-top: 10px;
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}
.xpforum-post {
    display: flex;
    border: 1px solid #ddd;
    margin-bottom: 15px;
    border-radius: 4px;
    overflow: hidden;
}
.xpforum-post-author {
    width: 180px;
    min-width: 180px;
    background: #f8f8f8;
    padding: 15px;
    text-align: center;
    border-right: 1px solid #ddd;
}
.xpforum-author-role {
    margin-top: 8px;
}
.xpforum-role-badge {
    display: inline-block;
    background: #e8f0fe;
    color: #1967d2;
    padding: 2px 8px;
    border-radius: 3px;
    font-size: 0.8em;
    font-weight: bold;
}
.xpforum-title-badge {
    display: inline-block;
    padding: 2px 8px;
    margin: 3px 2px;
    border-radius: 3px;
    font-size: 0.75em;
    font-weight: bold;
}
.xpforum-badge-team {
    background: #1b5e20;
    color: #fff;
}
.xpforum-badge-developer {
    background: #0d47a1;
    color: #fff;
}
.xpforum-badge-module-dev {
    background: #4a148c;
    color: #fff;
}
.xpforum-badge-contributor {
    background: #e65100;
    color: #fff;
}
.xpforum-badge-supporter {
    background: #33691e;
    color: #fff;
}
.xpforum-badge-vip {
    background: #f57f17;
    color: #fff;
}
.xpforum-author-stats {
    margin-top: 10px;
    color: #888;
    font-size: 0.85em;
}
.xpforum-post-content {
    flex: 1;
    padding: 15px;
}
.xpforum-post-header {
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px solid #eee;
    color: #888;
    font-size: 0.85em;
}
.xpforum-post-number {
    color: #0073aa;
    text-decoration: none;
}
.xpforum-post-body {
    line-height: 1.6;
    word-wrap: break-word;
}
.xpforum-post-footer {
    margin-top: 15px;
    padding-top: 10px;
    border-top: 1px solid #eee;
    display: flex;
    gap: 5px;
}
.xpforum-btn-xs {
    padding: 3px 8px;
    font-size: 0.8em;
}
.xpforum-btn-sm {
    padding: 5px 12px;
    font-size: 0.85em;
}
.xpforum-btn-danger {
    background: #dc3545;
    color: #fff;
}
.xpforum-btn-danger:hover {
    background: #c82333;
}
.xpforum-notice {
    padding: 12px 15px;
    border-radius: 4px;
    margin-bottom: 15px;
    font-size: 0.9em;
}
.xpforum-notice-warning {
    background: #fff3cd;
    border: 1px solid #ffc107;
    color: #856404;
}
.xpforum-notice-info {
    background: #d1ecf1;
    border: 1px solid #17a2b8;
    color: #0c5460;
}
.xpforum-reply-form {
    margin-top: 25px;
    padding: 20px;
    background: #f8f8f8;
    border: 1px solid #ddd;
    border-radius: 4px;
}
.xpforum-form-group {
    margin-bottom: 12px;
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
.xpforum-edit-form {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
</style>