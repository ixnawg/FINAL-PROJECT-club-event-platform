-- Táº¡o cÆ¡ sá»Ÿ dá»¯ liá»‡u
CREATE DATABASE IF NOT EXISTS `club_event_platform` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `club_event_platform`;
-- Reset existing tables before seeding sample data.
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `certificates`;
DROP TABLE IF EXISTS `checkin_logs`;
DROP TABLE IF EXISTS `student_points`;
DROP TABLE IF EXISTS `event_registrations`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `club_members`;
DROP TABLE IF EXISTS `activity_point_rules`;
DROP TABLE IF EXISTS `clubs`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS=1;

-- 1. Báº£ng users (TĂ i khoáº£n há»‡ thá»‘ng)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `role` ENUM('student', 'club_admin', 'ctsv_admin') NOT NULL,
  `student_id` VARCHAR(20) NULL,
  `club_id` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Báº£ng clubs (Danh sĂ¡ch cĂ¢u láº¡c bá»™)
CREATE TABLE IF NOT EXISTS `clubs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `short_name` VARCHAR(20) NOT NULL,
  `description` TEXT NULL,
  `logo_url` VARCHAR(255) NULL,
  `founded_date` DATE NULL,
  `leader_id` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Báº£ng club_members (ThĂ nh viĂªn cá»§a tá»«ng CLB)
CREATE TABLE IF NOT EXISTS `club_members` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `club_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `role` ENUM('member', 'vice_president', 'president') NOT NULL DEFAULT 'member',
  `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`club_id`) REFERENCES `clubs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Báº£ng activity_point_rules (Cáº¥u hĂ¬nh Ä‘iá»ƒm rĂ¨n luyá»‡n theo loáº¡i sá»± kiá»‡n)
CREATE TABLE IF NOT EXISTS `activity_point_rules` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `points` INT NOT NULL,
  `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Báº£ng events (Danh sĂ¡ch sá»± kiá»‡n)
CREATE TABLE IF NOT EXISTS `events` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `club_id` INT NULL, -- NULL náº¿u do CTSV tá»• chá»©c
  `location` VARCHAR(150) NOT NULL,
  `date_time` DATETIME NOT NULL,
  `capacity` INT NOT NULL,
  `registered_count` INT NOT NULL DEFAULT 0,
  `activity_point_rule_id` INT NOT NULL,
  `status` ENUM('draft', 'published', 'completed', 'cancelled') NOT NULL DEFAULT 'published',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`club_id`) REFERENCES `clubs`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`activity_point_rule_id`) REFERENCES `activity_point_rules`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Báº£ng event_registrations (Sinh viĂªn Ä‘Äƒng kĂ½ sá»± kiá»‡n)
CREATE TABLE IF NOT EXISTS `event_registrations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `event_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `registered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `qr_code_token` VARCHAR(100) NOT NULL UNIQUE,
  `status` ENUM('registered', 'checked_in', 'cancelled') NOT NULL DEFAULT 'registered',
  FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Báº£ng checkin_logs (Log check-in sá»± kiá»‡n)
CREATE TABLE IF NOT EXISTS `checkin_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `registration_id` INT NOT NULL,
  `scanned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `scanned_by` INT NOT NULL,
  `device_info` VARCHAR(255) NULL,
  FOREIGN KEY (`registration_id`) REFERENCES `event_registrations`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`scanned_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Báº£ng student_points (Tá»•ng Ä‘iá»ƒm rĂ¨n luyá»‡n cá»§a sinh viĂªn theo ká»³)
CREATE TABLE IF NOT EXISTS `student_points` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `semester` VARCHAR(10) NOT NULL, -- VĂ­ dá»¥: HK241, HK242
  `points` INT NOT NULL DEFAULT 0,
  `last_updated` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `user_semester` (`user_id`, `semester`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Báº£ng certificates (Chá»©ng nháº­n tham gia Ä‘Æ°á»£c cáº¥p)
CREATE TABLE IF NOT EXISTS `certificates` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `event_id` INT NOT NULL,
  `certificate_code` VARCHAR(50) NOT NULL UNIQUE,
  `issued_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `title` VARCHAR(255) NOT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- CHĂˆN Dá»® LIá»†U MáºªU Äá»‚ Dá»„ DĂ€NG THá»¬ NGHIá»†M
-- ==========================================

-- ChĂ¨n tĂ i khoáº£n (Máº­t kháº©u máº·c Ä‘á»‹nh lĂ  '123456' Ä‘Ă£ Ä‘Æ°á»£c mĂ£ hĂ³a Bcrypt: $2y$10$wKz0bB1QW/uP5uLgYn7XEu4K1eP0Z9P02t7hGf2Z9qLwG3R/cK.rO)
-- Hoáº·c Ä‘á»ƒ thuáº­n tiá»‡n trong dev, chĂºng ta kiá»ƒm tra báº±ng password_verify
-- Báº£n ghi máº­t kháº©u bÄƒm cá»§a '123456' lĂ  '$2y$10$2HhM6fS4iGvXJ5z6nB6jQ.mKzD.g0YkK4WJ7xpeNn7lR0D4vC4Jvi'
INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `role`, `student_id`, `club_id`) VALUES
(1, 'ctsv', '$2y$10$2HhM6fS4iGvXJ5z6nB6jQ.mKzD.g0YkK4WJ7xpeNn7lR0D4vC4Jvi', 'PhĂ²ng CĂ´ng tĂ¡c Sinh viĂªn (CTSV)', 'ctsv@school.edu.vn', 'ctsv_admin', NULL, NULL),
(2, 'bcn_it', '$2y$10$2HhM6fS4iGvXJ5z6nB6jQ.mKzD.g0YkK4WJ7xpeNn7lR0D4vC4Jvi', 'Nguyá»…n VÄƒn A - BCN IT', 'bcn_it@school.edu.vn', 'club_admin', NULL, 1),
(3, 'bcn_english', '$2y$10$2HhM6fS4iGvXJ5z6nB6jQ.mKzD.g0YkK4WJ7xpeNn7lR0D4vC4Jvi', 'Tráº§n Thá»‹ B - BCN English', 'bcn_english@school.edu.vn', 'club_admin', NULL, 2),
(4, 'sv_nam', '$2y$10$2HhM6fS4iGvXJ5z6nB6jQ.mKzD.g0YkK4WJ7xpeNn7lR0D4vC4Jvi', 'LĂª VÄƒn Nam', 'nam.lv@student.edu.vn', 'student', 'SV001', NULL),
(5, 'sv_hoa', '$2y$10$2HhM6fS4iGvXJ5z6nB6jQ.mKzD.g0YkK4WJ7xpeNn7lR0D4vC4Jvi', 'Pháº¡m Thá»‹ Hoa', 'hoa.pt@student.edu.vn', 'student', 'SV002', NULL),
(6, 'sv_tuan', '$2y$10$2HhM6fS4iGvXJ5z6nB6jQ.mKzD.g0YkK4WJ7xpeNn7lR0D4vC4Jvi', 'HoĂ ng Anh Tuáº¥n', 'tuan.ha@student.edu.vn', 'student', 'SV003', NULL);

-- ChĂ¨n danh sĂ¡ch CĂ¢u láº¡c bá»™
INSERT INTO `clubs` (`id`, `name`, `short_name`, `description`, `logo_url`, `founded_date`, `leader_id`) VALUES
(1, 'CĂ¢u láº¡c bá»™ Tin Há»c & Láº­p TrĂ¬nh', 'ITMC', 'NÆ¡i há»™i tá»¥ cĂ¡c láº­p trĂ¬nh viĂªn tÆ°Æ¡ng lai, trao Ä‘á»•i kiáº¿n thá»©c khoa há»c mĂ¡y tĂ­nh, thuáº­t toĂ¡n vĂ  phĂ¡t triá»ƒn pháº§n má»m.', 'it_club.png', '2020-10-15', 2),
(2, 'CĂ¢u láº¡c bá»™ Tiáº¿ng Anh Há»c Thuáº­t', 'ESC', 'PhĂ¡t triá»ƒn ká»¹ nÄƒng giao tiáº¿p tiáº¿ng Anh, hĂ¹ng biá»‡n vĂ  chuáº©n bá»‹ cho cĂ¡c ká»³ thi chá»©ng chá»‰ quá»‘c táº¿.', 'english_club.png', '2021-03-20', 3);

-- Cáº­p nháº­t khĂ³a ngoáº¡i cá»§a clubs liĂªn káº¿t ngÆ°á»£c láº¡i leader_id náº¿u cáº§n, nhÆ°ng hiá»‡n táº¡i Ä‘Ă£ hoáº¡t Ä‘á»™ng bĂ¬nh thÆ°á»ng.
-- Cáº­p nháº­t láº¡i user cá»§a BCN liĂªn káº¿t Ä‘áº¿n Ä‘Ăºng club_id
UPDATE `users` SET `club_id` = 1 WHERE `id` = 2;
UPDATE `users` SET `club_id` = 2 WHERE `id` = 3;

-- ChĂ¨n thĂ nh viĂªn cĂ¢u láº¡c bá»™
INSERT INTO `club_members` (`club_id`, `user_id`, `role`) VALUES
(1, 2, 'president'),
(1, 4, 'member'),
(2, 3, 'president'),
(2, 5, 'member');

-- ChĂ¨n cáº¥u hĂ¬nh Ä‘iá»ƒm rĂ¨n luyá»‡n (activity_point_rules)
INSERT INTO `activity_point_rules` (`id`, `name`, `points`, `description`) VALUES
(1, 'Há»™i tháº£o Khoa há»c & CĂ´ng nghá»‡', 10, 'Tham gia cĂ¡c buá»•i bĂ¡o cĂ¡o khoa há»c, chia sáº» cĂ´ng nghá»‡ má»›i.'),
(2, 'Hoáº¡t Ä‘á»™ng TĂ¬nh nguyá»‡n & Cá»™ng Ä‘á»“ng', 15, 'CĂ¡c hoáº¡t Ä‘á»™ng tĂ¬nh nguyá»‡n, hiáº¿n mĂ¡u nhĂ¢n Ä‘áº¡o, MĂ¹a hĂ¨ xanh.'),
(3, 'Giáº£i Ä‘áº¥u Thá»ƒ thao Sinh viĂªn', 5, 'Tham gia hoáº·c cá»• vÅ© cĂ¡c giáº£i bĂ³ng Ä‘Ă¡, bĂ³ng chuyá»n cáº¥p trÆ°á»ng.'),
(4, 'Sinh hoáº¡t ChuyĂªn Ä‘á» CLB', 5, 'Tham gia cĂ¡c buá»•i offline chuyĂªn Ä‘á» ná»™i bá»™ CLB.');

-- ChĂ¨n sá»± kiá»‡n máº«u
INSERT INTO `events` (`id`, `title`, `description`, `club_id`, `location`, `date_time`, `capacity`, `registered_count`, `activity_point_rule_id`, `status`) VALUES
(1, 'Há»™i tháº£o TrĂ­ tuá»‡ NhĂ¢n táº¡o & á»¨ng dá»¥ng ChatGPT', 'Buá»•i chia sáº» chuyĂªn sĂ¢u vá» Generative AI, cĂ¡ch viáº¿t prompt hiá»‡u quáº£ vĂ  láº­p trĂ¬nh á»©ng dá»¥ng vá»›i OpenAI API.', 1, 'Há»™i trÆ°á»ng A2 - Khu tá»± há»c', '2026-06-25 14:00:00', 5, 2, 1, 'published'),
(2, 'NgĂ y há»™i HĂ¹ng biá»‡n Tiáº¿ng Anh - English Speaking Day', 'CÆ¡ há»™i tuyá»‡t vá»i Ä‘á»ƒ rĂ¨n luyá»‡n pháº£n xáº¡ tiáº¿ng Anh thĂ´ng qua cĂ¡c trĂ² chÆ¡i tÆ°Æ¡ng tĂ¡c vĂ  cuá»™c thi hĂ¹ng biá»‡n nhĂ³m.', 2, 'PhĂ²ng sinh hoáº¡t chung CLB', '2026-06-27 09:00:00', 3, 1, 4, 'published'),
(3, 'Chiáº¿n dá»‹ch MĂ¹a HĂ¨ Xanh 2026 - Ra quĂ¢n tĂ¬nh nguyá»‡n', 'ChÆ°Æ¡ng trĂ¬nh tĂ¬nh nguyá»‡n lá»›n nháº¥t trong nÄƒm cá»§a sinh viĂªn trÆ°á»ng, thá»±c hiá»‡n cĂ¡c cĂ´ng trĂ¬nh dĂ¢n sinh táº¡i Ä‘á»‹a phÆ°Æ¡ng.', NULL, 'SĂ¢n trÆ°á»›c NhĂ  há»c chĂ­nh C1', '2026-07-05 07:00:00', 10, 0, 2, 'published');

-- ChĂ¨n Ä‘Äƒng kĂ½ sá»± kiá»‡n máº«u
-- SV Nam Ä‘Äƒng kĂ½ há»™i tháº£o AI (MĂ£ QR lĂ  REG-EV1-US4-5582)
INSERT INTO `event_registrations` (`id`, `event_id`, `user_id`, `qr_code_token`, `status`) VALUES
(1, 1, 4, 'REG-EV1-US4-5582', 'registered'),
-- SV Hoa Ä‘Äƒng kĂ½ há»™i tháº£o AI (MĂ£ QR lĂ  REG-EV1-US5-3392)
(2, 1, 5, 'REG-EV1-US5-3392', 'registered'),
-- SV Hoa Ä‘Äƒng kĂ½ English Day (MĂ£ QR lĂ  REG-EV2-US5-1102)
(3, 2, 5, 'REG-EV2-US5-1102', 'registered');

-- Cáº­p nháº­t sá»‘ lÆ°á»£ng Ä‘Ă£ Ä‘Äƒng kĂ½ cho cĂ¡c sá»± kiá»‡n
UPDATE `events` SET `registered_count` = 2 WHERE `id` = 1;
UPDATE `events` SET `registered_count` = 1 WHERE `id` = 2;

-- ChĂ¨n sáºµn Ä‘iá»ƒm rĂ¨n luyá»‡n ban Ä‘áº§u cá»§a SV cho há»c ká»³ HK241 (ká»³ trÆ°á»›c)
INSERT INTO `student_points` (`user_id`, `semester`, `points`) VALUES
(4, 'HK241', 75),
(5, 'HK241', 80),
(6, 'HK241', 60),
(4, 'HK242', 0),
(5, 'HK242', 0),
(6, 'HK242', 0);

