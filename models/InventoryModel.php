<?php
require_once __DIR__ . '/BaseModel.php';

class InventoryModel extends BaseModel {
    // -------------------------------------------------------------
    // STOCK TRANSACTIONS
    // -------------------------------------------------------------
    public function getStockTransactions(?string $category = null, ?string $type = null, ?string $itemId = null): array {
        $sql = "SELECT * FROM `stock_transactions` WHERE 1=1";
        $params = [];

        if ($category) {
            $sql .= " AND `item_category` = :cat";
            $params[':cat'] = $category;
        }
        if ($type) {
            $sql .= " AND `transaction_type` = :type";
            $params[':type'] = $type;
        }
        if ($itemId) {
            $sql .= " AND `item_id` = :itemId";
            $params[':itemId'] = $itemId;
        }

        $sql .= " ORDER BY `date` DESC, `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['stockIn'] = (float)$d['stockIn'];
            $d['stockOut'] = (float)$d['stockOut'];
            $d['balanceAfter'] = (float)$d['balanceAfter'];
            return $d;
        }, $rows);
    }

    public function recordTransaction(array $data): array {
        $id = $data['id'] ?? ('tx-' . time() . rand(100, 999));
        $txNum = $data['transactionNumber'] ?? $data['transaction_number'] ?? ('TX-' . date('Ymd') . '-' . rand(1000, 9999));

        $stmt = $this->db->prepare("
            INSERT INTO `stock_transactions` (
                `id`, `transaction_number`, `date`, `item_id`, `item_name`,
                `item_category`, `transaction_type`, `reference_document`,
                `stock_in`, `stock_out`, `balance_after`, `unit`, `batch_code`, `notes`
            ) VALUES (
                :id, :tx_number, :date, :item_id, :item_name,
                :item_category, :transaction_type, :reference_document,
                :stock_in, :stock_out, :balance_after, :unit, :batch_code, :notes
            )
        ");
        $stmt->execute([
            ':id' => $id,
            ':tx_number' => $txNum,
            ':date' => $data['date'] ?? date('Y-m-d'),
            ':item_id' => $data['itemId'] ?? $data['item_id'],
            ':item_name' => $data['itemName'] ?? $data['item_name'],
            ':item_category' => $data['itemCategory'] ?? $data['item_category'] ?? 'RAW_MATERIAL',
            ':transaction_type' => $data['transactionType'] ?? $data['transaction_type'] ?? 'STOCK_ADJUSTMENT',
            ':reference_document' => $data['referenceDocument'] ?? $data['reference_document'] ?? null,
            ':stock_in' => (float)($data['stockIn'] ?? $data['stock_in'] ?? 0),
            ':stock_out' => (float)($data['stockOut'] ?? $data['stock_out'] ?? 0),
            ':balance_after' => (float)($data['balanceAfter'] ?? $data['balance_after'] ?? 0),
            ':unit' => $data['unit'] ?? 'KG',
            ':batch_code' => $data['batchCode'] ?? $data['batch_code'] ?? null,
            ':notes' => $data['notes'] ?? '',
        ]);

        return self::toCamelCase([
            'id' => $id,
            'transaction_number' => $txNum,
            'date' => $data['date'] ?? date('Y-m-d'),
            'item_id' => $data['itemId'] ?? $data['item_id'],
            'item_name' => $data['itemName'] ?? $data['item_name'],
            'item_category' => $data['itemCategory'] ?? $data['item_category'],
            'transaction_type' => $data['transactionType'] ?? $data['transaction_type'],
            'reference_document' => $data['referenceDocument'] ?? $data['reference_document'],
            'stock_in' => (float)($data['stockIn'] ?? 0),
            'stock_out' => (float)($data['stockOut'] ?? 0),
            'balance_after' => (float)($data['balanceAfter'] ?? 0),
            'unit' => $data['unit'] ?? 'KG',
            'batch_code' => $data['batchCode'] ?? null,
            'notes' => $data['notes'] ?? '',
        ]);
    }

    // -------------------------------------------------------------
    // STOCK ADJUSTMENTS
    // -------------------------------------------------------------
    public function getStockAdjustments(): array {
        $stmt = $this->db->query("SELECT * FROM `stock_adjustments` ORDER BY `date` DESC, `created_at` DESC");
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['currentStock'] = (float)$d['currentStock'];
            $d['quantity'] = (float)$d['quantity'];
            return $d;
        }, $rows);
    }

    public function createStockAdjustment(array $data): array {
        $this->beginTransaction();
        try {
            $id = $data['id'] ?? ('adj-' . time() . rand(100, 999));
            $adjNum = $data['adjustmentNumber'] ?? $data['adjustment_number'] ?? ('ADJ-' . date('Ymd') . '-' . rand(100, 999));
            $itemId = $data['itemId'] ?? $data['item_id'];
            $category = $data['category'] ?? 'RAW_MATERIAL';
            $adjType = $data['adjustmentType'] ?? $data['adjustment_type']; // ADDITION or DEDUCTION
            $qty = (float)($data['quantity'] ?? 0);

            // Fetch current stock
            $table = ($category === 'FINISHED_GOOD') ? 'finished_products' : 'raw_materials';
            $checkStmt = $this->db->prepare("SELECT `name`, `current_stock`, `unit` FROM `$table` WHERE `id` = :id LIMIT 1");
            $checkStmt->execute([':id' => $itemId]);
            $item = $checkStmt->fetch();

            if (!$item) {
                throw new Exception("Item with ID {$itemId} not found in {$table}.");
            }

            $currentStock = (float)$item['current_stock'];
            $newStock = ($adjType === 'ADDITION') ? ($currentStock + $qty) : ($currentStock - $qty);
            if ($newStock < 0) {
                $newStock = 0;
            }

            // Update item stock
            $updateStmt = $this->db->prepare("UPDATE `$table` SET `current_stock` = :new_stock WHERE `id` = :id");
            $updateStmt->execute([':new_stock' => $newStock, ':id' => $itemId]);

            // Save adjustment record
            $stmt = $this->db->prepare("
                INSERT INTO `stock_adjustments` (
                    `id`, `adjustment_number`, `date`, `item_id`, `item_name`,
                    `category`, `current_stock`, `adjustment_type`, `quantity`,
                    `unit`, `reason`, `notes`
                ) VALUES (
                    :id, :adjustment_number, :date, :item_id, :item_name,
                    :category, :current_stock, :adjustment_type, :quantity,
                    :unit, :reason, :notes
                )
            ");
            $stmt->execute([
                ':id' => $id,
                ':adjustment_number' => $adjNum,
                ':date' => $data['date'] ?? date('Y-m-d'),
                ':item_id' => $itemId,
                ':item_name' => $item['name'],
                ':category' => $category,
                ':current_stock' => $currentStock,
                ':adjustment_type' => $adjType,
                ':quantity' => $qty,
                ':unit' => $item['unit'],
                ':reason' => $data['reason'] ?? 'OTHER',
                ':notes' => $data['notes'] ?? '',
            ]);

            // Save stock transaction
            $this->recordTransaction([
                'date' => $data['date'] ?? date('Y-m-d'),
                'itemId' => $itemId,
                'itemName' => $item['name'],
                'itemCategory' => $category,
                'transactionType' => 'STOCK_ADJUSTMENT',
                'referenceDocument' => $adjNum,
                'stockIn' => ($adjType === 'ADDITION') ? $qty : 0,
                'stockOut' => ($adjType === 'DEDUCTION') ? $qty : 0,
                'balanceAfter' => $newStock,
                'unit' => $item['unit'],
                'notes' => "Adjustment: {$adjType} due to " . ($data['reason'] ?? 'OTHER'),
            ]);

            $this->commit();

            return self::toCamelCase([
                'id' => $id,
                'adjustment_number' => $adjNum,
                'date' => $data['date'] ?? date('Y-m-d'),
                'item_id' => $itemId,
                'item_name' => $item['name'],
                'category' => $category,
                'current_stock' => $currentStock,
                'adjustment_type' => $adjType,
                'quantity' => $qty,
                'unit' => $item['unit'],
                'reason' => $data['reason'] ?? 'OTHER',
                'notes' => $data['notes'] ?? '',
            ]);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    // -------------------------------------------------------------
    // VALUATION & LOW STOCK
    // -------------------------------------------------------------
    public function getLowStockAlerts(): array {
        $rm = $this->db->query("
            SELECT `id`, `code`, `name`, 'RAW_MATERIAL' as item_type, `current_stock`, `min_stock_level`, `unit`
            FROM `raw_materials`
            WHERE `status` = 'ACTIVE' AND `current_stock` <= `min_stock_level`
        ")->fetchAll();

        $fp = $this->db->query("
            SELECT `id`, `code`, `name`, 'FINISHED_GOOD' as item_type, `current_stock`, `min_stock_level`, `unit`
            FROM `finished_products`
            WHERE `status` = 'ACTIVE' AND `current_stock` <= `min_stock_level`
        ")->fetchAll();

        $results = array_merge($rm, $fp);
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['currentStock'] = (float)$d['currentStock'];
            $d['minStockLevel'] = (float)$d['minStockLevel'];
            return $d;
        }, $results);
    }

    public function getInventoryValuation(): array {
        $rmVal = $this->db->query("
            SELECT COALESCE(SUM(`current_stock` * `last_purchase_rate`), 0) as rm_value 
            FROM `raw_materials` WHERE `status` = 'ACTIVE'
        ")->fetchColumn();

        $fpVal = $this->db->query("
            SELECT COALESCE(SUM(`current_stock` * `selling_price`), 0) as fp_value 
            FROM `finished_products` WHERE `status` = 'ACTIVE'
        ")->fetchColumn();

        return [
            'rawMaterialValue' => (float)$rmVal,
            'finishedGoodValue' => (float)$fpVal,
            'totalInventoryValue' => (float)($rmVal + $fpVal),
        ];
    }
}
