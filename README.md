# XPForum

A full-featured forum module for XooPress CMS with role-based permissions, user titles/badges, and sub-forum support. Originally based on NewBB.

## Features

- **Multi-level Forum Hierarchy** — Categories and forums with sub-forum support via `parent_id`
- **Topics & Posts** — Full topic creation, editing, deletion, pinning/stickying, and locking
- **Read Tracking** — Per-user topic read/unread state tracking
- **Role-Based Permissions** — Granular capability sets (view, create, reply, edit, delete, pin, lock, approve, move)
  - System-defined roles: `Forum Admin`, `Forum Moderator`, `Member`
  - Custom roles can be created via the admin panel
- **User Titles & Badges** — Assignable display titles/badges with CSS styling support
  - Pre-seeded titles: XooPress Team, Developer, Module Developer, Member, Contributor, Supporter, VIP
  - Users can display up to 2 titles simultaneously
- **Admin Dashboard** — Full management interface for categories, forums, roles, and titles

## Requirements

- PHP >= 8.0
- MySQL 5.7+ or MariaDB 10.2+
- XooPress CMS

## Installation

1. Copy the `XPForum` directory into your XooPress `modules/` directory.
2. The module auto-installs on first load, creating all required database tables and seeding default roles and titles.

## Database Schema

The installer creates the following tables:

| Table | Purpose |
|---|---|
| `xp_forum_categories` | Top-level category groupings |
| `xp_forum_forums` | Individual forums and sub-forums |
| `xp_forum_topics` | Discussion topics within forums |
| `xp_forum_posts` | Individual post content within topics |
| `xp_forum_read_tracking` | Per-user topic read state |
| `xp_forum_role_definitions` | Role capability definitions |
| `xp_forum_user_roles` | User-to-role assignments per forum |
| `xp_forum_title_definitions` | Title/badge definition library |
| `xp_forum_user_titles` | User-to-title assignments |

## Routes

### Public

| Method | Path | Description |
|---|---|---|
| GET | `/forum` | Forum index |
| GET | `/forum/forum/:id` | View a forum and its topics |
| GET | `/forum/topic/:id` | View a topic and its posts |
| GET | `/forum/create-topic/:forum_id` | Topic creation form |
| POST | `/forum/create-topic` | Create a new topic |
| POST | `/forum/topic/:id/post` | Add a post to a topic |
| POST | `/forum/post/:id/edit` | Edit a post |
| POST | `/forum/topic/:id/delete` | Delete a topic |
| POST | `/forum/topic/:id/pin` | Toggle topic pin/sticky |
| POST | `/forum/topic/:id/lock` | Toggle topic lock |
| POST | `/forum/post/:id/delete` | Delete a post |

### Admin

All admin routes are prefixed with `/admin` and require admin privileges.

| Method | Path | Description |
|---|---|---|
| GET | `/admin/forum` | Forum admin dashboard |
| GET | `/admin/forum/categories` | Manage categories |
| POST | `/admin/forum/category/save` | Create/update a category |
| POST | `/admin/forum/category/delete` | Delete a category |
| GET | `/admin/forum/forums` | Manage forums |
| POST | `/admin/forum/forum/save` | Create/update a forum |
| POST | `/admin/forum/forum/delete` | Delete a forum |
| GET | `/admin/forum/roles` | Manage roles |
| POST | `/admin/forum/roles/assign` | Assign a role to a user |
| POST | `/admin/forum/roles/remove` | Unassign a role from a user |
| GET | `/admin/forum/titles` | Manage titles/badges |
| POST | `/admin/forum/titles/save` | Create/update a title |
| POST | `/admin/forum/titles/delete` | Delete a title |
| POST | `/admin/forum/titles/assign` | Assign a title to a user |
| POST | `/admin/forum/titles/unassign` | Unassign a title from a user |

## Permissions Model

Each role definition contains a JSON-encoded capabilities map. The available capabilities are:

| Capability | Description |
|---|---|
| `view_forum` | View the forum and its contents |
| `create_topic` | Create new topics |
| `reply_topic` | Reply to existing topics |
| `edit_own_post` | Edit one's own posts |
| `delete_own_post` | Delete one's own posts |
| `edit_any_post` | Edit any user's posts (moderation) |
| `delete_any_post` | Delete any user's posts (moderation) |
| `pin_topic` | Pin/unpin (sticky) topics |
| `lock_topic` | Lock/unlock topics |
| `move_topic` | Move topics between forums |
| `delete_topic` | Delete entire topics |
| `approve_post` | Approve pending posts |

## File Structure

```
XPForum/
├── module.php                          # Module manifest, routes, install/uninstall
├── Controllers/
│   ├── AdminController.php             # Admin panel controller
│   ├── ForumController.php             # Public forum browsing controller
│   └── TopicController.php             # Topic & post management controller
├── Services/
│   ├── ForumHelperTrait.php            # Shared helper methods (404, redirect, flash)
│   ├── ForumPermissions.php            # Permission checking service
│   ├── ForumRoleManager.php            # Role assignment management
│   └── ForumTitleManager.php           # Title/badge management
└── views/
    └── forum/
        ├── index.php                   # Forum index view
        ├── forum.php                   # Single forum view
        ├── topic.php                   # Topic view
        ├── create_topic.php            # Topic creation form
        ├── error.php                   # Error page
        └── admin/
            ├── dashboard.php           # Admin dashboard
            ├── categories.php          # Category management
            ├── forums.php              # Forum management
            ├── roles.php               # Role management
            └── titles.php              # Title/badge management
```

## Uninstallation

The module's uninstall routine drops all `xp_forum_*` tables. Navigate to the XooPress module manager and uninstall XPForum, or trigger the uninstall callback programmatically.

## License

See the [LICENSE](LICENSE) file for details.