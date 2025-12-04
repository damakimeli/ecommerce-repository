<?php
/**
 * Feedback system for consistent user notifications across the application
 */

class Feedback {
    private static $instance = null;
    private $messages = [];
    private $sessionKey = 'app_feedback';

    private function __construct() {
        if (isset($_SESSION[$this->sessionKey])) {
            $this->messages = $_SESSION[$this->sessionKey];
            unset($_SESSION[$this->sessionKey]);
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Add a success message
     */
    public function success($message, $title = 'Success') {
        $this->addMessage('success', $message, $title);
    }

    /**
     * Add an error message
     */
    public function error($message, $title = 'Error') {
        $this->addMessage('danger', $message, $title);
    }

    /**
     * Add a warning message
     */
    public function warning($message, $title = 'Warning') {
        $this->addMessage('warning', $message, $title);
    }

    /**
     * Add an info message
     */
    public function info($message, $title = 'Information') {
        $this->addMessage('info', $message, $title);
    }

    /**
     * Add a message to the feedback queue
     */
    private function addMessage($type, $message, $title) {
        $this->messages[] = [
            'type' => $type,
            'message' => $message,
            'title' => $title,
            'timestamp' => time()
        ];
        $_SESSION[$this->sessionKey] = $this->messages;
    }

    /**
     * Get all messages
     */
    public function getMessages() {
        return $this->messages;
    }

    /**
     * Check if there are any messages
     */
    public function hasMessages() {
        return !empty($this->messages);
    }

    /**
     * Clear all messages
     */
    public function clear() {
        $this->messages = [];
        unset($_SESSION[$this->sessionKey]);
    }

    /**
     * Render the feedback messages
     */
    public function render() {
        if (!$this->hasMessages()) {
            return '';
        }

        $output = '';
        foreach ($this->messages as $message) {
            $icon = $this->getIconForType($message['type']);
            $output .= sprintf(
                '<div class="alert alert-%s alert-dismissible fade show" role="alert">
                    <div class="d-flex align-items-center">
                        <div class="me-3">%s</div>
                        <div>
                            <h5 class="alert-heading mb-1">%s</h5>
                            <p class="mb-0">%s</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>',
                htmlspecialchars($message['type']),
                $icon,
                htmlspecialchars($message['title']),
                htmlspecialchars($message['message'])
            );
        }

        return $output;
    }

    /**
     * Get the appropriate icon for the message type
     */
    private function getIconForType($type) {
        return match($type) {
            'success' => '<i class="bi bi-check-circle-fill fs-4"></i>',
            'danger' => '<i class="bi bi-exclamation-circle-fill fs-4"></i>',
            'warning' => '<i class="bi bi-exclamation-triangle-fill fs-4"></i>',
            'info' => '<i class="bi bi-info-circle-fill fs-4"></i>',
            default => '<i class="bi bi-info-circle-fill fs-4"></i>'
        };
    }
}

/**
 * Helper functions for quick access to feedback
 */

function addSuccess($message, $title = 'Success') {
    Feedback::getInstance()->success($message, $title);
}

function addError($message, $title = 'Error') {
    Feedback::getInstance()->error($message, $title);
}

function addWarning($message, $title = 'Warning') {
    Feedback::getInstance()->warning($message, $title);
}

function addInfo($message, $title = 'Information') {
    Feedback::getInstance()->info($message, $title);
}

function renderFeedback() {
    return Feedback::getInstance()->render();
}

function hasFeedback() {
    return Feedback::getInstance()->hasMessages();
}
?> 