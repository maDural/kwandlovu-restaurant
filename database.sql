-- Create the database
CREATE DATABASE IF NOT EXISTS `kwandlovu_restaurant`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `kwandlovu_restaurant`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `menu_categories`
-- --------------------------------------------------------

CREATE TABLE `menu_categories` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `menu_items`
-- --------------------------------------------------------

CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `category` varchar(80) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(500) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `menu_items` (`id`, `name`, `category`, `description`, `price`, `image`, `is_featured`, `is_available`, `created_at`) VALUES
(1, 'KwaNdlovu Classic Burger', 'Burgers', 'Juicy beef patty, lettuce, tomato and our signature house sauce.', 89.00, 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=900&q=85', 1, 1, '2026-12-07 11:28:06'),
(2, 'Double Cheese Burger', 'Burgers', 'Two flame-grilled beef patties layered with melted cheddar.', 119.00, 'https://azmiwings.com/wp-content/uploads/2024/09/Double-Cheese-Burger.png', 1, 1, '2026-12-07 11:28:06'),
(3, 'Crispy Chicken Burger', 'Burgers', 'Crunchy chicken fillet with slaw and creamy mayo.', 85.00, 'https://images.unsplash.com/photo-1606755962773-d324e0a13086?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(4, 'BBQ Bacon Burger', 'Burgers', 'Beef patty, smoky BBQ sauce, bacon and cheddar.', 115.00, 'https://images.unsplash.com/photo-1561758033-d89a9ad46330?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(5, 'Mushroom Swiss Burger', 'Burgers', 'Beef patty topped with sautéed mushrooms and Swiss cheese.', 109.00, 'https://images.unsplash.com/photo-1550547660-d9450f859349?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(6, 'Spicy Jalapeño Burger', 'Burgers', 'A bold beef burger with jalapeños and spicy sauce.', 99.00, 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(7, 'Classic Veggie Burger', 'Burgers', 'A hearty veggie patty with fresh greens and avocado.', 82.00, 'https://www.nomeatathlete.com/wp-content/uploads/2012/08/burger.jpg', 0, 1, '2026-12-07 11:28:06'),
(8, 'Chicken & Cheese Burger', 'Burgers', 'Grilled chicken, melted cheese, lettuce and tomato.', 95.00, 'https://images.unsplash.com/photo-1606755962773-d324e0a13086?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(9, 'The Big Ndlovu Burger', 'Burgers', 'A generous double patty burger with all the toppings.', 139.00, 'https://images.unsplash.com/photo-1561758033-d89a9ad46330?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(10, 'Mini Slider Trio', 'Burgers', 'Three bite-sized beef sliders with our house dressing.', 92.00, 'https://images.unsplash.com/photo-1550547660-d9450f859349?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(11, 'Margherita Pizza', 'Pizza', 'Classic tomato base, mozzarella and fresh basil.', 99.00, 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=900&q=85', 1, 1, '2026-12-07 11:28:06'),
(12, 'Chicken Supreme Pizza', 'Pizza', 'Chicken, peppers, onions, mushrooms and mozzarella.', 139.00, 'https://images.unsplash.com/photo-1574071318508-1cdbab80d002?auto=format&fit=crop&w=900&q=85', 1, 1, '2026-12-07 11:28:06'),
(13, 'BBQ Chicken Pizza', 'Pizza', 'Smoky BBQ chicken with red onion and cheese.', 139.00, 'https://images.unsplash.com/photo-1604382355076-af4b0eb60143?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(14, 'Four Cheese Pizza', 'Pizza', 'Mozzarella, cheddar, feta and blue cheese.', 145.00, 'https://images.unsplash.com/photo-1571407970349-bc81e7e96d47?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(15, 'Hawaiian Pizza', 'Pizza', 'Ham, pineapple and melted mozzarella.', 125.00, 'https://images.unsplash.com/photo-1593560708920-61dd98c46a4e?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(16, 'Meaty Feast Pizza', 'Pizza', 'Beef, chicken, sausage and extra cheese.', 159.00, 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(17, 'Veggie Delight Pizza', 'Pizza', 'Mushrooms, peppers, olives, onion and sweetcorn.', 119.00, 'https://images.unsplash.com/photo-1574071318508-1cdbab80d002?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(18, 'Peri-Peri Chicken Pizza', 'Pizza', 'Spicy peri-peri chicken, peppers and creamy drizzle.', 145.00, 'https://images.unsplash.com/photo-1604382355076-af4b0eb60143?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(19, 'Beef & Mushroom Pizza', 'Pizza', 'Seasoned beef, mushrooms and mozzarella.', 139.00, 'https://images.unsplash.com/photo-1571407970349-bc81e7e96d47?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(20, 'Ndlovu House Special Pizza', 'Pizza', 'A house favourite loaded with chicken, beef and vegetables.', 169.00, 'https://images.unsplash.com/photo-1593560708920-61dd98c46a4e?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(21, 'Crispy Chicken Meal', 'Chicken', 'Golden fried chicken served with seasoned fries.', 99.00, 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?auto=format&fit=crop&w=900&q=85', 1, 1, '2026-12-07 11:28:06'),
(22, 'Peri-Peri Quarter Chicken', 'Chicken', 'Flame-grilled quarter chicken with peri-peri glaze.', 95.00, 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?auto=format&fit=crop&w=900&q=85', 1, 1, '2026-12-07 11:28:06'),
(23, 'Chicken Wings (6)', 'Chicken', 'Six sticky, flavour-packed wings in your choice of sauce.', 79.00, 'https://images.unsplash.com/photo-1527477396000-e27163b481c2?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(24, 'Grilled Chicken Breast', 'Chicken', 'Tender grilled chicken breast with a side salad.', 105.00, 'https://images.unsplash.com/photo-1562967914-608f82629710?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(25, 'Chicken Strips & Chips', 'Chicken', 'Crispy chicken strips served with golden chips.', 85.00, 'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(26, 'Full Chicken Platter', 'Chicken', 'A whole flame-grilled chicken made for sharing.', 229.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQPizovt9-7P1XwlWN4O4vBzJeeLGUeU1o_7UEecArrZg&s=10', 0, 1, '2026-12-07 11:28:06'),
(27, 'Chicken Livers & Rolls', 'Chicken', 'Spicy creamy chicken livers served with fresh rolls.', 75.00, 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(28, 'Hot & Spicy Drumsticks', 'Chicken', 'Five spicy, crispy drumsticks with dipping sauce.', 89.00, 'https://images.unsplash.com/photo-1527477396000-e27163b481c2?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(29, 'Chicken Schnitzel', 'Chicken', 'Golden crumbed chicken with a creamy sauce.', 115.00, 'https://images.unsplash.com/photo-1562967914-608f82629710?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(30, 'Ndlovu Chicken Combo', 'Chicken', 'Chicken pieces, chips and a refreshing drink.', 125.00, 'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(31, 'Sunday Beef & Pap', 'Traditional', 'Slow-cooked beef stew with pap and seasonal vegetables.', 105.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ8wJC9wTzKsaPGzUfRJAQPTG7HO_Spqo1NISZVdmGVHA&s=10', 1, 1, '2026-12-07 11:28:06'),
(32, 'Mogodu & Pap', 'Traditional', 'Traditional slow-cooked tripe served with pap.', 95.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSBBLzOj5Pdc13sd9-t1v2pES07b42ow4KJeqK1epk9lEYR-qNigxLOJj8A&s=10', 1, 1, '2026-12-07 11:28:06'),
(33, 'Ujeqe & Beef Stew', 'Traditional', 'Steamed bread served with rich, tender beef stew.', 99.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTu5a0t-DjSie_szH3WAES5f87BhWjag7J0r3GTC9VxYw&s=10', 0, 1, '2026-12-07 11:28:06'),
(34, 'Chicken Feet & Pap', 'Traditional', 'Tender, flavourful chicken feet served with pap.', 65.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQc3zg8g8zI-De2TvhhVtqLR6-DtpB1DFW2QWORQfrlCA&s=10', 0, 1, '2026-12-07 11:28:06'),
(35, 'Isigwamba', 'Traditional', 'Traditional leafy greens prepared with a homestyle touch.', 59.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSIh35x6bCPrd1CIRaSSAIBK9UApHNjPzIbS53u_F6Bxw&s=10', 0, 1, '2026-12-07 11:28:06'),
(36, 'Grilled Beef & Samp', 'Traditional', 'Grilled beef served with creamy samp and vegetables.', 115.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcReWpra30QyfLg62Yrzunrge8nNVkoVSqO43Ug-VPcVf29HqxunDaj_xBwy&s=10', 0, 1, '2026-12-07 11:28:06'),
(37, 'Umngqusho', 'Traditional', 'Slow-cooked samp and beans, full of comforting flavour.', 69.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRDsLTdMWv2MED6Cf4p1tYcrZtPsGNb9WgATjqjdSDoOw&s=10', 0, 1, '2026-12-07 11:28:06'),
(38, 'Beef Stew & Rice', 'Traditional', 'Tender beef stew served with fluffy rice.', 99.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSWNYmv5yMAnLwJHP1a_KIK_3Yyy5rs7rXFNoAY6ef7Qw&s=10', 0, 1, '2026-12-07 11:28:06'),
(39, 'Traditional Combo Plate', 'Traditional', 'Pap, seasonal vegetables, beef stew and chakalaka.', 125.00, 'https://encrypted-tbn2.gstatic.com/images?q=tbn:ANd9GcRmN8N9lotWuLqv6dUEEGqf7rh7ELtNtWHtSVhEJNkXq7YO2Lmm', 0, 1, '2026-12-07 11:28:06'),
(40, 'Grilled Boerewors & Pap', 'Traditional', 'Juicy grilled boerewors with pap and tomato relish.', 89.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRuGzoVWgTbxJBJF67q0XA1RX9aSeJCiiVaz7Oey3Cwtvlo2GVhoUhHcCV5&s=10', 0, 1, '2026-12-07 11:28:06'),
(41, 'Chocolate Indulgence', 'Desserts', 'Rich chocolate cake finished with silky chocolate drizzle.', 55.00, 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=900&q=85', 1, 1, '2026-12-07 11:28:06'),
(42, 'New York Cheesecake', 'Desserts', 'Creamy baked cheesecake on a buttery biscuit base.', 59.00, 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=900&q=85', 1, 1, '2026-12-07 11:28:06'),
(43, 'Malva Pudding', 'Desserts', 'Warm South African malva pudding with custard.', 49.00, 'https://images.unsplash.com/photo-1586985289688-ca3cf47d3e6e?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(44, 'Chocolate Brownie', 'Desserts', 'Fudgy chocolate brownie served with a sweet finish.', 42.00, 'https://images.unsplash.com/photo-1562376552-0d160a2f238d?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(45, 'Caramel Pudding', 'Desserts', 'Smooth caramel pudding with a golden sauce.', 45.00, 'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(46, 'Vanilla Ice Cream', 'Desserts', 'Three scoops of creamy vanilla ice cream.', 39.00, 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(47, 'Oreo Milk Tart', 'Desserts', 'Creamy milk tart with a chocolate biscuit crumb.', 49.00, 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(48, 'Red Velvet Cake', 'Desserts', 'Soft red velvet sponge with cream cheese icing.', 58.00, 'https://images.unsplash.com/photo-1586985289688-ca3cf47d3e6e?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(49, 'Fruit Salad Cup', 'Desserts', 'Fresh seasonal fruit served chilled.', 39.00, 'https://images.unsplash.com/photo-1562376552-0d160a2f238d?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(50, 'Waffle & Ice Cream', 'Desserts', 'Warm golden waffle with ice cream and syrup.', 65.00, 'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(51, 'Fresh Passion Cooler', 'Drinks', 'Refreshing chilled passion fruit drink.', 32.00, 'https://images.unsplash.com/photo-1546173159-315724a31696?auto=format&fit=crop&w=900&q=85', 1, 1, '2026-12-07 11:28:06'),
(52, 'Classic Coca-Cola', 'Drinks', 'Ice-cold Coca-Cola.', 25.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT-m6uLymahWn5zpPtsVn_DdMm-VzKaE5cACx6uzTHLVQ&s=10', 1, 1, '2026-12-07 11:28:06'),
(53, 'Sprite', 'Drinks', 'Crisp lemon-lime refreshment.', 25.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTDn9TkepthwbbHBYOBjG3gJbxeR8asu5KDFAsXSBOgRg&s=10', 0, 1, '2026-12-07 11:28:06'),
(54, 'Fanta Orange', 'Drinks', 'Fruity orange-flavoured soft drink.', 25.00, 'https://encrypted-tbn3.gstatic.com/images?q=tbn:ANd9GcTN9QKrEnHmTirFboaR6Rd2YC0RaOkupRVaeVZwFNNOsIjd-3lR', 0, 1, '2026-12-07 11:28:06'),
(55, 'Still Water', 'Drinks', 'Chilled bottled still water.', 18.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRd4plfpP6mET7KJt12l8L00mHykpzF8JAQ-nAqfyLPxQ&s=10', 0, 1, '2026-12-07 11:28:06'),
(56, 'Fresh Orange Juice', 'Drinks', 'Fresh-tasting orange juice served chilled.', 35.00, 'https://images.unsplash.com/photo-1546173159-315724a31696?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(57, 'Strawberry Milkshake', 'Drinks', 'Creamy strawberry milkshake.', 45.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRidlbYrQj9Yvqu6kEEMz4qYoed9mrmJRAYiYOIuBy70w&s=10', 0, 1, '2026-12-07 11:28:06'),
(58, 'Chocolate Milkshake', 'Drinks', 'Thick chocolate milkshake topped with cream.', 45.00, 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06'),
(59, 'Iced Coffee', 'Drinks', 'Chilled coffee with milk over ice.', 39.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQRxGdqHqbWJ5n-PE3lDuuHEPtsbVZ-I_JfAaw8OPttxw&s=10', 0, 1, '2026-12-07 11:28:06'),
(60, 'Homemade Lemonade', 'Drinks', 'Fresh lemon, a little sweetness and plenty of ice.', 32.00, 'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=900&q=85', 0, 1, '2026-12-07 11:28:06');

-- --------------------------------------------------------
-- Table structure for table `orders`
-- --------------------------------------------------------

CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `order_type` enum('collection','delivery') NOT NULL DEFAULT 'collection',
  `address` text DEFAULT NULL,
  `delivery_person` varchar(120) DEFAULT NULL,
  `delivery_notes` text DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','preparing','ready','out_for_delivery','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL,
  `payment_method` enum('cash') NOT NULL DEFAULT 'cash',
  `payment_status` enum('pay_on_delivery') NOT NULL DEFAULT 'pay_on_delivery',
  PRIMARY KEY (`id`),
  KEY `idx_orders_user_id` (`user_id`),
  KEY `idx_orders_created_status` (`created_at`,`status`),
  KEY `idx_orders_payment_status` (`payment_status`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `order_items`
-- --------------------------------------------------------

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `menu_item_id` int(11) DEFAULT NULL,
  `item_name` varchar(150) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_order_items_order` (`order_id`),
  KEY `fk_order_items_menu` (`menu_item_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_menu` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `deliveries`
-- --------------------------------------------------------

CREATE TABLE `deliveries` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` int(10) UNSIGNED NOT NULL,
  `driver_name` varchar(150) DEFAULT NULL,
  `driver_phone` varchar(30) DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `status` enum('pending','assigned','picked_up','in_transit','delivered','failed') NOT NULL DEFAULT 'pending',
  `delivery_notes` text DEFAULT NULL,
  `assigned_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_delivery_order` (`order_id`),
  KEY `idx_delivery_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `order_notifications`
-- --------------------------------------------------------

CREATE TABLE `order_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `recipient` varchar(190) NOT NULL,
  `subject` varchar(190) NOT NULL,
  `message` text NOT NULL,
  `delivery_status` enum('sent','failed','skipped') NOT NULL DEFAULT 'skipped',
  `error_message` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notifications_order` (`order_id`),
  CONSTRAINT `fk_notifications_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `order_status_history`
-- --------------------------------------------------------

CREATE TABLE `order_status_history` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` int(10) UNSIGNED NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `changed_by` int(10) UNSIGNED DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_history_order` (`order_id`),
  KEY `idx_history_user` (`changed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `password_resets`
-- --------------------------------------------------------

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_password_reset_token` (`token`),
  KEY `idx_password_reset_user` (`user_id`),
  CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `reviews`
-- --------------------------------------------------------

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `review_text` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_reply` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  KEY `idx_reviews_status` (`status`),
  KEY `idx_reviews_user` (`user_id`),
  CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- AUTO_INCREMENT adjustments
-- --------------------------------------------------------

ALTER TABLE `menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=121;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;