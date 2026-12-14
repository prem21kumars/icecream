<?php
require_once __DIR__ . '/BaseModel.php';

class MasterModel extends BaseModel {
    // -------------------------------------------------------------
    // ITEM CATEGORIES
    // -------------------------------------------------------------
    public function getCategories(?string $type = null): array {
        $sql = "SELECT * FROM `item_categories`";
        $params = [];
        if ($type) {
            $sql .= " WHERE `type` = :type";
            $params[':type'] = strtoupper($type);
        }
        $sql .= " ORDER BY `type` ASC, `name` ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(function($row) {
            return self::toCamelCase($row);
        }, $rows);
    }

    public function getCategoryById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `item_categories` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::toCamelCase($row) : null;
    }

    public function saveCategory(array $data): array {
        $id = $data['id'] ?? null;
        $type = strtoupper($data['type'] ?? 'RAW_MATERIAL');
        if (!in_array($type, ['RAW_MATERIAL', 'FINISHED_PRODUCT'])) {
            $type = 'RAW_MATERIAL';
        }
        $name = trim($data['name'] ?? '');
        $code = strtoupper(trim($data['code'] ?? preg_replace('/[^A-Za-z0-9_]/', '', str_replace(' ', '_', $name))));
        $desc = $data['description'] ?? null;
        $status = $data['status'] ?? 'ACTIVE';

        // Duplicate Entry validation
        if ($name) {
            $sqlCheck = "SELECT `id`, `name` FROM `item_categories` WHERE LOWER(`name`) = LOWER(:n) AND `type` = :t" . ($id ? " AND `id` != :id" : "") . " LIMIT 1";
            $paramsCheck = [':n' => $name, ':t' => $type];
            if ($id) $paramsCheck[':id'] = $id;
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute($paramsCheck);
            if ($stmtCheck->fetch()) {
                throw new Exception("Duplicate Entry: A category named '{$name}' already exists for " . ($type === 'RAW_MATERIAL' ? 'Raw Materials' : 'Finished Products') . ".");
            }
        }

        if ($id && $this->getCategoryById($id)) {
            $stmt = $this->db->prepare("
                UPDATE `item_categories` SET
                    `code` = :code,
                    `name` = :name,
                    `type` = :type,
                    `description` = :desc,
                    `status` = :status
                WHERE `id` = :id
            ");
            $stmt->execute([
                ':id' => $id,
                ':code' => $code,
                ':name' => $name,
                ':type' => $type,
                ':desc' => $desc,
                ':status' => $status,
            ]);
            return $this->getCategoryById($id);
        } else {
            $id = $id ?: ('cat-' . strtolower(substr($type, 0, 2)) . '-' . time() . rand(10, 99));
            $stmt = $this->db->prepare("
                INSERT INTO `item_categories` (`id`, `code`, `name`, `type`, `description`, `is_system`, `status`)
                VALUES (:id, :code, :name, :type, :desc, 0, :status)
                ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`)
            ");
            $stmt->execute([
                ':id' => $id,
                ':code' => $code,
                ':name' => $name,
                ':type' => $type,
                ':desc' => $desc,
                ':status' => $status,
            ]);
            return $this->getCategoryById($id);
        }
    }

    public function deleteCategory(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `item_categories` WHERE `id` = :id AND `is_system` = 0");
        return $stmt->execute([':id' => $id]);
    }

    // -------------------------------------------------------------
    // PAYMENT TERMS
    // -------------------------------------------------------------
    private function ensurePaymentTermsTable(): void {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS `payment_terms` (
                `id` VARCHAR(50) PRIMARY KEY,
                `code` VARCHAR(50) NOT NULL UNIQUE,
                `name` VARCHAR(100) NOT NULL,
                `is_system` TINYINT(1) DEFAULT 0,
                `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $count = (int)$this->db->query("SELECT COUNT(*) FROM `payment_terms`")->fetchColumn();
        if ($count === 0) {
            $defaults = [
                ['pt-immediate', 'IMMEDIATE', 'Immediate'],
                ['pt-net15', 'NET_15', 'Net 15 Days'],
                ['pt-net30', 'NET_30', 'Net 30 Days'],
                ['pt-net45', 'NET_45', 'Net 45 Days'],
                ['pt-advance', 'ADVANCE', 'Advance'],
            ];
            $ins = $this->db->prepare("
                INSERT IGNORE INTO `payment_terms` (`id`, `code`, `name`, `is_system`, `status`)
                VALUES (:id, :code, :name, 1, 'ACTIVE')
            ");
            foreach ($defaults as $d) {
                $ins->execute([':id' => $d[0], ':code' => $d[1], ':name' => $d[2]]);
            }
        }
    }

    public function getPaymentTerms(): array {
        $this->ensurePaymentTermsTable();
        $stmt = $this->db->query("SELECT * FROM `payment_terms` ORDER BY `is_system` DESC, `name` ASC");
        return array_map([self::class, 'toCamelCase'], $stmt->fetchAll());
    }

    public function getPaymentTermById(string $id): ?array {
        $this->ensurePaymentTermsTable();
        $stmt = $this->db->prepare("SELECT * FROM `payment_terms` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::toCamelCase($row) : null;
    }

    public function savePaymentTerm(array $data): array {
        $this->ensurePaymentTermsTable();
        $id = $data['id'] ?? null;
        $name = trim($data['name'] ?? '');
        if ($name === '') {
            throw new Exception("Payment term name is required.");
        }
        $code = strtoupper(trim($data['code'] ?? preg_replace('/[^A-Za-z0-9_]/', '_', str_replace(' ', '_', $name))));
        $code = preg_replace('/_+/', '_', trim($code, '_'));
        if ($code === '') {
            $code = 'TERM_' . strtoupper(substr(uniqid(), -4));
        }
        $status = $data['status'] ?? 'ACTIVE';

        $sqlCheck = "SELECT `id`, `name` FROM `payment_terms` WHERE (LOWER(`name`) = LOWER(:n) OR `code` = :c)" . ($id ? " AND `id` != :id" : "") . " LIMIT 1";
        $paramsCheck = [':n' => $name, ':c' => $code];
        if ($id) $paramsCheck[':id'] = $id;
        $stmtCheck = $this->db->prepare($sqlCheck);
        $stmtCheck->execute($paramsCheck);
        if ($stmtCheck->fetch()) {
            throw new Exception("Duplicate Entry: A payment term named '{$name}' already exists.");
        }

        if ($id && $this->getPaymentTermById($id)) {
            $stmt = $this->db->prepare("
                UPDATE `payment_terms` SET `code` = :code, `name` = :name, `status` = :status WHERE `id` = :id
            ");
            $stmt->execute([':id' => $id, ':code' => $code, ':name' => $name, ':status' => $status]);
            return $this->getPaymentTermById($id);
        }

        $newId = $id ?: ('pt-' . time() . rand(10, 99));
        $stmt = $this->db->prepare("
            INSERT INTO `payment_terms` (`id`, `code`, `name`, `is_system`, `status`)
            VALUES (:id, :code, :name, 0, :status)
        ");
        $stmt->execute([':id' => $newId, ':code' => $code, ':name' => $name, ':status' => $status]);
        return $this->getPaymentTermById($newId);
    }

    public function deletePaymentTerm(string $id): bool {
        $this->ensurePaymentTermsTable();
        $stmt = $this->db->prepare("DELETE FROM `payment_terms` WHERE `id` = :id AND `is_system` = 0");
        return $stmt->execute([':id' => $id]);
    }

    // -------------------------------------------------------------
    // RAW MATERIALS
    // -------------------------------------------------------------
    private function hydrateRawMaterial(array $row): array {
        $data = self::toCamelCase($row);
        $data['unitQty'] = (float)($data['unitQty'] ?? 0);
        $data['openingStock'] = (float)$data['openingStock'];
        $data['currentStock'] = (float)$data['currentStock'];
        $data['stockOnHand'] = (float)($data['stockOnHand'] ?? $data['currentStock']);
        $data['minStockLevel'] = (float)$data['minStockLevel'];
        $data['lastPurchaseRate'] = (float)$data['lastPurchaseRate'];
        $data['amount'] = (float)($data['amount'] ?? 0);
        $data['gstPercent'] = (float)($data['gstPercent'] ?? 0);
        $data['isNoGst'] = !empty($data['isNoGst']);
        return $data;
    }

    private function mapMaterialTypeToFlavorEnum(?string $materialType): string {
        $mt = strtolower($materialType ?? '');
        if (str_contains($mt, 'essence') || str_contains($mt, 'flavor') || str_contains($mt, 'extract')) {
            return 'ESSENCE';
        }
        if (str_contains($mt, 'fruit') || str_contains($mt, 'puree') || str_contains($mt, 'crush') || str_contains($mt, 'pulp')) {
            return 'INCLUSION';
        }
        if (str_contains($mt, 'nuts') || str_contains($mt, 'topping') || str_contains($mt, 'chip')) {
            return 'TOPPING';
        }
        if (str_contains($mt, 'packaging') || str_contains($mt, 'container')) {
            return 'PACKAGING';
        }
        return 'ADDITIVE';
    }

    private function syncRawMaterialToFlavor(array $rm): void {
        $stmt = $this->db->prepare("
            INSERT INTO `flavor_ingredients` (`id`, `name`, `type`, `unit`, `current_stock`, `min_stock_level`, `status`, `notes`)
            VALUES (:id, :name, :type, :unit, :current_stock, :min_stock_level, :status, :notes)
            ON DUPLICATE KEY UPDATE
                `name` = VALUES(`name`),
                `type` = VALUES(`type`),
                `unit` = VALUES(`unit`),
                `current_stock` = VALUES(`current_stock`),
                `min_stock_level` = VALUES(`min_stock_level`),
                `status` = VALUES(`status`),
                `notes` = VALUES(`notes`)
        ");
        $stmt->execute([
            ':id' => $rm['id'],
            ':name' => $rm['name'],
            ':type' => $this->mapMaterialTypeToFlavorEnum($rm['materialType'] ?? null),
            ':unit' => $rm['unit'] ?? 'KG',
            ':current_stock' => (float)($rm['currentStock'] ?? 0),
            ':min_stock_level' => (float)($rm['minStockLevel'] ?? 0),
            ':status' => $rm['status'] ?? 'ACTIVE',
            ':notes' => trim(($rm['category'] ?? '') . (!empty($rm['materialType']) ? ' - ' . $rm['materialType'] : '')),
        ]);
    }

    public function getRawMaterials(?string $status = null): array {
        $sql = "SELECT * FROM `raw_materials`";
        $params = [];
        if ($status) {
            $sql .= " WHERE `status` = :status";
            $params[':status'] = $status;
        }
        $sql .= " ORDER BY `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'hydrateRawMaterial'], $stmt->fetchAll());
    }

    public function getRawMaterialById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `raw_materials` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrateRawMaterial($row) : null;
    }

    public function saveRawMaterial(array $data): array {
        $id = $data['id'] ?? null;
        $code = trim($data['code'] ?? '');
        $name = trim($data['name'] ?? '');

        // Duplicate Entry validation
        if ($name || $code) {
            $sqlCheck = "SELECT `id`, `code`, `name` FROM `raw_materials` WHERE (`code` = :c OR LOWER(`name`) = LOWER(:n))" . ($id ? " AND `id` != :id" : "") . " LIMIT 1";
            $paramsCheck = [':c' => $code, ':n' => $name];
            if ($id) $paramsCheck[':id'] = $id;
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute($paramsCheck);
            $dup = $stmtCheck->fetch();
            if ($dup) {
                $reason = ($code && $dup['code'] === $code) ? "material code '{$code}'" : "material name '{$name}'";
                throw new Exception("Duplicate Entry: A raw material with this {$reason} already exists.");
            }
        }

        $hsn = !empty($data['hsnSacCode'] ?? $data['hsn_sac_code'] ?? null) ? substr(trim($data['hsnSacCode'] ?? $data['hsn_sac_code']), 0, 16) : null;
        $brand = $data['brandName'] ?? $data['brand_name'] ?? null;
        $manufacturer = $data['manufacturerName'] ?? $data['manufacturer_name'] ?? null;
        $matType = $data['materialType'] ?? $data['type'] ?? $data['material_type'] ?? null;
        $unitQty = (float)($data['unitQty'] ?? $data['unit_qty'] ?? 0);
        $amount = (float)($data['amount'] ?? 0);
        $gstPercent = (float)($data['gstPercent'] ?? $data['gst_percent'] ?? 0);
        $isNoGst = !empty($data['isNoGst'] ?? $data['is_no_gst'] ?? $data['noGst'] ?? false) ? 1 : 0;
        if ($isNoGst) {
            $gstPercent = 0.00;
        }
        $openingStock = (float)($data['openingStock'] ?? $data['opening_stock'] ?? 0);
        $currentStock = (float)($data['currentStock'] ?? $data['current_stock'] ?? $openingStock);
        $stockOnHand = (float)($data['stockOnHand'] ?? $data['stock_on_hand'] ?? $currentStock);

        if ($id && $this->getRawMaterialById($id)) {
            // Update
            $stmt = $this->db->prepare("
                UPDATE `raw_materials` SET
                    `code` = :code,
                    `hsn_sac_code` = :hsn_sac_code,
                    `name` = :name,
                    `brand_name` = :brand_name,
                    `manufacturer_name` = :manufacturer_name,
                    `category` = :category,
                    `material_type` = :material_type,
                    `unit_qty` = :unit_qty,
                    `unit` = :unit,
                    `amount` = :amount,
                    `gst_percent` = :gst_percent,
                    `is_no_gst` = :is_no_gst,
                    `opening_stock` = :opening_stock,
                    `current_stock` = :current_stock,
                    `stock_on_hand` = :stock_on_hand,
                    `min_stock_level` = :min_stock_level,
                    `preferred_vendor_id` = :preferred_vendor_id,
                    `preferred_vendor_name` = :preferred_vendor_name,
                    `last_purchase_rate` = :last_purchase_rate,
                    `status` = :status
                WHERE `id` = :id
            ");
            $stmt->execute([
                ':id' => $id,
                ':code' => $data['code'],
                ':hsn_sac_code' => $hsn,
                ':name' => $data['name'],
                ':brand_name' => $brand,
                ':manufacturer_name' => $manufacturer,
                ':category' => $data['category'] ?? 'OTHER',
                ':material_type' => $matType,
                ':unit_qty' => $unitQty,
                ':unit' => $data['unit'] ?? 'KG',
                ':amount' => $amount,
                ':gst_percent' => $gstPercent,
                ':is_no_gst' => $isNoGst,
                ':opening_stock' => $openingStock,
                ':current_stock' => $currentStock,
                ':stock_on_hand' => $stockOnHand,
                ':min_stock_level' => (float)($data['minStockLevel'] ?? $data['min_stock_level'] ?? 10),
                ':preferred_vendor_id' => $data['preferredVendorId'] ?? $data['preferred_vendor_id'] ?? null,
                ':preferred_vendor_name' => $data['preferredVendorName'] ?? $data['preferred_vendor_name'] ?? null,
                ':last_purchase_rate' => (float)($data['lastPurchaseRate'] ?? $data['last_purchase_rate'] ?? $amount),
                ':status' => $data['status'] ?? 'ACTIVE',
            ]);
            $saved = $this->getRawMaterialById($id);
            $this->syncRawMaterialToFlavor($saved);
            return $saved;
        }

        // Insert
        $newId = $id ?: ('rm-' . time() . rand(100, 999));
        $code = $data['code'] ?? ('RM-' . strtoupper(substr(uniqid(), -4)));
        $stmt = $this->db->prepare("
            INSERT INTO `raw_materials` (
                `id`, `code`, `hsn_sac_code`, `name`, `brand_name`, `manufacturer_name`,
                `category`, `material_type`, `unit_qty`, `unit`, `amount`, `gst_percent`, `is_no_gst`,
                `opening_stock`, `current_stock`, `stock_on_hand`, `min_stock_level`,
                `preferred_vendor_id`, `preferred_vendor_name`, `last_purchase_rate`, `status`
            ) VALUES (
                :id, :code, :hsn_sac_code, :name, :brand_name, :manufacturer_name,
                :category, :material_type, :unit_qty, :unit, :amount, :gst_percent, :is_no_gst,
                :opening_stock, :current_stock, :stock_on_hand, :min_stock_level,
                :preferred_vendor_id, :preferred_vendor_name, :last_purchase_rate, :status
            )
        ");
        $stmt->execute([
            ':id' => $newId,
            ':code' => $code,
            ':hsn_sac_code' => $hsn,
            ':name' => $data['name'],
            ':brand_name' => $brand,
            ':manufacturer_name' => $manufacturer,
            ':category' => $data['category'] ?? 'OTHER',
            ':material_type' => $matType,
            ':unit_qty' => $unitQty,
            ':unit' => $data['unit'] ?? 'KG',
            ':amount' => $amount,
            ':gst_percent' => $gstPercent,
            ':is_no_gst' => $isNoGst,
            ':opening_stock' => $openingStock,
            ':current_stock' => $currentStock,
            ':stock_on_hand' => $stockOnHand,
            ':min_stock_level' => (float)($data['minStockLevel'] ?? $data['min_stock_level'] ?? 10),
            ':preferred_vendor_id' => $data['preferredVendorId'] ?? $data['preferred_vendor_id'] ?? null,
            ':preferred_vendor_name' => $data['preferredVendorName'] ?? $data['preferred_vendor_name'] ?? null,
            ':last_purchase_rate' => (float)($data['lastPurchaseRate'] ?? $data['last_purchase_rate'] ?? $amount),
            ':status' => $data['status'] ?? 'ACTIVE',
        ]);
        $saved = $this->getRawMaterialById($newId);
        $this->syncRawMaterialToFlavor($saved);
        return $saved;
    }

    public function deleteRawMaterial(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `raw_materials` WHERE `id` = :id");
        $deleted = $stmt->execute([':id' => $id]);
        if ($deleted) {
            $this->db->prepare("DELETE FROM `flavor_ingredients` WHERE `id` = :id")->execute([':id' => $id]);
        }
        return $deleted;
    }

    // -------------------------------------------------------------
    // FINISHED PRODUCTS
    // -------------------------------------------------------------
    private function hydrateFinishedProduct(array $row): array {
        $data = self::toCamelCase($row);
        $data['flavorsSupported'] = !empty($row['flavors_supported']) ? json_decode($row['flavors_supported'], true) : [];
        $data['isShop'] = !empty($data['isShop']);
        $data['isDistributor'] = !empty($data['isDistributor']);
        $data['standardBatchSize'] = (float)$data['standardBatchSize'];
        $data['currentStock'] = (float)$data['currentStock'];
        $data['minStockLevel'] = (float)$data['minStockLevel'];
        $data['sellingPrice'] = (float)$data['sellingPrice'];
        return $data;
    }

    public function getFinishedProducts(?string $status = null): array {
        $sql = "SELECT * FROM `finished_products`";
        $params = [];
        if ($status) {
            $sql .= " WHERE `status` = :status";
            $params[':status'] = $status;
        }
        $sql .= " ORDER BY `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'hydrateFinishedProduct'], $stmt->fetchAll());
    }

    public function getFinishedProductById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `finished_products` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrateFinishedProduct($row) : null;
    }

    public function saveFinishedProduct(array $data): array {
        $id = $data['id'] ?? null;
        $code = trim($data['code'] ?? '');
        $name = trim($data['name'] ?? '');

        // Duplicate Entry validation
        if ($name || $code) {
            $sqlCheck = "SELECT `id`, `code`, `name` FROM `finished_products` WHERE (`code` = :c OR LOWER(`name`) = LOWER(:n))" . ($id ? " AND `id` != :id" : "") . " LIMIT 1";
            $paramsCheck = [':c' => $code, ':n' => $name];
            if ($id) $paramsCheck[':id'] = $id;
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute($paramsCheck);
            $dup = $stmtCheck->fetch();
            if ($dup) {
                $reason = ($code && $dup['code'] === $code) ? "product SKU code '{$code}'" : "product name '{$name}'";
                throw new Exception("Duplicate Entry: A finished product with this {$reason} already exists.");
            }
        }

        $flavors = isset($data['flavorsSupported'])
            ? (is_array($data['flavorsSupported']) ? json_encode($data['flavorsSupported']) : $data['flavorsSupported'])
            : '[]';
        $isShop = !empty($data['isShop'] ?? $data['is_shop'] ?? false) ? 1 : 0;
        $isDistributor = !empty($data['isDistributor'] ?? $data['is_distributor'] ?? false) ? 1 : 0;

        if ($id && $this->getFinishedProductById($id)) {
            $stmt = $this->db->prepare("
                UPDATE `finished_products` SET
                    `code` = :code,
                    `name` = :name,
                    `category` = :category,
                    `product_type` = :product_type,
                    `unit` = :unit,
                    `is_shop` = :is_shop,
                    `is_distributor` = :is_distributor,
                    `flavors_supported` = :flavors_supported,
                    `standard_batch_size` = :standard_batch_size,
                    `storage_info` = :storage_info,
                    `current_stock` = :current_stock,
                    `min_stock_level` = :min_stock_level,
                    `selling_price` = :selling_price,
                    `status` = :status
                WHERE `id` = :id
            ");
            $stmt->execute([
                ':id' => $id,
                ':code' => $data['code'],
                ':name' => $data['name'],
                ':category' => $data['category'] ?? 'ICE_CREAM_TUB',
                ':product_type' => $data['productType'] ?? $data['product_type'] ?? 'STANDARD',
                ':unit' => $data['unit'] ?? 'TUB',
                ':is_shop' => $isShop,
                ':is_distributor' => $isDistributor,
                ':flavors_supported' => $flavors,
                ':standard_batch_size' => (float)($data['standardBatchSize'] ?? 500),
                ':storage_info' => $data['storageInfo'] ?? 'Store at -18°C',
                ':current_stock' => (float)($data['currentStock'] ?? 0),
                ':min_stock_level' => (float)($data['minStockLevel'] ?? 50),
                ':selling_price' => (float)($data['sellingPrice'] ?? 100),
                ':status' => $data['status'] ?? 'ACTIVE',
            ]);
            return $this->getFinishedProductById($id);
        }

        $newId = $id ?: ('fp-' . time() . rand(100, 999));
        $code = $data['code'] ?? ('FP-' . strtoupper(substr(uniqid(), -4)));
        $stmt = $this->db->prepare("
            INSERT INTO `finished_products` (
                `id`, `code`, `name`, `category`, `product_type`, `unit`,
                `is_shop`, `is_distributor`, `flavors_supported`, `standard_batch_size`, `storage_info`,
                `current_stock`, `min_stock_level`, `selling_price`, `status`
            ) VALUES (
                :id, :code, :name, :category, :product_type, :unit,
                :is_shop, :is_distributor, :flavors_supported, :standard_batch_size, :storage_info,
                :current_stock, :min_stock_level, :selling_price, :status
            )
        ");
        $stmt->execute([
            ':id' => $newId,
            ':code' => $code,
            ':name' => $data['name'],
            ':category' => $data['category'] ?? 'ICE_CREAM_TUB',
            ':product_type' => $data['productType'] ?? $data['product_type'] ?? 'STANDARD',
            ':unit' => $data['unit'] ?? 'TUB',
            ':is_shop' => $isShop,
            ':is_distributor' => $isDistributor,
            ':flavors_supported' => $flavors,
            ':standard_batch_size' => (float)($data['standardBatchSize'] ?? 500),
            ':storage_info' => $data['storageInfo'] ?? 'Store at -18°C',
            ':current_stock' => (float)($data['currentStock'] ?? 0),
            ':min_stock_level' => (float)($data['minStockLevel'] ?? 50),
            ':selling_price' => (float)($data['sellingPrice'] ?? 100),
            ':status' => $data['status'] ?? 'ACTIVE',
        ]);
        return $this->getFinishedProductById($newId);
    }

    public function deleteFinishedProduct(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `finished_products` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }

    // -------------------------------------------------------------
    // FLAVOR INGREDIENTS
    // -------------------------------------------------------------
    public function getFlavorIngredients(): array {
        $stmt = $this->db->query("SELECT * FROM `flavor_ingredients` ORDER BY `created_at` DESC");
        return array_map(function($row) {
            $data = self::toCamelCase($row);
            $data['currentStock'] = (float)$data['currentStock'];
            $data['minStockLevel'] = (float)$data['minStockLevel'];
            return $data;
        }, $stmt->fetchAll());
    }

    public function saveFlavorIngredient(array $data): array {
        $id = $data['id'] ?? null;
        $name = trim($data['name'] ?? '');
        if ($name) {
            $sqlCheck = "SELECT `id` FROM `flavor_ingredients` WHERE LOWER(`name`) = LOWER(:n)" . ($id ? " AND `id` != :id" : "") . " LIMIT 1";
            $paramsCheck = [':n' => $name];
            if ($id) $paramsCheck[':id'] = $id;
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute($paramsCheck);
            if ($stmtCheck->fetch()) {
                throw new Exception("Duplicate Entry: A flavor or ingredient named '{$name}' already exists.");
            }
        }
        $id = $id ?: ('flv-' . time() . rand(100, 999));
        $stmt = $this->db->prepare("
            INSERT INTO `flavor_ingredients` (`id`, `name`, `type`, `unit`, `current_stock`, `min_stock_level`, `status`, `notes`)
            VALUES (:id, :name, :type, :unit, :current_stock, :min_stock_level, :status, :notes)
            ON DUPLICATE KEY UPDATE
                `name` = VALUES(`name`),
                `type` = VALUES(`type`),
                `unit` = VALUES(`unit`),
                `current_stock` = VALUES(`current_stock`),
                `min_stock_level` = VALUES(`min_stock_level`),
                `status` = VALUES(`status`),
                `notes` = VALUES(`notes`)
        ");
        $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':type' => $data['type'] ?? 'ESSENCE',
            ':unit' => $data['unit'] ?? 'KG',
            ':current_stock' => (float)($data['currentStock'] ?? 0),
            ':min_stock_level' => (float)($data['minStockLevel'] ?? 5),
            ':status' => $data['status'] ?? 'ACTIVE',
            ':notes' => $data['notes'] ?? '',
        ]);
        $fetch = $this->db->prepare("SELECT * FROM `flavor_ingredients` WHERE `id` = :id");
        $fetch->execute([':id' => $id]);
        $row = self::toCamelCase($fetch->fetch());
        $row['currentStock'] = (float)$row['currentStock'];
        $row['minStockLevel'] = (float)$row['minStockLevel'];
        return $row;
    }

    public function deleteFlavorIngredient(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `flavor_ingredients` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }

    // -------------------------------------------------------------
    // UNITS OF MEASUREMENT
    // -------------------------------------------------------------
    public function getUnitsOfMeasurement(): array {
        $stmt = $this->db->query("SELECT * FROM `units_of_measurement` ORDER BY `code` ASC");
        return array_map(function($row) {
            $data = self::toCamelCase($row);
            $data['conversionFactor'] = (float)$data['conversionFactor'];
            return $data;
        }, $stmt->fetchAll());
    }

    public function saveUnitOfMeasurement(array $data): array {
        $id = $data['id'] ?? null;
        $code = strtoupper(trim($data['code'] ?? ''));
        $name = trim($data['name'] ?? '');
        if ($code || $name) {
            $sqlCheck = "SELECT `id`, `code`, `name` FROM `units_of_measurement` WHERE (`code` = :c OR LOWER(`name`) = LOWER(:n))" . ($id ? " AND `id` != :id" : "") . " LIMIT 1";
            $paramsCheck = [':c' => $code, ':n' => $name];
            if ($id) $paramsCheck[':id'] = $id;
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute($paramsCheck);
            if ($dup = $stmtCheck->fetch()) {
                $reason = ($code && $dup['code'] === $code) ? "unit code '{$code}'" : "unit name '{$name}'";
                throw new Exception("Duplicate Entry: A unit of measurement with this {$reason} already exists.");
            }
        }
        $id = $id ?: ('uom-' . time() . rand(100, 999));
        $stmt = $this->db->prepare("
            INSERT INTO `units_of_measurement` (`id`, `code`, `name`, `type`, `base_unit`, `conversion_factor`, `status`)
            VALUES (:id, :code, :name, :type, :base_unit, :conversion_factor, :status)
            ON DUPLICATE KEY UPDATE
                `code` = VALUES(`code`),
                `name` = VALUES(`name`),
                `type` = VALUES(`type`),
                `base_unit` = VALUES(`base_unit`),
                `conversion_factor` = VALUES(`conversion_factor`),
                `status` = VALUES(`status`)
        ");
        $stmt->execute([
            ':id' => $id,
            ':code' => $code ?: $data['code'],
            ':name' => $name ?: $data['name'],
            ':type' => $data['type'] ?? 'COUNT',
            ':base_unit' => $data['baseUnit'] ?? null,
            ':conversion_factor' => (float)($data['conversionFactor'] ?? 1),
            ':status' => $data['status'] ?? 'ACTIVE',
        ]);
        $fetch = $this->db->prepare("SELECT * FROM `units_of_measurement` WHERE `id` = :id");
        $fetch->execute([':id' => $id]);
        $row = self::toCamelCase($fetch->fetch());
        $row['conversionFactor'] = (float)$row['conversionFactor'];
        return $row;
    }

    public function deleteUnitOfMeasurement(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `units_of_measurement` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }

    // -------------------------------------------------------------
    // STOCK LOCATIONS
    // -------------------------------------------------------------
    public function getStockLocations(): array {
        $stmt = $this->db->query("SELECT * FROM `stock_locations` ORDER BY `name` ASC");
        return array_map([self::class, 'toCamelCase'], $stmt->fetchAll());
    }

    public function saveStockLocation(array $data): array {
        $id = $data['id'] ?? null;
        $code = strtoupper(trim($data['code'] ?? ''));
        $name = trim($data['name'] ?? '');
        if ($code || $name) {
            $sqlCheck = "SELECT `id`, `code`, `name` FROM `stock_locations` WHERE (`code` = :c OR LOWER(`name`) = LOWER(:n))" . ($id ? " AND `id` != :id" : "") . " LIMIT 1";
            $paramsCheck = [':c' => $code, ':n' => $name];
            if ($id) $paramsCheck[':id'] = $id;
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute($paramsCheck);
            if ($dup = $stmtCheck->fetch()) {
                $reason = ($code && $dup['code'] === $code) ? "location code '{$code}'" : "location name '{$name}'";
                throw new Exception("Duplicate Entry: A stock location with this {$reason} already exists.");
            }
        }
        $id = $id ?: ('loc-' . time() . rand(100, 999));
        $rawType = strtoupper($data['type'] ?? 'DRY_WAREHOUSE');
        $typeMap = [
            'COLD_STORAGE' => 'COLD_ROOM',
            'STAGING_AREA' => 'TRANSIT',
        ];
        $type = $typeMap[$rawType] ?? $rawType;
        if (!in_array($type, ['COLD_ROOM', 'DRY_WAREHOUSE', 'AGING_TANK', 'TRANSIT'])) {
            $type = 'DRY_WAREHOUSE';
        }

        $stmt = $this->db->prepare("
            INSERT INTO `stock_locations` (`id`, `name`, `code`, `type`, `temperature`, `capacity`, `status`)
            VALUES (:id, :name, :code, :type, :temperature, :capacity, :status)
            ON DUPLICATE KEY UPDATE
                `name` = VALUES(`name`),
                `code` = VALUES(`code`),
                `type` = VALUES(`type`),
                `temperature` = VALUES(`temperature`),
                `capacity` = VALUES(`capacity`),
                `status` = VALUES(`status`)
        ");
        $stmt->execute([
            ':id' => $id,
            ':name' => $name ?: $data['name'],
            ':code' => $code ?: $data['code'],
            ':type' => $type,
            ':temperature' => $data['temperature'] ?? '',
            ':capacity' => $data['capacity'] ?? '',
            ':status' => $data['status'] ?? 'ACTIVE',
        ]);
        $fetch = $this->db->prepare("SELECT * FROM `stock_locations` WHERE `id` = :id");
        $fetch->execute([':id' => $id]);
        return self::toCamelCase($fetch->fetch());
    }

    public function deleteStockLocation(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `stock_locations` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }

    // -------------------------------------------------------------
    // PRODUCTION RECIPES
    // -------------------------------------------------------------
    public function getRecipes(): array {
        $stmt = $this->db->query("SELECT * FROM `production_recipes` ORDER BY `created_at` DESC");
        $recipes = $stmt->fetchAll();

        return array_map(function($r) {
            $data = self::toCamelCase($r);
            $data['standardBatchQuantity'] = (float)$data['standardBatchQuantity'];
            $data['expectedOutput'] = (float)$data['expectedOutput'];
            $data['expectedYield'] = (float)$data['expectedYield'];
            $data['wastageAllowance'] = (float)$data['wastageAllowance'];

            // Fetch ingredients
            $ingStmt = $this->db->prepare("SELECT * FROM `recipe_ingredients` WHERE `recipe_id` = :rid");
            $ingStmt->execute([':rid' => $r['id']]);
            $ingredients = $ingStmt->fetchAll();
            $data['ingredients'] = array_map(function($ing) {
                $item = self::toCamelCase($ing);
                $item['quantity'] = (float)$item['quantity'];
                return $item;
            }, $ingredients);

            return $data;
        }, $recipes);
    }

    public function getRecipeById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `production_recipes` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $r = $stmt->fetch();
        if (!$r) return null;

        $data = self::toCamelCase($r);
        $data['standardBatchQuantity'] = (float)$data['standardBatchQuantity'];
        $data['expectedOutput'] = (float)$data['expectedOutput'];
        $data['expectedYield'] = (float)$data['expectedYield'];
        $data['wastageAllowance'] = (float)$data['wastageAllowance'];

        $ingStmt = $this->db->prepare("SELECT * FROM `recipe_ingredients` WHERE `recipe_id` = :rid");
        $ingStmt->execute([':rid' => $r['id']]);
        $ingredients = $ingStmt->fetchAll();
        $data['ingredients'] = array_map(function($ing) {
            $item = self::toCamelCase($ing);
            $item['quantity'] = (float)$item['quantity'];
            return $item;
        }, $ingredients);

        return $data;
    }

    public function saveRecipe(array $data): array {
        $this->beginTransaction();
        try {
            $id = $data['id'] ?? null;
            $code = trim($data['code'] ?? ('RCP-' . strtoupper(substr(uniqid(), -4))));
            $name = trim($data['name'] ?? '');

            // Duplicate Entry validation
            if ($name || $code) {
                $sqlCheck = "SELECT `id`, `code`, `name` FROM `production_recipes` WHERE (`code` = :c OR LOWER(`name`) = LOWER(:n))" . ($id ? " AND `id` != :id" : "") . " LIMIT 1";
                $paramsCheck = [':c' => $code, ':n' => $name];
                if ($id) $paramsCheck[':id'] = $id;
                $stmtCheck = $this->db->prepare($sqlCheck);
                $stmtCheck->execute($paramsCheck);
                $dup = $stmtCheck->fetch();
                if ($dup) {
                    $reason = ($code && $dup['code'] === $code) ? "recipe code '{$code}'" : "recipe name '{$name}'";
                    throw new Exception("Duplicate Entry: A production recipe with this {$reason} already exists.");
                }
            }

            $isUpdate = $id && $this->getRecipeById($id);

            if ($isUpdate) {
                $stmt = $this->db->prepare("
                    UPDATE `production_recipes` SET
                        `code` = :code,
                        `name` = :name,
                        `base_product` = :base_product,
                        `standard_batch_quantity` = :standard_batch_quantity,
                        `unit` = :unit,
                        `expected_output` = :expected_output,
                        `expected_yield` = :expected_yield,
                        `wastage_allowance` = :wastage_allowance,
                        `version` = :version,
                        `effective_date` = :effective_date,
                        `status` = :status,
                        `notes` = :notes
                    WHERE `id` = :id
                ");
                $stmt->execute([
                    ':id' => $id,
                    ':code' => $code,
                    ':name' => $data['name'],
                    ':base_product' => $data['baseProduct'] ?? $data['base_product'] ?? 'Base Mix',
                    ':standard_batch_quantity' => (float)($data['standardBatchQuantity'] ?? 1000),
                    ':unit' => $data['unit'] ?? 'LTR',
                    ':expected_output' => (float)($data['expectedOutput'] ?? 980),
                    ':expected_yield' => (float)($data['expectedYield'] ?? 98),
                    ':wastage_allowance' => (float)($data['wastageAllowance'] ?? 2),
                    ':version' => $data['version'] ?? '1.0',
                    ':effective_date' => $data['effectiveDate'] ?? date('Y-m-d'),
                    ':status' => $data['status'] ?? 'ACTIVE',
                    ':notes' => $data['notes'] ?? '',
                ]);

                // Clear old ingredients
                $delIng = $this->db->prepare("DELETE FROM `recipe_ingredients` WHERE `recipe_id` = :rid");
                $delIng->execute([':rid' => $id]);
                $recipeId = $id;
            } else {
                $recipeId = $id ?: ('rcp-' . time() . rand(100, 999));
                $stmt = $this->db->prepare("
                    INSERT INTO `production_recipes` (
                        `id`, `code`, `name`, `base_product`, `standard_batch_quantity`, `unit`,
                        `expected_output`, `expected_yield`, `wastage_allowance`, `version`,
                        `effective_date`, `status`, `notes`
                    ) VALUES (
                        :id, :code, :name, :base_product, :standard_batch_quantity, :unit,
                        :expected_output, :expected_yield, :wastage_allowance, :version,
                        :effective_date, :status, :notes
                    )
                ");
                $stmt->execute([
                    ':id' => $recipeId,
                    ':code' => $code,
                    ':name' => $data['name'],
                    ':base_product' => $data['baseProduct'] ?? $data['base_product'] ?? 'Base Mix',
                    ':standard_batch_quantity' => (float)($data['standardBatchQuantity'] ?? 1000),
                    ':unit' => $data['unit'] ?? 'LTR',
                    ':expected_output' => (float)($data['expectedOutput'] ?? 980),
                    ':expected_yield' => (float)($data['expectedYield'] ?? 98),
                    ':wastage_allowance' => (float)($data['wastageAllowance'] ?? 2),
                    ':version' => $data['version'] ?? '1.0',
                    ':effective_date' => $data['effectiveDate'] ?? date('Y-m-d'),
                    ':status' => $data['status'] ?? 'ACTIVE',
                    ':notes' => $data['notes'] ?? '',
                ]);
            }

            // Insert ingredients
            $ingredients = $data['ingredients'] ?? [];
            if (!empty($ingredients)) {
                $insIng = $this->db->prepare("
                    INSERT INTO `recipe_ingredients` (`recipe_id`, `material_id`, `material_name`, `quantity`, `unit`, `notes`)
                    VALUES (:recipe_id, :material_id, :material_name, :quantity, :unit, :notes)
                ");
                foreach ($ingredients as $ing) {
                    $insIng->execute([
                        ':recipe_id' => $recipeId,
                        ':material_id' => $ing['materialId'] ?? $ing['material_id'] ?? '',
                        ':material_name' => $ing['materialName'] ?? $ing['material_name'] ?? '',
                        ':quantity' => (float)($ing['quantity'] ?? 0),
                        ':unit' => $ing['unit'] ?? 'KG',
                        ':notes' => $ing['notes'] ?? '',
                    ]);
                }
            }

            $this->commit();
            return $this->getRecipeById($recipeId);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function deleteRecipe(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `production_recipes` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }
}
