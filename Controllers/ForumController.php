<?php

namespace XooPress\Modules\XPForum\Controllers;

use XooPress\Core\Controller;

class ForumController extends Controller
{
    public function index()
    {
        $db = $this->container->get('db');
        
        // Fetch all categories with their forums
        $categories = $db->query("SELECT * FROM xp_forum_categories ORDER BY weight ASC")->fetchAll();
        foreach ($categories as &$cat) {
            $cat['forums'] = $db->query("SELECT * FROM xp_forum_forums WHERE category_id = ? ORDER BY weight ASC", [$cat['id']])->fetchAll();
        }
        
        return $this->view('forum/index', [
            'categories' => $categories,
            'title'      => 'Forum Index'
        ]);
    }
    
    public function viewForum($id)
    {
        $db = $this->container->get('db');
        $forum = $db->query("SELECT * FROM xp_forum_forums WHERE id = ?", [$id])->fetch();
        if (!$forum) {
            return $this->notFound();
        }
        
        // Pagination parameters
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        
        // Get topics with pagination
        $topics = $db->query("
            SELECT t.*, u.username 
            FROM xp_forum_topics t
            LEFT JOIN xp_users u ON t.user_id = u.id
            WHERE t.forum_id = ?
            ORDER BY t.is_sticky DESC, t.last_post_id DESC
            LIMIT ? OFFSET ?
        ", [$id, $perPage, $offset])->fetchAll();
        
        $totalTopics = $db->query("SELECT COUNT(*) as count FROM xp_forum_topics WHERE forum_id = ?", [$id])->fetch()['count'];
        $totalPages = ceil($totalTopics / $perPage);
        
        return $this->view('forum/forum', [
            'forum'      => $forum,
            'topics'     => $topics,
            'page'       => $page,
            'totalPages' => $totalPages,
            'title'      => $forum['title']
        ]);
    }
}