<div class="xpforum-forum-view">
    <nav class="xpforum-breadcrumb">
        <a href="/forum"><?= $this->__('Forum Index') ?></a>
        &raquo; <span><?= htmlspecialchars($forum['title']) ?></span>
    </nav>

    <div class="xpforum-forum-header">
        <h1><?= htmlspecialchars($forum['title']) ?></h1>
        <?php if (!empty($forum['description'])): ?>
            <p class="xpforum-forum-desc"><?= htmlspecialchars($forum['description']) ?></p>
        <?php endif; ?>

        <div class="xpforum-forum-actions">
            <?php if ($user && ($caps['create_topic'] ?? false)): ?>
                <a href="<?= htmlspecialchars("/forum/create-topic/{$forum['id']}") ?>" class="xpforum-btn xpforum-btn-primary">
                    + <?= $this->__('New Topic') ?>
                </a>
            <?php elseif ($user === null): ?>
                <a href="/login?redirect=<?= urlencode("/forum/create-topic/{$forum['id']}") ?>" class="xpforum-btn xpforum-btn-primary">
                    + <?= $this->__('New Topic') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($forum['subforums'])): ?>
        <div class="xpforum-subforum-list">
            <h3><?= $this->__('Sub-forums') ?></h3>
            <table class="xpforum-table">
                <tbody>
                    <?php foreach ($forum['subforums'] as $sub): ?>
                        <tr>
                            <td>
                                <strong><a href="<?= htmlspecialchars("/forum/forum/{$sub['id']}") ?>"><?= htmlspecialchars($sub['title']) ?></a></strong>
                                <?php if (!empty($sub['description'])): ?><br><small><?= htmlspecialchars($sub['description']) ?></small><?php endif; ?>
                            </td>
                            <td class="xpforum-topic-count"><?= $sub['topics_count'] ?? 0 ?> <?= $this->__('topics') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if (empty($topics)): ?>
        <div class="xpforum-empty">
            <p><?= $this->__('No topics have been created in this forum yet.') ?></p>
            <?php if ($user && ($caps['create_topic'] ?? false)): ?>
                <a href="<?= htmlspecialchars("/forum/create-topic/{$forum['id']}") ?>" class="xpforum-btn xpforum-btn-primary">
                    <?= $this->__('Create the first topic') ?>
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <table class="xpforum-table xpforum-topic-table">
            <thead>
                <tr>
                    <th class="xpforum-col-main"><?= $this->__('Topic') ?></th>
                    <th class="xpforum-col-views"><?= $this->__('Views') ?></th>
                    <th class="xpforum-col-replies"><?= $this->__('Replies') ?></th>
                    <th class="xpforum-col-lastpost"><?= $this->__('Last Post') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topics as $topic): ?>
                    <tr class="<?= $topic['is_sticky'] ? 'xpforum-sticky' : '' ?> <?= ($topic['is_unread'] ?? false) ? 'xpforum-unread' : '' ?>">
                        <td>
                            <div class="xpforum-topic-info">
                                <?php if ($topic['is_sticky']): ?>
                                    <span class="xpforum-badge xpforum-badge-sticky" title="<?= $this->__('Sticky') ?>">&#128204;</span>
                                <?php endif; ?>
                                <?php if ($topic['is_locked']): ?>
                                    <span class="xpforum-badge xpforum-badge-locked" title="<?= $this->__('Locked') ?>">&#128274;</span>
                                <?php endif; ?>
                                <?php if ($topic['is_unread'] ?? false): ?>
                                    <span class="xpforum-badge xpforum-badge-new" title="<?= $this->__('New posts') ?>">&#9679;</span>
                                <?php endif; ?>
                                <strong>
                                    <a href="<?= htmlspecialchars("/forum/topic/{$topic['id']}") ?>">
                                        <?= htmlspecialchars($topic['title']) ?>
                                    </a>
                                </strong>
                                <br>
                                <small class="xpforum-topic-starter">
                                    <?= $this->__('by') ?> <strong><?= htmlspecialchars($topic['username'] ?? '—') ?></strong>
                                    &middot; <?= date('M j, Y', strtotime($topic['created_at'])) ?>
                                </small>
                            </div>
                        </td>
                        <td class="xpforum-views-count"><?= (int)$topic['views'] ?></td>
                        <td class="xpforum-replies-count"><?= (int)$topic['reply_count'] ?></td>
                        <td class="xpforum-lastpost">
                            <?php if (!empty($topic['last_post'])): ?>
                                <small>
                                    <?= $this->__('by') ?> <?= htmlspecialchars($topic['last_post']['username'] ?? '—') ?>
                                    <br>
                                    <?= date('M j, Y, g:i a', strtotime($topic['last_post']['created_at'])) ?>
                                </small>
                            <?php else: ?>
                                <small><?= $this->__('No replies') ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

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
</div>

<style>
.xpforum-forum-view {
    max-width: 100%;
}
.xpforum-breadcrumb {
    padding: 8px 0;
    margin-bottom: 15px;
    font-size: 0.9em;
    color: #666;
}
.xpforum-breadcrumb a {
    color: #0073aa;
    text-decoration: none;
}
.xpforum-breadcrumb a:hover {
    text-decoration: underline;
}
.xpforum-forum-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ddd;
}
.xpforum-forum-header h1 {
    margin: 0;
    font-size: 1.5em;
}
.xpforum-forum-desc {
    margin: 5px 0 0;
    color: #666;
}
.xpforum-forum-actions {
    flex-shrink: 0;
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
.xpforum-topic-table .xpforum-sticky {
    background: #f8fff8;
}
.xpforum-topic-table .xpforum-unread td:first-child {
    font-weight: bold;
}
.xpforum-topic-info strong a {
    color: #0073aa;
    text-decoration: none;
}
.xpforum-topic-info strong a:hover {
    text-decoration: underline;
}
.xpforum-topic-starter {
    color: #888;
}
.xpforum-views-count,
.xpforum-replies-count {
    text-align: center;
    white-space: nowrap;
    width: 60px;
}
.xpforum-badge {
    margin-right: 3px;
    font-size: 1.1em;
}
.xpforum-badge-new {
    color: #ff6b6b;
}
.xpforum-pagination {
    display: flex;
    gap: 5px;
    padding: 15px 0;
    justify-content: center;
}
.xpforum-page {
    display: inline-block;
    padding: 5px 10px;
    border: 1px solid #ddd;
    border-radius: 3px;
    text-decoration: none;
    color: #0073aa;
}
.xpforum-page.current {
    background: #0073aa;
    color: #fff;
    border-color: #0073aa;
}
.xpforum-subforum-list {
    margin-bottom: 20px;
}
.xpforum-empty {
    padding: 40px;
    text-align: center;
    color: #888;
}
</style>