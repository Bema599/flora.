-- Flora: обновление базы flora_db.
-- Выполнить ОДИН раз после импорта исходного дампа (phpMyAdmin → flora_db → Импорт).
-- Существующие данные не удаляются и не изменяются, только добавляются столбцы, таблицы и категории.
-- При повторном запуске остановится на первой же команде (Duplicate column) и ничего не испортит.

SET NAMES utf8mb4;

-- Товары: скидка, новинка, популярное, запрет отрицательного остатка
ALTER TABLE `products`
  ADD COLUMN `sale_price` decimal(10,2) DEFAULT NULL AFTER `price`,
  ADD COLUMN `is_new` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_active`,
  ADD COLUMN `is_popular` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_new`,
  ADD KEY `idx_products_visible` (`deleted_at`, `is_active`),
  ADD CONSTRAINT `chk_products_stock` CHECK (`stock` >= 0);

-- Категории: порядок вывода и недостающие разделы
ALTER TABLE `categories`
  ADD COLUMN `sort_order` int(11) NOT NULL DEFAULT 100;

INSERT IGNORE INTO `categories` (`name`, `slug`, `description`) VALUES
('Ленты и аксессуары', 'ribbons', 'Ленты и аксессуары для букетов'),
('Сезонные букеты', 'seasonal-bouquets', 'Букеты из сезонных цветов'),
('Дополнительные товары', 'extras', 'Дополнительные товары к букету');

UPDATE `categories` SET `sort_order` = CASE `slug`
  WHEN 'ready-bouquets' THEN 1
  WHEN 'author-bouquets' THEN 2
  WHEN 'flowers' THEN 3
  WHEN 'packaging' THEN 4
  WHEN 'ribbons' THEN 5
  WHEN 'seasonal-bouquets' THEN 6
  WHEN 'extras' THEN 7
  ELSE `sort_order` END;

-- Пользователи: отчество (ФИО = last_name + first_name + middle_name)
ALTER TABLE `users`
  ADD COLUMN `middle_name` varchar(100) DEFAULT NULL AFTER `last_name`;

-- Заказы: доставка, карта (только маска), признак списания со склада, подтверждение получения.
-- stock_deducted = 0 у старых заказов: при них остаток не списывался,
-- поэтому их отмена не должна добавлять товар на склад.
ALTER TABLE `orders`
  ADD COLUMN `email` varchar(150) DEFAULT NULL AFTER `phone`,
  ADD COLUMN `delivery_date` date DEFAULT NULL AFTER `delivery_address`,
  ADD COLUMN `delivery_time` varchar(20) DEFAULT NULL AFTER `delivery_date`,
  ADD COLUMN `delivery_price` decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `comment`,
  ADD COLUMN `card_label` varchar(50) DEFAULT NULL AFTER `payment_method`,
  ADD COLUMN `stock_deducted` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN `received_at` timestamp NULL DEFAULT NULL,
  ADD KEY `idx_orders_status` (`status`, `deleted_at`);

-- История статусов
CREATE TABLE `order_status_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) NOT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_history_order` (`order_id`),
  KEY `fk_history_user` (`changed_by`),
  CONSTRAINT `fk_history_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `order_status_history` (`order_id`, `old_status`, `new_status`, `changed_by`, `created_at`)
SELECT `id`, NULL, 'new', `user_id`, `created_at` FROM `orders`;

INSERT INTO `order_status_history` (`order_id`, `old_status`, `new_status`, `changed_by`, `created_at`)
SELECT `id`, 'new', `status`, NULL, `updated_at` FROM `orders` WHERE `status` <> 'new';

-- Отзывы: один отзыв на одну позицию заказа
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `order_item_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `text` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_review_item` (`order_item_id`),
  KEY `fk_reviews_user` (`user_id`),
  KEY `fk_reviews_order` (`order_id`),
  KEY `fk_reviews_product` (`product_id`),
  KEY `idx_reviews_visible` (`is_published`, `deleted_at`, `created_at`),
  CONSTRAINT `chk_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Новости магазина
CREATE TABLE `news` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `text` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
