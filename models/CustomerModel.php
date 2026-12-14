<?php
require_once __DIR__ . '/BaseModel.php';

class CustomerModel extends BaseModel {
    public function getAll(?string $status = null): array {
        $sql = "SELECT * FROM `customers`";
        $params = [];
        if ($status) {
            $sql .= " WHERE `status` = :status";
            $params[':status'] = $status;
        }
        $sql .= " ORDER BY `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(function($row) {
            $data = self::toCamelCase($row);
            $data['creditLimit'] = (float)$data['creditLimit'];
            return $data;
        }, $rows);
    }

    public function getById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `customers` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $data = self::toCamelCase($row);
        $data['creditLimit'] = (float)$data['creditLimit'];
        return $data;
    }

    public function create(array $data): array {
        $id = $data['id'] ?? ('cust-' . time() . rand(100, 999));
        $code = trim($data['code'] ?? ('CUST-' . strtoupper(substr(uniqid(), -4))));
        $name = trim($data['name'] ?? '');
        $gstin = !empty($data['gstin']) ? trim($data['gstin']) : null;

        // Duplicate Entry validation
        $sqlCheck = "SELECT `id`, `code`, `name`, `gstin` FROM `customers` WHERE `code` = :c OR LOWER(`name`) = LOWER(:n)";
        $paramsCheck = [':c' => $code, ':n' => $name];
        if ($gstin) {
            $sqlCheck .= " OR (`gstin` IS NOT NULL AND `gstin` != '' AND `gstin` = :g)";
            $paramsCheck[':g'] = $gstin;
        }
        $sqlCheck .= " LIMIT 1";
        $stmtCheck = $this->db->prepare($sqlCheck);
        $stmtCheck->execute($paramsCheck);
        $dup = $stmtCheck->fetch();
        if ($dup) {
            $reason = ($dup['code'] === $code) ? "Customer Code '{$code}'" : ((strtolower($dup['name']) === strtolower($name)) ? "Customer Name '{$name}'" : "GSTIN '{$gstin}'");
            throw new Exception("Duplicate Entry: A customer record with this {$reason} already exists.");
        }

        $stmt = $this->db->prepare("
            INSERT INTO `customers` (
                `id`, `code`, `name`, `contact_person`, `phone`, `email`,
                `address`, `gst_status`, `gstin`, `billing_address`, `shipping_address`,
                `credit_limit`, `payment_terms`, `status`, `notes`
            ) VALUES (
                :id, :code, :name, :contact_person, :phone, :email,
                :address, :gst_status, :gstin, :billing_address, :shipping_address,
                :credit_limit, :payment_terms, :status, :notes
            )
        ");

        $stmt->execute([
            ':id' => $id,
            ':code' => $code,
            ':name' => $name,
            ':contact_person' => $data['contactPerson'] ?? $data['contact_person'] ?? '',
            ':phone' => $data['phone'] ?? '',
            ':email' => $data['email'] ?? '',
            ':address' => $data['address'] ?? '',
            ':gst_status' => $data['gstStatus'] ?? $data['gst_status'] ?? 'REGISTERED',
            ':gstin' => $gstin,
            ':billing_address' => $data['billingAddress'] ?? $data['billing_address'] ?? ($data['address'] ?? ''),
            ':shipping_address' => $data['shippingAddress'] ?? $data['shipping_address'] ?? ($data['address'] ?? ''),
            ':credit_limit' => (float)($data['creditLimit'] ?? $data['credit_limit'] ?? 0),
            ':payment_terms' => $data['paymentTerms'] ?? $data['payment_terms'] ?? 'IMMEDIATE',
            ':status' => $data['status'] ?? 'ACTIVE',
            ':notes' => $data['notes'] ?? '',
        ]);

        return $this->getById($id);
    }

    public function update(string $id, array $data): ?array {
        $existing = $this->getById($id);
        if (!$existing) return null;

        $name = isset($data['name']) ? trim($data['name']) : null;
        $code = isset($data['code']) ? trim($data['code']) : null;
        $gstin = array_key_exists('gstin', $data) && !empty($data['gstin']) ? trim($data['gstin']) : null;

        if ($name || $code || $gstin) {
            $conditions = [];
            $paramsCheck = [':id' => $id];
            if ($code) {
                $conditions[] = "`code` = :c";
                $paramsCheck[':c'] = $code;
            }
            if ($name) {
                $conditions[] = "LOWER(`name`) = LOWER(:n)";
                $paramsCheck[':n'] = $name;
            }
            if ($gstin) {
                $conditions[] = "(`gstin` IS NOT NULL AND `gstin` != '' AND `gstin` = :g)";
                $paramsCheck[':g'] = $gstin;
            }
            $sqlCheck = "SELECT `id`, `code`, `name`, `gstin` FROM `customers` WHERE `id` != :id AND (" . implode(' OR ', $conditions) . ") LIMIT 1";
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute($paramsCheck);
            $dup = $stmtCheck->fetch();
            if ($dup) {
                $reason = ($code && $dup['code'] === $code) ? "Customer Code '{$code}'" : (($name && strtolower($dup['name']) === strtolower($name)) ? "Customer Name '{$name}'" : "GSTIN '{$gstin}'");
                throw new Exception("Duplicate Entry: Another customer record with this {$reason} already exists.");
            }
        }

        $fields = [
            'name' => $data['name'] ?? $existing['name'],
            'contact_person' => $data['contactPerson'] ?? $data['contact_person'] ?? $existing['contactPerson'],
            'phone' => $data['phone'] ?? $existing['phone'],
            'email' => $data['email'] ?? $existing['email'],
            'address' => $data['address'] ?? $existing['address'],
            'gst_status' => $data['gstStatus'] ?? $data['gst_status'] ?? $existing['gstStatus'],
            'gstin' => array_key_exists('gstin', $data) ? $data['gstin'] : $existing['gstin'],
            'billing_address' => $data['billingAddress'] ?? $data['billing_address'] ?? $existing['billingAddress'],
            'shipping_address' => $data['shippingAddress'] ?? $data['shipping_address'] ?? $existing['shippingAddress'],
            'credit_limit' => (float)($data['creditLimit'] ?? $data['credit_limit'] ?? $existing['creditLimit']),
            'payment_terms' => $data['paymentTerms'] ?? $data['payment_terms'] ?? $existing['paymentTerms'],
            'status' => $data['status'] ?? $existing['status'],
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $existing['notes'],
        ];

        $setParts = [];
        $params = [':id' => $id];
        foreach ($fields as $col => $val) {
            $setParts[] = "`{$col}` = :{$col}";
            $params[":{$col}"] = $val;
        }

        $sql = "UPDATE `customers` SET " . implode(', ', $setParts) . " WHERE `id` = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $this->getById($id);
    }

    public function delete(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `customers` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }
}
