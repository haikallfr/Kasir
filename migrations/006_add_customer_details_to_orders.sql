ALTER TABLE orders
ADD COLUMN customer_name VARCHAR(255) NULL,
ADD COLUMN order_type ENUM('dine_in', 'takeaway', 'delivery_app') NOT NULL DEFAULT 'dine_in';