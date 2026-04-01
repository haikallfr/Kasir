CREATE TABLE IF NOT EXISTS audit_logs (
  id INT NOT NULL AUTO_INCREMENT,
  user_id INT NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(100) NOT NULL,
  entity_id INT NULL,
  description TEXT NULL,
  metadata_json JSON NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_logs_user_id (user_id),
  KEY idx_audit_logs_action (action),
  KEY idx_audit_logs_created_at (created_at),
  CONSTRAINT fk_audit_logs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cashier_shifts (
  id INT NOT NULL AUTO_INCREMENT,
  user_id INT NOT NULL,
  opened_by_user_id INT NOT NULL,
  closed_by_user_id INT NULL,
  shift_date DATE NOT NULL,
  opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  opening_cash DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  expected_cash DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  closing_cash DECIMAL(12,2) NULL,
  cash_difference DECIMAL(12,2) NULL,
  status ENUM('open','closed') NOT NULL DEFAULT 'open',
  notes TEXT NULL,
  PRIMARY KEY (id),
  KEY idx_cashier_shifts_user_id (user_id),
  KEY idx_cashier_shifts_status (status),
  KEY idx_cashier_shifts_shift_date (shift_date),
  CONSTRAINT fk_cashier_shifts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_cashier_shifts_opened_by FOREIGN KEY (opened_by_user_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_cashier_shifts_closed_by FOREIGN KEY (closed_by_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS order_number VARCHAR(30) NULL AFTER id,
  ADD COLUMN IF NOT EXISTS payment_method ENUM('cash','qris','card_transfer') NOT NULL DEFAULT 'cash' AFTER table_number,
  ADD COLUMN IF NOT EXISTS created_by_user_id INT NULL AFTER payment_method,
  ADD COLUMN IF NOT EXISTS shift_id INT NULL AFTER created_by_user_id,
  ADD COLUMN IF NOT EXISTS cancelled_reason TEXT NULL AFTER shift_id,
  ADD COLUMN IF NOT EXISTS cancelled_by_user_id INT NULL AFTER cancelled_reason,
  ADD COLUMN IF NOT EXISTS cancelled_at DATETIME NULL AFTER cancelled_by_user_id;

ALTER TABLE orders
  ADD UNIQUE KEY IF NOT EXISTS uniq_orders_order_number (order_number),
  ADD KEY IF NOT EXISTS idx_orders_created_by_user (created_by_user_id),
  ADD KEY IF NOT EXISTS idx_orders_shift_id (shift_id),
  ADD KEY IF NOT EXISTS idx_orders_payment_method (payment_method),
  ADD CONSTRAINT fk_orders_created_by_user FOREIGN KEY (created_by_user_id) REFERENCES users (id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_orders_shift FOREIGN KEY (shift_id) REFERENCES cashier_shifts (id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_orders_cancelled_by_user FOREIGN KEY (cancelled_by_user_id) REFERENCES users (id) ON DELETE SET NULL;

UPDATE orders
SET order_number = CONCAT('INV-', DATE_FORMAT(created_at, '%Y%m%d'), '-', LPAD(id, 4, '0'))
WHERE order_number IS NULL OR order_number = '';
