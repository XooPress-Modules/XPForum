<div class="xpforum-admin">
    <h1><?= $this->__('Manage Categories') ?></h1>

    <!-- Add/Edit Form -->
    <div class="xpforum-admin-card">
        <h2><?= $this->__('Add/Edit Category') ?></h2>
        <form method="POST" action="/admin/forum/category/save" class="xpforum-form">
            <input type="hidden" name="id" value="0" id="edit-id">
            
            <div class="xpforum-form-group">
                <label for="cat-title"><?= $this->__('Title') ?> *</label>
                <input type="text" id="cat-title" name="title" required maxlength="255" class="xpforum-input">
            </div>
            
            <div class="xpforum-form-group">
                <label for="cat-desc"><?= $this->__('Description') ?></label>
                <textarea id="cat-desc" name="description" rows="3" class="xpforum-textarea"></textarea>
            </div>
            
            <div class="xpforum-form-group">
                <label for="cat-weight"><?= $this->__('Weight (sort order)') ?></label>
                <input type="number" id="cat-weight" name="weight" value="0" class="xpforum-input" style="width:100px">
            </div>
            
            <button type="submit" class="xpforum-btn xpforum-btn-primary"><?= $this->__('Save Category') ?></button>
            <button type="button" class="xpforum-btn xpforum-btn-cancel" onclick="resetForm()" style="display:none" id="cancel-edit">
                <?= $this->__('Cancel') ?>
            </button>
        </form>
    </div>

    <!-- Categories List -->
    <div class="xpforum-admin-card">
        <h2><?= $this->__('Existing Categories') ?></h2>
        <?php if (empty($categories)): ?>
            <p><?= $this->__('No categories yet.') ?></p>
        <?php else: ?>
            <table class="xpforum-table">
                <thead>
                    <tr>
                        <th><?= $this->__('Title') ?></th>
                        <th><?= $this->__('Description') ?></th>
                        <th><?= $this->__('Weight') ?></th>
                        <th><?= $this->__('Forums') ?></th>
                        <th><?= $this->__('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($cat['title']) ?></strong></td>
                            <td><small><?= htmlspecialchars($cat['description'] ?? '') ?></small></td>
                            <td><?= (int)$cat['weight'] ?></td>
                            <td><?= (int)$cat['forum_count'] ?></td>
                            <td>
                                <button class="xpforum-btn xpforum-btn-sm xpforum-btn-edit" 
                                        onclick="editCategory(<?= (int)$cat['id'] ?>, '<?= htmlspecialchars(addslashes($cat['title'])) ?>', '<?= htmlspecialchars(addslashes($cat['description'] ?? '')) ?>', <?= (int)$cat['weight'] ?>)">
                                    <?= $this->__('Edit') ?>
                                </button>
                                <form method="POST" action="/admin/forum/category/delete" style="display:inline"
                                      onsubmit="return confirm('<?= $this->__('Delete this category and all its forums?') ?>')">
                                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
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
function editCategory(id, title, desc, weight) {
    document.getElementById('edit-id').value = id;
    document.getElementById('cat-title').value = title;
    document.getElementById('cat-desc').value = desc;
    document.getElementById('cat-weight').value = weight;
    document.getElementById('cancel-edit').style.display = 'inline-block';
    window.scrollTo(0, 0);
}

function resetForm() {
    document.getElementById('edit-id').value = 0;
    document.getElementById('cat-title').value = '';
    document.getElementById('cat-desc').value = '';
    document.getElementById('cat-weight').value = 0;
    document.getElementById('cancel-edit').style.display = 'none';
}
</script>

<style>
.xpforum-admin-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 20px;
}
.xpforum-admin-card h2 {
    margin-top: 0;
    font-size: 1.2em;
    border-bottom: 1px solid #eee;
    padding-bottom: 10px;
    margin-bottom: 15px;
}
</style>