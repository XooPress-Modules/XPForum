<?php

namespace XooPress\Modules\XPForum\Controllers;

use XooPress\Core\Controller;
use XPForum\Services\ForumRoleManager;
use XPForum\Services\ForumTitleManager;
use XPForum\Services\ForumHelperTrait;

class AdminController extends Controller
{
    use ForumHelperTrait;

    protected ForumRoleManager $roleManager;
    protected ForumTitleManager $titleManager;

    protected function initialize(): void
    {
        $this->requireAdmin();
        $db = $this->container->get('db');
        $this->roleManager = new ForumRoleManager($db);
        $this->titleManager = new ForumTitleManager($db);
    }

    public function index()
    {
        $db = $this->container->get('db');
        $stats = [
            'categories' => $db->query("SELECT COUNT(*) as count FROM xp_forum_categories")->fetch()['count'],
            'forums'     => $db->query("SELECT COUNT(*) as count FROM xp_forum_forums")->fetch()['count'],
            'topics'     => $db->query("SELECT COUNT(*) as count FROM xp_forum_topics")->fetch()['count'],
            'posts'      => $db->query("SELECT COUNT(*) as count FROM xp_forum_posts WHERE is_deleted = 0")->fetch()['count'],
            'roles'      => count($this->roleManager->getRoleDefinitions()),
            'titles'     => count($this->titleManager->getTitleDefinitions()),
        ];

        return $this->view('forum/admin/dashboard', [
            'title' => 'Forum Dashboard',
            'stats' => $stats,
        ]);
    }

    public function categories()
    {
        $db = $this->container->get('db');
        $categories = $db->query("SELECT c.*, (SELECT COUNT(*) FROM xp_forum_forums f WHERE f.category_id = c.id) AS forum_count FROM xp_forum_categories c ORDER BY c.weight ASC")->fetchAll();
        
        return $this->view('forum/admin/categories', [
            'title'      => 'Manage Categories',
            'categories' => $categories,
        ]);
    }

    public function saveCategory()
    {
        $id   = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $weight = (int)($_POST['weight'] ?? 0);

        if (empty($title)) {
            return $this->redirect('/admin/forum/categories')->with('error', 'Title is required.');
        }

        $db = $this->container->get('db');
        $now = date('Y-m-d H:i:s');

        if ($id > 0) {
            $db->query("UPDATE xp_forum_categories SET title = ?, description = ?, weight = ? WHERE id = ?", [$title, $desc, $weight, $id]);
        } else {
            $db->query("INSERT INTO xp_forum_categories (title, description, weight, created_at) VALUES (?, ?, ?, ?)", [$title, $desc, $weight, $now]);
        }

        return $this->redirect('/admin/forum/categories')->with('success', 'Category saved.');
    }

    public function deleteCategory()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) return $this->redirect('/admin/forum/categories');

        $db = $this->container->get('db');
        
        // Delete forums in this category first
        $forums = $db->query("SELECT id FROM xp_forum_forums WHERE category_id = ?", [$id])->fetchAll();
        foreach ($forums as $forum) {
            // Delete topics and posts for each forum
            $topics = $db->query("SELECT id FROM xp_forum_topics WHERE forum_id = ?", [$forum['id']])->fetchAll();
            foreach ($topics as $topic) {
                $db->query("DELETE FROM xp_forum_posts WHERE topic_id = ?", [$topic['id']]);
            }
            $db->query("DELETE FROM xp_forum_topics WHERE forum_id = ?", [$forum['id']]);
        }
        $db->query("DELETE FROM xp_forum_forums WHERE category_id = ?", [$id]);
        $db->query("DELETE FROM xp_forum_categories WHERE id = ?", [$id]);

        return $this->redirect('/admin/forum/categories')->with('success', 'Category deleted.');
    }

    public function manageForums()
    {
        $db = $this->container->get('db');
        $categories = $db->query("SELECT * FROM xp_forum_categories ORDER BY weight ASC")->fetchAll();
        
        $forums = $db->query("
            SELECT f.*, c.title AS category_title, parent.title AS parent_title
            FROM xp_forum_forums f
            LEFT JOIN xp_forum_categories c ON f.category_id = c.id
            LEFT JOIN xp_forum_forums parent ON f.parent_id = parent.id
            ORDER BY c.weight ASC, f.weight ASC
        ")->fetchAll();

        $forumList = $db->query("SELECT id, title FROM xp_forum_forums WHERE parent_id IS NULL ORDER BY title ASC")->fetchAll();

        return $this->view('forum/admin/forums', [
            'title'      => 'Manage Forums',
            'categories' => $categories,
            'forums'     => $forums,
            'forumList'  => $forumList,
        ]);
    }

    public function saveForum()
    {
        $id          = (int)($_POST['id'] ?? 0);
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $parentId    = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        $title       = trim($_POST['title'] ?? '');
        $desc        = trim($_POST['description'] ?? '');
        $weight      = (int)($_POST['weight'] ?? 0);

        if (empty($title) || $categoryId <= 0) {
            return $this->redirect('/admin/forum/forums')->with('error', 'Title and category are required.');
        }

        $db = $this->container->get('db');
        $now = date('Y-m-d H:i:s');

        if ($id > 0) {
            $db->query("UPDATE xp_forum_forums SET category_id = ?, parent_id = ?, title = ?, description = ?, weight = ? WHERE id = ?",
                [$categoryId, $parentId, $title, $desc, $weight, $id]);
        } else {
            $db->query("INSERT INTO xp_forum_forums (category_id, parent_id, title, description, weight, created_at) VALUES (?, ?, ?, ?, ?, ?)",
                [$categoryId, $parentId, $title, $desc, $weight, $now]);
        }

        return $this->redirect('/admin/forum/forums')->with('success', 'Forum saved.');
    }

    public function deleteForum()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) return $this->redirect('/admin/forum/forums');

        $db = $this->container->get('db');
        
        // Set child forums' parent_id to null
        $db->query("UPDATE xp_forum_forums SET parent_id = NULL WHERE parent_id = ?", [$id]);
        
        // Delete topics and posts in this forum
        $topics = $db->query("SELECT id FROM xp_forum_topics WHERE forum_id = ?", [$id])->fetchAll();
        foreach ($topics as $topic) {
            $db->query("DELETE FROM xp_forum_posts WHERE topic_id = ?", [$topic['id']]);
        }
        $db->query("DELETE FROM xp_forum_topics WHERE forum_id = ?", [$id]);
        $db->query("DELETE FROM xp_forum_forums WHERE id = ?", [$id]);

        return $this->redirect('/admin/forum/forums')->with('success', 'Forum deleted.');
    }

    public function manageRoles()
    {
        $db = $this->container->get('db');
        $roles = $this->roleManager->getRoleDefinitions();
        
        // Get all forums for assignment UI
        $forums = $db->query("SELECT f.id, f.title, c.title AS category_title FROM xp_forum_forums f LEFT JOIN xp_forum_categories c ON f.category_id = c.id ORDER BY c.weight ASC, f.weight ASC")->fetchAll();
        
        // Get all users
        $users = $db->query("SELECT id, username FROM xp_users ORDER BY username ASC")->fetchAll();

        // Get all assignments
        $assignments = $db->query("
            SELECT ur.*, r.name AS role_name, r.slug AS role_slug, u.username, f.title AS forum_title
            FROM xp_forum_user_roles ur
            JOIN xp_forum_role_definitions r ON ur.role_id = r.id
            LEFT JOIN xp_users u ON ur.user_id = u.id
            LEFT JOIN xp_forum_forums f ON ur.forum_id = f.id
            ORDER BY u.username ASC
        ")->fetchAll();

        return $this->view('forum/admin/roles', [
            'title'       => 'Manage Forum Roles',
            'roles'       => $roles,
            'forums'      => $forums,
            'users'       => $users,
            'assignments' => $assignments,
        ]);
    }

    public function assignRole()
    {
        $userId  = (int)($_POST['user_id'] ?? 0);
        $forumId = (int)($_POST['forum_id'] ?? 0);
        $roleId  = (int)($_POST['role_id'] ?? 0);

        if ($userId <= 0 || $forumId <= 0 || $roleId <= 0) {
            return $this->redirect('/admin/forum/roles')->with('error', 'Please select user, forum, and role.');
        }

        $user = $this->currentUser();
        $this->roleManager->assignRole($userId, $forumId, $roleId, $user ? (int)$user['id'] : null);

        return $this->redirect('/admin/forum/roles')->with('success', 'Role assigned.');
    }

    public function removeRole()
    {
        $userId  = (int)($_POST['user_id'] ?? 0);
        $forumId = (int)($_POST['forum_id'] ?? 0);

        if ($userId <= 0 || $forumId <= 0) {
            return $this->redirect('/admin/forum/roles')->with('error', 'Invalid request.');
        }

        $this->roleManager->removeRole($userId, $forumId);

        return $this->redirect('/admin/forum/roles')->with('success', 'Role removed.');
    }

    public function manageTitles()
    {
        $db = $this->container->get('db');
        $titleDefs = $this->titleManager->getTitleDefinitions();
        $groups = $this->titleManager->getGroups();
        $assignments = $this->titleManager->getAllUserTitleAssignments();
        $users = $db->query("SELECT id, username FROM xp_users ORDER BY username ASC")->fetchAll();

        return $this->view('forum/admin/titles', [
            'title'       => 'Manage Titles/Badges',
            'titleDefs'   => $titleDefs,
            'groups'      => $groups,
            'assignments' => $assignments,
            'users'       => $users,
        ]);
    }

    public function saveTitle()
    {
        $id        = (int)($_POST['id'] ?? 0);
        $title     = trim($_POST['title'] ?? '');
        $groupName = trim($_POST['group_name'] ?? 'general');
        $cssClass  = trim($_POST['css_class'] ?? '') ?: null;
        $isDefault = !empty($_POST['is_default']);
        $weight    = (int)($_POST['weight'] ?? 0);

        if (empty($title)) {
            return $this->redirect('/admin/forum/titles')->with('error', 'Title text is required.');
        }

        $db = $this->container->get('db');
        $now = date('Y-m-d H:i:s');

        if ($id > 0) {
            $db->query("UPDATE xp_forum_title_definitions SET title = ?, group_name = ?, css_class = ?, is_default = ?, weight = ? WHERE id = ?",
                [$title, $groupName, $cssClass, $isDefault ? 1 : 0, $weight, $id]);
        } else {
            $db->query("INSERT INTO xp_forum_title_definitions (title, group_name, css_class, is_default, weight, created_at) VALUES (?, ?, ?, ?, ?, ?)",
                [$title, $groupName, $cssClass, $isDefault ? 1 : 0, $weight, $now]);
        }

        return $this->redirect('/admin/forum/titles')->with('success', 'Title saved.');
    }

    public function deleteTitle()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) return $this->redirect('/admin/forum/titles');

        $this->titleManager->deleteTitleDefinition($id);

        return $this->redirect('/admin/forum/titles')->with('success', 'Title deleted.');
    }

    public function assignUserTitle()
    {
        $userId  = (int)($_POST['user_id'] ?? 0);
        $titleId = (int)($_POST['title_id'] ?? 0);

        if ($userId <= 0 || $titleId <= 0) {
            return $this->redirect('/admin/forum/titles')->with('error', 'Please select user and title.');
        }

        $result = $this->titleManager->assignTitleToUser($userId, $titleId, true);

        return $this->redirect('/admin/forum/titles')->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function unassignUserTitle()
    {
        $userId  = (int)($_POST['user_id'] ?? 0);
        $titleId = (int)($_POST['title_id'] ?? 0);

        if ($userId <= 0 || $titleId <= 0) {
            return $this->redirect('/admin/forum/titles')->with('error', 'Invalid request.');
        }

        $this->titleManager->unassignTitleFromUser($userId, $titleId);

        return $this->redirect('/admin/forum/titles')->with('success', 'Title unassigned.');
    }
}