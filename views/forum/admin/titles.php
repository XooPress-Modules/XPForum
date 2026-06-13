<div class="xpforum-admin">
    <h1><?= $this->__('Manage Titles & Badges') ?></h1>

    <!-- Add/Edit Title Definition -->
    <div class="xpforum-admin-card">
        <h2 id="form-title"><?= $this->__('Add/Edit Title Definition') ?></h2>
        <form method="POST" action="/admin/forum/titles/save" class="xpforum-form">
            <input type="hidden" name="id" value="0" id="edit-id">
            
            <div class="xpforum-form-row xpforum-two-cols">
                <div class="xpforum-form-group">
                    <label for="title-name"><?= $this->__('Title Text') ?> *</label>
                    <input type="text" id="title-name" name="title" required maxlength="128" class="xpforum-input">
                </div>
                <div class="xpforum-form-group">
                    <label for="title-group"><?= $this->__('Group') ?></label>
                    <input type="text" id="title-group" name="group_name" value="general" class="xpforum-input" list="group-list">
                    <datalist id="group-list">
                        <option value="team">
                        <option value="development">
                        <option value="general">
                        <option value="custom">
                    </datalist>
                </div>
            </div>
            
            <div class="xpforum-form-row xpforum-two-cols">
                <div class="xpforum-form-group">
                    <label for="title-css"><?= $this->__('CSS Class (optional)') ?></label>
                    <input type="text" id="title-css" name="css_class" class="xpforum-input" placeholder="e.g. xp-badge-team">
                </div>
                <div class="xpforum-form-group">
                    <label for="title-weight"><?= $this->__('Sort Weight') ?></label>
                    <input type="number" id="title-weight" name="weight" value="0" class="xpforum-input" style="width:100px">
                </div>
            </div>
            
            <div class="xpforum-form-group">
                <label>
                    <input type="checkbox" name="is_default" value="1">
                    <?= $this->__('Default title (assigned to all new users)') ?>
                </label>
            </div>
            
            <button type="submit" class="xpforum-btn xpforum-btn-primary"><?= $this->__('Save Title') ?></button>
            <button type="button" class="xpforum-btn xpforum-btn-cancel" onclick="resetForm()" style="display:none" id="cancel-edit">
                <?= $this->__('Cancel') ?>
            </button>
        </form>
    </div>

    <!-- Existing Title Definitions -->
    <div class="xpforum-admin-card">
        <h2><?= $this->__('Title Definitions') ?></h2>
        <?php if (empty($titleDefs)): ?>
            <p><?= $this->__('No title definitions yet.') ?></p>
        <?php else: ?>
            <table class="xpforum-table">
                <thead>
                    <tr>
                        <th><?= $this->__('Title') ?></th>
                        <th><?= $this->__('Group') ?></th>
                        <th><?= $this->__('CSS Class') ?></th>
                        <th><?= $this->__('Default') ?></th>
                        <th><?= $this->__('Weight') ?></th>
                        <th><?= $this->__('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($titleDefs as $td): ?>
                        <tr>
                            <td>
                                <span class="xpforum-title-badge-preview <?= htmlspecialchars($td['css_class'] ?? '') ?>">
                                    <?= htmlspecialchars($td['title']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($td['group_name']) ?></td>
                            <td><code><?= htmlspecialchars($td['css_class'] ?? '—') ?></code></td>
                            <td><?= $td['is_default'] ? '&#10003;' : '' ?></td>
                            <td><?= (int)$td['weight'] ?></td>
                            <td>
                                <button class="xpforum-btn xpforum-btn-sm xpforum-btn-edit" 
                                        onclick="editTitle(<?= (int)$td['id'] ?>, '<?= htmlspecialchars(addslashes($td['title'])) ?>', '<?= htmlspecialchars(addslashes($td['group_name'])) ?>', '<?= htmlspecialchars(addslashes($td['css_class'] ?? '')) ?>', <?= (int)$td['weight'] ?>, <?= $td['is_default'] ? 'true' : 'false' ?>)">
                                    <?= $this->__('Edit') ?>
                                </button>
                                <form method="POST" action="/admin/forum/titles/delete" style="display:inline"
                                      onsubmit="return confirm('<?= $this->__('Delete this title definition? User assignments will also be removed.') ?>')">
                                    <input type="hidden" name="id" value="<?= (int)$td['id'] ?>">
                                    <button type="submit" class="xpforum-btn xpforum-btn-sm xpforum-btn-danger"><?= $this->__('Delete') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Assign Title to User -->
    <div class="xpforum-admin-card">
        <h2><?= $this->__('Assign Title to User') ?></h2>
        <form method="POST" action="/admin/forum/titles/assign" class="xpforum-form xpforum-form-inline">
            <div class="xpforum-form-row">
                <div class="xpforum-form-group">
                    <label for="assign-user"><?= $this->__('User') ?></label>
                    <select id="assign-user" name="user_id" required class="xpforum-select">
                        <option value=""><?= $this->__('— Select User —') ?></option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="xpforum-form-group">
                    <label for="assign-title"><?= $this->__('Title') ?></label>
                    <select id="assign-title" name="title_id" required class="xpforum-select">
                        <option value=""><?= $this->__('— Select Title —') ?></option>
                        <?php foreach ($titleDefs as $td): ?>
                            <option value="<?= (int)$td['id'] ?>"><?= htmlspecialchars($td['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="xpforum-form-group xpforum-form-submit">
                    <button type="submit" class="xpforum-btn xpforum-btn-primary"><?= $this->__('Assign') ?></button>
                </div>
            </div>
        </form>
    </div>

    <!-- Current User Title Assignments -->
    <div class="xpforum-admin-card">
        <h2><?= $this->__('Current User Title Assignments') ?></h2>
        <?php if (empty($assignments)): ?>
            <p><?= $this->__('No title assignments yet.') ?></p>
        <?php else: ?>
            <table class="xpforum-table">
                <thead>
                    <tr>
                        <th><?= $this->__('User') ?></th>
                        <th><?= $this->__('Title') ?></th>
                        <th><?= $this->__('Group') ?></th>
                        <th><?= $this->__('Displayed') ?></th>
                        <th><?= $this->__('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $a): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($a['username'] ?? '—') ?></strong></td>
                            <td>
                                <span class="xpforum-title-badge-preview <?= htmlspecialchars($a['css_class'] ?? '') ?>">
                                    <?= htmlspecialchars($a['title_name']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($a['group_name']) ?></td>
                            <td><?= $a['is_displayed'] ? '&#10003;' : '' ?></td>
                            <td>
                                <form method="POST" action="/admin/forum/titles/unassign" style="display:inline">
                                    <input type="hidden" name="user_id" value="<?= (int)$a['user_id'] ?>">
                                    <input type="hidden" name="title_id" value="<?= (int)$a['title_id'] ?>">
                                    <button type="submit" class="xpforum-btn xpforum-btn-sm xpforum-btn-danger"
                                            onclick="return confirm('<?= $this->__('Remove this title from the user?') ?>')">
                                        <?= $this->__('Remove') ?>
                                    </button>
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
function editTitle(id, title, groupName, cssClass, weight, isDefault) {
    document.getElementById('edit-id').value = id;
    document.getElementById('title-name').value = title;
    document.getElementById('title-group').value = groupName;
    document.getElementById('title-css').value = cssClass;
    document.getElementById('title-weight').value = weight;
    document.querySelector('input[name="is_default"]').checked = isDefault;
    document.getElementById('cancel-edit').style.display = 'inline-block';
    document.getElementById('form-title').textContent = '<?= $this->__('Edit Title') ?>';
    window.scrollTo(0, 0);
}

function resetForm() {
    document.getElementById('edit-id').value = 0;
    document.getElementById('title-name').value = '';
    document.getElementById('title-group').value = 'general';
    document.getElementById('title-css').value = '';
    document.getElementById('title-weight').value = 0;
    document.querySelector('input[name="is_default"]').checked = false;
    document.getElementById('cancel-edit').style.display = 'none';
    document.getElementById('form-title').textContent = '<?= $this->__('Add/Edit Title Definition') ?>';
}
</script>

<style>
.xpforum-two-cols {
    display: flex;
    gap: 15px;
}
.xpforum-two-cols .xpforum-form-group {
    flex: 1;
}
.xpforum-title-badge-preview {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 3px;
    font-size: 0.85em;
    font-weight: bold;
    background: #e0e0e0;
    color: #333;
}
.xpforum-title-badge-preview.xp-badge-team { background: #1b5e20; color: #fff; }
.xpforum-title-badge-preview.xp-badge-developer { background: #0d47a1; color: #fff; }
.xpforum-title-badge-preview.xp-badge-module-dev { background: #4a148c; color: #fff; }
.xpforum-title-badge-preview.xp-badge-contributor { background: #e65100; color: #fff; }
.xpforum-title-badge-preview.xp-badge-supporter { background: #33691e; color: #fff; }
.xpforum-title-badge-preview.xp-badge-vip { background: #f57f17; color: #fff; }
</style>