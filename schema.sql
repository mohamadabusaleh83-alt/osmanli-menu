-- ========================================================
-- قاعدة بيانات مشروع عصملي - أبو سير 1854 (OSMANLI 1854)
-- Database Schema for Osmanli Restaurant Menu Management
-- Includes: Users, Menu Items, Multiple Sizes & Add-ons
-- ========================================================

CREATE DATABASE IF NOT EXISTS `osmanli_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `osmanli_db`;

DROP TABLE IF EXISTS `tray_deposits`;
DROP TABLE IF EXISTS `customer_feedback`;
DROP TABLE IF EXISTS `item_variants`;
DROP TABLE IF EXISTS `item_addons`;
DROP TABLE IF EXISTS `menu_items`;
DROP TABLE IF EXISTS `users`;

-- 1. جدول المستخدمين والمشرفين (Users / Admins Table)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'admin',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`username`, `email`, `password_hash`, `role`) VALUES
('admin', 'admin@osmanli.ps', '$2y$10$fV2RmZr49X3obaJ.5yoYae5oP6Z3K2CdRye/MXKyrtQEIO6QHpxvm', 'admin');

-- 2. جدول أصناف المنيو (Menu Items Table)
CREATE TABLE `menu_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `category` VARCHAR(100) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 1,
  `image_url` VARCHAR(255) NOT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `menu_items` (`id`, `name`, `description`, `price`, `category`, `sort_order`, `image_url`, `is_available`) VALUES
(1, 'كنافة ناعمة على الفحم', 'عجينة ناعمة مخبوزة على الفحم', 7.00, 'الكنافة', 1, 'images/knafeh_charcoal.jpg', 1),
(2, 'كنافة محيرة على الفحم / إسطنبولية', '', 8.00, 'الكنافة', 1, 'uploads/dish_6aca17cc5ae6b_1791629260.jpg', 1),
(3, 'كنافة مبرومة بالجبنة', 'كنافة مبرومة', 42.00, 'الكنافة', 1, 'uploads/dish_6aca1552c6b47_1791628626.jpg', 1),
(4, 'كنافة بالقشطة', 'عجينة ناعمة / خشنة + قشطة', 8.00, 'الكنافة', 1, 'images/knafeh_charcoal.jpg', 1),
(5, 'كنافة دايت', 'عجينة ناعمة / خشنة ,سكر دايت', 10.00, 'الكنافة', 1, 'images/knafeh_charcoal.jpg', 1),
(6, 'كنافة البيستاشيو', 'عجينة ناعمة / خشنة + زبدة الفستق الحلبي', 10.00, 'الكنافة', 1, 'uploads/dish_6acac8f74b8c8_1791674615.jpg', 1),
(7, 'كنافة النوتيلا', 'عجينة ناعمة / خشنة + نوتيلا', 10.00, 'الكنافة', 1, 'uploads/dish_6acac8e33d4cf_1791674595.jpg', 1),
(8, 'كنافة اللوتس', 'عجينة ناعمة / خشنة + زبدة اللوتس.', 10.00, 'الكنافة', 1, 'uploads/dish_6acac8cfd70e7_1791674575.jpg', 1),
(9, 'اليوزباشي', 'عجينة ناعمة / خشنة + فستق حلبي مطحون + الجبنة / قشطة', 10.00, 'الكنافة', 1, 'images/knafeh_charcoal.jpg', 1),
(10, 'عصملية السلطان', 'عجينة فستق حلبي + قشطة + عجينة ناعمة/خشنة.', 13.00, 'الكنافة', 1, 'uploads/dish_6aca13973e4b7_1791628183.jpg', 0),
(11, 'عصملية أبو سير', 'فستق حلبي حب + عجينة ناعمة / خشنة + فستق حلبي مطحون + الجبنة / قشطة', 14.00, 'الكنافة', 1, 'uploads/dish_6aca28551e3e0_1791633493.jpg', 1),
(12, 'فطير بالقشطة (شفايف)', '', 7.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca17542b562_1791629140.jpg', 1),
(13, 'فطير بالجبنة', '', 8.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca16e659ed8_1791629030.jpg', 1),
(14, 'كلاج بالجبنة', '', 7.00, 'حلويات شرقية وتركية وشامية', 2, 'images/kellaj_cheese.jpg', 1),
(15, 'بسكوت شهرزاد', '', 7.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca16bf56ac6_1791628991.jpg', 1),
(16, 'بين النارين', '', 7.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca169b16986_1791628955.jpg', 1),
(17, 'خدود الست بالقشطة الطبيعية', '', 7.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca1677ecfbb_1791628919.jpg', 1),
(18, 'حلاوة الجبن', '', 8.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca163aa41e9_1791628858.jpg', 1),
(19, 'مدلوقة بالقشطة', 'عجينة كنافة ناعمة مطبوخة تعلوها قشطة كثيفة ومكسرات محمصة.', 8.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca1619a40de_1791628825.jpg', 1),
(20, 'أصابع الفستق الحلبي', '', 7.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca16017d539_1791628801.jpg', 1),
(21, 'أصابع الجوز', '', 7.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca15c992c80_1791628745.jpg', 1),
(22, 'أصابع قشطة', '', 10.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca283cdfdc8_1791633468.jpg', 1),
(23, 'بقلاوة تركية (مثلثات)', 'مثلثات بقلاوة تركية غنية بالفستق الحلبي', 12.00, 'حلويات شرقية وتركية وشامية', 2, 'images/baklava_turkish.jpg', 1),
(24, 'عش البلبل', 'محشوة بالنوتيلا أو اللوتس او القشطة', 1.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca156cab37a_1791628652.jpg', 1),
(25, 'تريليتشيا (كيكة الكراميل التركية)', 'كيكة الحليب والكراميل التركية الإسفنجية المنعشة', 10.00, 'حلويات شرقية وتركية وشامية', 2, 'images/trilece-cake.jpg', 1),
(34, 'وربات شامية', '', 7.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca2823c9061_1791633443.jpg', 1),
(35, 'جوزية', '', 7.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca28133bd11_1791633427.jpg', 1),
(36, 'فطير شهرزاد _ مطبق', '', 10.00, 'حلويات شرقية وتركية وشامية', 2, 'uploads/dish_6aca2803d88de_1791633411.jpg', 1),
(26, 'مشكل حلويات فاخرة', 'صواني وبوكسات ضيافة مشكلة مختارة من أرقى أصناف الحلويات الشرقية والتركية.', 85.00, 'البوكسات والمشكل', 3, 'uploads/dish_6aca0ff7526d5_1791627255.jpg', 1),
(27, 'هريسة بالسمن البلدي', 'ضيافة شامية فاخرة بالسمن البلدي (/ 1 كيلو)', 25.00, 'النثريات والإضافات (البوظة، القشطة، النواشف)', 4, 'images/shahrazad_biscuit.jpg', 0),
(28, 'برازق شامية بالسمسم', 'ضيافة شامية فاخرة بالسمن البلدي (/ 1 كيلو)', 30.00, 'النثريات والإضافات (البوظة، القشطة، النواشف)', 4, 'uploads/dish_6acac91ac6078_1791674650.jpg', 1),
(29, 'غريبة بالسمن البلدي', 'ضيافة شامية فاخرة بالسمن البلدي (/ 1 كيلو)', 36.00, 'النثريات والإضافات (البوظة، القشطة، النواشف)', 4, 'uploads/dish_6acac90ad8df5_1791674634.jpg', 1),
(30, 'غريبة محشية فستق حلبي', 'ضيافة شامية فاخرة بالسمن البلدي (/ للقطعة)', 5.00, 'النثريات والإضافات (البوظة، القشطة، النواشف)', 4, 'uploads/dish_6aca286f82545_1791633519.jpg', 1),
(31, 'معمول عجوة المدينة الفاخرة', 'ضيافة شامية فاخرة بالسمن البلدي (/ 1 كيلو)', 40.00, 'النثريات والإضافات (البوظة، القشطة، النواشف)', 4, 'uploads/dish_6aca186bec8c8_1791629419.jpg', 1),
(32, 'معمول جوز', 'ضيافة شامية فاخرة بالسمن البلدي (/ 1 كيلو)', 55.00, 'النثريات والإضافات (البوظة، القشطة، النواشف)', 4, 'uploads/dish_6acbb2c4f04d1_1791734468.jpg', 1),
(33, 'معمول فستق حلبي', 'ضيافة شامية فاخرة بالسمن البلدي (/ 1 كيلو)', 80.00, 'النثريات والإضافات (البوظة، القشطة، النواشف)', 4, 'uploads/dish_6aca182e271df_1791629358.jpg', 1),
(37, 'عصير', '', 3.00, 'المشاريب', 5, '', 1),
(38, 'Blu', '', 4.00, 'المشاريب', 5, '', 1),
(39, 'Xl', '', 4.00, 'المشاريب', 5, '', 1),
(40, 'ماء صغير', '', 1.00, 'المشاريب', 5, '', 1),
(41, 'ماء كبير', '', 4.00, 'المشاريب', 5, '', 1),
(42, 'Fresher', '', 3.00, 'المشاريب', 5, '', 1);

-- 3. جدول الأحجام والأسعار لكل صنف (Item Variants / Prices Table)
CREATE TABLE `item_variants` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `item_id` INT NOT NULL,
  `size_name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_variant_item` FOREIGN KEY (`item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `item_variants` (`item_id`, `size_name`, `price`) VALUES
(1, 'XS', 7.00),
(1, 'S', 12.00),
(1, 'M', 20.00),
(1, 'L', 40.00),
(1, 'XL', 60.00),
(27, 'سعر موحد', 25.00),
(26, '1 كغ مشكل نواشف', 85.00),
(26, '1 كغ مشكل فستق حلبي', 95.00),
(26, '1 كغ مشكل تركي', 120.00),
(10, 'XS', 13.00),
(10, 'S', 18.00),
(10, 'M', 32.00),
(10, 'L', 65.00),
(19, 'شخصي (قطعة)', 8.00),
(19, '1 كيلو', 55.00),
(33, 'سعر موحد', 80.00),
(31, 'سعر موحد', 40.00),
(36, 'ربع فطيرة', 10.00),
(36, 'فطيرة كاملة (كيلو)', 40.00),
(35, 'الوجبة الشخصية (4 قطع )', 7.00),
(35, 'الكيلو', 45.00),
(34, 'الوجبة الشخصية (3 قطع )', 7.00),
(34, 'الكيلو', 45.00),
(30, 'سعر موحد', 5.00),
(22, 'شخصي ( اربع قطع )', 10.00),
(22, '1 كيلو', 45.00),
(8, 'XS', 10.00),
(8, 'S', 14.00),
(8, 'M', 25.00),
(8, 'L', 50.00),
(8, 'XL', 70.00),
(29, 'سعر موحد', 36.00),
(28, 'سعر موحد', 30.00),
(32, 'سعر موحد', 55.00),
(3, 'L', 42.00),
(3, 'XL', 60.00),
(4, 'XS', 8.00),
(4, 'S', 12.00),
(4, 'M', 20.00),
(4, 'L', 40.00),
(4, 'XL', 60.00),
(5, 'XS', 10.00),
(5, 'S', 15.00),
(6, 'XS', 10.00),
(6, 'S', 14.00),
(6, 'M', 30.00),
(6, 'L', 55.00),
(6, 'XL', 75.00),
(7, 'XS', 10.00),
(7, 'S', 14.00),
(7, 'M', 25.00),
(7, 'L', 50.00),
(7, 'XL', 70.00),
(9, 'XS', 10.00),
(9, 'S', 15.00),
(9, 'M', 27.00),
(9, 'L', 50.00),
(9, 'XL', 75.00),
(11, 'XS', 14.00),
(11, 'S', 20.00),
(11, 'M', 35.00),
(11, 'L', 70.00),
(11, 'XL', 100.00),
(13, 'شخصي (4 قطع)', 8.00),
(13, '1 كيلو', 40.00),
(12, 'شخصي (4 قطع)', 7.00),
(12, '1 كيلو', 36.00),
(14, 'شخصي (قطعة)', 7.00),
(14, '1 كيلو', 40.00),
(15, 'شخصي (4 حبات)', 7.00),
(15, '1 كيلو', 40.00),
(16, 'شخصي (قطعتين)', 7.00),
(16, '1 كيلو', 36.00),
(17, 'شخصي (قطعتين)', 7.00),
(17, '1 كيلو', 50.00),
(18, 'شخصي (4 حبات)', 8.00),
(18, '1 كيلو', 50.00),
(20, 'شخصي (قطعتين)', 7.00),
(20, '1 كيلو', 120.00),
(21, 'شخصي (4 قطع)', 7.00),
(21, '1 كيلو', 40.00),
(23, 'شخصي (قطعة)', 12.00),
(24, 'شخصي (قطعة)', 1.00),
(25, 'شخصي (قطعة)', 10.00),
(2, 'XS', 8.00),
(2, 'S', 12.00),
(2, 'M', 22.00),
(2, 'L', 42.00),
(2, 'XL', 60.00),
(37, 'سعر موحد', 3.00),
(38, 'سعر موحد', 4.00),
(39, 'سعر موحد', 4.00),
(40, 'سعر موحد', 1.00),
(41, 'سعر موحد', 4.00),
(42, 'سعر موحد', 3.00);

-- 4. جدول الإضافات الاختيارية (Item Add-ons Table)
CREATE TABLE `item_addons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `item_addons` (`name`, `price`, `is_available`) VALUES
('إضافة قطعة قشطة', 2.00, 1),
('بوظة فانيلا', 2.00, 1),
('بوظة تركية', 5.00, 1),
('إضافة نوتيلا', 3.00, 1),
('اضافة قطعة قشطة طبيعية', 5.00, 1);

-- 5. جدول تقييمات وملاحظات الزبائن (Customer Feedback Table)
CREATE TABLE `customer_feedback` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `rating` INT NOT NULL,
  `comment` TEXT NOT NULL,
  `customer_name` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customer_feedback` (`rating`, `comment`, `customer_name`) VALUES
(5, 'أطيب كنافة ومبرومة في نابلس، طعم السمن البلدي خرافي والخدمة ممتازة جداً!', 'زبون من نابلس');

-- 6. جدول رهن صواني التواصي (Tray Deposits Table)
CREATE TABLE `tray_deposits` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tray_label` VARCHAR(100) NOT NULL,
  `deposit_amount` DECIMAL(10, 2) NOT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tray_deposits` (`tray_label`, `deposit_amount`, `notes`, `sort_order`, `is_active`) VALUES
('صينية 2 ك', 10.00, NULL, 1, 1),
('صينية 2.5 ك', 15.00, NULL, 2, 1),
('صينية 3 ك', 18.00, NULL, 3, 1),
('صينية 3.5 ك', 20.00, NULL, 4, 1),
('صينية 4 ك', 25.00, NULL, 5, 1),
('صينية 5 ك', 30.00, NULL, 6, 1),
('مستطيلة صغيرة', 30.00, NULL, 7, 1),
('مستطيلة وسط', 35.00, NULL, 8, 1),
('صدر كبير', 60.00, NULL, 9, 1);
