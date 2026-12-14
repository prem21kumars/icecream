<?php
require_once __DIR__ . '/BaseModel.php';

class PaymentModel extends BaseModel {
    public function getPayments(?string $customerId = null): array {
        $sql = "SELECT * FROM `customer_payments`";
        $params = [];
        if ($customerId) {
            $sql .= " WHERE `customer_id` = :customerId";
            $params[':customerId'] = $customerId;
        }
        $sql .= " ORDER BY `payment_date` DESC, `created_at` DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $payments = $stmt->fetchAll();

        return array_map(function($p) {
            $d = self::toCamelCase($p);
            $d['amount'] = (float)$d['amount'];
            $d['allocations'] = $this->getPaymentAllocations($p['id']);
            return $d;
        }, $payments);
    }

    public function getPaymentById(string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `customer_payments` WHERE `id` = :id OR `payment_reference` = :ref LIMIT 1");
        $stmt->execute([':id' => $id, ':ref' => $id]);
        $p = $stmt->fetch();
        if (!$p) return null;

        $d = self::toCamelCase($p);
        $d['amount'] = (float)$d['amount'];
        $d['allocations'] = $this->getPaymentAllocations($p['id']);
        return $d;
    }

    public function getPaymentAllocations(string $paymentId): array {
        $stmt = $this->db->prepare("SELECT * FROM `payment_allocations` WHERE `payment_id` = :payment_id");
        $stmt->execute([':payment_id' => $paymentId]);
        $rows = $stmt->fetchAll();
        return array_map(function($r) {
            $d = self::toCamelCase($r);
            $d['invoiceTotal'] = (float)$d['invoiceTotal'];
            $d['previouslyPaid'] = (float)$d['previouslyPaid'];
            $d['outstandingBefore'] = (float)$d['outstandingBefore'];
            $d['allocatedAmount'] = (float)$d['allocatedAmount'];
            $d['remainingBalance'] = (float)$d['remainingBalance'];
            return $d;
        }, $rows);
    }

    public function createPayment(array $data): array {
        $this->beginTransaction();
        try {
            $id = $data['id'] ?? ('pay-' . time() . rand(100, 999));
            $payRef = $data['paymentReference'] ?? $data['payment_reference'] ?? ('PAY-' . date('Ymd') . '-' . rand(100, 999));
            $amount = (float)($data['amount'] ?? 0);
            $customerId = $data['customerId'] ?? $data['customer_id'];
            $allocations = $data['allocations'] ?? [];

            $stmt = $this->db->prepare("
                INSERT INTO `customer_payments` (
                    `id`, `payment_reference`, `customer_id`, `customer_name`,
                    `payment_date`, `amount`, `payment_method`, `bank_reference`,
                    `notes`, `attachment_name`, `attachment_url`
                ) VALUES (
                    :id, :payment_reference, :customer_id, :customer_name,
                    :payment_date, :amount, :payment_method, :bank_reference,
                    :notes, :attachment_name, :attachment_url
                )
            ");
            $stmt->execute([
                ':id' => $id,
                ':payment_reference' => $payRef,
                ':customer_id' => $customerId,
                ':customer_name' => $data['customerName'] ?? $data['customer_name'] ?? 'Customer',
                ':payment_date' => $data['paymentDate'] ?? $data['payment_date'] ?? date('Y-m-d'),
                ':amount' => $amount,
                ':payment_method' => $data['paymentMethod'] ?? $data['payment_method'] ?? 'BANK_TRANSFER',
                ':bank_reference' => $data['bankReference'] ?? $data['bank_reference'] ?? null,
                ':notes' => $data['notes'] ?? '',
                ':attachment_name' => $data['attachmentName'] ?? $data['attachment_name'] ?? null,
                ':attachment_url' => $data['attachmentUrl'] ?? $data['attachment_url'] ?? null,
            ]);

            $stmtAlloc = $this->db->prepare("
                INSERT INTO `payment_allocations` (
                    `payment_id`, `invoice_id`, `invoice_number`, `invoice_total`,
                    `previously_paid`, `outstanding_before`, `allocated_amount`, `remaining_balance`
                ) VALUES (
                    :payment_id, :invoice_id, :invoice_number, :invoice_total,
                    :previously_paid, :outstanding_before, :allocated_amount, :remaining_balance
                )
            ");

            $updateInv = $this->db->prepare("
                UPDATE `invoices`
                SET `received_amount` = `received_amount` + :allocated1,
                    `outstanding_amount` = GREATEST(0, `grand_total` - (`received_amount` + :allocated2)),
                    `payment_status` = CASE 
                        WHEN (`grand_total` - (`received_amount` + :allocated3)) <= 0.01 THEN 'PAID'
                        ELSE 'PARTIALLY_PAID'
                    END
                WHERE `id` = :invoice_id
            ");

            foreach ($allocations as $alloc) {
                $invId = $alloc['invoiceId'] ?? $alloc['invoice_id'];
                $allocAmt = (float)($alloc['allocatedAmount'] ?? $alloc['allocated_amount'] ?? 0);
                if ($allocAmt <= 0) continue;

                $invTotal = (float)($alloc['invoiceTotal'] ?? $alloc['invoice_total'] ?? 0);
                $prevPaid = (float)($alloc['previouslyPaid'] ?? $alloc['previously_paid'] ?? 0);
                $outBefore = (float)($alloc['outstandingBefore'] ?? $alloc['outstanding_before'] ?? ($invTotal - $prevPaid));
                $remBal = (float)($alloc['remainingBalance'] ?? $alloc['remaining_balance'] ?? ($outBefore - $allocAmt));

                $stmtAlloc->execute([
                    ':payment_id' => $id,
                    ':invoice_id' => $invId,
                    ':invoice_number' => $alloc['invoiceNumber'] ?? $alloc['invoice_number'] ?? '',
                    ':invoice_total' => $invTotal,
                    ':previously_paid' => $prevPaid,
                    ':outstanding_before' => $outBefore,
                    ':allocated_amount' => $allocAmt,
                    ':remaining_balance' => $remBal,
                ]);

                $updateInv->execute([
                    ':allocated1' => $allocAmt,
                    ':allocated2' => $allocAmt,
                    ':allocated3' => $allocAmt,
                    ':invoice_id' => $invId,
                ]);
            }

            $this->commit();
            return $this->getPaymentById($id);
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function getCustomerLedger(string $customerId): array {
        // Fetch all invoices and payments for customer
        $invoices = $this->db->prepare("
            SELECT `id`, `invoice_number`, `invoice_date` as date, 'INVOICE' as type,
                   `grand_total` as debit, 0 as credit, `outstanding_amount`
            FROM `invoices`
            WHERE `customer_id` = :cid
            ORDER BY `invoice_date` ASC
        ");
        $invoices->execute([':cid' => $customerId]);
        $invRows = $invoices->fetchAll();

        $payments = $this->db->prepare("
            SELECT `id`, `payment_reference` as invoice_number, `payment_date` as date, 'PAYMENT' as type,
                   0 as debit, `amount` as credit, 0 as outstanding_amount
            FROM `customer_payments`
            WHERE `customer_id` = :cid
            ORDER BY `payment_date` ASC
        ");
        $payments->execute([':cid' => $customerId]);
        $payRows = $payments->fetchAll();

        $entries = array_merge($invRows, $payRows);
        usort($entries, function($a, $b) {
            return strcmp($a['date'], $b['date']);
        });

        $balance = 0;
        $ledger = [];
        foreach ($entries as $row) {
            $debit = (float)$row['debit'];
            $credit = (float)$row['credit'];
            $balance += ($debit - $credit);

            $ledger[] = [
                'id' => $row['id'],
                'date' => $row['date'],
                'type' => $row['type'],
                'reference' => $row['invoice_number'],
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $balance,
            ];
        }

        return $ledger;
    }

    public function deletePayment(string $id): bool {
        $this->beginTransaction();
        try {
            $allocations = $this->getPaymentAllocations($id);
            foreach ($allocations as $alloc) {
                $invId = $alloc['invoiceId'] ?? null;
                $allocatedAmt = (float)($alloc['allocatedAmount'] ?? 0);
                if ($invId && $allocatedAmt > 0) {
                    $invStmt = $this->db->prepare("
                        UPDATE `invoices` SET
                            `received_amount` = GREATEST(0, `received_amount` - :alloc),
                            `outstanding_amount` = GREATEST(0, `grand_total` - GREATEST(0, `received_amount` - :alloc_out)),
                            `payment_status` = CASE
                                WHEN (`grand_total` - GREATEST(0, `received_amount` - :alloc_st1)) <= 0.01 THEN 'PAID'
                                WHEN GREATEST(0, `received_amount` - :alloc_st2) > 0 THEN 'PARTIALLY_PAID'
                                ELSE 'UNPAID'
                            END
                        WHERE `id` = :inv_id
                    ");
                    $invStmt->execute([
                        ':alloc' => $allocatedAmt,
                        ':alloc_out' => $allocatedAmt,
                        ':alloc_st1' => $allocatedAmt,
                        ':alloc_st2' => $allocatedAmt,
                        ':inv_id' => $invId,
                    ]);
                }
            }

            $this->db->prepare("DELETE FROM `payment_allocations` WHERE `payment_id` = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM `customer_payments` WHERE `id` = :id")->execute([':id' => $id]);

            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
