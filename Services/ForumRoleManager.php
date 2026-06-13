<?php
/**
 * XPForum Role Manager
 *
 * Manages forum-level role definitions and user-to-forum role assignments.
 * Each user can have exactly one role per forum, determined by xp_forum_user_roles.
 * If no assignment exists, the default "member" role is used.
 */

namespace XPForum\Services;

use XooPress\Core\Database;

class ForumRoleManager
{
    protected Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Get all role definitions
     *
     * @return array
     */
    public function getRoleDefinitions(): array
    {
        return $this->db->select("SELECT * FROM `xp_forum_role_definitions` ORDER BY `id` ASC");
    }

    /**
     * Get a role definition by ID
     *
     * @param int $roleId
     * @return array|null
     */
    public function getRoleDefinition(int $roleId): ?array
    {
        return $this->db->selectOne("SELECT * FROM `xp_forum_role_definitions` WHERE `id` = ?", [$roleId]);
    }

    /**
     * Get a role definition by slug
     *
     * @param string $slug
     * @return array|null
     */
    public function getRoleBySlug(string $slug): ?array
    {
        return $this->db->selectOne("SELECT * FROM `xp_forum_role_definitions` WHERE `slug` = ?", [$slug]);
    }

    /**
     * Get the capabilities (decoded JSON) for a role definition
     *
     * @param array $roleDefinition
     * @return array
     */
    public function getRoleCapabilities(array $roleDefinition): array
    {
        $caps = $roleDefinition['capabilities'] ?? '{}';
        if (is_string($caps)) {
            return json_decode($caps, true) ?: [];
        }
        return $caps ?: [];
    }

    /**
     * Create a new role definition
     *
     * @param string $slug
     * @param string $name
     * @param string $description
     * @param array $capabilities
     * @param bool $isSystem
     * @return int|null Insert ID or null on failure
     */
    public function createRoleDefinition(string $slug, string $name, string $description, array $capabilities, bool $isSystem = false): ?int
    {
        $exists = $this->db->selectOne("SELECT id FROM `xp_forum_role_definitions` WHERE `slug` = ?", [$slug]);
        if ($exists) {
            return null;
        }

        return $this->db->insert('xp_forum_role_definitions', [
            'slug'        => $slug,
            'name'        => $name,
            'description' => $description,
            'capabilities' => json_encode($capabilities),
            'is_system'   => $isSystem ? 1 : 0,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Get the effective role for a user in a given forum.
     * Falls back to "member" if no specific assignment.
     *
     * @param int $userId
     * @param int $forumId
     * @return array ['role' => array, 'assignment' => array|null]
     */
    public function getUserRoleInForum(int $userId, int $forumId): array
    {
        $assignment = $this->db->selectOne("
            SELECT r.*, ur.id AS assignment_id, ur.assigned_by, ur.assigned_at
            FROM `xp_forum_user_roles` ur
            JOIN `xp_forum_role_definitions` r ON ur.role_id = r.id
            WHERE ur.user_id = ? AND ur.forum_id = ?
        ", [$userId, $forumId]);

        if ($assignment) {
            return [
                'role'       => $assignment,
                'assignment' => $assignment,
            ];
        }

        // Fall back to default "member" role
        $memberRole = $this->getRoleBySlug('member');
        return [
            'role'       => $memberRole,
            'assignment' => null,
        ];
    }

    /**
     * Get all users assigned a role in a specific forum (with user info)
     *
     * @param int $forumId
     * @return array
     */
    public function getForumRoleAssignments(int $forumId): array
    {
        return $this->db->select("
            SELECT ur.*, r.name AS role_name, r.slug AS role_slug, u.username, u.email
            FROM `xp_forum_user_roles` ur
            JOIN `xp_forum_role_definitions` r ON ur.role_id = r.id
            LEFT JOIN `xp_users` u ON ur.user_id = u.id
            WHERE ur.forum_id = ?
            ORDER BY u.username ASC
        ", [$forumId]);
    }

    /**
     * Get all forum role assignments for a specific user
     *
     * @param int $userId
     * @return array
     */
    public function getUserAssignments(int $userId): array
    {
        return $this->db->select("
            SELECT ur.*, r.name AS role_name, r.slug AS role_slug, f.title AS forum_title
            FROM `xp_forum_user_roles` ur
            JOIN `xp_forum_role_definitions` r ON ur.role_id = r.id
            LEFT JOIN `xp_forum_forums` f ON ur.forum_id = f.id
            WHERE ur.user_id = ?
        ", [$userId]);
    }

    /**
     * Assign a role to a user in a specific forum.
     * Replaces any existing assignment (each user has one role per forum).
     *
     * @param int $userId
     * @param int $forumId
     * @param int $roleId
     * @param int|null $assignedBy
     * @return bool
     */
    public function assignRole(int $userId, int $forumId, int $roleId, ?int $assignedBy = null): bool
    {
        // Remove any existing assignment for this user+forum
        $this->db->delete('xp_forum_user_roles', ['user_id' => $userId, 'forum_id' => $forumId]);

        // Insert new assignment
        $this->db->insert('xp_forum_user_roles', [
            'user_id'    => $userId,
            'forum_id'   => $forumId,
            'role_id'    => $roleId,
            'assigned_by' => $assignedBy,
            'assigned_at' => date('Y-m-d H:i:s'),
        ]);

        return true;
    }

    /**
     * Remove a role assignment
     *
     * @param int $userId
     * @param int $forumId
     * @return bool
     */
    public function removeRole(int $userId, int $forumId): bool
    {
        $this->db->delete('xp_forum_user_roles', ['user_id' => $userId, 'forum_id' => $forumId]);
        return true;
    }

    /**
     * Check if a user has a specific capability in a forum.
     * Site administrators bypass all checks.
     *
     * @param int $userId
     * @param string $userRole Core user role (e.g. 'administrator')
     * @param int $forumId
     * @param string $capability
     * @return bool
     */
    public function userHasCapability(int $userId, string $userRole, int $forumId, string $capability): bool
    {
        // Site administrators have all capabilities
        if ($userRole === 'administrator' || $userRole === 'admin') {
            return true;
        }

        $result = $this->getUserRoleInForum($userId, $forumId);
        if (!$result['role']) {
            return false;
        }

        $capabilities = $this->getRoleCapabilities($result['role']);
        return isset($capabilities[$capability]) && $capabilities[$capability] === true;
    }
}