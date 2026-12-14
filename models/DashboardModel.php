<?php
require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/InventoryModel.php';

class DashboardModel extends BaseModel {
    public function getSummary(): array {
        $inventoryModel = new InventoryModel();
        $inventoryValuation = $inventoryModel->getInventoryValuation();

        // 1. Revenue & Outstanding from Invoices
        $invStmt = $this->db->query("
            SELECT 
                COALESCE(SUM(`grand_total`), 0) as total_revenue,
                COALESCE(SUM(`received_amount`), 0) as total_received,
                COALESCE(SUM(`outstanding_amount`), 0) as total_outstanding,
                COUNT(*) as total_invoices
            FROM `invoices`
        ");
        $invSummary = $invStmt->fetch();

        // 2. Active Production Batches
        $batchCount = $this->db->query("
            SELECT COUNT(*) 
            FROM `production_batches` 
            WHERE `current_stage` NOT IN ('COMPLETED', 'CANCELLED')
        ")->fetchColumn();

        // 3. Low Stock Items Count
        $lowStockCount = count($inventoryModel->getLowStockAlerts());

        // 4. Pending Sales Orders
        $pendingOrders = $this->db->query("
            SELECT COUNT(*) 
            FROM `sales_orders` 
            WHERE `status` NOT IN ('DISPATCHED', 'CANCELLED')
        ")->fetchColumn();

        // 5. Monthly Sales Chart Data (Last 6 months)
        $monthlyStmt = $this->db->query("
            SELECT 
                DATE_FORMAT(`invoice_date`, '%b %Y') as month_label,
                DATE_FORMAT(`invoice_date`, '%Y-%m') as sort_key,
                COALESCE(SUM(`grand_total`), 0) as sales_amount,
                COUNT(*) as invoice_count
            FROM `invoices`
            GROUP BY sort_key, month_label
            ORDER BY sort_key ASC
            LIMIT 12
        ");
        $monthlySales = $monthlyStmt->fetchAll();

        // 6. Top Flavors Breakdown
        $flavorStmt = $this->db->query("
            SELECT 
                COALESCE(`flavor`, 'Other') as flavor_name,
                SUM(`quantity`) as total_quantity,
                SUM(`line_total`) as total_sales
            FROM `invoice_items`
            GROUP BY `flavor`
            ORDER BY total_sales DESC
            LIMIT 6
        ");
        $topFlavors = $flavorStmt->fetchAll();

        // 7. Recent Invoices
        $recentInvStmt = $this->db->query("
            SELECT `id`, `invoice_number`, `invoice_date`, `customer_name`, `grand_total`, `payment_status`
            FROM `invoices`
            ORDER BY `invoice_date` DESC, `created_at` DESC
            LIMIT 5
        ");
        $recentInvoices = $recentInvStmt->fetchAll();

        return [
            'totalRevenue' => (float)$invSummary['total_revenue'],
            'totalReceived' => (float)$invSummary['total_received'],
            'totalOutstanding' => (float)$invSummary['total_outstanding'],
            'totalInvoices' => (int)$invSummary['total_invoices'],
            'activeBatchesCount' => (int)$batchCount,
            'lowStockCount' => (int)$lowStockCount,
            'pendingOrdersCount' => (int)$pendingOrders,
            'inventoryValuation' => $inventoryValuation,
            'monthlySales' => array_map(function($m) {
                return [
                    'month' => $m['month_label'],
                    'sales' => (float)$m['sales_amount'],
                    'invoices' => (int)$m['invoice_count'],
                ];
            }, $monthlySales),
            'topFlavors' => array_map(function($f) {
                return [
                    'flavor' => $f['flavor_name'],
                    'quantity' => (float)$f['total_quantity'],
                    'sales' => (float)$f['total_sales'],
                ];
            }, $topFlavors),
            'recentInvoices' => array_map(function($ri) {
                $d = BaseModel::toCamelCase($ri);
                $d['grandTotal'] = (float)$d['grandTotal'];
                return $d;
            }, $recentInvoices),
        ];
    }
}
