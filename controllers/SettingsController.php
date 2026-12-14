<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/SettingsModel.php';

class SettingsController {
    private SettingsModel $settingsModel;

    public function __construct() {
        $this->settingsModel = new SettingsModel();
    }

    public function handle(string $subResource, string $method, ?string $id, array $params = [], array $body = []) {
        try {
            switch ($subResource) {
                case 'company':
                case 'company-settings':
                case 'company_settings':
                    if ($method === 'GET') {
                        return Response::success($this->settingsModel->getSettings());
                    }
                    if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
                        return Response::success($this->settingsModel->updateSettings($body), "Settings updated.");
                    }
                    return Response::error("Method not allowed", 405);

                case 'email':
                case 'email-settings':
                case 'gmail':
                    if ($method === 'GET') {
                        return Response::success($this->settingsModel->getEmailSettings());
                    }
                    if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
                        return Response::success($this->settingsModel->updateEmailSettings($body), "Email settings updated successfully.");
                    }
                    return Response::error("Method not allowed", 405);

                case 'send-test-email':
                case 'test-email':
                    if ($method === 'POST') {
                        $emailSettings = $this->settingsModel->getEmailSettings();
                        $to = $body['to'] ?? $emailSettings['toAddresses'] ?? 'admin@mountainenterprises.com';
                        $subject = "Mountain Enterprises BMS - SMTP Test Email";
                        $bodyHtml = "<h3>Test Email Successful</h3><p>Your Gmail / SMTP configuration on Mountain Enterprises BMS is functioning correctly.</p><p>Time: " . date('Y-m-d H:i:s') . "</p>";
                        $res = $this->settingsModel->sendEmail($to, $subject, $bodyHtml, $emailSettings['ccAddresses'] ?? null);
                        return Response::success($res, "Test email dispatched successfully.");
                    }
                    return Response::error("Method not allowed", 405);

                case 'users':
                    if ($method === 'GET') {
                        if ($id) {
                            $user = $this->settingsModel->getUserById($id);
                            return $user ? Response::success($user) : Response::notFound("User not found.");
                        }
                        return Response::success($this->settingsModel->getUsers());
                    }
                    if ($method === 'POST') {
                        if (!empty($body['id']) && $this->settingsModel->getUserById($body['id'])) {
                            return Response::success($this->settingsModel->updateUser($body['id'], $body), "User updated successfully.");
                        }
                        return Response::success($this->settingsModel->createUser($body), "User created successfully.", 201);
                    }
                    if (($method === 'PUT' || $method === 'PATCH')) {
                        $targetId = $id ?: ($body['id'] ?? null);
                        if (!$targetId) {
                            return Response::error("User ID is required for update.", 400);
                        }
                        return Response::success($this->settingsModel->updateUser($targetId, $body), "User updated successfully.");
                    }
                    if ($method === 'DELETE' && $id) {
                        $this->settingsModel->deleteUser($id);
                        return Response::success(['id' => $id], "User deleted successfully.");
                    }
                    return Response::error("Method not allowed", 405);

                case 'numbering':
                case 'document-numbering':
                case 'document_numbering':
                    if ($method === 'GET') {
                        if ($id) {
                            return Response::success(['nextNumber' => $this->settingsModel->getNextNumber($id)]);
                        }
                        return Response::success($this->settingsModel->getDocumentNumbering());
                    }
                    if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
                        $patterns = $body['patterns'] ?? $body;
                        return Response::success($this->settingsModel->saveDocumentNumbering(is_array($patterns) ? $patterns : []), "Document numbering updated.");
                    }
                    return Response::error("Method not allowed", 405);

                default:
                    return Response::notFound("Settings subresource '{$subResource}' not found.");
            }
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
