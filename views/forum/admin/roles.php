<div class="xpforum-admin">
    <h1><?= $this->__('Manage Forum Roles') ?></h1>

    <!-- Role Definitions -->
    <div class="xpforum-admin-card">
        <h2><?= $this->__('Role Definitions') ?></h2>
        <table class="xpforum-table">
            <thead>
                <tr>
                    <th><?= $this->__('Name') ?></th>
                    <th><?= $this->__('Slug') ?></th>
                    <th><?= $this->__('Description') ?></th>
                    <th><?= $this->__('System') ?></th>
                    <th><?= $this->__('Capabilities') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roles as $role): ?>
                    <?php $caps = json_decode($role['capabilities'] ?? '{}', true) ?: []; ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($role['name']) ?></strong></td>
                        <td><code><?= htmlspecialchars($role['slug']) ?></code></td>
                        <td><small><?= htmlspecialchars($role['description'] ?? '') ?></small></td>
                        <td><?= $role['is_system'] ? $this->__('Yes') : '' ?></td>
                        <td>
                            <small>
                                <?php foreach (array_keys($caps) as $cap): ?>
                                    <span class="xpforum-cap-badge"><?= htmlspecialchars($cap) ?></span>
                                <?php endforeach; ?>
                            </small>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Assign Role -->
    <div class="xpforum-admin-card">
        <h2><?= $this->__('Assign Role to User in Forum') ?></h2>
        <form method="POST" action="/admin/forum/roles/assign" class="xpforum-form xpforum-form-inline">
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
                    <label for="assign-forum"><?= $this->__('Forum') ?></label>
                    <select id="assign-forum" name="forum_id" required class="xpforum-select">
                        <option value=""><?= $this->__('— Select Forum —') ?></option>
                        <?php foreach ($forums as $f): ?>
                            <option value="<?= (int)$f['id'] ?>"><?= htmlspecialchars($f['title']) ?> (<?= htmlspecialchars($f['category_title'] ?? '') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="xpforum-form-group">
                    <label for="assign-role"><?= $this->__('Role') ?></label>
                    <select id="assign-role" name="role_id" required class="xpforum-select">
                        <option value=""><?= $this->__('— Select Role —') ?></option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="xpforum-form-group xpforum-form-submit">
                    <button type="submit" class="xpforum-btn xpforum-btn-primary"><?= $this->__('Assign') ?></button>
                </div>
            </div>
        </form>
    </div>

    <!-- Current Assignments -->
    <div class="xpforum-admin-card">
        <h2><?= $this->__('Current Role Assignments') ?></h2>
        <?php if (empty($assignments)): ?>
            <p><?= $this->__('No role assignments yet.') ?></p>
        <?php else: ?>
            <table class="xpforum-table">
                <thead>
                    <tr>
                        <th><?= $this->__('User') ?></th>
                        <th><?= $this->__('Forum') ?></th>
                        <th><?= $this->__('Role') ?></th>
                        <th><?= $this->__('Assigned') ?></th>
                        <th><?= $this->__('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $a): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($a['username'] ?? '—') ?></strong></td>
                            <td><?= htmlspecialchars($a['forum_title'] ?? '—') ?></td>
                            <td><span class="xpforum-role-badge"><?= htmlspecialchars($a['role_name']) ?></span></td>
                            <td><small><?= htmlspecialchars($a['assigned_at'] ?? '') ?></small></td>
                            <td>
                                <form method="POST" action="/admin/forum/roles/remove" style="display:inline">
                                    <input type="hidden" name="user_id" value="<?= (int)$a['user_id'] ?>">
                                    <input type="hidden" name="forum_id" value="<?= (int)$a['forum_id'] ?>">
                                    <button type="submit" class="xpforum-btn xpforum-btn-sm xpforum-btn-danger"
                                            onclick="return confirm('<?= $this->__('Remove this role assignment?') ?>')">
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

<style>
.xpforum-form-inline .xpforum-form-row {
    display: flex;
    gap: 15px;
    align-items: flex-end;
    flex-wrap: wrap;
}
.xpforum-form-inline .xpforum-form-group {
    flex: 1;
    min-width: 150px;
}
.xpforum-form-submit {
    flex: 0 0 auto !important;
}
.xpforum-select {
    width: 100%;
    padding: 6px 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 0.9em;
    background: #fff;
}
.xpforum-cap-badge {
    display: inline-block;
    background: #e0e0e0;
    padding: 1px 6px;
    border-radius: 3px;
    font-size: 0.75em;
    margin: 1px;
    font-family: monospace;
}
</style>