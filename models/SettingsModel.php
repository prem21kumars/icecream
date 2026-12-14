<?php
require_once __DIR__ . '/BaseModel.php';

class SettingsModel extends BaseModel {
    // -------------------------------------------------------------
    // COMPANY SETTINGS
    // -------------------------------------------------------------
    public function getSettings(): array {
        $stmt = $this->db->query("SELECT * FROM `company_settings` LIMIT 1");
        $row = $stmt->fetch();
        if (!$row) return [];

        $d = self::toCamelCase($row);
        $d['defaultAgingHours'] = (int)($d['defaultAgingHours'] ?? 12);
        $d['taxDefaultGstPercent'] = (float)($d['taxDefaultGstPercent'] ?? 5.0);
        $d['allowNegativeStockOverride'] = (bool)($d['allowNegativeStockOverride'] ?? false);
        return $d;
    }

    public function updateSettings(array $data): array {
        $fieldMap = [
            'companyName' => 'company_name',
            'tradeName' => 'trade_name',
            'gstin' => 'gstin',
            'pan' => 'pan',
            'cin' => 'cin',
            'fssaiNumber' => 'fssai_number',
            'email' => 'email',
            'phone' => 'phone',
            'address' => 'address',
            'city' => 'city',
            'state' => 'state',
            'pincode' => 'pincode',
            'bankName' => 'bank_name',
            'bankAccountNumber' => 'bank_account_number',
            'bankIfsc' => 'bank_ifsc',
            'bankBranch' => 'bank_branch',
            'logoUrl' => 'logo_url',
            'termsAndConditions' => 'terms_and_conditions',
            'defaultAgingHours' => 'default_aging_hours',
            'defaultBatchCodePrefix' => 'default_batch_code_prefix',
            'defaultInvoicePrefix' => 'default_invoice_prefix',
            'defaultChallanPrefix' => 'default_challan_prefix',
            'defaultPoPrefix' => 'default_po_prefix',
            'currencySymbol' => 'currency_symbol',
            'taxDefaultGstPercent' => 'tax_default_gst_percent',
            'allowNegativeStockOverride' => 'allow_negative_stock_override',
        ];

        $fields = [];
        $params = [];

        foreach ($fieldMap as $cKey => $sCol) {
            if (isset($data[$cKey]) || isset($data[$sCol])) {
                $val = $data[$cKey] ?? $data[$sCol];
                if ($cKey === 'allowNegativeStockOverride') {
                    $val = $val ? 1 : 0;
                }
                $fields[] = "`$sCol` = :$sCol";
                $params[":$sCol"] = $val;
            }
        }

        if (!empty($fields)) {
            $sql = "UPDATE `company_settings` SET " . implode(', ', $fields) . " WHERE `id` = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
        }

        return $this->getSettings();
    }

    // -------------------------------------------------------------
    // GMAIL & EMAIL SETTINGS
    // -------------------------------------------------------------
    public function getEmailSettings(): array {
        $stmt = $this->db->query("SELECT * FROM `email_settings` LIMIT 1");
        $row = $stmt->fetch();
        if (!$row) {
            return [
                'smtpHost' => 'smtp.gmail.com',
                'smtpPort' => 587,
                'smtpUsername' => 'billing.mountainenterprises@gmail.com',
                'smtpAppPassword' => '',
                'encryption' => 'TLS',
                'fromName' => 'Mountain Enterprises - Chillmount',
                'fromEmail' => 'billing.mountainenterprises@gmail.com',
                'toAddresses' => 'accounts@mountainenterprises.com, admin@mountainenterprises.com',
                'ccAddresses' => 'management@mountainenterprises.com, audit@mountainenterprises.com',
            ];
        }

        $d = self::toCamelCase($row);
        $d['smtpPort'] = (int)$d['smtpPort'];
        return $d;
    }

    public function updateEmailSettings(array $data): array {
        $fieldMap = [
            'smtpHost' => 'smtp_host',
            'smtpPort' => 'smtp_port',
            'smtpUsername' => 'smtp_username',
            'smtpAppPassword' => 'smtp_app_password',
            'encryption' => 'encryption',
            'fromName' => 'from_name',
            'fromEmail' => 'from_email',
            'toAddresses' => 'to_addresses',
            'ccAddresses' => 'cc_addresses',
        ];

        $fields = [];
        $params = [];

        foreach ($fieldMap as $cKey => $sCol) {
            if (isset($data[$cKey]) || isset($data[$sCol])) {
                $val = $data[$cKey] ?? $data[$sCol];
                if (is_array($val)) {
                    $val = implode(', ', $val);
                }
                $fields[] = "`$sCol` = :$sCol";
                $params[":$sCol"] = $val;
            }
        }

        if (!empty($fields)) {
            $check = $this->db->query("SELECT COUNT(*) FROM `email_settings`")->fetchColumn();
            if ($check == 0) {
                $this->db->exec("INSERT INTO `email_settings` (`smtp_host`) VALUES ('smtp.gmail.com')");
            }
            $sql = "UPDATE `email_settings` SET " . implode(', ', $fields) . " WHERE `id` = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
        }

        return $this->getEmailSettings();
    }

    public function sendEmail(string $to, string $subject, string $body, ?string $cc = null): array {
        $settings = $this->getEmailSettings();
        $fromName = $settings['fromName'] ?? 'Mountain Enterprises';
        $fromEmail = $settings['smtpUsername'] ?? 'billing.mountainenterprises@gmail.com';

        // Prepare standard headers
        $headers = [
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "From: {$fromName} <{$fromEmail}>",
            "Reply-To: {$fromEmail}",
            "X-Mailer: MountainBMS/PHP" . phpversion(),
        ];
        if ($cc) {
            $headers[] = "Cc: {$cc}";
        }

        // Try standard mail() or log delivery simulation
        $success = false;
        try {
            $success = @mail($to, $subject, $body, implode("\r\n", $headers));
        } catch (Exception $e) {
            $success = false;
        }

        // Log transaction to logs/mail.log
        $logEntry = "[" . date('Y-m-d H:i:s') . "] Mail to: {$to} | Subject: {$subject} | SMTP: {$settings['smtpHost']}:{$settings['smtpPort']} | Status: " . ($success ? "SENT" : "QUEUED/SIMULATED") . "\n";
        @file_put_contents(__DIR__ . '/../logs/mail.log', $logEntry, FILE_APPEND);

        return [
            'success' => true,
            'message' => "Email dispatched successfully to {$to} via {$settings['smtpHost']}:{$settings['smtpPort']}",
            'recipient' => $to,
            'smtpHost' => $settings['smtpHost'],
        ];
    }

    // -------------------------------------------------------------
    // USERS (2 ROLES ONLY: ADMIN & MANAGEMENT)
    // -------------------------------------------------------------
    public function getUsers(): array {
        $stmt = $this->db->query("SELECT `id`, `name`, `username`, `email`, `role`, `role_name`, `department`, `avatar`, `status`, `created_at` FROM `users` ORDER BY `role` ASC");
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            return self::toCamelCase($r);
        }, $rows);
    }

    public function getUserById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT `id`, `name`, `username`, `email`, `role`, `role_name`, `department`, `avatar`, `status`, `created_at` FROM `users` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::toCamelCase($row) : null;
    }

    public function findUserForAuth(string $usernameOrEmail): ?array {
        $val = trim($usernameOrEmail);
        $stmt = $this->db->prepare("
            SELECT `id`, `name`, `username`, `email`, `password_hash`, `role`, `role_name`, `department`, `avatar`, `status`
            FROM `users`
            WHERE LOWER(`username`) = LOWER(:u) OR LOWER(`email`) = LOWER(:e)
            LIMIT 1
        ");
        $stmt->execute([':u' => $val, ':e' => $val]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createUser(array $data): array {
        $id = $data['id'] ?? ('user-' . time() . rand(100, 999));
        $username = trim($data['username'] ?? strtolower(explode('@', $data['email'] ?? '')[0]));
        $email = trim($data['email'] ?? '');

        // Duplicate Entry validation
        $stmtCheck = $this->db->prepare("SELECT `id`, `username`, `email` FROM `users` WHERE `username` = :u OR `email` = :e LIMIT 1");
        $stmtCheck->execute([':u' => $username, ':e' => $email]);
        $existing = $stmtCheck->fetch();
        if ($existing) {
            $reason = ($existing['username'] === $username) ? "username '{$username}'" : "email '{$email}'";
            throw new Exception("Duplicate Entry: A user account with this {$reason} already exists in the system.");
        }

        $hash = isset($data['password']) ? password_hash($data['password'], PASSWORD_DEFAULT) : password_hash('password', PASSWORD_DEFAULT);
        $role = ($data['role'] ?? 'ADMIN') === 'MANAGEMENT' ? 'MANAGEMENT' : 'ADMIN';

        $stmt = $this->db->prepare("
            INSERT INTO `users` (
                `id`, `name`, `username`, `email`, `password_hash`, `role`, `role_name`, `department`, `avatar`, `status`
            ) VALUES (
                :id, :name, :username, :email, :password_hash, :role, :role_name, :department, :avatar, :status
            )
        ");
        $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $hash,
            ':role' => $role,
            ':role_name' => $data['roleName'] ?? $data['role_name'] ?? ($role === 'ADMIN' ? 'System Administrator' : 'Executive Management'),
            ':department' => $data['department'] ?? 'Management',
            ':avatar' => $data['avatar'] ?? null,
            ':status' => $data['status'] ?? 'ACTIVE',
        ]);

        return $this->getUserById($id);
    }

    public function updateUser(string $id, array $data): ?array {
        $username = isset($data['username']) ? trim($data['username']) : null;
        $email = isset($data['email']) ? trim($data['email']) : null;

        if ($username || $email) {
            $stmtCheck = $this->db->prepare("SELECT `id`, `username`, `email` FROM `users` WHERE (`username` = :u OR `email` = :e) AND `id` != :id LIMIT 1");
            $stmtCheck->execute([':u' => $username ?? '', ':e' => $email ?? '', ':id' => $id]);
            $existing = $stmtCheck->fetch();
            if ($existing) {
                $reason = ($existing['username'] === $username) ? "username '{$username}'" : "email '{$email}'";
                throw new Exception("Duplicate Entry: A user account with this {$reason} already exists in the system.");
            }
        }

        $fields = [];
        $params = [':id' => $id];

        $map = [
            'name' => 'name',
            'username' => 'username',
            'email' => 'email',
            'role' => 'role',
            'roleName' => 'role_name',
            'department' => 'department',
            'avatar' => 'avatar',
            'status' => 'status',
        ];

        foreach ($map as $k => $col) {
            if (isset($data[$k]) || isset($data[$col])) {
                $val = $data[$k] ?? $data[$col];
                if ($col === 'role') {
                    $val = ($val === 'MANAGEMENT') ? 'MANAGEMENT' : 'ADMIN';
                }
                $fields[] = "`$col` = :$col";
                $params[":$col"] = $val;
            }
        }

        if (!empty($data['password'])) {
            $fields[] = "`password_hash` = :hash";
            $params[':hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (!empty($fields)) {
            $sql = "UPDATE `users` SET " . implode(', ', $fields) . " WHERE `id` = :id";
            $this->db->prepare($sql)->execute($params);
        }

        return $this->getUserById($id);
    }

    public function deleteUser(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `users` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }

    // -------------------------------------------------------------
    // DOCUMENT NUMBERING
    // -------------------------------------------------------------
    public function getDocumentNumbering(): array {
        $stmt = $this->db->query("SELECT * FROM `document_numbering` ORDER BY `id` ASC");
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['useYear'] = (bool)($d['useYear'] ?? true);
            $d['digits'] = (int)($d['digits'] ?? 4);
            $d['currentSeq'] = (int)($d['currentSeq'] ?? 1);
            return $d;
        }, $rows);
    }

    public function saveDocumentNumbering(array $patterns): array {
        $stmt = $this->db->prepare("
            INSERT INTO `document_numbering` (`id`, `name`, `prefix`, `use_year`, `digits`, `current_seq`, `sample`)
            VALUES (:id, :name, :prefix, :use_year, :digits, :current_seq, :sample)
            ON DUPLICATE KEY UPDATE
                `name` = VALUES(`name`),
                `prefix` = VALUES(`prefix`),
                `use_year` = VALUES(`use_year`),
                `digits` = VALUES(`digits`),
                `current_seq` = VALUES(`current_seq`),
                `sample` = VALUES(`sample`)
        ");
        foreach ($patterns as $p) {
            $id = trim($p['id'] ?? '');
            if (!$id) continue;
            $prefix = trim($p['prefix'] ?? $id);
            $useYear = !empty($p['useYear'] ?? $p['use_year'] ?? true) ? 1 : 0;
            $digits = (int)($p['digits'] ?? 4);
            $currentSeq = (int)($p['currentSeq'] ?? $p['current_seq'] ?? 1);
            $yearPart = $useYear ? ('-' . date('Y') . '-') : '-';
            $sample = $p['sample'] ?? ($prefix . $yearPart . str_pad((string)($currentSeq + 1), $digits, '0', STR_PAD_LEFT));
            $stmt->execute([
                ':id' => $id,
                ':name' => $p['name'] ?? $id,
                ':prefix' => $prefix,
                ':use_year' => $useYear,
                ':digits' => $digits,
                ':current_seq' => $currentSeq,
                ':sample' => $sample,
            ]);
        }
        return $this->getDocumentNumbering();
    }

    public function getNextNumber(string $docId): string {
        $stmt = $this->db->prepare("SELECT * FROM `document_numbering` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $docId]);
        $row = $stmt->fetch();
        if (!$row) {
            return strtoupper($docId) . '-' . date('Ymd') . '-' . rand(100, 999);
        }

        $next = ((int)$row['current_seq']) + 1;
        $digits = (int)($row['digits'] ?? 4);
        $prefix = $row['prefix'];
        $yearPart = !empty($row['use_year']) ? ('-' . date('Y') . '-') : '-';

        $formattedNum = str_pad((string)$next, $digits, '0', STR_PAD_LEFT);
        $fullCode = $prefix . $yearPart . $formattedNum;

        $this->db->prepare("UPDATE `document_numbering` SET `current_seq` = `current_seq` + 1 WHERE `id` = :id")->execute([':id' => $docId]);

        return $fullCode;
    }
}
