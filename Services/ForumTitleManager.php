<?php
/**
 * XPForum Title / Badge Manager
 *
 * Manages user title/badge definitions and user-to-title assignments.
 * A user can have up to 2 titles displayed simultaneously on their posts/profile.
 * Titles are display-only badges showing association with the XooPress project.
 */

namespace XPForum\Services;

use XooPress\Core\Database;

class ForumTitleManager
{
    protected Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Maximum number of titles a user can have displayed at once
     */
    const MAX_DISPLAYED_TITLES = 2;

    /**
     * Get all title definitions, ordered by weight
     *
     * @return array
     */
    public function getTitleDefinitions(): array
    {
        return $this->db->select("SELECT * FROM `xp_forum_title_definitions` ORDER BY `weight` ASC, `title` ASC");
    }

    /**
     * Get a title definition by ID
     *
     * @param int $titleId
     * @return array|null
     */
    public function getTitleDefinition(int $titleId): ?array
    {
        return $this->db->selectOne("SELECT * FROM `xp_forum_title_definitions` WHERE `id` = ?", [$titleId]);
    }

    /**
     * Get title groups
     *
     * @return array
     */
    public function getGroups(): array
    {
        return $this->db->select("SELECT DISTINCT `group_name` FROM `xp_forum_title_definitions` ORDER BY `group_name` ASC");
    }

    /**
     * Create a new title definition
     *
     * @param string $title
     * @param string $groupName
     * @param string|null $cssClass
     * @param bool $isDefault
     * @param int $weight
     * @return int|null
     */
    public function createTitleDefinition(string $title, string $groupName = 'general', ?string $cssClass = null, bool $isDefault = false, int $weight = 0): ?int
    {
        return $this->db->insert('xp_forum_title_definitions', [
            'title'      => $title,
            'group_name' => $groupName,
            'css_class'  => $cssClass,
            'is_default' => $isDefault ? 1 : 0,
            'weight'     => $weight,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Delete a title definition (will also remove user assignments)
     *
     * @param int $titleId
     * @return bool
     */
    public function deleteTitleDefinition(int $titleId): bool
    {
        // Remove all user assignments for this title
        $this->db->delete('xp_forum_user_titles', ['title_id' => $titleId]);
        // Delete the definition
        $this->db->delete('xp_forum_title_definitions', ['id' => $titleId]);
        return true;
    }

    /**
     * Assign a title to a user.
     * Enforces the max displayed titles limit.
     *
     * @param int $userId
     * @param int $titleId
     * @param bool $isDisplayed
     * @return array ['success' => bool, 'message' => string]
     */
    public function assignTitleToUser(int $userId, int $titleId, bool $isDisplayed = true): array
    {
        // Check if already assigned
        $existing = $this->db->selectOne(
            "SELECT id FROM `xp_forum_user_titles` WHERE `user_id` = ? AND `title_id` = ?",
            [$userId, $titleId]
        );
        if ($existing) {
            return ['success' => false, 'message' => 'This title is already assigned to the user.'];
        }

        // If displayed, check the limit
        if ($isDisplayed) {
            $displayedCount = $this->db->selectOne(
                "SELECT COUNT(*) AS cnt FROM `xp_forum_user_titles` WHERE `user_id` = ? AND `is_displayed` = 1",
                [$userId]
            );
            if ($displayedCount && (int)$displayedCount['cnt'] >= self::MAX_DISPLAYED_TITLES) {
                // Auto-set to non-displayed if over limit
                $isDisplayed = false;
            }
        }

        // Get the current max weight for this user
        $maxWeight = $this->db->selectOne(
            "SELECT MAX(`weight`) AS mw FROM `xp_forum_user_titles` WHERE `user_id` = ?",
            [$userId]
        );
        $weight = ($maxWeight['mw'] ?? -1) + 1;

        $this->db->insert('xp_forum_user_titles', [
            'user_id'     => $userId,
            'title_id'    => $titleId,
            'is_displayed' => $isDisplayed ? 1 : 0,
            'weight'      => $weight,
            'assigned_at' => date('Y-m-d H:i:s'),
        ]);

        return ['success' => true, 'message' => 'Title assigned successfully.'];
    }

    /**
     * Remove a title assignment from a user
     *
     * @param int $userId
     * @param int $titleId
     * @return bool
     */
    public function unassignTitleFromUser(int $userId, int $titleId): bool
    {
        $this->db->delete('xp_forum_user_titles', ['user_id' => $userId, 'title_id' => $titleId]);
        return true;
    }

    /**
     * Toggle display status of a user title
     *
     * @param int $userId
     * @param int $titleId
     * @param bool $isDisplayed
     * @return array ['success' => bool, 'message' => string]
     */
    public function setTitleDisplayed(int $userId, int $titleId, bool $isDisplayed): array
    {
        if ($isDisplayed) {
            // Check limit
            $displayedCount = $this->db->selectOne(
                "SELECT COUNT(*) AS cnt FROM `xp_forum_user_titles` WHERE `user_id` = ? AND `is_displayed` = 1 AND `title_id` != ?",
                [$userId, $titleId]
            );
            if ($displayedCount && (int)$displayedCount['cnt'] >= self::MAX_DISPLAYED_TITLES) {
                return ['success' => false, 'message' => 'User already has the maximum of ' . self::MAX_DISPLAYED_TITLES . ' displayed titles.'];
            }
        }

        $this->db->update('xp_forum_user_titles', ['is_displayed' => $isDisplayed ? 1 : 0], ['user_id' => $userId, 'title_id' => $titleId]);
        return ['success' => true, 'message' => 'Title display status updated.'];
    }

    /**
     * Get all titles assigned to a user (with definition data)
     *
     * @param int $userId
     * @param bool $onlyDisplayed Only return titles that are set to display
     * @return array
     */
    public function getUserTitles(int $userId, bool $onlyDisplayed = false): array
    {
        $where = 'ut.user_id = ?';
        $params = [$userId];

        if ($onlyDisplayed) {
            $where .= ' AND ut.is_displayed = 1';
        }

        return $this->db->select("
            SELECT ut.*, td.title, td.group_name, td.css_class
            FROM `xp_forum_user_titles` ut
            JOIN `xp_forum_title_definitions` td ON ut.title_id = td.id
            WHERE {$where}
            ORDER BY ut.weight ASC
        ", $params);
    }

    /**
     * Get all users with their assigned titles for a listing
     *
     * @return array
     */
    public function getAllUserTitleAssignments(): array
    {
        return $this->db->select("
            SELECT ut.*, td.title AS title_name, td.group_name, td.css_class, u.username
            FROM `xp_forum_user_titles` ut
            JOIN `xp_forum_title_definitions` td ON ut.title_id = td.id
            LEFT JOIN `xp_users` u ON ut.user_id = u.id
            ORDER BY u.username ASC, ut.weight ASC
        ");
    }

    /**
     * Get users who don't have a specific title (for assignment UI)
     *
     * @param int $titleId
     * @return array
     */
    public function getUsersWithoutTitle(int $titleId): array
    {
        return $this->db->select("
            SELECT u.id, u.username
            FROM `xp_users` u
            WHERE u.id NOT IN (
                SELECT ut.user_id FROM `xp_forum_user_titles` ut WHERE ut.title_id = ?
            )
            ORDER BY u.username ASC
        ", [$titleId]);
    }
}