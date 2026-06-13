<?php
/**
 * XPForum Central Permission Checker
 *
 * Integrates the core XooPress Capabilities system with forum-specific
 * role assignments. Usage pattern:
 *
 *   $perms = new ForumPermissions($db);
 *   if ($perms->userCan($currentUser, 'pin_topic', $forumId)) { ... }
 *
 * Resolution order:
 *   1. If user is a site administrator -> ALLOW all
 *   2. If user has a forum-specific role assignment -> check its capabilities
 *   3. Fall back to default "member" role capabilities
 */

namespace XPForum\Services;

use XooPress\Core\Database;
use XooPress\Core\Capabilities;

class ForumPermissions
{
    protected Database $db;
    protected ForumRoleManager $roleManager;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->roleManager = new ForumRoleManager($db);
    }

    /**
     * Check if a user can perform a specific action in a forum.
     *
     * @param array|null $user The current user array (from session, must contain 'id' and 'role')
     * @param string $capability Forum capability (e.g. 'pin_topic', 'edit_any_post')
     * @param int $forumId The forum ID to check against
     * @return bool
     */
    public function userCan(?array $user, string $capability, int $forumId): bool
    {
        if ($user === null) {
            return false;
        }

        $userId = (int)($user['id'] ?? 0);
        $userRole = $user['role'] ?? 'subscriber';

        // Step 1: Check core site-wide capabilities first
        // Site administrators can do everything
        if (Capabilities::userCan($user, 'manage_options')) {
            return true;
        }

        // Step 2: Check forum-specific role
        return $this->roleManager->userHasCapability($userId, $userRole, $forumId, $capability);
    }

    /**
     * Check if user can perform an action in a topic's parent forum.
     * Convenience method.
     *
     * @param array|null $user
     * @param string $capability
     * @param int $topicId
     * @return bool
     */
    public function userCanOnTopic(?array $user, string $capability, int $topicId): bool
    {
        $topic = $this->db->selectOne("SELECT forum_id FROM `xp_forum_topics` WHERE id = ?", [$topicId]);
        if (!$topic) {
            return false;
        }
        return $this->userCan($user, $capability, (int)$topic['forum_id']);
    }

    /**
     * Get the user's displayed forum role name for a specific forum
     *
     * @param int $userId
     * @param int $forumId
     * @return string|null
     */
    public function getUserForumRoleName(int $userId, int $forumId): ?string
    {
        $result = $this->roleManager->getUserRoleInForum($userId, $forumId);
        return $result['role']['name'] ?? null;
    }

    /**
     * Get a list of forum capabilities a user has in a specific forum
     *
     * @param array|null $user
     * @param int $forumId
     * @return array
     */
    public function getUserCapabilities(?array $user, int $forumId): array
    {
        if ($user === null) {
            return [];
        }

        $userId = (int)($user['id'] ?? 0);
        $userRole = $user['role'] ?? 'subscriber';

        // Site administrators get all capabilities
        if (Capabilities::userCan($user, 'manage_options')) {
            return [
                'view_forum' => true, 'create_topic' => true, 'reply_topic' => true,
                'edit_own_post' => true, 'delete_own_post' => true,
                'edit_any_post' => true, 'delete_any_post' => true,
                'pin_topic' => true, 'lock_topic' => true, 'move_topic' => true,
                'delete_topic' => true, 'approve_post' => true,
                'is_admin' => true,
            ];
        }

        $result = $this->roleManager->getUserRoleInForum($userId, $forumId);
        if (!$result['role']) {
            return [];
        }

        $caps = $this->roleManager->getRoleCapabilities($result['role']);
        $caps['is_admin'] = ($result['role']['slug'] === 'forum_admin');
        $caps['is_moderator'] = ($result['role']['slug'] === 'forum_moderator');
        return $caps;
    }
}