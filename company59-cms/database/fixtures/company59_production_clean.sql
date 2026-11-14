-- Sanitized baseline: user, role, contact, job-application, and audit-log rows removed.
-- After import, set BOOTSTRAP_ADMIN_PASSWORD in .env and run:
--   php artisan db:seed --class=UserSeeder --force

-- ============================================================================
-- COMPANY 59 (BỘ QUỐC PHÒNG) - PRODUCTION DATABASE DUMP
-- Engine: MySQL 8.0+ / MariaDB 10.6+ Compatible (Viettel IDC Hosting)
-- Character Set: utf8mb4 / Collation: utf8mb4_unicode_ci
-- ============================================================================

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4;

-- --------------------------------------------------------
-- Table structure for `oc_audit_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_audit_logs`;
CREATE TABLE `oc_audit_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `user_id` INT DEFAULT NULL,
  `username` VARCHAR(255) DEFAULT NULL,
  `action` VARCHAR(255) NOT NULL,
  `module` VARCHAR(255) NOT NULL,
  `entity_id` VARCHAR(255) DEFAULT NULL,
  `details` LONGTEXT DEFAULT NULL,
  `ip_address` VARCHAR(255) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_audit_logs` (509 records)

-- --------------------------------------------------------
-- Table structure for `oc_award_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_award_translations`;
CREATE TABLE `oc_award_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `award_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_award_translations` (10 records)
INSERT INTO `oc_award_translations` (`id`, `award_id`, `locale`, `title`, `description`, `created_at`, `updated_at`) VALUES
(31, 1, 'vi', 'Huân chương Lao động Hạng Nhất, Nhì, Ba', 'Thành tích xuất sắc trong công tác xây lắp các công trình quân sự và dân dụng trọng điểm.', '2026-08-18 13:49:33', '2026-08-18 13:49:33'),
(32, 1, 'en', 'First, Second & Third-Class Labor Orders', 'Outstanding achievements in defense and national key construction projects.', '2026-08-18 13:49:33', '2026-08-18 13:49:33'),
(33, 2, 'vi', 'Cờ Thi đua Xuất sắc Bộ Quốc Phòng', 'Đơn vị dẫn đầu phong trào thi đua quyết thắng toàn quân.', '2026-08-18 13:49:34', '2026-08-18 13:49:34'),
(34, 2, 'en', 'Ministry of National Defense Emulation Flag', 'Leading unit in military-wide construction emulation movement.', '2026-08-18 13:49:34', '2026-08-18 13:49:34'),
(35, 3, 'vi', 'Bằng khen của Thủ tướng Chính phủ', 'Đóng góp xuất sắc trong nhiệm vụ phát triển kinh tế kết hợp củng cố quốc phòng.', '2026-08-18 13:49:34', '2026-08-18 13:49:34'),
(36, 3, 'en', 'Prime Minister Certificate of Merit', 'Exceptional contribution to economic development and national defense.', '2026-08-18 13:49:34', '2026-08-18 13:49:34'),
(129, 62, 'vi', 'Huân chương Quân công Hạng Nhất', 'Khen thưởng thành tích xuất sắc trong công tác xây dựng quốc phòng.', '2026-08-21 09:49:40', '2026-08-21 09:49:40'),
(130, 62, 'en', 'First-Class Military Exploit Order', 'Awarded for outstanding achievements in national defense construction.', '2026-08-21 09:49:40', '2026-08-21 09:49:40'),
(131, 63, 'vi', 'Huân chương Quân công Hạng Nhất', 'Khen thưởng thành tích xuất sắc trong công tác xây dựng quốc phòng.', '2026-08-21 10:12:12', '2026-08-21 10:12:12'),
(132, 63, 'en', 'First-Class Military Exploit Order', 'Awarded for outstanding achievements in national defense construction.', '2026-08-21 10:12:12', '2026-08-21 10:12:12');

-- --------------------------------------------------------
-- Table structure for `oc_awards`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_awards`;
CREATE TABLE `oc_awards` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `badge_image` VARCHAR(255) DEFAULT NULL,
  `awarding_body` VARCHAR(255) DEFAULT NULL,
  `year_awarded` INT DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_featured` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_awards` (5 records)
INSERT INTO `oc_awards` (`id`, `badge_image`, `awarding_body`, `year_awarded`, `sort_order`, `is_featured`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'uploads/migration_company59/0051_hc_chien_cong2.jpg', 'Chủ tịch nước CHXHCN Việt Nam', 2024, 1, 1, 1, '2026-08-18 13:49:33', '2026-08-18 13:49:33'),
(2, 'uploads/migration_company59/0037_hc_bao_ve_to_quoc3.jpg', 'Bộ Quốc Phòng', 2025, 2, 1, 1, '2026-08-18 13:49:34', '2026-08-18 13:49:34'),
(3, 'uploads/migration_company59/0019_hc_chien_cong3.jpg', 'Thủ tướng Chính phủ', 2023, 3, 1, 1, '2026-08-18 13:49:34', '2026-08-18 13:49:34'),
(62, 'uploads/awards/military-order.png', 'Chủ tịch nước CHXHCN Việt Nam', 2024, 1, 1, 1, '2026-08-21 09:49:40', '2026-08-21 09:49:40'),
(63, 'uploads/awards/military-order.png', 'Chủ tịch nước CHXHCN Việt Nam', 2024, 1, 1, 1, '2026-08-21 10:12:12', '2026-08-21 10:12:12');

-- --------------------------------------------------------
-- Table structure for `oc_capacity_report`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_capacity_report`;
CREATE TABLE `oc_capacity_report` (
  `report_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `file_pdf` VARCHAR(255) NOT NULL,
  `file_size` VARCHAR(255) DEFAULT NULL,
  `file_version` VARCHAR(255) DEFAULT NULL,
  `download_count` INT NOT NULL DEFAULT '0',
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_capacity_report` (2 records)
INSERT INTO `oc_capacity_report` (`report_id`, `file_pdf`, `file_size`, `file_version`, `download_count`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(3, '/storage/capacity/company59_ho_so_nang_luc_2024.pdf', '18 MB', 'v2024.2', 0, 3, 1, '2026-08-18 14:03:20', '2026-08-18 14:03:20'),
(4, '/storage/capacity/company59_chung_chi_iso_9001.pdf', '3.5 MB', 'v2025.1', 0, 4, 1, '2026-08-18 14:03:20', '2026-08-18 14:03:20');

-- --------------------------------------------------------
-- Table structure for `oc_capacity_report_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_capacity_report_description`;
CREATE TABLE `oc_capacity_report_description` (
  `report_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`report_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_capacity_report_description` (4 records)
INSERT INTO `oc_capacity_report_description` (`report_id`, `language_id`, `title`, `description`, `created_at`, `updated_at`) VALUES
(3, 1, 'Hồ Sơ Năng Lực Thi Công Quốc Phòng 2024 — Phiên Bản Chính Thức', 'Hồ sơ năng lực đầy đủ của Công ty 59 trong lĩnh vực thi công công trình quốc phòng năm 2024, bao gồm danh sách công trình, chứng chỉ năng lực và hệ thống quản lý chất lượng.', '2026-08-18 14:03:20', '2026-08-18 14:03:20'),
(3, 2, 'Company 59 Defense Construction Capability Profile 2024 — Official Edition', 'Full capability profile including project list, certifications, and quality management systems.', '2026-08-18 14:03:20', '2026-08-18 14:03:20'),
(4, 1, 'Chứng Chỉ ISO 9001:2015 & Chứng Nhận Năng Lực Xây Dựng Hạng 1', 'Bộ chứng chỉ ISO 9001:2015 hệ thống quản lý chất lượng và Chứng nhận năng lực hoạt động xây dựng hạng 1 của Bộ Xây Dựng cấp cho Công ty 59.', '2026-08-18 14:03:21', '2026-08-18 14:03:21'),
(4, 2, 'ISO 9001:2015 Certificate & Grade 1 Construction Capability Certificate', 'ISO 9001:2015 quality management system certificate and Grade 1 construction capability certificate from Ministry of Construction.', '2026-08-18 14:03:21', '2026-08-18 14:03:21');

-- --------------------------------------------------------
-- Table structure for `oc_capacity_report_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_capacity_report_translations`;
CREATE TABLE `oc_capacity_report_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `capacity_report_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_capacity_reports`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_capacity_reports`;
CREATE TABLE `oc_capacity_reports` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `media_id` INT NOT NULL,
  `file_version` VARCHAR(255) NOT NULL DEFAULT '2026.1',
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_category`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_category`;
CREATE TABLE `oc_category` (
  `category_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `parent_id` INT NOT NULL DEFAULT '0',
  `module_type` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_category` (12 records)
INSERT INTO `oc_category` (`category_id`, `parent_id`, `module_type`, `slug`, `image`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 0, 'congtrinhxaydung', 'dan-dung', NULL, 1, 1, '2026-08-20 11:26:48', '2026-08-20 11:26:48'),
(2, 0, 'congtrinhxaydung', 'ha-tang', NULL, 2, 1, '2026-08-20 11:26:48', '2026-08-20 11:26:48'),
(3, 0, 'congtrinhxaydung', 'quoc-phong', NULL, 3, 1, '2026-08-20 11:26:48', '2026-08-20 11:26:48'),
(4, 0, 'congtrinhxaydung', 'cong-nghiep', NULL, 4, 1, '2026-08-20 11:26:49', '2026-08-20 11:26:49'),
(5, 0, 'news', 'tin-cong-ty', NULL, 1, 1, '2026-08-20 11:26:49', '2026-08-20 11:26:49'),
(6, 0, 'news', 'tin-tuc-chuyen-doi-so-2026', NULL, 2, 1, '2026-08-20 11:26:49', '2026-08-20 11:26:49'),
(210, 0, 'news', 'tin-tuc-chuyen-doi-so-2026-1', NULL, 0, 0, '2026-08-21 08:39:48', '2026-08-21 08:39:48'),
(211, 0, 'news', 'tin-tuc-chuyen-doi-so-2026-2', NULL, 0, 0, '2026-08-21 09:02:47', '2026-08-21 09:02:47'),
(212, 0, 'news', 'tin-tuc-chuyen-doi-so-2026-3', NULL, 0, 0, '2026-08-21 09:07:00', '2026-08-21 09:07:00'),
(213, 0, 'news', 'tin-tuc-chuyen-doi-so-2026-4', NULL, 0, 0, '2026-08-21 09:18:24', '2026-08-21 09:18:24'),
(214, 0, 'news', 'tin-tuc-chuyen-doi-so-2026-5', NULL, 0, 0, '2026-08-21 09:49:54', '2026-08-21 09:49:54'),
(215, 0, 'news', 'tin-tuc-chuyen-doi-so-2026-6', NULL, 0, 0, '2026-08-21 10:12:29', '2026-08-21 10:12:29');

-- --------------------------------------------------------
-- Table structure for `oc_category_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_category_description`;
CREATE TABLE `oc_category_description` (
  `category_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `meta_keyword` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`category_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_category_description` (24 records)
INSERT INTO `oc_category_description` (`category_id`, `language_id`, `name`, `description`, `meta_title`, `meta_description`, `meta_keyword`, `created_at`, `updated_at`) VALUES
(1, 1, 'Công trình Dân dụng', NULL, NULL, NULL, NULL, '2026-08-20 11:26:48', '2026-08-21 08:22:35'),
(1, 2, 'Civil Works', NULL, NULL, NULL, NULL, '2026-08-20 11:26:48', '2026-08-21 08:22:35'),
(2, 1, 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, NULL, '2026-08-20 11:26:48', '2026-08-20 11:35:19'),
(2, 2, 'Infrastructure', NULL, NULL, NULL, NULL, '2026-08-20 11:26:48', '2026-08-20 11:35:19'),
(3, 1, 'Công trình Quốc phòng', NULL, NULL, NULL, NULL, '2026-08-20 11:26:48', '2026-08-21 08:22:46'),
(3, 2, 'MOD Works', NULL, NULL, NULL, NULL, '2026-08-20 11:26:49', '2026-08-21 08:22:46'),
(4, 1, 'Công trình Công nghiệp', NULL, NULL, NULL, NULL, '2026-08-20 11:26:49', '2026-08-21 08:22:59'),
(4, 2, 'Industrial Projects', NULL, NULL, NULL, NULL, '2026-08-20 11:26:49', '2026-08-21 08:22:59'),
(5, 1, 'Tin tức Công ty', NULL, NULL, NULL, NULL, '2026-08-20 11:26:49', '2026-08-20 11:26:49'),
(5, 2, 'Company News', NULL, NULL, NULL, NULL, '2026-08-20 11:26:49', '2026-08-20 11:26:49'),
(6, 1, 'Tin tức Chuyển đổi số & Hoạt động 2026', NULL, NULL, NULL, NULL, '2026-08-20 11:26:49', '2026-08-20 11:26:49'),
(6, 2, 'Digital Transformation News 2026', NULL, NULL, NULL, NULL, '2026-08-20 11:26:49', '2026-08-20 11:26:49'),
(210, 1, 'Tin tức chuyển đổi số 2026', NULL, NULL, NULL, NULL, '2026-08-21 08:39:48', '2026-08-21 08:39:48'),
(210, 2, 'Digital Transformation News 2026', NULL, NULL, NULL, NULL, '2026-08-21 08:39:48', '2026-08-21 08:39:48'),
(211, 1, 'Tin tức chuyển đổi số 2026', NULL, NULL, NULL, NULL, '2026-08-21 09:02:47', '2026-08-21 09:02:47'),
(211, 2, 'Digital Transformation News 2026', NULL, NULL, NULL, NULL, '2026-08-21 09:02:47', '2026-08-21 09:02:47'),
(212, 1, 'Tin tức chuyển đổi số 2026', NULL, NULL, NULL, NULL, '2026-08-21 09:07:00', '2026-08-21 09:07:00'),
(212, 2, 'Digital Transformation News 2026', NULL, NULL, NULL, NULL, '2026-08-21 09:07:00', '2026-08-21 09:07:00'),
(213, 1, 'Tin tức chuyển đổi số 2026', NULL, NULL, NULL, NULL, '2026-08-21 09:18:24', '2026-08-21 09:18:24'),
(213, 2, 'Digital Transformation News 2026', NULL, NULL, NULL, NULL, '2026-08-21 09:18:24', '2026-08-21 09:18:24'),
(214, 1, 'Tin tức chuyển đổi số 2026', NULL, NULL, NULL, NULL, '2026-08-21 09:49:54', '2026-08-21 09:49:54'),
(214, 2, 'Digital Transformation News 2026', NULL, NULL, NULL, NULL, '2026-08-21 09:49:54', '2026-08-21 09:49:54'),
(215, 1, 'Tin tức chuyển đổi số 2026', NULL, NULL, NULL, NULL, '2026-08-21 10:12:29', '2026-08-21 10:12:29'),
(215, 2, 'Digital Transformation News 2026', NULL, NULL, NULL, NULL, '2026-08-21 10:12:29', '2026-08-21 10:12:29');

-- --------------------------------------------------------
-- Table structure for `oc_company_profile_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_company_profile_translations`;
CREATE TABLE `oc_company_profile_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `company_profile_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `content` LONGTEXT NOT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_company_profiles`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_company_profiles`;
CREATE TABLE `oc_company_profiles` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `code` VARCHAR(255) NOT NULL,
  `featured_image_id` INT DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_congtrinhxaydung`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_congtrinhxaydung`;
CREATE TABLE `oc_congtrinhxaydung` (
  `congtrinhxaydung_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `category_id` INT NOT NULL DEFAULT '0',
  `image` VARCHAR(255) DEFAULT NULL,
  `image_og` VARCHAR(255) DEFAULT NULL,
  `investor` VARCHAR(255) DEFAULT NULL,
  `location` VARCHAR(255) DEFAULT NULL,
  `scale` VARCHAR(255) DEFAULT NULL,
  `execution_time` VARCHAR(255) DEFAULT NULL,
  `role` VARCHAR(255) DEFAULT NULL,
  `noibat` INT NOT NULL DEFAULT '0',
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `custom_fields` LONGTEXT DEFAULT NULL,
  `viewed` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`congtrinhxaydung_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_congtrinhxaydung` (19 records)
INSERT INTO `oc_congtrinhxaydung` (`congtrinhxaydung_id`, `category_id`, `image`, `image_og`, `investor`, `location`, `scale`, `execution_time`, `role`, `noibat`, `sort_order`, `status`, `custom_fields`, `viewed`, `created_at`, `updated_at`) VALUES
(1, 1, 'images/hero/hero_banner_defense_hq.jpg', NULL, 'Bộ Quốc Phòng', 'Ba Đình, Hà Nội', '45,000 m²', '18 Tháng', 'Tổng thầu EPC', 1, 1, 1, NULL, 47, '2026-08-20 11:26:50', '2026-08-21 10:12:41'),
(2, 1, 'images/hero/hero-civil-landmark.jpg', NULL, 'Công ty 59 - BQP', 'Cầu Giấy, Hà Nội', '35,000 m²', '16 Tháng', 'Chủ đầu tư & Thi công', 1, 2, 1, NULL, 0, '2026-08-20 11:26:51', '2026-08-20 11:26:51'),
(3, 1, 'images/hero/hero_banner_civil_landmark.jpg', NULL, 'Bệnh viện TW Quân đội 108', 'Hai Bà Trưng, Hà Nội', '32,000 m²', '20 Tháng', 'Tổng thầu thi công', 1, 3, 1, NULL, 0, '2026-08-20 11:26:51', '2026-08-20 11:26:51'),
(4, 1, 'images/hero/hero-defense-hq.jpg', NULL, 'Bộ Tư lệnh Quân khu 7', 'Quận Phú Nhuận, TP.HCM', '18,000 m²', '12 Tháng', 'Tổng thầu thi công', 0, 4, 1, NULL, 0, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(5, 2, 'images/hero/hero_banner_infrastructure.jpg', NULL, 'Tập đoàn VSIP', 'Bình Dương', '150 Hécta', '24 Tháng', 'Nhà thầu hạ tầng chính', 1, 5, 1, NULL, 0, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(6, 2, 'images/hero/hero-infrastructure.jpg', NULL, 'Bộ Tư lệnh Hải Quân', 'Cam Ranh, Khánh Hòa', 'Tàu 30,000 DWT', '22 Tháng', 'Tổng thầu EPC', 1, 6, 1, NULL, 0, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(7, 2, 'images/hero/hero_banner_infrastructure.jpg', NULL, 'Bộ Giao Thông Vận Tải', 'Đồng Nai', '36.5 Km', '18 Tháng', 'Nhà thầu thi công chính', 0, 7, 1, NULL, 0, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(8, 3, 'images/hero/hero_banner_defense_hq.jpg', NULL, 'Bộ Quốc Phòng', 'Quân Khu 2', '85 Hécta', '24 Tháng', 'Tổng thầu quân sự đặc biệt', 1, 8, 1, NULL, 0, '2026-08-20 11:26:54', '2026-08-20 11:26:54'),
(9, 3, 'images/hero/hero-defense-hq.jpg', NULL, 'Quân Chủng PK-KQ', 'Sơn Tây, Hà Nội', '28,000 m²', '14 Tháng', 'Tổng thầu xây lắp', 1, 9, 1, NULL, 0, '2026-08-20 11:26:55', '2026-08-20 11:26:55'),
(10, 3, 'images/hero/hero_banner_defense_hq.jpg', NULL, 'Bộ Tư Lệnh 86 - BQP', 'Tây Hồ, Hà Nội', '21,000 m²', '15 Tháng', 'Tổng thầu cấp đặc biệt', 1, 10, 1, NULL, 0, '2026-08-20 11:26:56', '2026-08-20 11:26:56'),
(11, 4, 'images/hero/hero_banner_esg_safety.jpg', NULL, 'Công ty CP Công Nghệ Cao', 'Yên Phong, Bắc Ninh', '55,000 m²', '12 Tháng', 'Tổng thầu thi công', 1, 11, 1, NULL, 0, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(12, 4, 'images/hero/hero_banner_esg_safety.jpg', NULL, 'Công ty TNHH MTV 59', 'Long Thành, Đồng Nai', '42,000 m²', '10 Tháng', 'Chủ đầu tư & Thi công', 1, 12, 1, NULL, 0, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(13, 4, 'images/hero/hero_banner_infrastructure.jpg', NULL, 'Tập đoàn Logistics Quốc Tế', 'Đình Vũ, Hải Phòng', '65,000 m²', '14 Tháng', 'Nhà thầu xây dựng chính', 0, 13, 1, NULL, 0, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(14, 1, 'images/hero/hero-civil-landmark.jpg', NULL, 'Quân Khu 5', 'Đà Nẵng', '28,000 m²', '18 Tháng', 'Tổng thầu thi công', 1, 14, 1, NULL, 0, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(15, 2, 'images/hero/hero_banner_infrastructure.jpg', NULL, 'Tổng Công Ty Tân Cảng', 'Bà Rịa - Vũng Tàu', '120 Hécta', '20 Tháng', 'Tổng thầu EPC', 1, 15, 1, NULL, 0, '2026-08-20 11:26:54', '2026-08-20 11:26:54'),
(16, 4, 'images/hero/hero_banner_esg_safety.jpg', NULL, 'Tổng Cục Công Nghiệp Quốc Phòng', 'Hải Phòng', '52,000 m²', '18 Tháng', 'Tổng thầu thi công', 0, 16, 1, NULL, 0, '2026-08-20 11:26:58', '2026-08-20 11:26:58'),
(17, 1, 'images/hero/hero_banner_civil_landmark.jpg', NULL, 'Học Viện Hậu Cần', 'Long Biên, Hà Nội', '38,000 m²', '16 Tháng', 'Tổng thầu xây dựng', 0, 17, 1, NULL, 0, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(18, 3, 'images/hero/hero_banner_defense_hq.jpg', NULL, 'Bộ Tư Lệnh Công Binh', 'Quân Khu 3', '12.5 Km ngầm', '28 Tháng', 'Đơn vị thi công ngầm đặc biệt', 1, 18, 1, NULL, 0, '2026-08-20 11:26:56', '2026-08-20 11:26:56'),
(19, 4, 'images/hero/hero_banner_esg_safety.jpg', NULL, 'Tập đoàn Nông nghiệp Công nghệ cao', 'Tiền Giang', '30,000 m²', '10 Tháng', 'Tổng thầu thi công', 0, 19, 1, NULL, 0, '2026-08-20 11:26:58', '2026-08-20 11:26:58');

-- --------------------------------------------------------
-- Table structure for `oc_congtrinhxaydung_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_congtrinhxaydung_description`;
CREATE TABLE `oc_congtrinhxaydung_description` (
  `congtrinhxaydung_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `intro` LONGTEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `meta_keyword` VARCHAR(255) DEFAULT NULL,
  `meta_title_og` VARCHAR(255) DEFAULT NULL,
  `meta_description_og` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`congtrinhxaydung_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_congtrinhxaydung_description` (38 records)
INSERT INTO `oc_congtrinhxaydung_description` (`congtrinhxaydung_id`, `language_id`, `name`, `intro`, `description`, `meta_title`, `meta_description`, `meta_keyword`, `meta_title_og`, `meta_description_og`, `created_at`, `updated_at`) VALUES
(1, 1, 'Cong Trinh Test Update 2026', 'Intro test cong trinh cap nhat', NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:50', '2026-08-21 10:12:11'),
(1, 2, 'Project Test Update 2026', 'English intro test', NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:51', '2026-08-21 10:12:11'),
(2, 1, 'Tổ Hợp Nhà Ở Quân Nhân Sĩ Quan Cấp Cao', 'Tổ hợp 12 tòa nhà cao tầng quy mô 35.000 m², phục vụ hơn 1.200 hộ sĩ quan quân đội với hạ tầng đồng bộ.', 'Tổ hợp 12 tòa nhà cao tầng quy mô 35.000 m², phục vụ hơn 1.200 hộ sĩ quan quân đội với hạ tầng đồng bộ.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:51', '2026-08-20 11:26:51'),
(2, 2, 'High-Ranking Military Officers Residential Complex', '12 high-rise residential towers serving over 1,200 military families with modern integrated amenities.', '12 high-rise residential towers serving over 1,200 military families with modern integrated amenities.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:51', '2026-08-20 11:26:51'),
(3, 1, 'Bệnh Viện Quân Y 108 - Khối Nhà Khám Mới', 'Xây dựng khối nhà khám bệnh và điều trị kỹ thuật cao, tiêu chuẩn y tế quốc tế và kết cấu chịu lực cấp đặc biệt.', 'Xây dựng khối nhà khám bệnh và điều trị kỹ thuật cao, tiêu chuẩn y tế quốc tế và kết cấu chịu lực cấp đặc biệt.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:51', '2026-08-20 11:26:51'),
(3, 2, '108 Military Central Hospital - High-Tech Wing', 'Construction of high-tech medical treatment center meeting international healthcare and structural standards.', 'Construction of high-tech medical treatment center meeting international healthcare and structural standards.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:51', '2026-08-20 11:26:51'),
(4, 1, 'Trung Tâm Văn Hóa Thể Thao Quân Khu 7', 'Cụm nhà thi đấu đa năng hiện đại, phục vụ các hoạt động thể thao & hội nghị lớn của toàn Quân khu.', 'Cụm nhà thi đấu đa năng hiện đại, phục vụ các hoạt động thể thao & hội nghị lớn của toàn Quân khu.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(4, 2, 'Military Region 7 Sports & Cultural Center', 'Modern multi-purpose arena and conference center serving military forces and public events in Southern Vietnam.', 'Modern multi-purpose arena and conference center serving military forces and public events in Southern Vietnam.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(14, 1, 'Bệnh Viện Quân Dân Y Đa Khoa Khu Vực Miền Trung', 'Khu khám chữa bệnh hiện đại kết hợp quân dân y kết hợp, quy mô 500 giường bệnh đạt tiêu chuẩn quốc tế.', 'Khu khám chữa bệnh hiện đại kết hợp quân dân y kết hợp, quy mô 500 giường bệnh đạt tiêu chuẩn quốc tế.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(14, 2, 'Central Region Military-Civilian Hospital', 'Modern hospital complex combining military and civilian healthcare with 500 beds.', 'Modern hospital complex combining military and civilian healthcare with 500 beds.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(17, 1, 'Học Viện Hậu Cần — Phân Viện Đào Tạo Sĩ Quan Quốc Tế', 'Giảng đường đa năng, khu ký túc xá sĩ quan quốc tế và tổ hợp mô phỏng huấn luyện quân sự hiện đại.', 'Giảng đường đa năng, khu ký túc xá sĩ quan quốc tế và tổ hợp mô phỏng huấn luyện quân sự hiện đại.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(17, 2, 'Logistics Academy - International Officers Training Wing', 'Multi-functional lecture halls, international officer dormitories, and simulation training facilities.', 'Multi-functional lecture halls, international officer dormitories, and simulation training facilities.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(5, 1, 'Cơ Sở Hạ Tầng KCN Việt Nam - Singapore', 'Thi công hệ thống giao thông, thoát nước, hạ tầng sinh thái tiêu chuẩn khu công nghiệp quốc tế VSIP.', 'Thi công hệ thống giao thông, thoát nước, hạ tầng sinh thái tiêu chuẩn khu công nghiệp quốc tế VSIP.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(5, 2, 'VSIP Industrial Park Strategic Infrastructure', 'Construction of comprehensive road network, drainage, and ecological infrastructure for VSIP.', 'Construction of comprehensive road network, drainage, and ecological infrastructure for VSIP.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(6, 1, 'Cầu Cảng Hậu Cần Quân Sự Vùng 4', 'Xây dựng bến cảng quân sự nước sâu tiếp nhận tàu trọng tải đến 30.000 DWT, đê chắn sóng và kho bãi hậu cần.', 'Xây dựng bến cảng quân sự nước sâu tiếp nhận tàu trọng tải đến 30.000 DWT, đê chắn sóng và kho bãi hậu cần.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(6, 2, 'Naval Region 4 Deep-Water Logistics Port', 'Deep-water naval logistics port accommodating vessels up to 30,000 DWT with breakwaters and warehouses.', 'Deep-water naval logistics port accommodating vessels up to 30,000 DWT with breakwaters and warehouses.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(7, 1, 'Tuyến Trục Giao Thông Kết Nối KCN Đông Nam', 'Dự án đại lộ huyết mạch kết nối cụm cảng nước sâu và mạng lưới khu công nghiệp kinh tế trọng điểm phía Nam.', 'Dự án đại lộ huyết mạch kết nối cụm cảng nước sâu và mạng lưới khu công nghiệp kinh tế trọng điểm phía Nam.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:54', '2026-08-20 11:26:54'),
(7, 2, 'Southeastern Industrial Expressway Highway', 'Arterial expressway connecting deep-water seaports with key southern economic industrial clusters.', 'Arterial expressway connecting deep-water seaports with key southern economic industrial clusters.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:54', '2026-08-20 11:26:54'),
(15, 1, 'Khu Công Nghiệp & Đô Thị Dịch Vụ Cảng Cái Mép', 'San nền hạ tầng kỹ thuật, đường nội bộ tải trọng nặng và trạm xử lý nước thải công nghiệp 10.000 m³/ngày.', 'San nền hạ tầng kỹ thuật, đường nội bộ tải trọng nặng và trạm xử lý nước thải công nghiệp 10.000 m³/ngày.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:54', '2026-08-20 11:26:54'),
(15, 2, 'Cai Mep Port Industrial & Service Urban Complex', 'Land leveling, heavy-duty industrial roads, and 10,000 m3/day wastewater treatment plant.', 'Land leveling, heavy-duty industrial roads, and 10,000 m3/day wastewater treatment plant.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:54', '2026-08-20 11:26:54'),
(8, 1, 'Sở Chỉ Huy Tác Chiến & Căn Cứ Chiến Lược', 'Cụm công trình quốc phòng cấp đặc biệt, hệ thống công sự ngầm kiên cố chịu lực cao và doanh trại đồng bộ.', 'Cụm công trình quốc phòng cấp đặc biệt, hệ thống công sự ngầm kiên cố chịu lực cao và doanh trại đồng bộ.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:55', '2026-08-20 11:26:55'),
(8, 2, 'Operational Command Headquarters & Strategic Base', 'Special-grade national defense complex with reinforced underground facilities and modern barracks.', 'Special-grade national defense complex with reinforced underground facilities and modern barracks.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:55', '2026-08-20 11:26:55'),
(9, 1, 'Kho Kỹ Thuật Tổng Hợp Bộ Tư Lệnh PK-KQ', 'Thi công kho vũ khí khí tài quân sự thông minh, hệ thống kiểm soát vi khí hậu và phòng chống cháy nổ tuyệt đối.', 'Thi công kho vũ khí khí tài quân sự thông minh, hệ thống kiểm soát vi khí hậu và phòng chống cháy nổ tuyệt đối.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:55', '2026-08-20 11:26:55'),
(9, 2, 'Air Defense & Air Force Technical Storage Base', 'Smart military equipment storage facility with advanced microclimate and explosion containment.', 'Smart military equipment storage facility with advanced microclimate and explosion containment.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:55', '2026-08-20 11:26:55'),
(10, 1, 'Trung Tâm Tác Chiến Không Gian Mạng (BTL 86)', 'Tòa nhà điều hành an ninh mạng quốc gia, tích hợp trung tâm dữ liệu Tier III và phòng điều hành tác chiến.', 'Tòa nhà điều hành an ninh mạng quốc gia, tích hợp trung tâm dữ liệu Tier III và phòng điều hành tác chiến.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:56', '2026-08-20 11:26:56'),
(10, 2, 'National Cyberspace Operations Command Center', 'National cybersecurity headquarters featuring Tier III data center and tactical operations center.', 'National cybersecurity headquarters featuring Tier III data center and tactical operations center.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:56', '2026-08-20 11:26:56'),
(18, 1, 'Hệ Thống Đường Hầm & Công Trình Ngầm Phòng Thủ Ven Biển', 'Công trình công sự hầm ngầm kiên cố, chịu được bom xuyên phá và tích hợp hệ thống hỗ trợ sự sống độc lập.', 'Công trình công sự hầm ngầm kiên cố, chịu được bom xuyên phá và tích hợp hệ thống hỗ trợ sự sống độc lập.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:56', '2026-08-20 11:26:56'),
(18, 2, 'Coastal Defense Tunnel & Underground Command Network', 'Reinforced underground tunnel network with penetration-resistant shelters and life-support systems.', 'Reinforced underground tunnel network with penetration-resistant shelters and life-support systems.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:56', '2026-08-20 11:26:56'),
(11, 1, 'Tổ Hợp Nhà Máy Lắp Ráp Thiết Bị Điện Tử', 'Xây dựng nhà xưởng quy mô lớn, khung thép tiền chế kiên cố, tiêu chuẩn phòng sạch Class 1000 và ESG xanh.', 'Xây dựng nhà xưởng quy mô lớn, khung thép tiền chế kiên cố, tiêu chuẩn phòng sạch Class 1000 và ESG xanh.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(11, 2, 'High-Tech Electronics Assembly Plant Complex', 'Large-scale industrial plant featuring heavy steel structures, Class 1000 cleanroom, and green ESG standards.', 'Large-scale industrial plant featuring heavy steel structures, Class 1000 cleanroom, and green ESG standards.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(12, 1, 'Trung Tâm Cơ Giới & Xưởng Kỹ Thuật 59', 'Cụm nhà xưởng dịch vụ kỹ thuật cơ giới thi công, trang bị cầu trục 50T & dây chuyền bảo dưỡng hiện đại.', 'Cụm nhà xưởng dịch vụ kỹ thuật cơ giới thi công, trang bị cầu trục 50T & dây chuyền bảo dưỡng hiện đại.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(12, 2, '59 Heavy Machinery & Technical Engineering Center', 'Heavy construction equipment service center equipped with 50-ton overhead cranes and maintenance lines.', 'Heavy construction equipment service center equipped with 50-ton overhead cranes and maintenance lines.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(13, 1, 'Kho Logistics Ngoại Quan Tiêu Chuẩn Quốc Tế', 'Hệ thống kho bãi tự động AS/RS, mặt sàn siêu phẳng chịu tải 10 tấn/m² phục vụ chuỗi cung ứng toàn cầu.', 'Hệ thống kho bãi tự động AS/RS, mặt sàn siêu phẳng chịu tải 10 tấn/m² phục vụ chuỗi cung ứng toàn cầu.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(13, 2, 'International Bonded Logistics Hub', 'Automated AS/RS storage system with 10 ton/m² super-flat flooring serving global supply chains.', 'Automated AS/RS storage system with 10 ton/m² super-flat flooring serving global supply chains.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(16, 1, 'Tổ Hợp Nhà Máy Cơ Khí Đóng Tàu & Sửa Chữa Hải Quân', 'Xây dựng ụ tàu cạn, phân xưởng gia công kết cấu kim loại nặng và hệ thống trạm khí nén trung tâm.', 'Xây dựng ụ tàu cạn, phân xưởng gia công kết cấu kim loại nặng và hệ thống trạm khí nén trung tâm.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:58', '2026-08-20 11:26:58'),
(16, 2, 'Naval Shipbuilding & Mechanical Repair Complex', 'Dry dock construction, heavy metal processing workshops, and central compressed air stations.', 'Dry dock construction, heavy metal processing workshops, and central compressed air stations.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:58', '2026-08-20 11:26:58'),
(19, 1, 'Cụm Nhà Xưởng Logistics & Kho Lạnh Nông Sản Công Nghệ Cao', 'Hệ thống kho lạnh đa nhiệt độ từ -25°C đến +15°C, trạm năng lượng mặt trời áp mái 2MW.', 'Hệ thống kho lạnh đa nhiệt độ từ -25°C đến +15°C, trạm năng lượng mặt trời áp mái 2MW.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:58', '2026-08-20 11:26:58'),
(19, 2, 'High-Tech Agri-Logistics & Cold Storage Hub', 'Multi-temperature cold storage from -25C to +15C with 2MW rooftop solar system.', 'Multi-temperature cold storage from -25C to +15C with 2MW rooftop solar system.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 11:26:58', '2026-08-20 11:26:58');

-- --------------------------------------------------------
-- Table structure for `oc_congtrinhxaydung_image`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_congtrinhxaydung_image`;
CREATE TABLE `oc_congtrinhxaydung_image` (
  `congtrinhxaydung_image_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `congtrinhxaydung_id` INT NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(255) DEFAULT NULL,
  `image_sort_order` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`congtrinhxaydung_image_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_congtrinhxaydung_image` (19 records)
INSERT INTO `oc_congtrinhxaydung_image` (`congtrinhxaydung_image_id`, `congtrinhxaydung_id`, `image`, `caption`, `image_sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'images/hero/hero_banner_defense_hq.jpg', NULL, 1, '2026-08-20 11:26:51', '2026-08-20 11:26:51'),
(2, 2, 'images/hero/hero-civil-landmark.jpg', NULL, 1, '2026-08-20 11:26:51', '2026-08-20 11:26:51'),
(3, 3, 'images/hero/hero_banner_civil_landmark.jpg', NULL, 1, '2026-08-20 11:26:51', '2026-08-20 11:26:51'),
(4, 4, 'images/hero/hero-defense-hq.jpg', NULL, 1, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(5, 14, 'images/hero/hero-civil-landmark.jpg', NULL, 1, '2026-08-20 11:26:52', '2026-08-20 11:26:52'),
(6, 17, 'images/hero/hero_banner_civil_landmark.jpg', NULL, 1, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(7, 5, 'images/hero/hero_banner_infrastructure.jpg', NULL, 1, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(8, 6, 'images/hero/hero-infrastructure.jpg', NULL, 1, '2026-08-20 11:26:53', '2026-08-20 11:26:53'),
(9, 7, 'images/hero/hero_banner_infrastructure.jpg', NULL, 1, '2026-08-20 11:26:54', '2026-08-20 11:26:54'),
(10, 15, 'images/hero/hero_banner_infrastructure.jpg', NULL, 1, '2026-08-20 11:26:54', '2026-08-20 11:26:54'),
(11, 8, 'images/hero/hero_banner_defense_hq.jpg', NULL, 1, '2026-08-20 11:26:55', '2026-08-20 11:26:55'),
(12, 9, 'images/hero/hero-defense-hq.jpg', NULL, 1, '2026-08-20 11:26:55', '2026-08-20 11:26:55'),
(13, 10, 'images/hero/hero_banner_defense_hq.jpg', NULL, 1, '2026-08-20 11:26:56', '2026-08-20 11:26:56'),
(14, 18, 'images/hero/hero_banner_defense_hq.jpg', NULL, 1, '2026-08-20 11:26:56', '2026-08-20 11:26:56'),
(15, 11, 'images/hero/hero_banner_esg_safety.jpg', NULL, 1, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(16, 12, 'images/hero/hero_banner_esg_safety.jpg', NULL, 1, '2026-08-20 11:26:57', '2026-08-20 11:26:57'),
(17, 13, 'images/hero/hero_banner_infrastructure.jpg', NULL, 1, '2026-08-20 11:26:58', '2026-08-20 11:26:58'),
(18, 16, 'images/hero/hero_banner_esg_safety.jpg', NULL, 1, '2026-08-20 11:26:58', '2026-08-20 11:26:58'),
(19, 19, 'images/hero/hero_banner_esg_safety.jpg', NULL, 1, '2026-08-20 11:26:58', '2026-08-20 11:26:58');

-- --------------------------------------------------------
-- Table structure for `oc_congtythanhvien`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_congtythanhvien`;
CREATE TABLE `oc_congtythanhvien` (
  `congtythanhvien_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `logo` VARCHAR(255) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `image_og` VARCHAR(255) DEFAULT NULL,
  `region` VARCHAR(255) NOT NULL DEFAULT 'mien-bac',
  `phone` VARCHAR(255) DEFAULT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `website` VARCHAR(255) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `established_year` INT DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`congtythanhvien_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_congtythanhvien` (6 records)
INSERT INTO `oc_congtythanhvien` (`congtythanhvien_id`, `logo`, `image`, `image_og`, `region`, `phone`, `email`, `website`, `address`, `established_year`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'images/logo-vi.png', 'images/hero/hero-defense-hq.jpg', NULL, 'mien-bac', '(024) 3845 5959', 'hanoi@company59.vn', 'https://company59.vn', 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội', 1977, 1, 1, '2026-08-20 11:54:00', '2026-08-20 11:54:00'),
(2, 'images/logo-vi.png', 'images/hero/hero_banner_infrastructure.jpg', NULL, 'mien-nam', '(028) 3822 5959', 'hcm@company59.vn', 'https://company59.vn', 'Số 15, Đường Điện Biên Phủ, Quận 1, TP. Hồ Chí Minh', 1998, 2, 1, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(3, 'images/logo-vi.png', 'images/hero/hero-civil-landmark.jpg', NULL, 'mien-bac', '(024) 3845 5961', 'xn1@company59.vn', 'https://company59.vn', 'Số 59, Đường Lý Nam Đế, Hà Nội', 2005, 3, 1, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(4, 'images/logo-vi.png', 'images/hero/hero_banner_esg_safety.jpg', NULL, 'mien-bac', '(024) 3845 5962', 'cogioi@company59.vn', 'https://company59.vn', 'Cụm Công nghiệp Từ Liêm, Hà Nội', 2008, 4, 1, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(5, 'images/hero/hero-defense-hq.jpg', 'images/hero/hero-civil-landmark.jpg', NULL, 'mien-trung', '0236.3.888.777', 'congty59.danang@bqp.vn', 'https://company59.vn', 'Số 45 đường Hoàng Diệu, Hải Châu, Đà Nẵng', 1998, 5, 1, '2026-08-18 14:03:20', '2026-08-20 09:01:53'),
(6, 'images/hero/hero-infrastructure.jpg', 'images/hero/hero-defense-hq.jpg', NULL, 'mien-nam', '0283.8.555.666', 'congty59.hcm@bqp.vn', 'https://company59.vn', 'Số 12 Hoàng Hoa Thám, Bình Thạnh, Hồ Chí Minh', 2002, 6, 1, '2026-08-18 14:03:20', '2026-08-20 09:01:53');

-- --------------------------------------------------------
-- Table structure for `oc_congtythanhvien_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_congtythanhvien_description`;
CREATE TABLE `oc_congtythanhvien_description` (
  `congtythanhvien_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `short_intro` LONGTEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `key_projects` LONGTEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`congtythanhvien_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_congtythanhvien_description` (12 records)
INSERT INTO `oc_congtythanhvien_description` (`congtythanhvien_id`, `language_id`, `name`, `short_intro`, `description`, `key_projects`, `meta_title`, `meta_description`, `created_at`, `updated_at`) VALUES
(5, 1, 'Xí Nghiệp 59 Miền Trung', 'Đơn vị thành viên chuyên trách thi công công trình Quốc phòng khu vực Miền Trung, phụ trách các tỉnh từ Quảng Trị đến Bình Định.', 'Xí nghiệp 59 Miền Trung được thành lập năm 1998, là đơn vị thành viên chiến lược của Công ty 59 tại khu vực miền Trung. Chuyên thi công các công trình quân sự, dân dụng và hạ tầng kỹ thuật với hơn 350 cán bộ, công nhân lành nghề.', NULL, NULL, NULL, '2026-08-18 14:03:20', '2026-08-18 14:03:20'),
(5, 2, 'Enterprise 59 Central Vietnam', 'Member enterprise specializing in national defense construction projects in Central Vietnam, covering provinces from Quang Tri to Binh Dinh.', 'Member enterprise specializing in national defense construction projects in Central Vietnam, covering provinces from Quang Tri to Binh Dinh.', NULL, NULL, NULL, '2026-08-18 14:03:20', '2026-08-18 14:03:20'),
(6, 1, 'Xí Nghiệp 59 Miền Nam', 'Đơn vị thành viên phụ trách thi công các công trình Quốc phòng và dân sự khu vực phía Nam từ Bình Thuận đến Cà Mau.', 'Xí nghiệp 59 Miền Nam thành lập năm 2002 tại TP. Hồ Chí Minh, chuyên thực hiện các công trình xây dựng quân sự, hạ tầng kỹ thuật và khu đô thị quân đội tại các tỉnh thành phía Nam. Với hơn 280 cán bộ, kỹ sư và công nhân có kinh nghiệm, đơn vị đã hoàn thành hàng chục công trình lớn.', NULL, NULL, NULL, '2026-08-18 14:03:20', '2026-08-18 14:03:20'),
(6, 2, 'Enterprise 59 Southern Vietnam', 'Member enterprise responsible for national defense and civil construction projects in Southern Vietnam from Binh Thuan to Ca Mau.', 'Member enterprise responsible for national defense and civil construction projects in Southern Vietnam from Binh Thuan to Ca Mau.', NULL, NULL, NULL, '2026-08-18 14:03:20', '2026-08-18 14:03:20'),
(1, 1, 'Chi Nhánh Hà Nội (Trụ Sở Chính)', 'Trụ sở chính quản lý và điều hành các dự án trọng điểm khu vực phía Bắc và Thủ đô Hà Nội.', 'Trụ sở chính quản lý và điều hành các dự án trọng điểm khu vực phía Bắc và Thủ đô Hà Nội.', NULL, NULL, NULL, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(1, 2, 'Hanoi Branch (Headquarters)', 'Headquarters managing key projects in Northern Vietnam and Hanoi capital.', 'Headquarters managing key projects in Northern Vietnam and Hanoi capital.', NULL, NULL, NULL, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(2, 1, 'Chi Nhánh TP. Hồ Chí Minh', 'Phụ trách các công trình quốc phòng, hạ tầng và bất động sản khu vực Nam Bộ và Tây Nguyên.', 'Phụ trách các công trình quốc phòng, hạ tầng và bất động sản khu vực Nam Bộ và Tây Nguyên.', NULL, NULL, NULL, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(2, 2, 'Ho Chi Minh City Branch', 'In charge of defense works, infrastructure and investments in Southern Vietnam.', 'In charge of defense works, infrastructure and investments in Southern Vietnam.', NULL, NULL, NULL, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(3, 1, 'Xí Nghiệp Xây Dựng 1, 2, 3', 'Đội ngũ kỹ sư, công nhân lành nghề giàu kinh nghiệm chuyên thi công các công trình đặc chủng.', 'Đội ngũ kỹ sư, công nhân lành nghề giàu kinh nghiệm chuyên thi công các công trình đặc chủng.', NULL, NULL, NULL, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(3, 2, 'Construction Enterprise 1, 2, 3', 'Engineers and skilled workers specializing in special construction works.', 'Engineers and skilled workers specializing in special construction works.', NULL, NULL, NULL, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(4, 1, 'Xí Nghiệp Cơ Giới & Thiết Bị 59', 'Quản lý hệ thống máy móc, xe máy chuyên dùng hiện đại đáp ứng thi công quy mô lớn.', 'Quản lý hệ thống máy móc, xe máy chuyên dùng hiện đại đáp ứng thi công quy mô lớn.', NULL, NULL, NULL, '2026-08-20 11:54:01', '2026-08-20 11:54:01'),
(4, 2, 'Machinery & Equipment Enterprise 59', 'Managing heavy machinery fleet for large-scale construction.', 'Managing heavy machinery fleet for large-scale construction.', NULL, NULL, NULL, '2026-08-20 11:54:01', '2026-08-20 11:54:01');

-- --------------------------------------------------------
-- Table structure for `oc_contact`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_contact`;
CREATE TABLE `oc_contact` (
  `contact_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `fullname` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) DEFAULT NULL,
  `subject` VARCHAR(255) DEFAULT NULL,
  `message` LONGTEXT DEFAULT NULL,
  `ip_address` VARCHAR(255) DEFAULT NULL,
  `status` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`contact_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_contact` (6 records)

-- --------------------------------------------------------
-- Table structure for `oc_contact_enquiries`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_contact_enquiries`;
CREATE TABLE `oc_contact_enquiries` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `fullname` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) DEFAULT NULL,
  `subject` VARCHAR(255) NOT NULL DEFAULT 'Liên hệ từ website',
  `message` LONGTEXT NOT NULL,
  `ip_address` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'unread',
  `admin_notes` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_contact_enquiries` (4683 records)

-- --------------------------------------------------------
-- Table structure for `oc_contact_location_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_contact_location_translations`;
CREATE TABLE `oc_contact_location_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `location_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_contact_location_translations` (2 records)
INSERT INTO `oc_contact_location_translations` (`id`, `location_id`, `locale`, `name`, `address`, `created_at`, `updated_at`) VALUES
(1, 1, 'vi', 'Trụ sở chính Tổng Công ty 59', 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội', '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(2, 1, 'en', 'Company 59 Headquarters', 'No. 59 Ly Nam De Street, Cua Dong Ward, Hoan Kiem District, Hanoi', '2026-08-14 17:28:35', '2026-08-14 17:28:35');

-- --------------------------------------------------------
-- Table structure for `oc_contact_locations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_contact_locations`;
CREATE TABLE `oc_contact_locations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `is_headquarters` INT NOT NULL DEFAULT '0',
  `phone` VARCHAR(255) NOT NULL,
  `fax` VARCHAR(255) DEFAULT NULL,
  `email` VARCHAR(255) NOT NULL,
  `map_iframe_url` LONGTEXT DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_contact_locations` (1 records)
INSERT INTO `oc_contact_locations` (`id`, `is_headquarters`, `phone`, `fax`, `email`, `map_iframe_url`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, '(024) 3845 5959', '(024) 3845 5960', 'info@company59.vn', NULL, 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35');

-- --------------------------------------------------------
-- Table structure for `oc_copyright`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_copyright`;
CREATE TABLE `oc_copyright` (
  `copyright_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`copyright_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_copyright` (1 records)
INSERT INTO `oc_copyright` (`copyright_id`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(56, 0, 1, '2026-08-21 10:12:18', '2026-08-21 10:12:18');

-- --------------------------------------------------------
-- Table structure for `oc_copyright_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_copyright_description`;
CREATE TABLE `oc_copyright_description` (
  `copyright_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`copyright_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_copyright_description` (2 records)
INSERT INTO `oc_copyright_description` (`copyright_id`, `language_id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(56, 1, 'BẢN QUYỀN CÔNG TY 59', 'Mô tả bản quyền tiếng Việt.', '2026-08-21 10:12:18', '2026-08-21 10:12:18'),
(56, 2, 'COPYRIGHT COMPANY 59', 'Copyright description in English.', '2026-08-21 10:12:18', '2026-08-21 10:12:18');

-- --------------------------------------------------------
-- Table structure for `oc_duandautu`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_duandautu`;
CREATE TABLE `oc_duandautu` (
  `duandautu_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `category_id` INT NOT NULL DEFAULT '0',
  `image` VARCHAR(255) DEFAULT NULL,
  `image_og` VARCHAR(255) DEFAULT NULL,
  `total_capital` VARCHAR(255) DEFAULT NULL,
  `location` VARCHAR(255) DEFAULT NULL,
  `land_area` VARCHAR(255) DEFAULT NULL,
  `project_status` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `custom_fields` LONGTEXT DEFAULT NULL,
  `viewed` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`duandautu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_duandautu` (13 records)
INSERT INTO `oc_duandautu` (`duandautu_id`, `category_id`, `image`, `image_og`, `total_capital`, `location`, `land_area`, `project_status`, `sort_order`, `status`, `custom_fields`, `viewed`, `created_at`, `updated_at`) VALUES
(1, 0, 'images/hero/hero_banner_civil_landmark.jpg', NULL, '1,850 Tỷ VNĐ', 'Hoài Đức, Hà Nội', '25.6 Hécta', 'Đang triển khai thi công', 1, 1, NULL, 54, '2026-08-19 15:32:47', '2026-08-21 10:12:43'),
(2, 0, 'images/hero/hero-civil-landmark.jpg', NULL, '1,200 Tỷ VNĐ', 'Ba Đình, Hà Nội', '1.8 Hécta', 'Hoàn thiện quy hoạch 1/500', 2, 1, NULL, 0, '2026-08-19 15:32:47', '2026-08-19 15:32:47'),
(3, 0, 'images/hero/hero-civil-landmark.jpg', NULL, '850 tỷ đồng', 'Bắc Ninh', '45 ha', 'Đang triển khai', 3, 1, NULL, 0, '2026-08-19 15:32:48', '2026-08-20 09:01:51'),
(4, 0, 'images/hero/hero-defense-hq.jpg', NULL, '1.200 tỷ đồng', 'Đà Nẵng', '62 ha', 'Đang nghiên cứu', 4, 1, NULL, 0, '2026-08-19 15:32:48', '2026-08-20 09:01:52'),
(5, 0, 'images/hero/hero-infrastructure.jpg', NULL, '320 tỷ đồng', 'Hưng Yên', '18 ha', 'Hoàn thành', 5, 1, NULL, 0, '2026-08-19 15:32:49', '2026-08-20 09:01:52'),
(6, 0, 'images/hero/hero-defense-hq.jpg', NULL, '2.450 tỷ đồng', 'Hoài Đức, Hà Nội', '38.5 ha', 'Đang thi công giải phóng mặt bằng', 6, 1, NULL, 0, '2026-08-19 15:32:49', '2026-08-20 09:01:52'),
(7, 0, 'images/hero/hero-infrastructure.jpg', NULL, '1.680 tỷ đồng', 'Nha Trang, Khánh Hòa', '52 ha', 'Quy hoạch chi tiết 1/500', 7, 1, NULL, 0, '2026-08-20 08:52:30', '2026-08-20 09:01:53'),
(45, 0, 'pictures/test-inv.jpg', NULL, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, NULL, 0, '2026-08-21 08:39:47', '2026-08-21 08:39:47'),
(47, 0, 'pictures/test-inv.jpg', NULL, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, NULL, 0, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(49, 0, 'pictures/test-inv.jpg', NULL, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, NULL, 0, '2026-08-21 09:06:59', '2026-08-21 09:06:59'),
(51, 0, 'pictures/test-inv.jpg', NULL, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, NULL, 0, '2026-08-21 09:18:23', '2026-08-21 09:18:23'),
(53, 0, 'pictures/test-inv.jpg', NULL, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, NULL, 0, '2026-08-21 09:49:53', '2026-08-21 09:49:53'),
(55, 0, 'pictures/test-inv.jpg', NULL, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, NULL, 0, '2026-08-21 10:12:28', '2026-08-21 10:12:28');

-- --------------------------------------------------------
-- Table structure for `oc_duandautu_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_duandautu_description`;
CREATE TABLE `oc_duandautu_description` (
  `duandautu_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `intro` LONGTEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `meta_keyword` VARCHAR(255) DEFAULT NULL,
  `meta_title_og` VARCHAR(255) DEFAULT NULL,
  `meta_description_og` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`duandautu_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_duandautu_description` (26 records)
INSERT INTO `oc_duandautu_description` (`duandautu_id`, `language_id`, `name`, `intro`, `description`, `meta_title`, `meta_description`, `meta_keyword`, `meta_title_og`, `meta_description_og`, `created_at`, `updated_at`) VALUES
(1, 1, 'Khu Đô Thị Sinh Thái Quân Nhân & Dịch Vụ 59', 'Dự án quy hoạch quần thể đô thị hiện đại kết hợp không gian xanh sinh thái, trung tâm thương mại và hạ tầng tiện ích đồng bộ.', 'Dự án quy hoạch quần thể đô thị hiện đại kết hợp không gian xanh sinh thái, trung tâm thương mại và hạ tầng tiện ích đồng bộ.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:47', '2026-08-19 15:32:47'),
(1, 2, 'Company 59 Eco-Urban & Commercial Development', 'Modern urban master-planned development combining ecological parks, commercial complexes, and integrated smart utility systems.', 'Modern urban master-planned development combining ecological parks, commercial complexes, and integrated smart utility systems.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:47', '2026-08-19 15:32:47'),
(2, 1, 'Tòa Nhà Văn Phòng & Dịch Vụ 59 Tower', 'Tổ hợp tháp văn phòng hạng A và trung tâm dịch vụ thương mại tọa lạc tại vị trí đắc địa trung tâm Thủ đô Hà Nội.', 'Tổ hợp tháp văn phòng hạng A và trung tâm dịch vụ thương mại tọa lạc tại vị trí đắc địa trung tâm Thủ đô Hà Nội.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:47', '2026-08-19 15:32:47'),
(2, 2, '59 Tower Office & Commercial Complex', 'Grade-A office tower and commercial service complex situated in a prime central business district location of Hanoi.', 'Grade-A office tower and commercial service complex situated in a prime central business district location of Hanoi.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:47', '2026-08-19 15:32:47'),
(3, 1, 'Cụm Công Nghiệp & Logistics Xanh 59 - Bắc Ninh', 'Đầu tư xây dựng hạ tầng kỹ thuật cụm công nghiệp sinh thái, trạm điện mặt trời mái nhà và thu hút các đối tác công nghệ cao.', 'Đầu tư xây dựng hạ tầng kỹ thuật cụm công nghiệp sinh thái, trạm điện mặt trời mái nhà và thu hút các đối tác công nghệ cao.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:48', '2026-08-19 15:32:48'),
(3, 2, '59 Green Industrial & Logistics Hub - Bac Ninh', 'Ecological industrial cluster infrastructure investment featuring rooftop solar arrays and attracting global high-tech manufacturers.', 'Ecological industrial cluster infrastructure investment featuring rooftop solar arrays and attracting global high-tech manufacturers.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:48', '2026-08-19 15:32:48'),
(4, 1, 'Khu Chung Cư Cán Bộ Chiến Sĩ Quân Khu 5', 'Dự án nhà ở chính sách phục vụ cán bộ chiến sĩ lực lượng vũ trang Quân khu 5 với chất lượng xây dựng kiên cố và khuôn viên công viên.', 'Dự án nhà ở chính sách phục vụ cán bộ chiến sĩ lực lượng vũ trang Quân khu 5 với chất lượng xây dựng kiên cố và khuôn viên công viên.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:48', '2026-08-19 15:32:48'),
(4, 2, 'Military Region 5 Officer Housing Community', 'Policy housing project for armed forces personnel of Military Region 5 with durable construction and public green parks.', 'Policy housing project for armed forces personnel of Military Region 5 with durable construction and public green parks.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:48', '2026-08-19 15:32:48'),
(5, 1, 'Khu Nghỉ Dưỡng & Điều Dưỡng Sinh Thái Quân Đội 59', 'Quần thể điều dưỡng và nghỉ dưỡng ven biển cao cấp phục vụ phục hồi chức năng, du lịch sinh thái và hội nghị quốc phòng quốc tế.', 'Quần thể điều dưỡng và nghỉ dưỡng ven biển cao cấp phục vụ phục hồi chức năng, du lịch sinh thái và hội nghị quốc phòng quốc tế.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:49', '2026-08-19 15:32:49'),
(5, 2, '59 Cam Ranh Coastal Military Convalescent Resort', 'Premium coastal convalescent and eco-resort complex for healthcare rehabilitation, defense retreats, and international seminars.', 'Premium coastal convalescent and eco-resort complex for healthcare rehabilitation, defense retreats, and international seminars.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:49', '2026-08-19 15:32:49'),
(6, 1, 'Cụm Cảng Cạn ICD & Trung Tâm Tiếp Vận Phía Nam', 'Đầu tư phát triển trung tâm logistics hậu cần liên vùng, bãi container và dịch vụ kho ngoại quan hiện đại kết nối cảng Cái Mép.', 'Đầu tư phát triển trung tâm logistics hậu cần liên vùng, bãi container và dịch vụ kho ngoại quan hiện đại kết nối cảng Cái Mép.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:49', '2026-08-19 15:32:49'),
(6, 2, 'Southern Inland Container Depot (ICD) Logistics Port', 'Inter-regional logistics hub development with container yards and bonded warehouses connecting Cai Mep deep-water port.', 'Inter-regional logistics hub development with container yards and bonded warehouses connecting Cai Mep deep-water port.', NULL, NULL, NULL, NULL, NULL, '2026-08-19 15:32:49', '2026-08-19 15:32:49'),
(7, 1, 'Khu Nghỉ Dưỡng & Điều Dưỡng Quân Nhân Biển Nha Trang', 'Dự án trung tâm điều dưỡng phục hồi chức năng và du lịch sinh thái biển phục vụ lực lượng vũ trang toàn quân.', 'Tổ hợp nghỉ dưỡng 52 ha nằm trên bờ biển tuyệt đẹp vịnh Nha Trang. Dự án gồm khu điều dưỡng 400 phòng tiêu chuẩn 5 sao, trung tâm y học biển và khu thể thao dưới nước phục vụ cán bộ chiến sĩ.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:30', '2026-08-20 08:52:30'),
(7, 2, 'Nha Trang Military Convalescence & Coastal Resort', '52-hectare rehabilitation and coastal ecological resort serving military personnel nationwide.', '52-hectare rehabilitation and coastal ecological resort serving military personnel nationwide.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:30', '2026-08-20 08:52:30'),
(45, 1, 'Dự án đầu tư thử nghiệm 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 08:39:47', '2026-08-21 08:39:47'),
(45, 2, 'Test Investment Project 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 08:39:47', '2026-08-21 08:39:47'),
(47, 1, 'Dự án đầu tư thử nghiệm 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(47, 2, 'Test Investment Project 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(49, 1, 'Dự án đầu tư thử nghiệm 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:06:59', '2026-08-21 09:06:59'),
(49, 2, 'Test Investment Project 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:06:59', '2026-08-21 09:06:59'),
(51, 1, 'Dự án đầu tư thử nghiệm 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:18:23', '2026-08-21 09:18:23'),
(51, 2, 'Test Investment Project 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:18:23', '2026-08-21 09:18:23'),
(53, 1, 'Dự án đầu tư thử nghiệm 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:49:53', '2026-08-21 09:49:53'),
(53, 2, 'Test Investment Project 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:49:53', '2026-08-21 09:49:53'),
(55, 1, 'Dự án đầu tư thử nghiệm 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 10:12:28', '2026-08-21 10:12:28'),
(55, 2, 'Test Investment Project 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 10:12:28', '2026-08-21 10:12:28');

-- --------------------------------------------------------
-- Table structure for `oc_duandautu_image`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_duandautu_image`;
CREATE TABLE `oc_duandautu_image` (
  `duandautu_image_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `duandautu_id` INT NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `image_sort_order` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`duandautu_image_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_duandautu_image` (12 records)
INSERT INTO `oc_duandautu_image` (`duandautu_image_id`, `duandautu_id`, `image`, `image_sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'images/hero/hero_banner_civil_landmark.jpg', 1, '2026-08-19 15:32:47', '2026-08-19 15:32:47'),
(2, 2, 'images/hero/hero-civil-landmark.jpg', 1, '2026-08-19 15:32:48', '2026-08-19 15:32:48'),
(3, 3, 'images/hero/hero-civil-landmark.jpg', 1, '2026-08-19 15:32:48', '2026-08-20 09:01:52'),
(4, 4, 'images/hero/hero-defense-hq.jpg', 1, '2026-08-19 15:32:49', '2026-08-20 09:01:52'),
(5, 5, 'images/hero/hero-infrastructure.jpg', 1, '2026-08-19 15:32:49', '2026-08-20 09:01:52'),
(6, 6, 'images/hero/hero-defense-hq.jpg', 1, '2026-08-19 15:32:50', '2026-08-20 09:01:52'),
(7, 3, 'images/hero/hero-infrastructure.jpg', 2, '2026-08-20 08:52:28', '2026-08-20 09:01:52'),
(8, 4, 'images/hero/hero-infrastructure.jpg', 2, '2026-08-20 08:52:29', '2026-08-20 09:01:52'),
(9, 5, 'images/hero/hero-infrastructure.jpg', 2, '2026-08-20 08:52:29', '2026-08-20 09:01:52'),
(10, 6, 'images/hero/hero-infrastructure.jpg', 2, '2026-08-20 08:52:30', '2026-08-20 09:01:52'),
(11, 7, 'images/hero/hero-infrastructure.jpg', 1, '2026-08-20 08:52:30', '2026-08-20 09:01:53'),
(12, 7, 'images/hero/hero-infrastructure.jpg', 2, '2026-08-20 08:52:30', '2026-08-20 09:01:53');

-- --------------------------------------------------------
-- Table structure for `oc_equipment`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_equipment`;
CREATE TABLE `oc_equipment` (
  `equipment_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `image` VARCHAR(255) DEFAULT NULL,
  `category` VARCHAR(255) DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT '1',
  `origin` VARCHAR(255) DEFAULT NULL,
  `operational_status` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`equipment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_equipment` (8 records)
INSERT INTO `oc_equipment` (`equipment_id`, `image`, `category`, `quantity`, `origin`, `operational_status`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'images/hero/hero_banner_infrastructure.jpg', 'Xe máy thi công đất', 12, 'Nhật Bản (Komatsu)', 'Hoạt động tốt 100%', 1, 1, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(2, 'images/hero/hero-civil-landmark.jpg', 'Thiết bị nâng hạ & Cần cẩu', 6, 'CHLB Đức (Liebherr)', 'Kiểm định 100% an toàn', 2, 1, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(3, 'images/hero/hero-defense-hq.jpg', 'Thiết bị nâng hạ & Cần cẩu', 8, 'Pháp (Manitowoc Potain)', 'Hoạt động tốt 100%', 3, 1, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(4, 'images/hero/hero_banner_defense_hq.jpg', 'Thiết bị thi công nền móng', 5, 'CHLB Đức (Bauer)', 'Sẵn sàng thi công 24/7', 4, 1, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(5, 'images/hero/hero_banner_esg_safety.jpg', 'Trạm trộn & Bê tông', 4, 'CHLB Đức (Stetter)', 'Đạt chuẩn kiểm định BQP', 5, 1, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(6, 'images/hero/hero-infrastructure.jpg', 'Trạm trộn & Bê tông', 8, 'CHLB Đức (Putzmeister)', 'Hoạt động tốt 100%', 6, 1, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(7, 'images/hero/hero_banner_infrastructure.jpg', 'Xe máy thi công đất', 10, 'Hoa Kỳ (Caterpillar)', 'Hoạt động tốt 100%', 7, 1, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(8, 'images/hero/hero_banner_civil_landmark.jpg', 'Thiết bị thi công nền móng', 4, 'Nhật Bản - Sunward', 'Kiểm định 100% an toàn', 8, 1, '2026-08-20 10:37:35', '2026-08-20 10:37:35');

-- --------------------------------------------------------
-- Table structure for `oc_equipment_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_equipment_description`;
CREATE TABLE `oc_equipment_description` (
  `equipment_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `specs` LONGTEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`equipment_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_equipment_description` (16 records)
INSERT INTO `oc_equipment_description` (`equipment_id`, `language_id`, `name`, `specs`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Máy xúc đào bánh xích Komatsu PC450-8', 'Dung tích gầu 2.1 m³, công suất 257 kW, trọng lượng vận hành 45 tấn.', NULL, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(1, 2, 'Komatsu Crawler Excavator PC450-8', 'Bucket capacity 2.1 m³, output 257 kW, operating weight 45 tons.', NULL, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(2, 1, 'Cần trục bánh lốp Liebherr LTM 1120', 'Sức nâng tối đa 120 tấn, chiều cao nâng tối đa 66m, động cơ 370 kW.', NULL, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(2, 2, 'Liebherr Mobile Crane LTM 1120', 'Max capacity 120 tons, max boom height 66m, engine 370 kW.', NULL, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(3, 1, 'Cần cẩu tháp Potain MCT 385 L16', 'Tải trọng nâng đầu cần 3.2 tấn tại 75m, sức nâng tối đa 16 tấn, chiều cao tự đứng 65m.', NULL, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(3, 2, 'Potain Tower Crane MCT 385 L16', 'Tip load 3.2 tons at 75m, max capacity 16 tons, freestanding height 65m.', NULL, '2026-08-20 10:37:33', '2026-08-20 10:37:33'),
(4, 1, 'Máy khoan cọc nhồi Bauer BG 28', 'Đường kính khoan tối đa 2500 mm, chiều sâu khoan tối đa 68m, lực mô-men xoắn 277 kNm.', NULL, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(4, 2, 'Bauer Drilling Rig BG 28', 'Max drilling diameter 2500mm, depth 68m, torque 277 kNm.', NULL, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(5, 1, 'Trạm trộn bê tông tươi tự động Schwing Stetter 120m³/h', 'Công suất 120 m³/h, điều khiển tự động hóa PLC Siemens, 4 silo xi măng dung tích 150 tấn.', NULL, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(5, 2, 'Schwing Stetter Concrete Batching Plant 120m³/h', 'Capacity 120 m³/h, Siemens PLC automation, 4x 150-ton cement silos.', NULL, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(6, 1, 'Xe bơm bê tông cần Putzmeister BSF 47-5', 'Chiều cao với cần 47m, 5 đoạn cần linh hoạt, công suất bơm 160 m³/h.', NULL, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(6, 2, 'Putzmeister Truck-Mounted Concrete Pump BSF 47-5', 'Reach height 47m, 5-arm boom, output 160 m³/h.', NULL, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(7, 1, 'Máy ủi bánh xích Caterpillar D8R', 'Công suất 240 kW (322 HP), dung tích lưỡi ủi 8.7 m³, trọng lượng vận hành 38 tấn.', NULL, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(7, 2, 'Caterpillar Crawler Dozer D8R', 'Output 240 kW (322 HP), blade capacity 8.7 m³, operating weight 38 tons.', NULL, '2026-08-20 10:37:34', '2026-08-20 10:37:34'),
(8, 1, 'Máy ép cọc thủy lực Robot Sunward ZYJ 680', 'Lực ép tối đa 680 tấn, tốc độ ép cọc 2.8 - 8.5 m/phút, kích thước cọc vuông đến 600mm.', NULL, '2026-08-20 10:37:35', '2026-08-20 10:37:35'),
(8, 2, 'Sunward Hydraulic Static Pile Driver ZYJ 680', 'Max piling force 680 tons, piling speed 2.8 - 8.5 m/min, square pile size up to 600mm.', NULL, '2026-08-20 10:37:35', '2026-08-20 10:37:35');

-- --------------------------------------------------------
-- Table structure for `oc_equipment_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_equipment_translations`;
CREATE TABLE `oc_equipment_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `equipment_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `specs` LONGTEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_equipments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_equipments`;
CREATE TABLE `oc_equipments` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `category` VARCHAR(255) NOT NULL,
  `media_id` INT DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT '1',
  `origin` VARCHAR(255) DEFAULT NULL,
  `operational_status` VARCHAR(255) NOT NULL DEFAULT 'Hoạt động tốt 100%',
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_formtuyendung`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_formtuyendung`;
CREATE TABLE `oc_formtuyendung` (
  `formtuyendung_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `recruitment_id` INT DEFAULT NULL,
  `fullname` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `position` VARCHAR(255) DEFAULT NULL,
  `cv_file` VARCHAR(255) DEFAULT NULL,
  `note` LONGTEXT DEFAULT NULL,
  `status` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`formtuyendung_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_formtuyendung` (18 records)

-- --------------------------------------------------------
-- Table structure for `oc_gioithieu`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_gioithieu`;
CREATE TABLE `oc_gioithieu` (
  `gioithieu_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `cate` INT NOT NULL DEFAULT '0',
  `image_chutich` VARCHAR(255) DEFAULT NULL,
  `image_home` VARCHAR(255) DEFAULT NULL,
  `image_og` VARCHAR(255) DEFAULT NULL,
  `ishome` INT NOT NULL DEFAULT '0',
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`gioithieu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_gioithieu` (1 records)
INSERT INTO `oc_gioithieu` (`gioithieu_id`, `cate`, `image_chutich`, `image_home`, `image_og`, `ishome`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(57, 0, NULL, NULL, NULL, 1, 0, 1, '2026-08-21 10:12:17', '2026-08-21 10:12:17');

-- --------------------------------------------------------
-- Table structure for `oc_gioithieu_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_gioithieu_description`;
CREATE TABLE `oc_gioithieu_description` (
  `gioithieu_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `meta_keyword` VARCHAR(255) DEFAULT NULL,
  `meta_title_og` VARCHAR(255) DEFAULT NULL,
  `meta_description_og` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`gioithieu_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_gioithieu_description` (2 records)
INSERT INTO `oc_gioithieu_description` (`gioithieu_id`, `language_id`, `name`, `description`, `meta_title`, `meta_description`, `meta_keyword`, `meta_title_og`, `meta_description_og`, `created_at`, `updated_at`) VALUES
(57, 1, 'Tổng Quan Công Ty 59 Cập Nhật', 'Nội dung giới thiệu cập nhật qua CMS.', NULL, NULL, NULL, NULL, NULL, '2026-08-21 10:12:17', '2026-08-21 10:12:17'),
(57, 2, 'Company 59 Overview Updated', 'Company 59 overview updated via CMS.', NULL, NULL, NULL, NULL, NULL, '2026-08-21 10:12:17', '2026-08-21 10:12:17');

-- --------------------------------------------------------
-- Table structure for `oc_hero_slide`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_hero_slide`;
CREATE TABLE `oc_hero_slide` (
  `hero_slide_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `background_image` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`hero_slide_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_hero_slide` (4 records)
INSERT INTO `oc_hero_slide` (`hero_slide_id`, `background_image`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'images/hero/hero_banner_defense_hq.jpg', 1, 1, '2026-08-19 13:28:06', '2026-08-19 13:28:06'),
(2, 'images/hero/hero_banner_infrastructure.jpg', 2, 1, '2026-08-19 13:28:07', '2026-08-19 13:28:07'),
(3, 'images/hero/hero_banner_esg_safety.jpg', 3, 1, '2026-08-19 13:28:07', '2026-08-19 13:28:07'),
(4, 'images/hero/hero_banner_civil_landmark.jpg', 4, 1, '2026-08-19 13:28:07', '2026-08-19 13:28:07');

-- --------------------------------------------------------
-- Table structure for `oc_hero_slide_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_hero_slide_description`;
CREATE TABLE `oc_hero_slide_description` (
  `hero_slide_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `badge_text_1` VARCHAR(255) DEFAULT NULL,
  `badge_icon_1` VARCHAR(255) DEFAULT NULL,
  `badge_text_2` VARCHAR(255) DEFAULT NULL,
  `badge_icon_2` VARCHAR(255) DEFAULT NULL,
  `title` LONGTEXT DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `cta_primary_text` VARCHAR(255) DEFAULT NULL,
  `cta_primary_link` VARCHAR(255) DEFAULT NULL,
  `cta_primary_icon` VARCHAR(255) DEFAULT NULL,
  `cta_secondary_text` VARCHAR(255) DEFAULT NULL,
  `cta_secondary_link` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`hero_slide_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_hero_slide_description` (8 records)
INSERT INTO `oc_hero_slide_description` (`hero_slide_id`, `language_id`, `badge_text_1`, `badge_icon_1`, `badge_text_2`, `badge_icon_2`, `title`, `description`, `cta_primary_text`, `cta_primary_link`, `cta_primary_icon`, `cta_secondary_text`, `cta_secondary_link`, `created_at`, `updated_at`) VALUES
(1, 1, 'Đơn Vị Thi Công Trọng Điểm', 'fa-solid fa-building-flag', 'Đạt Chuẩn ISO 9001 & 45001', 'fa-solid fa-certificate', 'AN TOÀN — HIỆU QUẢ<br><span>PHÁT TRIỂN VỮNG CHẮC</span>', 'Đạt tiêu chuẩn kỹ thuật khắt khe nhất của Quân đội và Bộ Quốc Phòng.', 'Dự Án Đầu Tư', '#projects', 'fa-solid fa-building-shield', 'Liên Hệ Hợp Tác', '#contact', '2026-08-19 13:28:07', '2026-08-19 13:28:07'),
(1, 2, 'Key Construction Unit', 'fa-solid fa-building-flag', 'ISO 9001 & 45001 Certified', 'fa-solid fa-certificate', 'SAFETY — EFFICIENCY<br><span>STEADY DEVELOPMENT</span>', 'Meeting the most stringent military and Ministry of National Defense engineering standards.', 'Investment Projects', '#projects', 'fa-solid fa-building-shield', 'Partner With Us', '#contact', '2026-08-19 13:28:07', '2026-08-19 13:28:07'),
(2, 1, 'Hạ Tầng Trọng Điểm Quốc Gia', 'fa-solid fa-road-bridge', 'Tiến Độ Vượt Cam Kết', 'fa-solid fa-circle-check', 'HẠ TẦNG CHIẾN LƯỢC<br><span>KẾT NỐI TƯƠNG LAI</span>', 'Quy mô thi công hơn 450,000 m² sàn và các trục giao thông, hạ tầng kỹ thuật liên vùng hiện đại.', 'Xem Công Trình', '#projects', 'fa-solid fa-arrow-right', 'Hệ Thống Thiết Bị', 'nang-luc-thiet-bi.html', '2026-08-19 13:28:07', '2026-08-19 13:28:07'),
(2, 2, 'Key National Infrastructure', 'fa-solid fa-road-bridge', 'Ahead of Schedule', 'fa-solid fa-circle-check', 'STRATEGIC INFRASTRUCTURE<br><span>CONNECTING THE FUTURE</span>', 'Over 450,000 m² of constructed floor area and modern inter-regional transportation networks.', 'View Projects', '#projects', 'fa-solid fa-arrow-right', 'Equipment Fleet', 'nang-luc-thiet-bi.html', '2026-08-19 13:28:07', '2026-08-19 13:28:07'),
(3, 1, 'HSE ISO 45001:2018', 'fa-solid fa-hard-hat', 'Chứng Nhận ESG Xanh', 'fa-solid fa-leaf', 'CÔNG NGHỆ XANH<br><span>AN TOÀN LAO ĐỘNG TUYỆT ĐỐI</span>', '0 sự cố an toàn trên toàn bộ các công trường, giảm phát thải và tối ưu hóa giải pháp vật liệu bền vững.', 'Chứng Chỉ & An Toàn', '#compliance', 'fa-solid fa-shield-halved', 'Hồ Sơ Năng Lực', 'bao-cao-nang-luc.html', '2026-08-19 13:28:07', '2026-08-19 13:28:07'),
(3, 2, 'HSE ISO 45001:2018', 'fa-solid fa-hard-hat', 'Green ESG Certified', 'fa-solid fa-leaf', 'GREEN TECHNOLOGY<br><span>ABSOLUTE OCCUPATIONAL SAFETY</span>', 'Zero workplace incidents across all project sites with sustainable material optimization.', 'Safety & Compliance', '#compliance', 'fa-solid fa-shield-halved', 'Capacity Report', 'bao-cao-nang-luc.html', '2026-08-19 13:28:07', '2026-08-19 13:28:07'),
(4, 1, 'Tổng Thầu EPC Uy Tín', 'fa-solid fa-city', 'Chất Lượng Vượt Trội', 'fa-solid fa-medal', 'KIẾN TẠO BIỂU TƯỢNG<br><span>KHẲNG ĐỊNH THƯƠNG HIỆU</span>', 'Đồng hành cùng đối tác trong nước và quốc tế tạo nên các quần thể đô thị hiện đại và bền bỉ theo thời gian.', 'Khám Phá Dự Án', '#projects', 'fa-solid fa-arrow-right', 'Gửi Liên Hệ', '#contact', '2026-08-19 13:28:07', '2026-08-19 13:28:07'),
(4, 2, 'Trusted EPC Contractor', 'fa-solid fa-city', 'Superior Quality', 'fa-solid fa-medal', 'CREATING LANDMARKS<br><span>AFFIRMING PRESTIGE</span>', 'Partnering with domestic and international leaders to develop modern, enduring urban complexes.', 'Explore Projects', '#projects', 'fa-solid fa-arrow-right', 'Contact Us', '#contact', '2026-08-19 13:28:07', '2026-08-19 13:28:07');

-- --------------------------------------------------------
-- Table structure for `oc_hero_slide_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_hero_slide_translations`;
CREATE TABLE `oc_hero_slide_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `hero_slide_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `subtitle` VARCHAR(255) DEFAULT NULL,
  `button_text` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_hero_slides`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_hero_slides`;
CREATE TABLE `oc_hero_slides` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `media_id` INT NOT NULL,
  `link_url` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_history_milestone_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_history_milestone_translations`;
CREATE TABLE `oc_history_milestone_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `milestone_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `summary` LONGTEXT NOT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_history_milestone_translations` (90 records)
INSERT INTO `oc_history_milestone_translations` (`id`, `milestone_id`, `locale`, `title`, `summary`, `created_at`, `updated_at`) VALUES
(1, 1, 'vi', 'Thành lập cơ sở tiền thân của Công ty 59', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(2, 1, 'en', 'Công ty 59', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(3, 2, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(4, 2, 'en', 'New Milestone 2026', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(5, 3, 'vi', 'Thành lập Công trường 56', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(6, 3, 'en', 'Công ty 56', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(7, 4, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(8, 4, 'en', 'New Milestone 2026', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(9, 5, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(10, 5, 'en', 'New Milestone 2026', '', '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(41, 6, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(42, 6, 'en', 'New Milestone 2026', '', '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(71, 7, 'vi', 'Hợp nhất thành Công ty 59', '', '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(72, 7, 'en', 'Công ty 59', '', '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(73, 8, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(74, 8, 'en', 'New Milestone 2026', '', '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(99, 9, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(100, 9, 'en', 'New Milestone 2026', '', '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(131, 10, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(132, 10, 'en', 'New Milestone 2026', '', '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(169, 11, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(170, 11, 'en', 'New Milestone 2026', '', '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(213, 12, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(214, 12, 'en', 'New Milestone 2026', '', '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(263, 13, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(264, 13, 'en', 'New Milestone 2026', '', '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(319, 14, 'vi', 'Cột mốc mới 2026', '', '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(320, 14, 'en', 'New Milestone 2026', '', '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(381, 15, 'vi', 'Cột mốc mới 2026', '', '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(382, 15, 'en', 'New Milestone 2026', '', '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(449, 16, 'vi', 'Cột mốc mới 2026', '', '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(450, 16, 'en', 'New Milestone 2026', '', '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(523, 17, 'vi', 'Cột mốc mới 2026', '', '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(524, 17, 'en', 'New Milestone 2026', '', '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(603, 18, 'vi', 'Cột mốc mới 2026', '', '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(604, 18, 'en', 'New Milestone 2026', '', '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(689, 19, 'vi', 'Cột mốc mới 2026', '', '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(690, 19, 'en', 'New Milestone 2026', '', '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(781, 20, 'vi', 'Cột mốc mới 2026', '', '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(782, 20, 'en', 'New Milestone 2026', '', '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(879, 21, 'vi', 'Cột mốc mới 2026', '', '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(880, 21, 'en', 'New Milestone 2026', '', '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(955, 22, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(956, 22, 'en', 'New Milestone 2026', '', '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(981, 23, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(982, 23, 'en', 'New Milestone 2026', '', '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(1013, 24, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(1014, 24, 'en', 'New Milestone 2026', '', '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(1051, 25, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(1052, 25, 'en', 'New Milestone 2026', '', '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(1095, 26, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 10:41:01', '2026-08-20 10:41:01'),
(1096, 26, 'en', 'New Milestone 2026', '', '2026-08-20 10:41:01', '2026-08-20 10:41:01'),
(1145, 27, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(1146, 27, 'en', 'New Milestone 2026', '', '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(1201, 28, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(1202, 28, 'en', 'New Milestone 2026', '', '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(1263, 29, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(1264, 29, 'en', 'New Milestone 2026', '', '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(1331, 30, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 11:03:30', '2026-08-20 11:03:30'),
(1332, 30, 'en', 'New Milestone 2026', '', '2026-08-20 11:03:30', '2026-08-20 11:03:30'),
(1405, 31, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(1406, 31, 'en', 'New Milestone 2026', '', '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(1485, 32, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 11:40:08', '2026-08-20 11:40:08'),
(1486, 32, 'en', 'New Milestone 2026', '', '2026-08-20 11:40:08', '2026-08-20 11:40:08'),
(1571, 33, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(1572, 33, 'en', 'New Milestone 2026', '', '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(1667, 34, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(1668, 34, 'en', 'New Milestone 2026', '', '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(1777, 35, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(1778, 35, 'en', 'New Milestone 2026', '', '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(1893, 36, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(1894, 36, 'en', 'New Milestone 2026', '', '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(2015, 37, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 12:45:57', '2026-08-20 12:45:57'),
(2016, 37, 'en', 'New Milestone 2026', '', '2026-08-20 12:45:57', '2026-08-20 12:45:57'),
(2143, 38, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(2144, 38, 'en', 'New Milestone 2026', '', '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(2277, 39, 'vi', 'Cột mốc mới 2026', '', '2026-08-20 12:49:08', '2026-08-20 12:49:08'),
(2278, 39, 'en', 'New Milestone 2026', '', '2026-08-20 12:49:08', '2026-08-20 12:49:08'),
(2417, 40, 'vi', 'Cột mốc mới 2026', '', '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(2418, 40, 'en', 'New Milestone 2026', '', '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(2525, 41, 'vi', 'Cột mốc mới 2026', '', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(2526, 41, 'en', 'New Milestone 2026', '', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(2563, 42, 'vi', 'Cột mốc mới 2026', '', '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(2564, 42, 'en', 'New Milestone 2026', '', '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(2607, 43, 'vi', 'Cột mốc mới 2026', '', '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(2608, 43, 'en', 'New Milestone 2026', '', '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(2657, 44, 'vi', 'Cột mốc mới 2026', '', '2026-08-21 09:49:58', '2026-08-21 09:49:58'),
(2658, 44, 'en', 'New Milestone 2026', '', '2026-08-21 09:49:58', '2026-08-21 09:49:58'),
(2713, 45, 'vi', 'Cột mốc mới 2026', '', '2026-08-21 10:12:32', '2026-08-21 10:12:32'),
(2714, 45, 'en', 'New Milestone 2026', '', '2026-08-21 10:12:32', '2026-08-21 10:12:32');

-- --------------------------------------------------------
-- Table structure for `oc_history_milestones`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_history_milestones`;
CREATE TABLE `oc_history_milestones` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `year` INT NOT NULL,
  `media_id` INT DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_history_milestones` (45 records)
INSERT INTO `oc_history_milestones` (`id`, `year`, `media_id`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1977, NULL, 0, 1, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(2, 2026, NULL, 0, 0, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(3, 1976, NULL, 0, 1, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(4, 2026, NULL, 0, 0, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(5, 2026, NULL, 0, 0, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(6, 2026, NULL, 0, 0, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(7, 1999, NULL, 0, 1, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(8, 2026, NULL, 0, 0, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(9, 2026, NULL, 0, 0, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(10, 2026, NULL, 0, 0, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(11, 2026, NULL, 0, 0, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(12, 2026, NULL, 0, 0, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(13, 2026, NULL, 0, 0, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(14, 2026, NULL, 0, 0, '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(15, 2026, NULL, 0, 0, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(16, 2026, NULL, 0, 0, '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(17, 2026, NULL, 0, 0, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(18, 2026, NULL, 0, 0, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(19, 2026, NULL, 0, 0, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(20, 2026, NULL, 0, 0, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(21, 2026, NULL, 0, 0, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(22, 2026, NULL, 0, 0, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(23, 2026, NULL, 0, 0, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(24, 2026, NULL, 0, 0, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(25, 2026, NULL, 0, 0, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(26, 2026, NULL, 0, 0, '2026-08-20 10:41:01', '2026-08-20 10:41:01'),
(27, 2026, NULL, 0, 0, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(28, 2026, NULL, 0, 0, '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(29, 2026, NULL, 0, 0, '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(30, 2026, NULL, 0, 0, '2026-08-20 11:03:30', '2026-08-20 11:03:30'),
(31, 2026, NULL, 0, 0, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(32, 2026, NULL, 0, 0, '2026-08-20 11:40:08', '2026-08-20 11:40:08'),
(33, 2026, NULL, 0, 0, '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(34, 2026, NULL, 0, 0, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(35, 2026, NULL, 0, 0, '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(36, 2026, NULL, 0, 0, '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(37, 2026, NULL, 0, 0, '2026-08-20 12:45:57', '2026-08-20 12:45:57'),
(38, 2026, NULL, 0, 0, '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(39, 2026, NULL, 0, 0, '2026-08-20 12:49:08', '2026-08-20 12:49:08'),
(40, 2026, NULL, 0, 0, '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(41, 2026, NULL, 0, 0, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(42, 2026, NULL, 0, 0, '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(43, 2026, NULL, 0, 0, '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(44, 2026, NULL, 0, 0, '2026-08-21 09:49:58', '2026-08-21 09:49:58'),
(45, 2026, NULL, 0, 0, '2026-08-21 10:12:32', '2026-08-21 10:12:32');

-- --------------------------------------------------------
-- Table structure for `oc_history_timeline`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_history_timeline`;
CREATE TABLE `oc_history_timeline` (
  `timeline_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `year` INT NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`timeline_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_history_timeline` (10 records)
INSERT INTO `oc_history_timeline` (`timeline_id`, `year`, `image`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 1977, 'images/hero/hero-defense-hq.jpg', 0, 1, '2026-08-18 14:44:15', '2026-08-21 08:56:11'),
(2, 1995, 'images/hero/hero_banner_infrastructure.jpg', 1, 1, '2026-08-20 11:54:02', '2026-08-21 08:56:20'),
(3, 2010, 'images/hero/hero-civil-landmark.jpg', 3, 1, '2026-08-18 15:00:07', '2026-08-20 11:54:02'),
(4, 2026, 'images/hero/hero_banner_defense_hq.jpg', 4, 1, '2026-08-20 11:54:02', '2026-08-20 11:54:02'),
(7, 1999, NULL, 2, 1, '2026-08-18 15:01:56', '2026-08-21 08:56:25'),
(41, 2026, NULL, 0, 0, '2026-08-21 09:02:42', '2026-08-21 09:02:42'),
(42, 2026, NULL, 0, 0, '2026-08-21 09:06:55', '2026-08-21 09:06:55'),
(43, 2026, NULL, 0, 0, '2026-08-21 09:18:18', '2026-08-21 09:18:18'),
(44, 2026, NULL, 0, 0, '2026-08-21 09:49:49', '2026-08-21 09:49:49'),
(45, 2026, NULL, 0, 0, '2026-08-21 10:12:22', '2026-08-21 10:12:22');

-- --------------------------------------------------------
-- Table structure for `oc_history_timeline_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_history_timeline_description`;
CREATE TABLE `oc_history_timeline_description` (
  `timeline_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `title` VARCHAR(255) NOT NULL,
  `summary` LONGTEXT DEFAULT NULL,
  `details` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`timeline_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_history_timeline_description` (20 records)
INSERT INTO `oc_history_timeline_description` (`timeline_id`, `language_id`, `title`, `summary`, `details`, `created_at`, `updated_at`) VALUES
(1, 1, 'Thành lập cơ sở tiền thân của Công ty 59', 'Ngày 07/7/1977, tại số 5B Phạm Ngũ Lão, Thủ trưởng Cục Quản lý Giáo dục/BTTM vận động, tổ chức hoạt động cơ sở mộc - doanh cụ nhằm đảm bảo phục vụ cho cơ quan Bộ ở phía Nam; nhiệm vụ chính của cơ sở là thu mua và sản xuất doanh cụ, bàn ghế làm việc và các dụng cụ sinh hoạt. Đây chính là cơ sở tiền thân của Công ty 59.', NULL, '2026-08-18 14:44:15', '2026-08-21 08:56:11'),
(1, 2, 'Công ty 59', 'Công ty 59', NULL, '2026-08-18 14:44:15', '2026-08-21 08:56:11'),
(3, 1, 'Thành lập Công trường 56', 'Ngày 07/8/1976, Bộ Tổng Tham mưu ra Chỉ thị số 582/CT-TM giao cho Cục Quản lý Giáo dục tuyển lựa công nhân lành nghề bổ sung cho công tác xây dựng, sửa chữa ở phía Nam và từ đây Công trường 56 chính thức hoạt động và phát triển tại khu vực miền Nam.', NULL, '2026-08-18 15:00:07', '2026-08-18 15:00:07'),
(3, 2, 'Công ty 56', 'Công ty 56', NULL, '2026-08-18 15:00:07', '2026-08-18 15:00:07'),
(7, 1, 'Hợp nhất thành Công ty 59', 'Ngày 12/05/1999: Hợp nhất Công ty 56 và Công ty 59', NULL, '2026-08-18 15:01:56', '2026-08-21 08:56:25'),
(7, 2, 'Công ty 59', 'Công ty 59', NULL, '2026-08-18 15:01:56', '2026-08-21 08:56:25'),
(2, 1, 'Chuyển đổi thành Công ty Xây dựng 59', 'Mở rộng quy mô hoạt động sang thi công các dự án hạ tầng kỹ thuật, dân dụng & công nghiệp quy mô lớn.', NULL, '2026-08-20 11:54:02', '2026-08-21 08:56:20'),
(2, 2, 'Reorganization as Construction Company 59', 'Expanding scope into infrastructure, civil and industrial engineering projects.', NULL, '2026-08-20 11:54:02', '2026-08-21 08:56:20'),
(4, 1, 'Kỷ niệm 49 năm ngày Truyền thống (1977 - 2026)', 'Tiên phong chuyển đổi số, áp dụng công nghệ BIM, tiêu chuẩn an toàn HSE Quân đội & phát triển ESG bền vững.', NULL, '2026-08-20 11:54:02', '2026-08-20 11:54:02'),
(4, 2, '49th Anniversary of Tradition (1977 - 2026)', 'Pioneering digital transformation, BIM modeling, military HSE safety & ESG sustainable growth.', NULL, '2026-08-20 11:54:03', '2026-08-20 11:54:03'),
(41, 1, 'Cột mốc mới 2026', NULL, NULL, '2026-08-21 09:02:42', '2026-08-21 09:02:42'),
(41, 2, 'New Milestone 2026', NULL, NULL, '2026-08-21 09:02:42', '2026-08-21 09:02:42'),
(42, 1, 'Cột mốc mới 2026', NULL, NULL, '2026-08-21 09:06:55', '2026-08-21 09:06:55'),
(42, 2, 'New Milestone 2026', NULL, NULL, '2026-08-21 09:06:55', '2026-08-21 09:06:55'),
(43, 1, 'Cột mốc mới 2026', NULL, NULL, '2026-08-21 09:18:18', '2026-08-21 09:18:18'),
(43, 2, 'New Milestone 2026', NULL, NULL, '2026-08-21 09:18:18', '2026-08-21 09:18:18'),
(44, 1, 'Cột mốc mới 2026', NULL, NULL, '2026-08-21 09:49:49', '2026-08-21 09:49:49'),
(44, 2, 'New Milestone 2026', NULL, NULL, '2026-08-21 09:49:49', '2026-08-21 09:49:49'),
(45, 1, 'Cột mốc mới 2026', NULL, NULL, '2026-08-21 10:12:22', '2026-08-21 10:12:22'),
(45, 2, 'New Milestone 2026', NULL, NULL, '2026-08-21 10:12:22', '2026-08-21 10:12:22');

-- --------------------------------------------------------
-- Table structure for `oc_investment_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_investment_translations`;
CREATE TABLE `oc_investment_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `investment_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `summary` LONGTEXT DEFAULT NULL,
  `content` LONGTEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_investment_translations` (82 records)
INSERT INTO `oc_investment_translations` (`id`, `investment_id`, `locale`, `name`, `summary`, `content`, `meta_title`, `meta_description`, `created_at`, `updated_at`) VALUES
(1, 1, 'vi', 'Dự án Khu Đô Thị Sinh Thái Công Ty 59', 'Dự án quy hoạch đô thị hiện đại kết hợp không gian xanh sinh thái, hạ tầng thông minh.', 'Dự án quy hoạch đô thị hiện đại kết hợp không gian xanh sinh thái, hạ tầng thông minh.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(2, 1, 'en', 'Company 59 Eco-Urban Development Project', 'Modern urban development project combining ecological green spaces and smart infrastructure.', 'Modern urban development project combining ecological green spaces and smart infrastructure.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(3, 2, 'vi', 'Cụm Công Nghiệp Kỹ Thuật Cao 59', 'Đầu tư xây dựng hạ tầng cụm công nghiệp thu hút các doanh nghiệp công nghệ cao quốc tế.', 'Đầu tư xây dựng hạ tầng cụm công nghiệp thu hút các doanh nghiệp công nghệ cao quốc tế.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(4, 2, 'en', '59 High-Tech Industrial Cluster', 'Infrastructure investment for high-tech industrial cluster attracting international enterprises.', 'Infrastructure investment for high-tech industrial cluster attracting international enterprises.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(5, 3, 'vi', 'Khu Công Nghiệp Quốc Phòng Bắc Ninh', 'Khu công nghiệp tích hợp phục vụ sản xuất quốc phòng và dân sự với diện tích 45 ha tại tỉnh Bắc Ninh.', 'Khu công nghiệp tích hợp 45 ha tại Bắc Ninh, kết hợp sản xuất công nghiệp quốc phòng và hạ tầng kỹ thuật dân sự. Tổng vốn đầu tư 850 tỷ đồng, dự kiến hoàn thành năm 2028.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(6, 3, 'en', 'Bac Ninh Defense Industrial Zone', '45-hectare integrated industrial zone for defense and civilian production in Bac Ninh province.', '45-hectare integrated industrial zone for defense and civilian production in Bac Ninh province.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(7, 4, 'vi', 'Khu Đô Thị Quân Đội Đà Nẵng — Dự Án Thế Kỷ', 'Khu đô thị hiện đại tích hợp nhà ở, thương mại và tiện ích xã hội phục vụ cán bộ quân đội khu vực miền Trung.', 'Dự án khu đô thị quân đội quy mô lớn tại Đà Nẵng với diện tích 62 ha, tổng vốn đầu tư 1.200 tỷ đồng. Giai đoạn nghiên cứu khả thi hoàn thành năm 2026, dự kiến khởi công 2027.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(8, 4, 'en', 'Da Nang Military Urban Township — Century Project', 'Modern integrated urban township with housing, commercial, and social facilities for military personnel in Central Vietnam.', 'Modern integrated urban township with housing, commercial, and social facilities for military personnel in Central Vietnam.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(9, 5, 'vi', 'Trung Tâm Logistics Quốc Phòng Hưng Yên', 'Trung tâm kho vận và hậu cần quốc phòng hiện đại tại Hưng Yên đã hoàn thành và đưa vào khai thác năm 2025.', 'Trung tâm Logistics Quốc Phòng 18 ha tại Hưng Yên, đã hoàn thành và bàn giao năm 2025. Tổng vốn đầu tư 320 tỷ đồng, bao gồm hệ thống kho bãi hiện đại, đường nội bộ và hạ tầng điện nước đồng bộ.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(10, 5, 'en', 'Hung Yen Defense Logistics Center', 'Modern defense logistics center in Hung Yen, completed and operational since 2025.', 'Modern defense logistics center in Hung Yen, completed and operational since 2025.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(11, 6, 'vi', 'Tổ Hợp Khu Đô Thị Quân Đội & Thương Mại Dịch Vụ Phía Tây Hà Nội', 'Dự án đầu tư khu đô thị sinh thái kết hợp nhà ở cán bộ chiến sĩ, trung tâm thương mại và trường học liên cấp quốc tế.', 'Quy hoạch khu đô thị sinh thái 38.5 ha tại cửa ngõ phía Tây thủ đô Hà Nội. Tổng mức đầu tư 2.450 tỷ đồng, gồm 2.500 căn hộ cao cấp và 450 căn biệt thự liền kề với hệ thống công viên cây xanh 12 ha.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(12, 6, 'en', 'Western Hanoi Military Urban & Commercial Service Complex', '38.5-hectare eco-urban complex with officer residential units, commercial centers, and international schools.', '38.5-hectare eco-urban complex with officer residential units, commercial centers, and international schools.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(13, 7, 'vi', 'Khu Nghỉ Dưỡng & Điều Dưỡng Quân Nhân Biển Nha Trang', 'Dự án trung tâm điều dưỡng phục hồi chức năng và du lịch sinh thái biển phục vụ lực lượng vũ trang toàn quân.', 'Tổ hợp nghỉ dưỡng 52 ha nằm trên bờ biển tuyệt đẹp vịnh Nha Trang. Dự án gồm khu điều dưỡng 400 phòng tiêu chuẩn 5 sao, trung tâm y học biển và khu thể thao dưới nước phục vụ cán bộ chiến sĩ.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(14, 7, 'en', 'Nha Trang Military Convalescence & Coastal Resort', '52-hectare rehabilitation and coastal ecological resort serving military personnel nationwide.', '52-hectare rehabilitation and coastal ecological resort serving military personnel nationwide.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(15, 8, 'vi', 'Cảng Hậu Cần & Kho Vận Quốc Phòng Đồng Bằng Sông Cửu Long', 'Trung tâm cảng cạn ICD và kho logistics kết nối vận tải thủy - bộ cho toàn bộ khu vực Tây Nam Bộ.', 'Cảng cạn kết hợp kho vận logistics 25 ha tại Cần Thơ, tiếp nhận tàu sông biển trọng tải 5.000 DWT. Tổng mức đầu tư 980 tỷ đồng, dự kiến hoàn thành giai đoạn 1 vào quý IV/2026.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(16, 8, 'en', 'Mekong Delta Defense Logistics Port & Inland Container Depot', '25-hectare river-sea logistics port accommodating 5,000 DWT vessels in Can Tho.', '25-hectare river-sea logistics port accommodating 5,000 DWT vessels in Can Tho.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(449, 9, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(450, 9, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(451, 10, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(452, 10, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(453, 11, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(454, 11, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(521, 12, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(522, 12, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(595, 13, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(596, 13, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(675, 14, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(676, 14, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(761, 15, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(762, 15, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(853, 16, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(854, 16, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(951, 17, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(952, 17, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(1055, 18, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(1056, 18, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(1165, 22, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(1166, 22, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(1281, 24, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(1282, 24, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(1403, 26, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(1404, 26, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(1531, 28, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(1532, 28, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(1939, 19, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(1940, 19, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(2019, 21, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(2020, 21, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(2105, 23, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(2106, 23, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(2197, 25, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(2198, 25, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(2295, 27, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(2296, 27, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(2399, 29, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 11:40:07', '2026-08-20 11:40:07'),
(2400, 29, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 11:40:07', '2026-08-20 11:40:07'),
(2509, 31, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(2510, 31, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(2625, 33, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(2626, 33, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(2747, 35, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(2748, 35, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(2875, 37, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(2876, 37, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(3009, 39, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 12:45:56', '2026-08-20 12:45:56'),
(3010, 39, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 12:45:56', '2026-08-20 12:45:56'),
(3149, 41, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(3150, 41, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(3295, 43, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-20 12:49:07', '2026-08-20 12:49:07'),
(3296, 43, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-20 12:49:07', '2026-08-20 12:49:07'),
(3411, 45, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(3412, 45, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(3461, 47, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(3462, 47, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(3517, 49, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(3518, 49, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(3579, 51, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(3580, 51, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(3647, 53, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-21 09:49:57', '2026-08-21 09:49:57'),
(3648, 53, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-21 09:49:57', '2026-08-21 09:49:57'),
(3721, 55, 'vi', 'Dự án đầu tư thử nghiệm 2026', NULL, '', NULL, NULL, '2026-08-21 10:12:32', '2026-08-21 10:12:32'),
(3722, 55, 'en', 'Test Investment Project 2026', NULL, '', NULL, NULL, '2026-08-21 10:12:32', '2026-08-21 10:12:32');

-- --------------------------------------------------------
-- Table structure for `oc_investments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_investments`;
CREATE TABLE `oc_investments` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `slug` VARCHAR(255) NOT NULL,
  `featured_image_id` INT DEFAULT NULL,
  `total_capital` VARCHAR(255) DEFAULT NULL,
  `location` VARCHAR(255) DEFAULT NULL,
  `land_area` VARCHAR(255) DEFAULT NULL,
  `project_status` VARCHAR(255) NOT NULL DEFAULT 'Đang triển khai',
  `is_active` INT NOT NULL DEFAULT '1',
  `sort_order` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_investments` (41 records)
INSERT INTO `oc_investments` (`id`, `slug`, `featured_image_id`, `total_capital`, `location`, `land_area`, `project_status`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'du-an-khu-do-thi-sinh-thai-cong-ty-59', 24, '1,200 Tỷ VNĐ', 'Hà Nội', '15.5 Hécta', 'Đang triển khai', 1, 1, '2026-08-18 14:03:45', '2026-08-18 14:03:45'),
(2, 'cum-cong-nghiep-ky-thuat-cao-59', 25, '850 Tỷ VNĐ', 'Bắc Ninh', '45 Hécta', 'Đang triển khai', 1, 2, '2026-08-18 14:03:45', '2026-08-18 14:03:45'),
(3, 'khu-cong-nghiep-quoc-phong-bac-ninh', 25, '850 tỷ đồng', 'Bắc Ninh', '45 ha', 'Đang triển khai', 1, 3, '2026-08-18 14:03:16', '2026-08-18 14:03:16'),
(4, 'khu-do-thi-quan-doi-da-nang-du-an-the-ky', 23, '1.200 tỷ đồng', 'Đà Nẵng', '62 ha', 'Đang triển khai', 1, 4, '2026-08-18 14:03:17', '2026-08-18 14:03:17'),
(5, 'trung-tam-logistics-quoc-phong-hung-yen', 24, '320 tỷ đồng', 'Hưng Yên', '18 ha', 'Đang triển khai', 1, 5, '2026-08-18 14:03:17', '2026-08-18 14:03:17'),
(6, 'to-hop-khu-do-thi-quan-doi-thuong-mai-dich-vu-phia-tay-ha-noi', 23, '2.450 tỷ đồng', 'Hoài Đức, Hà Nội', '38.5 ha', 'Đang triển khai', 1, 6, '2026-08-18 14:03:18', '2026-08-18 14:03:18'),
(7, 'khu-nghi-duong-dieu-duong-quan-nhan-bien-nha-trang', 24, '1.680 tỷ đồng', 'Nha Trang, Khánh Hòa', '52 ha', 'Đang triển khai', 1, 7, '2026-08-18 14:03:18', '2026-08-18 14:03:18'),
(8, 'cang-hau-can-kho-van-quoc-phong-dong-bang-song-cuu-long', 25, '980 tỷ đồng', 'Cái Răng, Cần Thơ', '25 ha', 'Đang triển khai', 1, 8, '2026-08-18 14:03:19', '2026-08-18 14:03:19'),
(9, 'du-an-dau-tu-thu-nghiem-2026', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-18 15:38:02', '2026-08-18 15:38:02'),
(10, 'du-an-dau-tu-thu-nghiem-2026-2', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-18 15:41:38', '2026-08-18 15:41:38'),
(11, 'du-an-dau-tu-thu-nghiem-2026-3', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-18 15:41:57', '2026-08-18 15:41:57'),
(12, 'du-an-dau-tu-thu-nghiem-2026-4', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-18 15:55:08', '2026-08-18 15:55:08'),
(13, 'du-an-dau-tu-thu-nghiem-2026-5', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-18 16:02:44', '2026-08-18 16:02:44'),
(14, 'du-an-dau-tu-thu-nghiem-2026-6', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-18 16:10:46', '2026-08-18 16:10:46'),
(15, 'du-an-dau-tu-thu-nghiem-2026-7', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-18 16:19:38', '2026-08-18 16:19:38'),
(16, 'du-an-dau-tu-thu-nghiem-2026-8', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-19 09:26:42', '2026-08-19 09:26:42'),
(17, 'du-an-dau-tu-thu-nghiem-2026-9', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-19 09:36:17', '2026-08-19 09:36:17'),
(18, 'du-an-dau-tu-thu-nghiem-2026-10', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-19 10:07:18', '2026-08-19 10:07:18'),
(19, 'du-an-dau-tu-thu-nghiem-2026-15', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 10:45:34', '2026-08-20 10:45:34'),
(21, 'du-an-dau-tu-thu-nghiem-2026-16', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 10:58:51', '2026-08-20 10:58:51'),
(22, 'du-an-dau-tu-thu-nghiem-2026-11', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-19 11:10:35', '2026-08-19 11:10:35'),
(23, 'du-an-dau-tu-thu-nghiem-2026-17', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 10:59:51', '2026-08-20 10:59:51'),
(24, 'du-an-dau-tu-thu-nghiem-2026-12', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-19 11:30:28', '2026-08-19 11:30:28'),
(25, 'du-an-dau-tu-thu-nghiem-2026-18', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 11:03:27', '2026-08-20 11:03:27'),
(26, 'du-an-dau-tu-thu-nghiem-2026-13', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-19 13:32:12', '2026-08-19 13:32:12'),
(27, 'du-an-dau-tu-thu-nghiem-2026-19', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 11:28:48', '2026-08-20 11:28:48'),
(28, 'du-an-dau-tu-thu-nghiem-2026-14', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-19 13:50:29', '2026-08-19 13:50:29'),
(29, 'du-an-dau-tu-thu-nghiem-2026-20', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 11:40:04', '2026-08-20 11:40:04'),
(31, 'du-an-dau-tu-thu-nghiem-2026-21', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 11:41:36', '2026-08-20 11:41:36'),
(33, 'du-an-dau-tu-thu-nghiem-2026-22', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 11:55:22', '2026-08-20 11:55:22'),
(35, 'du-an-dau-tu-thu-nghiem-2026-23', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 11:57:35', '2026-08-20 11:57:35'),
(37, 'du-an-dau-tu-thu-nghiem-2026-24', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 12:18:58', '2026-08-20 12:18:58'),
(39, 'du-an-dau-tu-thu-nghiem-2026-25', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 12:45:54', '2026-08-20 12:45:54'),
(41, 'du-an-dau-tu-thu-nghiem-2026-26', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 12:47:52', '2026-08-20 12:47:52'),
(43, 'du-an-dau-tu-thu-nghiem-2026-27', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-20 12:49:05', '2026-08-20 12:49:05'),
(45, 'du-an-dau-tu-thu-nghiem-2026-28', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-21 08:39:47', '2026-08-21 08:39:47'),
(47, 'du-an-dau-tu-thu-nghiem-2026-29', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(49, 'du-an-dau-tu-thu-nghiem-2026-30', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-21 09:06:59', '2026-08-21 09:06:59'),
(51, 'du-an-dau-tu-thu-nghiem-2026-31', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-21 09:18:23', '2026-08-21 09:18:23'),
(53, 'du-an-dau-tu-thu-nghiem-2026-32', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-21 09:49:53', '2026-08-21 09:49:53'),
(55, 'du-an-dau-tu-thu-nghiem-2026-33', 42, '500 tỷ VNĐ', 'Hà Nội', NULL, 'Đang triển khai', 0, 0, '2026-08-21 10:12:28', '2026-08-21 10:12:28');

-- --------------------------------------------------------
-- Table structure for `oc_job_applications`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_job_applications`;
CREATE TABLE `oc_job_applications` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `job_position_id` INT DEFAULT NULL,
  `fullname` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) NOT NULL,
  `cv_media_id` INT DEFAULT NULL,
  `cover_letter` LONGTEXT DEFAULT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'new',
  `reviewer_notes` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_job_position_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_job_position_translations`;
CREATE TABLE `oc_job_position_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `job_position_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `department` VARCHAR(255) DEFAULT NULL,
  `requirements` LONGTEXT DEFAULT NULL,
  `benefits` LONGTEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_job_position_translations` (78 records)
INSERT INTO `oc_job_position_translations` (`id`, `job_position_id`, `locale`, `title`, `department`, `requirements`, `benefits`, `description`, `created_at`, `updated_at`) VALUES
(1, 2, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(2, 2, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(3, 3, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(4, 3, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(5, 4, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(6, 4, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(25, 5, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(26, 5, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(51, 6, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(52, 6, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(83, 7, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(84, 7, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(121, 8, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(122, 8, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(165, 9, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(166, 9, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(215, 10, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(216, 10, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(271, 11, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(272, 11, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(333, 12, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(334, 12, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(401, 13, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(402, 13, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(475, 14, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(476, 14, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(555, 15, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(556, 15, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(641, 16, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(642, 16, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(733, 17, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(734, 17, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(831, 18, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(832, 18, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(935, 19, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(936, 19, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(1045, 20, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 10:41:01', '2026-08-20 10:41:01'),
(1046, 20, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 10:41:01', '2026-08-20 10:41:01'),
(1161, 21, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(1162, 21, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(1283, 22, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(1284, 22, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(1411, 23, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(1412, 23, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(1545, 24, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 11:03:30', '2026-08-20 11:03:30'),
(1546, 24, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 11:03:30', '2026-08-20 11:03:30'),
(1685, 25, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(1686, 25, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(1831, 26, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 11:40:08', '2026-08-20 11:40:08'),
(1832, 26, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 11:40:08', '2026-08-20 11:40:08'),
(1983, 27, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(1984, 27, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(2141, 28, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(2142, 28, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(2305, 29, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(2306, 29, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(2475, 30, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(2476, 30, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(2651, 31, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 12:45:56', '2026-08-20 12:45:56'),
(2652, 31, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 12:45:56', '2026-08-20 12:45:56'),
(2833, 32, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(2834, 32, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(3021, 33, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-20 12:49:08', '2026-08-20 12:49:08'),
(3022, 33, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-20 12:49:08', '2026-08-20 12:49:08'),
(3151, 1, 'vi', 'Nhân viên kỹ thuật', 'tests', 'stest', 'sets', 'tsete', '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(3152, 1, 'en', 'Technical staff', 'tests', 'tests', 'tests', 'tests', '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(3153, 34, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(3154, 34, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(3167, 35, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(3168, 35, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(3187, 36, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(3188, 36, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(3213, 37, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(3214, 37, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(3245, 38, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-21 09:49:57', '2026-08-21 09:49:57'),
(3246, 38, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-21 09:49:57', '2026-08-21 09:49:57'),
(3283, 39, 'vi', 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, '', '2026-08-21 10:12:32', '2026-08-21 10:12:32'),
(3284, 39, 'en', 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, '', '2026-08-21 10:12:32', '2026-08-21 10:12:32');

-- --------------------------------------------------------
-- Table structure for `oc_job_positions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_job_positions`;
CREATE TABLE `oc_job_positions` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `slug` VARCHAR(255) NOT NULL,
  `quantity` INT NOT NULL DEFAULT '1',
  `salary_range` VARCHAR(255) DEFAULT NULL,
  `work_location` VARCHAR(255) NOT NULL DEFAULT 'Hà Nội',
  `deadline` VARCHAR(255) DEFAULT NULL,
  `is_active` INT NOT NULL DEFAULT '1',
  `sort_order` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_job_positions` (39 records)
INSERT INTO `oc_job_positions` (`id`, `slug`, `quantity`, `salary_range`, `work_location`, `deadline`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'vi-tri-tuyen-dung-1', 1, '20-30 Triệu', 'Hà Nội', NULL, 1, 0, '2026-08-14 17:27:51', '2026-08-14 17:27:51'),
(2, 'ky-su-trac-dia-cong-trinh-2026', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-18 15:38:02', '2026-08-18 15:38:02'),
(3, 'ky-su-trac-dia-cong-trinh-2026-2', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-18 15:41:38', '2026-08-18 15:41:38'),
(4, 'ky-su-trac-dia-cong-trinh-2026-3', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-18 15:41:58', '2026-08-18 15:41:58'),
(5, 'ky-su-trac-dia-cong-trinh-2026-4', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-18 15:55:08', '2026-08-18 15:55:08'),
(6, 'ky-su-trac-dia-cong-trinh-2026-5', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-18 16:02:45', '2026-08-18 16:02:45'),
(7, 'ky-su-trac-dia-cong-trinh-2026-6', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-18 16:10:46', '2026-08-18 16:10:46'),
(8, 'ky-su-trac-dia-cong-trinh-2026-7', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-18 16:19:38', '2026-08-18 16:19:38'),
(9, 'ky-su-trac-dia-cong-trinh-2026-8', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-19 09:26:42', '2026-08-19 09:26:42'),
(10, 'ky-su-trac-dia-cong-trinh-2026-9', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-19 09:36:17', '2026-08-19 09:36:17'),
(11, 'ky-su-trac-dia-cong-trinh-2026-10', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-19 10:07:18', '2026-08-19 10:07:18'),
(12, 'ky-su-trac-dia-cong-trinh-2026-11', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-19 11:10:35', '2026-08-19 11:10:35'),
(13, 'ky-su-trac-dia-cong-trinh-2026-12', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-19 11:30:28', '2026-08-19 11:30:28'),
(14, 'ky-su-trac-dia-cong-trinh-2026-13', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-19 13:32:13', '2026-08-19 13:32:13'),
(15, 'ky-su-trac-dia-cong-trinh-2026-14', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-19 13:50:30', '2026-08-19 13:50:30'),
(16, 'ky-su-trac-dia-cong-trinh-2026-15', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 08:41:00', '2026-08-20 08:41:00'),
(17, 'ky-su-trac-dia-cong-trinh-2026-16', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 08:53:49', '2026-08-20 08:53:49'),
(18, 'ky-su-trac-dia-cong-trinh-2026-17', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 09:29:14', '2026-08-20 09:29:14'),
(19, 'ky-su-trac-dia-cong-trinh-2026-18', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 10:25:31', '2026-08-20 10:25:31'),
(20, 'ky-su-trac-dia-cong-trinh-2026-19', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 10:40:55', '2026-08-20 10:40:55'),
(21, 'ky-su-trac-dia-cong-trinh-2026-20', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 10:45:35', '2026-08-20 10:45:35'),
(22, 'ky-su-trac-dia-cong-trinh-2026-21', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 10:58:51', '2026-08-20 10:58:51'),
(23, 'ky-su-trac-dia-cong-trinh-2026-22', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 10:59:51', '2026-08-20 10:59:51'),
(24, 'ky-su-trac-dia-cong-trinh-2026-23', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 11:03:27', '2026-08-20 11:03:27'),
(25, 'ky-su-trac-dia-cong-trinh-2026-24', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 11:28:48', '2026-08-20 11:28:48'),
(26, 'ky-su-trac-dia-cong-trinh-2026-25', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 11:40:05', '2026-08-20 11:40:05'),
(27, 'ky-su-trac-dia-cong-trinh-2026-26', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 11:41:36', '2026-08-20 11:41:36'),
(28, 'ky-su-trac-dia-cong-trinh-2026-27', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 11:55:22', '2026-08-20 11:55:22'),
(29, 'ky-su-trac-dia-cong-trinh-2026-28', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 11:57:35', '2026-08-20 11:57:35'),
(30, 'ky-su-trac-dia-cong-trinh-2026-29', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 12:18:58', '2026-08-20 12:18:58'),
(31, 'ky-su-trac-dia-cong-trinh-2026-30', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 12:45:54', '2026-08-20 12:45:54'),
(32, 'ky-su-trac-dia-cong-trinh-2026-31', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 12:47:52', '2026-08-20 12:47:52'),
(33, 'ky-su-trac-dia-cong-trinh-2026-32', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-20 12:49:05', '2026-08-20 12:49:05'),
(34, 'ky-su-trac-dia-cong-trinh-2026-33', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-21 08:39:48', '2026-08-21 08:39:48'),
(35, 'ky-su-trac-dia-cong-trinh-2026-34', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(36, 'ky-su-trac-dia-cong-trinh-2026-35', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-21 09:06:59', '2026-08-21 09:06:59'),
(37, 'ky-su-trac-dia-cong-trinh-2026-36', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-21 09:18:23', '2026-08-21 09:18:23'),
(38, 'ky-su-trac-dia-cong-trinh-2026-37', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-21 09:49:53', '2026-08-21 09:49:53'),
(39, 'ky-su-trac-dia-cong-trinh-2026-38', 3, '18 - 25 triệu', 'Hà Nội', NULL, 0, 0, '2026-08-21 10:12:28', '2026-08-21 10:12:28');

-- --------------------------------------------------------
-- Table structure for `oc_lang`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_lang`;
CREATE TABLE `oc_lang` (
  `lang_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `key` VARCHAR(255) NOT NULL,
  `module` VARCHAR(255) NOT NULL DEFAULT 'global',
  `frontend` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`lang_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_lang_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_lang_description`;
CREATE TABLE `oc_lang_description` (
  `lang_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` LONGTEXT NOT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`lang_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_language`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_language`;
CREATE TABLE `oc_language` (
  `language_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NOT NULL,
  `locale` VARCHAR(255) NOT NULL DEFAULT 'vi-VN',
  `image` VARCHAR(255) DEFAULT NULL,
  `directory` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_language` (2 records)
INSERT INTO `oc_language` (`language_id`, `name`, `code`, `locale`, `image`, `directory`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Tiếng Việt', 'vi', 'vi-VN', 'images/flags/vn.png', 'vietnamese', 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(2, 'English', 'en', 'en-US', 'images/flags/gb.png', 'english', 2, 1, '2026-08-14 17:28:36', '2026-08-14 17:28:36');

-- --------------------------------------------------------
-- Table structure for `oc_leadership`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_leadership`;
CREATE TABLE `oc_leadership` (
  `leadership_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `avatar` VARCHAR(255) NOT NULL,
  `military_rank` VARCHAR(255) DEFAULT NULL,
  `projects_count` INT NOT NULL DEFAULT '0',
  `experience_years` INT NOT NULL DEFAULT '0',
  `awards_count` INT NOT NULL DEFAULT '0',
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`leadership_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_leadership` (10 records)
INSERT INTO `oc_leadership` (`leadership_id`, `avatar`, `military_rank`, `projects_count`, `experience_years`, `awards_count`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(34, 'uploads/images/leadership/2026/08/FIXIqG0CXjDfQbx6kmfp.webp', 'Thượng tá QNCN', 0, 20, 0, 3, 1, '2026-08-21 08:41:44', '2026-08-21 08:46:26'),
(35, 'uploads/images/leadership/2026/08/4KhYxWiq8S00v6cG6TP5.webp', 'Đại tá', 0, 30, 0, 2, 1, '2026-08-21 08:42:31', '2026-08-21 08:46:15'),
(36, 'uploads/images/leadership/2026/08/UF1utC63IVinpfUgyOay.webp', 'Đại tá', 30, 30, 10, 1, 1, '2026-08-21 08:43:20', '2026-08-21 08:45:30'),
(37, 'uploads/images/leadership/2026/08/YgfJq3iU4U3s0avjjdvR.webp', 'Đại tá', 30, 30, 20, 0, 1, '2026-08-21 08:43:53', '2026-08-21 08:45:44'),
(38, 'uploads/images/leadership/2026/08/DguTKqVcE5pDCUJZxk4t.webp', 'Thượng tá QNCN', 30, 30, 0, 4, 1, '2026-08-21 08:44:44', '2026-08-21 08:46:35'),
(39, 'pictures/leader-sample.jpg', 'Đại tá', 0, 0, 0, 0, 0, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(40, 'pictures/leader-sample.jpg', 'Đại tá', 0, 0, 0, 0, 0, '2026-08-21 09:07:00', '2026-08-21 09:07:00'),
(41, 'pictures/leader-sample.jpg', 'Đại tá', 0, 0, 0, 0, 0, '2026-08-21 09:18:24', '2026-08-21 09:18:24'),
(42, 'pictures/leader-sample.jpg', 'Đại tá', 0, 0, 0, 0, 0, '2026-08-21 09:49:54', '2026-08-21 09:49:54'),
(43, 'pictures/leader-sample.jpg', 'Đại tá', 0, 0, 0, 0, 0, '2026-08-21 10:12:29', '2026-08-21 10:12:29');

-- --------------------------------------------------------
-- Table structure for `oc_leadership_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_leadership_description`;
CREATE TABLE `oc_leadership_description` (
  `leadership_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `role` VARCHAR(255) DEFAULT NULL,
  `bio` LONGTEXT DEFAULT NULL,
  `credentials` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`leadership_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_leadership_description` (20 records)
INSERT INTO `oc_leadership_description` (`leadership_id`, `language_id`, `name`, `role`, `bio`, `credentials`, `created_at`, `updated_at`) VALUES
(34, 1, 'Nguyễn Tuấn Dũng', 'Trưởng phòng Chính trị', 'test', NULL, '2026-08-21 08:41:44', '2026-08-21 08:46:26'),
(34, 2, 'test', 'est', 'tes', NULL, '2026-08-21 08:41:44', '2026-08-21 08:46:26'),
(35, 1, 'Nguyễn Văn Bản', 'Phó Giám đốc', 'test', NULL, '2026-08-21 08:42:31', '2026-08-21 08:46:15'),
(35, 2, 'test', 'test', 'test', NULL, '2026-08-21 08:42:31', '2026-08-21 08:46:15'),
(36, 1, 'Từ Thị Hồng Ngọc', 'Giám đốc', 'test', NULL, '2026-08-21 08:43:20', '2026-08-21 08:45:30'),
(36, 2, 'test', 'test', 'test', NULL, '2026-08-21 08:43:20', '2026-08-21 08:45:30'),
(37, 1, 'Nguyễn Đình chức', 'Chủ tịch', 'test', NULL, '2026-08-21 08:43:53', '2026-08-21 08:45:44'),
(37, 2, 'test', 'test', 'test', NULL, '2026-08-21 08:43:53', '2026-08-21 08:45:44'),
(38, 1, 'Sầm Anh Đào', 'Trưởng phòng Tổ chức - Hành chính', 'test', NULL, '2026-08-21 08:44:44', '2026-08-21 08:46:35'),
(38, 2, 'test', 'test', 'test', NULL, '2026-08-21 08:44:44', '2026-08-21 08:46:35'),
(39, 1, 'Đại tá Trần Văn Thắng', 'Phó Tổng Giám Đốc', NULL, NULL, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(39, 2, 'Colonel Tran Van Thang', 'Deputy General Director', NULL, NULL, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(40, 1, 'Đại tá Trần Văn Thắng', 'Phó Tổng Giám Đốc', NULL, NULL, '2026-08-21 09:07:00', '2026-08-21 09:07:00'),
(40, 2, 'Colonel Tran Van Thang', 'Deputy General Director', NULL, NULL, '2026-08-21 09:07:00', '2026-08-21 09:07:00'),
(41, 1, 'Đại tá Trần Văn Thắng', 'Phó Tổng Giám Đốc', NULL, NULL, '2026-08-21 09:18:24', '2026-08-21 09:18:24'),
(41, 2, 'Colonel Tran Van Thang', 'Deputy General Director', NULL, NULL, '2026-08-21 09:18:24', '2026-08-21 09:18:24'),
(42, 1, 'Đại tá Trần Văn Thắng', 'Phó Tổng Giám Đốc', NULL, NULL, '2026-08-21 09:49:54', '2026-08-21 09:49:54'),
(42, 2, 'Colonel Tran Van Thang', 'Deputy General Director', NULL, NULL, '2026-08-21 09:49:54', '2026-08-21 09:49:54'),
(43, 1, 'Đại tá Trần Văn Thắng', 'Phó Tổng Giám Đốc', NULL, NULL, '2026-08-21 10:12:29', '2026-08-21 10:12:29'),
(43, 2, 'Colonel Tran Van Thang', 'Deputy General Director', NULL, NULL, '2026-08-21 10:12:29', '2026-08-21 10:12:29');

-- --------------------------------------------------------
-- Table structure for `oc_leadership_member_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_leadership_member_translations`;
CREATE TABLE `oc_leadership_member_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `member_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `fullname` VARCHAR(255) NOT NULL,
  `position` VARCHAR(255) NOT NULL,
  `bio` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_leadership_member_translations` (86 records)
INSERT INTO `oc_leadership_member_translations` (`id`, `member_id`, `locale`, `fullname`, `position`, `bio`, `created_at`, `updated_at`) VALUES
(1, 1, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(2, 1, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(3, 2, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(4, 2, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(5, 3, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(6, 3, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(25, 4, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(26, 4, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(51, 5, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(52, 5, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(83, 6, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(84, 6, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(121, 7, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(122, 7, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(165, 8, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(166, 8, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(215, 9, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(216, 9, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(271, 10, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(272, 10, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(333, 11, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(334, 11, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(401, 12, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(402, 12, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(475, 13, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(476, 13, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(555, 14, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(556, 14, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(613, 15, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(614, 15, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(621, 16, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(622, 16, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(635, 17, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(636, 17, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(655, 18, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(656, 18, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(681, 19, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 10:41:01', '2026-08-20 10:41:01'),
(682, 19, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 10:41:01', '2026-08-20 10:41:01'),
(713, 20, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(714, 20, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(751, 21, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(752, 21, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(795, 22, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(796, 22, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(845, 23, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 11:03:30', '2026-08-20 11:03:30'),
(846, 23, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 11:03:30', '2026-08-20 11:03:30'),
(901, 24, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(902, 24, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(963, 25, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 11:40:08', '2026-08-20 11:40:08'),
(964, 25, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 11:40:08', '2026-08-20 11:40:08'),
(1031, 26, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(1032, 26, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(1113, 27, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(1114, 27, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(1217, 28, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(1218, 28, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(1327, 29, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(1328, 29, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(1443, 30, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 12:45:57', '2026-08-20 12:45:57'),
(1444, 30, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 12:45:57', '2026-08-20 12:45:57'),
(1565, 31, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(1566, 31, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(1693, 32, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-20 12:49:08', '2026-08-20 12:49:08'),
(1694, 32, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-20 12:49:08', '2026-08-20 12:49:08'),
(1783, 33, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(1784, 33, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(1789, 34, 'vi', 'Nguyễn Tuấn Dũng', 'Lãnh đạo', 'test', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1790, 34, 'en', 'test', 'Lãnh đạo', 'tes', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1791, 35, 'vi', 'Nguyễn Văn Bản', 'Lãnh đạo', 'test', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1792, 35, 'en', 'test', 'Lãnh đạo', 'test', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1793, 36, 'vi', 'Từ Thị Hồng Ngọc', 'Lãnh đạo', 'test', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1794, 36, 'en', 'test', 'Lãnh đạo', 'test', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1795, 37, 'vi', 'Nguyễn Đình chức', 'Lãnh đạo', 'test', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1796, 37, 'en', 'test', 'Lãnh đạo', 'test', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1797, 38, 'vi', 'Sầm Anh Đào', 'Lãnh đạo', 'test', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1798, 38, 'en', 'test', 'Lãnh đạo', 'test', '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1799, 39, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1800, 39, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(1837, 40, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(1838, 40, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(1881, 41, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(1882, 41, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(1931, 42, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-21 09:49:58', '2026-08-21 09:49:58'),
(1932, 42, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-21 09:49:58', '2026-08-21 09:49:58'),
(1987, 43, 'vi', 'Đại tá Trần Văn Thắng', 'Lãnh đạo', NULL, '2026-08-21 10:12:32', '2026-08-21 10:12:32'),
(1988, 43, 'en', 'Colonel Tran Van Thang', 'Lãnh đạo', NULL, '2026-08-21 10:12:32', '2026-08-21 10:12:32');

-- --------------------------------------------------------
-- Table structure for `oc_leadership_members`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_leadership_members`;
CREATE TABLE `oc_leadership_members` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `avatar_id` INT DEFAULT NULL,
  `military_rank` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_leadership_members` (43 records)
INSERT INTO `oc_leadership_members` (`id`, `avatar_id`, `military_rank`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Đại tá', 0, 0, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(2, NULL, 'Đại tá', 0, 0, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(3, NULL, 'Đại tá', 0, 0, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(4, NULL, 'Đại tá', 0, 0, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(5, NULL, 'Đại tá', 0, 0, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(6, NULL, 'Đại tá', 0, 0, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(7, NULL, 'Đại tá', 0, 0, '2026-08-18 16:19:43', '2026-08-18 16:19:43'),
(8, NULL, 'Đại tá', 0, 0, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(9, NULL, 'Đại tá', 0, 0, '2026-08-19 09:36:21', '2026-08-19 09:36:21'),
(10, NULL, 'Đại tá', 0, 0, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(11, NULL, 'Đại tá', 0, 0, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(12, NULL, 'Đại tá', 0, 0, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(13, NULL, 'Đại tá', 0, 0, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(14, NULL, 'Đại tá', 0, 0, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(15, NULL, 'Đại tá', 0, 0, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(16, NULL, 'Đại tá', 0, 0, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(17, NULL, 'Đại tá', 0, 0, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(18, NULL, 'Đại tá', 0, 0, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(19, NULL, 'Đại tá', 0, 0, '2026-08-20 10:41:01', '2026-08-20 10:41:01'),
(20, NULL, 'Đại tá', 0, 0, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(21, NULL, 'Đại tá', 0, 0, '2026-08-20 10:58:54', '2026-08-20 10:58:54'),
(22, NULL, 'Đại tá', 0, 0, '2026-08-20 10:59:54', '2026-08-20 10:59:54'),
(23, NULL, 'Đại tá', 0, 0, '2026-08-20 11:03:30', '2026-08-20 11:03:30'),
(24, NULL, 'Đại tá', 0, 0, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(25, NULL, 'Đại tá', 0, 0, '2026-08-20 11:40:08', '2026-08-20 11:40:08'),
(26, NULL, 'Đại tá', 0, 0, '2026-08-20 11:41:38', '2026-08-20 11:41:38'),
(27, NULL, 'Đại tá', 0, 0, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(28, NULL, 'Đại tá', 0, 0, '2026-08-20 11:57:38', '2026-08-20 11:57:38'),
(29, NULL, 'Đại tá', 0, 0, '2026-08-20 12:19:05', '2026-08-20 12:19:05'),
(30, NULL, 'Đại tá', 0, 0, '2026-08-20 12:45:57', '2026-08-20 12:45:57'),
(31, NULL, 'Đại tá', 0, 0, '2026-08-20 12:47:55', '2026-08-20 12:47:55'),
(32, NULL, 'Đại tá', 0, 0, '2026-08-20 12:49:08', '2026-08-20 12:49:08'),
(33, NULL, 'Đại tá', 0, 0, '2026-08-21 08:39:50', '2026-08-21 08:39:50'),
(34, NULL, 'Đại tá', 3, 1, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(35, NULL, 'Đại tá', 2, 1, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(36, NULL, 'Đại tá', 1, 1, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(37, NULL, 'Đại tá', 0, 1, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(38, NULL, 'Đại tá', 4, 1, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(39, NULL, 'Đại tá', 0, 0, '2026-08-21 09:02:49', '2026-08-21 09:02:49'),
(40, NULL, 'Đại tá', 0, 0, '2026-08-21 09:07:02', '2026-08-21 09:07:02'),
(41, NULL, 'Đại tá', 0, 0, '2026-08-21 09:18:26', '2026-08-21 09:18:26'),
(42, NULL, 'Đại tá', 0, 0, '2026-08-21 09:49:58', '2026-08-21 09:49:58'),
(43, NULL, 'Đại tá', 0, 0, '2026-08-21 10:12:32', '2026-08-21 10:12:32');

-- --------------------------------------------------------
-- Table structure for `oc_media`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_media`;
CREATE TABLE `oc_media` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `uuid` VARCHAR(255) NOT NULL,
  `disk` VARCHAR(255) NOT NULL DEFAULT 'public',
  `file_path` VARCHAR(255) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(255) NOT NULL DEFAULT 'application/octet-stream',
  `file_size` INT NOT NULL DEFAULT '0',
  `width` INT DEFAULT NULL,
  `height` INT DEFAULT NULL,
  `alt_text` VARCHAR(255) DEFAULT NULL,
  `title` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_media` (139 records)
INSERT INTO `oc_media` (`id`, `uuid`, `disk`, `file_path`, `file_name`, `mime_type`, `file_size`, `width`, `height`, `alt_text`, `title`, `created_at`, `updated_at`) VALUES
(2, 'c1947648-9ac4-415d-b8de-9abea6847f05', 'public', 'images/test.jpg', 'test.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(3, 'c1b33d12-7272-4299-b050-1769465a0f61', 'public', 'images/news/sample.jpg', 'sample.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(22, '178a662f-292a-48e0-b6ad-5a9dbe0965b9', 'public', 'https://company59.vn/pictures/cache/projects/civil/project-03/2-100x100.jpg', '2-100x100.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(23, 'a1751f08-7463-4550-8583-7c1321572838', 'public', 'images/hero_military_hq.png', 'hero_military_hq.png', 'image/png', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(24, '5459ca46-16ad-43ea-8a3c-c81bdd37c6d7', 'public', 'images/drone_construction_site.png', 'drone_construction_site.png', 'image/png', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(25, '9461d80a-6fc6-4645-941e-0e2edf601b22', 'public', 'images/industrial_park_infra.png', 'industrial_park_infra.png', 'image/png', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(26, '863c9869-795a-4c2d-adb7-6d004eade09b', 'public', 'https://company59.vn/pictures/background/bg1.jpg', 'bg1.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(27, 'f98f73a3-1ad1-4521-a293-da7bbafd690d', 'public', 'https://company59.vn/pictures/cache/projects/infrastructure/project-01/1-100x100.jpg', '1-100x100.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(28, '6d5953ff-a93b-4777-b2f4-9c798accb018', 'public', 'https://company59.vn/pictures/cache/projects/civil/project-06/2-100x100.jpg', '2-100x100.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(29, '896dfcfb-bfcb-4837-912f-6234ff8422e8', 'public', 'https://company59.vn/pictures/background/bg3.jpg', 'bg3.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(30, 'e50ccf52-a1df-4045-96a0-0e1d37a2f788', 'public', 'https://company59.vn/pictures/news/company/2026/KTDL1.jpg', 'KTDL1.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(31, '3da61c0b-6d94-4f12-a138-30d747c84eaf', 'public', 'https://company59.vn/pictures/news/company/pick2026.jpg', 'pick2026.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(32, '9106d15b-b01c-40cb-a402-88a5b326e26a', 'public', 'https://company59.vn/pictures/news/company/2026/teambuild2.jpg', 'teambuild2.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(42, 'e7854794-dc41-49fc-89a9-aed6bf509c90', 'public', 'pictures/test-inv.jpg', 'test-inv.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(50, '875949a6-0eca-4f45-8fff-85e3e13adceb', 'public', 'pictures/cache/projects/civil/project-03/2-100x100.jpg', '2-100x100.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(51, 'fbd984fd-bf4e-4d59-80a3-fc560f85e78f', 'public', 'pictures/background/bg1.jpg', 'bg1.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(52, '6d141cc3-973c-4f1a-abf3-24e742a3e237', 'public', 'pictures/cache/projects/infrastructure/project-01/1-100x100.jpg', '1-100x100.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(53, '458efc9b-afa5-475f-9fb6-b330f213b12f', 'public', 'pictures/cache/projects/civil/project-06/2-100x100.jpg', '2-100x100.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(54, '1537a70a-1c85-427b-a261-a9c22777ad19', 'public', 'pictures/background/bg3.jpg', 'bg3.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(55, '68107cae-d792-42e2-83ab-c04656dd5a55', 'public', 'pictures/news/company/2026/KTDL1.jpg', 'KTDL1.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(56, '8d5cb2cb-a9be-483d-a412-9d1c615bb42d', 'public', 'pictures/news/company/pick2026.jpg', 'pick2026.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(57, '2c667780-7338-4b46-b680-a700c1642589', 'public', 'pictures/news/company/2026/teambuild2.jpg', 'teambuild2.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(75, 'c7044c74-6977-41c5-b870-9a5a53be8efc', 'public', 'images/hero/hero_banner_defense_hq.jpg', 'hero_banner_defense_hq.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(76, '8d1c3afb-33e7-4ec4-afdc-895865c46586', 'public', 'images/hero/hero-civil-landmark.jpg', 'hero-civil-landmark.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(77, '32d56dd2-68ba-4bb6-ac7e-60c59ed82e04', 'public', 'images/hero/hero_banner_civil_landmark.jpg', 'hero_banner_civil_landmark.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(78, '177fd470-9d51-43b1-95ce-725b898433cd', 'public', 'images/hero/hero-defense-hq.jpg', 'hero-defense-hq.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(79, '537a868f-4682-4f94-8f9e-2d1e0d1be1f8', 'public', 'images/hero/hero_banner_infrastructure.jpg', 'hero_banner_infrastructure.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(80, 'a814010d-2a50-442a-a98b-83ccbd5d60e1', 'public', 'images/hero/hero-infrastructure.jpg', 'hero-infrastructure.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(81, 'f9e18ce6-2c2f-4ab4-9df8-c5ca746ad9a2', 'public', 'images/hero/hero_banner_esg_safety.jpg', 'hero_banner_esg_safety.jpg', 'image/jpeg', 0, NULL, NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(144, '1aecb625-6df0-4415-81cf-7b27fd484f67', 'public', 'uploads/2026/08/c1cf8d1e-cd96-4e69-8a3f-3be27c6b6aa7.jpg', 'c1cf8d1e-cd96-4e69-8a3f-3be27c6b6aa7.jpg', 'image/jpeg', 8291, 800, 600, 'c1cf8d1e-cd96-4e69-8a3f-3be27c6b6aa7', 'c1cf8d1e-cd96-4e69-8a3f-3be27c6b6aa7', '2026-08-21 09:14:32', '2026-08-21 09:14:32'),
(145, '06032554-cbfd-4677-b692-2f3b9580abda', 'public', 'uploads/2026/08/e150d8ca-520b-4058-af6c-60f4d839d641.jpg', 'e150d8ca-520b-4058-af6c-60f4d839d641.jpg', 'image/jpeg', 8291, 800, 600, 'e150d8ca-520b-4058-af6c-60f4d839d641', 'e150d8ca-520b-4058-af6c-60f4d839d641', '2026-08-21 09:14:32', '2026-08-21 09:14:32'),
(146, 'c004ced6-9111-44b0-9ae5-0133dafeac57', 'public', 'uploads/hero-slides/bg1.jpg', 'bg1.jpg', 'image/jpeg', 703925, 1920, 1124, 'bg1', 'bg1', '2026-08-21 09:14:32', '2026-08-21 09:14:32'),
(147, 'f07d1045-b4af-4eaf-b3a0-dc5171bdf5af', 'public', 'uploads/hero-slides/bg2.jpg', 'bg2.jpg', 'image/jpeg', 681395, 1920, 1124, 'bg2', 'bg2', '2026-08-21 09:14:32', '2026-08-21 09:14:32'),
(148, 'f2fb385e-c828-414f-949f-8d401fe599fc', 'public', 'uploads/hero-slides/bg3.jpg', 'bg3.jpg', 'image/jpeg', 440550, 1920, 1124, 'bg3', 'bg3', '2026-08-21 09:14:32', '2026-08-21 09:14:32'),
(149, '4547a623-141b-47b7-a44b-0c4c32afe495', 'public', 'uploads/hero-slides/bg4.jpg', 'bg4.jpg', 'image/jpeg', 949509, 1366, 800, 'bg4', 'bg4', '2026-08-21 09:14:33', '2026-08-21 09:14:33'),
(150, '4981497c-2b56-4673-9fc9-ed006929abfb', 'public', 'uploads/hero-slides/bg5.jpg', 'bg5.jpg', 'image/jpeg', 858957, 1366, 800, 'bg5', 'bg5', '2026-08-21 09:14:33', '2026-08-21 09:14:33'),
(151, 'ff8eb14c-8c3e-4a6f-bec6-fb7a371f512c', 'public', 'uploads/hero-slides/bg7.jpg', 'bg7.jpg', 'image/jpeg', 590628, 1366, 800, 'bg7', 'bg7', '2026-08-21 09:14:33', '2026-08-21 09:14:33'),
(152, '8c33c804-0e61-450d-9ed1-97dba4b91f83', 'public', 'uploads/hero-slides/slide_1_quoc_phong.jpg', 'slide_1_quoc_phong.jpg', 'image/jpeg', 523628, 1920, 1080, 'slide_1_quoc_phong', 'slide_1_quoc_phong', '2026-08-21 09:14:33', '2026-08-21 09:14:33'),
(153, '03474403-43e9-495d-9642-1953a8d4101f', 'public', 'uploads/hero-slides/slide_1_quoc_phong.webp', 'slide_1_quoc_phong.webp', 'image/webp', 397268, 1920, 1080, 'slide_1_quoc_phong', 'slide_1_quoc_phong', '2026-08-21 09:14:33', '2026-08-21 09:14:33'),
(154, 'c63ad62a-3cbe-49bb-8724-5ced394285fa', 'public', 'uploads/hero-slides/slide_2_so_chi_huy.jpg', 'slide_2_so_chi_huy.jpg', 'image/jpeg', 495533, 1920, 1080, 'slide_2_so_chi_huy', 'slide_2_so_chi_huy', '2026-08-21 09:14:33', '2026-08-21 09:14:33'),
(155, '872e95e3-c7c5-4794-aa81-537439a35191', 'public', 'uploads/hero-slides/slide_2_so_chi_huy.webp', 'slide_2_so_chi_huy.webp', 'image/webp', 387780, 1920, 1080, 'slide_2_so_chi_huy', 'slide_2_so_chi_huy', '2026-08-21 09:14:33', '2026-08-21 09:14:33'),
(156, '89c64b68-eba6-47c2-bc0d-eddb00312ff6', 'public', 'uploads/hero-slides/slide_3_tru_so_59.jpg', 'slide_3_tru_so_59.jpg', 'image/jpeg', 341609, 1920, 1080, 'slide_3_tru_so_59', 'slide_3_tru_so_59', '2026-08-21 09:14:33', '2026-08-21 09:14:33'),
(157, '9eeb3505-5f21-4baf-ad5a-dcf4308facde', 'public', 'uploads/hero-slides/slide_3_tru_so_59.webp', 'slide_3_tru_so_59.webp', 'image/webp', 239068, 1920, 1080, 'slide_3_tru_so_59', 'slide_3_tru_so_59', '2026-08-21 09:14:33', '2026-08-21 09:14:33'),
(158, '13ddebae-39b4-47c7-91c2-833c39747bcc', 'public', 'uploads/hero-slides/slide_4_quy_hoach_drone.jpg', 'slide_4_quy_hoach_drone.jpg', 'image/jpeg', 1048542, 1920, 1080, 'slide_4_quy_hoach_drone', 'slide_4_quy_hoach_drone', '2026-08-21 09:14:34', '2026-08-21 09:14:34'),
(159, '343701d6-3b74-4e1a-922c-c255cda257f8', 'public', 'uploads/hero-slides/slide_4_quy_hoach_drone.webp', 'slide_4_quy_hoach_drone.webp', 'image/webp', 985528, 1920, 1080, 'slide_4_quy_hoach_drone', 'slide_4_quy_hoach_drone', '2026-08-21 09:14:34', '2026-08-21 09:14:34'),
(160, '01c4bb87-7d23-4e7f-9b2f-e96322098730', 'public', 'uploads/hero-slides/slide_5_tong_the_bqp.jpg', 'slide_5_tong_the_bqp.jpg', 'image/jpeg', 921106, 1920, 1080, 'slide_5_tong_the_bqp', 'slide_5_tong_the_bqp', '2026-08-21 09:14:34', '2026-08-21 09:14:34'),
(161, 'be2fbf95-e7ce-4730-b8b4-8072923d9491', 'public', 'uploads/hero-slides/slide_5_tong_the_bqp.webp', 'slide_5_tong_the_bqp.webp', 'image/webp', 842396, 1920, 1080, 'slide_5_tong_the_bqp', 'slide_5_tong_the_bqp', '2026-08-21 09:14:34', '2026-08-21 09:14:34'),
(162, 'aeecf46b-5897-459f-8669-acbd5429a631', 'public', 'uploads/hero-slides/slide_6_do_thi_tuong_lai.jpg', 'slide_6_do_thi_tuong_lai.jpg', 'image/jpeg', 336701, 1920, 1080, 'slide_6_do_thi_tuong_lai', 'slide_6_do_thi_tuong_lai', '2026-08-21 09:14:34', '2026-08-21 09:14:34'),
(163, '5c81d851-fae6-4cc2-a899-9cbfac8b274d', 'public', 'uploads/hero-slides/slide_6_do_thi_tuong_lai.webp', 'slide_6_do_thi_tuong_lai.webp', 'image/webp', 219984, 1920, 1080, 'slide_6_do_thi_tuong_lai', 'slide_6_do_thi_tuong_lai', '2026-08-21 09:14:34', '2026-08-21 09:14:34'),
(164, 'f6a32da3-9b9f-427f-a10d-3d4971307345', 'public', 'uploads/images/about/2026/08/r8XnfRGeSS8QphHLUEXA.webp', 'r8XnfRGeSS8QphHLUEXA.webp', 'image/webp', 26870, 800, 1067, 'r8XnfRGeSS8QphHLUEXA', 'r8XnfRGeSS8QphHLUEXA', '2026-08-21 09:14:34', '2026-08-21 09:14:34'),
(165, '235611c7-d11a-49ab-9f3a-84d0944db639', 'public', 'uploads/images/hero-slides/2026/08/DfWOhniwSOh4YGlgQ9X5.webp', 'DfWOhniwSOh4YGlgQ9X5.webp', 'image/webp', 265944, 1920, 1124, 'DfWOhniwSOh4YGlgQ9X5', 'DfWOhniwSOh4YGlgQ9X5', '2026-08-21 09:14:34', '2026-08-21 09:14:34'),
(166, '90f4ccd6-a2ea-47b6-95bf-0e9316e7e424', 'public', 'uploads/images/hero-slides/2026/08/NavdIQSFb3IE3DtORXr1.webp', 'NavdIQSFb3IE3DtORXr1.webp', 'image/webp', 265944, 1920, 1124, 'NavdIQSFb3IE3DtORXr1', 'NavdIQSFb3IE3DtORXr1', '2026-08-21 09:14:35', '2026-08-21 09:14:35'),
(167, 'fcbc7526-5a24-4b6d-a7eb-731c0221a158', 'public', 'uploads/images/leadership/2026/08/4KhYxWiq8S00v6cG6TP5.webp', '4KhYxWiq8S00v6cG6TP5.webp', 'image/webp', 11654, 480, 506, '4KhYxWiq8S00v6cG6TP5', '4KhYxWiq8S00v6cG6TP5', '2026-08-21 09:14:35', '2026-08-21 09:14:35'),
(168, 'ffd630d5-bbcf-4fd5-8f3c-1c9bb803f291', 'public', 'uploads/images/leadership/2026/08/DguTKqVcE5pDCUJZxk4t.webp', 'DguTKqVcE5pDCUJZxk4t.webp', 'image/webp', 16700, 480, 480, 'DguTKqVcE5pDCUJZxk4t', 'DguTKqVcE5pDCUJZxk4t', '2026-08-21 09:14:35', '2026-08-21 09:14:35'),
(169, 'bc73f4f2-d7ea-487f-8abd-11aef145d8af', 'public', 'uploads/images/leadership/2026/08/FIXIqG0CXjDfQbx6kmfp.webp', 'FIXIqG0CXjDfQbx6kmfp.webp', 'image/webp', 15846, 480, 480, 'FIXIqG0CXjDfQbx6kmfp', 'FIXIqG0CXjDfQbx6kmfp', '2026-08-21 09:14:35', '2026-08-21 09:14:35'),
(170, 'fed92dba-f900-4ef4-9a81-91d10690e83e', 'public', 'uploads/images/leadership/2026/08/UF1utC63IVinpfUgyOay.webp', 'UF1utC63IVinpfUgyOay.webp', 'image/webp', 8434, 300, 300, 'UF1utC63IVinpfUgyOay', 'UF1utC63IVinpfUgyOay', '2026-08-21 09:14:35', '2026-08-21 09:14:35'),
(171, '1dd4ec9a-22e3-4d5d-b505-b105aafc6c71', 'public', 'uploads/images/leadership/2026/08/YgfJq3iU4U3s0avjjdvR.webp', 'YgfJq3iU4U3s0avjjdvR.webp', 'image/webp', 12412, 480, 480, 'YgfJq3iU4U3s0avjjdvR', 'YgfJq3iU4U3s0avjjdvR', '2026-08-21 09:14:35', '2026-08-21 09:14:35'),
(172, '117718dd-bed1-4d2f-96fc-a04ee4567856', 'public', 'uploads/images/projects/2026/08/gt79yC6LDsBMEtcxOI7i.webp', 'gt79yC6LDsBMEtcxOI7i.webp', 'image/webp', 59802, 900, 446, 'gt79yC6LDsBMEtcxOI7i', 'gt79yC6LDsBMEtcxOI7i', '2026-08-21 09:14:35', '2026-08-21 09:14:35'),
(173, '5c2984e0-c9c0-489d-8c83-bb77000bae63', 'public', 'uploads/images/projects/2026/08/kV2spbxM9sUbzHVycPoR.webp', 'kV2spbxM9sUbzHVycPoR.webp', 'image/webp', 48496, 900, 548, 'kV2spbxM9sUbzHVycPoR', 'kV2spbxM9sUbzHVycPoR', '2026-08-21 09:14:35', '2026-08-21 09:14:35'),
(174, '843518d2-9b9a-404f-be1f-e32803faa58c', 'public', 'uploads/images/projects/2026/08/lHKJRc5i3yqu7FIfwJrt.webp', 'lHKJRc5i3yqu7FIfwJrt.webp', 'image/webp', 19254, 605, 500, 'lHKJRc5i3yqu7FIfwJrt', 'lHKJRc5i3yqu7FIfwJrt', '2026-08-21 09:14:35', '2026-08-21 09:14:35'),
(175, '67e30db8-39ca-4cc2-9b04-7c1b7cdcfab5', 'public', 'uploads/migration_company59/0001_scan0018jpg_Page1.jpg', '0001_scan0018jpg_Page1.jpg', 'image/jpeg', 72070, 816, 1124, '0001_scan0018jpg_Page1', '0001_scan0018jpg_Page1', '2026-08-21 09:14:36', '2026-08-21 09:14:36'),
(176, 'aac62406-bbad-4f43-8457-57e46627a9dd', 'public', 'uploads/migration_company59/0002_1.jpg', '0002_1.jpg', 'image/jpeg', 276839, 1000, 250, '0002_1', '0002_1', '2026-08-21 09:14:36', '2026-08-21 09:14:36'),
(177, '4d17b098-99cf-4db8-aa39-73a551d7c25c', 'public', 'uploads/migration_company59/0003_bg4.jpg', '0003_bg4.jpg', 'image/jpeg', 949509, 1366, 800, '0003_bg4', '0003_bg4', '2026-08-21 09:14:36', '2026-08-21 09:14:36'),
(178, '17a48615-47de-4696-8b72-356c518d1c2d', 'public', 'uploads/migration_company59/0004_Cty.png', '0004_Cty.png', 'image/png', 310200, 516, 290, '0004_Cty', '0004_Cty', '2026-08-21 09:14:36', '2026-08-21 09:14:36'),
(179, '37463abf-23fb-44c2-8bba-253a27520093', 'public', 'uploads/migration_company59/0005_1.jpg', '0005_1.jpg', 'image/jpeg', 152395, 1000, 750, '0005_1', '0005_1', '2026-08-21 09:14:36', '2026-08-21 09:14:36'),
(180, 'd8edf2fd-5d32-469d-a78c-967ee8be5056', 'public', 'uploads/migration_company59/0006_1.jpg', '0006_1.jpg', 'image/jpeg', 320277, 1000, 750, '0006_1', '0006_1', '2026-08-21 09:14:36', '2026-08-21 09:14:36'),
(181, '34caa374-1d3b-485b-a284-31e0688166f2', 'public', 'uploads/migration_company59/0007_video2.jpg', '0007_video2.jpg', 'image/jpeg', 195650, 400, 600, '0007_video2', '0007_video2', '2026-08-21 09:14:36', '2026-08-21 09:14:36'),
(182, '57b45cf2-62c7-4eac-9f11-0d6ce9f137f9', 'public', 'uploads/migration_company59/0008_business.jpg', '0008_business.jpg', 'image/jpeg', 246927, 1000, 200, '0008_business', '0008_business', '2026-08-21 09:14:36', '2026-08-21 09:14:36'),
(183, '895be531-8365-413b-a254-9267a7b694b9', 'public', 'uploads/migration_company59/0009_bg8.jpg', '0009_bg8.jpg', 'image/jpeg', 99020, 1366, 800, '0009_bg8', '0009_bg8', '2026-08-21 09:14:36', '2026-08-21 09:14:36'),
(184, 'f470fd75-7d84-4410-8714-38e7edc8e83f', 'public', 'uploads/migration_company59/0010_sam_20anh_20dao.jpg', '0010_sam_20anh_20dao.jpg', 'image/jpeg', 148422, 1137, 1137, '0010_sam_20anh_20dao', '0010_sam_20anh_20dao', '2026-08-21 09:14:37', '2026-08-21 09:14:37'),
(185, '227ffb43-83f8-4c3b-9cc1-add644a08725', 'public', 'uploads/migration_company59/0011_So_20do_20to_20chuc_20Cong_20ty.jpg', '0011_So_20do_20to_20chuc_20Cong_20ty.jpg', 'image/jpeg', 262633, 1200, 580, '0011_So_20do_20to_20chuc_20Cong_20ty', '0011_So_20do_20to_20chuc_20Cong_20ty', '2026-08-21 09:14:37', '2026-08-21 09:14:37'),
(186, 'b4cc08af-a171-48be-b010-a82b7c86ed03', 'public', 'uploads/migration_company59/0012_c_20Nga.png', '0012_c_20Nga.png', 'image/png', 440237, 546, 664, '0012_c_20Nga', '0012_c_20Nga', '2026-08-21 09:14:37', '2026-08-21 09:14:37'),
(187, '2c85832a-3efe-45b4-810d-f67828141718', 'public', 'uploads/migration_company59/0013_history.jpg', '0013_history.jpg', 'image/jpeg', 210408, 1000, 200, '0013_history', '0013_history', '2026-08-21 09:14:37', '2026-08-21 09:14:37'),
(188, 'd951e54b-a497-470b-bc11-178f7a6e2872', 'public', 'uploads/migration_company59/0014_1.jpg', '0014_1.jpg', 'image/jpeg', 237343, 1000, 750, '0014_1', '0014_1', '2026-08-21 09:14:37', '2026-08-21 09:14:37'),
(189, '16c738b2-3d6c-4156-a50a-d85391caff51', 'public', 'uploads/migration_company59/0015_a_20Ban.png', '0015_a_20Ban.png', 'image/png', 248953, 556, 586, '0015_a_20Ban', '0015_a_20Ban', '2026-08-21 09:14:37', '2026-08-21 09:14:37'),
(190, '4a593aee-8661-4068-93ae-83a86d895893', 'public', 'uploads/migration_company59/0016_Anh_20the_20_1_.png', '0016_Anh_20the_20_1_.png', 'image/png', 249016, 1066, 1066, '0016_Anh_20the_20_1_', '0016_Anh_20the_20_1_', '2026-08-21 09:14:37', '2026-08-21 09:14:37'),
(191, '6df3f8e6-1467-4b9f-8b7b-aab8c5699a02', 'public', 'uploads/migration_company59/0017_2.jpg', '0017_2.jpg', 'image/jpeg', 169231, 1000, 250, '0017_2', '0017_2', '2026-08-21 09:14:37', '2026-08-21 09:14:37'),
(192, 'a169765c-c089-441a-b97d-b76f56a7b3fb', 'public', 'uploads/migration_company59/0018_bg5.jpg', '0018_bg5.jpg', 'image/jpeg', 858957, 1366, 800, '0018_bg5', '0018_bg5', '2026-08-21 09:14:38', '2026-08-21 09:14:38'),
(193, '725b1765-eaa4-4dfc-9be9-0d53e2a3aebc', 'public', 'uploads/migration_company59/0019_hc_chien_cong3.jpg', '0019_hc_chien_cong3.jpg', 'image/jpeg', 75910, 250, 350, '0019_hc_chien_cong3', '0019_hc_chien_cong3', '2026-08-21 09:14:38', '2026-08-21 09:14:38'),
(194, '94ad9230-6e10-4977-8b3c-421ca795ef59', 'public', 'uploads/migration_company59/0020_bg6.jpg', '0020_bg6.jpg', 'image/jpeg', 113138, 1366, 800, '0020_bg6', '0020_bg6', '2026-08-21 09:14:38', '2026-08-21 09:14:38'),
(195, 'b68f455a-622a-43a5-b100-3bb7d1e190de', 'public', 'uploads/migration_company59/0021_1.jpg', '0021_1.jpg', 'image/jpeg', 211208, 1000, 751, '0021_1', '0021_1', '2026-08-21 09:14:38', '2026-08-21 09:14:38'),
(196, '408f0f7c-23bb-4183-85e5-d84b5a0b937b', 'public', 'uploads/migration_company59/0022_logo-vi-m.png', '0022_logo-vi-m.png', 'image/png', 2370, 80, 80, '0022_logo-vi-m', '0022_logo-vi-m', '2026-08-21 09:14:38', '2026-08-21 09:14:38'),
(197, 'a8b4b2c4-b719-4d6a-8bce-907f06766b37', 'public', 'uploads/migration_company59/0023_value.jpg', '0023_value.jpg', 'image/jpeg', 218323, 1000, 200, '0023_value', '0023_value', '2026-08-21 09:14:38', '2026-08-21 09:14:38'),
(198, '076ff9d5-8f9c-459f-81e8-641a29d43eb4', 'public', 'uploads/migration_company59/0024_video.jpg', '0024_video.jpg', 'image/jpeg', 217785, 400, 600, '0024_video', '0024_video', '2026-08-21 09:14:39', '2026-08-21 09:14:39'),
(199, 'b7224031-cb62-4a3e-9f64-6762114a8441', 'public', 'uploads/migration_company59/0025_scan0017jpg_Page1.jpg', '0025_scan0017jpg_Page1.jpg', 'image/jpeg', 124789, 816, 1124, '0025_scan0017jpg_Page1', '0025_scan0017jpg_Page1', '2026-08-21 09:14:39', '2026-08-21 09:14:39'),
(200, 'f7f9b44d-789d-4e57-b31e-044349bdc9a3', 'public', 'uploads/migration_company59/0026_59_20ONE_20MEMBER_20-_20Q_20-_202025_20-_20tv.png', '0026_59_20ONE_20MEMBER_20-_20Q_20-_202025_20-_20tv.png', 'image/png', 143362, 794, 1123, '0026_59_20ONE_20MEMBER_20-_20Q_20-_202025_20-_20tv', '0026_59_20ONE_20MEMBER_20-_20Q_20-_202025_20-_20tv', '2026-08-21 09:14:39', '2026-08-21 09:14:39'),
(201, '8365f7cb-1fa3-435a-8080-305f92108ad7', 'public', 'uploads/migration_company59/0027_bg7.jpg', '0027_bg7.jpg', 'image/jpeg', 590628, 1366, 800, '0027_bg7', '0027_bg7', '2026-08-21 09:14:39', '2026-08-21 09:14:39'),
(202, 'be6b08fa-a590-495c-b535-4cc02c8387f3', 'public', 'uploads/migration_company59/0028_1.jpg', '0028_1.jpg', 'image/jpeg', 314262, 1000, 750, '0028_1', '0028_1', '2026-08-21 09:14:39', '2026-08-21 09:14:39'),
(203, 'b9429b38-a9c5-4ecf-940f-f44fb380a2b7', 'public', 'uploads/migration_company59/0029_a_20Dung-Photoroom.png', '0029_a_20Dung-Photoroom.png', 'image/png', 335728, 773, 773, '0029_a_20Dung-Photoroom', '0029_a_20Dung-Photoroom', '2026-08-21 09:14:39', '2026-08-21 09:14:39'),
(204, 'b88e9c3b-f4fe-41e6-b516-8435fb9ba75d', 'public', 'uploads/migration_company59/0030_Nguyen123.jpg', '0030_Nguyen123.jpg', 'image/jpeg', 80339, 250, 375, '0030_Nguyen123', '0030_Nguyen123', '2026-08-21 09:14:39', '2026-08-21 09:14:39'),
(205, 'e678e385-b6fa-4cc4-b4ed-af3077473ef8', 'public', 'uploads/migration_company59/0031_scan0017jpg_Page2.jpg', '0031_scan0017jpg_Page2.jpg', 'image/jpeg', 59295, 816, 1124, '0031_scan0017jpg_Page2', '0031_scan0017jpg_Page2', '2026-08-21 09:14:39', '2026-08-21 09:14:39'),
(206, 'f6bbdc86-a515-45d3-b528-65ffb0dc4962', 'public', 'uploads/migration_company59/0032_chi_20Hoa.jpg', '0032_chi_20Hoa.jpg', 'image/jpeg', 13631, 250, 250, '0032_chi_20Hoa', '0032_chi_20Hoa', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(207, 'd4eebd52-800e-4217-a3a3-fb60ce28ca29', 'public', 'uploads/migration_company59/0033_1.jpg', '0033_1.jpg', 'image/jpeg', 548524, 1000, 750, '0033_1', '0033_1', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(208, 'd00f54dd-c247-404d-b282-15971cdccfa8', 'public', 'uploads/migration_company59/0034_Chi_20Van-Photoroom.png', '0034_Chi_20Van-Photoroom.png', 'image/png', 442138, 656, 658, '0034_Chi_20Van-Photoroom', '0034_Chi_20Van-Photoroom', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(209, '86edb3a1-be2f-4b94-89c9-76389a2c8419', 'public', 'uploads/migration_company59/0035_2.jpg', '0035_2.jpg', 'image/jpeg', 174596, 1000, 220, '0035_2', '0035_2', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(210, 'f4e1edbf-0eb1-4d59-b274-45839682f8f4', 'public', 'uploads/migration_company59/0036_scan0017jpg_Page3.jpg', '0036_scan0017jpg_Page3.jpg', 'image/jpeg', 282836, 816, 1124, '0036_scan0017jpg_Page3', '0036_scan0017jpg_Page3', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(211, '6f7b403d-f93d-42d2-826d-d8b3c2719377', 'public', 'uploads/migration_company59/0037_hc_bao_ve_to_quoc3.jpg', '0037_hc_bao_ve_to_quoc3.jpg', 'image/jpeg', 76813, 180, 385, '0037_hc_bao_ve_to_quoc3', '0037_hc_bao_ve_to_quoc3', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(212, '7e9e4ca8-acad-4511-b212-7d4b5dad19df', 'public', 'uploads/migration_company59/0038_1.jpg', '0038_1.jpg', 'image/jpeg', 242821, 1000, 750, '0038_1', '0038_1', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(213, '714b6182-5839-45a0-9927-4ff6efe0e850', 'public', 'uploads/migration_company59/0039_1.jpg', '0039_1.jpg', 'image/jpeg', 352688, 1000, 750, '0039_1', '0039_1', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(214, '22282193-ccec-49e8-88aa-380bfedf5f32', 'public', 'uploads/migration_company59/0040_1.jpg', '0040_1.jpg', 'image/jpeg', 289705, 1000, 750, '0040_1', '0040_1', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(215, '723ed386-1888-468c-891e-fa64146f450c', 'public', 'uploads/migration_company59/0041_tuan_20678-Photoroom.png', '0041_tuan_20678-Photoroom.png', 'image/png', 198160, 472, 472, '0041_tuan_20678-Photoroom', '0041_tuan_20678-Photoroom', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(216, 'c000dc93-cc90-4c50-ad76-82ad1e350d0c', 'public', 'uploads/migration_company59/0042_a_20Ly.jpg', '0042_a_20Ly.jpg', 'image/jpeg', 15597, 250, 250, '0042_a_20Ly', '0042_a_20Ly', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(217, 'e833748c-af07-4672-b2db-0e69958407be', 'public', 'uploads/migration_company59/0043_1.jpg', '0043_1.jpg', 'image/jpeg', 329329, 1000, 750, '0043_1', '0043_1', '2026-08-21 09:14:40', '2026-08-21 09:14:40'),
(218, '2469631c-ee89-43ca-9c52-8c2cd7987eae', 'public', 'uploads/migration_company59/0044_2-100x100.jpg', '0044_2-100x100.jpg', 'image/jpeg', 8828, 100, 100, '0044_2-100x100', '0044_2-100x100', '2026-08-21 09:14:41', '2026-08-21 09:14:41'),
(219, '6de41f1c-4dea-4043-8289-a4d4b425b13f', 'public', 'uploads/migration_company59/0045_a_20Phong.png', '0045_a_20Phong.png', 'image/png', 281941, 529, 565, '0045_a_20Phong', '0045_a_20Phong', '2026-08-21 09:14:41', '2026-08-21 09:14:41'),
(220, 'a0de7728-809a-46cb-9645-9e4723059d88', 'public', 'uploads/migration_company59/0046_Khiem.jpg', '0046_Khiem.jpg', 'image/jpeg', 190023, 1024, 1024, '0046_Khiem', '0046_Khiem', '2026-08-21 09:14:41', '2026-08-21 09:14:41'),
(221, 'e43c7420-379a-4e2e-92ec-6469077b2672', 'public', 'uploads/migration_company59/0047_220f8ff11954d70a8e45.jpg', '0047_220f8ff11954d70a8e45.jpg', 'image/jpeg', 16873, 300, 300, '0047_220f8ff11954d70a8e45', '0047_220f8ff11954d70a8e45', '2026-08-21 09:14:41', '2026-08-21 09:14:41'),
(222, '5865858f-aff3-42a8-8276-ea3c20dd8e09', 'public', 'uploads/migration_company59/0048_bg2.jpg', '0048_bg2.jpg', 'image/jpeg', 681395, 1920, 1124, '0048_bg2', '0048_bg2', '2026-08-21 09:14:41', '2026-08-21 09:14:41'),
(223, '746dc88a-d8d0-49dc-97d5-dd51ca0646ad', 'public', 'uploads/migration_company59/0049_bg3.jpg', '0049_bg3.jpg', 'image/jpeg', 440550, 1920, 1124, '0049_bg3', '0049_bg3', '2026-08-21 09:14:41', '2026-08-21 09:14:41'),
(224, 'f22b3065-c380-403d-855e-bb53ffc81f9f', 'public', 'uploads/migration_company59/0050_3.jpg', '0050_3.jpg', 'image/jpeg', 284152, 1000, 220, '0050_3', '0050_3', '2026-08-21 09:14:41', '2026-08-21 09:14:41'),
(225, '4da88e0c-26b0-4a90-97ef-591dd5420559', 'public', 'uploads/migration_company59/0051_hc_chien_cong2.jpg', '0051_hc_chien_cong2.jpg', 'image/jpeg', 67465, 250, 350, '0051_hc_chien_cong2', '0051_hc_chien_cong2', '2026-08-21 09:14:41', '2026-08-21 09:14:41'),
(226, 'ff44f81a-ece0-4a40-a177-80dec8f3234b', 'public', 'uploads/migration_company59/0052_loadx.gif', '0052_loadx.gif', 'image/gif', 4474, 50, 50, '0052_loadx', '0052_loadx', '2026-08-21 09:14:41', '2026-08-21 09:14:41'),
(227, 'ddce7bcc-8e4e-4ed8-92d4-68d4ca30fc0d', 'public', 'uploads/migration_company59/0053_5.jpg', '0053_5.jpg', 'image/jpeg', 159336, 1000, 220, '0053_5', '0053_5', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(228, '92533076-8ffb-41b1-b8e2-99e228481fba', 'public', 'uploads/migration_company59/0054_1.jpg', '0054_1.jpg', 'image/jpeg', 289132, 1000, 750, '0054_1', '0054_1', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(229, 'ea0b1605-a53e-49d4-8227-4c0482f3ed79', 'public', 'uploads/migration_company59/0055_1.jpg', '0055_1.jpg', 'image/jpeg', 302355, 1000, 750, '0055_1', '0055_1', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(230, '889e8469-731e-49e4-8757-17e999e70b1b', 'public', 'uploads/migration_company59/0056_4.jpg', '0056_4.jpg', 'image/jpeg', 264038, 1000, 220, '0056_4', '0056_4', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(231, '255343bf-754c-49ca-8e8d-0310f8ff35f2', 'public', 'uploads/migration_company59/0057_1.jpg', '0057_1.jpg', 'image/jpeg', 623377, 1000, 750, '0057_1', '0057_1', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(232, '38e62eda-fe52-439f-870c-d0116d7c6242', 'public', 'uploads/migration_company59/0058_hcmcons1.jpg', '0058_hcmcons1.jpg', 'image/jpeg', 96970, 690, 460, '0058_hcmcons1', '0058_hcmcons1', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(233, '65d5111b-4e41-45d2-8178-c5f4faf51d33', 'public', 'uploads/migration_company59/0059_DH_20TDQT_2024_20_4_.jpg', '0059_DH_20TDQT_2024_20_4_.jpg', 'image/jpeg', 292277, 1280, 853, '0059_DH_20TDQT_2024_20_4_', '0059_DH_20TDQT_2024_20_4_', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(234, '0cec8de2-b5f8-4d42-8f65-f2e0e9b0457f', 'public', 'uploads/migration_company59/0060_1.jpg', '0060_1.jpg', 'image/jpeg', 248709, 1000, 750, '0060_1', '0060_1', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(235, '1d7a4720-2a4b-4c54-8659-f6b469b5ee2e', 'public', 'uploads/migration_company59/0061_1.jpg', '0061_1.jpg', 'image/jpeg', 236895, 1000, 220, '0061_1', '0061_1', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(236, 'de586420-9d5d-4347-8135-79ea3883041b', 'public', 'uploads/migration_company59/0062_2-100x100.jpg', '0062_2-100x100.jpg', 'image/jpeg', 10196, 100, 100, '0062_2-100x100', '0062_2-100x100', '2026-08-21 09:14:42', '2026-08-21 09:14:42'),
(237, 'ec8886a6-7593-42cc-a46b-0d36e30b7db3', 'public', 'uploads/migration_company59/0063_1.jpg', '0063_1.jpg', 'image/jpeg', 211708, 1000, 750, '0063_1', '0063_1', '2026-08-21 09:14:43', '2026-08-21 09:14:43'),
(238, '6d4ed7ee-7b70-4376-83af-728bcd02f19a', 'public', 'uploads/migration_company59/0064_5pn25.jpg', '0064_5pn25.jpg', 'image/jpeg', 323875, 1255, 706, '0064_5pn25', '0064_5pn25', '2026-08-21 09:14:43', '2026-08-21 09:14:43'),
(239, '903acfb0-1ce2-4cbf-9d74-c7d92a0ab7e2', 'public', 'uploads/migration_company59/0065_teambuild2.jpg', '0065_teambuild2.jpg', 'image/jpeg', 435220, 1229, 692, '0065_teambuild2', '0065_teambuild2', '2026-08-21 09:14:43', '2026-08-21 09:14:43'),
(240, '1dcf7c7a-4544-466d-b86e-d43077b96c09', 'public', 'uploads/migration_company59/0066_1-100x100.jpg', '0066_1-100x100.jpg', 'image/jpeg', 8985, 100, 100, '0066_1-100x100', '0066_1-100x100', '2026-08-21 09:14:43', '2026-08-21 09:14:43'),
(241, '4380c692-2ce3-4baa-b5fb-72bc82999845', 'public', 'uploads/migration_company59/0067_pick2026.jpg', '0067_pick2026.jpg', 'image/jpeg', 137458, 819, 463, '0067_pick2026', '0067_pick2026', '2026-08-21 09:14:43', '2026-08-21 09:14:43'),
(242, '64063424-1f24-480a-937e-f997ef0dd0d9', 'public', 'uploads/migration_company59/0068_1.jpg', '0068_1.jpg', 'image/jpeg', 364966, 1000, 750, '0068_1', '0068_1', '2026-08-21 09:14:43', '2026-08-21 09:14:43'),
(243, 'bc2ef0e0-d7c9-4174-ae1b-739ba9d2eecd', 'public', 'uploads/migration_company59/0069_bg1.jpg', '0069_bg1.jpg', 'image/jpeg', 703925, 1920, 1124, '0069_bg1', '0069_bg1', '2026-08-21 09:14:43', '2026-08-21 09:14:43'),
(244, '4f5d755c-661a-4908-b55f-4e1031ac0641', 'public', 'uploads/migration_company59/0070_1.jpg', '0070_1.jpg', 'image/jpeg', 438646, 1000, 750, '0070_1', '0070_1', '2026-08-21 09:14:43', '2026-08-21 09:14:43'),
(245, 'd3a370c1-eb54-4786-b12a-328e8561d416', 'public', 'uploads/migration_company59/0071_KTDL1.jpg', '0071_KTDL1.jpg', 'image/jpeg', 279972, 1028, 578, '0071_KTDL1', '0071_KTDL1', '2026-08-21 09:14:43', '2026-08-21 09:14:43'),
(246, 'c4c140db-d60b-400e-9515-eff3f26308c4', 'public', 'uploads/migration_company59/0072_bg6.jpg', '0072_bg6.jpg', 'image/jpeg', 113138, 1366, 800, '0072_bg6', '0072_bg6', '2026-08-21 09:14:44', '2026-08-21 09:14:44'),
(247, 'f8deff00-a54e-412a-9468-7a8042fd8852', 'public', 'uploads/migration_company59/0073_logo-vi.png', '0073_logo-vi.png', 'image/png', 3947, 195, 62, '0073_logo-vi', '0073_logo-vi', '2026-08-21 09:14:44', '2026-08-21 09:14:44'),
(248, '62d87eb3-ed86-417e-80bd-22377de7667b', 'public', 'uploads/migration_company59/0074_4_20TK2024.jpg', '0074_4_20TK2024.jpg', 'image/jpeg', 311071, 1280, 722, '0074_4_20TK2024', '0074_4_20TK2024', '2026-08-21 09:14:45', '2026-08-21 09:14:45'),
(249, 'cda7b6c1-2d1b-4364-855f-e88e1b9bc088', 'public', 'images/logo-en-m.png', 'logo-en-m.png', 'image/png', 2479, 80, 80, 'logo-en-m', 'logo-en-m', '2026-08-21 09:14:45', '2026-08-21 09:14:45'),
(250, '25a03a84-d1c9-43a5-b465-caa1bb613939', 'public', 'images/logo-en.png', 'logo-en.png', 'image/png', 3990, 195, 62, 'logo-en', 'logo-en', '2026-08-21 09:14:45', '2026-08-21 09:14:45'),
(251, '4efd4f5a-cea5-4be7-9573-f379700f5d24', 'public', 'images/logo-vi-m.png', 'logo-vi-m.png', 'image/png', 2370, 80, 80, 'logo-vi-m', 'logo-vi-m', '2026-08-21 09:14:45', '2026-08-21 09:14:45'),
(252, '94c54eac-47e0-437a-aff0-40105470f0c4', 'public', 'images/logo-vi.png', 'logo-vi.png', 'image/png', 3947, 195, 62, 'logo-vi', 'logo-vi', '2026-08-21 09:14:46', '2026-08-21 09:14:46'),
(253, '75dae506-9d60-4daa-a4c9-e8d4952d7164', 'public', 'images/So do to chuc Cong ty.jpg', 'So do to chuc Cong ty.jpg', 'image/jpeg', 262633, 1200, 580, 'So do to chuc Cong ty', 'So do to chuc Cong ty', '2026-08-21 09:14:46', '2026-08-21 09:14:46');

-- --------------------------------------------------------
-- Table structure for `oc_menu`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_menu`;
CREATE TABLE `oc_menu` (
  `menu_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `parent_id` INT NOT NULL DEFAULT '0',
  `type` VARCHAR(255) NOT NULL DEFAULT 'link',
  `link` VARCHAR(255) DEFAULT NULL,
  `icon_class` VARCHAR(255) DEFAULT NULL,
  `target` VARCHAR(255) NOT NULL DEFAULT '_self',
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`menu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_menu` (15 records)
INSERT INTO `oc_menu` (`menu_id`, `parent_id`, `type`, `link`, `icon_class`, `target`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 0, 'link', 'gioi-thieu', 'fa-solid fa-chevron-down', '_self', 1, 1, '2026-08-14 17:28:42', '2026-08-17 11:06:46'),
(2, 0, 'link', 'cong-ty-thanh-vien', NULL, '_self', 2, 1, '2026-08-14 17:28:43', '2026-08-17 11:06:46'),
(3, 0, 'link', 'cong-trinh', 'fa-solid fa-chevron-down', '_self', 3, 1, '2026-08-14 17:28:44', '2026-08-17 11:06:46'),
(4, 0, 'link', 'du-an-dau-tu', NULL, '_self', 4, 1, '2026-08-14 17:28:46', '2026-08-17 11:06:47'),
(5, 0, 'link', 'tin-tuc', NULL, '_self', 5, 1, '2026-08-14 17:28:46', '2026-08-17 11:06:47'),
(6, 0, 'link', 'tuyen-dung', NULL, '_self', 6, 1, '2026-08-14 17:28:47', '2026-08-17 11:06:47'),
(7, 0, 'link', 'lien-he', NULL, '_self', 7, 1, '2026-08-14 17:28:47', '2026-08-21 10:12:38'),
(101, 1, 'link', 'lich-su-truyen-thong', NULL, '_self', 1, 1, '2026-08-14 17:28:42', '2026-08-17 11:06:46'),
(102, 1, 'link', 'bao-cao-nang-luc', NULL, '_self', 1, 1, '2026-08-14 17:28:43', '2026-08-17 11:06:46'),
(103, 1, 'link', 'ban-lanh-dao', NULL, '_self', 1, 1, '2026-08-14 17:28:43', '2026-08-17 11:06:46'),
(104, 1, 'link', 'nang-luc-thiet-bi', NULL, '_self', 1, 1, '2026-08-14 17:28:43', '2026-08-17 11:06:46'),
(301, 3, 'link', 'cong-trinh?cat=dan-dung', NULL, '_self', 1, 1, '2026-08-14 17:28:44', '2026-08-17 11:06:47'),
(302, 3, 'link', 'cong-trinh?cat=ha-tang', NULL, '_self', 1, 1, '2026-08-14 17:28:44', '2026-08-17 11:06:47'),
(303, 3, 'link', 'cong-trinh?cat=cong-nghiep', NULL, '_self', 1, 1, '2026-08-14 17:28:45', '2026-08-17 11:06:47'),
(304, 3, 'link', 'cong-trinh?cat=quoc-phong', NULL, '_self', 1, 1, '2026-08-14 17:28:46', '2026-08-17 11:06:47');

-- --------------------------------------------------------
-- Table structure for `oc_menu_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_menu_description`;
CREATE TABLE `oc_menu_description` (
  `menu_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`menu_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_menu_description` (30 records)
INSERT INTO `oc_menu_description` (`menu_id`, `language_id`, `name`, `created_at`, `updated_at`) VALUES
(1, 1, 'GIỚI THIỆU', '2026-08-14 17:28:42', '2026-08-14 17:28:42'),
(1, 2, 'ABOUT US', '2026-08-14 17:28:42', '2026-08-14 17:28:42'),
(101, 1, 'Lịch sử truyền thống (1977 - 2026)', '2026-08-14 17:28:42', '2026-08-14 17:28:42'),
(101, 2, 'Traditional History (1977 - 2026)', '2026-08-14 17:28:42', '2026-08-14 17:28:42'),
(102, 1, 'Báo cáo số liệu năng lực', '2026-08-14 17:28:43', '2026-08-14 17:28:43'),
(102, 2, 'Capacity Data Report', '2026-08-14 17:28:43', '2026-08-14 17:28:43'),
(103, 1, 'Ban lãnh đạo', '2026-08-14 17:28:43', '2026-08-14 17:28:43'),
(103, 2, 'Board of Directors', '2026-08-14 17:28:43', '2026-08-14 17:28:43'),
(104, 1, 'Năng lực cơ giới & Thiết bị', '2026-08-14 17:28:43', '2026-08-14 17:28:43'),
(104, 2, 'Machinery & Equipment Capacity', '2026-08-14 17:28:43', '2026-08-14 17:28:43'),
(2, 1, 'ĐƠN VỊ THÀNH VIÊN', '2026-08-14 17:28:43', '2026-08-14 17:28:43'),
(2, 2, 'MEMBER UNITS', '2026-08-14 17:28:44', '2026-08-14 17:28:44'),
(3, 1, 'CÔNG TRÌNH XÂY DỰNG', '2026-08-14 17:28:44', '2026-08-14 17:28:44'),
(3, 2, 'CONSTRUCTION WORKS', '2026-08-14 17:28:44', '2026-08-14 17:28:44'),
(301, 1, 'Công trình Dân dụng', '2026-08-14 17:28:44', '2026-08-20 09:32:49'),
(301, 2, 'Civil Works', '2026-08-14 17:28:44', '2026-08-20 09:32:49'),
(302, 1, 'Hạ tầng Kỹ thuật KCN', '2026-08-14 17:28:45', '2026-08-14 17:28:45'),
(302, 2, 'Industrial Infrastructure', '2026-08-14 17:28:45', '2026-08-14 17:28:45'),
(303, 1, 'Công trình Công nghiệp', '2026-08-14 17:28:45', '2026-08-20 09:36:47'),
(303, 2, 'Industrial Projects', '2026-08-14 17:28:45', '2026-08-20 09:36:47'),
(304, 1, 'Công trình Quốc phòng', '2026-08-14 17:28:46', '2026-08-20 09:37:03'),
(304, 2, 'Defense Works', '2026-08-14 17:28:46', '2026-08-20 09:37:03'),
(4, 1, 'DỰ ÁN ĐẦU TƯ', '2026-08-14 17:28:46', '2026-08-14 17:28:46'),
(4, 2, 'INVESTMENT PROJECTS', '2026-08-14 17:28:46', '2026-08-14 17:28:46'),
(5, 1, 'TIN TỨC', '2026-08-14 17:28:46', '2026-08-14 17:28:46'),
(5, 2, 'NEWS', '2026-08-14 17:28:46', '2026-08-14 17:28:46'),
(6, 1, 'TUYỂN DỤNG', '2026-08-14 17:28:47', '2026-08-14 17:28:47'),
(6, 2, 'CAREERS', '2026-08-14 17:28:47', '2026-08-14 17:28:47'),
(7, 1, 'LIÊN HỆ', '2026-08-14 17:28:47', '2026-08-14 17:28:47'),
(7, 2, 'CONTACT US', '2026-08-14 17:28:47', '2026-08-14 17:28:47');

-- --------------------------------------------------------
-- Table structure for `oc_migrations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_migrations`;
CREATE TABLE `oc_migrations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `migration` VARCHAR(255) NOT NULL,
  `batch` INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_migrations` (34 records)
INSERT INTO `oc_migrations` (`id`, `migration`, `batch`) VALUES
(1, '2019_12_14_000001_create_personal_access_tokens_table', 1),
(2, '2026_08_07_000001_create_oc_language_table', 1),
(3, '2026_08_07_000002_create_oc_setting_table', 1),
(4, '2026_08_07_000003_create_oc_url_alias_description_table', 1),
(5, '2026_08_07_000004_create_oc_menu_tables', 1),
(6, '2026_08_07_000005_create_oc_lang_tables', 1),
(7, '2026_08_07_000006_create_oc_user_table', 1),
(8, '2026_08_07_000007_create_oc_hero_slide_tables', 1),
(9, '2026_08_07_000008_create_oc_video_tables', 1),
(10, '2026_08_07_000009_create_oc_copyright_tables', 1),
(11, '2026_08_07_000010_create_oc_category_tables', 1),
(12, '2026_08_07_000011_create_oc_congtrinhxaydung_tables', 1),
(13, '2026_08_07_000012_create_oc_duandautu_tables', 1),
(14, '2026_08_07_000013_create_oc_congtythanhvien_tables', 1),
(15, '2026_08_07_000014_create_oc_gioithieu_tables', 1),
(16, '2026_08_07_000015_create_oc_leadership_tables', 1),
(17, '2026_08_07_000016_create_oc_equipment_tables', 1),
(18, '2026_08_07_000017_create_oc_history_timeline_tables', 1),
(19, '2026_08_07_000018_create_oc_capacity_report_tables', 1),
(20, '2026_08_07_000019_create_oc_news_tables', 1),
(21, '2026_08_07_000020_create_oc_recruitment_tables', 1),
(22, '2026_08_07_000021_create_oc_contact_table', 1),
(23, '2026_08_07_000022_create_oc_module_table', 1),
(24, '2026_08_14_000001_create_target_media_table', 1),
(25, '2026_08_14_000002_create_target_project_tables', 1),
(26, '2026_08_14_000003_create_target_investment_tables', 1),
(27, '2026_08_14_000004_create_target_news_tables', 1),
(28, '2026_08_14_000005_create_target_career_tables', 1),
(29, '2026_08_14_000006_create_target_contact_tables', 1),
(30, '2026_08_14_000007_create_target_company_profile_tables', 1),
(31, '2026_08_14_000008_create_target_rbac_tables', 1),
(32, '2026_08_14_000009_create_target_redirects_and_seo_tables', 1),
(33, '2026_08_14_000010_create_target_awards_tables', 1),
(34, '2026_08_18_000001_create_audit_logs_table', 2);

-- --------------------------------------------------------
-- Table structure for `oc_module`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_module`;
CREATE TABLE `oc_module` (
  `module_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `frontend` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`module_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_news`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_news`;
CREATE TABLE `oc_news` (
  `news_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `category_id` INT NOT NULL DEFAULT '0',
  `cate` INT NOT NULL DEFAULT '0',
  `image` VARCHAR(255) DEFAULT NULL,
  `image_og` VARCHAR(255) DEFAULT NULL,
  `tinhot` INT NOT NULL DEFAULT '0',
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `viewed` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`news_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_news` (15 records)
INSERT INTO `oc_news` (`news_id`, `category_id`, `cate`, `image`, `image_og`, `tinhot`, `sort_order`, `status`, `viewed`, `created_at`, `updated_at`) VALUES
(1, 5, 0, 'https://company59.vn/pictures/news/company/2026/KTDL1.jpg', NULL, 1, 1, 1, 422, '2026-08-20 08:52:17', '2026-08-21 10:12:40'),
(2, 6, 0, 'https://company59.vn/pictures/news/company/pick2026.jpg', NULL, 0, 2, 1, 684, '2026-08-20 08:52:17', '2026-08-20 12:04:01'),
(3, 6, 0, 'https://company59.vn/pictures/news/company/2026/teambuild2.jpg', NULL, 0, 3, 1, 162, '2026-08-20 08:52:18', '2026-08-20 12:04:11'),
(4, 5, 0, 'images/hero/hero-defense-hq.jpg', NULL, 1, 4, 1, 2109, '2026-08-20 08:52:19', '2026-08-20 09:01:46'),
(5, 5, 0, 'images/hero/hero-infrastructure.jpg', NULL, 0, 5, 1, 1931, '2026-08-20 08:52:19', '2026-08-20 09:01:46'),
(6, 6, 0, 'images/hero/hero-civil-landmark.jpg', NULL, 0, 6, 1, 1476, '2026-08-20 08:52:19', '2026-08-20 09:01:46'),
(7, 5, 0, 'images/hero/hero-defense-hq.jpg', NULL, 1, 7, 1, 2020, '2026-08-20 08:52:20', '2026-08-20 09:01:47'),
(8, 6, 0, 'images/hero/hero-infrastructure.jpg', NULL, 0, 8, 1, 2112, '2026-08-20 08:52:20', '2026-08-21 10:12:40'),
(9, 5, 0, 'images/hero/hero-civil-landmark.jpg', NULL, 0, 9, 1, 1360, '2026-08-20 08:52:20', '2026-08-20 09:01:47'),
(10, 5, 0, 'images/hero/hero-defense-hq.jpg', NULL, 1, 10, 1, 1990, '2026-08-20 08:52:21', '2026-08-20 09:01:47'),
(11, 5, 0, 'images/hero/hero-infrastructure.jpg', NULL, 1, 11, 1, 1700, '2026-08-20 08:52:21', '2026-08-20 09:01:47'),
(12, 6, 0, 'images/hero/hero-civil-landmark.jpg', NULL, 0, 12, 1, 167, '2026-08-20 08:52:21', '2026-08-20 09:01:47'),
(13, 5, 0, 'images/hero/hero-defense-hq.jpg', NULL, 1, 13, 1, 151, '2026-08-20 08:52:22', '2026-08-20 09:01:47'),
(14, 5, 0, 'images/hero/hero-infrastructure.jpg', NULL, 0, 14, 1, 1529, '2026-08-20 08:52:22', '2026-08-20 09:01:47'),
(15, 6, 0, 'images/hero/hero-civil-landmark.jpg', NULL, 0, 15, 1, 1291, '2026-08-20 08:52:22', '2026-08-20 09:01:47');

-- --------------------------------------------------------
-- Table structure for `oc_news_article_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_news_article_translations`;
CREATE TABLE `oc_news_article_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `news_article_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `summary` LONGTEXT DEFAULT NULL,
  `content` LONGTEXT NOT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_news_article_translations` (31 records)
INSERT INTO `oc_news_article_translations` (`id`, `news_article_id`, `locale`, `title`, `summary`, `content`, `meta_title`, `meta_description`, `created_at`, `updated_at`) VALUES
(1, 2, 'vi', 'Tin tức Tổng công ty 59', 'Giới thiệu tin tức', '<p>Nội dung tin tức</p>', NULL, NULL, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(28, 1, 'vi', 'Công ty 59 tổ chức kiểm tra điều lệnh đội ngũ và quản lý bộ đội năm 2026', 'Nhằm duy trì nghiêm nền nếp chính quy, chấp hành kỷ luật Quân đội, Công ty 59 đã tiến hành kiểm tra điều lệnh định kỳ năm 2026 thành công tốt đẹp.', 'Nhằm duy trì nghiêm nền nếp chính quy, chấp hành kỷ luật Quân đội, Công ty 59 đã tiến hành kiểm tra điều lệnh định kỳ năm 2026 thành công tốt đẹp.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(29, 1, 'en', 'Company 59 Conducts 2026 Regular Military Command & Order Inspection', 'Maintaining strict military discipline and order, Company 59 successfully carried out the periodic inspection.', 'Maintaining strict military discipline and order, Company 59 successfully carried out the periodic inspection.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(31, 2, 'en', 'Open Pickleball Tournament Celebrating 49th Anniversary of Company 59', 'Enthusiastic sports competition celebrating 49 years of company tradition.', 'Enthusiastic sports competition celebrating 49 years of company tradition.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(32, 3, 'vi', 'Chương trình giao lưu, Teambuilding 2026 gắn kết tinh thần đồng đội', 'Chuỗi hoạt động giao lưu văn hóa thể thao tạo động lực cho cán bộ chiến sĩ, công nhân viên tiếp tục hoàn thành xuất sắc mọi nhiệm vụ.', 'Chuỗi hoạt động giao lưu văn hóa thể thao tạo động lực cho cán bộ chiến sĩ, công nhân viên tiếp tục hoàn thành xuất sắc mọi nhiệm vụ.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(33, 3, 'en', 'Teambuilding 2026 Strengthening Team Spirit & Solidarity', 'Cultural and sports exchange activities creating motivation for all officers and staff.', 'Cultural and sports exchange activities creating motivation for all officers and staff.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(34, 4, 'vi', 'Công ty 59 vinh dự nhận Bằng khen Bộ Quốc Phòng về thành tích xây dựng công trình trọng điểm 2025', 'Với những thành tích xuất sắc trong xây dựng công trình Quốc phòng, Công ty 59 đã được Bộ Quốc Phòng trao tặng Bằng khen danh giá.', 'Tại buổi lễ tổng kết năm 2025, Công ty 59 - Binh đoàn 11 - Bộ Quốc Phòng đã được Bộ Quốc Phòng trao tặng Bằng khen vì những đóng góp xuất sắc trong lĩnh vực xây dựng công trình trọng điểm Quốc phòng. Đây là sự ghi nhận xứng đáng cho những nỗ lực không mệt mỏi của tập thể cán bộ, chiến sĩ, công nhân viên toàn Công ty trong suốt năm 2025.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(35, 4, 'en', 'Company 59 Honored with Ministry of National Defense Certificate for 2025 Key Project Achievements', 'For outstanding achievements in national defense construction, Company 59 was awarded a prestigious MND Certificate.', 'For outstanding achievements in national defense construction, Company 59 was awarded a prestigious MND Certificate.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(36, 5, 'vi', 'Lễ ký kết hợp đồng xây dựng Sở Chỉ Huy Quân Đoàn tại Tây Nguyên', 'Công ty 59 ký kết hợp đồng mới trị giá hơn 450 tỷ đồng cho công trình Sở Chỉ Huy Quân Đoàn tại khu vực Tây Nguyên.', 'Ngày 15 tháng 3 năm 2026, Công ty 59 đã chính thức ký kết hợp đồng thi công công trình Sở Chỉ Huy Quân Đoàn tại Tây Nguyên với tổng giá trị hợp đồng lên tới hơn 450 tỷ đồng. Đây là một trong những hợp đồng lớn nhất từ trước đến nay của Công ty, khẳng định uy tín và năng lực vượt trội trong lĩnh vực xây dựng công trình quốc phòng.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(37, 5, 'en', 'Contract Signing for Central Highlands Corps Headquarters Construction', 'Company 59 signed a new VND 450 billion contract for the Central Highlands Corps HQ construction project.', 'Company 59 signed a new VND 450 billion contract for the Central Highlands Corps HQ construction project.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(38, 6, 'vi', 'Đảng bộ Công ty 59 tổ chức học tập, quán triệt Nghị quyết Đại hội Đảng lần thứ XIV', 'Toàn thể cán bộ, đảng viên Công ty 59 đã tham gia học tập, quán triệt sâu sắc Nghị quyết Đại hội Đảng toàn quốc lần thứ XIV.', 'Triển khai kế hoạch học tập, quán triệt Nghị quyết Đại hội Đảng toàn quốc lần thứ XIV, Đảng bộ Công ty 59 đã tổ chức 3 buổi học tập tập trung với 100% cán bộ đảng viên tham gia đầy đủ. Các nội dung trọng tâm về xây dựng Đảng vững mạnh về chính trị, tư tưởng, đạo đức, tổ chức và cán bộ được quán triệt sâu sắc.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(39, 6, 'en', 'Company 59 Party Committee Studies 14th National Party Congress Resolution', 'All Party members and officers of Company 59 participated in in-depth study of the 14th National Party Congress Resolution.', 'All Party members and officers of Company 59 participated in in-depth study of the 14th National Party Congress Resolution.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(40, 7, 'vi', 'Công ty 59 hoàn thành vượt tiến độ công trình Trung tâm Huấn Luyện Quân Sự tại Hà Nam', 'Vượt tiến độ 45 ngày, công trình Trung tâm Huấn Luyện Quân Sự tỉnh Hà Nam đã được Công ty 59 bàn giao đúng theo yêu cầu chất lượng của Bộ Quốc Phòng.', 'Với quyết tâm hoàn thành nhiệm vụ trước thời hạn, Công ty 59 đã huy động tối đa lực lượng, phương tiện cơ giới để đẩy nhanh tiến độ thi công công trình Trung tâm Huấn Luyện Quân Sự tỉnh Hà Nam. Kết quả, công trình được bàn giao sớm hơn 45 ngày so với kế hoạch, đáp ứng đầy đủ các tiêu chuẩn chất lượng nghiêm ngặt của Bộ Quốc Phòng.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(41, 7, 'en', 'Company 59 Completes Ha Nam Military Training Center 45 Days Ahead of Schedule', 'The Ha Nam Military Training Center project was delivered 45 days early, meeting all MND quality standards.', 'The Ha Nam Military Training Center project was delivered 45 days early, meeting all MND quality standards.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(42, 8, 'vi', 'Công ty 59 tổ chức Hội thao Thể dục Thể thao chào mừng ngày thành lập Quân Đội Nhân Dân Việt Nam 22/12', 'Hơn 500 cán bộ, chiến sĩ, công nhân viên đã tham gia hội thao thể dục thể thao truyền thống kỷ niệm 82 năm Ngày thành lập QĐND Việt Nam.', 'Nhân kỷ niệm 82 năm Ngày thành lập Quân Đội Nhân Dân Việt Nam (22/12/1944 - 22/12/2026), Công ty 59 đã tổ chức Hội thao Thể dục Thể thao với nhiều môn thi đấu phong phú: bóng đá, bóng chuyền, điền kinh, kéo co và bơi lội. Đây là hoạt động truyền thống quan trọng nhằm nâng cao sức khỏe và gắn kết tinh thần đoàn kết trong toàn Công ty.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(43, 8, 'en', 'Company 59 Sports Festival Celebrating Vietnam People''s Army 82nd Anniversary', 'Over 500 officers, soldiers, and staff participated in the traditional sports festival marking the 82nd Army anniversary.', 'Over 500 officers, soldiers, and staff participated in the traditional sports festival marking the 82nd Army anniversary.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(44, 9, 'vi', 'Khởi công xây dựng Khu Nhà ở Sĩ Quan Quân Đội tại Hà Nội — dự án trị giá 680 tỷ đồng', 'Công ty 59 chính thức khởi công Khu Nhà ở Sĩ Quan Quân Đội tại Hà Nội, một trong những dự án lớn nhất trong lịch sử Công ty với tổng mức đầu tư 680 tỷ đồng.', 'Ngày 10 tháng 5 năm 2026, Công ty 59 đã long trọng tổ chức lễ khởi công xây dựng Khu Nhà ở Sĩ Quan Quân Đội tại Hà Nội. Dự án có tổng mức đầu tư 680 tỷ đồng, quy mô 12 tòa nhà cao tầng với hơn 1.200 căn hộ phục vụ nhu cầu ở của sĩ quan, quân nhân chuyên nghiệp đang công tác tại Hà Nội.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(45, 9, 'en', 'Groundbreaking Ceremony for Military Officer Housing Complex in Hanoi — VND 680 Billion Project', 'Company 59 officially broke ground on Hanoi''s Military Officer Housing Complex, one of the company''s largest projects at VND 680 billion.', 'Company 59 officially broke ground on Hanoi''s Military Officer Housing Complex, one of the company''s largest projects at VND 680 billion.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(46, 10, 'vi', 'Công ty 59 đón nhận chứng nhận Công Trình Xanh LEED Gold cho Dự án Sở Chỉ Huy Quân Đoàn', 'Dự án Sở Chỉ Huy Quân Đoàn do Công ty 59 làm tổng thầu chính thức đạt chứng chỉ LEED Gold quốc tế về tiết kiệm năng lượng và công trình bền vững.', 'Tại hội nghị Phát triển Bền vững ngành Xây dựng, Công ty 59 đã vinh dự đón nhận chứng nhận Công trình Xanh LEED Gold từ Hội đồng Công trình Xanh Quốc tế. Đây là công trình quốc phòng đầu tiên tại Việt Nam áp dụng trọn vẹn giải pháp pin mặt trời áp mái, thu hồi nước mưa và vật liệu bê tông xỉ không nung giảm 30% phát thải carbon.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(47, 10, 'en', 'Company 59 Receives LEED Gold Green Building Certification for Corps HQ Project', 'The Corps Headquarters Project constructed by Company 59 has officially achieved international LEED Gold certification for energy efficiency.', 'The Corps Headquarters Project constructed by Company 59 has officially achieved international LEED Gold certification for energy efficiency.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(48, 11, 'vi', 'Bàn giao công trình Bệnh viện Quân Dân Y 59 vượt tiến độ 60 ngày tại Quân khu 4', 'Bệnh viện Quân Dân Y quy mô 500 giường bệnh đạt tiêu chuẩn quốc gia đã được Công ty 59 hoàn thiện và bàn giao sớm 2 tháng.', 'Công trình Bệnh viện Quân Dân Y 59 tại Quân khu 4 có tổng mức đầu tư 520 tỷ đồng, diện tích sàn 32.000 m². Nhờ áp dụng công nghệ cốp pha nhôm và quản lý chất lượng ISO 9001:2015, toàn bộ các hạng mục phòng mổ áp lực âm, khu điều trị nội trú và hạ tầng kỹ thuật đã hoàn thành xuất sắc vượt tiến độ 60 ngày.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(49, 11, 'en', 'Company 59 Delivers Military-Civilian Hospital 60 Days Ahead of Schedule in Military Region 4', 'The 500-bed Military-Civilian Hospital meeting national standards was completed and handed over 2 months early.', 'The 500-bed Military-Civilian Hospital meeting national standards was completed and handed over 2 months early.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(50, 12, 'vi', 'Đoàn thanh niên Công ty 59 tổ chức chiến dịch tình nguyện Mùa hè xanh hỗ trợ xây dựng điểm trường vùng cao', 'Hơn 80 đoàn viên, kỹ sư trẻ Công ty 59 trực tiếp tham gia thiết kế và xây dựng 2 điểm trường kiên cố cho học sinh vùng cao biên giới.', 'Phát huy tinh thần bộ đội Cụ Hồ, Đoàn cơ sở Công ty 59 đã vận động quyên góp và cử đội ngũ kỹ sư trẻ lên vùng cao biên giới Tây Bắc. Trong 1 tháng chiến dịch, đội ngũ đã hoàn thành 6 phòng học khang trang, 1 nhà ăn bán trú và sân chơi an toàn cho các em học sinh nghèo.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(51, 12, 'en', 'Company 59 Youth Union Organizes Green Summer Campaign to Build Mountain Schools', 'Over 80 young engineers and youth union members directly designed and built 2 solid schools for border highland students.', 'Over 80 young engineers and youth union members directly designed and built 2 solid schools for border highland students.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(52, 13, 'vi', 'Hội nghị ứng dụng công nghệ BIM và Trắc đạc bay không người lái (Drone 4K) trong thi công hạ tầng 2026', 'Công ty 59 đẩy mạnh số hóa toàn diện quy trình khảo sát địa hình và kiểm soát tiến độ công trường bằng mô hình 3D BIM kết hợp Drone quét Lidar.', 'Tại hội thảo khoa học công nghệ, Ban Kỹ thuật Công ty 59 đã báo cáo kết quả triển khai hệ thống quản lý công trường số. Việc áp dụng flycam trắc đạc 4K và phần mềm BIM 5D giúp phát hiện sớm xung đột kết cấu, giảm 15% thời gian xử lý hiện trường và kiểm soát chi phí thi công chính xác 99.8%.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(53, 13, 'en', 'Conference on BIM Technology and 4K Drone Aerial Surveying in Infrastructure Construction 2026', 'Company 59 accelerates digital transformation with 3D BIM models and 4K Lidar Drone surveying across all major worksites.', 'Company 59 accelerates digital transformation with 3D BIM models and 4K Lidar Drone surveying across all major worksites.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(54, 14, 'vi', 'Ký kết hợp tác đào tạo và chuyển giao công nghệ vật liệu mới với Học viện Kỹ thuật Quân sự', 'Hợp tác chiến lược giữa Công ty 59 và Học viện KTQS nhằm nghiên cứu sản xuất bê tông cường độ siêu cao UHPC và vật liệu chống thấm đặc chủng.', 'Biên bản ghi nhớ hợp tác chiến lược giai đoạn 2026 - 2030 tập trung vào việc nghiên cứu công nghệ vật liệu xây dựng đặc chủng cho công trình quốc phòng ven biển, công sự ngầm và cấu kiện đúc sẵn lắp ghép nhanh, nâng cao năng lực cạnh tranh của Công ty 59 trong thời kỳ công nghiệp hóa.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(55, 14, 'en', 'Strategic Agreement on Training and New Material Technology Transfer with Military Technical Academy', 'Cooperation on researching ultra-high-performance concrete (UHPC) and specialized defensive materials.', 'Cooperation on researching ultra-high-performance concrete (UHPC) and specialized defensive materials.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(56, 15, 'vi', 'Công đoàn Công ty 59 phát động đợt thi đua cao điểm 90 ngày đêm hoàn thành vượt mức kế hoạch 2026', 'Khí thế thi đua sôi nổi tại tất cả các ban chỉ huy công trường nhằm lập thành tích chào mừng các ngày lễ lớn của Quân đội.', 'Công đoàn Công ty 59 đã chính thức phát động giao ước thi đua 90 ngày đêm với khẩu hiệu "Kỷ luật nghiêm - Tiến độ nhanh - An toàn tuyệt đối - Chất lượng hàng đầu". 100% các tổ đội sản xuất và kỹ sư hiện trường đã ký cam kết đảm bảo an toàn lao động và không để xảy ra sai sót kỹ thuật.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(57, 15, 'en', 'Company 59 Trade Union Launches 90-Day Peak Emulation Drive to Exceed 2026 Targets', 'High-spirited competition across all project command boards to achieve outstanding production results.', 'High-spirited competition across all project command boards to achieve outstanding production results.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(1918, 55, 'vi', 'Tin tức Tổng công ty 59', 'Giới thiệu tin tức', '<p>Nội dung tin tức</p>', NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11');

-- --------------------------------------------------------
-- Table structure for `oc_news_articles`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_news_articles`;
CREATE TABLE `oc_news_articles` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `category_id` INT NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `featured_image_id` INT DEFAULT NULL,
  `is_hot` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `view_count` INT NOT NULL DEFAULT '0',
  `published_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sort_order` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_news_articles` (16 records)
INSERT INTO `oc_news_articles` (`id`, `category_id`, `slug`, `featured_image_id`, `is_hot`, `is_active`, `view_count`, `published_at`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'cong-ty-59-to-chuc-kiem-tra-dieu-lenh-doi-ngu-va-quan-ly-bo-doi-nam-2026', 30, 1, 1, 420, '2026-08-18 14:03:40', 1, '2026-08-18 14:03:40', '2026-08-21 10:12:33'),
(2, 1, 'giai-pickleball-mo-rong-chao-mung-49-nam-ngay-truyen-thong-cong-ty-59-07071977-07072026', 31, 0, 1, 684, '2026-08-14 17:28:35', 2, '2026-08-14 17:28:35', '2026-08-21 10:12:33'),
(3, 1, 'chuong-trinh-giao-luu-teambuilding-2026-gan-ket-tinh-than-dong-doi', 32, 0, 1, 162, '2026-08-18 14:03:41', 3, '2026-08-18 14:03:41', '2026-08-21 10:12:33'),
(4, 1, 'cong-ty-59-vinh-du-nhan-bang-khen-bo-quoc-phong-ve-thanh-tich-xay-dung-cong-trinh-trong-diem-2025', 78, 1, 1, 2109, '2026-08-18 14:03:07', 4, '2026-08-18 14:03:07', '2026-08-21 10:12:33'),
(5, 1, 'le-ky-ket-hop-dong-xay-dung-so-chi-huy-quan-doan-tai-tay-nguyen', 80, 0, 1, 1931, '2026-08-18 14:03:07', 5, '2026-08-18 14:03:07', '2026-08-21 10:12:33'),
(6, 1, 'dang-bo-cong-ty-59-to-chuc-hoc-tap-quan-triet-nghi-quyet-dai-hoi-dang-lan-thu-xiv', 76, 0, 1, 1476, '2026-08-18 14:03:07', 6, '2026-08-18 14:03:07', '2026-08-21 10:12:33'),
(7, 1, 'cong-ty-59-hoan-thanh-vuot-tien-do-cong-trinh-trung-tam-huan-luyen-quan-su-tai-ha-nam', 78, 1, 1, 2020, '2026-08-18 14:03:07', 7, '2026-08-18 14:03:07', '2026-08-21 10:12:33'),
(8, 1, 'cong-ty-59-to-chuc-hoi-thao-the-duc-the-thao-chao-mung-ngay-thanh-lap-quan-doi-nhan-dan-viet-nam-2212', 80, 0, 1, 2111, '2026-08-18 14:03:08', 8, '2026-08-18 14:03:08', '2026-08-21 10:12:33'),
(9, 1, 'khoi-cong-xay-dung-khu-nha-o-si-quan-quan-doi-tai-ha-noi-du-an-tri-gia-680-ty-dong', 76, 0, 1, 1360, '2026-08-18 14:03:08', 9, '2026-08-18 14:03:08', '2026-08-21 10:12:33'),
(10, 1, 'cong-ty-59-don-nhan-chung-nhan-cong-trinh-xanh-leed-gold-cho-du-an-so-chi-huy-quan-doan', 78, 1, 1, 1990, '2026-08-18 14:03:09', 10, '2026-08-18 14:03:09', '2026-08-21 10:12:33'),
(11, 1, 'ban-giao-cong-trinh-benh-vien-quan-dan-y-59-vuot-tien-do-60-ngay-tai-quan-khu-4', 80, 1, 1, 1700, '2026-08-18 14:03:09', 11, '2026-08-18 14:03:09', '2026-08-21 10:12:33'),
(12, 1, 'doan-thanh-nien-cong-ty-59-to-chuc-chien-dich-tinh-nguyen-mua-he-xanh-ho-tro-xay-dung-diem-truong-vung-cao', 76, 0, 1, 167, '2026-08-18 14:03:09', 12, '2026-08-18 14:03:09', '2026-08-21 10:12:33'),
(13, 1, 'hoi-nghi-ung-dung-cong-nghe-bim-va-trac-dac-bay-khong-nguoi-lai-drone-4k-trong-thi-cong-ha-tang-2026', 78, 1, 1, 151, '2026-08-18 14:03:09', 13, '2026-08-18 14:03:09', '2026-08-21 10:12:33'),
(14, 1, 'ky-ket-hop-tac-dao-tao-va-chuyen-giao-cong-nghe-vat-lieu-moi-voi-hoc-vien-ky-thuat-quan-su', 80, 0, 1, 1529, '2026-08-18 14:03:10', 14, '2026-08-18 14:03:10', '2026-08-21 10:12:33'),
(15, 1, 'cong-doan-cong-ty-59-phat-dong-dot-thi-dua-cao-diem-90-ngay-dem-hoan-thanh-vuot-muc-ke-hoach-2026', 76, 0, 1, 1291, '2026-08-18 14:03:10', 15, '2026-08-18 14:03:10', '2026-08-21 10:12:33'),
(55, 1, 'tin-tuc-tong-cong-ty-59', 3, 0, 1, 2, '2026-08-20 08:41:10', 1, '2026-08-20 08:41:10', '2026-08-20 11:57:39');

-- --------------------------------------------------------
-- Table structure for `oc_news_categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_news_categories`;
CREATE TABLE `oc_news_categories` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `slug` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_news_categories` (1 records)
INSERT INTO `oc_news_categories` (`id`, `slug`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'tin-tuc-su-kien', 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35');

-- --------------------------------------------------------
-- Table structure for `oc_news_category_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_news_category_translations`;
CREATE TABLE `oc_news_category_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `category_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_news_category_translations` (2 records)
INSERT INTO `oc_news_category_translations` (`id`, `category_id`, `locale`, `name`, `created_at`, `updated_at`) VALUES
(1, 1, 'vi', 'Tin tức & Sự kiện', '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(2, 1, 'en', 'News & Events', '2026-08-14 17:28:35', '2026-08-14 17:28:35');

-- --------------------------------------------------------
-- Table structure for `oc_news_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_news_description`;
CREATE TABLE `oc_news_description` (
  `news_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `intro` LONGTEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `meta_keyword` VARCHAR(255) DEFAULT NULL,
  `meta_title_og` VARCHAR(255) DEFAULT NULL,
  `meta_description_og` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`news_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_news_description` (30 records)
INSERT INTO `oc_news_description` (`news_id`, `language_id`, `name`, `intro`, `description`, `meta_title`, `meta_description`, `meta_keyword`, `meta_title_og`, `meta_description_og`, `created_at`, `updated_at`) VALUES
(1, 1, 'Công ty 59 tổ chức kiểm tra điều lệnh đội ngũ và quản lý bộ đội năm 2026', 'Nhằm duy trì nghiêm nền nếp chính quy, chấp hành kỷ luật Quân đội, Công ty 59 đã tiến hành kiểm tra điều lệnh định kỳ năm 2026 thành công tốt đẹp.', 'Nhằm duy trì nghiêm nền nếp chính quy, chấp hành kỷ luật Quân đội, Công ty 59 đã tiến hành kiểm tra điều lệnh định kỳ năm 2026 thành công tốt đẹp.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:17', '2026-08-20 08:52:17'),
(1, 2, 'Company 59 Conducts 2026 Regular Military Command & Order Inspection', 'Maintaining strict military discipline and order, Company 59 successfully carried out the periodic inspection.', 'Maintaining strict military discipline and order, Company 59 successfully carried out the periodic inspection.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:17', '2026-08-20 08:52:17'),
(2, 1, 'Giải Pickleball mở rộng chào mừng 49 năm Ngày truyền thống Công ty 59 (07/07/1977 - 07/07/2026)', 'Không khí thi đua sôi nổi nhân kỷ niệm 49 năm ngày thành lập với sự tham gia của đông đảo cán bộ công nhân viên.', 'Không khí thi đua sôi nổi nhân kỷ niệm 49 năm ngày thành lập với sự tham gia của đông đảo cán bộ công nhân viên.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:18', '2026-08-20 08:52:18'),
(2, 2, 'Open Pickleball Tournament Celebrating 49th Anniversary of Company 59', 'Enthusiastic sports competition celebrating 49 years of company tradition.', 'Enthusiastic sports competition celebrating 49 years of company tradition.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:18', '2026-08-20 08:52:18'),
(3, 1, 'Chương trình giao lưu, Teambuilding 2026 gắn kết tinh thần đồng đội', 'Chuỗi hoạt động giao lưu văn hóa thể thao tạo động lực cho cán bộ chiến sĩ, công nhân viên tiếp tục hoàn thành xuất sắc mọi nhiệm vụ.', 'Chuỗi hoạt động giao lưu văn hóa thể thao tạo động lực cho cán bộ chiến sĩ, công nhân viên tiếp tục hoàn thành xuất sắc mọi nhiệm vụ.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:18', '2026-08-20 08:52:18'),
(3, 2, 'Teambuilding 2026 Strengthening Team Spirit & Solidarity', 'Cultural and sports exchange activities creating motivation for all officers and staff.', 'Cultural and sports exchange activities creating motivation for all officers and staff.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:18', '2026-08-20 08:52:18'),
(4, 1, 'Công ty 59 vinh dự nhận Bằng khen Bộ Quốc Phòng về thành tích xây dựng công trình trọng điểm 2025', 'Với những thành tích xuất sắc trong xây dựng công trình Quốc phòng, Công ty 59 đã được Bộ Quốc Phòng trao tặng Bằng khen danh giá.', 'Tại buổi lễ tổng kết năm 2025, Công ty 59 - Binh đoàn 11 - Bộ Quốc Phòng đã được Bộ Quốc Phòng trao tặng Bằng khen vì những đóng góp xuất sắc trong lĩnh vực xây dựng công trình trọng điểm Quốc phòng. Đây là sự ghi nhận xứng đáng cho những nỗ lực không mệt mỏi của tập thể cán bộ, chiến sĩ, công nhân viên toàn Công ty trong suốt năm 2025.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:19', '2026-08-20 08:52:19'),
(4, 2, 'Company 59 Honored with Ministry of National Defense Certificate for 2025 Key Project Achievements', 'For outstanding achievements in national defense construction, Company 59 was awarded a prestigious MND Certificate.', 'For outstanding achievements in national defense construction, Company 59 was awarded a prestigious MND Certificate.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:19', '2026-08-20 08:52:19'),
(5, 1, 'Lễ ký kết hợp đồng xây dựng Sở Chỉ Huy Quân Đoàn tại Tây Nguyên', 'Công ty 59 ký kết hợp đồng mới trị giá hơn 450 tỷ đồng cho công trình Sở Chỉ Huy Quân Đoàn tại khu vực Tây Nguyên.', 'Ngày 15 tháng 3 năm 2026, Công ty 59 đã chính thức ký kết hợp đồng thi công công trình Sở Chỉ Huy Quân Đoàn tại Tây Nguyên với tổng giá trị hợp đồng lên tới hơn 450 tỷ đồng. Đây là một trong những hợp đồng lớn nhất từ trước đến nay của Công ty, khẳng định uy tín và năng lực vượt trội trong lĩnh vực xây dựng công trình quốc phòng.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:19', '2026-08-20 08:52:19'),
(5, 2, 'Contract Signing for Central Highlands Corps Headquarters Construction', 'Company 59 signed a new VND 450 billion contract for the Central Highlands Corps HQ construction project.', 'Company 59 signed a new VND 450 billion contract for the Central Highlands Corps HQ construction project.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:19', '2026-08-20 08:52:19'),
(6, 1, 'Đảng bộ Công ty 59 tổ chức học tập, quán triệt Nghị quyết Đại hội Đảng lần thứ XIV', 'Toàn thể cán bộ, đảng viên Công ty 59 đã tham gia học tập, quán triệt sâu sắc Nghị quyết Đại hội Đảng toàn quốc lần thứ XIV.', 'Triển khai kế hoạch học tập, quán triệt Nghị quyết Đại hội Đảng toàn quốc lần thứ XIV, Đảng bộ Công ty 59 đã tổ chức 3 buổi học tập tập trung với 100% cán bộ đảng viên tham gia đầy đủ. Các nội dung trọng tâm về xây dựng Đảng vững mạnh về chính trị, tư tưởng, đạo đức, tổ chức và cán bộ được quán triệt sâu sắc.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:19', '2026-08-20 08:52:19'),
(6, 2, 'Company 59 Party Committee Studies 14th National Party Congress Resolution', 'All Party members and officers of Company 59 participated in in-depth study of the 14th National Party Congress Resolution.', 'All Party members and officers of Company 59 participated in in-depth study of the 14th National Party Congress Resolution.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:19', '2026-08-20 08:52:19'),
(7, 1, 'Công ty 59 hoàn thành vượt tiến độ công trình Trung tâm Huấn Luyện Quân Sự tại Hà Nam', 'Vượt tiến độ 45 ngày, công trình Trung tâm Huấn Luyện Quân Sự tỉnh Hà Nam đã được Công ty 59 bàn giao đúng theo yêu cầu chất lượng của Bộ Quốc Phòng.', 'Với quyết tâm hoàn thành nhiệm vụ trước thời hạn, Công ty 59 đã huy động tối đa lực lượng, phương tiện cơ giới để đẩy nhanh tiến độ thi công công trình Trung tâm Huấn Luyện Quân Sự tỉnh Hà Nam. Kết quả, công trình được bàn giao sớm hơn 45 ngày so với kế hoạch, đáp ứng đầy đủ các tiêu chuẩn chất lượng nghiêm ngặt của Bộ Quốc Phòng.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:20', '2026-08-20 08:52:20'),
(7, 2, 'Company 59 Completes Ha Nam Military Training Center 45 Days Ahead of Schedule', 'The Ha Nam Military Training Center project was delivered 45 days early, meeting all MND quality standards.', 'The Ha Nam Military Training Center project was delivered 45 days early, meeting all MND quality standards.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:20', '2026-08-20 08:52:20'),
(8, 1, 'Công ty 59 tổ chức Hội thao Thể dục Thể thao chào mừng ngày thành lập Quân Đội Nhân Dân Việt Nam 22/12', 'Hơn 500 cán bộ, chiến sĩ, công nhân viên đã tham gia hội thao thể dục thể thao truyền thống kỷ niệm 82 năm Ngày thành lập QĐND Việt Nam.', 'Nhân kỷ niệm 82 năm Ngày thành lập Quân Đội Nhân Dân Việt Nam (22/12/1944 - 22/12/2026), Công ty 59 đã tổ chức Hội thao Thể dục Thể thao với nhiều môn thi đấu phong phú: bóng đá, bóng chuyền, điền kinh, kéo co và bơi lội. Đây là hoạt động truyền thống quan trọng nhằm nâng cao sức khỏe và gắn kết tinh thần đoàn kết trong toàn Công ty.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:20', '2026-08-20 08:52:20'),
(8, 2, 'Company 59 Sports Festival Celebrating Vietnam People''s Army 82nd Anniversary', 'Over 500 officers, soldiers, and staff participated in the traditional sports festival marking the 82nd Army anniversary.', 'Over 500 officers, soldiers, and staff participated in the traditional sports festival marking the 82nd Army anniversary.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:20', '2026-08-20 08:52:20'),
(9, 1, 'Khởi công xây dựng Khu Nhà ở Sĩ Quan Quân Đội tại Hà Nội — dự án trị giá 680 tỷ đồng', 'Công ty 59 chính thức khởi công Khu Nhà ở Sĩ Quan Quân Đội tại Hà Nội, một trong những dự án lớn nhất trong lịch sử Công ty với tổng mức đầu tư 680 tỷ đồng.', 'Ngày 10 tháng 5 năm 2026, Công ty 59 đã long trọng tổ chức lễ khởi công xây dựng Khu Nhà ở Sĩ Quan Quân Đội tại Hà Nội. Dự án có tổng mức đầu tư 680 tỷ đồng, quy mô 12 tòa nhà cao tầng với hơn 1.200 căn hộ phục vụ nhu cầu ở của sĩ quan, quân nhân chuyên nghiệp đang công tác tại Hà Nội.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:20', '2026-08-20 08:52:20'),
(9, 2, 'Groundbreaking Ceremony for Military Officer Housing Complex in Hanoi — VND 680 Billion Project', 'Company 59 officially broke ground on Hanoi''s Military Officer Housing Complex, one of the company''s largest projects at VND 680 billion.', 'Company 59 officially broke ground on Hanoi''s Military Officer Housing Complex, one of the company''s largest projects at VND 680 billion.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:21', '2026-08-20 08:52:21'),
(10, 1, 'Công ty 59 đón nhận chứng nhận Công Trình Xanh LEED Gold cho Dự án Sở Chỉ Huy Quân Đoàn', 'Dự án Sở Chỉ Huy Quân Đoàn do Công ty 59 làm tổng thầu chính thức đạt chứng chỉ LEED Gold quốc tế về tiết kiệm năng lượng và công trình bền vững.', 'Tại hội nghị Phát triển Bền vững ngành Xây dựng, Công ty 59 đã vinh dự đón nhận chứng nhận Công trình Xanh LEED Gold từ Hội đồng Công trình Xanh Quốc tế. Đây là công trình quốc phòng đầu tiên tại Việt Nam áp dụng trọn vẹn giải pháp pin mặt trời áp mái, thu hồi nước mưa và vật liệu bê tông xỉ không nung giảm 30% phát thải carbon.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:21', '2026-08-20 08:52:21'),
(10, 2, 'Company 59 Receives LEED Gold Green Building Certification for Corps HQ Project', 'The Corps Headquarters Project constructed by Company 59 has officially achieved international LEED Gold certification for energy efficiency.', 'The Corps Headquarters Project constructed by Company 59 has officially achieved international LEED Gold certification for energy efficiency.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:21', '2026-08-20 08:52:21'),
(11, 1, 'Bàn giao công trình Bệnh viện Quân Dân Y 59 vượt tiến độ 60 ngày tại Quân khu 4', 'Bệnh viện Quân Dân Y quy mô 500 giường bệnh đạt tiêu chuẩn quốc gia đã được Công ty 59 hoàn thiện và bàn giao sớm 2 tháng.', 'Công trình Bệnh viện Quân Dân Y 59 tại Quân khu 4 có tổng mức đầu tư 520 tỷ đồng, diện tích sàn 32.000 m². Nhờ áp dụng công nghệ cốp pha nhôm và quản lý chất lượng ISO 9001:2015, toàn bộ các hạng mục phòng mổ áp lực âm, khu điều trị nội trú và hạ tầng kỹ thuật đã hoàn thành xuất sắc vượt tiến độ 60 ngày.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:21', '2026-08-20 08:52:21'),
(11, 2, 'Company 59 Delivers Military-Civilian Hospital 60 Days Ahead of Schedule in Military Region 4', 'The 500-bed Military-Civilian Hospital meeting national standards was completed and handed over 2 months early.', 'The 500-bed Military-Civilian Hospital meeting national standards was completed and handed over 2 months early.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:21', '2026-08-20 08:52:21'),
(12, 1, 'Đoàn thanh niên Công ty 59 tổ chức chiến dịch tình nguyện Mùa hè xanh hỗ trợ xây dựng điểm trường vùng cao', 'Hơn 80 đoàn viên, kỹ sư trẻ Công ty 59 trực tiếp tham gia thiết kế và xây dựng 2 điểm trường kiên cố cho học sinh vùng cao biên giới.', 'Phát huy tinh thần bộ đội Cụ Hồ, Đoàn cơ sở Công ty 59 đã vận động quyên góp và cử đội ngũ kỹ sư trẻ lên vùng cao biên giới Tây Bắc. Trong 1 tháng chiến dịch, đội ngũ đã hoàn thành 6 phòng học khang trang, 1 nhà ăn bán trú và sân chơi an toàn cho các em học sinh nghèo.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:21', '2026-08-20 08:52:21'),
(12, 2, 'Company 59 Youth Union Organizes Green Summer Campaign to Build Mountain Schools', 'Over 80 young engineers and youth union members directly designed and built 2 solid schools for border highland students.', 'Over 80 young engineers and youth union members directly designed and built 2 solid schools for border highland students.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:21', '2026-08-20 08:52:21'),
(13, 1, 'Hội nghị ứng dụng công nghệ BIM và Trắc đạc bay không người lái (Drone 4K) trong thi công hạ tầng 2026', 'Công ty 59 đẩy mạnh số hóa toàn diện quy trình khảo sát địa hình và kiểm soát tiến độ công trường bằng mô hình 3D BIM kết hợp Drone quét Lidar.', 'Tại hội thảo khoa học công nghệ, Ban Kỹ thuật Công ty 59 đã báo cáo kết quả triển khai hệ thống quản lý công trường số. Việc áp dụng flycam trắc đạc 4K và phần mềm BIM 5D giúp phát hiện sớm xung đột kết cấu, giảm 15% thời gian xử lý hiện trường và kiểm soát chi phí thi công chính xác 99.8%.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:22', '2026-08-20 08:52:22'),
(13, 2, 'Conference on BIM Technology and 4K Drone Aerial Surveying in Infrastructure Construction 2026', 'Company 59 accelerates digital transformation with 3D BIM models and 4K Lidar Drone surveying across all major worksites.', 'Company 59 accelerates digital transformation with 3D BIM models and 4K Lidar Drone surveying across all major worksites.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:22', '2026-08-20 08:52:22'),
(14, 1, 'Ký kết hợp tác đào tạo và chuyển giao công nghệ vật liệu mới với Học viện Kỹ thuật Quân sự', 'Hợp tác chiến lược giữa Công ty 59 và Học viện KTQS nhằm nghiên cứu sản xuất bê tông cường độ siêu cao UHPC và vật liệu chống thấm đặc chủng.', 'Biên bản ghi nhớ hợp tác chiến lược giai đoạn 2026 - 2030 tập trung vào việc nghiên cứu công nghệ vật liệu xây dựng đặc chủng cho công trình quốc phòng ven biển, công sự ngầm và cấu kiện đúc sẵn lắp ghép nhanh, nâng cao năng lực cạnh tranh của Công ty 59 trong thời kỳ công nghiệp hóa.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:22', '2026-08-20 08:52:22'),
(14, 2, 'Strategic Agreement on Training and New Material Technology Transfer with Military Technical Academy', 'Cooperation on researching ultra-high-performance concrete (UHPC) and specialized defensive materials.', 'Cooperation on researching ultra-high-performance concrete (UHPC) and specialized defensive materials.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:22', '2026-08-20 08:52:22'),
(15, 1, 'Công đoàn Công ty 59 phát động đợt thi đua cao điểm 90 ngày đêm hoàn thành vượt mức kế hoạch 2026', 'Khí thế thi đua sôi nổi tại tất cả các ban chỉ huy công trường nhằm lập thành tích chào mừng các ngày lễ lớn của Quân đội.', 'Công đoàn Công ty 59 đã chính thức phát động giao ước thi đua 90 ngày đêm với khẩu hiệu "Kỷ luật nghiêm - Tiến độ nhanh - An toàn tuyệt đối - Chất lượng hàng đầu". 100% các tổ đội sản xuất và kỹ sư hiện trường đã ký cam kết đảm bảo an toàn lao động và không để xảy ra sai sót kỹ thuật.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:22', '2026-08-20 08:52:22'),
(15, 2, 'Company 59 Trade Union Launches 90-Day Peak Emulation Drive to Exceed 2026 Targets', 'High-spirited competition across all project command boards to achieve outstanding production results.', 'High-spirited competition across all project command boards to achieve outstanding production results.', NULL, NULL, NULL, NULL, NULL, '2026-08-20 08:52:22', '2026-08-20 08:52:22');

-- --------------------------------------------------------
-- Table structure for `oc_permissions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_permissions`;
CREATE TABLE `oc_permissions` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `display_name` VARCHAR(255) NOT NULL,
  `group_name` VARCHAR(255) NOT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_personal_access_tokens`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_personal_access_tokens`;
CREATE TABLE `oc_personal_access_tokens` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `tokenable_type` VARCHAR(255) NOT NULL,
  `tokenable_id` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `abilities` LONGTEXT DEFAULT NULL,
  `last_used_at` DATETIME DEFAULT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_project_categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_project_categories`;
CREATE TABLE `oc_project_categories` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `parent_id` INT DEFAULT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_project_categories` (109 records)
INSERT INTO `oc_project_categories` (`id`, `parent_id`, `slug`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'cong-trinh-dan-dung-quan-su', 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(2, NULL, 'category-project-1', 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(3, NULL, 'category-project-31', 1, 1, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(4, NULL, 'category-project-32', 2, 1, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(5, NULL, 'category-project-33', 3, 1, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(6, NULL, 'category-project-34', 4, 1, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(7, NULL, 'category-project-37', 1, 1, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(8, NULL, 'category-project-38', 2, 1, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(9, NULL, 'category-project-39', 3, 1, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(10, NULL, 'category-project-40', 4, 1, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(11, NULL, 'category-project-50', 1, 1, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(12, NULL, 'category-project-51', 2, 1, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(13, NULL, 'category-project-52', 3, 1, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(14, NULL, 'category-project-53', 4, 1, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(15, NULL, 'category-project-55', 1, 1, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(16, NULL, 'category-project-56', 2, 1, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(17, NULL, 'category-project-57', 3, 1, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(18, NULL, 'category-project-58', 4, 1, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(19, NULL, 'category-project-60', 1, 1, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(20, NULL, 'category-project-61', 2, 1, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(21, NULL, 'category-project-62', 3, 1, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(22, NULL, 'category-project-63', 4, 1, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(23, NULL, 'category-project-65', 1, 1, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(24, NULL, 'category-project-66', 2, 1, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(25, NULL, 'category-project-67', 3, 1, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(26, NULL, 'category-project-68', 4, 1, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(27, NULL, 'category-project-70', 1, 1, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(28, NULL, 'category-project-71', 2, 1, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(29, NULL, 'category-project-72', 3, 1, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(30, NULL, 'category-project-73', 4, 1, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(31, NULL, 'category-project-78', 1, 1, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(32, NULL, 'category-project-79', 2, 1, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(33, NULL, 'category-project-80', 3, 1, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(34, NULL, 'category-project-81', 4, 1, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(35, NULL, 'category-project-84', 1, 1, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(36, NULL, 'category-project-85', 2, 1, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(37, NULL, 'category-project-86', 3, 1, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(38, NULL, 'category-project-87', 4, 1, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(39, NULL, 'category-project-90', 1, 1, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(40, NULL, 'category-project-91', 2, 1, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(41, NULL, 'category-project-92', 3, 1, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(42, NULL, 'category-project-93', 4, 1, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(43, NULL, 'category-project-96', 1, 1, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(44, NULL, 'category-project-97', 2, 1, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(45, NULL, 'category-project-98', 3, 1, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(46, NULL, 'category-project-99', 4, 1, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(47, NULL, 'category-project-102', 1, 1, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(48, NULL, 'category-project-103', 2, 1, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(49, NULL, 'category-project-104', 3, 1, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(50, NULL, 'category-project-105', 4, 1, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(51, NULL, 'category-project-108', 1, 1, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(52, NULL, 'category-project-109', 2, 1, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(53, NULL, 'category-project-110', 3, 1, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(54, NULL, 'category-project-111', 4, 1, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(55, NULL, 'category-project-114', 1, 1, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(56, NULL, 'category-project-115', 2, 1, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(57, NULL, 'category-project-116', 3, 1, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(58, NULL, 'category-project-117', 4, 1, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(59, NULL, 'category-project-120', 1, 1, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(60, NULL, 'category-project-121', 2, 1, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(61, NULL, 'category-project-122', 3, 1, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(62, NULL, 'category-project-123', 4, 1, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(63, NULL, 'category-project-126', 1, 1, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(64, NULL, 'category-project-127', 2, 1, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(65, NULL, 'category-project-128', 3, 1, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(66, NULL, 'category-project-129', 4, 1, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(67, NULL, 'category-project-132', 1, 1, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(68, NULL, 'category-project-133', 2, 1, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(69, NULL, 'category-project-134', 3, 1, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(70, NULL, 'category-project-135', 4, 1, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(71, NULL, 'category-project-138', 1, 1, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(72, NULL, 'category-project-139', 2, 1, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(73, NULL, 'category-project-140', 3, 1, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(74, NULL, 'category-project-141', 4, 1, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(75, NULL, 'category-project-144', 1, 1, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(76, NULL, 'category-project-145', 2, 1, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(77, NULL, 'category-project-146', 3, 1, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(78, NULL, 'category-project-147', 4, 1, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(79, NULL, 'category-project-150', 1, 1, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(80, NULL, 'category-project-151', 2, 1, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(81, NULL, 'category-project-152', 3, 1, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(82, NULL, 'category-project-153', 4, 1, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(83, NULL, 'category-project-156', 1, 1, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(84, NULL, 'category-project-157', 2, 1, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(85, NULL, 'category-project-158', 3, 1, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(86, NULL, 'category-project-159', 4, 1, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(87, NULL, 'category-project-161', 1, 1, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(88, NULL, 'category-project-162', 2, 1, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(89, NULL, 'category-project-163', 3, 1, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(90, NULL, 'category-project-164', 4, 1, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(91, NULL, 'category-project-168', 1, 1, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(92, NULL, 'category-project-169', 2, 1, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(93, NULL, 'category-project-170', 3, 1, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(94, NULL, 'category-project-171', 4, 1, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(95, NULL, 'category-project-174', 1, 1, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(96, NULL, 'category-project-175', 2, 1, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(97, NULL, 'category-project-176', 3, 1, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(98, NULL, 'category-project-177', 4, 1, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(99, NULL, 'category-project-180', 1, 1, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(100, NULL, 'category-project-181', 2, 1, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(101, NULL, 'category-project-182', 3, 1, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(102, NULL, 'category-project-183', 4, 1, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(103, NULL, 'category-project-195', 1, 1, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(104, NULL, 'category-project-196', 2, 1, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(105, NULL, 'category-project-197', 3, 1, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(106, NULL, 'category-project-198', 4, 1, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(107, NULL, 'category-project-2', 2, 1, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(108, NULL, 'category-project-3', 3, 1, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(109, NULL, 'category-project-4', 4, 1, '2026-08-20 11:28:51', '2026-08-20 11:28:51');

-- --------------------------------------------------------
-- Table structure for `oc_project_category_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_project_category_translations`;
CREATE TABLE `oc_project_category_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `category_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_project_category_translations` (218 records)
INSERT INTO `oc_project_category_translations` (`id`, `category_id`, `locale`, `name`, `description`, `meta_title`, `meta_description`, `created_at`, `updated_at`) VALUES
(1, 1, 'vi', 'Công trình Dân dụng & Quân sự', NULL, NULL, NULL, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(2, 1, 'en', 'Civil & Military Projects', NULL, NULL, NULL, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(3, 3, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(4, 3, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(5, 4, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(6, 4, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(7, 5, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(8, 5, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(9, 6, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(10, 6, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 14:16:52', '2026-08-18 14:16:52'),
(27, 7, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(28, 7, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(29, 8, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(30, 8, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(31, 9, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(32, 9, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(33, 10, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(34, 10, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 14:20:40', '2026-08-18 14:20:40'),
(51, 11, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(52, 11, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(53, 12, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(54, 12, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(55, 13, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(56, 13, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(57, 14, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(58, 14, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 14:41:21', '2026-08-18 14:41:21'),
(75, 15, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(76, 15, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(77, 16, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(78, 16, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(79, 17, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(80, 17, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(81, 18, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(82, 18, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 15:00:32', '2026-08-18 15:00:32'),
(99, 19, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(100, 19, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(101, 20, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(102, 20, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(103, 21, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(104, 21, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(105, 22, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(106, 22, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 15:01:24', '2026-08-18 15:01:24'),
(123, 23, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(124, 23, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(125, 24, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(126, 24, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(127, 25, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(128, 25, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(129, 26, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(130, 26, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 15:05:51', '2026-08-18 15:05:51'),
(147, 27, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(148, 27, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(149, 28, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(150, 28, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(151, 29, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(152, 29, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(153, 30, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(154, 30, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 15:16:04', '2026-08-18 15:16:04'),
(171, 31, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(172, 31, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(173, 32, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(174, 32, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(175, 33, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(176, 33, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(177, 34, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(178, 34, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 15:42:01', '2026-08-18 15:42:01'),
(195, 35, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(196, 35, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(197, 36, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(198, 36, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(199, 37, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(200, 37, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(201, 38, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(202, 38, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 15:55:12', '2026-08-18 15:55:12'),
(219, 39, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(220, 39, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(221, 40, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(222, 40, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(223, 41, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(224, 41, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(225, 42, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(226, 42, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 16:02:48', '2026-08-18 16:02:48'),
(243, 43, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(244, 43, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(245, 44, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(246, 44, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(247, 45, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(248, 45, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(249, 46, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(250, 46, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 16:10:50', '2026-08-18 16:10:50'),
(267, 47, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(268, 47, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(269, 48, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(270, 48, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(271, 49, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(272, 49, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(273, 50, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(274, 50, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-18 16:19:42', '2026-08-18 16:19:42'),
(291, 51, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(292, 51, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(293, 52, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(294, 52, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(295, 53, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(296, 53, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(297, 54, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(298, 54, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-19 09:26:52', '2026-08-19 09:26:52'),
(315, 55, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(316, 55, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(317, 56, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(318, 56, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(319, 57, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(320, 57, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(321, 58, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(322, 58, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-19 09:36:20', '2026-08-19 09:36:20'),
(339, 59, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(340, 59, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(341, 60, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(342, 60, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(343, 61, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(344, 61, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(345, 62, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(346, 62, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-19 10:07:23', '2026-08-19 10:07:23'),
(363, 63, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(364, 63, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(365, 64, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(366, 64, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(367, 65, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(368, 65, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(369, 66, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(370, 66, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-19 11:10:43', '2026-08-19 11:10:43'),
(387, 67, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(388, 67, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(389, 68, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(390, 68, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(391, 69, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(392, 69, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(393, 70, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(394, 70, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-19 11:30:33', '2026-08-19 11:30:33'),
(411, 71, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(412, 71, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(413, 72, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(414, 72, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(415, 73, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(416, 73, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(417, 74, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(418, 74, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-19 13:32:22', '2026-08-19 13:32:22'),
(435, 75, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(436, 75, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(437, 76, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(438, 76, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(439, 77, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(440, 77, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(441, 78, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(442, 78, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-19 13:50:33', '2026-08-19 13:50:33'),
(459, 79, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(460, 79, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(461, 80, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(462, 80, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(463, 81, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(464, 81, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(465, 82, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(466, 82, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-20 08:41:11', '2026-08-20 08:41:11'),
(483, 83, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(484, 83, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(485, 84, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(486, 84, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(487, 85, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(488, 85, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(489, 86, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(490, 86, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-20 08:53:53', '2026-08-20 08:53:53'),
(507, 87, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(508, 87, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(509, 88, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(510, 88, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(511, 89, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(512, 89, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(513, 90, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(514, 90, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-20 09:29:17', '2026-08-20 09:29:17'),
(531, 91, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(532, 91, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(533, 92, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(534, 92, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(535, 93, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(536, 93, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(537, 94, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(538, 94, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-20 10:25:39', '2026-08-20 10:25:39'),
(555, 95, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(556, 95, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(557, 96, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(558, 96, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(559, 97, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(560, 97, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(561, 98, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(562, 98, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-20 10:41:00', '2026-08-20 10:41:00'),
(579, 99, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(580, 99, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(581, 100, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(582, 100, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(583, 101, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(584, 101, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(585, 102, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(586, 102, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-20 10:45:38', '2026-08-20 10:45:38'),
(603, 103, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(604, 103, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(605, 104, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(606, 104, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(607, 105, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(608, 105, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(609, 106, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(610, 106, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-20 11:03:29', '2026-08-20 11:03:29'),
(627, 2, 'vi', 'Sở chỉ huy & Công trình Dân dụng', NULL, NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(628, 2, 'en', 'HQ & Civil Works', NULL, NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(629, 107, 'vi', 'Hạ tầng Kỹ thuật KCN', NULL, NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(630, 107, 'en', 'Industrial Infrastructure', NULL, NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(631, 108, 'vi', 'Công trình Quốc phòng Đặc biệt', NULL, NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(632, 108, 'en', 'Special Defense Works', NULL, NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(633, 109, 'vi', 'Công trình Công nghiệp Hiện đại', NULL, NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51'),
(634, 109, 'en', 'Modern Industrial Projects', NULL, NULL, NULL, '2026-08-20 11:28:51', '2026-08-20 11:28:51');

-- --------------------------------------------------------
-- Table structure for `oc_project_media`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_project_media`;
CREATE TABLE `oc_project_media` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `project_id` INT NOT NULL,
  `media_id` INT NOT NULL,
  `caption` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_project_media` (67 records)
INSERT INTO `oc_project_media` (`id`, `project_id`, `media_id`, `caption`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 22, 'Hình ảnh tổng thể công trình', 1, '2026-08-18 14:04:07', NULL),
(2, 2, 23, 'Hình ảnh tổng thể công trình', 1, '2026-08-18 14:04:07', NULL),
(3, 3, 24, 'Hình ảnh tổng thể công trình', 1, '2026-08-18 14:04:07', NULL),
(4, 4, 25, 'Hình ảnh tổng thể công trình', 1, '2026-08-18 14:04:07', NULL),
(5, 5, 26, 'Hình ảnh tổng thể công trình', 1, '2026-08-18 14:04:07', NULL),
(6, 6, 27, 'Hình ảnh tổng thể công trình', 1, '2026-08-18 14:04:07', NULL),
(7, 7, 28, 'Hình ảnh tổng thể công trình', 1, '2026-08-18 14:04:07', NULL),
(8, 8, 29, 'Hình ảnh tổng thể công trình', 1, '2026-08-18 14:04:07', NULL),
(9, 9, 23, 'Trụ sở Bộ Chỉ Huy Quân Sự Hải Phòng - Phối cảnh tổng thể', 1, '2026-08-18 14:04:07', NULL),
(10, 9, 24, 'Trụ sở Bộ Chỉ Huy Quân Sự Hải Phòng - Hình ảnh hiện trường', 2, '2026-08-18 14:04:07', NULL),
(11, 10, 24, 'Kho kỹ thuật tên lửa phòng không Sư Đoàn 371 - Phối cảnh tổng thể', 1, '2026-08-18 14:04:07', NULL),
(13, 11, 25, 'Khu Nhà Ở Quân Nhân Chuyên Nghiệp Tây Nguyên - Phối cảnh tổng thể', 1, '2026-08-18 14:04:07', NULL),
(14, 11, 24, 'Khu Nhà Ở Quân Nhân Chuyên Nghiệp Tây Nguyên - Hình ảnh hiện trường', 2, '2026-08-18 14:04:07', NULL),
(15, 12, 23, 'Tổ Hợp Nhà Ở Sĩ Quan Cấp Cao Hà Nội — 12 Tòa Cao Tầng - Phối cảnh tổng thể', 1, '2026-08-18 14:04:07', NULL),
(16, 12, 24, 'Tổ Hợp Nhà Ở Sĩ Quan Cấp Cao Hà Nội — 12 Tòa Cao Tầng - Hình ảnh hiện trường', 2, '2026-08-18 14:04:07', NULL),
(17, 13, 23, 'Trung Tâm Chỉ Huy Tác Chiến Không Gian Mạng (BQP) - Phối cảnh tổng thể', 1, '2026-08-18 14:04:07', NULL),
(18, 13, 24, 'Trung Tâm Chỉ Huy Tác Chiến Không Gian Mạng (BQP) - Hình ảnh hiện trường', 2, '2026-08-18 14:04:07', NULL),
(19, 14, 24, 'Bệnh Viện Quân Dân Y Đa Khoa Khu Vực Miền Trung - Hình ảnh hiện trường', 2, '2026-08-18 14:04:07', NULL),
(20, 15, 25, 'Khu Công Nghiệp & Đô Thị Dịch Vụ Cảng Cái Mép - Phối cảnh tổng thể', 1, '2026-08-18 14:04:07', NULL),
(21, 15, 24, 'Khu Công Nghiệp & Đô Thị Dịch Vụ Cảng Cái Mép - Hình ảnh hiện trường', 2, '2026-08-18 14:04:07', NULL),
(22, 16, 23, 'Tổ Hợp Nhà Máy Cơ Khí Đóng Tàu & Sửa Chữa Hải Quân - Phối cảnh tổng thể', 1, '2026-08-18 14:04:07', NULL),
(23, 16, 24, 'Tổ Hợp Nhà Máy Cơ Khí Đóng Tàu & Sửa Chữa Hải Quân - Hình ảnh hiện trường', 2, '2026-08-18 14:04:07', NULL),
(24, 17, 24, 'Học Viện Hậu Cần — Phân Viện Đào Tạo Sĩ Quan Quốc Tế - Phối cảnh tổng thể', 1, '2026-08-18 14:04:07', NULL),
(26, 18, 25, 'Hệ Thống Đường Hầm & Công Trình Ngầm Phòng Thủ Ven Biển - Phối cảnh tổng thể', 1, '2026-08-18 14:04:07', NULL),
(27, 18, 24, 'Hệ Thống Đường Hầm & Công Trình Ngầm Phòng Thủ Ven Biển - Hình ảnh hiện trường', 2, '2026-08-18 14:04:07', NULL),
(28, 19, 24, 'Cụm Nhà Xưởng Logistics & Kho Lạnh Nông Sản Công Nghệ Cao - Hình ảnh hiện trường', 2, '2026-08-18 14:04:07', NULL),
(1429, 1, 50, 'Ảnh dự án 1', 1, '2026-08-19 10:07:23', NULL),
(1433, 5, 51, 'Hình ảnh tổng thể công trình', 1, '2026-08-19 10:07:23', NULL),
(1434, 6, 52, 'Hình ảnh tổng thể công trình', 1, '2026-08-19 10:07:23', NULL),
(1435, 7, 53, 'Hình ảnh tổng thể công trình', 1, '2026-08-19 10:07:23', NULL),
(1436, 8, 54, 'Hình ảnh tổng thể công trình', 1, '2026-08-19 10:07:23', NULL),
(1879, 1, 75, NULL, 1, '2026-08-20 08:41:11', NULL),
(1880, 2, 76, NULL, 1, '2026-08-20 08:41:11', NULL),
(1881, 3, 77, NULL, 1, '2026-08-20 08:41:11', NULL),
(1882, 4, 78, NULL, 1, '2026-08-20 08:41:11', NULL),
(1883, 5, 79, NULL, 1, '2026-08-20 08:41:11', NULL),
(1884, 6, 80, NULL, 1, '2026-08-20 08:41:11', NULL),
(1885, 7, 79, NULL, 1, '2026-08-20 08:41:11', NULL),
(1886, 8, 75, NULL, 1, '2026-08-20 08:41:11', NULL),
(1887, 9, 78, NULL, 1, '2026-08-20 08:41:11', NULL),
(1888, 10, 75, NULL, 1, '2026-08-20 08:41:11', NULL),
(1889, 11, 81, NULL, 1, '2026-08-20 08:41:11', NULL),
(1890, 12, 81, NULL, 1, '2026-08-20 08:41:11', NULL),
(1891, 13, 79, NULL, 1, '2026-08-20 08:41:11', NULL),
(2017, 9, 80, 'Trụ sở Bộ Chỉ Huy Quân Sự Hải Phòng - Hình ảnh hiện trường', 2, '2026-08-20 09:29:17', NULL),
(2018, 10, 80, 'Kho kỹ thuật tên lửa phòng không Sư Đoàn 371 - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2020, 11, 76, 'Khu Nhà Ở Quân Nhân Chuyên Nghiệp Tây Nguyên - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2021, 11, 80, 'Khu Nhà Ở Quân Nhân Chuyên Nghiệp Tây Nguyên - Hình ảnh hiện trường', 2, '2026-08-20 09:29:17', NULL),
(2022, 12, 78, 'Tổ Hợp Nhà Ở Sĩ Quan Cấp Cao Hà Nội — 12 Tòa Cao Tầng - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2023, 12, 80, 'Tổ Hợp Nhà Ở Sĩ Quan Cấp Cao Hà Nội — 12 Tòa Cao Tầng - Hình ảnh hiện trường', 2, '2026-08-20 09:29:17', NULL),
(2024, 13, 78, 'Trung Tâm Chỉ Huy Tác Chiến Không Gian Mạng (BQP) - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2025, 13, 80, 'Trung Tâm Chỉ Huy Tác Chiến Không Gian Mạng (BQP) - Hình ảnh hiện trường', 2, '2026-08-20 09:29:17', NULL),
(2026, 14, 80, 'Bệnh Viện Quân Dân Y Đa Khoa Khu Vực Miền Trung - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2028, 15, 76, 'Khu Công Nghiệp & Đô Thị Dịch Vụ Cảng Cái Mép - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2029, 15, 80, 'Khu Công Nghiệp & Đô Thị Dịch Vụ Cảng Cái Mép - Hình ảnh hiện trường', 2, '2026-08-20 09:29:17', NULL),
(2030, 16, 78, 'Tổ Hợp Nhà Máy Cơ Khí Đóng Tàu & Sửa Chữa Hải Quân - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2031, 16, 80, 'Tổ Hợp Nhà Máy Cơ Khí Đóng Tàu & Sửa Chữa Hải Quân - Hình ảnh hiện trường', 2, '2026-08-20 09:29:17', NULL),
(2032, 17, 80, 'Học Viện Hậu Cần — Phân Viện Đào Tạo Sĩ Quan Quốc Tế - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2034, 18, 76, 'Hệ Thống Đường Hầm & Công Trình Ngầm Phòng Thủ Ven Biển - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2035, 18, 80, 'Hệ Thống Đường Hầm & Công Trình Ngầm Phòng Thủ Ven Biển - Hình ảnh hiện trường', 2, '2026-08-20 09:29:17', NULL),
(2036, 19, 80, 'Cụm Nhà Xưởng Logistics & Kho Lạnh Nông Sản Công Nghệ Cao - Phối cảnh tổng thể', 1, '2026-08-20 09:29:17', NULL),
(2651, 14, 76, NULL, 1, '2026-08-20 11:28:51', NULL),
(2652, 15, 79, NULL, 1, '2026-08-20 11:28:51', NULL),
(2653, 16, 81, NULL, 1, '2026-08-20 11:28:51', NULL),
(2654, 17, 77, NULL, 1, '2026-08-20 11:28:51', NULL),
(2655, 18, 75, NULL, 1, '2026-08-20 11:28:51', NULL),
(2656, 19, 81, NULL, 1, '2026-08-20 11:28:51', NULL);

-- --------------------------------------------------------
-- Table structure for `oc_project_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_project_translations`;
CREATE TABLE `oc_project_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `project_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `summary` LONGTEXT DEFAULT NULL,
  `content` LONGTEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_project_translations` (38 records)
INSERT INTO `oc_project_translations` (`id`, `project_id`, `locale`, `title`, `summary`, `content`, `meta_title`, `meta_description`, `created_at`, `updated_at`) VALUES
(1, 1, 'vi', 'Cong Trinh Test Update 2026', 'Intro test cong trinh cap nhat', '', NULL, NULL, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(2, 1, 'en', 'Project Test Update 2026', 'English intro test', '', NULL, NULL, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(57, 2, 'vi', 'Sở chỉ huy Cơ quan BQP - Hà Nội', 'Dự án Nhà chỉ huy trung tâm Bộ Quốc Phòng tại Ba Đình - Hà Nội với kiến trúc hiện đại, bền vững.', 'Dự án Nhà chỉ huy trung tâm Bộ Quốc Phòng tại Ba Đình - Hà Nội với kiến trúc hiện đại, bền vững.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(58, 2, 'en', 'MOD Headquarters Center - Hanoi', 'Central Command Building of MOD in Ba Dinh - Hanoi with modern, sustainable architecture.', 'Central Command Building of MOD in Ba Dinh - Hanoi with modern, sustainable architecture.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(59, 3, 'vi', 'Cơ sở hạ tầng KCN Việt Nam - Singapore', 'Thi công hệ thống giao thông, thoát nước, hạ tầng sinh thái tiêu chuẩn khu công nghiệp quốc tế.', 'Thi công hệ thống giao thông, thoát nước, hạ tầng sinh thái tiêu chuẩn khu công nghiệp quốc tế.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(60, 3, 'en', 'VSIP Industrial Park Infrastructure', 'Construction of traffic, drainage, and ecological infrastructure to international standards.', 'Construction of traffic, drainage, and ecological infrastructure to international standards.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(61, 4, 'vi', 'Tổ hợp Nhà máy Sản xuất Công nghiệp', 'Xây dựng nhà xưởng quy mô lớn, khung thép tiền chế kiên cố, tiêu chuẩn xanh tiết kiệm năng lượng.', 'Xây dựng nhà xưởng quy mô lớn, khung thép tiền chế kiên cố, tiêu chuẩn xanh tiết kiệm năng lượng.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(62, 4, 'en', 'Industrial Manufacturing Plant Complex', 'Large-scale factory construction, heavy steel structure, green energy-saving standard.', 'Large-scale factory construction, heavy steel structure, green energy-saving standard.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(63, 5, 'vi', 'Trung tâm Thể thao Văn hóa Quân khu 7', 'Cụm nhà thi đấu đa năng hiện đại, phục vụ các hoạt động thể thao & hội nghị lớn của Quân khu.', 'Cụm nhà thi đấu đa năng hiện đại, phục vụ các hoạt động thể thao & hội nghị lớn của Quân khu.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(64, 5, 'en', 'Military Region 7 Sports & Cultural Center', 'Modern multi-purpose arena for sports & major conferences.', 'Modern multi-purpose arena for sports & major conferences.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(65, 6, 'vi', 'Tuyến Đường Quốc Phòng Tây Nguyên', 'Xây dựng hạ tầng đường giao thông huyết mạch, kết nối khu vực chiến lược Tây Nguyên.', 'Xây dựng hạ tầng đường giao thông huyết mạch, kết nối khu vực chiến lược Tây Nguyên.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(66, 6, 'en', 'Central Highlands Defense Highway', 'Construction of arterial road infrastructure connecting Central Highlands.', 'Construction of arterial road infrastructure connecting Central Highlands.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(67, 7, 'vi', 'Tòa Nhà Điều Hành Chi Nhánh TP.HCM', 'Trụ sở chi nhánh phía Nam với mặt đứng kính tiết kiệm năng lượng, không gian làm việc hiện đại.', 'Trụ sở chi nhánh phía Nam với mặt đứng kính tiết kiệm năng lượng, không gian làm việc hiện đại.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(68, 7, 'en', 'HCMC Branch Executive Building', 'Southern branch office featuring energy-saving glass facade.', 'Southern branch office featuring energy-saving glass facade.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(69, 8, 'vi', 'Tổ Hợp Kho Xưởng Cơ Giới & Kỹ Thuật', 'Cụm nhà xưởng dịch vụ kỹ thuật cơ giới thi công, trang bị cầu trục & dây chuyền bảo dưỡng hiện đại.', 'Cụm nhà xưởng dịch vụ kỹ thuật cơ giới thi công, trang bị cầu trục & dây chuyền bảo dưỡng hiện đại.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(70, 8, 'en', 'Machinery & Technical Workshop Complex', 'Technical service workshop complex equipped with overhead cranes.', 'Technical service workshop complex equipped with overhead cranes.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(71, 9, 'vi', 'Trụ sở Bộ Chỉ Huy Quân Sự Hải Phòng', 'Tòa nhà trụ sở Bộ Chỉ Huy Quân Sự Thành Phố Hải Phòng với quy mô 12.500 m², đạt tiêu chuẩn công trình Quốc phòng cấp I.', 'Tòa nhà trụ sở Bộ Chỉ Huy Quân Sự Thành Phố Hải Phòng với quy mô 12.500 m², đạt tiêu chuẩn công trình Quốc phòng cấp I.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(72, 9, 'en', 'Hai Phong Military Command Headquarters', 'Hai Phong City Military Command headquarters building with 12,500 m² scale, meeting Grade I defense construction standards.', 'Hai Phong City Military Command headquarters building with 12,500 m² scale, meeting Grade I defense construction standards.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(73, 10, 'vi', 'Kho kỹ thuật tên lửa phòng không Sư Đoàn 371', 'Kho kỹ thuật bảo quản khí tài tên lửa phòng không hiện đại với các yêu cầu kỹ thuật đặc biệt về môi trường và an ninh.', 'Kho kỹ thuật bảo quản khí tài tên lửa phòng không hiện đại với các yêu cầu kỹ thuật đặc biệt về môi trường và an ninh.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(74, 10, 'en', 'Air Defense Division 371 Technical Missile Storage Facility', 'Modern air defense missile technical storage with special environmental and security requirements.', 'Modern air defense missile technical storage with special environmental and security requirements.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(75, 11, 'vi', 'Khu Nhà Ở Quân Nhân Chuyên Nghiệp Tây Nguyên', 'Khu nhà ở cho quân nhân chuyên nghiệp quy mô 6 tòa nhà 7 tầng, phục vụ nhu cầu ổn định cuộc sống cho lực lượng vũ trang khu vực Tây Nguyên.', 'Khu nhà ở cho quân nhân chuyên nghiệp quy mô 6 tòa nhà 7 tầng, phục vụ nhu cầu ổn định cuộc sống cho lực lượng vũ trang khu vực Tây Nguyên.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(76, 11, 'en', 'Central Highlands Professional Military Housing Complex', '6-building, 7-story housing complex for professional military personnel in the Central Highlands region.', '6-building, 7-story housing complex for professional military personnel in the Central Highlands region.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(77, 12, 'vi', 'Tổ Hợp Nhà Ở Sĩ Quan Cấp Cao Hà Nội — 12 Tòa Cao Tầng', 'Tổ hợp 12 tòa nhà cao tầng quy mô 35.000 m², phục vụ hơn 1.200 hộ sĩ quan quân đội đang công tác tại Hà Nội.', 'Tổ hợp 12 tòa nhà cao tầng quy mô 35.000 m², phục vụ hơn 1.200 hộ sĩ quan quân đội đang công tác tại Hà Nội.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(78, 12, 'en', 'Hanoi High-Ranking Officer Residential Complex — 12 Tower Buildings', '12-tower, 35,000 m² complex serving over 1,200 military officer households stationed in Hanoi.', '12-tower, 35,000 m² complex serving over 1,200 military officer households stationed in Hanoi.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(79, 13, 'vi', 'Trung Tâm Chỉ Huy Tác Chiến Không Gian Mạng (BQP)', 'Công trình trung tâm dữ liệu và điều hành tác chiến không gian mạng đạt chuẩn an ninh quốc phòng tuyệt mật, kiến trúc bảo mật chống bức xạ điện từ.', 'Công trình trung tâm dữ liệu và điều hành tác chiến không gian mạng đạt chuẩn an ninh quốc phòng tuyệt mật, kiến trúc bảo mật chống bức xạ điện từ.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(80, 13, 'en', 'Cyberspace Command Operations Center (MOD)', 'Top-secret defense command and data center with electromagnetic shielding architecture and high-security standards.', 'Top-secret defense command and data center with electromagnetic shielding architecture and high-security standards.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(81, 14, 'vi', 'Bệnh Viện Quân Dân Y Đa Khoa Khu Vực Miền Trung', 'Bệnh viện quân y hiện đại quy mô 600 giường bệnh, đầy đủ khu hồi sức cấp cứu, trung tâm chẩn đoán hình ảnh và hệ thống phòng mổ áp lực âm tiêu chuẩn quốc tế.', 'Bệnh viện quân y hiện đại quy mô 600 giường bệnh, đầy đủ khu hồi sức cấp cứu, trung tâm chẩn đoán hình ảnh và hệ thống phòng mổ áp lực âm tiêu chuẩn quốc tế.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(82, 14, 'en', 'Central Vietnam Regional Military-Civilian Hospital', '600-bed modern military hospital with international standard negative pressure operating rooms and diagnostic imaging center.', '600-bed modern military hospital with international standard negative pressure operating rooms and diagnostic imaging center.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(83, 15, 'vi', 'Khu Công Nghiệp & Đô Thị Dịch Vụ Cảng Cái Mép', 'Thi công toàn bộ mạng lưới giao thông tải trọng nặng, trạm xử lý nước thải 25.000 m³/ngày đêm, hệ thống cống hộp ngầm và chiếu sáng thông minh.', 'Thi công toàn bộ mạng lưới giao thông tải trọng nặng, trạm xử lý nước thải 25.000 m³/ngày đêm, hệ thống cống hộp ngầm và chiếu sáng thông minh.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(84, 15, 'en', 'Cai Mep International Port Industrial & Service Zone', 'Construction of heavy-duty road network, 25,000 m³/day wastewater treatment plant, and smart lighting infrastructure.', 'Construction of heavy-duty road network, 25,000 m³/day wastewater treatment plant, and smart lighting infrastructure.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(85, 16, 'vi', 'Tổ Hợp Nhà Máy Cơ Khí Đóng Tàu & Sửa Chữa Hải Quân', 'Khu xưởng đóng tàu với kết cấu khung thép nhịp lớn 60m không cột giữa, cầu trục 100 tấn và ụ tàu sửa chữa khí tài hải quân hiện đại.', 'Khu xưởng đóng tàu với kết cấu khung thép nhịp lớn 60m không cột giữa, cầu trục 100 tấn và ụ tàu sửa chữa khí tài hải quân hiện đại.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(86, 16, 'en', 'Naval Shipbuilding & Repair Mechanical Complex', 'Large-span 60m column-free steel workshop equipped with 100-ton overhead cranes and naval dry dock facilities.', 'Large-span 60m column-free steel workshop equipped with 100-ton overhead cranes and naval dry dock facilities.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(87, 17, 'vi', 'Học Viện Hậu Cần — Phân Viện Đào Tạo Sĩ Quan Quốc Tế', 'Cụm giảng đường thông minh, ký túc xá sĩ quan quốc tế và trung tâm mô phỏng chiến thuật hậu cần với trang thiết bị giảng dạy số hóa.', 'Cụm giảng đường thông minh, ký túc xá sĩ quan quốc tế và trung tâm mô phỏng chiến thuật hậu cần với trang thiết bị giảng dạy số hóa.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(88, 17, 'en', 'Military Logistics Academy — International Officer Campus', 'Smart lecture halls, international officer dormitories, and digital tactical logistics simulation center.', 'Smart lecture halls, international officer dormitories, and digital tactical logistics simulation center.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(89, 18, 'vi', 'Hệ Thống Đường Hầm & Công Trình Ngầm Phòng Thủ Ven Biển', 'Công trình công sự ngầm kiên cố chịu được vũ khí công nghệ cao, thi công khoan nổ ngầm sâu trong lòng núi đá hoa cương bảo vệ bờ biển miền Trung.', 'Công trình công sự ngầm kiên cố chịu được vũ khí công nghệ cao, thi công khoan nổ ngầm sâu trong lòng núi đá hoa cương bảo vệ bờ biển miền Trung.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(90, 18, 'en', 'Coastal Defense Tunnel & Underground Bunker System', 'Reinforced deep underground bunker system blasted inside granite mountains for coastal defense protection.', 'Reinforced deep underground bunker system blasted inside granite mountains for coastal defense protection.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(91, 19, 'vi', 'Cụm Nhà Xưởng Logistics & Kho Lạnh Nông Sản Công Nghệ Cao', 'Hệ thống kho lạnh âm sâu -25°C đạt chuẩn HACCP và ISO 22000 phục vụ xuất khẩu nông thủy sản sang thị trường EU và Hoa Kỳ.', 'Hệ thống kho lạnh âm sâu -25°C đạt chuẩn HACCP và ISO 22000 phục vụ xuất khẩu nông thủy sản sang thị trường EU và Hoa Kỳ.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(92, 19, 'en', 'High-Tech Agricultural Cold Storage & Logistics Facility', 'HACCP-certified deep freeze cold storage (-25°C) complex serving agricultural exports to EU and US markets.', 'HACCP-certified deep freeze cold storage (-25°C) complex serving agricultural exports to EU and US markets.', NULL, NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07');

-- --------------------------------------------------------
-- Table structure for `oc_projects`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_projects`;
CREATE TABLE `oc_projects` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `category_id` INT NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `featured_image_id` INT DEFAULT NULL,
  `investor` VARCHAR(255) DEFAULT NULL,
  `location` VARCHAR(255) DEFAULT NULL,
  `scale` VARCHAR(255) DEFAULT NULL,
  `execution_time` VARCHAR(255) DEFAULT NULL,
  `role` VARCHAR(255) DEFAULT NULL,
  `is_featured` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `view_count` INT NOT NULL DEFAULT '0',
  `sort_order` INT NOT NULL DEFAULT '0',
  `custom_fields` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_projects` (19 records)
INSERT INTO `oc_projects` (`id`, `category_id`, `slug`, `featured_image_id`, `investor`, `location`, `scale`, `execution_time`, `role`, `is_featured`, `is_active`, `view_count`, `sort_order`, `custom_fields`, `created_at`, `updated_at`) VALUES
(1, 2, 'cong-trinh-test-update-2026', 75, 'Bộ Quốc Phòng', 'Ba Đình, Hà Nội', '45,000 m²', '18 Tháng', 'Tổng thầu EPC', 1, 1, 45, 1, NULL, '2026-08-14 17:28:29', '2026-08-21 10:12:33'),
(2, 2, 'to-hop-nha-o-quan-nhan-si-quan-cap-cao', 76, 'Công ty 59 - BQP', 'Cầu Giấy, Hà Nội', '35,000 m²', '16 Tháng', 'Chủ đầu tư & Thi công', 1, 1, 0, 2, NULL, '2026-08-18 14:03:42', '2026-08-21 10:12:33'),
(3, 2, 'benh-vien-quan-y-108-khoi-nha-kham-moi', 77, 'Bệnh viện TW Quân đội 108', 'Hai Bà Trưng, Hà Nội', '32,000 m²', '20 Tháng', 'Tổng thầu thi công', 1, 1, 0, 3, NULL, '2026-08-18 14:03:42', '2026-08-21 10:12:33'),
(4, 2, 'trung-tam-van-hoa-the-thao-quan-khu-7', 78, 'Bộ Tư lệnh Quân khu 7', 'Quận Phú Nhuận, TP.HCM', '18,000 m²', '12 Tháng', 'Tổng thầu thi công', 0, 1, 0, 4, NULL, '2026-08-18 14:03:43', '2026-08-21 10:12:33'),
(5, 107, 'co-so-ha-tang-kcn-viet-nam-singapore', 79, 'Tập đoàn VSIP', 'Bình Dương', '150 Hécta', '24 Tháng', 'Nhà thầu hạ tầng chính', 1, 1, 0, 5, NULL, '2026-08-18 14:03:43', '2026-08-21 10:12:33'),
(6, 107, 'cau-cang-hau-can-quan-su-vung-4', 80, 'Bộ Tư lệnh Hải Quân', 'Cam Ranh, Khánh Hòa', 'Tàu 30,000 DWT', '22 Tháng', 'Tổng thầu EPC', 1, 1, 0, 6, NULL, '2026-08-18 14:03:43', '2026-08-21 10:12:33'),
(7, 107, 'tuyen-truc-giao-thong-ket-noi-kcn-dong-nam', 79, 'Bộ Giao Thông Vận Tải', 'Đồng Nai', '36.5 Km', '18 Tháng', 'Nhà thầu thi công chính', 0, 1, 0, 7, NULL, '2026-08-18 14:03:44', '2026-08-21 10:12:33'),
(8, 108, 'so-chi-huy-tac-chien-can-cu-chien-luoc', 75, 'Bộ Quốc Phòng', 'Quân Khu 2', '85 Hécta', '24 Tháng', 'Tổng thầu quân sự đặc biệt', 1, 1, 0, 8, NULL, '2026-08-18 14:03:44', '2026-08-21 10:12:33'),
(9, 108, 'kho-ky-thuat-tong-hop-bo-tu-lenh-pk-kq', 78, 'Quân Chủng PK-KQ', 'Sơn Tây, Hà Nội', '28,000 m²', '14 Tháng', 'Tổng thầu xây lắp', 1, 1, 0, 9, NULL, '2026-08-18 14:03:10', '2026-08-21 10:12:33'),
(10, 108, 'trung-tam-tac-chien-khong-gian-mang-btl-86', 75, 'Bộ Tư Lệnh 86 - BQP', 'Tây Hồ, Hà Nội', '21,000 m²', '15 Tháng', 'Tổng thầu cấp đặc biệt', 1, 1, 0, 10, NULL, '2026-08-18 14:03:11', '2026-08-21 10:12:33'),
(11, 109, 'to-hop-nha-may-lap-rap-thiet-bi-dien-tu', 81, 'Công ty CP Công Nghệ Cao', 'Yên Phong, Bắc Ninh', '55,000 m²', '12 Tháng', 'Tổng thầu thi công', 1, 1, 0, 11, NULL, '2026-08-18 14:03:11', '2026-08-21 10:12:33'),
(12, 109, 'trung-tam-co-gioi-xuong-ky-thuat-59', 81, 'Công ty TNHH MTV 59', 'Long Thành, Đồng Nai', '42,000 m²', '10 Tháng', 'Chủ đầu tư & Thi công', 1, 1, 0, 12, NULL, '2026-08-18 14:03:12', '2026-08-21 10:12:33'),
(13, 109, 'kho-logistics-ngoai-quan-tieu-chuan-quoc-te', 79, 'Tập đoàn Logistics Quốc Tế', 'Đình Vũ, Hải Phòng', '65,000 m²', '14 Tháng', 'Nhà thầu xây dựng chính', 0, 1, 0, 13, NULL, '2026-08-18 14:03:12', '2026-08-21 10:12:33'),
(14, 2, 'benh-vien-quan-dan-y-da-khoa-khu-vuc-mien-trung', 76, 'Quân Khu 5', 'Đà Nẵng', '28,000 m²', '18 Tháng', 'Tổng thầu thi công', 1, 1, 0, 14, NULL, '2026-08-18 14:03:13', '2026-08-21 10:12:33'),
(15, 107, 'khu-cong-nghiep-do-thi-dich-vu-cang-cai-mep', 79, 'Tổng Công Ty Tân Cảng', 'Bà Rịa - Vũng Tàu', '120 Hécta', '20 Tháng', 'Tổng thầu EPC', 1, 1, 0, 15, NULL, '2026-08-18 14:03:14', '2026-08-21 10:12:33'),
(16, 109, 'to-hop-nha-may-co-khi-dong-tau-sua-chua-hai-quan', 81, 'Tổng Cục Công Nghiệp Quốc Phòng', 'Hải Phòng', '52,000 m²', '18 Tháng', 'Tổng thầu thi công', 0, 1, 0, 16, NULL, '2026-08-18 14:03:14', '2026-08-21 10:12:33'),
(17, 2, 'hoc-vien-hau-can-phan-vien-dao-tao-si-quan-quoc-te', 77, 'Học Viện Hậu Cần', 'Long Biên, Hà Nội', '38,000 m²', '16 Tháng', 'Tổng thầu xây dựng', 0, 1, 0, 17, NULL, '2026-08-18 14:03:15', '2026-08-21 10:12:33'),
(18, 108, 'he-thong-duong-ham-cong-trinh-ngam-phong-thu-ven-bien', 75, 'Bộ Tư Lệnh Công Binh', 'Quân Khu 3', '12.5 Km ngầm', '28 Tháng', 'Đơn vị thi công ngầm đặc biệt', 1, 1, 0, 18, NULL, '2026-08-18 14:03:15', '2026-08-21 10:12:33'),
(19, 109, 'cum-nha-xuong-logistics-kho-lanh-nong-san-cong-nghe-cao', 81, 'Tập đoàn Nông nghiệp Công nghệ cao', 'Tiền Giang', '30,000 m²', '10 Tháng', 'Tổng thầu thi công', 0, 1, 0, 19, NULL, '2026-08-18 14:03:16', '2026-08-21 10:12:33');

-- --------------------------------------------------------
-- Table structure for `oc_recruitment`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_recruitment`;
CREATE TABLE `oc_recruitment` (
  `recruitment_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `cate` INT NOT NULL DEFAULT '0',
  `image_og` VARCHAR(255) DEFAULT NULL,
  `deadline` VARCHAR(255) DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT '1',
  `salary_range` VARCHAR(255) DEFAULT NULL,
  `work_location` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`recruitment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_recruitment` (7 records)
INSERT INTO `oc_recruitment` (`recruitment_id`, `cate`, `image_og`, `deadline`, `quantity`, `salary_range`, `work_location`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 0, NULL, '2026-09-08', 1, '20-30 Triệu', 'Hà Nội', 0, 1, '2026-08-14 17:27:51', '2026-08-21 08:37:06'),
(34, 0, NULL, NULL, 3, '18 - 25 triệu', 'Hà Nội', 0, 0, '2026-08-21 08:39:48', '2026-08-21 08:39:48'),
(35, 0, NULL, NULL, 3, '18 - 25 triệu', 'Hà Nội', 0, 0, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(36, 0, NULL, NULL, 3, '18 - 25 triệu', 'Hà Nội', 0, 0, '2026-08-21 09:06:59', '2026-08-21 09:06:59'),
(37, 0, NULL, NULL, 3, '18 - 25 triệu', 'Hà Nội', 0, 0, '2026-08-21 09:18:23', '2026-08-21 09:18:23'),
(38, 0, NULL, NULL, 3, '18 - 25 triệu', 'Hà Nội', 0, 0, '2026-08-21 09:49:53', '2026-08-21 09:49:53'),
(39, 0, NULL, NULL, 3, '18 - 25 triệu', 'Hà Nội', 0, 0, '2026-08-21 10:12:28', '2026-08-21 10:12:28');

-- --------------------------------------------------------
-- Table structure for `oc_recruitment_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_recruitment_description`;
CREATE TABLE `oc_recruitment_description` (
  `recruitment_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `title` VARCHAR(255) NOT NULL,
  `department` VARCHAR(255) DEFAULT NULL,
  `requirements` LONGTEXT DEFAULT NULL,
  `benefits` LONGTEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `pdf` VARCHAR(255) DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `meta_keyword` VARCHAR(255) DEFAULT NULL,
  `meta_title_og` VARCHAR(255) DEFAULT NULL,
  `meta_description_og` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`recruitment_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_recruitment_description` (14 records)
INSERT INTO `oc_recruitment_description` (`recruitment_id`, `language_id`, `title`, `department`, `requirements`, `benefits`, `description`, `pdf`, `meta_title`, `meta_description`, `meta_keyword`, `meta_title_og`, `meta_description_og`, `created_at`, `updated_at`) VALUES
(1, 1, 'Nhân viên kỹ thuật', 'tests', 'stest', 'sets', 'tsete', NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 08:37:06', '2026-08-21 08:37:06'),
(1, 2, 'Technical staff', 'tests', 'tests', 'tests', 'tests', NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 08:37:06', '2026-08-21 08:37:06'),
(34, 1, 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 08:39:48', '2026-08-21 08:39:48'),
(34, 2, 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 08:39:48', '2026-08-21 08:39:48'),
(35, 1, 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(35, 2, 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:02:46', '2026-08-21 09:02:46'),
(36, 1, 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:06:59', '2026-08-21 09:06:59'),
(36, 2, 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:06:59', '2026-08-21 09:06:59'),
(37, 1, 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:18:23', '2026-08-21 09:18:23'),
(37, 2, 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:18:23', '2026-08-21 09:18:23'),
(38, 1, 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:49:53', '2026-08-21 09:49:53'),
(38, 2, 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 09:49:53', '2026-08-21 09:49:53'),
(39, 1, 'Kỹ sư trắc địa công trình 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 10:12:28', '2026-08-21 10:12:28'),
(39, 2, 'Construction Geodetic Engineer 2026', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-08-21 10:12:28', '2026-08-21 10:12:28');

-- --------------------------------------------------------
-- Table structure for `oc_recruitment_form`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_recruitment_form`;
CREATE TABLE `oc_recruitment_form` (
  `recruitment_form_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `recruitment_id` INT NOT NULL,
  `file` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) DEFAULT NULL,
  `title1` VARCHAR(255) DEFAULT NULL,
  `stt` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`recruitment_form_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_redirects`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_redirects`;
CREATE TABLE `oc_redirects` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `source_path` VARCHAR(255) NOT NULL,
  `target_path` VARCHAR(255) NOT NULL,
  `status_code` INT NOT NULL DEFAULT '301',
  `hit_count` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_redirects` (50 records)
INSERT INTO `oc_redirects` (`id`, `source_path`, `target_path`, `status_code`, `hit_count`, `is_active`, `created_at`, `updated_at`) VALUES
(2, '/cong-trinh-xay-dung/1', '/cong-trinh/cong-trinh-test-update-2026', 301, 0, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(3, '/tin-tuc/2', '/tin-tuc/tin-tuc-tong-cong-ty-59', 301, 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(4, '/gioi-thieu.html', '/gioi-thieu', 301, 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(5, '/about.html', '/gioi-thieu', 301, 0, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(6, '/lich-su-truyen-thong.html', '/lich-su-truyen-thong', 301, 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(7, '/ban-lanh-dao.html', '/ban-lanh-dao', 301, 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(8, '/bao-cao-nang-luc.html', '/bao-cao-nang-luc', 301, 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(9, '/nang-luc-thiet-bi.html', '/nang-luc-thiet-bi', 301, 1, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(10, '/cong-trinh-xay-dung.html', '/cong-trinh', 301, 7, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(11, '/du-an-dau-tu.html', '/du-an-dau-tu', 301, 4, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(12, '/cong-ty-thanh-vien.html', '/cong-ty-thanh-vien', 301, 2, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(13, '/tin-tuc.html', '/tin-tuc', 301, 3, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(14, '/tuyen-dung.html', '/tuyen-dung', 301, 0, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(15, '/careers.html', '/tuyen-dung', 301, 0, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(16, '/lien-he.html', '/lien-he', 301, 0, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(17, '/contact.html', '/lien-he', 301, 0, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(18, '/search.html', '/tim-kiem', 301, 0, 1, '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(480, '/cong-trinh-xay-dung/2', '/cong-trinh/so-chi-huy-co-quan-bqp-ha-noi', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(481, '/cong-trinh-xay-dung/3', '/cong-trinh/co-so-ha-tang-kcn-viet-nam-singapore', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(482, '/cong-trinh-xay-dung/4', '/cong-trinh/to-hop-nha-may-san-xuat-cong-nghiep', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(483, '/cong-trinh-xay-dung/5', '/cong-trinh/trung-tam-the-thao-van-hoa-quan-khu-7', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(484, '/cong-trinh-xay-dung/6', '/cong-trinh/tuyen-duong-quoc-phong-tay-nguyen', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(485, '/cong-trinh-xay-dung/7', '/cong-trinh/toa-nha-dieu-hanh-chi-nhanh-tphcm', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(486, '/cong-trinh-xay-dung/8', '/cong-trinh/to-hop-kho-xuong-co-gioi-ky-thuat', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(487, '/cong-trinh-xay-dung/9', '/cong-trinh/tru-so-bo-chi-huy-quan-su-hai-phong', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(488, '/cong-trinh-xay-dung/10', '/cong-trinh/kho-ky-thuat-ten-lua-phong-khong-su-doan-371', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(489, '/cong-trinh-xay-dung/11', '/cong-trinh/khu-nha-o-quan-nhan-chuyen-nghiep-tay-nguyen', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(490, '/cong-trinh-xay-dung/12', '/cong-trinh/to-hop-nha-o-si-quan-cap-cao-ha-noi-12-toa-cao-tang', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(491, '/cong-trinh-xay-dung/13', '/cong-trinh/trung-tam-chi-huy-tac-chien-khong-gian-mang-bqp', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(492, '/cong-trinh-xay-dung/14', '/cong-trinh/benh-vien-quan-dan-y-da-khoa-khu-vuc-mien-trung', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(493, '/cong-trinh-xay-dung/15', '/cong-trinh/khu-cong-nghiep-do-thi-dich-vu-cang-cai-mep', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(494, '/cong-trinh-xay-dung/16', '/cong-trinh/to-hop-nha-may-co-khi-dong-tau-sua-chua-hai-quan', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(495, '/cong-trinh-xay-dung/17', '/cong-trinh/hoc-vien-hau-can-phan-vien-dao-tao-si-quan-quoc-te', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(496, '/cong-trinh-xay-dung/18', '/cong-trinh/he-thong-duong-ham-cong-trinh-ngam-phong-thu-ven-bien', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(497, '/cong-trinh-xay-dung/19', '/cong-trinh/cum-nha-xuong-logistics-kho-lanh-nong-san-cong-nghe-cao', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(498, '/tin-tuc/1', '/tin-tuc/cong-ty-59-to-chuc-kiem-tra-dieu-lenh-doi-ngu-va-quan-ly-bo-doi-nam-2026', 301, 43, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(500, '/tin-tuc/3', '/tin-tuc/chuong-trinh-giao-luu-teambuilding-2026-gan-ket-tinh-than-dong-doi', 301, 2, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(501, '/tin-tuc/4', '/tin-tuc/cong-ty-59-vinh-du-nhan-bang-khen-bo-quoc-phong-ve-thanh-tich-xay-dung-cong-trinh-trong-diem-2025', 301, 1, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(502, '/tin-tuc/5', '/tin-tuc/le-ky-ket-hop-dong-xay-dung-so-chi-huy-quan-doan-tai-tay-nguyen', 301, 1, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(503, '/tin-tuc/6', '/tin-tuc/dang-bo-cong-ty-59-to-chuc-hoc-tap-quan-triet-nghi-quyet-dai-hoi-dang-lan-thu-xiv', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(504, '/tin-tuc/7', '/tin-tuc/cong-ty-59-hoan-thanh-vuot-tien-do-cong-trinh-trung-tam-huan-luyen-quan-su-tai-ha-nam', 301, 1, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(505, '/tin-tuc/8', '/tin-tuc/cong-ty-59-to-chuc-hoi-thao-the-duc-the-thao-chao-mung-ngay-thanh-lap-quan-doi-nhan-dan-viet-nam-2212', 301, 1, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(506, '/tin-tuc/9', '/tin-tuc/khoi-cong-xay-dung-khu-nha-o-si-quan-quan-doi-tai-ha-noi-du-an-tri-gia-680-ty-dong', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(507, '/tin-tuc/10', '/tin-tuc/cong-ty-59-don-nhan-chung-nhan-cong-trinh-xanh-leed-gold-cho-du-an-so-chi-huy-quan-doan', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(508, '/tin-tuc/11', '/tin-tuc/ban-giao-cong-trinh-benh-vien-quan-dan-y-59-vuot-tien-do-60-ngay-tai-quan-khu-4', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(509, '/tin-tuc/12', '/tin-tuc/doan-thanh-nien-cong-ty-59-to-chuc-chien-dich-tinh-nguyen-mua-he-xanh-ho-tro-xay-dung-diem-truong-vung-cao', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(510, '/tin-tuc/13', '/tin-tuc/hoi-nghi-ung-dung-cong-nghe-bim-va-trac-dac-bay-khong-nguoi-lai-drone-4k-trong-thi-cong-ha-tang-2026', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(511, '/tin-tuc/14', '/tin-tuc/ky-ket-hop-tac-dao-tao-va-chuyen-giao-cong-nghe-vat-lieu-moi-voi-hoc-vien-ky-thuat-quan-su', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(512, '/tin-tuc/15', '/tin-tuc/cong-doan-cong-ty-59-phat-dong-dot-thi-dua-cao-diem-90-ngay-dem-hoan-thanh-vuot-muc-ke-hoach-2026', 301, 0, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(3607, '/tin-tuc/55', '/tin-tuc/tin-tuc-tong-cong-ty-59-2', 301, 3, 1, '2026-08-20 08:41:11', '2026-08-20 08:41:11');

-- --------------------------------------------------------
-- Table structure for `oc_role_permissions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_role_permissions`;
CREATE TABLE `oc_role_permissions` (
  `role_id` BIGINT UNSIGNED,
  `permission_id` BIGINT UNSIGNED,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`role_id`, `permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_roles`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_roles`;
CREATE TABLE `oc_roles` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `display_name` VARCHAR(255) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_roles` (3 records)
INSERT INTO `oc_roles` (`id`, `name`, `display_name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'superadmin', 'Tổng Giám đốc / Super Admin', 'Toàn quyền quản trị hệ thống', '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(2, 'admin', 'Quản trị viên', 'Quản trị nội dung và nghiệp vụ', '2026-08-14 17:28:35', '2026-08-14 17:28:35'),
(3, 'editor', 'Biên tập viên', 'Biên tập bài viết và hình ảnh', '2026-08-14 17:28:35', '2026-08-14 17:28:35');

-- --------------------------------------------------------
-- Table structure for `oc_seo_metadata`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_seo_metadata`;
CREATE TABLE `oc_seo_metadata` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `entity_type` VARCHAR(255) NOT NULL,
  `entity_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `canonical_url` VARCHAR(255) DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` LONGTEXT DEFAULT NULL,
  `meta_keywords` VARCHAR(255) DEFAULT NULL,
  `og_title` VARCHAR(255) DEFAULT NULL,
  `og_description` LONGTEXT DEFAULT NULL,
  `og_image_id` INT DEFAULT NULL,
  `robots` VARCHAR(255) NOT NULL DEFAULT 'index, follow',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_setting`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_setting`;
CREATE TABLE `oc_setting` (
  `setting_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `group` VARCHAR(255) NOT NULL,
  `key` VARCHAR(255) NOT NULL,
  `value` LONGTEXT DEFAULT NULL,
  `serialized` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`setting_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_setting` (211 records)
INSERT INTO `oc_setting` (`setting_id`, `group`, `key`, `value`, `serialized`, `created_at`, `updated_at`) VALUES
(1, 'config', 'home_section_hero_enable', '0', 0, '2026-08-14 17:28:31', '2026-08-21 10:12:26'),
(2, 'config', 'home_section_metrics_enable', '0', 0, '2026-08-14 17:28:31', '2026-08-21 10:12:27'),
(3, 'config', 'home_section_capabilities_enable', '0', 0, '2026-08-14 17:28:31', '2026-08-21 10:12:27'),
(4, 'config', 'home_section_projects_enable', '0', 0, '2026-08-14 17:28:31', '2026-08-21 10:12:27'),
(5, 'config', 'home_section_video_enable', '0', 0, '2026-08-14 17:28:31', '2026-08-21 09:49:41'),
(6, 'config', 'home_section_news_enable', '0', 0, '2026-08-14 17:28:31', '2026-08-21 10:12:27'),
(7, 'config', 'home_section_subsidiaries_enable', '0', 0, '2026-08-14 17:28:31', '2026-08-21 10:12:27'),
(8, 'config', 'home_section_partners_enable', '0', 0, '2026-08-14 17:28:31', '2026-08-14 17:28:31'),
(9, 'config', 'test_cache_key', 'Updated Value', 0, '2026-08-14 17:28:34', '2026-08-21 10:12:23'),
(10, 'header', 'config_logo', 'https://company59.vn/pictures/logo/logo-vi.png', 0, '2026-08-14 17:28:36', '2026-08-19 10:07:24'),
(11, 'header', 'config_logo_en', 'https://company59.vn/pictures/logo/logo-en.png', 0, '2026-08-14 17:28:36', '2026-08-19 10:07:24'),
(12, 'header', 'config_logo_min', 'https://company59.vn/pictures/logo/logo-min.png', 0, '2026-08-14 17:28:36', '2026-08-19 10:07:24'),
(13, 'header', 'config_logo_en_min', 'https://company59.vn/pictures/logo/logo-en-min.png', 0, '2026-08-14 17:28:36', '2026-08-19 10:07:24'),
(14, 'header', 'config_slogan', 'AN TOÀN - HIỆU QUẢ - TỪNG BƯỚC PHÁT TRIỂN VỮNG CHẮC', 0, '2026-08-14 17:28:36', '2026-08-14 17:28:36'),
(15, 'header', 'config_slogan_en', 'SAFETY - EFFICIENCY - STEADY DEVELOPMENT', 0, '2026-08-14 17:28:36', '2026-08-14 17:28:36'),
(16, 'contact', 'config_address', 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội', 0, '2026-08-14 17:28:36', '2026-08-14 17:28:36'),
(17, 'contact', 'config_address_en', 'No. 59, Ly Nam De St, Cua Dong Ward, Hoan Kiem Dist, Hanoi', 0, '2026-08-14 17:28:36', '2026-08-14 17:28:36'),
(18, 'contact', 'config_hotline', '(024) 3845 5959 - 0988 595 959', 0, '2026-08-14 17:28:36', '2026-08-14 17:28:36'),
(19, 'contact', 'config_fax', '(024) 3845 5960', 0, '2026-08-14 17:28:37', '2026-08-14 17:28:37'),
(20, 'contact', 'config_email', 'info@company59.vn', 0, '2026-08-14 17:28:37', '2026-08-14 17:28:37'),
(21, 'contact', 'config_website', 'https://company59.vn', 0, '2026-08-14 17:28:37', '2026-08-14 17:28:37'),
(22, 'contact', 'config_map_iframe', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3723.86385588142!2d105.843152!3d21.038133!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3135aba64931a74d%3A0x6b97666d92582bf4!2zNTkgTMO9IE5hbSDEkOG6vywgQ-G7rWEgxJDDtG5nLCBIb8OgbiBLaeG6v20sIEjDoCBO4buZaQ!5e0!3m2!1svi!2svn!4v1700000000000!5m2!1svi!2svn', 0, '2026-08-14 17:28:37', '2026-08-20 12:47:09'),
(23, 'social', 'config_link_facebook', 'https://facebook.com/company59vn', 0, '2026-08-14 17:28:37', '2026-08-14 17:28:37'),
(24, 'social', 'config_link_youtube', 'https://youtube.com/@company59vn', 0, '2026-08-14 17:28:37', '2026-08-14 17:28:37'),
(25, 'social', 'config_link_linkedin', 'https://linkedin.com/company/company59', 0, '2026-08-14 17:28:37', '2026-08-14 17:28:37'),
(26, 'social', 'config_link_webmail', 'http://mail.company59.vn/webmail/', 0, '2026-08-14 17:28:37', '2026-08-14 17:28:37'),
(27, 'tracking', 'config_google_analytics', '<!-- Global site tag (gtag.js) - Google Analytics -->\n<script async src="https://www.googletagmanager.com/gtag/js?id=G-COMPANY59"></script>\n<script>\n  window.dataLayer = window.dataLayer || [];\n  function gtag(){dataLayer.push(arguments);}\n  gtag(''js'', new Date());\n  gtag(''config'', ''G-COMPANY59'');\n</script>', 0, '2026-08-14 17:28:37', '2026-08-14 17:28:37'),
(28, 'trust_bar', 'trust_item_1_title_vi', 'ISO 9001 & ISO 45001', 0, '2026-08-14 17:28:38', '2026-08-14 17:28:38'),
(29, 'trust_bar', 'trust_item_1_desc_vi', 'Chất lượng & HSE', 0, '2026-08-14 17:28:38', '2026-08-14 17:28:38'),
(30, 'trust_bar', 'trust_item_1_title_en', 'ISO 9001 & ISO 45001', 0, '2026-08-14 17:28:38', '2026-08-14 17:28:38'),
(31, 'trust_bar', 'trust_item_1_desc_en', 'Quality & HSE Certified', 0, '2026-08-14 17:28:38', '2026-08-14 17:28:38'),
(32, 'trust_bar', 'trust_item_1_icon', 'fa-solid fa-certificate', 0, '2026-08-14 17:28:38', '2026-08-14 17:28:38'),
(33, 'trust_bar', 'trust_item_2_title_vi', 'An Toàn HSE Quân Đội', 0, '2026-08-14 17:28:38', '2026-08-14 17:28:38'),
(34, 'trust_bar', 'trust_item_2_desc_vi', '0 Sự cố an toàn mọi dự án', 0, '2026-08-14 17:28:38', '2026-08-14 17:28:38'),
(35, 'trust_bar', 'trust_item_2_title_en', 'Military HSE Safety', 0, '2026-08-14 17:28:39', '2026-08-14 17:28:39'),
(36, 'trust_bar', 'trust_item_2_desc_en', '0 Safety Incidents', 0, '2026-08-14 17:28:39', '2026-08-14 17:28:39'),
(37, 'trust_bar', 'trust_item_2_icon', 'fa-solid fa-shield-halved', 0, '2026-08-14 17:28:39', '2026-08-14 17:28:39'),
(38, 'trust_bar', 'trust_item_3_title_vi', 'Chính Sách ESG Bền Vững', 0, '2026-08-14 17:28:39', '2026-08-14 17:28:39'),
(39, 'trust_bar', 'trust_item_3_desc_vi', 'Giảm 25% phát thải nhà kính', 0, '2026-08-14 17:28:39', '2026-08-14 17:28:39'),
(40, 'trust_bar', 'trust_item_3_title_en', 'Sustainable ESG Policy', 0, '2026-08-14 17:28:39', '2026-08-14 17:28:39'),
(41, 'trust_bar', 'trust_item_3_desc_en', '-25% Carbon Emission', 0, '2026-08-14 17:28:39', '2026-08-14 17:28:39'),
(42, 'trust_bar', 'trust_item_3_icon', 'fa-solid fa-leaf', 0, '2026-08-14 17:28:40', '2026-08-14 17:28:40'),
(43, 'trust_bar', 'trust_item_4_title_vi', 'Huân Chương Lao Động', 0, '2026-08-14 17:28:40', '2026-08-14 17:28:40'),
(44, 'trust_bar', 'trust_item_4_desc_vi', 'Đơn vị Thi đua Xuất sắc BQP', 0, '2026-08-14 17:28:40', '2026-08-14 17:28:40'),
(45, 'trust_bar', 'trust_item_4_title_en', 'Labor Medals', 0, '2026-08-14 17:28:40', '2026-08-14 17:28:40'),
(46, 'trust_bar', 'trust_item_4_desc_en', 'MOD Excellence Unit', 0, '2026-08-14 17:28:40', '2026-08-14 17:28:40'),
(47, 'trust_bar', 'trust_item_4_icon', 'fa-solid fa-award', 0, '2026-08-14 17:28:40', '2026-08-14 17:28:40'),
(48, 'counters', 'stat_1_val', '450,000 m²', 0, '2026-08-14 17:28:40', '2026-08-21 10:12:34'),
(49, 'counters', 'stat_1_title_vi', 'Tổng diện tích sàn đã thi công', 0, '2026-08-14 17:28:40', '2026-08-21 10:12:34'),
(50, 'counters', 'stat_1_title_en', 'Total Floor Area Constructed', 0, '2026-08-14 17:28:41', '2026-08-21 09:49:59'),
(51, 'counters', 'stat_2_val', '100%', 0, '2026-08-14 17:28:41', '2026-08-21 09:50:00'),
(52, 'counters', 'stat_2_title_vi', 'Đúng & vượt tiến độ hợp đồng', 0, '2026-08-14 17:28:41', '2026-08-21 09:50:00'),
(53, 'counters', 'stat_2_title_en', 'On-Time Contract Completion', 0, '2026-08-14 17:28:41', '2026-08-21 09:50:00'),
(54, 'counters', 'stat_3_val', '0 Sự Cố', 0, '2026-08-14 17:28:41', '2026-08-21 09:50:00'),
(55, 'counters', 'stat_3_title_vi', 'An toàn lao động HSE tuyệt đối', 0, '2026-08-14 17:28:41', '2026-08-21 09:50:00'),
(56, 'counters', 'stat_3_title_en', 'Zero HSE Safety Incidents', 0, '2026-08-14 17:28:41', '2026-08-21 09:50:00'),
(57, 'counters', 'stat_4_val', '99.8%', 0, '2026-08-14 17:28:41', '2026-08-21 09:50:01'),
(58, 'counters', 'stat_4_title_vi', 'Tuân thủ ngân sách phê duyệt', 0, '2026-08-14 17:28:42', '2026-08-21 09:50:01'),
(59, 'counters', 'stat_4_title_en', 'Budget Variance Accuracy', 0, '2026-08-14 17:28:42', '2026-08-21 09:50:01'),
(60, 'counters', 'evidence_section_subtitle_vi', 'Minh Bạch Năng Lực', 0, '2026-08-17 09:13:44', '2026-08-21 10:12:34'),
(61, 'counters', 'evidence_section_subtitle_en', 'Capacity Transparency', 0, '2026-08-17 09:13:44', '2026-08-21 09:49:59'),
(62, 'counters', 'evidence_section_title_vi', 'BÁO CÁO NĂNG LỰC — SỐ LIỆU THỰC TẾ', 0, '2026-08-17 09:13:44', '2026-08-21 09:49:59'),
(63, 'counters', 'evidence_section_title_en', 'CAPACITY REPORT — FACTUAL METRICS', 0, '2026-08-17 09:13:44', '2026-08-21 09:49:59'),
(64, 'counters', 'stat_1_icon', 'fa-solid fa-ruler-combined', 0, '2026-08-17 09:13:44', '2026-08-21 09:49:59'),
(65, 'counters', 'stat_1_desc_vi', 'Bao gồm các sở chỉ huy, trung tâm điều hành quốc phòng, hạ tầng KCN và nhà xưởng hiện đại.', 0, '2026-08-17 09:13:44', '2026-08-21 10:12:34'),
(66, 'counters', 'stat_1_desc_en', 'Including command headquarters, national defense operations centers, industrial park infrastructure and modern workshops.', 0, '2026-08-17 09:13:44', '2026-08-21 09:49:59'),
(67, 'counters', 'stat_2_icon', 'fa-solid fa-clock-rotate-left', 0, '2026-08-17 09:13:44', '2026-08-21 09:50:00'),
(68, 'counters', 'stat_2_desc_vi', 'Tất cả các công trình đều bàn giao đúng hoặc trước thời hạn cam kết với chất lượng kiểm định tốt nhất.', 0, '2026-08-17 09:13:44', '2026-08-21 09:50:00'),
(69, 'counters', 'stat_2_desc_en', 'All projects handed over on or ahead of committed schedule with the highest accredited quality standards.', 0, '2026-08-17 09:13:45', '2026-08-21 09:50:00'),
(70, 'counters', 'stat_3_icon', 'fa-solid fa-shield-virus', 0, '2026-08-17 09:13:45', '2026-08-21 09:50:00'),
(71, 'counters', 'stat_3_desc_vi', 'Áp dụng nghiêm ngặt quy trình quản lý ISO 45001:2018 và bảo hộ lao động tiêu chuẩn Quân đội.', 0, '2026-08-17 09:13:45', '2026-08-21 09:50:00'),
(72, 'counters', 'stat_3_desc_en', 'Strict implementation of ISO 45001:2018 management procedures and Military occupational safety standards.', 0, '2026-08-17 09:13:45', '2026-08-21 09:50:01'),
(73, 'counters', 'stat_4_icon', 'fa-solid fa-file-invoice-dollar', 0, '2026-08-17 09:13:45', '2026-08-21 09:50:01'),
(74, 'counters', 'stat_4_desc_vi', 'Quản lý chi phí chặt chẽ, minh bạch tài chính và không phát sinh chi phí ngoài dự toán ban đầu.', 0, '2026-08-17 09:13:45', '2026-08-21 09:50:01'),
(75, 'counters', 'stat_4_desc_en', 'Rigorous cost management, financial transparency, and zero unaccounted expenditures outside initial estimates.', 0, '2026-08-17 09:13:45', '2026-08-21 09:50:01'),
(76, 'hero_stats', 'hero_stat_1_num', '49', 0, '2026-08-17 09:13:46', '2026-08-21 10:12:35'),
(77, 'hero_stats', 'hero_stat_1_unit_vi', 'Năm', 0, '2026-08-17 09:13:46', '2026-08-21 10:12:35'),
(78, 'hero_stats', 'hero_stat_1_unit_en', 'Years', 0, '2026-08-17 09:13:46', '2026-08-21 10:12:35'),
(79, 'hero_stats', 'hero_stat_1_lbl_vi', 'Kinh nghiệm thi công', 0, '2026-08-17 09:13:46', '2026-08-21 10:12:35'),
(80, 'hero_stats', 'hero_stat_1_lbl_en', 'Construction Experience', 0, '2026-08-17 09:13:46', '2026-08-21 10:12:35'),
(81, 'hero_stats', 'hero_stat_2_num', '450k+', 0, '2026-08-17 09:13:46', '2026-08-21 09:50:02'),
(82, 'hero_stats', 'hero_stat_2_unit_vi', '', 0, '2026-08-17 09:13:46', '2026-08-21 09:50:02'),
(83, 'hero_stats', 'hero_stat_2_unit_en', '', 0, '2026-08-17 09:13:46', '2026-08-21 09:50:02'),
(84, 'hero_stats', 'hero_stat_2_lbl_vi', 'm² Sàn hoàn thành', 0, '2026-08-17 09:13:46', '2026-08-21 09:50:02'),
(85, 'hero_stats', 'hero_stat_2_lbl_en', 'm² Completed Floor', 0, '2026-08-17 09:13:47', '2026-08-21 09:50:02'),
(86, 'hero_stats', 'hero_stat_3_num', '100%', 0, '2026-08-17 09:13:47', '2026-08-21 09:50:03'),
(87, 'hero_stats', 'hero_stat_3_unit_vi', '', 0, '2026-08-17 09:13:47', '2026-08-21 09:50:03'),
(88, 'hero_stats', 'hero_stat_3_unit_en', '', 0, '2026-08-17 09:13:47', '2026-08-21 09:50:03'),
(89, 'hero_stats', 'hero_stat_3_lbl_vi', 'Đúng & Vượt tiến độ', 0, '2026-08-17 09:13:47', '2026-08-21 09:50:03'),
(90, 'hero_stats', 'hero_stat_3_lbl_en', 'On & Ahead of Schedule', 0, '2026-08-17 09:13:47', '2026-08-21 09:50:03'),
(91, 'hero_stats', 'hero_stat_4_num', '0', 0, '2026-08-17 09:13:47', '2026-08-21 09:50:03'),
(92, 'hero_stats', 'hero_stat_4_unit_vi', 'Sự cố', 0, '2026-08-17 09:13:47', '2026-08-21 09:50:04'),
(93, 'hero_stats', 'hero_stat_4_unit_en', 'Incidents', 0, '2026-08-17 09:13:48', '2026-08-21 09:50:04'),
(94, 'hero_stats', 'hero_stat_4_lbl_vi', 'An toàn lao động HSE', 0, '2026-08-17 09:13:48', '2026-08-21 09:50:04'),
(95, 'hero_stats', 'hero_stat_4_lbl_en', 'HSE Workplace Safety', 0, '2026-08-17 09:13:48', '2026-08-21 09:50:04'),
(96, 'video_showcase', 'video_section_subtitle_vi', 'Trực Quan Hóa Thi Công', 0, '2026-08-17 10:49:05', '2026-08-21 10:12:36'),
(97, 'video_showcase', 'video_section_subtitle_en', 'Visual Construction Monitoring', 0, '2026-08-17 10:49:05', '2026-08-21 10:12:36'),
(98, 'video_showcase', 'video_section_title_vi', 'DRONE 4K & TIMELAPSE — <span>GIÁM SÁT CÔNG TRƯỜNG</span>', 0, '2026-08-17 10:49:05', '2026-08-21 09:50:04'),
(99, 'video_showcase', 'video_section_title_en', 'DRONE 4K & TIMELAPSE — <span>SITE SURVEILLANCE</span>', 0, '2026-08-17 10:49:05', '2026-08-21 09:50:05'),
(100, 'video_showcase', 'video_stat_1_icon', 'fa-solid fa-list-check', 0, '2026-08-17 10:49:05', '2026-08-21 09:50:05'),
(101, 'video_showcase', 'video_stat_1_title_vi', 'Tiến Độ Dự Án Sở Chỉ Huy BQP', 0, '2026-08-17 10:49:06', '2026-08-21 10:12:36'),
(102, 'video_showcase', 'video_stat_1_title_en', 'MOD Command Center Project Progress', 0, '2026-08-17 10:49:06', '2026-08-21 10:12:36'),
(103, 'video_showcase', 'video_stat_1_val', '98.4%', 0, '2026-08-17 10:49:06', '2026-08-21 10:12:36'),
(104, 'video_showcase', 'video_stat_1_percent', '98.4', 0, '2026-08-17 10:49:06', '2026-08-21 10:12:36'),
(105, 'video_showcase', 'video_stat_1_meta_left_vi', 'Hoàn thiện kết cấu & nội thất', 0, '2026-08-17 10:49:06', '2026-08-21 09:50:06'),
(106, 'video_showcase', 'video_stat_1_meta_left_en', 'Structure & Interior Finishing', 0, '2026-08-17 10:49:06', '2026-08-21 09:50:06'),
(107, 'video_showcase', 'video_stat_1_meta_right_vi', 'Vượt 16 ngày', 0, '2026-08-17 10:49:06', '2026-08-21 10:12:37'),
(108, 'video_showcase', 'video_stat_1_meta_right_en', '16 Days Ahead', 0, '2026-08-17 10:49:06', '2026-08-21 10:12:37'),
(109, 'video_showcase', 'video_stat_2_icon', 'fa-solid fa-shield-heart', 0, '2026-08-17 10:49:06', '2026-08-21 09:50:06'),
(110, 'video_showcase', 'video_stat_2_title_vi', 'Chỉ Số An Toàn Lao Động (HSE)', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:06'),
(111, 'video_showcase', 'video_stat_2_title_en', 'Occupational Safety Index (HSE)', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:07'),
(112, 'video_showcase', 'video_stat_2_val', '100%', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:07'),
(113, 'video_showcase', 'video_stat_2_percent', '100', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:07'),
(114, 'video_showcase', 'video_stat_2_meta_left_vi', '360,000+ Giờ làm việc an toàn', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:07'),
(115, 'video_showcase', 'video_stat_2_meta_left_en', '360,000+ Safe Working Hours', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:07'),
(116, 'video_showcase', 'video_stat_2_meta_right_vi', '0 Sự cố', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:07'),
(117, 'video_showcase', 'video_stat_2_meta_right_en', '0 Incidents', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:07'),
(118, 'video_showcase', 'video_stat_3_icon', 'fa-solid fa-coins', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:07'),
(119, 'video_showcase', 'video_stat_3_title_vi', 'Quản Lý Ngân Sách Định Mức', 0, '2026-08-17 10:49:07', '2026-08-21 09:50:07'),
(120, 'video_showcase', 'video_stat_3_title_en', 'Normative Budget Management', 0, '2026-08-17 10:49:08', '2026-08-21 09:50:08'),
(121, 'video_showcase', 'video_stat_3_val', '99.8%', 0, '2026-08-17 10:49:08', '2026-08-21 09:50:08'),
(122, 'video_showcase', 'video_stat_3_percent', '99.8', 0, '2026-08-17 10:49:08', '2026-08-21 09:50:08'),
(123, 'video_showcase', 'video_stat_3_meta_left_vi', 'Chuẩn kiểm toán BQP', 0, '2026-08-17 10:49:08', '2026-08-21 09:50:08'),
(124, 'video_showcase', 'video_stat_3_meta_left_en', 'MOD Audited Standard', 0, '2026-08-17 10:49:08', '2026-08-21 09:50:08'),
(125, 'video_showcase', 'video_stat_3_meta_right_vi', 'Đúng ngân sách', 0, '2026-08-17 10:49:08', '2026-08-21 09:50:08'),
(126, 'video_showcase', 'video_stat_3_meta_right_en', 'On Budget', 0, '2026-08-17 10:49:08', '2026-08-21 09:50:08'),
(127, 'config', 'home_section_compliance_enable', '1', 0, '2026-08-18 16:16:44', '2026-08-21 10:12:25'),
(128, 'config', 'compliance_subtitle_vi', 'Kiểm Định & Chứng Nhận Quốc Tế', 0, '2026-08-18 16:16:44', '2026-08-18 16:16:44'),
(129, 'config', 'compliance_title_vi', 'HỆ THỐNG QUẢN LÝ <span>ISO & ESG 2026</span>', 0, '2026-08-18 16:16:44', '2026-08-18 16:16:44'),
(130, 'config', 'iso_card_1_title', 'ISO 9001:2015 BQP', 0, '2026-08-18 16:16:44', '2026-08-21 10:12:26'),
(131, 'config', 'iso_card_1_tag_vi', 'Chất Lượng Công Trình Quân Sự', 0, '2026-08-18 16:16:44', '2026-08-18 16:16:44'),
(132, 'config', 'iso_card_1_items_vi', 'Kiểm định vật tư 100%\nGiám sát 3 cấp chuẩn BQP', 0, '2026-08-18 16:16:44', '2026-08-21 09:49:52'),
(133, 'config', 'home_section_careers_enable', '1', 0, '2026-08-18 16:16:44', '2026-08-21 10:12:26'),
(134, 'config', 'careers_banner_title_vi', 'TUYỂN DỤNG KỸ SƯ CÔNG TRÌNH 2026', 0, '2026-08-18 16:16:44', '2026-08-21 10:12:26'),
(135, 'config', 'home_section_contact_enable', '0', 0, '2026-08-18 16:16:45', '2026-08-18 16:16:45'),
(136, 'config', 'compliance_subtitle_en', 'Global Trust & Standards', 0, '2026-08-18 16:16:45', '2026-08-18 16:16:45'),
(137, 'config', 'iso_card_1_tag_en', 'Supreme Quality Management', 0, '2026-08-18 16:16:46', '2026-08-18 16:16:46'),
(138, 'config', 'iso_card_2_title', 'ISO 45001:2018 (HSE)', 0, '2026-08-18 16:19:16', '2026-08-18 16:19:16'),
(139, 'config', 'iso_card_3_title', 'Tiêu Chuẩn ESG', 0, '2026-08-18 16:19:17', '2026-08-18 16:19:17'),
(140, 'config', 'compliance_title_en', 'SUSTAINABILITY <span>ISO, HSE & ESG CERTIFICATIONS</span>', 0, '2026-08-21 09:36:00', '2026-08-21 09:36:00'),
(141, 'config', 'iso_card_1_icon', 'fa-solid fa-square-check', 0, '2026-08-21 09:36:00', '2026-08-21 09:36:00'),
(142, 'config', 'iso_card_1_items_en', '100% incoming material inspection before construction\r\n3-tier technical supervision under MOD standards\r\nRigorous quality acceptance for every milestone', 0, '2026-08-21 09:36:00', '2026-08-21 09:36:00'),
(143, 'config', 'iso_card_2_icon', 'fa-solid fa-hard-hat', 0, '2026-08-21 09:36:00', '2026-08-21 09:36:00'),
(144, 'config', 'iso_card_2_tag_vi', 'An Toàn & Sức Khỏe Nghề Nghiệp', 0, '2026-08-21 09:36:01', '2026-08-21 09:36:01'),
(145, 'config', 'iso_card_2_tag_en', 'Occupational Health & Safety', 0, '2026-08-21 09:36:01', '2026-08-21 09:36:01'),
(146, 'config', 'iso_card_2_items_vi', '100% Kỹ sư và công nhân huấn luyện HSE\r\nTrang bị bảo hộ đạt tiêu chuẩn quốc tế\r\nDuy trì chỉ số 0 tai nạn lao động nghiêm trọng', 0, '2026-08-21 09:36:01', '2026-08-21 09:36:01'),
(147, 'config', 'iso_card_2_items_en', '100% engineers & workers HSE safety certified\r\nInternational standard PPE protective gear\r\nZero serious workplace safety incidents', 0, '2026-08-21 09:36:01', '2026-08-21 09:36:01'),
(148, 'config', 'iso_card_3_icon', 'fa-solid fa-leaf', 0, '2026-08-21 09:36:01', '2026-08-21 09:36:01'),
(149, 'config', 'iso_card_3_tag_vi', 'Phát Triển Bền Vững Môi Trường', 0, '2026-08-21 09:36:01', '2026-08-21 09:36:01'),
(150, 'config', 'iso_card_3_tag_en', 'Environmental Sustainability', 0, '2026-08-21 09:36:01', '2026-08-21 09:36:01'),
(151, 'config', 'iso_card_3_items_vi', 'Giảm 25% phát thải khí carbon tại công trường\r\nTái chế 85% rác thải phế liệu xây dựng\r\nỨng dụng công nghệ thi công xanh tiết kiệm điện', 0, '2026-08-21 09:36:01', '2026-08-21 09:36:01'),
(152, 'config', 'iso_card_3_items_en', '25% carbon emission reduction on-site\r\n85% construction debris recycling rate\r\nGreen eco-friendly power-saving technologies', 0, '2026-08-21 09:36:02', '2026-08-21 09:36:02'),
(153, 'config', 'iso_card_4_icon', 'fa-solid fa-medal', 0, '2026-08-21 09:36:02', '2026-08-21 09:36:02'),
(154, 'config', 'iso_card_4_title_vi', 'Khen Thưởng BQP', 0, '2026-08-21 09:36:02', '2026-08-21 09:36:02'),
(155, 'config', 'iso_card_4_title_en', 'Defense Honors & Awards', 0, '2026-08-21 09:36:02', '2026-08-21 09:36:02'),
(156, 'config', 'iso_card_4_tag_vi', 'Huân Chương & Danh Hiệu', 0, '2026-08-21 09:36:02', '2026-08-21 09:36:02'),
(157, 'config', 'iso_card_4_tag_en', 'State & Military Medals', 0, '2026-08-21 09:36:03', '2026-08-21 09:36:03'),
(158, 'config', 'careers_banner_title_en', 'JOIN COMPANY 59 TEAM', 0, '2026-08-21 09:36:03', '2026-08-21 09:36:03'),
(159, 'config', 'careers_banner_desc_vi', 'Chúng tôi luôn chào đón các kỹ sư, chuyên gia và công nhân lành nghề có tâm huyết, sẵn sàng cùng Công ty 59 kiến tạo nên những công trình vươn tầm.', 0, '2026-08-21 09:36:03', '2026-08-21 09:36:03'),
(160, 'config', 'careers_banner_desc_en', 'We warmly welcome engineers, specialists and skilled personnel dedicated to building landmark defense and civil projects together with Company 59.', 0, '2026-08-21 09:36:03', '2026-08-21 09:36:03'),
(161, 'config', 'careers_banner_items_vi', 'Kỹ sư Xây dựng Dân dụng & Công nghiệp\r\nKỹ sư Cầu đường, Hạ tầng kỹ thuật\r\nChuyên viên Kế hoạch - Vật tư - An toàn HSE', 0, '2026-08-21 09:36:03', '2026-08-21 09:36:03'),
(162, 'config', 'careers_banner_items_en', 'Civil & Industrial Construction Engineers\r\nRoad, Bridge & Infrastructure Engineers\r\nPlanning, Material & HSE Safety Specialists', 0, '2026-08-21 09:36:03', '2026-08-21 09:36:03'),
(163, 'config', 'careers_download_title_vi', 'Form Ứng Tuyển', 0, '2026-08-21 09:36:04', '2026-08-21 09:36:04'),
(164, 'config', 'careers_download_title_en', 'Application Form', 0, '2026-08-21 09:36:04', '2026-08-21 09:36:04'),
(165, 'config', 'careers_download_desc_vi', 'Tải mẫu đơn đăng ký tuyển dụng của Công ty 59', 0, '2026-08-21 09:36:04', '2026-08-21 09:36:04'),
(166, 'config', 'careers_download_desc_en', 'Download Company 59 employment application template', 0, '2026-08-21 09:36:04', '2026-08-21 09:36:04'),
(167, 'banners', 'banner_lich_su_img', '', 0, '2026-08-21 09:46:47', '2026-08-21 10:12:56'),
(168, 'banners', 'banner_gioi_thieu_img', 'images/hero/hero-custom-test.jpg', 0, '2026-08-21 09:47:05', '2026-08-21 09:47:05'),
(169, 'banners', 'banner_gioi_thieu_subtitle_vi', 'Phụ đề Tùy chỉnh Test', 0, '2026-08-21 09:47:05', '2026-08-21 09:47:05'),
(170, 'banners', 'banner_gioi_thieu_subtitle_en', '', 0, '2026-08-21 09:47:05', '2026-08-21 09:47:05'),
(171, 'banners', 'banner_gioi_thieu_title_vi', 'TIÊU ĐỀ TÙY CHỈNH TEST', 0, '2026-08-21 09:47:05', '2026-08-21 09:47:05'),
(172, 'banners', 'banner_gioi_thieu_title_en', '', 0, '2026-08-21 09:47:05', '2026-08-21 09:47:05'),
(173, 'banners', 'banner_cong_trinh_img', 'storage/uploads/banners/banner_cong_trinh_1787281975.webp', 0, '2026-08-21 09:47:06', '2026-08-21 10:12:55'),
(174, 'banners', 'banner_cong_trinh_subtitle_vi', '', 0, '2026-08-21 09:47:06', '2026-08-21 09:47:06'),
(175, 'banners', 'banner_cong_trinh_subtitle_en', '', 0, '2026-08-21 09:47:06', '2026-08-21 09:47:06'),
(176, 'banners', 'banner_cong_trinh_title_vi', '', 0, '2026-08-21 09:47:06', '2026-08-21 09:47:06'),
(177, 'banners', 'banner_cong_trinh_title_en', '', 0, '2026-08-21 09:47:06', '2026-08-21 09:47:06'),
(178, 'banners', 'banner_lich_su_subtitle_vi', '', 0, '2026-08-21 09:47:07', '2026-08-21 09:47:07'),
(179, 'banners', 'banner_lich_su_subtitle_en', '', 0, '2026-08-21 09:47:07', '2026-08-21 09:47:07'),
(180, 'banners', 'banner_lich_su_title_vi', '', 0, '2026-08-21 09:47:07', '2026-08-21 09:47:07'),
(181, 'banners', 'banner_lich_su_title_en', '', 0, '2026-08-21 09:47:07', '2026-08-21 09:47:07'),
(182, 'banners', 'subpage_gioi_thieu_sec_heading_vi', '', 0, '2026-08-21 10:11:49', '2026-08-21 10:11:49'),
(183, 'banners', 'subpage_gioi_thieu_sec_heading_en', '', 0, '2026-08-21 10:11:49', '2026-08-21 10:11:49'),
(184, 'banners', 'subpage_gioi_thieu_sec_subtitle_vi', '', 0, '2026-08-21 10:11:49', '2026-08-21 10:11:49'),
(185, 'banners', 'subpage_gioi_thieu_sec_subtitle_en', '', 0, '2026-08-21 10:11:49', '2026-08-21 10:11:49'),
(186, 'banners', 'subpage_gioi_thieu_badge_vi', 'HUY HIỆU QUÂN ĐỘI TÙY CHỈNH', 0, '2026-08-21 10:11:49', '2026-08-21 10:11:49'),
(187, 'banners', 'subpage_gioi_thieu_badge_en', '', 0, '2026-08-21 10:11:49', '2026-08-21 10:11:49'),
(188, 'banners', 'subpage_gioi_thieu_p1_title_vi', 'ISO 9001 TÙY BIẾN', 0, '2026-08-21 10:11:50', '2026-08-21 10:11:50'),
(189, 'banners', 'subpage_gioi_thieu_p1_title_en', '', 0, '2026-08-21 10:11:50', '2026-08-21 10:11:50'),
(190, 'banners', 'subpage_gioi_thieu_p1_desc_vi', 'Mô tả ISO tùy biến test', 0, '2026-08-21 10:11:50', '2026-08-21 10:11:50'),
(191, 'banners', 'subpage_gioi_thieu_p1_desc_en', '', 0, '2026-08-21 10:11:50', '2026-08-21 10:11:50'),
(192, 'banners', 'subpage_gioi_thieu_p2_title_vi', '', 0, '2026-08-21 10:11:50', '2026-08-21 10:11:50'),
(193, 'banners', 'subpage_gioi_thieu_p2_title_en', '', 0, '2026-08-21 10:11:50', '2026-08-21 10:11:50'),
(194, 'banners', 'subpage_gioi_thieu_p2_desc_vi', '', 0, '2026-08-21 10:11:50', '2026-08-21 10:11:50'),
(195, 'banners', 'subpage_gioi_thieu_p2_desc_en', '', 0, '2026-08-21 10:11:50', '2026-08-21 10:11:50'),
(196, 'banners', 'banner_cong_ty_thanh_vien_subtitle_vi', '', 0, '2026-08-21 10:11:51', '2026-08-21 10:11:51'),
(197, 'banners', 'banner_cong_ty_thanh_vien_subtitle_en', '', 0, '2026-08-21 10:11:51', '2026-08-21 10:11:51'),
(198, 'banners', 'banner_cong_ty_thanh_vien_title_vi', '', 0, '2026-08-21 10:11:51', '2026-08-21 10:11:51'),
(199, 'banners', 'banner_cong_ty_thanh_vien_title_en', '', 0, '2026-08-21 10:11:51', '2026-08-21 10:11:51'),
(200, 'banners', 'subpage_cong_ty_thanh_vien_sec_heading_vi', 'MẠNG LƯỚI CHI NHÁNH TÙY CHỈNH 2026', 0, '2026-08-21 10:11:51', '2026-08-21 10:11:51'),
(201, 'banners', 'subpage_cong_ty_thanh_vien_sec_heading_en', '', 0, '2026-08-21 10:11:52', '2026-08-21 10:11:52'),
(202, 'banners', 'subpage_cong_ty_thanh_vien_sec_subtitle_vi', 'Mô tả mạng lưới chi nhánh cập nhật từ CMS', 0, '2026-08-21 10:11:52', '2026-08-21 10:11:52'),
(203, 'banners', 'subpage_cong_ty_thanh_vien_sec_subtitle_en', '', 0, '2026-08-21 10:11:52', '2026-08-21 10:11:52'),
(204, 'banners', 'subpage_cong_trinh_sec_heading_vi', '', 0, '2026-08-21 10:11:53', '2026-08-21 10:11:53'),
(205, 'banners', 'subpage_cong_trinh_sec_heading_en', '', 0, '2026-08-21 10:11:53', '2026-08-21 10:11:53'),
(206, 'banners', 'subpage_cong_trinh_sec_subtitle_vi', '', 0, '2026-08-21 10:11:53', '2026-08-21 10:11:53'),
(207, 'banners', 'subpage_cong_trinh_sec_subtitle_en', '', 0, '2026-08-21 10:11:53', '2026-08-21 10:11:53'),
(208, 'banners', 'subpage_lich_su_sec_heading_vi', '', 0, '2026-08-21 10:11:54', '2026-08-21 10:12:56'),
(209, 'banners', 'subpage_lich_su_sec_heading_en', '', 0, '2026-08-21 10:11:54', '2026-08-21 10:11:54'),
(210, 'banners', 'subpage_lich_su_sec_subtitle_vi', '', 0, '2026-08-21 10:11:54', '2026-08-21 10:11:54'),
(211, 'banners', 'subpage_lich_su_sec_subtitle_en', '', 0, '2026-08-21 10:11:55', '2026-08-21 10:11:55');

-- --------------------------------------------------------
-- Table structure for `oc_subsidiaries`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_subsidiaries`;
CREATE TABLE `oc_subsidiaries` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `slug` VARCHAR(255) NOT NULL,
  `logo_id` INT DEFAULT NULL,
  `image_id` INT DEFAULT NULL,
  `region` VARCHAR(255) NOT NULL DEFAULT 'mien-bac',
  `phone` VARCHAR(255) DEFAULT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `website` VARCHAR(255) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `established_year` INT DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_subsidiaries` (6 records)
INSERT INTO `oc_subsidiaries` (`id`, `slug`, `logo_id`, `image_id`, `region`, `phone`, `email`, `website`, `address`, `established_year`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'chi-nhanh-ha-noi-tru-so-chinh', NULL, NULL, 'mien-bac', '(024) 3845 5959', 'hanoi@company59.vn', NULL, 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội', NULL, 1, 1, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(2, 'chi-nhanh-tp-ho-chi-minh', NULL, NULL, 'mien-bac', '(028) 3822 5959', 'hcm@company59.vn', NULL, 'Số 15, Đường Điện Biên Phủ, Quận 1, TP. Hồ Chí Minh', NULL, 2, 1, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(3, 'xi-nghiep-xay-dung-1-2-3', NULL, NULL, 'mien-bac', '(024) 3845 5961', 'xn1@company59.vn', NULL, 'Số 59, Đường Lý Nam Đế, Hà Nội', NULL, 3, 1, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(4, 'xi-nghiep-co-gioi-thiet-bi-59', NULL, NULL, 'mien-bac', '(024) 3845 5962', 'cogioi@company59.vn', NULL, 'Cụm Công nghiệp Từ Liêm, Hà Nội', NULL, 4, 1, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(5, 'xi-nghiep-59-mien-trung', NULL, NULL, 'mien-bac', '0236.3.888.777', 'congty59.danang@bqp.vn', NULL, 'Số 45 đường Hoàng Diệu, Hải Châu, Đà Nẵng', NULL, 5, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(6, 'xi-nghiep-59-mien-nam', NULL, NULL, 'mien-bac', '0283.8.555.666', 'congty59.hcm@bqp.vn', NULL, 'Số 12 Hoàng Hoa Thám, Bình Thạnh, Hồ Chí Minh', NULL, 6, 1, '2026-08-18 14:04:07', '2026-08-18 14:04:07');

-- --------------------------------------------------------
-- Table structure for `oc_subsidiary_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_subsidiary_translations`;
CREATE TABLE `oc_subsidiary_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `subsidiary_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `short_intro` LONGTEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `key_projects` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_subsidiary_translations` (12 records)
INSERT INTO `oc_subsidiary_translations` (`id`, `subsidiary_id`, `locale`, `name`, `short_intro`, `description`, `key_projects`, `created_at`, `updated_at`) VALUES
(1, 5, 'vi', 'Xí Nghiệp 59 Miền Trung', NULL, 'Xí nghiệp 59 Miền Trung được thành lập năm 1998, là đơn vị thành viên chiến lược của Công ty 59 tại khu vực miền Trung. Chuyên thi công các công trình quân sự, dân dụng và hạ tầng kỹ thuật với hơn 350 cán bộ, công nhân lành nghề.', NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(2, 5, 'en', 'Enterprise 59 Central Vietnam', NULL, 'Member enterprise specializing in national defense construction projects in Central Vietnam, covering provinces from Quang Tri to Binh Dinh.', NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(3, 6, 'vi', 'Xí Nghiệp 59 Miền Nam', NULL, 'Xí nghiệp 59 Miền Nam thành lập năm 2002 tại TP. Hồ Chí Minh, chuyên thực hiện các công trình xây dựng quân sự, hạ tầng kỹ thuật và khu đô thị quân đội tại các tỉnh thành phía Nam. Với hơn 280 cán bộ, kỹ sư và công nhân có kinh nghiệm, đơn vị đã hoàn thành hàng chục công trình lớn.', NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(4, 6, 'en', 'Enterprise 59 Southern Vietnam', NULL, 'Member enterprise responsible for national defense and civil construction projects in Southern Vietnam from Binh Thuan to Ca Mau.', NULL, '2026-08-18 14:04:07', '2026-08-18 14:04:07'),
(397, 1, 'vi', 'Chi Nhánh Hà Nội (Trụ Sở Chính)', NULL, 'Trụ sở chính quản lý và điều hành các dự án trọng điểm khu vực phía Bắc và Thủ đô Hà Nội.', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(398, 1, 'en', 'Hanoi Branch (Headquarters)', NULL, 'Headquarters managing key projects in Northern Vietnam and Hanoi capital.', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(399, 2, 'vi', 'Chi Nhánh TP. Hồ Chí Minh', NULL, 'Phụ trách các công trình quốc phòng, hạ tầng và bất động sản khu vực Nam Bộ và Tây Nguyên.', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(400, 2, 'en', 'Ho Chi Minh City Branch', NULL, 'In charge of defense works, infrastructure and investments in Southern Vietnam.', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(401, 3, 'vi', 'Xí Nghiệp Xây Dựng 1, 2, 3', NULL, 'Đội ngũ kỹ sư, công nhân lành nghề giàu kinh nghiệm chuyên thi công các công trình đặc chủng.', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(402, 3, 'en', 'Construction Enterprise 1, 2, 3', NULL, 'Engineers and skilled workers specializing in special construction works.', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(403, 4, 'vi', 'Xí Nghiệp Cơ Giới & Thiết Bị 59', NULL, 'Quản lý hệ thống máy móc, xe máy chuyên dùng hiện đại đáp ứng thi công quy mô lớn.', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25'),
(404, 4, 'en', 'Machinery & Equipment Enterprise 59', NULL, 'Managing heavy machinery fleet for large-scale construction.', NULL, '2026-08-20 11:55:25', '2026-08-20 11:55:25');

-- --------------------------------------------------------
-- Table structure for `oc_ui_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_ui_translations`;
CREATE TABLE `oc_ui_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `group` VARCHAR(255) NOT NULL DEFAULT 'general',
  `key` VARCHAR(255) NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `value` LONGTEXT NOT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_url_alias_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_url_alias_description`;
CREATE TABLE `oc_url_alias_description` (
  `url_alias_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `query` VARCHAR(255) NOT NULL,
  `link_than_thien` VARCHAR(255) NOT NULL,
  `language_id` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`url_alias_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_user`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_user`;
CREATE TABLE `oc_user` (
  `user_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `username` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `fullname` VARCHAR(255) DEFAULT NULL,
  `role` VARCHAR(255) NOT NULL DEFAULT 'editor',
  `status` INT NOT NULL DEFAULT '1',
  `last_login` DATETIME DEFAULT NULL,
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_user` (59 records)

-- --------------------------------------------------------
-- Table structure for `oc_user_roles`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_user_roles`;
CREATE TABLE `oc_user_roles` (
  `user_id` BIGINT UNSIGNED,
  `role_id` BIGINT UNSIGNED,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`user_id`, `role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_user_roles` (68 records)

-- --------------------------------------------------------
-- Table structure for `oc_video`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_video`;
CREATE TABLE `oc_video` (
  `video_id` BIGINT UNSIGNED AUTO_INCREMENT,
  `image_poster` VARCHAR(255) DEFAULT NULL,
  `video_type` VARCHAR(255) NOT NULL DEFAULT 'youtube',
  `youtube_script` LONGTEXT DEFAULT NULL,
  `filename_mp4` VARCHAR(255) DEFAULT NULL,
  `filename_webm` VARCHAR(255) DEFAULT NULL,
  `isftp` INT NOT NULL DEFAULT '0',
  `ishome` INT NOT NULL DEFAULT '0',
  `related_module` VARCHAR(255) DEFAULT NULL,
  `related_id` INT DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `status` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`video_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_video` (2 records)
INSERT INTO `oc_video` (`video_id`, `image_poster`, `video_type`, `youtube_script`, `filename_mp4`, `filename_webm`, `isftp`, `ishome`, `related_module`, `related_id`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'images/hero/hero_banner_infrastructure.jpg', 'youtube', 'https://www.youtube-nocookie.com/embed/ScMzIvxBSi4', NULL, NULL, 0, 1, NULL, NULL, 1, 1, '2026-08-20 10:43:09', '2026-08-20 10:43:09'),
(2, 'images/hero/hero-defense-hq.jpg', 'youtube', 'https://www.youtube-nocookie.com/embed/ysz5S6PUM-U', NULL, NULL, 0, 1, NULL, NULL, 2, 1, '2026-08-20 10:43:10', '2026-08-20 10:43:10');

-- --------------------------------------------------------
-- Table structure for `oc_video_description`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_video_description`;
CREATE TABLE `oc_video_description` (
  `video_id` BIGINT UNSIGNED,
  `language_id` BIGINT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`video_id`, `language_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `oc_video_description` (4 records)
INSERT INTO `oc_video_description` (`video_id`, `language_id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'TIMELAPSE 4K - ĐẠI DỰ ÁN HẠ TẦNG KCN & SỞ CHỈ HUY BQP', 'Giám sát tiến độ thi công thực tế bằng công nghệ Drone 4K và quản lý dữ liệu số.', '2026-08-20 10:43:09', '2026-08-20 10:43:09'),
(1, 2, '4K TIMELAPSE - MOD HQ & INDUSTRIAL INFRASTRUCTURE', 'Real-time 4K Drone site monitoring and digital BIM construction management.', '2026-08-20 10:43:09', '2026-08-20 10:43:09'),
(2, 1, 'CÔNG NGHỆ THI CÔNG NỀN MÓNG & KẾT CẤU BỀN VỮNG', 'Hệ thống thiết bị cơ giới chuyên dụng đạt tiêu chuẩn an toàn lao động HSE Quân đội.', '2026-08-20 10:43:10', '2026-08-20 10:43:10'),
(2, 2, 'FOUNDATION & SUSTAINABLE STRUCTURAL ENGINEERING', 'Specialized heavy machinery fleet certified under military HSE standards.', '2026-08-20 10:43:10', '2026-08-20 10:43:10');

-- --------------------------------------------------------
-- Table structure for `oc_video_showcase_translations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_video_showcase_translations`;
CREATE TABLE `oc_video_showcase_translations` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `video_showcase_id` INT NOT NULL,
  `locale` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `oc_video_showcases`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `oc_video_showcases`;
CREATE TABLE `oc_video_showcases` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT,
  `thumbnail_media_id` INT DEFAULT NULL,
  `video_url` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT '0',
  `is_active` INT NOT NULL DEFAULT '1',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
-- End of Dump
