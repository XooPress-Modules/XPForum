<?php

namespace XooPress\Modules\XPForum\Controllers;

use XooPress\Core\Controller;
use XPForum\Services\ForumPermissions;
use XPForum\Services\ForumRoleManager;
use XPForum\Services\ForumTitleManager;
use XPForum\Services\ForumHelperTrait;

class TopicController extends Controller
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

    public function view($id)
    {
        $db = $this->container->get('db');
        $user = $this->currentUser();

        $topic = $db->query("
            SELECT t.*, u.username, u.id AS topic_user_id
            FROM xp_forum_topics t
            LEFT JOIN xp_users u ON t.user_id = u.id
            WHERE t.id = ?
        ", [$id])->fetch();

        if (!$topic) {
            return $this->notFound();
        }

        // Check view permission
        if (!$this->perms->userCan($user, 'view_forum', (int)$topic['forum_id'])) {
            if ($user === null) {
                $_SESSION['redirect_after_login'] = "/forum/topic/$id";
                return $this->redirect('/login');
            }
            return $this->json(['error' => 'You do not have permission to view this topic.'], 403);
        }

        // Increment view count
        $db->query("UPDATE xp_forum_topics SET views = views + 1 WHERE id = ?", [$id]);

        // Track read
        if ($user) {
            $db->query("
                INSERT INTO xp_forum_read_tracking (user_id, topic_id, last_read)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE last_read = NOW()
            ", [$user['id'], $id]);
        }

        // Get forum info
        $forum = $db->query("SELECT * FROM xp_forum_forums WHERE id = ?", [$topic['forum_id']])->fetch();

        // Get posts (paginated)
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 15;
        $offset = ($page - 1) * $perPage;

        $posts = $db->query("
            SELECT p.*, u.username, u.id AS post_user_id
            FROM xp_forum_posts p
            LEFT JOIN xp_users u ON p.user_id = u.id
            WHERE p.topic_id = ? AND p.is_deleted = 0
            ORDER BY p.created_at ASC
            LIMIT ? OFFSET ?
        ", [$id, $perPage, $offset])->fetchAll();

        // Get user titles for each post author
        $titleCache = [];
        foreach ($posts as &$post) {
            $authorId = (int)$post['user_id'];
            if (!isset($titleCache[$authorId])) {
                $titleCache[$authorId] = $this->titleManager->getUserTitles($authorId, true);
            }
            $post['titles'] = $titleCache[$authorId];
            
            // Get forum role for this user in this forum
            $post['forumRole'] = $this->perms->getUserForumRoleName($authorId, (int)$topic['forum_id']);
        }
        unset($post);

        $totalPosts = $db->query("SELECT COUNT(*) as count FROM xp_forum_posts WHERE topic_id = ? AND is_deleted = 0", [$id])->fetch()['count'];
        $totalPages = ceil($totalPosts / $perPage);
        
        // Get current user's capabilities in this forum
        $caps = $this->perms->getUserCapabilities($user, (int)$topic['forum_id']);

        // Build post count per user for display
        $postCounts = [];
        $countQuery = $db->query("SELECT user_id, COUNT(*) as cnt FROM xp_forum_posts WHERE is_deleted = 0 GROUP BY user_id")->fetchAll();
        foreach ($countQuery as $row) {
            $postCounts[(int)$row['user_id']] = (int)$row['cnt'];
        }

        return $this->view('forum/topic', [
            'topic'      => $topic,
            'forum'      => $forum,
            'posts'      => $posts,
            'page'       => $page,
            'totalPages' => $totalPages,
            'title'      => $topic['title'],
            'user'       => $user,
            'caps'       => $caps,
            'postCounts' => $postCounts,
        ]);
    }

    public function createForm($forumId)
    {
        $user = $this->currentUser();
        if ($user === null) {
            $_SESSION['redirect_after_login'] = "/forum/create-topic/$forumId";
            return $this->redirect('/login');
        }

        $db = $this->container->get('db');
        $forum = $db->query("SELECT * FROM xp_forum_forums WHERE id = ?", [$forumId])->fetch();
        if (!$forum) {
            return $this->notFound();
        }

        // Check create_topic permission
        if (!$this->perms->userCan($user, 'create_topic', (int)$forumId)) {
            return $this->json(['error' => 'You do not have permission to create topics in this forum.'], 403);
        }

        return $this->view('forum/create_topic', [
            'forum' => $forum,
            'title' => 'Create New Topic',
            'user'  => $user,
        ]);
    }

    public function create()
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $forumId = (int)($_POST['forum_id'] ?? 0);
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if (empty($title) || empty($content)) {
            return $this->redirectBack()->with('error', 'Title and content are required.');
        }

        // Check create_topic permission
        if (!$this->perms->userCan($user, 'create_topic', $forumId)) {
            return $this->json(['error' => 'You do not have permission to create topics in this forum.'], 403);
        }

        $db = $this->container->get('db');
        $userId = $user['id'];
        $now = date('Y-m-d H:i:s');

        // Insert topic
        $db->query("
            INSERT INTO xp_forum_topics (forum_id, user_id, title, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?)
        ", [$forumId, $userId, $title, $now, $now]);
        $topicId = $db->lastInsertId();

        // Insert first post
        $db->query("
            INSERT INTO xp_forum_posts (topic_id, user_id, content, ip_address, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ", [$topicId, $userId, $content, $_SERVER['REMOTE_ADDR'] ?? null, $now, $now]);
        $postId = $db->lastInsertId();

        // Update topic with last_post_id
        $db->query("UPDATE xp_forum_topics SET last_post_id = ?, last_post_user_id = ?, last_post_created_at = ? WHERE id = ?",
            [$postId, $userId, $now, $topicId]);

        // Update forum counts
        $db->query("UPDATE xp_forum_forums SET topics_count = topics_count + 1, posts_count = posts_count + 1, last_post_id = ?, last_post_user_id = ?, last_post_created_at = ? WHERE id = ?",
            [$postId, $userId, $now, $forumId]);

        return $this->redirect("/forum/topic/$topicId")->with('success', 'Topic created successfully.');
    }

    public function addPost($topicId)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $db = $this->container->get('db');
        $topic = $db->query("SELECT * FROM xp_forum_topics WHERE id = ?", [$topicId])->fetch();
        if (!$topic) {
            return $this->notFound();
        }

        // Check if topic is locked
        if ($topic['is_locked']) {
            return $this->json(['error' => 'This topic is locked. You cannot reply.'], 403);
        }

        // Check reply permission
        if (!$this->perms->userCan($user, 'reply_topic', (int)$topic['forum_id'])) {
            return $this->json(['error' => 'You do not have permission to reply in this forum.'], 403);
        }

        $content = trim($_POST['content'] ?? '');
        if (empty($content)) {
            return $this->redirectBack()->with('error', 'Post content is required.');
        }

        $userId = $user['id'];
        $now = date('Y-m-d H:i:s');

        // Insert post
        $db->query("
            INSERT INTO xp_forum_posts (topic_id, user_id, content, ip_address, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ", [$topicId, $userId, $content, $_SERVER['REMOTE_ADDR'] ?? null, $now, $now]);
        $postId = $db->lastInsertId();

        // Update topic
        $db->query("UPDATE xp_forum_topics SET replies = replies + 1, last_post_id = ?, last_post_user_id = ?, last_post_created_at = ?, updated_at = ? WHERE id = ?",
            [$postId, $userId, $now, $now, $topicId]);

        // Update forum
        $db->query("UPDATE xp_forum_forums SET posts_count = posts_count + 1, last_post_id = ?, last_post_user_id = ?, last_post_created_at = ? WHERE id = ?",
            [$postId, $userId, $now, $topic['forum_id']]);

        // Get the page containing the new post
        $totalPosts = $db->query("SELECT COUNT(*) as count FROM xp_forum_posts WHERE topic_id = ? AND is_deleted = 0", [$topicId])->fetch()['count'];
        $perPage = 15;
        $page = ceil($totalPosts / $perPage);

        return $this->redirect("/forum/topic/$topicId?page=$page#post-$postId")->with('success', 'Reply posted successfully.');
    }

    public function editPost($postId)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $db = $this->container->get('db');
        $post = $db->query("
            SELECT p.*, t.forum_id, t.title AS topic_title
            FROM xp_forum_posts p
            JOIN xp_forum_topics t ON p.topic_id = t.id
            WHERE p.id = ?
        ", [$postId])->fetch();

        if (!$post) {
            return $this->notFound();
        }

        $userId = (int)$user['id'];
        $postUserId = (int)$post['user_id'];
        $forumId = (int)$post['forum_id'];

        // Check permission: own post + edit_own_post, or edit_any_post
        $canEditOwn = ($postUserId === $userId) && $this->perms->userCan($user, 'edit_own_post', $forumId);
        $canEditAny = $this->perms->userCan($user, 'edit_any_post', $forumId);

        if (!$canEditOwn && !$canEditAny) {
            return $this->json(['error' => 'You do not have permission to edit this post.'], 403);
        }

        $content = trim($_POST['content'] ?? '');
        if (empty($content)) {
            return $this->json(['error' => 'Post content cannot be empty.'], 400);
        }

        $db->query("UPDATE xp_forum_posts SET content = ?, updated_at = ? WHERE id = ?",
            [$content, date('Y-m-d H:i:s'), $postId]);

        return $this->json(['success' => true, 'message' => 'Post updated successfully.']);
    }

    public function deletePost($postId)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $db = $this->container->get('db');
        $post = $db->query("
            SELECT p.*, t.forum_id
            FROM xp_forum_posts p
            JOIN xp_forum_topics t ON p.topic_id = t.id
            WHERE p.id = ?
        ", [$postId])->fetch();

        if (!$post) {
            return $this->notFound();
        }

        $userId = (int)$user['id'];
        $postUserId = (int)$post['user_id'];
        $forumId = (int)$post['forum_id'];

        $canDeleteOwn = ($postUserId === $userId) && $this->perms->userCan($user, 'delete_own_post', $forumId);
        $canDeleteAny = $this->perms->userCan($user, 'delete_any_post', $forumId);

        if (!$canDeleteOwn && !$canDeleteAny) {
            return $this->json(['error' => 'You do not have permission to delete this post.'], 403);
        }

        // Soft delete
        $db->query("UPDATE xp_forum_posts SET is_deleted = 1, updated_at = ? WHERE id = ?",
            [date('Y-m-d H:i:s'), $postId]);

        return $this->json(['success' => true, 'message' => 'Post deleted successfully.']);
    }

    public function deleteTopic($id)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $db = $this->container->get('db');
        $topic = $db->query("SELECT * FROM xp_forum_topics WHERE id = ?", [$id])->fetch();
        if (!$topic) {
            return $this->notFound();
        }

        $forumId = (int)$topic['forum_id'];
        if (!$this->perms->userCan($user, 'delete_topic', $forumId)) {
            return $this->json(['error' => 'You do not have permission to delete topics.'], 403);
        }

        $now = date('Y-m-d H:i:s');

        // Soft delete posts
        $db->query("UPDATE xp_forum_posts SET is_deleted = 1, updated_at = ? WHERE topic_id = ?", [$now, $id]);

        // Remove topic (or soft-delete)
        $db->query("DELETE FROM xp_forum_topics WHERE id = ?", [$id]);

        // Update forum counts
        $postCount = $db->query("SELECT COUNT(*) as count FROM xp_forum_posts WHERE topic_id = ?", [$id])->fetch()['count'];
        $db->query("UPDATE xp_forum_forums SET topics_count = GREATEST(0, topics_count - 1), posts_count = GREATEST(0, posts_count - ?) WHERE id = ?",
            [$postCount, $forumId]);

        return $this->redirect("/forum/forum/$forumId")->with('success', 'Topic deleted successfully.');
    }

    public function togglePin($id)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $db = $this->container->get('db');
        $topic = $db->query("SELECT * FROM xp_forum_topics WHERE id = ?", [$id])->fetch();
        if (!$topic) {
            return $this->notFound();
        }

        if (!$this->perms->userCan($user, 'pin_topic', (int)$topic['forum_id'])) {
            return $this->json(['error' => 'You do not have permission to pin topics.'], 403);
        }

        $newSticky = $topic['is_sticky'] ? 0 : 1;
        $db->query("UPDATE xp_forum_topics SET is_sticky = ? WHERE id = ?", [$newSticky, $id]);

        return $this->redirect("/forum/topic/$id");
    }

    public function toggleLock($id)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $db = $this->container->get('db');
        $topic = $db->query("SELECT * FROM xp_forum_topics WHERE id = ?", [$id])->fetch();
        if (!$topic) {
            return $this->notFound();
        }

        if (!$this->perms->userCan($user, 'lock_topic', (int)$topic['forum_id'])) {
            return $this->json(['error' => 'You do not have permission to lock topics.'], 403);
        }

        $newLocked = $topic['is_locked'] ? 0 : 1;
        $db->query("UPDATE xp_forum_topics SET is_locked = ? WHERE id = ?", [$newLocked, $id]);

        return $this->redirect("/forum/topic/$id");
    }
}