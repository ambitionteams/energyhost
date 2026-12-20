-- EnergyHost database schema (MySQL 8 / MariaDB 10.4+). Import via cPanel → phpMyAdmin → Import.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_type  ENUM('personal','business') NOT NULL DEFAULT 'personal',
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(190) NOT NULL,
  phone         VARCHAR(20)  NOT NULL,
  company       VARCHAR(190) NULL,
  gstin         CHAR(15)     NULL,
  address       VARCHAR(255) NOT NULL,
  city          VARCHAR(100) NOT NULL,
  state         VARCHAR(100) NOT NULL,
  pincode       VARCHAR(12)  NOT NULL,
  country       VARCHAR(80)  NOT NULL DEFAULT 'India',
  created_at    DATETIME     NOT NULL,
  INDEX (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_no         VARCHAR(20)  NOT NULL UNIQUE,
  customer_id      INT UNSIGNED NOT NULL,
  status           ENUM('pending','awaiting_verification','paid','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
  payment_method   ENUM('razorpay','usdt','payu','manual') NOT NULL,
  gateway_order_id VARCHAR(64)  NULL UNIQUE,
  payment_ref      VARCHAR(120) NULL UNIQUE,     -- razorpay:pay_xxx or trc20:<hash>; UNIQUE blocks hash reuse
  subtotal         DECIMAL(12,2) NOT NULL,
  discount         DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax              DECIMAL(12,2) NOT NULL,
  total            DECIMAL(12,2) NOT NULL,
  tax_label        VARCHAR(40)  NOT NULL,
  currency         CHAR(3)      NOT NULL DEFAULT 'INR',
  created_at       DATETIME     NOT NULL,
  paid_at          DATETIME     NULL,
  provisioned_at   DATETIME     NULL,
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id     INT UNSIGNED NOT NULL,
  item_type    ENUM('hosting','domain') NOT NULL,
  product_key  VARCHAR(40)  NOT NULL,           -- plan key (spark, volt…) or TLD (com, in…)
  description  VARCHAR(190) NOT NULL,
  cycle        ENUM('monthly','yearly') NULL,
  years        TINYINT UNSIGNED NULL,
  domain       VARCHAR(253) NULL,
  agent        VARCHAR(20)  NULL,                -- vps | n8n | hermes | openclaw
  amount       DECIMAL(12,2) NOT NULL,
  meta         JSON NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  INDEX (product_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  subject    VARCHAR(200) NULL,
  message    TEXT NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
