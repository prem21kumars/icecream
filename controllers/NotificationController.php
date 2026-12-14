<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../models/NotificationModel.php';

class NotificationController {
    private NotificationModel $notificationModel;

    public function __construct() {
        $this->notificationModel = new NotificationModel();
    }

    public function handle(string $method, ?string $id, array $params = [], array $body = []) {
        try {
            $action = $params['action'] ?? null;

            switch ($method) {
                case 'GET':
                    $unreadOnly = !empty($params['unread']);
                    return Response::success($this->notificationModel->getNotifications($unreadOnly));

                case 'POST':
                    if ($id && $action === 'read') {
                        $this->notificationModel->markAsRead($id);
                        return Response::success(['id' => $id], "Notification marked as read.");
                    }
                    if ($action === 'read-all') {
                        $this->notificationModel->markAllAsRead();
                        return Response::success(null, "All notifications marked as read.");
                    }
                    $created = $this->notificationModel->createNotification($body);
                    return Response::success($created, "Notification created.", 201);

                default:
                    return Response::error("Method not allowed", 405);
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
