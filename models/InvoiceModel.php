<?php
require_once __DIR__ . '/BaseModel.php';

class InvoiceModel extends BaseModel {
    public function getInvoices(?string $status = null, ?string $customerId = null): array {
        $sql = "SELECT * FROM `invoices` WHERE 1=1";
        $params = [];

        if ($status) {
            $sql .= " AND `payment_status` = :status";
            $params[':status'] = $status;
        }
        if ($customerId) {
            $sql .= " AND `customer_id` = :customerId";
            $params[':customerId'] = $customerId;
        }

        $sql .= " ORDER BY `invoice_date` DESC, `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $invoices = $stmt->fetchAll();

        return array_map(function($inv) {
            $d = self::toCamelCase($inv);
            $d['subtotal'] = (float)$d['subtotal'];
            $d['discountTotal'] = (float)$d['discountTotal'];
            $d['taxableAmount'] = (float)$d['taxableAmount'];
            $d['cgstTotal'] = (float)$d['cgstTotal'];
            $d['sgstTotal'] = (float)$d['sgstTotal'];
            $d['igstTotal'] = (float)$d['igstTotal'];
            $d['taxAmount'] = (float)$d['taxAmount'];
            $d['grandTotal'] = (float)$d['grandTotal'];
            $d['receivedAmount'] = (float)$d['receivedAmount'];
            $d['outstandingAmount'] = (float)$d['outstandingAmount'];
            $d['items'] = $this->getInvoiceItems($inv['id']);
            return $d;
        }, $invoices);
    }

    public function getInvoiceById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `invoices` WHERE `id` = :id OR `invoice_number` = :num LIMIT 1");
        $stmt->execute([':id' => $id, ':num' => $id]);
        $inv = $stmt->fetch();
        if (!$inv) return null;

        $d = self::toCamelCase($inv);
        $d['subtotal'] = (float)$d['subtotal'];
        $d['discountTotal'] = (float)$d['discountTotal'];
        $d['taxableAmount'] = (float)$d['taxableAmount'];
        $d['cgstTotal'] = (float)$d['cgstTotal'];
        $d['sgstTotal'] = (float)$d['sgstTotal'];
        $d['igstTotal'] = (float)$d['igstTotal'];
        $d['taxAmount'] = (float)$d['taxAmount'];
        $d['grandTotal'] = (float)$d['grandTotal'];
        $d['receivedAmount'] = (float)$d['receivedAmount'];
        $d['outstandingAmount'] = (float)$d['outstandingAmount'];
        $d['items'] = $this->getInvoiceItems($inv['id']);
        return $d;
    }

    public function getInvoiceItems(string $invoiceId): array {
        $stmt = $this->db->prepare("SELECT * FROM `invoice_items` WHERE `invoice_id` = :invoice_id");
        $stmt->execute([':invoice_id' => $invoiceId]);
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['quantity'] = (float)$d['quantity'];
            $d['rate'] = (float)$d['rate'];
            $d['discountPercent'] = (float)$d['discountPercent'];
            $d['taxableValue'] = (float)$d['taxableValue'];
            $d['cgstRate'] = (float)$d['cgstRate'];
            $d['cgstAmount'] = (float)$d['cgstAmount'];
            $d['sgstRate'] = (float)$d['sgstRate'];
            $d['sgstAmount'] = (float)$d['sgstAmount'];
            $d['igstRate'] = (float)$d['igstRate'];
            $d['igstAmount'] = (float)$d['igstAmount'];
            $d['lineTotal'] = (float)$d['lineTotal'];
            return $d;
        }, $rows);
    }

    public function createInvoice(array $data): array {
        $this->beginTransaction();
        try {
            $id = $data['id'] ?? ('inv-' . time() . rand(100, 999));
            $invNum = trim($data['invoiceNumber'] ?? $data['invoice_number'] ?? ('INV-' . date('Ymd') . '-' . rand(100, 999)));

            // Duplicate Entry check
            $stmtCheck = $this->db->prepare("SELECT `id`, `invoice_number` FROM `invoices` WHERE `invoice_number` = :in LIMIT 1");
            $stmtCheck->execute([':in' => $invNum]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Duplicate Entry: An invoice with number '{$invNum}' already exists in the system.");
            }

            $invType = $data['invoiceType'] ?? $data['invoice_type'] ?? 'GST';
            $isGst = ($invType === 'GST');

            $items = $data['items'] ?? [];
            $subtotal = 0;
            $discountTotal = 0;
            $taxableAmount = 0;
            $cgstTotal = 0;
            $sgstTotal = 0;
            $igstTotal = 0;
            $taxAmount = 0;
            $grandTotal = 0;

            $processedItems = [];
            foreach ($items as $idx => $it) {
                $qty = (float)($it['quantity'] ?? 0);
                $rate = (float)($it['rate'] ?? 0);
                $discPct = (float)($it['discountPercent'] ?? $it['discount_percent'] ?? 0);

                $lineSub = $qty * $rate;
                $lineDisc = ($lineSub * $discPct) / 100;
                $taxable = $lineSub - $lineDisc;

                $cgstRate = $isGst ? (float)($it['cgstRate'] ?? $it['cgst_rate'] ?? 2.5) : 0;
                $sgstRate = $isGst ? (float)($it['sgstRate'] ?? $it['sgst_rate'] ?? 2.5) : 0;
                $igstRate = $isGst ? (float)($it['igstRate'] ?? $it['igst_rate'] ?? 0) : 0;

                $cgst = round(($taxable * $cgstRate) / 100, 2);
                $sgst = round(($taxable * $sgstRate) / 100, 2);
                $igst = round(($taxable * $igstRate) / 100, 2);
                $lineTax = $cgst + $sgst + $igst;
                $lineTot = $taxable + $lineTax;

                $subtotal += $lineSub;
                $discountTotal += $lineDisc;
                $taxableAmount += $taxable;
                $cgstTotal += $cgst;
                $sgstTotal += $sgst;
                $igstTotal += $igst;
                $taxAmount += $lineTax;
                $grandTotal += $lineTot;

                $processedItems[] = [
                    'id' => $it['id'] ?? ("invi-{$id}-{$idx}"),
                    'productId' => $it['productId'] ?? $it['product_id'] ?? null,
                    'description' => $it['description'] ?? 'Ice Cream Product',
                    'flavor' => $it['flavor'] ?? null,
                    'hsnCode' => $it['hsnCode'] ?? $it['hsn_code'] ?? '21050000',
                    'quantity' => $qty,
                    'unit' => $it['unit'] ?? 'Nos',
                    'rate' => $rate,
                    'discountPercent' => $discPct,
                    'taxableValue' => $taxable,
                    'cgstRate' => $cgstRate,
                    'cgstAmount' => $cgst,
                    'sgstRate' => $sgstRate,
                    'sgstAmount' => $sgst,
                    'igstRate' => $igstRate,
                    'igstAmount' => $igst,
                    'lineTotal' => $lineTot,
                ];
            }

            // Round grand total to nearest 2 decimals or 0.50 round off
            $grandTotal = round($grandTotal, 2);
            $recAmount = (float)($data['receivedAmount'] ?? $data['received_amount'] ?? 0);
            $outAmount = $grandTotal - $recAmount;
            $payStatus = ($outAmount <= 0) ? 'PAID' : (($recAmount > 0) ? 'PARTIALLY_PAID' : 'UNPAID');

            $stmt = $this->db->prepare("
                INSERT INTO `invoices` (
                    `id`, `invoice_number`, `invoice_date`, `due_date`,
                    `order_id`, `order_number`, `challan_id`, `challan_number`,
                    `customer_id`, `customer_name`, `customer_gstin`,
                    `billing_address`, `shipping_address`, `invoice_type`,
                    `subtotal`, `discount_total`, `taxable_amount`,
                    `cgst_total`, `sgst_total`, `igst_total`, `tax_amount`,
                    `grand_total`, `received_amount`, `outstanding_amount`,
                    `payment_status`, `terms_and_conditions`, `notes`, `sent_date`
                ) VALUES (
                    :id, :invoice_number, :invoice_date, :due_date,
                    :order_id, :order_number, :challan_id, :challan_number,
                    :customer_id, :customer_name, :customer_gstin,
                    :billing_address, :shipping_address, :invoice_type,
                    :subtotal, :discount_total, :taxable_amount,
                    :cgst_total, :sgst_total, :igst_total, :tax_amount,
                    :grand_total, :received_amount, :outstanding_amount,
                    :payment_status, :terms_and_conditions, :notes, :sent_date
                )
            ");
            $stmt->execute([
                ':id' => $id,
                ':invoice_number' => $invNum,
                ':invoice_date' => $data['invoiceDate'] ?? $data['invoice_date'] ?? date('Y-m-d'),
                ':due_date' => $data['dueDate'] ?? $data['due_date'] ?? date('Y-m-d', strtotime('+30 days')),
                ':order_id' => $data['orderId'] ?? $data['order_id'] ?? null,
                ':order_number' => $data['orderNumber'] ?? $data['order_number'] ?? null,
                ':challan_id' => $data['challanId'] ?? $data['challan_id'] ?? null,
                ':challan_number' => $data['challanNumber'] ?? $data['challan_number'] ?? null,
                ':customer_id' => $data['customerId'] ?? $data['customer_id'],
                ':customer_name' => $data['customerName'] ?? $data['customer_name'],
                ':customer_gstin' => $data['customerGstin'] ?? $data['customer_gstin'] ?? null,
                ':billing_address' => $data['billingAddress'] ?? $data['billing_address'] ?? '',
                ':shipping_address' => $data['shippingAddress'] ?? $data['shipping_address'] ?? '',
                ':invoice_type' => $invType,
                ':subtotal' => $subtotal,
                ':discount_total' => $discountTotal,
                ':taxable_amount' => $taxableAmount,
                ':cgst_total' => $cgstTotal,
                ':sgst_total' => $sgstTotal,
                ':igst_total' => $igstTotal,
                ':tax_amount' => $taxAmount,
                ':grand_total' => $grandTotal,
                ':received_amount' => $recAmount,
                ':outstanding_amount' => $outAmount,
                ':payment_status' => $payStatus,
                ':terms_and_conditions' => $data['termsAndConditions'] ?? $data['terms_and_conditions'] ?? "1. Goods Once Sold Will Not Be Take Back Or Exchanged.\n2. Expired (or) Complaints Goods Only Will Be Exchanged.\n3. We Abide By The Law Under Chennai Jurisdiction.",
                ':notes' => $data['notes'] ?? 'Thanks For Your Business!',
                ':sent_date' => $data['sentDate'] ?? $data['sent_date'] ?? null,
            ]);

            $stmtItem = $this->db->prepare("
                INSERT INTO `invoice_items` (
                    `id`, `invoice_id`, `product_id`, `description`, `flavor`,
                    `hsn_code`, `quantity`, `unit`, `rate`, `discount_percent`,
                    `taxable_value`, `cgst_rate`, `cgst_amount`, `sgst_rate`,
                    `sgst_amount`, `igst_rate`, `igst_amount`, `line_total`
                ) VALUES (
                    :id, :invoice_id, :product_id, :description, :flavor,
                    :hsn_code, :quantity, :unit, :rate, :discount_percent,
                    :taxable_value, :cgst_rate, :cgst_amount, :sgst_rate,
                    :sgst_amount, :igst_rate, :igst_amount, :line_total
                )
            ");

            foreach ($processedItems as $it) {
                $stmtItem->execute([
                    ':id' => $it['id'],
                    ':invoice_id' => $id,
                    ':product_id' => $it['productId'],
                    ':description' => $it['description'],
                    ':flavor' => $it['flavor'],
                    ':hsn_code' => $it['hsnCode'],
                    ':quantity' => $it['quantity'],
                    ':unit' => $it['unit'],
                    ':rate' => $it['rate'],
                    ':discount_percent' => $it['discountPercent'],
                    ':taxable_value' => $it['taxableValue'],
                    ':cgst_rate' => $it['cgstRate'],
                    ':cgst_amount' => $it['cgstAmount'],
                    ':sgst_rate' => $it['sgstRate'],
                    ':sgst_amount' => $it['sgstAmount'],
                    ':igst_rate' => $it['igstRate'],
                    ':igst_amount' => $it['igstAmount'],
                    ':line_total' => $it['lineTotal'],
                ]);
            }

            $this->commit();
            return $this->getInvoiceById($id);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function updateInvoice(string $id, array $data): ?array {
        $existing = $this->getInvoiceById($id);
        if (!$existing) throw new Exception("Invoice not found.");

        $this->beginTransaction();
        try {
            $invType = $data['invoiceType'] ?? $data['invoice_type'] ?? $existing['invoiceType'];
            $isGst = ($invType === 'GST');

            $items = $data['items'] ?? $existing['items'];
            $subtotal = 0;
            $discountTotal = 0;
            $taxableAmount = 0;
            $cgstTotal = 0;
            $sgstTotal = 0;
            $igstTotal = 0;
            $taxAmount = 0;
            $grandTotal = 0;

            $processedItems = [];
            foreach ($items as $idx => $it) {
                $qty = (float)($it['quantity'] ?? 0);
                $rate = (float)($it['rate'] ?? 0);
                $discPct = (float)($it['discountPercent'] ?? $it['discount_percent'] ?? 0);

                $lineSub = $qty * $rate;
                $lineDisc = ($lineSub * $discPct) / 100;
                $taxable = $lineSub - $lineDisc;

                $cgstRate = $isGst ? (float)($it['cgstRate'] ?? $it['cgst_rate'] ?? 2.5) : 0;
                $sgstRate = $isGst ? (float)($it['sgstRate'] ?? $it['sgst_rate'] ?? 2.5) : 0;
                $igstRate = $isGst ? (float)($it['igstRate'] ?? $it['igst_rate'] ?? 0) : 0;

                $cgst = round(($taxable * $cgstRate) / 100, 2);
                $sgst = round(($taxable * $sgstRate) / 100, 2);
                $igst = round(($taxable * $igstRate) / 100, 2);
                $lineTax = $cgst + $sgst + $igst;
                $lineTot = $taxable + $lineTax;

                $subtotal += $lineSub;
                $discountTotal += $lineDisc;
                $taxableAmount += $taxable;
                $cgstTotal += $cgst;
                $sgstTotal += $sgst;
                $igstTotal += $igst;
                $taxAmount += $lineTax;
                $grandTotal += $lineTot;

                $processedItems[] = [
                    'id' => $it['id'] ?? ("invi-{$id}-{$idx}"),
                    'productId' => $it['productId'] ?? $it['product_id'] ?? null,
                    'description' => $it['description'] ?? 'Ice Cream Product',
                    'flavor' => $it['flavor'] ?? null,
                    'hsnCode' => $it['hsnCode'] ?? $it['hsn_code'] ?? '21050000',
                    'quantity' => $qty,
                    'unit' => $it['unit'] ?? 'Nos',
                    'rate' => $rate,
                    'discountPercent' => $discPct,
                    'taxableValue' => $taxable,
                    'cgstRate' => $cgstRate,
                    'cgstAmount' => $cgst,
                    'sgstRate' => $sgstRate,
                    'sgstAmount' => $sgst,
                    'igstRate' => $igstRate,
                    'igstAmount' => $igst,
                    'lineTotal' => $lineTot,
                ];
            }

            $grandTotal = round($grandTotal, 2);
            $recAmount = (float)$existing['receivedAmount'];
            $outAmount = $grandTotal - $recAmount;
            // Maintain status logic without allowing direct overwrite to preserve integrity
            $payStatus = ($outAmount <= 0) ? 'PAID' : (($recAmount > 0) ? 'PARTIALLY_PAID' : 'UNPAID');

            $stmt = $this->db->prepare("
                UPDATE `invoices` SET
                    `invoice_date` = :invoice_date,
                    `due_date` = :due_date,
                    `customer_id` = :customer_id,
                    `customer_name` = :customer_name,
                    `customer_gstin` = :customer_gstin,
                    `billing_address` = :billing_address,
                    `shipping_address` = :shipping_address,
                    `invoice_type` = :invoice_type,
                    `subtotal` = :subtotal,
                    `discount_total` = :discount_total,
                    `taxable_amount` = :taxable_amount,
                    `cgst_total` = :cgst_total,
                    `sgst_total` = :sgst_total,
                    `igst_total` = :igst_total,
                    `tax_amount` = :tax_amount,
                    `grand_total` = :grand_total,
                    `outstanding_amount` = :outstanding_amount,
                    `payment_status` = :payment_status,
                    `terms_and_conditions` = :terms_and_conditions,
                    `notes` = :notes
                WHERE `id` = :id
            ");
            $stmt->execute([
                ':id' => $id,
                ':invoice_date' => $data['invoiceDate'] ?? $data['invoice_date'] ?? $existing['invoiceDate'],
                ':due_date' => $data['dueDate'] ?? $data['due_date'] ?? $existing['dueDate'],
                ':customer_id' => $data['customerId'] ?? $data['customer_id'] ?? $existing['customerId'],
                ':customer_name' => $data['customerName'] ?? $data['customer_name'] ?? $existing['customerName'],
                ':customer_gstin' => $data['customerGstin'] ?? $data['customer_gstin'] ?? $existing['customerGstin'],
                ':billing_address' => $data['billingAddress'] ?? $data['billing_address'] ?? $existing['billingAddress'],
                ':shipping_address' => $data['shippingAddress'] ?? $data['shipping_address'] ?? $existing['shippingAddress'],
                ':invoice_type' => $invType,
                ':subtotal' => $subtotal,
                ':discount_total' => $discountTotal,
                ':taxable_amount' => $taxableAmount,
                ':cgst_total' => $cgstTotal,
                ':sgst_total' => $sgstTotal,
                ':igst_total' => $igstTotal,
                ':tax_amount' => $taxAmount,
                ':grand_total' => $grandTotal,
                ':outstanding_amount' => $outAmount,
                ':payment_status' => $payStatus,
                ':terms_and_conditions' => $data['termsAndConditions'] ?? $data['terms_and_conditions'] ?? $existing['termsAndConditions'],
                ':notes' => $data['notes'] ?? $existing['notes'],
            ]);

            // Re-insert invoice items
            $this->db->prepare("DELETE FROM `invoice_items` WHERE `invoice_id` = :invoice_id")->execute([':invoice_id' => $id]);

            $stmtItem = $this->db->prepare("
                INSERT INTO `invoice_items` (
                    `id`, `invoice_id`, `product_id`, `description`, `flavor`,
                    `hsn_code`, `quantity`, `unit`, `rate`, `discount_percent`,
                    `taxable_value`, `cgst_rate`, `cgst_amount`, `sgst_rate`,
                    `sgst_amount`, `igst_rate`, `igst_amount`, `line_total`
                ) VALUES (
                    :id, :invoice_id, :product_id, :description, :flavor,
                    :hsn_code, :quantity, :unit, :rate, :discount_percent,
                    :taxable_value, :cgst_rate, :cgst_amount, :sgst_rate,
                    :sgst_amount, :igst_rate, :igst_amount, :line_total
                )
            ");

            foreach ($processedItems as $it) {
                $stmtItem->execute([
                    ':id' => $it['id'],
                    ':invoice_id' => $id,
                    ':product_id' => $it['productId'],
                    ':description' => $it['description'],
                    ':flavor' => $it['flavor'],
                    ':hsn_code' => $it['hsnCode'],
                    ':quantity' => $it['quantity'],
                    ':unit' => $it['unit'],
                    ':rate' => $it['rate'],
                    ':discount_percent' => $it['discountPercent'],
                    ':taxable_value' => $it['taxableValue'],
                    ':cgst_rate' => $it['cgstRate'],
                    ':cgst_amount' => $it['cgstAmount'],
                    ':sgst_rate' => $it['sgstRate'],
                    ':sgst_amount' => $it['sgstAmount'],
                    ':igst_rate' => $it['igstRate'],
                    ':igst_amount' => $it['igstAmount'],
                    ':line_total' => $it['lineTotal'],
                ]);
            }

            $this->commit();
            return $this->getInvoiceById($id);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function deleteInvoice(string $id): bool {
        $this->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM `payment_allocations` WHERE `invoice_id` = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM `invoice_items` WHERE `invoice_id` = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM `invoices` WHERE `id` = :id")->execute([':id' => $id]);
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
