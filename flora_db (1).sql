-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Время создания: Дек 11 2026 г., 17:38
-- Версия сервера: 10.11.16-MariaDB
-- Версия PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `flora_db`
--

-- --------------------------------------------------------

--
-- Структура таблицы `bouquet_items`
--

CREATE TABLE `bouquet_items` (
  `id` int(11) NOT NULL,
  `order_item_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `flower_name` varchar(150) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-12-09 11:35:41', '2026-12-09 11:35:41'),
(2, 2, '2026-12-11 12:55:20', '2026-12-11 12:55:20'),
(3, 3, '2026-12-11 15:42:06', '2026-12-11 15:42:06');

-- --------------------------------------------------------

--
-- Структура таблицы `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(11) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `cart_items`
--

INSERT INTO `cart_items` (`id`, `cart_id`, `product_id`, `quantity`) VALUES
(19, 3, 1, 1);

-- --------------------------------------------------------

--
-- Структура таблицы `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `created_at`) VALUES
(1, 'Готовые букеты', 'ready-bouquets', 'Готовые букеты для любого повода', '2026-12-09 10:51:38'),
(2, 'Отдельные цветы', 'flowers', 'Цветы поштучно', '2026-12-09 10:51:38'),
(3, 'Упаковка', 'packaging', 'Упаковка и оформление букетов', '2026-12-09 10:51:38'),
(4, 'Авторские букеты', 'author-bouquets', 'Уникальные букеты ручной сборки', '2026-12-09 10:51:38');

-- --------------------------------------------------------

--
-- Структура таблицы `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `delivery_address` varchar(255) NOT NULL,
  `comment` text DEFAULT NULL,
  `total_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('new','confirmed','preparing','ready','completed','cancelled') NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payment_method` enum('cash','card') NOT NULL DEFAULT 'cash',
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `phone`, `delivery_address`, `comment`, `total_price`, `status`, `created_at`, `updated_at`, `payment_method`, `deleted_at`) VALUES
(2, 1, 'Sezimai Kadyrbaeva', '0220432953', 'Jal-23 34-1', 'ьтм', 7000.00, 'new', '2026-12-09 12:50:05', '2026-12-11 16:33:47', 'cash', '2026-12-11 16:33:47'),
(3, 1, 'Sezimai Kadyrbaeva', '0220432953', 'Jal-23 34-1', 'еарнпло', 7000.00, 'preparing', '2026-12-09 12:52:39', '2026-12-11 16:27:29', 'cash', NULL),
(4, 1, 'Sezimai Kadyrbaeva', '0220432953', 'Jal-23 34-1', 'пепкеапр', 7000.00, 'new', '2026-12-10 16:28:51', '2026-12-10 16:28:51', 'cash', NULL),
(5, 1, 'Sezimai Kadyrbaeva', '0220432953', 'Jal-23 34-1', 'n', 4200.00, 'cancelled', '2026-12-11 08:42:39', '2026-12-11 16:27:42', 'cash', NULL),
(6, 1, 'Sezimai Kadyrbaeva', '0220432953', 'Jal-23 34-1', '', 4200.00, 'new', '2026-12-11 08:43:29', '2026-12-11 08:43:29', 'card', NULL),
(7, 1, 'Sezimai Kadyrbaeva', '0220432953', 'Jal-23 34-1', '', 4200.00, 'new', '2026-12-11 09:46:30', '2026-12-11 09:46:30', 'card', NULL),
(8, 1, 'bermet', '996957676', 'nika', 'sezi', 1780.00, 'new', '2026-12-11 11:47:33', '2026-12-11 11:47:33', 'cash', NULL),
(9, 1, 'nika', '0998778899', 'Jal-23 34-1', '', 1040.00, 'new', '2026-12-11 12:09:24', '2026-12-11 12:09:24', 'card', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `quantity`, `price`) VALUES
(5, 2, 1, 'Нежность', 2, 3500.00),
(6, 3, 1, 'Нежность', 2, 3500.00),
(7, 4, 1, 'Нежность', 2, 3500.00),
(8, 5, 2, 'Розовый рассвет', 1, 4200.00),
(9, 6, 2, 'Розовый рассвет', 1, 4200.00),
(10, 7, 2, 'Розовый рассвет', 1, 4200.00),
(11, 8, 4, 'Белая роза', 1, 280.00),
(12, 8, 3, 'Красная роза', 5, 250.00),
(13, 8, 6, 'Розовая упаковка', 1, 250.00),
(14, 9, 4, 'Белая роза', 3, 280.00),
(15, 9, 5, 'Крафтовая упаковка', 1, 200.00);

-- --------------------------------------------------------

--
-- Структура таблицы `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `image`, `stock`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'Нежность', 'Нежный букет из розовых роз для особенного момента.', 3500.00, 'uploads/products/42cbaffa71f96eac1ba49758d7e6a3e5.jpg', 10, 1, '2026-12-09 11:12:51', '2026-12-11 16:05:44', NULL),
(2, 1, 'Розовый рассвет', 'Романтичная композиция в нежных розовых оттенках.', 4200.00, 'uploads/products/18a50475e17c460866db89d4c14d47de.jpg', 8, 1, '2026-12-09 11:12:51', '2026-12-11 16:06:37', NULL),
(3, 2, 'Красная роза', 'Свежая красная роза.', 250.00, 'uploads/products/fe2d62dd5291f7ee10cfa3f51d8dbb97.jpg', 50, 1, '2026-12-09 11:12:51', '2026-12-11 16:10:29', NULL),
(4, 2, 'Белая роза', 'Элегантная белая роза.', 280.00, 'uploads/products/4da6f8ffb833838c67f075594420b950.jpg', 40, 1, '2026-12-09 11:12:51', '2026-12-11 16:07:16', NULL),
(5, 3, 'Крафтовая упаковка', 'Стильная упаковка для цветов.', 200.00, 'uploads/products/3207baec48b34e36536da81b94b99a4b.jpg', 30, 1, '2026-12-09 11:12:51', '2026-12-11 16:08:12', NULL),
(6, 3, 'Розовая упаковка', 'Нежная розовая упаковка для букета.', 250.00, 'uploads/products/4ccbb5b293336ed9fdf24fca46fa3e70.jpg', 25, 1, '2026-12-09 11:12:51', '2026-12-11 16:07:30', NULL),
(7, 4, 'Авторский букет «Мечта»', 'Уникальная композиция ручной сборки.', 5500.00, 'uploads/products/4012f7c97c1965d1caed2f81d3924b86.jpg', 5, 1, '2026-12-09 11:12:51', '2026-12-11 16:07:42', NULL),
(8, 4, 'Авторский букет «Весна»', 'Яркая композиция из сезонных цветов.', 4800.00, 'uploads/products/b2a99c8bb60cf621404ed12d419bc4ff.jpg', 6, 1, '2026-12-09 11:12:51', '2026-12-11 16:07:54', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('guest','admin') DEFAULT 'guest',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `address` varchar(255) DEFAULT NULL,
  `card_holder` varchar(150) DEFAULT NULL,
  `card_brand` varchar(30) DEFAULT NULL,
  `card_last4` varchar(4) DEFAULT NULL,
  `card_expiry` varchar(7) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `phone`, `email`, `password`, `role`, `created_at`, `address`, `card_holder`, `card_brand`, `card_last4`, `card_expiry`, `deleted_at`) VALUES
(1, 'bermet', 'Syrgabay', '0220432953', 'kadyrbaevasezii4@gmail.com', '$2y$12$pCSkKPyYWN31BcPSRfVSNeVRcJRE7KVGscI5gPQSFoE9WibNEbDui', 'guest', '2026-12-09 10:13:14', 'ayni 36', 'nika nika', 'Visa', '0808', '12/2027', NULL),
(2, 'nika', 'esenbaeva', '0998778899', 'nikaes@gmail.com', '$2y$12$4HDKFTCaTz0AMNmRBYjYRO/U4HqcbcHPqw3alVvPi.UO8sdNb7mLm', 'guest', '2026-12-11 12:54:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3, 'bema', 'syrga', '0999898978', 'syrgabema@gmail.com', '$2y$12$AaQRF5CtVhTvFdj7lDdG6.HMB/MzWfYm.Op/nLs8a8UWbYKEDU9Ea', 'guest', '2026-12-11 15:23:07', NULL, NULL, NULL, NULL, NULL, NULL),
(4, 'Admin', 'Flora', '', 'admin@flora.com', '$2y$12$TW7MsdAxB86YKC60GOjuRO6x89fJKhseUYO0humbP/Kba/.cS96OC', 'admin', '2026-12-11 15:59:34', NULL, NULL, NULL, NULL, NULL, NULL);

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `bouquet_items`
--
ALTER TABLE `bouquet_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_bouquet_order_item` (`order_item_id`),
  ADD KEY `fk_bouquet_product` (`product_id`);

--
-- Индексы таблицы `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Индексы таблицы `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart_product` (`cart_id`,`product_id`),
  ADD KEY `fk_cart_items_product` (`product_id`);

--
-- Индексы таблицы `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Индексы таблицы `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_orders_user` (`user_id`);

--
-- Индексы таблицы `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_product` (`product_id`);

--
-- Индексы таблицы `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_products_category` (`category_id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `bouquet_items`
--
ALTER TABLE `bouquet_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT для таблицы `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT для таблицы `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT для таблицы `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `bouquet_items`
--
ALTER TABLE `bouquet_items`
  ADD CONSTRAINT `fk_bouquet_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bouquet_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ограничения внешнего ключа таблицы `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
