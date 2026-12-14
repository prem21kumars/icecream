<?php
require_once __DIR__ . '/BaseModel.php';

class VendorModel extends BaseModel {
    public function getAll(?string $status = null): array {
        $sql = "SELECT * FROM `vendors`";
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
            $data['suppliedMaterials'] = !empty($row['supplied_materials']) ? json_decode($row['supplied_materials'], true) : [];
            return $data;
        }, $rows);
    }

    public function getById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `vendors` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $data = self::toCamelCase($row);
        $data['suppliedMaterials'] = !empty($row['supplied_materials']) ? json_decode($row['supplied_materials'], true) : [];
        return $data;
    }

    public function create(array $data): array {
        $id = $data['id'] ?? ('ven-' . time() . rand(100, 999));
        $code = trim($data['code'] ?? ('VEN-' . strtoupper(substr(uniqid(), -4))));
        $name = trim($data['name'] ?? '');
        $gstin = !empty($data['gstin']) ? trim($data['gstin']) : null;
        $suppliedMaterials = isset($data['suppliedMaterials']) ? (is_array($data['suppliedMaterials']) ? json_encode($data['suppliedMaterials']) : $data['suppliedMaterials']) : '[]';

        // Duplicate Entry validation
        $sqlCheck = "SELECT `id`, `code`, `name`, `gstin` FROM `vendors` WHERE `code` = :c OR LOWER(`name`) = LOWER(:n)";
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
            $reason = ($dup['code'] === $code) ? "Vendor Code '{$code}'" : ((strtolower($dup['name']) === strtolower($name)) ? "Vendor Name '{$name}'" : "GSTIN '{$gstin}'");
            throw new Exception("Duplicate Entry: A vendor record with this {$reason} already exists.");
        }

        $stmt = $this->db->prepare("
            INSERT INTO `vendors` (
                `id`, `code`, `name`, `contact_person`, `phone`, `email`,
                `address`, `supplied_materials`, `payment_terms`, `gstin`, `status`, `notes`
            ) VALUES (
                :id, :code, :name, :contact_person, :phone, :email,
                :address, :supplied_materials, :payment_terms, :gstin, :status, :notes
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
            ':supplied_materials' => $suppliedMaterials,
            ':payment_terms' => $data['paymentTerms'] ?? $data['payment_terms'] ?? 'NET_30',
            ':gstin' => $gstin,
            ':status' => $data['status'] ?? 'ACTIVE',
            ':notes' => $data['notes'] ?? '',
        ]);

        return $this->getById($id);
    }

    public function update(string $id, array $data): ?array {
        $existing = $this->getById($id);
        if (!$existing) return null;

        $name = isset($data['name']) ? trim($data['name']) : null;
        $gstin = array_key_exists('gstin', $data) && !empty($data['gstin']) ? trim($data['gstin']) : null;

        if ($name || $gstin) {
            $conditions = [];
            $paramsCheck = [':id' => $id];
            if ($name) {
                $conditions[] = "LOWER(`name`) = LOWER(:n)";
                $paramsCheck[':n'] = $name;
            }
            if ($gstin) {
                $conditions[] = "(`gstin` IS NOT NULL AND `gstin` != '' AND `gstin` = :g)";
                $paramsCheck[':g'] = $gstin;
            }
            $sqlCheck = "SELECT `id`, `code`, `name`, `gstin` FROM `vendors` WHERE `id` != :id AND (" . implode(' OR ', $conditions) . ") LIMIT 1";
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute($paramsCheck);
            $dup = $stmtCheck->fetch();
            if ($dup) {
                $reason = ($name && strtolower($dup['name']) === strtolower($name)) ? "Vendor Name '{$name}'" : "GSTIN '{$gstin}'";
                throw new Exception("Duplicate Entry: Another vendor record with this {$reason} already exists.");
            }
        }

        $supplied = isset($data['suppliedMaterials'])
            ? (is_array($data['suppliedMaterials']) ? json_encode($data['suppliedMaterials']) : $data['suppliedMaterials'])
            : json_encode($existing['suppliedMaterials'] ?? []);

        $stmt = $this->db->prepare("
            UPDATE `vendors` SET
                `name` = :name,
                `contact_person` = :contact_person,
                `phone` = :phone,
                `email` = :email,
                `address` = :address,
                `supplied_materials` = :supplied_materials,
                `payment_terms` = :payment_terms,
                `gstin` = :gstin,
                `status` = :status,
                `notes` = :notes
            WHERE `id` = :id
        ");

        $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'] ?? $existing['name'],
            ':contact_person' => $data['contactPerson'] ?? $data['contact_person'] ?? $existing['contactPerson'],
            ':phone' => $data['phone'] ?? $existing['phone'],
            ':email' => $data['email'] ?? $existing['email'],
            ':address' => $data['address'] ?? $existing['address'],
            ':supplied_materials' => $supplied,
            ':payment_terms' => $data['paymentTerms'] ?? $data['payment_terms'] ?? $existing['paymentTerms'],
            ':gstin' => array_key_exists('gstin', $data) ? $data['gstin'] : $existing['gstin'],
            ':status' => $data['status'] ?? $existing['status'],
            ':notes' => array_key_exists('notes', $data) ? $data['notes'] : $existing['notes'],
        ]);

        return $this->getById($id);
    }

    public function delete(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `vendors` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }
}
