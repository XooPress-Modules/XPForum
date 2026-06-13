<?php

namespace XooPress\Modules\XPForum\Controllers;

use XooPress\Core\Controller;
use XPForum\Services\ForumPermissions;
use XPForum\Services\ForumRoleManager;
use XPForum\Services\ForumTitleManager;
use XPForum\Services\ForumHelperTrait;

class ForumController extends Controller
{
    use ForumHelperTrait;

    protected ForumPermissions $perms;
    protected ForumRoleManager $roleManager;
    protected ForumTitleManager $titleManager;

    protected function initialize(): void
    {
        $db = $this->container->get('db');
        $this->perms = new ForumPermissions($db);
        $this->roleManager = new ForumRoleManager($db);
        $this->titleManager = new ForumTitleManager($db);
    }

    public function index()
    {
        $db = $this->container->get('db');
        $user = $this->currentUser();
        
        // Fetch all categories with their forums
        $categories = $db->query("SELECT * FROM xp_forum_categories ORDER BY weight ASC")->fetchAll();
        foreach ($categories as &$cat) {
            $cat['forums'] = $db->query("
                SELECT f.*, 
                       (SELECT COUNT(*) FROM xp_forum_topics t WHERE t.forum_id = f.id) AS topics_count,
                       (SELECT COUNT(*) FROM xp_forum_posts p JOIN xp_forum_topics t ON p.topic_id = t.id WHERE t.forum_id = f.id) AS posts_count
                FROM xp_forum_forums f 
                WHERE f.category_id = ? 
                ORDER BY f.weight ASC
            ", [$cat['id']])->fetchAll();
            
            // Fetch sub-forums for each forum
            foreach ($cat['forums'] as &$forum) {
                $forum['subforums'] = $db->query("
                    SELECT * FROM xp_forum_forums 
                    WHERE parent_id = ? 
                    ORDER BY weight ASC
                ", [$forum['id']])->fetchAll();
                
                // Get last post info if exists
                if ($forum['last_post_id']) {
                    $forum['last_post'] = $db->query("
                        SELECT p.id, p.created_at, p.user_id, u.username, t.title AS topic_title, t.id AS topic_id
                        FROM xp_forum_posts p
                        LEFT JOIN xp_users u ON p.user_id = u.id
                        LEFT JOIN xp_forum_topics t ON p.topic_id = t.id
                        WHERE p.id = ?
                    ", [$forum['last_post_id']])->fetch();
                }
            }
            unset($forum);
        }
        unset($cat);
        
        // Get current user's capabilities for the first forum (if any) for template context
        $firstForum = null;
        if (!empty($categories[0]['forums'][0])) {
            $firstForum = $categories[0]['forums'][0];
        }
        
        return $this->view('forum/index', [
            'categories' => $categories,
            'title'      => 'Forum Index',
            'user'       => $user,
        ]);
    }
    
    public function viewForum($id)
    {
        $db = $this->container->get('db');
        $user = $this->currentUser();
        
        $forum = $db->query("
            SELECT f.*, c.title AS category_title 
            FROM xp_forum_forums f 
            LEFT JOIN xp_forum_categories c ON f.category_id = c.id 
            WHERE f.id = ?
        ", [$id])->fetch();
        
        if (!$forum) {
            return $this->notFound();
        }
        
        // Check permission to view this forum
        if (!$this->perms->userCan($user, 'view_forum', (int)$id)) {
            if ($user === null) {
                $_SESSION['redirect_after_login'] = "/forum/forum/$id";
                return $this->redirect('/login');
            }
            return $this->json(['error' => 'You do not have permission to view this forum.'], 403);
        }
        
        // Fetch sub-forums
        $forum['subforums'] = $db->query("
            SELECT f.*, 
                   (SELECT COUNT(*) FROM xp_forum_topics t WHERE t.forum_id = f.id) AS topics_count
            FROM xp_forum_forums f 
            WHERE f.parent_id = ? 
            ORDER BY f.weight ASC
        ", [$id])->fetchAll();
        
        // Pagination parameters
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        
        // Get topics with pagination (sticky first, then by last post)
        $topics = $db->query("
            SELECT t.*, u.username, u.id AS topic_user_id,
                   (SELECT COUNT(*) FROM xp_forum_posts p WHERE p.topic_id = t.id AND p.is_deleted = 0) AS reply_count
            FROM xp_forum_topics t
            LEFT JOIN xp_users u ON t.user_id = u.id
            WHERE t.forum_id = ?
            ORDER BY t.is_sticky DESC, t.last_post_id DESC
            LIMIT ? OFFSET ?
        ", [$id, $perPage, $offset])->fetchAll();
        
        // Get last post info for each topic
        foreach ($topics as &$topic) {
            if ($topic['last_post_id']) {
                $topic['last_post'] = $db->query("
                    SELECT p.id, p.created_at, u.username
                    FROM xp_forum_posts p
                    LEFT JOIN xp_users u ON p.user_id = u.id
                    WHERE p.id = ?
                ", [$topic['last_post_id']])->fetch();
            }
            
            // Check if user has read this topic
            if ($user) {
                $read = $db->query("
                    SELECT last_read FROM xp_forum_read_tracking 
                    WHERE user_id = ? AND topic_id = ?
                ", [$user['id'], $topic['id']])->fetch();
                $topic['is_unread'] = !$read || strtotime($read['last_read']) < strtotime($topic['last_post_created_at'] ?? $topic['created_at']);
            } else {
                $topic['is_unread'] = false;
            }
        }
        unset($topic);
        
        $totalTopics = $db->query("SELECT COUNT(*) as count FROM xp_forum_topics WHERE forum_id = ?", [$id])->fetch()['count'];
        $totalPages = ceil($totalTopics / $perPage);
        
        // Get user's forum role for display
        $forumRoleName = null;
        if ($user) {
            $forumRoleName = $this->perms->getUserForumRoleName((int)$user['id'], (int)$id);
        }
        
        // Get user's capabilities for this forum (for template conditional rendering)
        $caps = $this->perms->getUserCapabilities($user, (int)$id);
        
        return $this->view('forum/forum', [
            'forum'        => $forum,
            'topics'       => $topics,
            'page'         => $page,
            'totalPages'   => $totalPages,
            'title'        => $forum['title'],
            'user'         => $user,
            'forumRole'    => $forumRoleName,
            'caps'         => $caps,
        ]);
    }
}