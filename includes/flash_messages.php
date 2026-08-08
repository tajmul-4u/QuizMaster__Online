<?php
/**
 * includes/flash_messages.php
 * ---------------------------
 * One-time status messages shown to the user after an action
 * (for example "Registration successful" or "Invalid email").
 *
 * A flash message is stored in $_SESSION for one request, then removed
 * the next time it is displayed.
 */

/**
 * Store a flash message in the session.
 *
 * @param string $message  The text to show.
 * @param string $type     One of: success, error, warning, info.
 */
function setFlashMessage(string $message, string $type = 'info'): void
{
    // Keep many messages in an array so multiple actions can each add one.
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = [
        'message' => $message,
        'type'    => $type,
    ];
}

/**
 * Return all flash messages and clear them from the session
 * so they only show once.
 *
 * @return array  List of ['message' => ..., 'type' => ...] arrays.
 */
function getFlashMessages(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Print all flash messages as HTML alert boxes.
 * Call this in the layout where you want the messages to appear.
 *
 * @return string
 */
function displayFlashMessages(): string
{
    $messages = getFlashMessages();
    if (empty($messages)) {
        return '';
    }

    $html = '';
    foreach ($messages as $msg) {
        $type    = escape($msg['type']);
        $text    = escape($msg['message']);
        $html   .= "<div class=\"alert alert-{$type}\" role=\"alert\">{$text}</div>";
    }
    return $html;
}
