<?php

final class ActivityLogger
{
    /**
     * Record an application or security event.
     */
    public static function log(
        string $eventType,
        string $description,
        ?int $userId = null,
        string $severity = 'info'
    ): void {
        if (
            !preg_match('/\A[a-zA-Z0-9_.-]{1,100}\z/', $eventType)
        ) {
            throw new InvalidArgumentException(
                'Invalid activity event type.'
            );
        }

        if (
            !in_array($severity, ['info', 'warning', 'critical'], true)
        ) {
            throw new InvalidArgumentException(
                'Invalid activity severity.'
            );
        }

        if ($description === '') {
            throw new InvalidArgumentException(
                'Activity description cannot be empty.'
            );
        }

        if ($userId !== null && $userId < 1) {
            throw new InvalidArgumentException(
                'Invalid user ID.'
            );
        }

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        if (
            !is_string($ipAddress) ||
            filter_var($ipAddress, FILTER_VALIDATE_IP) === false
        ) {
            $ipAddress = null;
        }

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        if (!is_string($userAgent)) {
            $userAgent = null;
        }

        $description = substr($description, 0, 500);

        if ($userAgent !== null) {
            $userAgent = substr($userAgent, 0, 255);
        }

        $db = Database::connect();

        $query = $db->prepare(
            "INSERT INTO activity_logs (
                user_id,
                event_type,
                description,
                ip_address,
                user_agent,
                severity
            ) VALUES (
                :user_id,
                :event_type,
                :description,
                :ip_address,
                :user_agent,
                :severity
            )"
        );

        $query->execute([
            'user_id' => $userId,
            'event_type' => $eventType,
            'description' => $description,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'severity' => $severity,
        ]);
    }

    private function __construct()
    {
    }
}