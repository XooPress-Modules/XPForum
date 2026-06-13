<div class="xpforum-admin">
    <h1><?= $this->__('Manage Forums') ?></h1>

    <!-- Add/Edit Form -->
    <div class="xpforum-admin-card">
        <h2 id="form-title"><?= $this->__('Add New Forum') ?></h2>
        <form method="POST" action="/admin/forum/forum/save" class="xpforum-form">
            <input type="hidden" name="id" value="0" id="edit-id">
            
            <div class="xpforum-form-group">
                <label for="forum-category"><?= $this->__('Category') ?> *</label>
                <select id="forum-category" name="category_id" required class="xpforum-select">
                    <option value=""><?= $this->__('— Select Category —') ?></option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="xpforum-form-group">
                <label for="forum-parent"><?= $this->__('Parent Forum (optional, for sub-forums)') ?></label>
                <select id="forum-parent" name="parent_id" class="xpforum-select">
                    <option value=""><?= $this->__('— No parent (top-level) —') ?></option>
                    <?php foreach ($forumList as $fl): ?>
                        <option value="<?= (int)$fl['id'] ?>"><?= htmlspecialchars($fl['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="xpforum-form-group">
                <label for="forum-title"><?= $this->__('Title') ?> *</label>
                <input type="text" id="forum-title" name="title" required maxlength="255" class="xpforum-input">
            </div>
            
            <div class="xpforum-form-group">
                <label for="forum-desc"><?= $this->__('Description') ?></label>
                <textarea id="forum-desc" name="description" rows="3" class="xpforum-textarea"></textarea>
            </div>
            
            <div class="xpforum-form-group">
                <label for="forum-weight"><?= $this->__('Weight (sort order)') ?></label>
                <input type="number" id="forum-weight" name="weight" value="0" class="xpforum-input" style="width:100px">
            </div>
            
            <button type="submit" class="xpforum-btn xpforum-btn-primary"><?= $this->__('Save Forum') ?></button>
            <button type="button" class="xpforum-btn xpforum-btn-cancel" onclick="resetForm()" style="display:none" id="cancel-edit">
                <?= $this->__('Cancel') ?>
            </button>
        </form>
    </div>

    <!-- Forums List -->
    <div class="xpforum-admin-card">
        <h2><?= $this->__('Existing Forums') ?></h2>
        <?php if (empty($forums)): ?>
            <p><?= $this->__('No forums yet.') ?></p>
        <?php else: ?>
            <table class="xpforum-table">
                <thead>
                    <tr>
                        <th><?= $this->__('Title') ?></th>
                        <th><?= $this->__('Category') ?></th>
                        <th><?= $this->__('Parent') ?></th>
                        <th><?= $this->__('Weight') ?></th>
                        <th><?= $this->__('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($forums as $forum): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($forum['title']) ?></strong></td>
                            <td><?= htmlspecialchars($forum['category_title'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($forum['parent_title'] ?? '—') ?></td>
                            <td><?= (int)$forum['weight'] ?></td>
                            <td>
                                <button class="xpforum-btn xpforum-btn-sm xpforum-btn-edit" 
                                        onclick="editForum(<?= (int)$forum['id'] ?>, <?= (int)$forum['category_id'] ?>, <?= (int)($forum['parent_id'] ?: 0) ?>, '<?= htmlspecialchars(addslashes($forum['title'])) ?>', '<?= htmlspecialchars(addslashes($forum['description'] ?? '')) ?>', <?= (int)$forum['weight'] ?>)">
                                    <?= $this->__('Edit') ?>
                                </button>
                                <form method="POST" action="/admin/forum/forum/delete" style="display:inline"
                                      onsubmit="return confirm('<?= $this->__('Delete this forum and all its topics?') ?>')">
                                    <input type="hidden" name="id" value="<?= (int)$forum['id'] ?>">
                                    <button type="submit" class="xpforum-btn xpforum-btn-sm xpforum-btn-danger"><?= $this->__('Delete') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
function editForum(id, catId, parentId, title, desc, weight) {
    document.getElementById('edit-id').value = id;
    document.getElementById('forum-category').value = catId;
    document.getElementById('forum-parent').value = parentId || '';
    document.getElementById('forum-title').value = title;
    document.getElementById('forum-desc').value = desc;
    document.getElementById('forum-weight').value = weight;
    document.getElementById('cancel-edit').style.display = 'inline-block';
    document.getElementById('form-title').textContent = '<?= $this->__('Edit Forum') ?>';
    window.scrollTo(0, 0);
}

function resetForm() {
    document.getElementById('edit-id').value = 0;
    document.getElementById('forum-category').value = '';
    document.getElementById('forum-parent').value = '';
    document.getElementById('forum-title').value = '';
    document.getElementById('forum-desc').value = '';
    document.getElementById('forum-weight').value = 0;
    document.getElementById('cancel-edit').style.display = 'none';
    document.getElementById('form-title').textContent = '<?= $this->__('Add New Forum') ?>';
}
</script>