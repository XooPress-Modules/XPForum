<div class="xpforum-index">
    <h1 class="xpforum-page-title"><?= $this->__('Forum Index') ?></h1>

    <?php if (empty($categories)): ?>
        <div class="xpforum-empty">
            <p><?= $this->__('No forums have been created yet.') ?></p>
        </div>
    <?php else: ?>
        <?php foreach ($categories as $category): ?>
            <div class="xpforum-category">
                <div class="xpforum-category-header">
                    <h2 class="xpforum-category-title">
                        <a href="<?= htmlspecialchars("/forum/forum/{$category['id']}") ?>">
                            <?= htmlspecialchars($category['title']) ?>
                        </a>
                    </h2>
                    <?php if (!empty($category['description'])): ?>
                        <p class="xpforum-category-desc"><?= htmlspecialchars($category['description']) ?></p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($category['forums'])): ?>
                    <table class="xpforum-table">
                        <thead>
                            <tr>
                                <th class="xpforum-col-main"><?= $this->__('Forum') ?></th>
                                <th class="xpforum-col-topics"><?= $this->__('Topics') ?></th>
                                <th class="xpforum-col-posts"><?= $this->__('Posts') ?></th>
                                <th class="xpforum-col-lastpost"><?= $this->__('Last Post') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($category['forums'] as $forum): ?>
                                <tr>
                                    <td class="xpforum-forum-info">
                                        <div class="xpforum-forum-icon">
                                            <?php if (!empty($forum['subforums'])): ?>
                                                <span class="xpforum-icon xpforum-icon-subforum">&#128194;</span>
                                            <?php else: ?>
                                                <span class="xpforum-icon xpforum-icon-forum">&#128172;</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="xpforum-forum-details">
                                            <strong>
                                                <a href="<?= htmlspecialchars("/forum/forum/{$forum['id']}") ?>">
                                                    <?= htmlspecialchars($forum['title']) ?>
                                                </a>
                                            </strong>
                                            <?php if (!empty($forum['description'])): ?>
                                                <br><small><?= htmlspecialchars($forum['description']) ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($forum['subforums'])): ?>
                                                <br><small class="xpforum-subforums">
                                                    <?= $this->__('Sub-forums') ?>:
                                                    <?php foreach ($forum['subforums'] as $i => $sub): ?>
                                                        <?php if ($i > 0): ?>, <?php endif; ?>
                                                        <a href="<?= htmlspecialchars("/forum/forum/{$sub['id']}") ?>">
                                                            <?= htmlspecialchars($sub['title']) ?>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="xpforum-topic-count"><?= (int)$forum['topics_count'] ?></td>
                                    <td class="xpforum-post-count"><?= $forum['posts_count'] ?? '—' ?></td>
                                    <td class="xpforum-lastpost">
                                        <?php if (!empty($forum['last_post'])): ?>
                                            <small>
                                                <?= $this->__('by') ?>
                                                <strong><?= htmlspecialchars($forum['last_post']['username'] ?? '—') ?></strong>
                                                <br>
                                                <a href="<?= htmlspecialchars("/forum/topic/{$forum['last_post']['topic_id']}#post-{$forum['last_post']['id']}") ?>">
                                                    <?= date('M j, Y, g:i a', strtotime($forum['last_post']['created_at'])) ?>
                                                </a>
                                            </small>
                                        <?php else: ?>
                                            <small><?= $this->__('No posts') ?></small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
.xpforum-index {
    max-width: 100%;
    overflow-x: auto;
}
.xpforum-page-title {
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #ddd;
}
.xpforum-category {
    margin-bottom: 25px;
}
.xpforum-category-header {
    background: #f0f0f0;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-bottom: none;
    border-radius: 4px 4px 0 0;
}
.xpforum-category-title {
    margin: 0;
    font-size: 1.2em;
}
.xpforum-category-title a {
    text-decoration: none;
    color: #333;
}
.xpforum-category-desc {
    margin: 5px 0 0;
    color: #666;
    font-size: 0.9em;
}
.xpforum-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #ddd;
}
.xpforum-table th {
    background: #f8f8f8;
    padding: 8px 12px;
    text-align: left;
    border-bottom: 2px solid #ddd;
    font-size: 0.85em;
    text-transform: uppercase;
    color: #666;
}
.xpforum-table td {
    padding: 10px 12px;
    border-bottom: 1px solid #eee;
    vertical-align: top;
}
.xpforum-forum-info {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}
.xpforum-forum-icon {
    font-size: 1.5em;
    min-width: 30px;
}
.xpforum-forum-details strong a {
    text-decoration: none;
    color: #0073aa;
}
.xpforum-forum-details strong a:hover {
    text-decoration: underline;
}
.xpforum-topic-count,
.xpforum-post-count {
    text-align: center;
    white-space: nowrap;
    width: 60px;
}
.xpforum-lastpost {
    width: 180px;
    font-size: 0.85em;
}
.xpforum-lastpost a {
    color: #0073aa;
}
.xpforum-subforums a {
    color: #0073aa;
    font-size: 0.9em;
}
.xpforum-empty {
    padding: 40px;
    text-align: center;
    color: #888;
}
</style>