<?php

namespace XooPress\Modules\XPForum\Controllers;

use XooPress\Core\Controller;

class TopicController extends Controller
{
    public function view($id)
    {
        $db = $this->container->get('db');
        $topic = $db->query("
            SELECT t.*, u.username 
            FROM xp_forum_topics t
            LEFT JOIN xp_users u ON t.user_id = u.id
            WHERE t.id = ?
        ", [$id])->fetch();
        
        if (!$topic) {
            return $this->notFound();
        }
        
        // Increment view count
        $db->query("UPDATE xp_forum_topics SET views = views + 1 WHERE id = ?", [$id]);
        
        // Get posts (paginated)
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 15;
        $offset = ($page - 1) * $perPage;
        
        $posts = $db->query("
            SELECT p.*, u.username 
            FROM xp_forum_posts p
            LEFT JOIN xp_users u ON p.user_id = u.id
            WHERE p.topic_id = ?
            ORDER BY p.created_at ASC
            LIMIT ? OFFSET ?
        ", [$id, $perPage, $offset])->fetchAll();
        
        $totalPosts = $db->query("SELECT COUNT(*) as count FROM xp_forum_posts WHERE topic_id = ?", [$id])->fetch()['count'];
        $totalPages = ceil($totalPosts / $perPage);
        
        return $this->view('forum/topic', [
            'topic'      => $topic,
            'posts'      => $posts,
            'page'       => $page,
            'totalPages' => $totalPages,
            'title'      => $topic['title']
        ]);
    }
    
    public function createForm($forumId)
    {
        // Check permission: current_user_can('create_topic')? For now, any logged-in user
        if (!$this->container->get('auth')->check()) {
            return $this->redirect('/login?redirect=' . urlencode("/forum/create-topic/$forumId"));
        }
        
        $db = $this->container->get('db');
        $forum = $db->query("SELECT * FROM xp_forum_forums WHERE id = ?", [$forumId])->fetch();
        if (!$forum) {
            return $this->notFound();
        }
        
        return $this->view('forum/create_topic', [
            'forum' => $forum,
            'title' => 'Create New Topic'
        ]);
    }
    
    public function create()
    {
        if (!$this->container->get('auth')->check()) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }
        
        $forumId = (int)($_POST['forum_id'] ?? 0);
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        
        if (empty($title) || empty($content)) {
            return $this->redirectBack()->with('error', 'Title and content are required.');
        }
        
        $db = $this->container->get('db');
        $userId = $this->container->get('auth')->user()['id'];
        $now = date('Y-m-d H:i:s');
        
        // Insert topic
        $db->query("
            INSERT INTO xp_forum_topics (forum_id, user_id, title, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?)
        ", [$forumId, $userId, $title, $now, $now]);
        $topicId = $db->lastInsertId();
        
        // Insert first post
        $db->query("
            INSERT INTO xp_forum_posts (topic_id, user_id, content, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?)
        ", [$topicId, $userId, $content, $now, $now]);
        
        // Update forum topics/posts counts
        $db->query("UPDATE xp_forum_forums SET topics_count = topics_count + 1, posts_count = posts_count + 1 WHERE id = ?", [$forumId]);
        
        // Redirect to the new topic
        return $this->redirect("/forum/topic/$topicId")->with('success', 'Topic created successfully.');
    }
}