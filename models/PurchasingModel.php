<?php
require_once __DIR__ . '/BaseModel.php';

class PurchasingModel extends BaseModel {
    // -------------------------------------------------------------
    // VENDOR QUOTATIONS
    // -------------------------------------------------------------
    public function getQuotations(): array {
        $stmt = $this->db->query("SELECT * FROM `vendor_quotations` ORDER BY `quotation_date` DESC, `created_at` DESC");
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $data = self::toCamelCase($r);
            $data['quotedUnitPrice'] = (float)$data['quotedUnitPrice'];
            $data['quantity'] = (float)$data['quantity'];
            $data['taxPercent'] = (float)$data['taxPercent'];
            return $data;
        }, $rows);
    }

    public function getQuotationById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `vendor_quotations` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        $data = self::toCamelCase($row);
        $data['quotedUnitPrice'] = (float)$data['quotedUnitPrice'];
        $data['quantity'] = (float)$data['quantity'];
        $data['taxPercent'] = (float)$data['taxPercent'];
        return $data;
    }

    public function createQuotation(array $data): array {
        $id = $data['id'] ?? ('quot-' . time() . rand(100, 999));
        $stmt = $this->db->prepare("
            INSERT INTO `vendor_quotations` (
                `id`, `quotation_number`, `vendor_id`, `vendor_name`, `quotation_date`,
                `validity_date`, `material_id`, `material_name`, `quoted_unit_price`,
                `quantity`, `unit`, `tax_percent`, `notes`, `attachment_name`, `status`
            ) VALUES (
                :id, :quotation_number, :vendor_id, :vendor_name, :quotation_date,
                :validity_date, :material_id, :material_name, :quoted_unit_price,
                :quantity, :unit, :tax_percent, :notes, :attachment_name, :status
            )
        ");
        $stmt->execute([
            ':id' => $id,
            ':quotation_number' => $data['quotationNumber'] ?? $data['quotation_number'],
            ':vendor_id' => $data['vendorId'] ?? $data['vendor_id'],
            ':vendor_name' => $data['vendorName'] ?? $data['vendor_name'],
            ':quotation_date' => $data['quotationDate'] ?? $data['quotation_date'] ?? date('Y-m-d'),
            ':validity_date' => $data['validityDate'] ?? $data['validity_date'] ?? date('Y-m-d', strtotime('+30 days')),
            ':material_id' => $data['materialId'] ?? $data['material_id'],
            ':material_name' => $data['materialName'] ?? $data['material_name'],
            ':quoted_unit_price' => (float)($data['quotedUnitPrice'] ?? $data['quoted_unit_price'] ?? 0),
            ':quantity' => (float)($data['quantity'] ?? 0),
            ':unit' => $data['unit'] ?? 'KG',
            ':tax_percent' => (float)($data['taxPercent'] ?? $data['tax_percent'] ?? 0),
            ':notes' => $data['notes'] ?? '',
            ':attachment_name' => $data['attachmentName'] ?? $data['attachment_name'] ?? null,
            ':status' => $data['status'] ?? 'ACTIVE',
        ]);
        return $this->getQuotationById($id);
    }

    public function updateQuotation(string $id, array $data): ?array {
        $fields = [];
        $params = [':id' => $id];
        $fieldMap = [
            'quotationNumber' => 'quotation_number',
            'vendorId' => 'vendor_id',
            'vendorName' => 'vendor_name',
            'quotationDate' => 'quotation_date',
            'validityDate' => 'validity_date',
            'materialId' => 'material_id',
            'materialName' => 'material_name',
            'quotedUnitPrice' => 'quoted_unit_price',
            'quantity' => 'quantity',
            'unit' => 'unit',
            'taxPercent' => 'tax_percent',
            'notes' => 'notes',
            'attachmentName' => 'attachment_name',
            'status' => 'status',
        ];

        foreach ($fieldMap as $cKey => $sCol) {
            if (isset($data[$cKey]) || isset($data[$sCol])) {
                $val = $data[$cKey] ?? $data[$sCol];
                $fields[] = "`$sCol` = :$sCol";
                $params[":$sCol"] = $val;
            }
        }

        if (!empty($fields)) {
            $sql = "UPDATE `vendor_quotations` SET " . implode(', ', $fields) . " WHERE `id` = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
        }

        return $this->getQuotationById($id);
    }

    public function deleteQuotation(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `vendor_quotations` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }

    // -------------------------------------------------------------
    // VENDOR RATE HISTORIES
    // -------------------------------------------------------------
    public function getRateHistories(): array {
        $stmt = $this->db->query("SELECT * FROM `vendor_rate_histories` ORDER BY `effective_date` DESC, `created_at` DESC");
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $data = self::toCamelCase($r);
            $data['previousRate'] = (float)$data['previousRate'];
            $data['currentRate'] = (float)$data['currentRate'];
            $data['absoluteDiff'] = (float)$data['absoluteDiff'];
            $data['percentDiff'] = (float)$data['percentDiff'];
            return $data;
        }, $rows);
    }

    public function recordRateChange(array $data): array {
        $id = $data['id'] ?? ('rh-' . time() . rand(100, 999));
        $prev = (float)($data['previousRate'] ?? $data['previous_rate'] ?? 0);
        $curr = (float)($data['currentRate'] ?? $data['current_rate'] ?? 0);
        $diff = $curr - $prev;
        $pct = $prev > 0 ? round(($diff / $prev) * 100, 2) : 0;
        $changeType = $diff > 0 ? 'INCREASE' : ($diff < 0 ? 'DECREASE' : 'UNCHANGED');

        $stmt = $this->db->prepare("
            INSERT INTO `vendor_rate_histories` (
                `id`, `material_id`, `material_name`, `vendor_id`, `vendor_name`,
                `previous_rate`, `current_rate`, `absolute_diff`, `percent_diff`,
                `effective_date`, `change_type`
            ) VALUES (
                :id, :material_id, :material_name, :vendor_id, :vendor_name,
                :previous_rate, :current_rate, :absolute_diff, :percent_diff,
                :effective_date, :change_type
            )
        ");
        $stmt->execute([
            ':id' => $id,
            ':material_id' => $data['materialId'] ?? $data['material_id'],
            ':material_name' => $data['materialName'] ?? $data['material_name'],
            ':vendor_id' => $data['vendorId'] ?? $data['vendor_id'],
            ':vendor_name' => $data['vendorName'] ?? $data['vendor_name'],
            ':previous_rate' => $prev,
            ':current_rate' => $curr,
            ':absolute_diff' => $diff,
            ':percent_diff' => $pct,
            ':effective_date' => $data['effectiveDate'] ?? $data['effective_date'] ?? date('Y-m-d'),
            ':change_type' => $changeType,
        ]);

        return self::toCamelCase([
            'id' => $id,
            'material_id' => $data['materialId'] ?? $data['material_id'],
            'material_name' => $data['materialName'] ?? $data['material_name'],
            'vendor_id' => $data['vendorId'] ?? $data['vendor_id'],
            'vendor_name' => $data['vendorName'] ?? $data['vendor_name'],
            'previous_rate' => $prev,
            'current_rate' => $curr,
            'absolute_diff' => $diff,
            'percent_diff' => $pct,
            'effective_date' => $data['effectiveDate'] ?? $data['effective_date'] ?? date('Y-m-d'),
            'change_type' => $changeType,
        ]);
    }

    public function deleteRateHistory(string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM `vendor_rate_histories` WHERE `id` = :id");
        return $stmt->execute([':id' => $id]);
    }

    // -------------------------------------------------------------
    // PURCHASE ORDERS
    // -------------------------------------------------------------
    public function getPurchaseOrders(?string $status = null): array {
        $sql = "SELECT * FROM `purchase_orders`";
        $params = [];
        if ($status) {
            $sql .= " WHERE `status` = :status";
            $params[':status'] = $status;
        }
        $sql .= " ORDER BY `order_date` DESC, `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $pos = $stmt->fetchAll();

        return array_map(function($po) {
            $poData = self::toCamelCase($po);
            $poData['subtotal'] = (float)$poData['subtotal'];
            $poData['taxTotal'] = (float)$poData['taxTotal'];
            $poData['discountTotal'] = (float)$poData['discountTotal'];
            $poData['orderTotal'] = (float)$poData['orderTotal'];
            $poData['items'] = $this->getPoItems($po['id']);
            return $poData;
        }, $pos);
    }

    public function getPoById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `purchase_orders` WHERE `id` = :id OR `po_number` = :num LIMIT 1");
        $stmt->execute([':id' => $id, ':num' => $id]);
        $po = $stmt->fetch();
        if (!$po) return null;

        $poData = self::toCamelCase($po);
        $poData['subtotal'] = (float)$poData['subtotal'];
        $poData['taxTotal'] = (float)$poData['taxTotal'];
        $poData['discountTotal'] = (float)$poData['discountTotal'];
        $poData['orderTotal'] = (float)$poData['orderTotal'];
        $poData['items'] = $this->getPoItems($po['id']);
        return $poData;
    }

    public function getPoItems(string $poId): array {
        $stmt = $this->db->prepare("SELECT * FROM `purchase_order_items` WHERE `po_id` = :po_id");
        $stmt->execute([':po_id' => $poId]);
        $items = $stmt->fetchAll();
        return array_map(function($it) {
            $d = self::toCamelCase($it);
            $d['quantity'] = (float)$d['quantity'];
            $d['unitRate'] = (float)$d['unitRate'];
            $d['discountPercent'] = (float)$d['discountPercent'];
            $d['taxPercent'] = (float)$d['taxPercent'];
            $d['lineTotal'] = (float)$d['lineTotal'];
            $d['receivedQuantity'] = (float)($d['receivedQuantity'] ?? 0);
            return $d;
        }, $items);
    }

    public function createPurchaseOrder(array $data): array {
        $this->beginTransaction();
        try {
            $id = $data['id'] ?? ('po-' . time() . rand(100, 999));
            $poNumber = trim($data['poNumber'] ?? $data['po_number'] ?? ('PO-' . date('Ymd') . '-' . rand(100, 999)));

            // Duplicate Entry check
            $stmtCheck = $this->db->prepare("SELECT `id`, `po_number` FROM `purchase_orders` WHERE `po_number` = :pon LIMIT 1");
            $stmtCheck->execute([':pon' => $poNumber]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Duplicate Entry: A purchase order with PO number '{$poNumber}' already exists.");
            }

            $items = $data['items'] ?? [];
            $subtotal = 0;
            $taxTotal = 0;
            $discountTotal = 0;
            $orderTotal = 0;

            foreach ($items as $item) {
                $qty = (float)($item['quantity'] ?? 0);
                $rate = (float)($item['unitRate'] ?? $item['unit_rate'] ?? 0);
                $discPct = (float)($item['discountPercent'] ?? $item['discount_percent'] ?? 0);
                $taxPct = (float)($item['taxPercent'] ?? $item['tax_percent'] ?? 0);

                $lineSub = $qty * $rate;
                $lineDisc = ($lineSub * $discPct) / 100;
                $taxable = $lineSub - $lineDisc;
                $lineTax = ($taxable * $taxPct) / 100;
                $lineTotal = $taxable + $lineTax;

                $subtotal += $lineSub;
                $discountTotal += $lineDisc;
                $taxTotal += $lineTax;
                $orderTotal += $lineTotal;
            }

            $stmt = $this->db->prepare("
                INSERT INTO `purchase_orders` (
                    `id`, `po_number`, `vendor_id`, `vendor_name`, `order_date`,
                    `expected_delivery_date`, `subtotal`, `tax_total`, `discount_total`,
                    `order_total`, `status`, `notes`
                ) VALUES (
                    :id, :po_number, :vendor_id, :vendor_name, :order_date,
                    :expected_delivery_date, :subtotal, :tax_total, :discount_total,
                    :order_total, :status, :notes
                )
            ");
            $stmt->execute([
                ':id' => $id,
                ':po_number' => $poNumber,
                ':vendor_id' => $data['vendorId'] ?? $data['vendor_id'],
                ':vendor_name' => $data['vendorName'] ?? $data['vendor_name'],
                ':order_date' => $data['orderDate'] ?? $data['order_date'] ?? date('Y-m-d'),
                ':expected_delivery_date' => $data['expectedDeliveryDate'] ?? $data['expected_delivery_date'] ?? date('Y-m-d', strtotime('+7 days')),
                ':subtotal' => $subtotal,
                ':tax_total' => $taxTotal,
                ':discount_total' => $discountTotal,
                ':order_total' => $orderTotal,
                ':status' => $data['status'] ?? 'ORDERED',
                ':notes' => $data['notes'] ?? '',
            ]);

            $stmtItem = $this->db->prepare("
                INSERT INTO `purchase_order_items` (
                    `id`, `po_id`, `material_id`, `material_name`, `quantity`,
                    `unit`, `unit_rate`, `discount_percent`, `tax_percent`,
                    `line_total`, `received_quantity`
                ) VALUES (
                    :id, :po_id, :material_id, :material_name, :quantity,
                    :unit, :unit_rate, :discount_percent, :tax_percent,
                    :line_total, :received_quantity
                )
            ");

            foreach ($items as $idx => $it) {
                $itemId = $it['id'] ?? ("poi-{$id}-{$idx}");
                $qty = (float)($it['quantity'] ?? 0);
                $rate = (float)($it['unitRate'] ?? $it['unit_rate'] ?? 0);
                $discPct = (float)($it['discountPercent'] ?? $it['discount_percent'] ?? 0);
                $taxPct = (float)($it['taxPercent'] ?? $it['tax_percent'] ?? 0);
                $taxable = ($qty * $rate) - (($qty * $rate * $discPct) / 100);
                $lineTot = $taxable + (($taxable * $taxPct) / 100);

                $stmtItem->execute([
                    ':id' => $itemId,
                    ':po_id' => $id,
                    ':material_id' => $it['materialId'] ?? $it['material_id'],
                    ':material_name' => $it['materialName'] ?? $it['material_name'],
                    ':quantity' => $qty,
                    ':unit' => $it['unit'] ?? 'KG',
                    ':unit_rate' => $rate,
                    ':discount_percent' => $discPct,
                    ':tax_percent' => $taxPct,
                    ':line_total' => $lineTot,
                    ':received_quantity' => (float)($it['receivedQuantity'] ?? $it['received_quantity'] ?? 0),
                ]);
            }

            $this->commit();
            return $this->getPoById($id);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function updatePoStatus(string $id, string $status): ?array {
        $stmt = $this->db->prepare("UPDATE `purchase_orders` SET `status` = :status WHERE `id` = :id");
        $stmt->execute([':id' => $id, ':status' => $status]);
        return $this->getPoById($id);
    }

    public function deletePo(string $id): bool {
        $this->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM `purchase_order_items` WHERE `po_id` = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM `purchase_orders` WHERE `id` = :id")->execute([':id' => $id]);
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    // -------------------------------------------------------------
    // GOODS RECEIPTS (GRN)
    // -------------------------------------------------------------
    public function getGoodsReceipts(): array {
        $stmt = $this->db->query("SELECT * FROM `goods_receipts` ORDER BY `receipt_date` DESC, `created_at` DESC");
        $grns = $stmt->fetchAll();
        return array_map(function($g) {
            $gData = self::toCamelCase($g);
            $gData['totalAcceptedValue'] = (float)$gData['totalAcceptedValue'];
            $gData['items'] = $this->getGrnItems($g['id']);
            return $gData;
        }, $grns);
    }

    public function getGrnById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `goods_receipts` WHERE `id` = :id OR `receipt_number` = :num LIMIT 1");
        $stmt->execute([':id' => $id, ':num' => $id]);
        $g = $stmt->fetch();
        if (!$g) return null;

        $gData = self::toCamelCase($g);
        $gData['totalAcceptedValue'] = (float)$gData['totalAcceptedValue'];
        $gData['items'] = $this->getGrnItems($g['id']);
        return $gData;
    }

    public function getGrnItems(string $grnId): array {
        $stmt = $this->db->prepare("SELECT * FROM `goods_receipt_items` WHERE `goods_receipt_id` = :grn_id");
        $stmt->execute([':grn_id' => $grnId]);
        $items = $stmt->fetchAll();
        return array_map(function($it) {
            $d = self::toCamelCase($it);
            $d['orderedQuantity'] = (float)$d['orderedQuantity'];
            $d['receivedQuantity'] = (float)$d['receivedQuantity'];
            $d['acceptedQuantity'] = (float)$d['acceptedQuantity'];
            $d['rejectedQuantity'] = (float)$d['rejectedQuantity'];
            return $d;
        }, $items);
    }

    public function createGoodsReceipt(array $data): array {
        $this->beginTransaction();
        try {
            $id = $data['id'] ?? ('grn-' . time() . rand(100, 999));
            $receiptNumber = $data['receiptNumber'] ?? $data['receipt_number'] ?? ('GRN-' . date('Ymd') . '-' . rand(100, 999));
            $poId = $data['poId'] ?? $data['po_id'];

            $stmtCheck = $this->db->prepare("SELECT `id` FROM `goods_receipts` WHERE `receipt_number` = :rn LIMIT 1");
            $stmtCheck->execute([':rn' => $receiptNumber]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Duplicate Entry: A goods receipt note with number '{$receiptNumber}' already exists.");
            }

            $items = $data['items'] ?? [];
            $totalAcceptedValue = (float)($data['totalAcceptedValue'] ?? $data['total_accepted_value'] ?? 0);

            $stmt = $this->db->prepare("
                INSERT INTO `goods_receipts` (
                    `id`, `receipt_number`, `po_id`, `po_number`, `vendor_id`,
                    `vendor_name`, `receipt_date`, `remarks`, `total_accepted_value`
                ) VALUES (
                    :id, :receipt_number, :po_id, :po_number, :vendor_id,
                    :vendor_name, :receipt_date, :remarks, :total_accepted_value
                )
            ");
            $stmt->execute([
                ':id' => $id,
                ':receipt_number' => $receiptNumber,
                ':po_id' => $poId,
                ':po_number' => $data['poNumber'] ?? $data['po_number'] ?? '',
                ':vendor_id' => $data['vendorId'] ?? $data['vendor_id'] ?? '',
                ':vendor_name' => $data['vendorName'] ?? $data['vendor_name'] ?? '',
                ':receipt_date' => $data['receiptDate'] ?? $data['receipt_date'] ?? date('Y-m-d'),
                ':remarks' => $data['remarks'] ?? '',
                ':total_accepted_value' => $totalAcceptedValue,
            ]);

            $stmtItem = $this->db->prepare("
                INSERT INTO `goods_receipt_items` (
                    `goods_receipt_id`, `material_id`, `material_name`,
                    `ordered_quantity`, `received_quantity`, `accepted_quantity`,
                    `rejected_quantity`, `unit`, `remarks`
                ) VALUES (
                    :goods_receipt_id, :material_id, :material_name,
                    :ordered_quantity, :received_quantity, :accepted_quantity,
                    :rejected_quantity, :unit, :remarks
                )
            ");

            $updateRmStock = $this->db->prepare("
                UPDATE `raw_materials` 
                SET `current_stock` = `current_stock` + :qty 
                WHERE `id` = :id
            ");

            $recordTrans = $this->db->prepare("
                INSERT INTO `stock_transactions` (
                    `id`, `transaction_number`, `date`, `item_id`, `item_name`,
                    `item_category`, `transaction_type`, `reference_document`,
                    `stock_in`, `stock_out`, `balance_after`, `unit`, `notes`
                ) VALUES (
                    :id, :transaction_number, :date, :item_id, :item_name,
                    'RAW_MATERIAL', 'PURCHASE_RECEIPT', :reference_document,
                    :stock_in, 0, :bal_after,
                    :unit, :notes
                )
            ");

            foreach ($items as $it) {
                $matId = $it['materialId'] ?? $it['material_id'];
                $matName = $it['materialName'] ?? $it['material_name'];
                $ordQty = (float)($it['orderedQuantity'] ?? $it['ordered_quantity'] ?? 0);
                $recQty = (float)($it['receivedQuantity'] ?? $it['received_quantity'] ?? 0);
                $accQty = (float)($it['acceptedQuantity'] ?? $it['accepted_quantity'] ?? 0);
                $rejQty = (float)($it['rejectedQuantity'] ?? $it['rejected_quantity'] ?? 0);
                $unit = $it['unit'] ?? 'KG';

                $stmtItem->execute([
                    ':goods_receipt_id' => $id,
                    ':material_id' => $matId,
                    ':material_name' => $matName,
                    ':ordered_quantity' => $ordQty,
                    ':received_quantity' => $recQty,
                    ':accepted_quantity' => $accQty,
                    ':rejected_quantity' => $rejQty,
                    ':unit' => $unit,
                    ':remarks' => $it['remarks'] ?? '',
                ]);

                // Update PO Item received quantity
                $this->db->prepare("
                    UPDATE `purchase_order_items`
                    SET `received_quantity` = `received_quantity` + :rec_qty
                    WHERE `po_id` = :po_id AND `material_id` = :material_id
                ")->execute([
                    ':rec_qty' => $accQty,
                    ':po_id' => $poId,
                    ':material_id' => $matId,
                ]);

                // Increase Raw Material Stock
                $updateRmStock->execute([':qty' => $accQty, ':id' => $matId]);

                $stmtBal = $this->db->prepare("SELECT `current_stock` FROM `raw_materials` WHERE `id` = :id");
                $stmtBal->execute([':id' => $matId]);
                $balAfter = (float)$stmtBal->fetchColumn();

                // Record Stock Transaction
                $txId = 'tx-' . uniqid();
                $txNum = 'TX-' . date('Ymd') . '-' . rand(1000, 9999);
                $recordTrans->execute([
                    ':id' => $txId,
                    ':transaction_number' => $txNum,
                    ':date' => $data['receiptDate'] ?? date('Y-m-d'),
                    ':item_id' => $matId,
                    ':item_name' => $matName,
                    ':reference_document' => $receiptNumber,
                    ':stock_in' => $accQty,
                    ':bal_after' => $balAfter,
                    ':unit' => $unit,
                    ':notes' => "GRN Received from PO {$poId}",
                ]);
            }

            // Update PO Status to RECEIVED or PARTIALLY_RECEIVED
            $this->db->prepare("
                UPDATE `purchase_orders`
                SET `status` = 'RECEIVED'
                WHERE `id` = :po_id
            ")->execute([':po_id' => $poId]);

            $this->commit();
            return $this->getGrnById($id);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function deleteGoodsReceipt(string $id): bool {
        $this->beginTransaction();
        try {
            $grn = $this->getGrnById($id);
            if (!$grn) return false;

            // Reverse raw material stock and PO item received_quantity
            $stmtItems = $this->db->prepare("SELECT * FROM `goods_receipt_items` WHERE `goods_receipt_id` = :id");
            $stmtItems->execute([':id' => $id]);
            $items = $stmtItems->fetchAll();

            $updateRmStock = $this->db->prepare("
                UPDATE `raw_materials` 
                SET `current_stock` = GREATEST(0, `current_stock` - :qty) 
                WHERE `id` = :id
            ");
            $updatePoItem = $this->db->prepare("
                UPDATE `purchase_order_items`
                SET `received_quantity` = GREATEST(0, `received_quantity` - :rec_qty)
                WHERE `po_id` = :po_id AND `material_id` = :material_id
            ");

            foreach ($items as $it) {
                $accQty = (float)($it['accepted_quantity'] ?? 0);
                $matId = $it['material_id'];
                if ($accQty > 0 && $matId) {
                    $updateRmStock->execute([':qty' => $accQty, ':id' => $matId]);
                    if (!empty($grn['poId'])) {
                        $updatePoItem->execute([':rec_qty' => $accQty, ':po_id' => $grn['poId'], ':material_id' => $matId]);
                    }
                }
            }

            if (!empty($grn['poId'])) {
                $this->db->prepare("UPDATE `purchase_orders` SET `status` = 'ORDERED' WHERE `id` = :po_id")->execute([':po_id' => $grn['poId']]);
            }

            $this->db->prepare("DELETE FROM `stock_transactions` WHERE `reference_document` = :rn")->execute([':rn' => $grn['receiptNumber'] ?? $id]);
            $this->db->prepare("DELETE FROM `goods_receipt_items` WHERE `goods_receipt_id` = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM `goods_receipts` WHERE `id` = :id")->execute([':id' => $id]);

            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
