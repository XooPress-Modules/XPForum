<?php

return [
    'name'        => 'XPForum',
    'version'     => '1.1.0',
    'description' => 'A full-featured forum module based on NewBB, with role-based permissions and user titles/badges.',
    'author'      => 'XooPress Team',
    'dependencies'=> [],
    'routes'      => [
        // Public forum routes
        ['method' => 'GET',  'pattern' => '/forum',                        'handler' => ['XooPress\Modules\XPForum\Controllers\ForumController', 'index']],
        ['method' => 'GET',  'pattern' => '/forum/forum/:id',              'handler' => ['XooPress\Modules\XPForum\Controllers\ForumController', 'viewForum']],
        ['method' => 'GET',  'pattern' => '/forum/topic/:id',              'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'view']],
        ['method' => 'POST', 'pattern' => '/forum/topic/:id/post',         'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'addPost']],
        ['method' => 'POST', 'pattern' => '/forum/post/:id/edit',          'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'editPost']],
        ['method' => 'GET',  'pattern' => '/forum/create-topic/:forum_id', 'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'createForm']],
        ['method' => 'POST', 'pattern' => '/forum/create-topic',           'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'create']],
        ['method' => 'POST', 'pattern' => '/forum/topic/:id/delete',       'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'deleteTopic']],
        ['method' => 'POST', 'pattern' => '/forum/topic/:id/pin',          'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'togglePin']],
        ['method' => 'POST', 'pattern' => '/forum/topic/:id/lock',         'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'toggleLock']],
        ['method' => 'POST', 'pattern' => '/forum/post/:id/delete',        'handler' => ['XooPress\Modules\XPForum\Controllers\TopicController', 'deletePost']],
        
        // Admin routes (prefixed with /admin)
        ['method' => 'GET',  'pattern' => '/admin/forum',                     'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'index'], 'admin' => true],
        ['method' => 'GET',  'pattern' => '/admin/forum/categories',          'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'categories'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/category/save',       'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'saveCategory'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/category/delete',     'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'deleteCategory'], 'admin' => true],
        ['method' => 'GET',  'pattern' => '/admin/forum/forums',              'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'manageForums'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/forum/save',          'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'saveForum'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/forum/delete',        'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'deleteForum'], 'admin' => true],
        ['method' => 'GET',  'pattern' => '/admin/forum/roles',               'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'manageRoles'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/roles/assign',        'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'assignRole'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/roles/remove',        'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'removeRole'], 'admin' => true],
        ['method' => 'GET',  'pattern' => '/admin/forum/titles',              'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'manageTitles'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/titles/save',         'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'saveTitle'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/titles/delete',       'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'deleteTitle'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/titles/assign',       'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'assignUserTitle'], 'admin' => true],
        ['method' => 'POST', 'pattern' => '/admin/forum/titles/unassign',     'handler' => ['XooPress\Modules\XPForum\Controllers\AdminController', 'unassignUserTitle'], 'admin' => true],
    ],
    'admin_menu' => [
        ['label' => 'Forum Dashboard', 'url' => '/admin/forum', 'order' => 1],
        ['label' => 'Categories',      'url' => '/admin/forum/categories', 'order' => 2],
        ['label' => 'Forums',          'url' => '/admin/forum/forums', 'order' => 3],
        ['label' => 'Roles',           'url' => '/admin/forum/roles', 'order' => 4],
        ['label' => 'Titles/Badges',   'url' => '/admin/forum/titles', 'order' => 5],
    ],
    'install' => function($container) {
        /** @var \XooPress\Core\Database $db */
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
                `last_post_user_id` int(11) DEFAULT NULL,
                `last_post_created_at` datetime DEFAULT NULL,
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
                `last_post_user_id` int(11) DEFAULT NULL,
                `last_post_created_at` datetime DEFAULT NULL,
                `created_at` datetime NOT NULL,
                `updated_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `forum_id` (`forum_id`),
                KEY `user_id` (`user_id`),
                KEY `is_sticky` (`is_sticky`, `last_post_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

            -- Posts table (main content)
            CREATE TABLE IF NOT EXISTS `xp_forum_posts` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `topic_id` int(11) NOT NULL,
                `user_id` int(11) NOT NULL,
                `content` longtext NOT NULL,
                `ip_address` varchar(45) DEFAULT NULL,
                `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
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

            -- Forum role definitions (permission sets)
            CREATE TABLE IF NOT EXISTS `xp_forum_role_definitions` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `slug` varchar(64) NOT NULL UNIQUE,
                `name` varchar(128) NOT NULL,
                `description` text,
                `capabilities` text NOT NULL COMMENT 'JSON-encoded capabilities map',
                `is_system` tinyint(1) NOT NULL DEFAULT 0,
                `created_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

            -- User-to-forum role assignments
            CREATE TABLE IF NOT EXISTS `xp_forum_user_roles` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` int(11) NOT NULL,
                `forum_id` int(11) NOT NULL,
                `role_id` int(11) NOT NULL,
                `assigned_by` int(11) DEFAULT NULL,
                `assigned_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `user_forum_role` (`user_id`, `forum_id`),
                KEY `user_id` (`user_id`),
                KEY `forum_id` (`forum_id`),
                KEY `role_id` (`role_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

            -- User title/badge definition library
            CREATE TABLE IF NOT EXISTS `xp_forum_title_definitions` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `title` varchar(128) NOT NULL,
                `group_name` varchar(64) NOT NULL DEFAULT 'general' COMMENT 'team, development, general, custom',
                `css_class` varchar(64) DEFAULT NULL COMMENT 'Optional CSS class for styling the badge',
                `is_default` tinyint(1) NOT NULL DEFAULT 0,
                `weight` int(11) NOT NULL DEFAULT 0,
                `created_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `group_name` (`group_name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

            -- User-to-title assignments (each user can have up to 2 displayed)
            CREATE TABLE IF NOT EXISTS `xp_forum_user_titles` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` int(11) NOT NULL,
                `title_id` int(11) NOT NULL,
                `is_displayed` tinyint(1) NOT NULL DEFAULT 1,
                `weight` int(11) NOT NULL DEFAULT 0,
                `assigned_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `user_title` (`user_id`, `title_id`),
                KEY `user_id` (`user_id`),
                KEY `title_id` (`title_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";
        
        $statements = array_filter(array_map('trim', explode(';', $schema)));
        foreach ($statements as $stmt) {
            if (!empty($stmt)) {
                $db->query($stmt);
            }
        }
        
        // Seed default role definitions (using raw PDO connection for safety)
        $now = date('Y-m-d H:i:s');
        
        // Forum Admin role - full capabilities
        $db->query(
            "INSERT IGNORE INTO `xp_forum_role_definitions` (`slug`, `name`, `description`, `capabilities`, `is_system`, `created_at`) VALUES (?, ?, ?, ?, ?, ?)",
            ['forum_admin', 'Forum Admin', 'Full control over assigned forums including moderation and settings.',
             json_encode([
                 'view_forum' => true, 'create_topic' => true, 'reply_topic' => true,
                 'edit_own_post' => true, 'delete_own_post' => true,
                 'edit_any_post' => true, 'delete_any_post' => true,
                 'pin_topic' => true, 'lock_topic' => true, 'move_topic' => true,
                 'delete_topic' => true, 'approve_post' => true,
             ]), 1, $now]
        );
        
        // Forum Moderator role
        $db->query(
            "INSERT IGNORE INTO `xp_forum_role_definitions` (`slug`, `name`, `description`, `capabilities`, `is_system`, `created_at`) VALUES (?, ?, ?, ?, ?, ?)",
            ['forum_moderator', 'Forum Moderator', 'Can moderate content in assigned forums.',
             json_encode([
                 'view_forum' => true, 'create_topic' => true, 'reply_topic' => true,
                 'edit_own_post' => true, 'delete_own_post' => true,
                 'edit_any_post' => true, 'delete_any_post' => true,
                 'pin_topic' => true, 'lock_topic' => true,
                 'delete_topic' => true, 'approve_post' => true,
             ]), 1, $now]
        );
        
        // Member role (default)
        $db->query(
            "INSERT IGNORE INTO `xp_forum_role_definitions` (`slug`, `name`, `description`, `capabilities`, `is_system`, `created_at`) VALUES (?, ?, ?, ?, ?, ?)",
            ['member', 'Member', 'Standard forum member with basic read/write access.',
             json_encode([
                 'view_forum' => true, 'create_topic' => true, 'reply_topic' => true,
                 'edit_own_post' => true, 'delete_own_post' => true,
             ]), 1, $now]
        );
        
        // Seed default title definitions
        $defaultTitles = [
            ['XooPress Team', 'team', 'xp-badge-team', true, 0],
            ['Developer', 'development', 'xp-badge-developer', false, 1],
            ['Module Developer', 'development', 'xp-badge-module-dev', false, 2],
            ['Member', 'general', null, true, 10],
            ['Contributor', 'general', 'xp-badge-contributor', false, 3],
            ['Supporter', 'general', 'xp-badge-supporter', false, 4],
            ['VIP', 'general', 'xp-badge-vip', false, 5],
        ];
        
        foreach ($defaultTitles as $i => $title) {
            $db->query(
                "INSERT IGNORE INTO `xp_forum_title_definitions` (`title`, `group_name`, `css_class`, `is_default`, `weight`, `created_at`) VALUES (?, ?, ?, ?, ?, ?)",
                [$title[0], $title[1], $title[2], $title[3] ? 1 : 0, $title[4], $now]
            );
        }
        
        // Insert a default category and forum for demonstration
        $existingCategory = $db->selectOne("SELECT id FROM `xp_forum_categories` LIMIT 1");
        if (!$existingCategory) {
            $db->query("INSERT INTO `xp_forum_categories` (`title`, `description`, `weight`, `created_at`) VALUES ('General', 'General discussion category', 0, NOW())");
            $catId = $db->lastInsertId();
            $db->query("INSERT INTO `xp_forum_forums` (`category_id`, `title`, `description`, `weight`, `created_at`) VALUES ($catId, 'Announcements', 'Site announcements and news', 0, NOW())");
            $db->query("INSERT INTO `xp_forum_forums` (`category_id`, `title`, `description`, `weight`, `created_at`) VALUES ($catId, 'General Discussion', 'Talk about anything', 1, NOW())");
        }
        
        return true;
    },
    'uninstall' => function($container) {
        /** @var \XooPress\Core\Database $db */
        $db = $container->get('db');
        $tables = [
            'xp_forum_categories', 'xp_forum_forums', 'xp_forum_topics', 'xp_forum_posts',
            'xp_forum_read_tracking', 'xp_forum_role_definitions', 'xp_forum_user_roles',
            'xp_forum_title_definitions', 'xp_forum_user_titles'
        ];
        foreach ($tables as $table) {
            $db->query("DROP TABLE IF EXISTS `$table`");
        }
        return true;
    },
];