<?php
/**
 * Authentication Middleware
 */
class AuthMiddleware {
    public static function handle(): ?array {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

        if (!empty($authHeader) && preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
            // If token is JWT or session token, decode or look up
            // For now, accept valid token or load default session user
            return [
                'token' => $token,
                'userId' => 'u-1',
                'name' => 'M. John Bosco',
                'role' => 'ADMIN',
            ];
        }

        // Allow guest or demo token
        return null;
    }
}
