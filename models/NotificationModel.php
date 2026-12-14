<?php
require_once __DIR__ . '/BaseModel.php';

class NotificationModel extends BaseModel {
    public function getNotifications(?bool $unreadOnly = false): array {
        $sql = "SELECT * FROM `app_notifications`";
        if ($unreadOnly) {
            $sql .= " WHERE `is_read` = 0";
        }
        $sql .= " ORDER BY `timestamp` DESC LIMIT 50";

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll();

        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['read'] = (bool)$r['is_read'];
            return $d;
        }, $rows);
    }

    public function markAsRead(string $id): bool {
        $stmt = $this->db->prepare("UPDATE `app_notifications` SET `is_read` = 1 WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function markAllAsRead(): bool {
        $stmt = $this->db->query("UPDATE `app_notifications` SET `is_read` = 1 WHERE `is_read` = 0");
        return $stmt->execute();
    }

    public function createNotification(array $data): array {
        $id = $data['id'] ?? ('notif-' . time() . rand(100, 999));
        $stmt = $this->db->prepare("
            INSERT INTO `app_notifications` (
                `id`, `type`, `title`, `message`, `timestamp`, `is_read`, `action_url`, `priority`
            ) VALUES (
                :id, :type, :title, :message, :timestamp, :is_read, :action_url, :priority
            )
        ");
        $stmt->execute([
            ':id' => $id,
            ':type' => $data['type'] ?? 'SYSTEM',
            ':title' => $data['title'],
            ':message' => $data['message'],
            ':timestamp' => $data['timestamp'] ?? date('Y-m-d H:i:s'),
            ':is_read' => !empty($data['read']) ? 1 : 0,
            ':action_url' => $data['actionUrl'] ?? $data['action_url'] ?? null,
            ':priority' => $data['priority'] ?? 'MEDIUM',
        ]);

        return self::toCamelCase([
            'id' => $id,
            'type' => $data['type'] ?? 'SYSTEM',
            'title' => $data['title'],
            'message' => $data['message'],
            'timestamp' => $data['timestamp'] ?? date('Y-m-d H:i:s'),
            'read' => false,
            'action_url' => $data['actionUrl'] ?? null,
            'priority' => $data['priority'] ?? 'MEDIUM',
        ]);
    }
}
