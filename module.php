<?php

return [
    'name'        => 'XPForum',
    'version'     => '1.0.0',
    'description' => 'A full-featured forum module based on NewBB, integrated with XooPress.',
    'author'      => 'XooPress Team',
    'dependencies'=> [],
    'routes'      => [
        // Public forum routes
        ['method' => 'GET',  'pattern' => '/forum',               'handler' => ['XooPress\Modules\XPForum\Controllers\ForumController', 'index']],
        ['method' => 'GET',  'pattern' => '/forum/forum/:id',     'handler' => ['XooPress\Modules\XPForum\Controllers\ForumController', 'viewForum']],
        ['method' => 'GET',  'pattern' => '/forum/topic/:id',     'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'view']],
        ['method' => 'POST', 'pattern' => '/forum/topic/:id/post','handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'addPost']],
        ['method' => 'GET',  'pattern' => '/forum/create-topic/:forum_id', 'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'createForm']],
        ['method' => 'POST', 'pattern' => '/forum/create-topic',  'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'create']],
        
        // Admin routes (prefixed with /admin)
        ['method' => 'GET',  'pattern' => '/admin/forum',         'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'index'], 'admin' => true],
        ['method' => 'GET',  'pattern' => '/admin/forum/categories','handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'categories'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/category/save', 'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'saveCategory'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/category/delete', 'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'deleteCategory'], 'admin' => true],
        // Add more admin routes as needed
    ],
    'install' => function($container) {
        $db = $container->get('db');
        $schema = "
            -- Categories table
            CREATE TABLE IF NOT EXISTS `xp_forum_categories` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `title` varchar(255) NOT NULL,
                `description` text,
                `weight` int(11) NOT NULL DEFAULT 0,
                `created_at` datetime NOT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

            -- Forums table (supports sub-forums via parent_id)
            CREATE TABLE IF NOT EXISTS `xp_forum_forums` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `category_id` int(11) NOT NULL,
                `parent_id` int(11) DEFAULT NULL,
                `title` varchar(255) NOT NULL,
                `description` text,
                `weight` int(11) NOT NULL DEFAULT 0,
                `topics_count` int(11) NOT NULL DEFAULT 0,
                `posts_count` int(11) NOT NULL DEFAULT 0,
                `last_post_id` int(11) DEFAULT NULL,
                `created_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `category_id` (`category_id`),
                KEY `parent_id` (`parent_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

            -- Topics table
            CREATE TABLE IF NOT EXISTS `xp_forum_topics` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `forum_id` int(11) NOT NULL,
                `user_id` int(11) NOT NULL,
                `title` varchar(255) NOT NULL,
                `views` int(11) NOT NULL DEFAULT 0,
                `replies` int(11) NOT NULL DEFAULT 0,
                `is_sticky` tinyint(1) NOT NULL DEFAULT 0,
                `is_locked` tinyint(1) NOT NULL DEFAULT 0,
                `last_post_id` int(11) DEFAULT NULL,
                `created_at` datetime NOT NULL,
                `updated_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `forum_id` (`forum_id`),
                KEY `user_id` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

            -- Posts table (main content)
            CREATE TABLE IF NOT EXISTS `xp_forum_posts` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `topic_id` int(11) NOT NULL,
                `user_id` int(11) NOT NULL,
                `content` longtext NOT NULL,
                `ip_address` varchar(45) DEFAULT NULL,
                `created_at` datetime NOT NULL,
                `updated_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `topic_id` (`topic_id`),
                KEY `user_id` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

            -- Read tracking (which topics a user has read)
            CREATE TABLE IF NOT EXISTS `xp_forum_read_tracking` (
                `user_id` int(11) NOT NULL,
                `topic_id` int(11) NOT NULL,
                `last_read` datetime NOT NULL,
                PRIMARY KEY (`user_id`, `topic_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";
        
        // Execute each statement separately (simple split on ;)
        $statements = array_filter(array_map('trim', explode(';', $schema)));
        foreach ($statements as $stmt) {
            if (!empty($stmt)) {
                $db->query($stmt);
            }
        }
        
        // Insert a default category and forum for demonstration
        $db->query("INSERT INTO `xp_forum_categories` (`title`, `description`, `weight`, `created_at`) VALUES ('General', 'General discussion category', 0, NOW())");
        $catId = $db->lastInsertId();
        $db->query("INSERT INTO `xp_forum_forums` (`category_id`, `title`, `description`, `weight`, `created_at`) VALUES ($catId, 'Announcements', 'Site announcements and news', 0, NOW())");
        $db->query("INSERT INTO `xp_forum_forums` (`category_id`, `title`, `description`, `weight`, `created_at`) VALUES ($catId, 'General Discussion', 'Talk about anything', 1, NOW())");
        
        return true;
    },
    'uninstall' => function($container) {
        $db = $container->get('db');
        $tables = ['xp_forum_categories', 'xp_forum_forums', 'xp_forum_topics', 'xp_forum_posts', 'xp_forum_read_tracking'];
        foreach ($tables as $table) {
            $db->query("DROP TABLE IF EXISTS `$table`");
        }
        return true;
    },
];