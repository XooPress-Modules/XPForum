<?php
/**
 * XPForum Helper Trait
 *
 * Provides common helper methods used across XPForum controllers.
 * These methods may not exist on all framework versions of the base Controller.
 */

namespace XPForum\Services;

trait ForumHelperTrait
{
    /**
     * Return a 404 response
     *
     * @return string
     */
    protected function notFound(): string
    {
        http_response_code(404);
        return $this->view('forum/error', [
            'title'   => 'Not Found',
            'message' => 'The requested page could not be found.',
        ]);
    }

    /**
     * Redirect back to the previous page
     *
     * @return $this
     */
    protected function redirectBack(): static
    {
        $url = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($url);
        return $this;
    }

    /**
     * Set a flash message for the next request
     *
     * @param string $type success|error|info
     * @param string $message
     * @return $this
     */
    protected function with(string $type, string $message): static
    {
        $_SESSION['xpforum_flash'] = [
            'type'    => $type,
            'message' => $message,
        ];
        return $this;
    }

    /**
     * Render a simple error page view
     *
     * @param string $message
     * @return string
     */
    protected function showError(string $message): string
    {
        return $this->view('forum/error', [
            'title'   => 'Error',
            'message' => $message,
        ]);
    }
}