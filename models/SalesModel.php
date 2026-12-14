<?php
require_once __DIR__ . '/BaseModel.php';

class SalesModel extends BaseModel {
    // -------------------------------------------------------------
    // SALES ORDERS
    // -------------------------------------------------------------
    public function getSalesOrders(?string $status = null): array {
        $sql = "SELECT * FROM `sales_orders`";
        $params = [];
        if ($status) {
            $sql .= " WHERE `status` = :status";
            $params[':status'] = $status;
        }
        $sql .= " ORDER BY `order_date` DESC, `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        return array_map(function($o) {
            $d = self::toCamelCase($o);
            $d['subtotal'] = (float)$d['subtotal'];
            $d['discountTotal'] = (float)$d['discountTotal'];
            $d['taxTotal'] = (float)$d['taxTotal'];
            $d['grandTotal'] = (float)$d['grandTotal'];
            $d['items'] = $this->getOrderItems($o['id']);
            return $d;
        }, $orders);
    }

    public function getOrderById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `sales_orders` WHERE `id` = :id OR `order_number` = :num LIMIT 1");
        $stmt->execute([':id' => $id, ':num' => $id]);
        $o = $stmt->fetch();
        if (!$o) return null;

        $d = self::toCamelCase($o);
        $d['subtotal'] = (float)$d['subtotal'];
        $d['discountTotal'] = (float)$d['discountTotal'];
        $d['taxTotal'] = (float)$d['taxTotal'];
        $d['grandTotal'] = (float)$d['grandTotal'];
        $d['items'] = $this->getOrderItems($o['id']);
        return $d;
    }

    public function getOrderItems(string $orderId): array {
        $stmt = $this->db->prepare("SELECT * FROM `sales_order_items` WHERE `order_id` = :order_id");
        $stmt->execute([':order_id' => $orderId]);
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['quantity'] = (float)$d['quantity'];
            $d['dispatchedQuantity'] = (float)$d['dispatchedQuantity'];
            $d['unitPrice'] = (float)$d['unitPrice'];
            $d['discountPercent'] = (float)$d['discountPercent'];
            $d['taxPercent'] = (float)$d['taxPercent'];
            $d['lineTotal'] = (float)$d['lineTotal'];
            return $d;
        }, $rows);
    }

    public function createOrder(array $data): array {
        $this->beginTransaction();
        try {
            $id = $data['id'] ?? ('so-' . time() . rand(100, 999));
            $orderNum = trim($data['orderNumber'] ?? $data['order_number'] ?? ('SO-' . date('Ymd') . '-' . rand(100, 999)));

            // Duplicate Entry check
            $stmtCheck = $this->db->prepare("SELECT `id`, `order_number` FROM `sales_orders` WHERE `order_number` = :on LIMIT 1");
            $stmtCheck->execute([':on' => $orderNum]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Duplicate Entry: A sales order with order number '{$orderNum}' already exists.");
            }

            $items = $data['items'] ?? [];

            $subtotal = 0;
            $discountTotal = 0;
            $taxTotal = 0;
            $grandTotal = 0;

            foreach ($items as $item) {
                $qty = (float)($item['quantity'] ?? 0);
                $rate = (float)($item['unitPrice'] ?? $item['unit_price'] ?? 0);
                $discPct = (float)($item['discountPercent'] ?? $item['discount_percent'] ?? 0);
                $taxPct = (float)($item['taxPercent'] ?? $item['tax_percent'] ?? 0);

                $lineSub = $qty * $rate;
                $lineDisc = ($lineSub * $discPct) / 100;
                $taxable = $lineSub - $lineDisc;
                $lineTax = ($taxable * $taxPct) / 100;
                $lineTot = $taxable + $lineTax;

                $subtotal += $lineSub;
                $discountTotal += $lineDisc;
                $taxTotal += $lineTax;
                $grandTotal += $lineTot;
            }

            $stmt = $this->db->prepare("
                INSERT INTO `sales_orders` (
                    `id`, `order_number`, `order_date`, `customer_id`, `customer_name`,
                    `required_delivery_date`, `subtotal`, `discount_total`, `tax_total`,
                    `grand_total`, `delivery_address`, `status`, `notes`
                ) VALUES (
                    :id, :order_number, :order_date, :customer_id, :customer_name,
                    :required_delivery_date, :subtotal, :discount_total, :tax_total,
                    :grand_total, :delivery_address, :status, :notes
                )
            ");
            $stmt->execute([
                ':id' => $id,
                ':order_number' => $orderNum,
                ':order_date' => $data['orderDate'] ?? $data['order_date'] ?? date('Y-m-d'),
                ':customer_id' => $data['customerId'] ?? $data['customer_id'],
                ':customer_name' => $data['customerName'] ?? $data['customer_name'],
                ':required_delivery_date' => $data['requiredDeliveryDate'] ?? $data['required_delivery_date'] ?? date('Y-m-d', strtotime('+3 days')),
                ':subtotal' => $subtotal,
                ':discount_total' => $discountTotal,
                ':tax_total' => $taxTotal,
                ':grand_total' => $grandTotal,
                ':delivery_address' => $data['deliveryAddress'] ?? $data['delivery_address'] ?? '',
                ':status' => $data['status'] ?? 'CONFIRMED',
                ':notes' => $data['notes'] ?? '',
            ]);

            $stmtItem = $this->db->prepare("
                INSERT INTO `sales_order_items` (
                    `id`, `order_id`, `product_id`, `product_name`, `flavor`,
                    `quantity`, `dispatched_quantity`, `unit`, `unit_price`,
                    `discount_percent`, `tax_percent`, `line_total`
                ) VALUES (
                    :id, :order_id, :product_id, :product_name, :flavor,
                    :quantity, 0, :unit, :unit_price,
                    :discount_percent, :tax_percent, :line_total
                )
            ");

            foreach ($items as $idx => $it) {
                $itemId = $it['id'] ?? ("soi-{$id}-{$idx}");
                $qty = (float)($it['quantity'] ?? 0);
                $rate = (float)($it['unitPrice'] ?? $it['unit_price'] ?? 0);
                $discPct = (float)($it['discountPercent'] ?? $it['discount_percent'] ?? 0);
                $taxPct = (float)($it['taxPercent'] ?? $it['tax_percent'] ?? 0);
                $taxable = ($qty * $rate) - (($qty * $rate * $discPct) / 100);
                $lineTot = $taxable + (($taxable * $taxPct) / 100);

                $stmtItem->execute([
                    ':id' => $itemId,
                    ':order_id' => $id,
                    ':product_id' => $it['productId'] ?? $it['product_id'],
                    ':product_name' => $it['productName'] ?? $it['product_name'],
                    ':flavor' => $it['flavor'] ?? 'Standard',
                    ':quantity' => $qty,
                    ':unit' => $it['unit'] ?? 'TUB',
                    ':unit_price' => $rate,
                    ':discount_percent' => $discPct,
                    ':tax_percent' => $taxPct,
                    ':line_total' => $lineTot,
                ]);
            }

            $this->commit();
            return $this->getOrderById($id);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function updateOrderStatus(string $id, string $status): ?array {
        $stmt = $this->db->prepare("UPDATE `sales_orders` SET `status` = :status WHERE `id` = :id");
        $stmt->execute([':id' => $id, ':status' => $status]);
        return $this->getOrderById($id);
    }

    public function deleteOrder(string $id): bool {
        $this->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM `sales_order_items` WHERE `order_id` = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM `sales_orders` WHERE `id` = :id")->execute([':id' => $id]);
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    // -------------------------------------------------------------
    // DELIVERY CHALLANS
    // -------------------------------------------------------------
    public function getDeliveryChallans(): array {
        $stmt = $this->db->query("SELECT * FROM `delivery_challans` ORDER BY `date` DESC, `created_at` DESC");
        $challans = $stmt->fetchAll();
        return array_map(function($c) {
            $d = self::toCamelCase($c);
            $d['items'] = $this->getChallanItems($c['id']);
            return $d;
        }, $challans);
    }

    public function getChallanById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `delivery_challans` WHERE `id` = :id OR `challan_number` = :num LIMIT 1");
        $stmt->execute([':id' => $id, ':num' => $id]);
        $c = $stmt->fetch();
        if (!$c) return null;

        $d = self::toCamelCase($c);
        $d['items'] = $this->getChallanItems($c['id']);
        return $d;
    }

    public function getChallanItems(string $challanId): array {
        $stmt = $this->db->prepare("SELECT * FROM `delivery_challan_items` WHERE `challan_id` = :challan_id");
        $stmt->execute([':challan_id' => $challanId]);
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['quantityDispatched'] = (float)$d['quantityDispatched'];
            return $d;
        }, $rows);
    }

    public function createDeliveryChallan(array $data): array {
        $this->beginTransaction();
        try {
            $id = $data['id'] ?? ('dc-' . time() . rand(100, 999));
            $dcNum = trim($data['challanNumber'] ?? $data['challan_number'] ?? ('DC-' . date('Ymd') . '-' . rand(100, 999)));

            // Duplicate Entry check
            $stmtCheck = $this->db->prepare("SELECT `id`, `challan_number` FROM `delivery_challans` WHERE `challan_number` = :cn LIMIT 1");
            $stmtCheck->execute([':cn' => $dcNum]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Duplicate Entry: A delivery challan with challan number '{$dcNum}' already exists.");
            }

            $orderId = $data['orderId'] ?? $data['order_id'] ?? '';
            $items = $data['items'] ?? [];

            $stmt = $this->db->prepare("
                INSERT INTO `delivery_challans` (
                    `id`, `challan_number`, `date`, `order_id`, `order_number`,
                    `customer_id`, `customer_name`, `delivery_address`,
                    `vehicle_details`, `driver_name`, `contact_number`,
                    `receiver_acknowledgement`, `notes`
                ) VALUES (
                    :id, :challan_number, :date, :order_id, :order_number,
                    :customer_id, :customer_name, :delivery_address,
                    :vehicle_details, :driver_name, :contact_number,
                    :receiver_acknowledgement, :notes
                )
            ");
            $stmt->execute([
                ':id' => $id,
                ':challan_number' => $dcNum,
                ':date' => $data['date'] ?? date('Y-m-d'),
                ':order_id' => $orderId,
                ':order_number' => $data['orderNumber'] ?? $data['order_number'] ?? '',
                ':customer_id' => $data['customerId'] ?? $data['customer_id'],
                ':customer_name' => $data['customerName'] ?? $data['customer_name'],
                ':delivery_address' => $data['deliveryAddress'] ?? $data['delivery_address'] ?? '',
                ':vehicle_details' => $data['vehicleDetails'] ?? $data['vehicle_details'] ?? null,
                ':driver_name' => $data['driverName'] ?? $data['driver_name'] ?? null,
                ':contact_number' => $data['contactNumber'] ?? $data['contact_number'] ?? null,
                ':receiver_acknowledgement' => $data['receiverAcknowledgement'] ?? null,
                ':notes' => $data['notes'] ?? '',
            ]);

            $stmtItem = $this->db->prepare("
                INSERT INTO `delivery_challan_items` (
                    `challan_id`, `product_id`, `product_name`, `flavor`,
                    `batch_code`, `quantity_dispatched`, `unit`
                ) VALUES (
                    :challan_id, :product_id, :product_name, :flavor,
                    :batch_code, :quantity_dispatched, :unit
                )
            ");

            $updateOrderItems = $this->db->prepare("
                UPDATE `sales_order_items`
                SET `dispatched_quantity` = `dispatched_quantity` + :qty
                WHERE `order_id` = :order_id AND `product_id` = :product_id AND `flavor` = :flavor
            ");

            $deductFp = $this->db->prepare("
                UPDATE `finished_products`
                SET `current_stock` = GREATEST(0, `current_stock` - :qty)
                WHERE `id` = :id
            ");

            foreach ($items as $it) {
                $pId = $it['productId'] ?? $it['product_id'];
                $pName = $it['productName'] ?? $it['product_name'];
                $flavor = $it['flavor'] ?? 'Standard';
                $batchCode = $it['batchCode'] ?? $it['batch_code'] ?? 'BATCH-01';
                $qty = (float)($it['quantityDispatched'] ?? $it['quantity_dispatched'] ?? 0);
                $unit = $it['unit'] ?? 'TUB';

                $stmtItem->execute([
                    ':challan_id' => $id,
                    ':product_id' => $pId,
                    ':product_name' => $pName,
                    ':flavor' => $flavor,
                    ':batch_code' => $batchCode,
                    ':quantity_dispatched' => $qty,
                    ':unit' => $unit,
                ]);

                if ($orderId) {
                    $updateOrderItems->execute([
                        ':qty' => $qty,
                        ':order_id' => $orderId,
                        ':product_id' => $pId,
                        ':flavor' => $flavor,
                    ]);
                }

                $deductFp->execute([':qty' => $qty, ':id' => $pId]);

                $stmtBal = $this->db->prepare("SELECT `current_stock` FROM `finished_products` WHERE `id` = :p_id");
                $stmtBal->execute([':p_id' => $pId]);
                $balAfter = (float)$stmtBal->fetchColumn();

                // Stock transaction
                $txId = 'tx-' . uniqid();
                $this->db->prepare("
                    INSERT INTO `stock_transactions` (
                        `id`, `transaction_number`, `date`, `item_id`, `item_name`,
                        `item_category`, `transaction_type`, `reference_document`,
                        `stock_in`, `stock_out`, `balance_after`, `unit`, `batch_code`, `notes`
                    ) VALUES (
                        :id, :tx_number, :date, :item_id, :item_name,
                        'FINISHED_GOOD', 'SALES_DISPATCH', :dc_num,
                        0, :qty, :bal_after,
                        :unit, :batch_code, 'Dispatched via Delivery Challan'
                    )
                ")->execute([
                    ':id' => $txId,
                    ':tx_number' => 'TX-' . date('Ymd') . '-' . rand(1000, 9999),
                    ':date' => $data['date'] ?? date('Y-m-d'),
                    ':item_id' => $pId,
                    ':item_name' => $pName,
                    ':dc_num' => $dcNum,
                    ':qty' => $qty,
                    ':bal_after' => $balAfter,
                    ':unit' => $unit,
                    ':batch_code' => $batchCode,
                ]);
            }

            if ($orderId) {
                $this->db->prepare("
                    UPDATE `sales_orders`
                    SET `status` = 'DISPATCHED'
                    WHERE `id` = :order_id
                ")->execute([':order_id' => $orderId]);
            }

            $this->commit();
            return $this->getChallanById($id);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function deleteDeliveryChallan(string $id): bool {
        $this->beginTransaction();
        try {
            $challan = $this->getChallanById($id);
            if ($challan && !empty($challan['items'])) {
                foreach ($challan['items'] as $item) {
                    $qty = (float)($item['quantityDispatched'] ?? 0);
                    $pId = $item['productId'] ?? null;
                    if ($pId && $qty > 0) {
                        $this->db->prepare("UPDATE `finished_products` SET `current_stock` = `current_stock` + :qty WHERE `id` = :id")
                                 ->execute([':qty' => $qty, ':id' => $pId]);
                    }
                }
            }
            $this->db->prepare("DELETE FROM `delivery_challan_items` WHERE `challan_id` = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM `delivery_challans` WHERE `id` = :id")->execute([':id' => $id]);
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
