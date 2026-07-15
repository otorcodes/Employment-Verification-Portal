<?php
/**
 * includes/flash.php
 *
 * Tiny flash-message helper: set a message before a redirect, read (and
 * clear) it on the page that follows. Used after add/edit/delete actions.
 */

declare(strict_types=1);

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Returns the pending flash message (if any) and clears it. */
function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/** Renders the flash banner HTML, or an empty string if none is pending. */
function flash_render(): string
{
    $flash = flash_get();
    if (!$flash) {
        return '';
    }

    $class = $flash['type'] === 'error' ? 'flash-error' : 'flash-success';
    return '<div class="flash-banner ' . $class . '">' . h($flash['message']) . '</div>';
}
