<?php // modules/XPForum/views/forum/create_topic.php ?>
<h1><?= htmlspecialchars($title) ?></h1>

<form method="post" action="/forum/create-topic">
    <input type="hidden" name="forum_id" value="<?= $forum['id'] ?>">
    
    <div>
        <label>Topic Title</label>
        <input type="text" name="title" required>
    </div>
    
    <div>
        <label>Message</label>
        <textarea name="content" rows="10" required></textarea>
    </div>
    
    <button type="submit">Create Topic</button>
</form>