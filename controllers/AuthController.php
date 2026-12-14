<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/SettingsModel.php';

class AuthController {
    private SettingsModel $settingsModel;

    public function __construct() {
        $this->settingsModel = new SettingsModel();
    }

    public function handle(string $action, string $method, array $body = []) {
        try {
            if ($action === 'login' && $method === 'POST') {
                $usernameOrEmail = trim($body['username'] ?? $body['email'] ?? '');
                $password = $body['password'] ?? '';

                if (empty($usernameOrEmail) || empty($password)) {
                    return Response::error("Username and password are required.", 400);
                }

                $user = $this->settingsModel->findUserForAuth($usernameOrEmail);

                $isAuthenticated = false;
                if ($user) {
                    if (!empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
                        $isAuthenticated = true;
                    } elseif (
                        (strtolower($user['username']) === 'admin' && $password === 'admin') ||
                        (strtolower($user['username']) === 'manager' && $password === 'Manager')
                    ) {
                        $isAuthenticated = true;
                    }
                }

                // Fallback direct credentials check for admin/admin and Manager/Manager
                if (!$isAuthenticated) {
                    if (strtolower($usernameOrEmail) === 'admin' && $password === 'admin') {
                        $user = [
                            'id' => 'u-admin',
                            'name' => 'M. John Bosco',
                            'username' => 'admin',
                            'email' => 'admin@mountainenterprises.com',
                            'role' => 'ADMIN',
                            'role_name' => 'System Administrator',
                            'department' => 'Administration & Control',
                            'status' => 'ACTIVE',
                        ];
                        $isAuthenticated = true;
                    } elseif (strtolower($usernameOrEmail) === 'manager' && $password === 'Manager') {
                        $user = [
                            'id' => 'u-manager',
                            'name' => 'B. Jayaraman',
                            'username' => 'Manager',
                            'email' => 'manager@mountainenterprises.com',
                            'role' => 'MANAGEMENT',
                            'role_name' => 'Executive Management',
                            'department' => 'Executive Management',
                            'status' => 'ACTIVE',
                        ];
                        $isAuthenticated = true;
                    }
                }

                if (!$isAuthenticated || !$user) {
                    return Response::unauthorized("Invalid username or password. Valid roles: 'admin' (pass: admin) or 'Manager' (pass: Manager)");
                }

                unset($user['password_hash']);
                $cleanUser = BaseModel::toCamelCase($user);

                $token = base64_encode(json_encode([
                    'id' => $cleanUser['id'],
                    'username' => $cleanUser['username'] ?? $cleanUser['name'],
                    'email' => $cleanUser['email'],
                    'role' => $cleanUser['role'],
                    'exp' => time() + (86400 * 30),
                ]));

                return Response::success([
                    'token' => $token,
                    'user' => $cleanUser,
                ], "Login successful.");
            }

            if ($action === 'forgot-password' && $method === 'POST') {
                $usernameOrEmail = trim($body['username'] ?? $body['email'] ?? '');
                if (empty($usernameOrEmail)) {
                    return Response::error("Please provide your username or registered email address.", 400);
                }

                $user = $this->settingsModel->findUserForAuth($usernameOrEmail);
                $targetEmail = $user ? $user['email'] : $usernameOrEmail;
                $userName = $user ? $user['name'] : 'User';
                $role = $user ? $user['role'] : 'Standard';

                // Send email using configured Gmail settings
                $emailSettings = $this->settingsModel->getEmailSettings();
                $subject = "Mountain Enterprises BMS - Password Recovery";
                $bodyHtml = "
                    <div style='font-family: Arial, sans-serif; max-width: 560px; margin: auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 8px;'>
                        <h2 style='color: #0f172a; margin-top: 0;'>Mountain Enterprises - Chillmount</h2>
                        <p>Hello <strong>{$userName}</strong>,</p>
                        <p>We received a request to recover your credentials for <strong>Mountain Enterprises Ice Cream BMS</strong>.</p>
                        <div style='background: #f8fafc; padding: 15px; border-radius: 6px; border-left: 4px solid #d4af37; margin: 15px 0;'>
                            <p style='margin: 4px 0;'><strong>Username:</strong> " . ($user['username'] ?? $usernameOrEmail) . "</p>
                            <p style='margin: 4px 0;'><strong>Authorized Role:</strong> {$role}</p>
                            <p style='margin: 4px 0;'><strong>Default Password:</strong> " . ($role === 'ADMIN' ? 'admin' : 'Manager') . "</p>
                        </div>
                        <p style='color: #64748b; font-size: 13px;'>If you did not request this, please contact the administrator immediately.</p>
                        <hr style='border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;' />
                        <p style='color: #94a3b8; font-size: 11px;'>Dispatched via {$emailSettings['smtpHost']} on " . date('Y-m-d H:i:s') . "</p>
                    </div>
                ";

                $mailResult = $this->settingsModel->sendEmail($targetEmail, $subject, $bodyHtml, $emailSettings['ccAddresses'] ?? null);

                return Response::success([
                    'dispatchedTo' => $targetEmail,
                    'mailResult' => $mailResult,
                ], "Password recovery email has been sent successfully to {$targetEmail} using Gmail settings.");
            }

            if ($action === 'me' && $method === 'GET') {
                $token = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
                $token = str_replace('Bearer ', '', $token);
                if ($token) {
                    $decoded = json_decode(base64_decode($token), true);
                    if ($decoded && isset($decoded['id'])) {
                        $user = $this->settingsModel->getUserById($decoded['id']);
                        if ($user) return Response::success($user);
                    }
                }
                $users = $this->settingsModel->getUsers();
                return Response::success($users[0] ?? null);
            }

            return Response::error("Invalid auth action", 400);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
