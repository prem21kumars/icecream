-- =====================================================================
-- Database Schema & Initial Data for Ice Cream Business Management System
-- Database: icecream
-- Entity: Mountain enterprises (Brand: Chillmount)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `icecream` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `icecream`;

-- ---------------------------------------------------------------------
-- 1. COMPANY SETTINGS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `company_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `company_name` VARCHAR(255) NOT NULL DEFAULT 'Mountain enterprises',
    `trade_name` VARCHAR(255) DEFAULT 'Mountain Enterprises - Chill Mount',
    `gstin` VARCHAR(50) DEFAULT '33JXIPS9555Q1Z5',
    `pan` VARCHAR(50) DEFAULT 'JXIPS9555Q',
    `cin` VARCHAR(50) DEFAULT 'U15201TN2021PTC368291',
    `fssai_number` VARCHAR(50) DEFAULT '11521034000512',
    `email` VARCHAR(100) DEFAULT 'accounts@mountainenterprises.com',
    `phone` VARCHAR(50) DEFAULT '+91 44 2655 8800',
    `address` TEXT,
    `city` VARCHAR(100) DEFAULT 'Chennai',
    `state` VARCHAR(100) DEFAULT 'Tamil Nadu',
    `pincode` VARCHAR(20) DEFAULT '600062',
    `bank_name` VARCHAR(100) DEFAULT 'IDBI Bank',
    `bank_account_number` VARCHAR(100) DEFAULT '0300102000003296',
    `bank_ifsc` VARCHAR(50) DEFAULT 'IBKL000030',
    `bank_branch` VARCHAR(100) DEFAULT 'Thirumullaivoyal, Chennai',
    `logo_url` TEXT,
    `terms_and_conditions` TEXT,
    `default_aging_hours` INT DEFAULT 12,
    `default_batch_code_prefix` VARCHAR(50) DEFAULT 'BATCH',
    `default_invoice_prefix` VARCHAR(50) DEFAULT 'INV',
    `default_challan_prefix` VARCHAR(50) DEFAULT 'DC',
    `default_po_prefix` VARCHAR(50) DEFAULT 'PO',
    `currency_symbol` VARCHAR(10) DEFAULT '₹',
    `tax_default_gst_percent` DECIMAL(5,2) DEFAULT 5.00,
    `allow_negative_stock_override` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. USERS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` VARCHAR(50) PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(100) UNIQUE,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) DEFAULT NULL,
    `role` ENUM('ADMIN', 'MANAGEMENT') NOT NULL DEFAULT 'ADMIN',
    `role_name` VARCHAR(100) DEFAULT 'System Administrator',
    `department` VARCHAR(100) DEFAULT 'Management',
    `avatar` TEXT,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2b. EMAIL SETTINGS (GMAIL / SMTP)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `smtp_host` VARCHAR(255) NOT NULL DEFAULT 'smtp.gmail.com',
    `smtp_port` INT NOT NULL DEFAULT 587,
    `smtp_username` VARCHAR(255) NOT NULL DEFAULT 'billing.mountainenterprises@gmail.com',
    `smtp_app_password` VARCHAR(255) NOT NULL DEFAULT '',
    `encryption` VARCHAR(20) NOT NULL DEFAULT 'TLS',
    `from_name` VARCHAR(255) NOT NULL DEFAULT 'Mountain Enterprises - Chillmount',
    `from_email` VARCHAR(255) NOT NULL DEFAULT 'billing.mountainenterprises@gmail.com',
    `to_addresses` TEXT,
    `cc_addresses` TEXT,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. CUSTOMERS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customers` (
    `id` VARCHAR(50) PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(255) NOT NULL,
    `contact_person` VARCHAR(100),
    `phone` VARCHAR(50),
    `email` VARCHAR(150),
    `address` TEXT,
    `gst_status` ENUM('REGISTERED', 'UNREGISTERED', 'COMPOSITION') DEFAULT 'REGISTERED',
    `gstin` VARCHAR(50),
    `billing_address` TEXT,
    `shipping_address` TEXT,
    `credit_limit` DECIMAL(15,2) DEFAULT 0.00,
    `payment_terms` VARCHAR(100) DEFAULT 'IMMEDIATE',
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_cust_code` (`code`),
    INDEX `idx_cust_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. VENDORS (SUPPLIERS)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vendors` (
    `id` VARCHAR(50) PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(255) NOT NULL,
    `contact_person` VARCHAR(100),
    `phone` VARCHAR(50),
    `email` VARCHAR(150),
    `address` TEXT,
    `supplied_materials` TEXT,
    `payment_terms` VARCHAR(100) DEFAULT 'NET_30',
    `gstin` VARCHAR(50),
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_ven_code` (`code`),
    INDEX `idx_ven_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4b. PAYMENT TERMS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payment_terms` (
    `id` VARCHAR(50) PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `is_system` TINYINT(1) DEFAULT 0,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. UNITS OF MEASUREMENT
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `units_of_measurement` (
    `id` VARCHAR(50) PRIMARY KEY,
    `code` VARCHAR(20) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `type` ENUM('WEIGHT', 'VOLUME', 'COUNT', 'CONTAINER') NOT NULL,
    `base_unit` VARCHAR(20) DEFAULT NULL,
    `conversion_factor` DECIMAL(12,4) DEFAULT 1.0000,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5b. ITEM CATEGORIES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `item_categories` (
    `id` VARCHAR(50) PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `type` ENUM('RAW_MATERIAL', 'FINISHED_PRODUCT') NOT NULL DEFAULT 'RAW_MATERIAL',
    `description` TEXT,
    `is_system` TINYINT(1) DEFAULT 0,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_cat_type` (`type`),
    INDEX `idx_cat_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. RAW MATERIALS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `raw_materials` (
    `id` VARCHAR(50) PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(255) NOT NULL,
    `hsn_sac_code` VARCHAR(16) DEFAULT NULL,
    `brand_name` VARCHAR(150) DEFAULT NULL,
    `manufacturer_name` VARCHAR(255) DEFAULT NULL,
    `category` VARCHAR(100) NOT NULL DEFAULT 'DAIRY_BASE',
    `material_type` VARCHAR(100) DEFAULT NULL,
    `unit_qty` DECIMAL(12,2) DEFAULT 0.00,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `amount` DECIMAL(12,2) DEFAULT 0.00,
    `gst_percent` DECIMAL(5,2) DEFAULT 0.00,
    `is_no_gst` TINYINT(1) DEFAULT 0,
    `opening_stock` DECIMAL(12,2) DEFAULT 0.00,
    `current_stock` DECIMAL(12,2) DEFAULT 0.00,
    `stock_on_hand` DECIMAL(12,2) DEFAULT 0.00,
    `min_stock_level` DECIMAL(12,2) DEFAULT 0.00,
    `preferred_vendor_id` VARCHAR(50) DEFAULT NULL,
    `preferred_vendor_name` VARCHAR(255) DEFAULT NULL,
    `last_purchase_rate` DECIMAL(12,2) DEFAULT 0.00,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_rm_code` (`code`),
    INDEX `idx_rm_category` (`category`),
    INDEX `idx_rm_hsn` (`hsn_sac_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. FINISHED PRODUCTS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `finished_products` (
    `id` VARCHAR(50) PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(255) NOT NULL,
    `category` VARCHAR(100) NOT NULL DEFAULT 'ICE_CREAM_TUB',
    `product_type` VARCHAR(100) DEFAULT 'Low fat',
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `is_shop` TINYINT(1) DEFAULT 0,
    `is_distributor` TINYINT(1) DEFAULT 0,
    `flavors_supported` TEXT,
    `standard_batch_size` DECIMAL(12,2) DEFAULT 500.00,
    `storage_info` VARCHAR(255) DEFAULT 'Store at -18°C',
    `current_stock` DECIMAL(12,2) DEFAULT 0.00,
    `min_stock_level` DECIMAL(12,2) DEFAULT 0.00,
    `selling_price` DECIMAL(12,2) DEFAULT 0.00,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_fp_code` (`code`),
    INDEX `idx_fp_category` (`category`),
    INDEX `idx_fp_type` (`product_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. FLAVOR INGREDIENTS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `flavor_ingredients` (
    `id` VARCHAR(50) PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `type` ENUM('ESSENCE', 'TOPPING', 'INCLUSION', 'ADDITIVE', 'PACKAGING') NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `current_stock` DECIMAL(12,2) DEFAULT 0.00,
    `min_stock_level` DECIMAL(12,2) DEFAULT 0.00,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. STOCK LOCATIONS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_locations` (
    `id` VARCHAR(50) PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `type` ENUM('COLD_ROOM', 'DRY_WAREHOUSE', 'AGING_TANK', 'TRANSIT') NOT NULL,
    `temperature` VARCHAR(50),
    `capacity` VARCHAR(100),
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. PRODUCTION RECIPES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `production_recipes` (
    `id` VARCHAR(50) PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(255) NOT NULL,
    `base_product` VARCHAR(100) NOT NULL,
    `standard_batch_quantity` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `expected_output` DECIMAL(12,2) NOT NULL,
    `expected_yield` DECIMAL(5,2) DEFAULT 100.00,
    `wastage_allowance` DECIMAL(5,2) DEFAULT 0.00,
    `version` VARCHAR(20) DEFAULT '1.0',
    `effective_date` DATE NOT NULL,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. RECIPE INGREDIENTS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `recipe_ingredients` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `recipe_id` VARCHAR(50) NOT NULL,
    `material_id` VARCHAR(50) NOT NULL,
    `material_name` VARCHAR(255) NOT NULL,
    `quantity` DECIMAL(12,4) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `notes` TEXT,
    INDEX `idx_ri_recipe` (`recipe_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. VENDOR QUOTATIONS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vendor_quotations` (
    `id` VARCHAR(50) PRIMARY KEY,
    `quotation_number` VARCHAR(50) NOT NULL UNIQUE,
    `vendor_id` VARCHAR(50) NOT NULL,
    `vendor_name` VARCHAR(255) NOT NULL,
    `quotation_date` DATE NOT NULL,
    `validity_date` DATE NOT NULL,
    `material_id` VARCHAR(50) NOT NULL,
    `material_name` VARCHAR(255) NOT NULL,
    `quoted_unit_price` DECIMAL(12,2) NOT NULL,
    `quantity` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `tax_percent` DECIMAL(5,2) DEFAULT 0.00,
    `notes` TEXT,
    `attachment_name` VARCHAR(255),
    `status` ENUM('ACTIVE', 'ACCEPTED', 'EXPIRED', 'REJECTED') DEFAULT 'ACTIVE',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13. VENDOR RATE HISTORIES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vendor_rate_histories` (
    `id` VARCHAR(50) PRIMARY KEY,
    `material_id` VARCHAR(50) NOT NULL,
    `material_name` VARCHAR(255) NOT NULL,
    `vendor_id` VARCHAR(50) NOT NULL,
    `vendor_name` VARCHAR(255) NOT NULL,
    `previous_rate` DECIMAL(12,2) NOT NULL,
    `current_rate` DECIMAL(12,2) NOT NULL,
    `absolute_diff` DECIMAL(12,2) NOT NULL,
    `percent_diff` DECIMAL(5,2) NOT NULL,
    `effective_date` DATE NOT NULL,
    `change_type` ENUM('INCREASE', 'DECREASE', 'UNCHANGED') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14. PURCHASE ORDERS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchase_orders` (
    `id` VARCHAR(50) PRIMARY KEY,
    `po_number` VARCHAR(50) NOT NULL UNIQUE,
    `vendor_id` VARCHAR(50) NOT NULL,
    `vendor_name` VARCHAR(255) NOT NULL,
    `order_date` DATE NOT NULL,
    `expected_delivery_date` DATE NOT NULL,
    `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `tax_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `discount_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `order_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('DRAFT', 'PENDING_APPROVAL', 'ORDERED', 'PARTIALLY_RECEIVED', 'RECEIVED', 'CANCELLED') DEFAULT 'DRAFT',
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_po_number` (`po_number`),
    INDEX `idx_po_vendor` (`vendor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 15. PURCHASE ORDER ITEMS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchase_order_items` (
    `id` VARCHAR(50) PRIMARY KEY,
    `po_id` VARCHAR(50) NOT NULL,
    `material_id` VARCHAR(50) NOT NULL,
    `material_name` VARCHAR(255) NOT NULL,
    `quantity` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `unit_rate` DECIMAL(12,2) NOT NULL,
    `discount_percent` DECIMAL(5,2) DEFAULT 0.00,
    `tax_percent` DECIMAL(5,2) DEFAULT 0.00,
    `line_total` DECIMAL(15,2) NOT NULL,
    `received_quantity` DECIMAL(12,2) DEFAULT 0.00,
    INDEX `idx_poi_po` (`po_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 16. GOODS RECEIPTS (GRN)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `goods_receipts` (
    `id` VARCHAR(50) PRIMARY KEY,
    `receipt_number` VARCHAR(50) NOT NULL UNIQUE,
    `po_id` VARCHAR(50) NOT NULL,
    `po_number` VARCHAR(50) NOT NULL,
    `vendor_id` VARCHAR(50) NOT NULL,
    `vendor_name` VARCHAR(255) NOT NULL,
    `receipt_date` DATE NOT NULL,
    `remarks` TEXT,
    `total_accepted_value` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_grn_number` (`receipt_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 17. GOODS RECEIPT ITEMS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `goods_receipt_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `goods_receipt_id` VARCHAR(50) NOT NULL,
    `material_id` VARCHAR(50) NOT NULL,
    `material_name` VARCHAR(255) NOT NULL,
    `ordered_quantity` DECIMAL(12,2) NOT NULL,
    `received_quantity` DECIMAL(12,2) NOT NULL,
    `accepted_quantity` DECIMAL(12,2) NOT NULL,
    `rejected_quantity` DECIMAL(12,2) DEFAULT 0.00,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `remarks` TEXT,
    INDEX `idx_gri_grn` (`goods_receipt_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 18. PRODUCTION BATCHES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `production_batches` (
    `id` VARCHAR(50) PRIMARY KEY,
    `batch_code` VARCHAR(50) NOT NULL UNIQUE,
    `production_number` VARCHAR(50) NOT NULL,
    `recipe_id` VARCHAR(50) NOT NULL,
    `recipe_name` VARCHAR(255) NOT NULL,
    `base_product` VARCHAR(100) NOT NULL,
    `production_date` DATE NOT NULL,
    `planned_quantity` DECIMAL(12,2) NOT NULL,
    `actual_mix_quantity` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `operator_name` VARCHAR(100) NOT NULL,
    `current_stage` ENUM('PLANNED', 'AGING', 'AGED', 'FLAVOR_ALLOCATION', 'PACKAGING', 'INCOMPLETE', 'COMPLETED', 'CANCELLED') DEFAULT 'PLANNED',
    `aging_start_time` DATETIME DEFAULT NULL,
    `aging_duration_hours` INT DEFAULT 12,
    `expected_aging_end` DATETIME DEFAULT NULL,
    `actual_aging_end` DATETIME DEFAULT NULL,
    `aging_notes` TEXT,
    `total_finished_produced` DECIMAL(12,2) DEFAULT 0.00,
    `current_available_quantity` DECIMAL(12,2) DEFAULT 0.00,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_batch_code` (`batch_code`),
    INDEX `idx_batch_stage` (`current_stage`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 19. BATCH INGREDIENTS CONSUMED
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `batch_ingredients_consumed` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `batch_id` VARCHAR(50) NOT NULL,
    `material_id` VARCHAR(50) NOT NULL,
    `material_name` VARCHAR(255) NOT NULL,
    `planned_qty` DECIMAL(12,2) NOT NULL,
    `actual_qty` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    INDEX `idx_bic_batch` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 20. FLAVOR ALLOCATIONS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `flavor_allocations` (
    `id` VARCHAR(50) PRIMARY KEY,
    `batch_id` VARCHAR(50) NOT NULL,
    `flavor_name` VARCHAR(100) NOT NULL,
    `allocated_base_qty` DECIMAL(12,2) NOT NULL,
    `essence_quantity` DECIMAL(12,2) DEFAULT 0.00,
    `topping_details` VARCHAR(255) DEFAULT NULL,
    `packaging_unit` VARCHAR(20) NOT NULL,
    `finished_quantity` DECIMAL(12,2) NOT NULL,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_fa_batch` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 21. STOCK TRANSACTIONS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_transactions` (
    `id` VARCHAR(50) PRIMARY KEY,
    `transaction_number` VARCHAR(50) NOT NULL UNIQUE,
    `date` DATE NOT NULL,
    `item_id` VARCHAR(50) NOT NULL,
    `item_name` VARCHAR(255) NOT NULL,
    `item_category` ENUM('RAW_MATERIAL', 'FINISHED_GOOD', 'CUSTOMER_SUPPLIED') NOT NULL,
    `transaction_type` ENUM('PURCHASE_RECEIPT', 'PRODUCTION_CONSUMPTION', 'PRODUCTION_OUTPUT', 'SALES_DISPATCH', 'STOCK_ADJUSTMENT', 'JOB_WORK_RECEIPT', 'JOB_WORK_RETURN') NOT NULL,
    `reference_document` VARCHAR(100),
    `stock_in` DECIMAL(12,2) DEFAULT 0.00,
    `stock_out` DECIMAL(12,2) DEFAULT 0.00,
    `balance_after` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `batch_code` VARCHAR(50) DEFAULT NULL,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_st_item` (`item_id`),
    INDEX `idx_st_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 22. STOCK ADJUSTMENTS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_adjustments` (
    `id` VARCHAR(50) PRIMARY KEY,
    `adjustment_number` VARCHAR(50) NOT NULL UNIQUE,
    `date` DATE NOT NULL,
    `item_id` VARCHAR(50) NOT NULL,
    `item_name` VARCHAR(255) NOT NULL,
    `category` ENUM('RAW_MATERIAL', 'FINISHED_GOOD') NOT NULL,
    `current_stock` DECIMAL(12,2) NOT NULL,
    `adjustment_type` ENUM('ADDITION', 'DEDUCTION') NOT NULL,
    `quantity` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `reason` ENUM('SPOILAGE', 'INVENTORY_AUDIT', 'DAMAGED_PACKAGING', 'QUALITY_REJECT', 'SAMPLE_TESTING', 'OTHER') NOT NULL,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 23. SALES ORDERS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sales_orders` (
    `id` VARCHAR(50) PRIMARY KEY,
    `order_number` VARCHAR(50) NOT NULL UNIQUE,
    `order_date` DATE NOT NULL,
    `customer_id` VARCHAR(50) NOT NULL,
    `customer_name` VARCHAR(255) NOT NULL,
    `required_delivery_date` DATE NOT NULL,
    `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `discount_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `tax_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `grand_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `delivery_address` TEXT NOT NULL,
    `status` ENUM('DRAFT', 'CONFIRMED', 'STOCK_ALLOCATED', 'READY_FOR_DISPATCH', 'PARTIALLY_DISPATCHED', 'DISPATCHED', 'CANCELLED') DEFAULT 'DRAFT',
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_so_number` (`order_number`),
    INDEX `idx_so_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 24. SALES ORDER ITEMS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sales_order_items` (
    `id` VARCHAR(50) PRIMARY KEY,
    `order_id` VARCHAR(50) NOT NULL,
    `product_id` VARCHAR(50) NOT NULL,
    `product_name` VARCHAR(255) NOT NULL,
    `flavor` VARCHAR(100) NOT NULL,
    `quantity` DECIMAL(12,2) NOT NULL,
    `dispatched_quantity` DECIMAL(12,2) DEFAULT 0.00,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `unit_price` DECIMAL(12,2) NOT NULL,
    `discount_percent` DECIMAL(5,2) DEFAULT 0.00,
    `tax_percent` DECIMAL(5,2) DEFAULT 0.00,
    `line_total` DECIMAL(15,2) NOT NULL,
    INDEX `idx_soi_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 25. DELIVERY CHALLANS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `delivery_challans` (
    `id` VARCHAR(50) PRIMARY KEY,
    `challan_number` VARCHAR(50) NOT NULL UNIQUE,
    `date` DATE NOT NULL,
    `order_id` VARCHAR(50) NOT NULL,
    `order_number` VARCHAR(50) NOT NULL,
    `customer_id` VARCHAR(50) NOT NULL,
    `customer_name` VARCHAR(255) NOT NULL,
    `delivery_address` TEXT NOT NULL,
    `vehicle_details` VARCHAR(255),
    `driver_name` VARCHAR(100),
    `contact_number` VARCHAR(50),
    `receiver_acknowledgement` VARCHAR(255),
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_dc_number` (`challan_number`),
    INDEX `idx_dc_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 26. DELIVERY CHALLAN ITEMS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `delivery_challan_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `challan_id` VARCHAR(50) NOT NULL,
    `product_id` VARCHAR(50) NOT NULL,
    `product_name` VARCHAR(255) NOT NULL,
    `flavor` VARCHAR(100) NOT NULL,
    `batch_code` VARCHAR(50) NOT NULL,
    `quantity_dispatched` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    INDEX `idx_dci_challan` (`challan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 27. INVOICES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `invoices` (
    `id` VARCHAR(50) PRIMARY KEY,
    `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
    `invoice_date` DATE NOT NULL,
    `due_date` DATE NOT NULL,
    `order_id` VARCHAR(50) DEFAULT NULL,
    `order_number` VARCHAR(50) DEFAULT NULL,
    `challan_id` VARCHAR(50) DEFAULT NULL,
    `challan_number` VARCHAR(50) DEFAULT NULL,
    `customer_id` VARCHAR(50) NOT NULL,
    `customer_name` VARCHAR(255) NOT NULL,
    `customer_gstin` VARCHAR(50) DEFAULT NULL,
    `billing_address` TEXT NOT NULL,
    `shipping_address` TEXT NOT NULL,
    `invoice_type` ENUM('GST', 'NON_GST') DEFAULT 'GST',
    `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `discount_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `taxable_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `cgst_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `sgst_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `igst_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `grand_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `received_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `outstanding_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('UNPAID', 'PARTIALLY_PAID', 'PAID') DEFAULT 'UNPAID',
    `terms_and_conditions` TEXT,
    `notes` TEXT,
    `sent_date` DATE DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_inv_number` (`invoice_number`),
    INDEX `idx_inv_customer` (`customer_id`),
    INDEX `idx_inv_status` (`payment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 28. INVOICE ITEMS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `invoice_items` (
    `id` VARCHAR(50) PRIMARY KEY,
    `invoice_id` VARCHAR(50) NOT NULL,
    `product_id` VARCHAR(50) DEFAULT NULL,
    `description` VARCHAR(255) NOT NULL,
    `flavor` VARCHAR(100) DEFAULT NULL,
    `hsn_code` VARCHAR(50) NOT NULL,
    `quantity` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `rate` DECIMAL(12,2) NOT NULL,
    `discount_percent` DECIMAL(5,2) DEFAULT 0.00,
    `taxable_value` DECIMAL(15,2) NOT NULL,
    `cgst_rate` DECIMAL(5,2) DEFAULT 2.50,
    `cgst_amount` DECIMAL(15,2) DEFAULT 0.00,
    `sgst_rate` DECIMAL(5,2) DEFAULT 2.50,
    `sgst_amount` DECIMAL(15,2) DEFAULT 0.00,
    `igst_rate` DECIMAL(5,2) DEFAULT 0.00,
    `igst_amount` DECIMAL(15,2) DEFAULT 0.00,
    `line_total` DECIMAL(15,2) NOT NULL,
    INDEX `idx_ii_invoice` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 29. CUSTOMER PAYMENTS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customer_payments` (
    `id` VARCHAR(50) PRIMARY KEY,
    `payment_reference` VARCHAR(50) NOT NULL UNIQUE,
    `customer_id` VARCHAR(50) NOT NULL,
    `customer_name` VARCHAR(255) NOT NULL,
    `payment_date` DATE NOT NULL,
    `amount` DECIMAL(15,2) NOT NULL,
    `payment_method` ENUM('BANK_TRANSFER', 'NEFT_RTGS', 'CHEQUE', 'UPI', 'CASH') NOT NULL,
    `bank_reference` VARCHAR(100),
    `notes` TEXT,
    `attachment_name` VARCHAR(255),
    `attachment_url` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_cp_ref` (`payment_reference`),
    INDEX `idx_cp_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 30. PAYMENT ALLOCATIONS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payment_allocations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `payment_id` VARCHAR(50) NOT NULL,
    `invoice_id` VARCHAR(50) NOT NULL,
    `invoice_number` VARCHAR(50) NOT NULL,
    `invoice_total` DECIMAL(15,2) NOT NULL,
    `previously_paid` DECIMAL(15,2) NOT NULL,
    `outstanding_before` DECIMAL(15,2) NOT NULL,
    `allocated_amount` DECIMAL(15,2) NOT NULL,
    `remaining_balance` DECIMAL(15,2) NOT NULL,
    INDEX `idx_pa_payment` (`payment_id`),
    INDEX `idx_pa_invoice` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 31. CUSTOMER JOB WORKS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customer_job_works` (
    `id` VARCHAR(50) PRIMARY KEY,
    `job_work_reference` VARCHAR(50) NOT NULL UNIQUE,
    `customer_id` VARCHAR(50) NOT NULL,
    `customer_name` VARCHAR(255) NOT NULL,
    `date_received` DATE NOT NULL,
    `customer_material_name` VARCHAR(255) NOT NULL,
    `quantity_received` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `material_condition` VARCHAR(100) NOT NULL,
    `reference_document` VARCHAR(100) NOT NULL,
    `status` ENUM('RECEIVED', 'IN_PROCESSING', 'PROCESSED', 'PARTIALLY_RETURNED', 'RETURNED', 'INVOICED') DEFAULT 'RECEIVED',
    `returned_quantity` DECIMAL(12,2) DEFAULT 0.00,
    `return_challan_number` VARCHAR(50) DEFAULT NULL,
    `return_date` DATE DEFAULT NULL,
    `service_charge_rate` DECIMAL(12,2) DEFAULT 0.00,
    `service_tax_percent` DECIMAL(5,2) DEFAULT 18.00,
    `job_work_invoice_number` VARCHAR(50) DEFAULT NULL,
    `invoice_amount` DECIMAL(15,2) DEFAULT 0.00,
    `payment_status` ENUM('PENDING', 'PAID') DEFAULT 'PENDING',
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_jw_ref` (`job_work_reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 32. JOB WORK PROCESSING HISTORY
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `job_work_processing_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `job_work_id` VARCHAR(50) NOT NULL,
    `work_performed` VARCHAR(255) NOT NULL,
    `processing_date` DATE NOT NULL,
    `input_quantity` DECIMAL(12,2) NOT NULL,
    `output_quantity` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(50) NOT NULL DEFAULT 'TUB',
    `material_consumed_details` TEXT,
    `wastage_quantity` DECIMAL(12,2) DEFAULT 0.00,
    `operator_notes` TEXT,
    INDEX `idx_jwph_jw` (`job_work_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 33. APP NOTIFICATIONS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `app_notifications` (
    `id` VARCHAR(50) PRIMARY KEY,
    `type` ENUM('LOW_STOCK', 'PRICE_CHANGE', 'PENDING_PO', 'AGING_READY', 'PENDING_DISPATCH', 'OVERDUE_INVOICE', 'SYSTEM') NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `timestamp` DATETIME NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `action_url` VARCHAR(255) DEFAULT NULL,
    `priority` ENUM('HIGH', 'MEDIUM', 'LOW') DEFAULT 'MEDIUM',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 34. DOCUMENT NUMBERING
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `document_numbering` (
    `id` VARCHAR(20) PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `prefix` VARCHAR(20) NOT NULL,
    `use_year` TINYINT(1) DEFAULT 1,
    `digits` INT DEFAULT 4,
    `current_seq` INT DEFAULT 1,
    `sample` VARCHAR(50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- INITIAL DATA SEEDING
-- =====================================================================

-- Company Settings
INSERT INTO `company_settings` (`id`, `company_name`, `trade_name`, `gstin`, `pan`, `cin`, `fssai_number`, `email`, `phone`, `address`, `city`, `state`, `pincode`, `bank_name`, `bank_account_number`, `bank_ifsc`, `bank_branch`, `logo_url`, `terms_and_conditions`, `default_aging_hours`, `default_batch_code_prefix`, `default_invoice_prefix`, `default_challan_prefix`, `default_po_prefix`, `currency_symbol`, `tax_default_gst_percent`, `allow_negative_stock_override`)
VALUES (1, 'Mountain enterprises', 'Mountain Enterprises - Chill Mount', '33JXIPS9555Q1Z5', 'JXIPS9555Q', 'U15201TN2021PTC368291', '11521034000512', 'accounts@mountainenterprises.com', '+91 44 2655 8800', '1/2, Ayyappan Nagar, 2nd Main Road, Thirumullaivoyal', 'Chennai', 'Tamil Nadu', '600062', 'IDBI Bank', '0300102000003296', 'IBKL000030', 'Thirumullaivoyal, Chennai', '/icecream/chillmount-logo.jpg', '1. Goods Once Sold Will Not Be Take Back Or Exchanged.\n2. Expired (or) Complaints Goods Only Will Be Exchanged.\n3. We Abide By The Law Under Chennai Jurisdiction.', 12, 'BATCH', 'INV', 'DC', 'PO', '₹', 5.00, 0)
ON DUPLICATE KEY UPDATE `company_name` = VALUES(`company_name`);

-- Users (2 Roles: Admin & Management)
INSERT INTO `users` (`id`, `name`, `username`, `email`, `password_hash`, `role`, `role_name`, `department`, `status`)
VALUES
('u-admin', 'M. John Bosco', 'admin', 'admin@mountainenterprises.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN', 'System Administrator', 'Administration & Control', 'ACTIVE'),
('u-manager', 'B. Jayaraman', 'Manager', 'manager@mountainenterprises.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MANAGEMENT', 'Executive Director & Operations', 'Executive Management', 'ACTIVE')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Email Settings
INSERT INTO `email_settings` (`id`, `smtp_host`, `smtp_port`, `smtp_username`, `smtp_app_password`, `encryption`, `from_name`, `from_email`, `to_addresses`, `cc_addresses`)
VALUES
(1, 'smtp.gmail.com', 587, 'billing.mountainenterprises@gmail.com', '', 'TLS', 'Mountain Enterprises - Chillmount', 'billing.mountainenterprises@gmail.com', 'accounts@mountainenterprises.com, admin@mountainenterprises.com', 'management@mountainenterprises.com, audit@mountainenterprises.com')
ON DUPLICATE KEY UPDATE `smtp_host` = VALUES(`smtp_host`);

-- Units of Measurement
INSERT INTO `units_of_measurement` (`id`, `code`, `name`, `type`, `base_unit`, `conversion_factor`, `status`)
VALUES
('uom-1', 'KG', 'Kilogram', 'WEIGHT', 'KG', 1.0000, 'ACTIVE'),
('uom-2', 'GM', 'Gram', 'WEIGHT', 'KG', 0.0010, 'ACTIVE'),
('uom-3', 'LTR', 'Liter', 'VOLUME', 'LTR', 1.0000, 'ACTIVE'),
('uom-4', 'ML', 'Milliliter', 'VOLUME', 'LTR', 0.0010, 'ACTIVE'),
('uom-5', 'PCS', 'Pieces', 'COUNT', 'PCS', 1.0000, 'ACTIVE'),
('uom-6', 'BOX', 'Corrugated Box', 'CONTAINER', 'BOX', 1.0000, 'ACTIVE'),
('uom-7', 'TUB', 'Plastic Tub', 'CONTAINER', 'TUB', 1.0000, 'ACTIVE'),
('uom-8', 'CARTON', 'Shipper Carton', 'CONTAINER', 'CARTON', 1.0000, 'ACTIVE')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Item Categories
INSERT INTO `item_categories` (`id`, `code`, `name`, `type`, `description`, `is_system`, `status`)
VALUES
('cat-fp-1', 'BULK_PACK', 'Bulk Commercial Pack (4L / 5L)', 'FINISHED_PRODUCT', 'Commercial bulk catering tubs for restaurants, parlors, and hotels', 1, 'ACTIVE'),
('cat-fp-2', 'ICE_CREAM_TUB', 'Ice Cream Tub (500ml / 1L)', 'FINISHED_PRODUCT', 'Retail party tubs and family packs', 1, 'ACTIVE'),
('cat-fp-3', 'ICE_CREAM_CUP', 'Ice Cream Cup (100ml / 125ml)', 'FINISHED_PRODUCT', 'Single-serve scoop cups with wooden spoons', 1, 'ACTIVE'),
('cat-fp-4', 'CONE_BAR', 'Cones, Candy & Choco Bars', 'FINISHED_PRODUCT', 'Waffle cones, chocolate-coated bars, and ice candy sticks', 1, 'ACTIVE'),
('cat-fp-5', 'SPECIALTY_DESSERT', 'Specialty Frozen Dessert', 'FINISHED_PRODUCT', 'Matka Kulfi, Cassata slices, Ice Cream Cakes', 1, 'ACTIVE'),
('cat-rm-1', 'DAIRY_BASE', 'Dairy Base (Milk, Cream, Butter, SMP)', 'RAW_MATERIAL', 'Whole Milk, Heavy Cream, Butter, Skimmed Milk Powder', 1, 'ACTIVE'),
('cat-rm-2', 'SWEETENER', 'Sweetener (Cane Sugar, Liquid Glucose)', 'RAW_MATERIAL', 'Refined Cane Sugar, Liquid Glucose, Invert Syrup, Dextrose', 1, 'ACTIVE'),
('cat-rm-3', 'STABILIZER', 'Stabilizer & Emulsifier Blend', 'RAW_MATERIAL', 'Guar Gum, Locust Bean Gum, CMC, Carrageenan, Emulsifiers', 1, 'ACTIVE'),
('cat-rm-4', 'FLAVORING', 'Flavoring Extract, Cocoa & Purees', 'RAW_MATERIAL', 'Vanilla Extract, Cocoa Powder, Mango Pulp, Fruit Purees, Pastes', 1, 'ACTIVE'),
('cat-rm-5', 'PACKAGING', 'Packaging (Tubs, Lids, Cartons)', 'RAW_MATERIAL', 'Bulk Tubs, Cups, Lids, Spoons, Corrugated Shipper Boxes', 1, 'ACTIVE'),
('cat-rm-6', 'NUTS_INCLUSIONS', 'Nuts, Dry Fruits & Inclusions', 'RAW_MATERIAL', 'Almonds, Cashews, Pistachios, Choco Chips, Brownie Bits', 0, 'ACTIVE'),
('cat-rm-7', 'OTHER', 'Other Auxiliary Supplies', 'RAW_MATERIAL', 'Sanitizing chemicals, Laboratory testing supplies, Consumables', 1, 'ACTIVE')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Customers
INSERT INTO `customers` (`id`, `code`, `name`, `contact_person`, `phone`, `email`, `address`, `gst_status`, `gstin`, `billing_address`, `shipping_address`, `credit_limit`, `payment_terms`, `status`, `notes`)
VALUES
('cust-1', 'CUST-001', 'Veera Agencies', 'K. Veeramani', '+91 94440 18234', 'orders@veeraagencies.in', 'No.5. Surapet main road, kathirvedu, kolathur, Chennai - 600 099', 'REGISTERED', '33AHZPD6371R3ZD', 'No.5. Surapet main road, kathirvedu, kolathur, Chennai - 600 099', 'No.5. Surapet main road, kathirvedu, kolathur, Chennai - 600 099', 300000.00, 'NET_30', 'ACTIVE', 'Major wholesale ice cream distribution partner in North Chennai region.'),
('cust-2', 'CUST-002', 'Frosty Delights Ice Cream Cafe', 'Sunita Deshmukh', '+91 98234 11223', 'accounts@frostydelights.com', 'Shop 4-6, Phoenix Marketcity, Viman Nagar, Pune', 'REGISTERED', '27AABCF9988G1Z1', 'Shop 4-6, Phoenix Marketcity, Viman Nagar, Pune - 411014', 'Shop 4-6, Phoenix Marketcity, Viman Nagar, Pune - 411014', 150000.00, 'NET_15', 'ACTIVE', 'High-volume parlor chain; orders bulk vanilla and exotic fruit tubs.'),
('cust-3', 'CUST-003', 'Blissful Scoops Parlors', 'Anand Kulkarni', '+91 97654 33211', 'purchase@blissfulscoops.in', 'Plot 12, Baner High Street, Pune', 'REGISTERED', '27AADCB3341H1ZY', 'Plot 12, Baner High Street, Pune - 411045', 'Warehouse #2, Baner-Pashan Link Road, Pune - 411045', 200000.00, 'NET_30', 'ACTIVE', 'Regular buyer of seasonal flavors and dairy catering bases.'),
('cust-4', 'CUST-004', 'Royal Bakers & Confectioneries', 'Farhan Merchant', '+91 91234 55678', 'farhan@royalbakers.co.in', '15 Bund Garden Road, Camp, Pune', 'REGISTERED', '27AAECR7721L1ZN', '15 Bund Garden Road, Camp, Pune - 411001', 'Central Kitchen, Hadapsar Industrial Area, Pune - 411028', 100000.00, 'NET_15', 'ACTIVE', 'Bakery network purchasing bulk churned bases and ice cream cake inserts.'),
('cust-5', 'CUST-005', 'Sweet Retreat Caterers', 'Rakesh Aggarwal', '+91 98811 77665', 'orders@sweetretreat.com', 'Survey 88, Near Balewadi Stadium, Pune', 'UNREGISTERED', NULL, 'Survey 88, Near Balewadi Stadium, Pune - 411045', 'Survey 88, Near Balewadi Stadium, Pune - 411045', 50000.00, 'IMMEDIATE', 'ACTIVE', 'Event catering orders; cash or UPI on delivery basis.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Vendors
INSERT INTO `vendors` (`id`, `code`, `name`, `contact_person`, `phone`, `email`, `address`, `supplied_materials`, `payment_terms`, `gstin`, `status`, `notes`)
VALUES
('ven-1', 'VEN-001', 'Dairy Pure Farms Cooperative', 'Mahesh Shinde', '+91 94220 55112', 'sales@dairypure.coop', 'Gat No. 204, Baramati Milk Belt, Dist. Pune', '[\"Whole Fresh Milk\", \"Heavy Dairy Cream 40%\", \"Butter Unsalted\"]', 'NET_15', '27AAACD5541B1Z2', 'ACTIVE', 'Primary supplier of pasteurized milk and cream. Daily refrigerated milk-tanker delivery.'),
('ven-2', 'VEN-002', 'Sweetland Agro Refineries', 'Virendra Oswal', '+91 98901 22334', 'orders@sweetlandagro.com', 'MIDC Kurkumbh, Tal. Daund, Dist. Pune', '[\"Refined Cane Sugar\", \"Liquid Glucose Corn Syrup\", \"Dextrose Monohydrate\"]', 'NET_30', '27AABCS1234P1Z8', 'ACTIVE', 'Supplies pharma-grade double refined cane sugar and high-maltose corn syrups.'),
('ven-3', 'VEN-003', 'Indo-French Flavors & Fragrances', 'Camille Benoit / Priya Sen', '+91 22 2847 6655', 'mumbai.sales@indofrenchflavors.com', 'Plot 45, Andheri East Industrial Zone, Mumbai', '[\"Madagascar Vanilla Extract\", \"Belgian Cocoa Powder\", \"Alphonso Mango Essence\", \"Pistachio Flavor Paste\"]', 'NET_30', '27AAACI7890K1Z9', 'ACTIVE', 'Exclusive imported essences, food-grade flavor concentrates, and fruit paste blends.'),
('ven-4', 'VEN-004', 'Apex Polymer & Cold Packaging Ltd', 'Nitin Gadgil', '+91 98223 99887', 'info@apexpolypack.com', 'Plot D-2, Bhosari Industrial Area, Pune', '[\"500ml IML Tubs with Lids\", \"1000ml Party Tubs\", \"4L Bulk Catering Tubs\", \"Corrugated Deep-Freeze Boxes\"]', 'NET_45', '27AABCA4321R1ZC', 'ACTIVE', 'Food-safe polypropylene in-mold labelled containers certified down to -30°C.'),
('ven-5', 'VEN-005', 'HydroColloids Global Ingredients', 'Dr. Arvind Joshi', '+91 20 6712 3400', 'technical@hydrocolloids.in', 'GIDC Vapi Chemical Zone, Gujarat', '[\"Ice Cream Stabilizer Blend\", \"Sodium Carboxymethyl Cellulose (CMC)\", \"Guar Gum Powder\", \"Polysorbate 80\"]', 'NET_30', '24AABCH9911D1ZW', 'ACTIVE', 'Hydrocolloid and emulsifier blends ensuring slow melt-down and ice crystallization inhibition.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Raw Materials
INSERT INTO `raw_materials` (`id`, `code`, `name`, `category`, `unit`, `opening_stock`, `current_stock`, `min_stock_level`, `preferred_vendor_id`, `preferred_vendor_name`, `last_purchase_rate`, `status`)
VALUES
('rm-1', 'RM-001', 'Whole Fresh Milk (6.5% Fat, 9.0% SNF)', 'DAIRY_BASE', 'LTR', 2500.00, 1850.00, 500.00, 'ven-1', 'Dairy Pure Farms Cooperative', 42.50, 'ACTIVE'),
('rm-2', 'RM-002', 'Heavy Dairy Cream 40% Fat', 'DAIRY_BASE', 'LTR', 800.00, 420.00, 150.00, 'ven-1', 'Dairy Pure Farms Cooperative', 185.00, 'ACTIVE'),
('rm-3', 'RM-003', 'Skimmed Milk Powder (SMP 95% Solids)', 'DAIRY_BASE', 'KG', 1200.00, 650.00, 200.00, 'ven-1', 'Dairy Pure Farms Cooperative', 290.00, 'ACTIVE'),
('rm-4', 'RM-004', 'Refined Cane Sugar (Grade M-30)', 'SWEETENER', 'KG', 2000.00, 1150.00, 400.00, 'ven-2', 'Sweetland Agro Refineries', 39.00, 'ACTIVE'),
('rm-5', 'RM-005', 'Liquid Glucose / High Maltose Syrup', 'SWEETENER', 'KG', 600.00, 140.00, 150.00, 'ven-2', 'Sweetland Agro Refineries', 48.00, 'ACTIVE'),
('rm-6', 'RM-006', 'Ice Cream Stabilizer Blend (Locust Bean / Guar / Carrageenan)', 'STABILIZER', 'KG', 150.00, 45.00, 20.00, 'ven-5', 'HydroColloids Global Ingredients', 420.00, 'ACTIVE'),
('rm-7', 'RM-007', 'Madagascar Bourbon Pure Vanilla Extract', 'FLAVORING', 'LTR', 40.00, 8.50, 10.00, 'ven-3', 'Indo-French Flavors & Fragrances', 1850.00, 'ACTIVE'),
('rm-8', 'RM-008', 'Dutch Process Dark Cocoa Powder 22-24% Fat', 'FLAVORING', 'KG', 300.00, 185.00, 50.00, 'ven-3', 'Indo-French Flavors & Fragrances', 580.00, 'ACTIVE'),
('rm-9', 'RM-009', 'Ratnagiri Alphonso Mango Pulp (Natural Brix 18°)', 'FLAVORING', 'KG', 500.00, 320.00, 100.00, 'ven-3', 'Indo-French Flavors & Fragrances', 145.00, 'ACTIVE'),
('rm-10', 'RM-010', '500ml In-Mold Labeling (IML) Printed Tubs & Lids', 'PACKAGING', 'PCS', 5000.00, 3400.00, 1000.00, 'ven-4', 'Apex Polymer & Cold Packaging Ltd', 8.20, 'ACTIVE'),
('rm-11', 'RM-011', '4000ml Commercial Catering Tubs with Snap Lids', 'PACKAGING', 'PCS', 1200.00, 780.00, 250.00, 'ven-4', 'Apex Polymer & Cold Packaging Ltd', 24.50, 'ACTIVE'),
('rm-12', 'RM-012', 'Corrugated Cold-Chain Outer Shipper Boxes (Holds 12 Tubs)', 'PACKAGING', 'BOX', 400.00, 210.00, 80.00, 'ven-4', 'Apex Polymer & Cold Packaging Ltd', 32.00, 'ACTIVE')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Finished Products
INSERT INTO `finished_products` (`id`, `code`, `name`, `category`, `product_type`, `unit`, `flavors_supported`, `standard_batch_size`, `storage_info`, `current_stock`, `min_stock_level`, `selling_price`, `status`)
VALUES
('fp-1', 'FP-001', 'Artisanal Ice Cream Tub 500ml', 'ICE_CREAM_TUB', 'PREMIUM', 'TUB', '[\"Vanilla Bean\", \"Belgian Chocolate\", \"Alphonso Mango\", \"Roasted Almond Praline\", \"Strawberry Swirl\"]', 1000.00, 'Store strictly in deep freeze at -18°C to -22°C', 480.00, 100.00, 180.00, 'ACTIVE'),
('fp-2', 'FP-002', 'Family Party Pack Tub 1000ml', 'ICE_CREAM_TUB', 'STANDARD', 'TUB', '[\"Royal Vanilla\", \"Dutch Chocolate\", \"Kesar Pista\", \"Butterscotch Caramel\"]', 500.00, 'Store in deep freeze at -18°C', 290.00, 60.00, 320.00, 'ACTIVE'),
('fp-3', 'FP-003', 'Commercial Catering Tub 4-Liter', 'BULK_PACK', 'STANDARD', 'TUB', '[\"French Vanilla Base\", \"Rich Dark Chocolate\", \"Mango Mania\", \"Pista Malai\"]', 250.00, 'Store in deep freeze at -20°C', 85.00, 25.00, 950.00, 'ACTIVE'),
('fp-4', 'FP-004', 'Single Serve Gourmet Sundae Cup 125ml', 'ICE_CREAM_CUP', 'PREMIUM', 'PCS', '[\"Salted Caramel Crunch\", \"Triple Berry Blast\", \"Nutty Hazelnut Delight\"]', 2000.00, 'Store in deep freeze at -18°C', 1150.00, 200.00, 65.00, 'ACTIVE'),
('fp-5', 'FP-005', 'Sugar-Free Keto Dessert Tub 500ml', 'ICE_CREAM_TUB', 'SUGAR_FREE', 'TUB', '[\"Keto Dark Velvet Chocolate\", \"Stevia Madagascar Vanilla\"]', 400.00, 'Store in deep freeze at -18°C', 95.00, 30.00, 240.00, 'ACTIVE')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Flavor Ingredients
INSERT INTO `flavor_ingredients` (`id`, `name`, `type`, `unit`, `current_stock`, `min_stock_level`, `status`, `notes`)
VALUES
('flv-1', 'Natural Bourbon Vanilla Essence', 'ESSENCE', 'LTR', 12.00, 5.00, 'ACTIVE', 'Concentrated vanilla essence for continuous freezer injection.'),
('flv-2', 'Alphonso Mango Fruit Paste Puree', 'INCLUSION', 'KG', 85.00, 20.00, 'ACTIVE', 'Natural cooked pulp ripple swirl.'),
('flv-3', 'Roasted California Almond Slivers', 'TOPPING', 'KG', 45.00, 10.00, 'ACTIVE', 'Dry roasted almond bits for churn inclusions.'),
('flv-4', 'Gooey Dark Chocolate Ripple Fudge', 'INCLUSION', 'KG', 60.00, 15.00, 'ACTIVE', 'Cold-stabilized fudge swirl for ripple pump.'),
('flv-5', 'Golden Crunchy Butterscotch Praline Crumbles', 'TOPPING', 'KG', 38.00, 10.00, 'ACTIVE', 'Caramelized cashew and sugar crunchy droplets.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Stock Locations
INSERT INTO `stock_locations` (`id`, `name`, `code`, `type`, `temperature`, `capacity`, `status`)
VALUES
('loc-1', 'Deep Freeze Cold Room A', 'CR-01', 'COLD_ROOM', '-22°C to -25°C', '15,000 Liters / 30 Pallets', 'ACTIVE'),
('loc-2', 'Hardening Tunnel & Blast Freezer', 'BT-01', 'COLD_ROOM', '-38°C to -42°C', '3,000 Liters/Hour', 'ACTIVE'),
('loc-3', 'Jacketed Aging Tank Room (Tanks 1-4)', 'AT-ROOM', 'AGING_TANK', '3°C to 4°C', '4 x 1,500L Jacketed Tanks', 'ACTIVE'),
('loc-4', 'Ambient Dry Ingredients Warehouse', 'DRY-01', 'DRY_WAREHOUSE', '22°C to 25°C (Dehumidified)', '50 Tons of Sugar, SMP, Packaging', 'ACTIVE')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Production Recipes
INSERT INTO `production_recipes` (`id`, `code`, `name`, `base_product`, `standard_batch_quantity`, `unit`, `expected_output`, `expected_yield`, `wastage_allowance`, `version`, `effective_date`, `status`, `notes`)
VALUES
('rcp-1', 'RCP-WBASE-1000', 'Standard White Base Mix (14% Fat, 38% Total Solids)', 'White Base Mix', 1000.00, 'LTR', 985.00, 98.50, 1.50, '2.1', '2026-01-15', 'ACTIVE', 'Universal base formulation for Vanilla, Mango, Strawberry, and Butterscotch variants. Requires 10-12 hour aging hold at 3.5°C before freezing.'),
('rcp-2', 'RCP-CBASE-500', 'Rich Belgian Dark Chocolate Base', 'Chocolate Base Mix', 500.00, 'LTR', 490.00, 98.00, 2.00, '1.4', '2026-02-01', 'ACTIVE', 'Formulated with Dutch process cocoa and cream. Cocoa must be slurried with hot sugar mix at 68°C before pasteurization.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Recipe Ingredients
INSERT INTO `recipe_ingredients` (`recipe_id`, `material_id`, `material_name`, `quantity`, `unit`, `notes`)
VALUES
('rcp-1', 'rm-1', 'Whole Fresh Milk (6.5% Fat, 9.0% SNF)', 580.00, 'LTR', 'Standardized whole milk from silo'),
('rcp-1', 'rm-2', 'Heavy Dairy Cream 40% Fat', 220.00, 'LTR', 'Fresh heavy churn cream'),
('rcp-1', 'rm-3', 'Skimmed Milk Powder (SMP 95% Solids)', 55.00, 'KG', 'Added via high-shear liquefier at 45°C'),
('rcp-1', 'rm-4', 'Refined Cane Sugar (Grade M-30)', 135.00, 'KG', 'Granulated cane sugar'),
('rcp-1', 'rm-5', 'Liquid Glucose / High Maltose Syrup', 25.00, 'KG', 'Prevents crystallization and softens scoop texture'),
('rcp-1', 'rm-6', 'Ice Cream Stabilizer Blend (Locust Bean / Guar / Carrageenan)', 4.50, 'KG', 'Dry-blended with 5x sugar before addition'),
('rcp-2', 'rm-1', 'Whole Fresh Milk (6.5% Fat, 9.0% SNF)', 260.00, 'LTR', 'Pasteurized base milk'),
('rcp-2', 'rm-2', 'Heavy Dairy Cream 40% Fat', 120.00, 'LTR', 'Fresh dairy cream'),
('rcp-2', 'rm-3', 'Skimmed Milk Powder (SMP 95% Solids)', 30.00, 'KG', 'High-protein milk solids'),
('rcp-2', 'rm-4', 'Refined Cane Sugar (Grade M-30)', 68.00, 'KG', 'Refined sugar'),
('rcp-2', 'rm-8', 'Dutch Process Dark Cocoa Powder 22-24% Fat', 22.00, 'KG', 'Alkalized dark cocoa'),
('rcp-2', 'rm-6', 'Ice Cream Stabilizer Blend (Locust Bean / Guar / Carrageenan)', 2.50, 'KG', 'Stabilizer system')
ON DUPLICATE KEY UPDATE `material_name` = VALUES(`material_name`);

-- Invoices (including flagship ME/INV/26-27/0340 for Veera Agencies)
INSERT INTO `invoices` (`id`, `invoice_number`, `invoice_date`, `due_date`, `order_id`, `order_number`, `challan_id`, `challan_number`, `customer_id`, `customer_name`, `customer_gstin`, `billing_address`, `shipping_address`, `invoice_type`, `subtotal`, `discount_total`, `taxable_amount`, `cgst_total`, `sgst_total`, `igst_total`, `tax_amount`, `grand_total`, `received_amount`, `outstanding_amount`, `payment_status`, `terms_and_conditions`, `notes`, `sent_date`)
VALUES
('inv-0', 'ME/INV/26-27/0340', '2026-09-03', '2026-09-03', 'so-0', 'Verbal', 'dc-0', 'DC-2026-000', 'cust-1', 'Veera Agencies', '33AHZPD6371R3ZD', 'No.5. Surapet main road, kathirvedu, kolathur, Chennai - 600 099', 'No.5. Surapet main road, kathirvedu, kolathur, Chennai - 600 099', 'GST', 8250.00, 0.00, 8250.00, 206.25, 206.25, 0.00, 412.50, 8663.00, 8663.00, 0.00, 'PAID', '1. Goods Once Sold Will Not Be Take Back Or Exchanged.\n2. Expired (or) Complaints Goods Only Will Be Exchanged.\n3. We Abide By The Law Under Chennai Jurisdiction.', 'Thanks For Your Business', '2026-09-03'),
('inv-1', 'INV-2026-001', '2026-10-27', '2026-11-11', 'so-1', 'SO-2026-101', 'dc-1', 'DC-2026-001', 'cust-3', 'Blissful Scoops Parlors', '27AADCB3341H1ZY', 'Shop 12-14, Phoenix Marketplace, Viman Nagar, Pune - 411014', 'Shop 12-14, Phoenix Marketplace, Viman Nagar, Pune - 411014', 'GST', 63000.00, 3150.00, 59850.00, 1496.25, 1496.25, 0.00, 2992.50, 62842.50, 40000.00, 22842.50, 'PARTIALLY_PAID', 'Standard 15 days credit terms.', 'Payment received ₹40,000 via NEFT on 28-Oct.', '2026-10-27'),
('inv-2', 'INV-2026-002', '2026-10-15', '2026-10-25', 'so-2', 'SO-2026-102', 'dc-2', 'DC-2026-002', 'cust-4', 'Royal Bakers & Confectioneries', '27AAECR7721L1ZN', '15 Bund Garden Road, Camp, Pune - 411001', 'Central Kitchen, Hadapsar Industrial Area, Pune - 411028', 'GST', 47500.00, 2375.00, 45125.00, 1128.13, 1128.13, 0.00, 2256.25, 47381.25, 0.00, 47381.25, 'UNPAID', 'Net 10 payment terms.', 'OVERDUE: Follow-up email sent on 27-Oct. Payment promised by Friday.', '2026-10-15'),
('inv-3', 'INV-2026-003', '2026-10-28', '2026-10-28', 'so-3', 'SO-2026-103', 'dc-3', 'DC-2026-003', 'cust-5', 'Sweet Retreat Caterers', NULL, 'Survey 88, Near Balewadi Stadium, Pune - 411045', 'Survey 88, Near Balewadi Stadium, Pune - 411045', 'NON_GST', 18500.00, 0.00, 18500.00, 0.00, 0.00, 0.00, 0.00, 18500.00, 18500.00, 0.00, 'PAID', 'Commercial Non-GST billing for event catering.', 'Full payment settled via UPI on delivery.', '2026-10-28')
ON DUPLICATE KEY UPDATE `invoice_number` = VALUES(`invoice_number`);

-- Invoice Items for ME/INV/26-27/0340
INSERT INTO `invoice_items` (`id`, `invoice_id`, `product_id`, `description`, `flavor`, `hsn_code`, `quantity`, `unit`, `rate`, `discount_percent`, `taxable_value`, `cgst_rate`, `cgst_amount`, `sgst_rate`, `sgst_amount`, `igst_rate`, `igst_amount`, `line_total`)
VALUES
('invi-0-1', 'inv-0', 'fp-custom-1', 'Strawberry Ice Creams(4 Ltrs)', 'Strawberry', '21050000', 6.00, 'Nos', 195.00, 0.00, 1170.00, 2.50, 29.25, 2.50, 29.25, 0.00, 0.00, 1228.50),
('invi-0-2', 'inv-0', 'fp-custom-2', 'Butter Scotch Ice Creams(4 Ltrs)', 'Butter Scotch', '21050000', 6.00, 'Nos', 295.00, 0.00, 1770.00, 2.50, 44.25, 2.50, 44.25, 0.00, 0.00, 1858.50),
('invi-0-3', 'inv-0', 'fp-custom-3', 'Mango Ice Creams(4 Ltrs)', 'Mango', '21050000', 4.00, 'Nos', 295.00, 0.00, 1180.00, 2.50, 29.50, 2.50, 29.50, 0.00, 0.00, 1239.00),
('invi-0-4', 'inv-0', 'fp-custom-4', 'Pista Ice Creams(4 Ltrs)', 'Pista', '21050000', 4.00, 'Nos', 295.00, 0.00, 1180.00, 2.50, 29.50, 2.50, 29.50, 0.00, 0.00, 1239.00),
('invi-0-5', 'inv-0', 'fp-custom-5', 'Black Current Ice Creams(4 Ltrs)', 'Black Current', '21050000', 3.00, 'Nos', 295.00, 0.00, 885.00, 2.50, 22.13, 2.50, 22.13, 0.00, 0.00, 929.25),
('invi-0-6', 'inv-0', 'fp-custom-6', 'Chocolate Ice Creams(4 Ltrs)', 'Chocolate', '21050000', 7.00, 'Nos', 295.00, 0.00, 2065.00, 2.50, 51.63, 2.50, 51.63, 0.00, 0.00, 2168.25),
('invi-1-1', 'inv-1', 'fp-1', 'Artisanal Ice Cream Tub 500ml - Vanilla Bean', 'Vanilla Bean', '21050000', 200.00, 'TUB', 180.00, 5.00, 34200.00, 2.50, 855.00, 2.50, 855.00, 0.00, 0.00, 35910.00),
('invi-1-2', 'inv-1', 'fp-1', 'Artisanal Ice Cream Tub 500ml - Alphonso Mango', 'Alphonso Mango', '21050000', 150.00, 'TUB', 180.00, 5.00, 25650.00, 2.50, 641.25, 2.50, 641.25, 0.00, 0.00, 26932.50),
('invi-2-1', 'inv-2', 'fp-3', 'Commercial Catering Tub 4-Liter - French Vanilla', 'French Vanilla', '21050000', 50.00, 'TUB', 950.00, 5.00, 45125.00, 2.50, 1128.13, 2.50, 1128.13, 0.00, 0.00, 47381.25),
('invi-3-1', 'inv-3', 'fp-2', 'Family Party Pack Tub 1000ml - Assorted Sundae', 'Assorted', '21050000', 60.00, 'TUB', 308.33, 0.00, 18500.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 18500.00)
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

-- Document Numbering
INSERT INTO `document_numbering` (`id`, `name`, `prefix`, `use_year`, `digits`, `current_seq`, `sample`)
VALUES
('PO', 'Purchase Orders', 'PO', 1, 4, 105, 'PO-2026-0105'),
('GRN', 'Goods Receipt Notes', 'GRN', 1, 4, 88, 'GRN-2026-0088'),
('BATCH', 'Production Batches', 'BATCH', 1, 4, 42, 'BATCH-2026-0042'),
('SO', 'Sales Orders', 'SO', 1, 4, 144, 'SO-2026-0144'),
('DC', 'Delivery Challans', 'DC', 1, 4, 98, 'DC-2026-0098'),
('INV', 'GST Tax Invoices', 'INV', 1, 4, 420, 'INV-2026-0420'),
('JW', 'Job Work Lots', 'JW', 1, 4, 25, 'JW-2026-0025')
ON DUPLICATE KEY UPDATE `current_seq` = VALUES(`current_seq`);
