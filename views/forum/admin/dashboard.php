<div class="xpforum-admin">
    <h1><?= $this->__('Forum Dashboard') ?></h1>

    <div class="xpforum-admin-stats">
        <div class="xpforum-stat-card">
            <div class="xpforum-stat-number"><?= (int)$stats['categories'] ?></div>
            <div class="xpforum-stat-label"><?= $this->__('Categories') ?></div>
        </div>
        <div class="xpforum-stat-card">
            <div class="xpforum-stat-number"><?= (int)$stats['forums'] ?></div>
            <div class="xpforum-stat-label"><?= $this->__('Forums') ?></div>
        </div>
        <div class="xpforum-stat-card">
            <div class="xpforum-stat-number"><?= (int)$stats['topics'] ?></div>
            <div class="xpforum-stat-label"><?= $this->__('Topics') ?></div>
        </div>
        <div class="xpforum-stat-card">
            <div class="xpforum-stat-number"><?= (int)$stats['posts'] ?></div>
            <div class="xpforum-stat-label"><?= $this->__('Posts') ?></div>
        </div>
        <div class="xpforum-stat-card">
            <div class="xpforum-stat-number"><?= (int)$stats['roles'] ?></div>
            <div class="xpforum-stat-label"><?= $this->__('Roles') ?></div>
        </div>
        <div class="xpforum-stat-card">
            <div class="xpforum-stat-number"><?= (int)$stats['titles'] ?></div>
            <div class="xpforum-stat-label"><?= $this->__('Titles') ?></div>
        </div>
    </div>

    <div class="xpforum-admin-links">
        <h2><?= $this->__('Quick Links') ?></h2>
        <ul>
            <li><a href="/admin/forum/categories"><?= $this->__('Manage Categories') ?></a></li>
            <li><a href="/admin/forum/forums"><?= $this->__('Manage Forums') ?></a></li>
            <li><a href="/admin/forum/roles"><?= $this->__('Manage Roles') ?></a></li>
            <li><a href="/admin/forum/titles"><?= $this->__('Manage Titles & Badges') ?></a></li>
        </ul>
    </div>
</div>

<style>
.xpforum-admin-stats {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 30px;
}
.xpforum-stat-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 20px 25px;
    text-align: center;
    min-width: 120px;
    flex: 1;
}
.xpforum-stat-number {
    font-size: 2em;
    font-weight: bold;
    color: #0073aa;
}
.xpforum-stat-label {
    font-size: 0.85em;
    color: #888;
    margin-top: 5px;
    text-transform: uppercase;
}
.xpforum-admin-links ul {
    list-style: none;
    padding: 0;
}
.xpforum-admin-links li {
    margin-bottom: 8px;
}
.xpforum-admin-links a {
    color: #0073aa;
    text-decoration: none;
    font-size: 1.1em;
}
.xpforum-admin-links a:hover {
    text-decoration: underline;
}
</style>