<?php
/**
 * LogService - Activity logging
 * Logs to activity_logs table with user_id, action, description, IP
 */

class LogService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Get client IP address
     */
    private function getClientIp(): string
    {
        $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = is_string($_SERVER[$key]) ? trim(explode(',', $_SERVER[$key])[0]) : '';
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return '0.0.0.0';
    }

    /**
     * Log an activity (user_id can be null for system/guest)
     */
    public function log(?int $userId, string $action, ?string $description = null): bool
    {
        $sql = 'INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (:user_id, :action, :description, :ip)';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'user_id'     => $userId,
            'action'      => $action,
            'description' => $description,
            'ip'          => $this->getClientIp(),
        ]);
    }
}
