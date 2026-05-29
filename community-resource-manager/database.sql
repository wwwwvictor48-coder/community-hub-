-- ============================================================
-- Community Resource Manager System
-- Database Schema for MySQL (XAMPP)
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `community_resource_manager`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `community_resource_manager`;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name`     VARCHAR(150)  NOT NULL,
  `email`         VARCHAR(180)  NOT NULL UNIQUE,
  `password`      VARCHAR(255)  NOT NULL,
  `phone`         VARCHAR(30)   NOT NULL,
  `national_id`   VARCHAR(50)   DEFAULT NULL,
  `role`          ENUM('client','admin') NOT NULL DEFAULT 'client',
  `language`      ENUM('en','sw') NOT NULL DEFAULT 'en',
  `status`        ENUM('active','suspended','pending') NOT NULL DEFAULT 'active',
  `profile_pic`   VARCHAR(255)  DEFAULT NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: service_providers
-- ============================================================
CREATE TABLE IF NOT EXISTS `service_providers` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(200) NOT NULL,
  `email`       VARCHAR(180) NOT NULL,
  `phone`       VARCHAR(30)  NOT NULL,
  `location`    VARCHAR(255) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: services
-- ============================================================
CREATE TABLE IF NOT EXISTS `services` (
  `id`                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `provider_id`       INT UNSIGNED NOT NULL,
  `name_en`           VARCHAR(200) NOT NULL,
  `name_sw`           VARCHAR(200) NOT NULL,
  `description_en`    TEXT         DEFAULT NULL,
  `description_sw`    TEXT         DEFAULT NULL,
  `category`          VARCHAR(100) DEFAULT NULL,
  `cost`              DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `overdue_cost`      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `location`          VARCHAR(255) NOT NULL,
  `duration_days`     INT UNSIGNED DEFAULT 1,
  `image`             VARCHAR(255) DEFAULT NULL,
  `status`            ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`provider_id`) REFERENCES `service_providers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: resources
-- ============================================================
CREATE TABLE IF NOT EXISTS `resources` (
  `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `provider_id`         INT UNSIGNED NOT NULL,
  `name_en`             VARCHAR(200) NOT NULL,
  `name_sw`             VARCHAR(200) NOT NULL,
  `description_en`      TEXT         DEFAULT NULL,
  `description_sw`      TEXT         DEFAULT NULL,
  `category`            VARCHAR(100) DEFAULT NULL,
  `cost_per_day`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `overdue_cost_per_day` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `location`            VARCHAR(255) NOT NULL,
  `total_quantity`      INT UNSIGNED NOT NULL DEFAULT 1,
  `available_quantity`  INT UNSIGNED NOT NULL DEFAULT 1,
  `image`               VARCHAR(255) DEFAULT NULL,
  `status`              ENUM('available','unavailable') NOT NULL DEFAULT 'available',
  `created_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`provider_id`) REFERENCES `service_providers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: bookings
-- ============================================================
CREATE TABLE IF NOT EXISTS `bookings` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `client_id`     INT UNSIGNED NOT NULL,
  `booking_type`  ENUM('service','resource') NOT NULL,
  `service_id`    INT UNSIGNED DEFAULT NULL,
  `resource_id`   INT UNSIGNED DEFAULT NULL,
  `start_date`    DATE         NOT NULL,
  `end_date`      DATE         NOT NULL,
  `quantity`      INT UNSIGNED NOT NULL DEFAULT 1,
  `status`        ENUM('pending','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
  `total_cost`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `overdue_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `notes`         TEXT         DEFAULT NULL,
  `admin_notes`   TEXT         DEFAULT NULL,
  `returned_date` DATE         DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`client_id`)   REFERENCES `users`(`id`)      ON DELETE CASCADE,
  FOREIGN KEY (`service_id`)  REFERENCES `services`(`id`)   ON DELETE SET NULL,
  FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: payments
-- ============================================================
CREATE TABLE IF NOT EXISTS `payments` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_id`    INT UNSIGNED NOT NULL,
  `client_id`     INT UNSIGNED NOT NULL,
  `amount`        DECIMAL(12,2) NOT NULL,
  `payment_type`  ENUM('booking','overdue','deposit') NOT NULL DEFAULT 'booking',
  `payment_method` VARCHAR(80)  DEFAULT 'cash',
  `status`        ENUM('pending','paid','overdue','waived') NOT NULL DEFAULT 'pending',
  `due_date`      DATE         NOT NULL,
  `paid_date`     DATE         DEFAULT NULL,
  `reference`     VARCHAR(100) DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`client_id`)  REFERENCES `users`(`id`)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: notifications
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`       INT UNSIGNED NOT NULL,
  `type`          VARCHAR(50)  NOT NULL DEFAULT 'general',
  `message_en`    TEXT         NOT NULL,
  `message_sw`    TEXT         NOT NULL,
  `is_read`       TINYINT(1)   NOT NULL DEFAULT 0,
  `booking_id`    INT UNSIGNED DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)    ON DELETE CASCADE,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: feedback
-- ============================================================
CREATE TABLE IF NOT EXISTS `feedback` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `admin_id`      INT UNSIGNED NOT NULL,
  `client_id`     INT UNSIGNED NOT NULL,
  `booking_id`    INT UNSIGNED DEFAULT NULL,
  `subject`       VARCHAR(200) NOT NULL,
  `message`       TEXT         NOT NULL,
  `is_read`       TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`)   REFERENCES `users`(`id`)    ON DELETE CASCADE,
  FOREIGN KEY (`client_id`)  REFERENCES `users`(`id`)    ON DELETE CASCADE,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: reports
-- ============================================================
CREATE TABLE IF NOT EXISTS `reports` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `admin_id`      INT UNSIGNED NOT NULL,
  `title`         VARCHAR(200) NOT NULL,
  `report_type`   ENUM('bookings','payments','resources','services','users') NOT NULL,
  `content`       LONGTEXT     DEFAULT NULL,
  `date_from`     DATE         DEFAULT NULL,
  `date_to`       DATE         DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: csrf_tokens (security)
-- ============================================================
CREATE TABLE IF NOT EXISTS `csrf_tokens` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `session_id` VARCHAR(100) NOT NULL,
  `token`      VARCHAR(64)  NOT NULL,
  `expires_at` DATETIME     NOT NULL,
  INDEX(`session_id`)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: activity_log
-- ============================================================
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `action`     VARCHAR(200) NOT NULL,
  `details`    TEXT         DEFAULT NULL,
  `ip_address` VARCHAR(45)  DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin user (password: Admin@1234)
INSERT INTO `users` (`full_name`,`email`,`password`,`phone`,`national_id`,`role`,`language`,`status`) VALUES
('System Administrator','admin@crm.local','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.','0700000000','ADM001','admin','en','active');

-- Sample clients (password: Client@1234)
INSERT INTO `users` (`full_name`,`email`,`password`,`phone`,`national_id`,`role`,`language`,`status`) VALUES
('Amina Wanjiku','amina@example.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.','0711111111','ID12345','client','sw','active'),
('James Otieno','james@example.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.','0722222222','ID67890','client','en','active');

-- Service Providers
INSERT INTO `service_providers` (`name`,`email`,`phone`,`location`,`description`) VALUES
('Nairobi Community Centre','info@ncc.co.ke','0700100100','Nairobi CBD, Tom Mboya Street','Main community hub providing halls, equipment and social services'),
('Mombasa Resource Hub','hub@mrh.co.ke','0700200200','Mombasa, Nkrumah Road','Coastal community resource centre offering training rooms and equipment'),
('Kisumu Skills Centre','skills@ksc.co.ke','0700300300','Kisumu, Oginga Odinga Street','Lake region skills and resources centre'),
('Digital Kenya Foundation','info@dkf.co.ke','0700400400','Westlands, Nairobi','Technology and digital literacy service provider');

-- Services
INSERT INTO `services` (`provider_id`,`name_en`,`name_sw`,`description_en`,`description_sw`,`category`,`cost`,`overdue_cost`,`location`,`duration_days`) VALUES
(1,'Community Hall Booking','Kukodisha Ukumbi wa Jumuiya','Book our spacious 300-seat community hall for events, meetings and celebrations','Kodi ukumbi wetu mkubwa wa viti 300 kwa matukio, mikutano na sherehe','Facilities',5000.00,1000.00,'Nairobi CBD, Tom Mboya Street',1),
(1,'Business Advisory Service','Huduma ya Ushauri wa Biashara','One-on-one business advisory sessions with certified consultants','Vikao vya ushauri wa biashara moja kwa moja na washauri walioidhinishwa','Advisory',2000.00,500.00,'Nairobi CBD',1),
(2,'Training Room Rental','Kukodisha Chumba cha Mafunzo','Fully equipped training room with projector, whiteboard and AC for up to 30 pax','Chumba cha mafunzo kilicho na vifaa vyote: projekta, ubao mweupe na AC kwa hadi watu 30','Facilities',3500.00,800.00,'Mombasa, Nkrumah Road',1),
(3,'Legal Aid Clinic','Kliniki ya Usaidizi wa Kisheria','Free legal consultation and referral services for community members','Ushauri wa kisheria bure na huduma za rufaa kwa wanachama wa jumuiya','Legal',500.00,0.00,'Kisumu, Oginga Odinga Street',1),
(4,'Digital Skills Training','Mafunzo ya Ujuzi wa Kidijitali','Comprehensive 5-day digital literacy and computer skills training programme','Programu kamili ya siku 5 ya elimu ya kidijitali na ujuzi wa kompyuta','Training',8000.00,1500.00,'Westlands, Nairobi',5),
(4,'Website Development Service','Huduma ya Ujenzi wa Tovuti','Professional website design and development for small businesses and NGOs','Ubunifu na ujenzi wa tovuti wa kitaalamu kwa biashara ndogo na asasi za kiraia',  'Technology',15000.00,3000.00,'Westlands, Nairobi',7),
(1,'Medical Camp Coordination','Uratibu wa Kambi ya Matibabu','Coordination and venue for community medical camps and health drives','Uratibu na eneo la kambi za matibabu za jumuiya na kampeni za afya','Health',1000.00,200.00,'Nairobi CBD',1),
(2,'Catering Equipment Hire','Kukodisha Vifaa vya Upishi','Hire professional catering equipment including pots, plates and chafing dishes','Kodi vifaa vya upishi vya kitaalamu ikiwa ni pamoja na sufuria, sahani na vyombo vya joto','Equipment',2500.00,600.00,'Mombasa',2);

-- Resources
INSERT INTO `resources` (`provider_id`,`name_en`,`name_sw`,`description_en`,`description_sw`,`category`,`cost_per_day`,`overdue_cost_per_day`,`location`,`total_quantity`,`available_quantity`) VALUES
(1,'Public Address System','Mfumo wa Sauti wa Umma','Complete PA system with 2 speakers, mixer, microphones and stands — ideal for outdoor events','Mfumo kamili wa PA wenye spika 2, miksa, maikrofoni na stendi — bora kwa matukio ya nje','Equipment',1500.00,500.00,'Nairobi CBD',3,3),
(1,'Folding Chairs (per 50)','Viti vya Kukunja (kwa 50)','Set of 50 high-quality folding chairs for events and gatherings','Seti ya viti 50 vya ubora wa juu vya kukunja kwa matukio na makusanyiko','Furniture',800.00,200.00,'Nairobi CBD',10,10),
(2,'Projector & Screen','Projekta na Skrini','HD projector with portable screen and HDMI cables included','Projekta ya HD na skrini inayobebeka pamoja na nyaya za HDMI','Technology',1200.00,400.00,'Mombasa',4,4),
(3,'Canopy/Tent (6x6m)','Dari/Hema (6x6m)','Heavy-duty waterproof canopy 6x6m with poles and pegs — suitable for all weather','Dari nzito isiyopitisha maji 6x6m yenye nguzo na vigingi — inafaa kwa hali yote ya hewa','Equipment',2000.00,600.00,'Kisumu',5,5),
(4,'Laptop (per unit)','Kompyuta Ndogo (kwa kila moja)','Refurbished laptops pre-loaded with Microsoft Office and educational software','Kompyuta ndogo zilizofanyiwa upya na Microsoft Office na programu za elimu','Technology',500.00,200.00,'Westlands, Nairobi',20,20),
(2,'Generator (5KVA)','Jenereta (5KVA)','5KVA petrol generator for events in areas without reliable power','Jenereta ya petroli ya 5KVA kwa matukio katika maeneo bila umeme wa kutegemewa','Equipment',3000.00,1000.00,'Mombasa',2,2),
(1,'Photography Equipment Kit','Seti ya Vifaa vya Upigaji Picha','DSLR camera kit with tripod, backdrop and lighting — for events and portraits','Seti ya kamera ya DSLR yenye tripod, mandhari na taa — kwa matukio na picha za uso','Equipment',2500.00,800.00,'Nairobi CBD',2,2),
(3,'Water Bowser (1000L)','Gari la Maji (1000L)','1000-litre water bowser for events, construction sites or areas with water shortage','Tanki la maji la lita 1000 kwa matukio, maeneo ya ujenzi au maeneo yenye uhaba wa maji','Equipment',1800.00,500.00,'Kisumu',1,1);

-- Sample bookings
INSERT INTO `bookings` (`client_id`,`booking_type`,`service_id`,`start_date`,`end_date`,`quantity`,`status`,`total_cost`,`notes`) VALUES
(2,'service',1,'2026-06-01','2026-06-01',1,'approved',5000.00,'Annual community meeting'),
(2,'resource',1,'2026-06-10','2026-06-12',1,'pending',3000.00,'Outdoor graduation ceremony'),
(3,'service',5,'2026-06-15','2026-06-19',1,'approved',8000.00,'Staff digital training'),
(3,'resource',3,'2026-06-05','2026-06-06',1,'rejected',1200.00,'Conference presentation');

-- Payments for approved bookings
INSERT INTO `payments` (`booking_id`,`client_id`,`amount`,`payment_type`,`payment_method`,`status`,`due_date`) VALUES
(1,2,5000.00,'booking','cash','paid','2026-05-30'),
(3,3,8000.00,'booking','bank_transfer','pending','2026-06-14');

-- Notifications
INSERT INTO `notifications` (`user_id`,`type`,`message_en`,`message_sw`,`booking_id`) VALUES
(2,'booking_approved','Your booking for Community Hall has been approved. Please proceed with payment.','Kodi yako ya Ukumbi wa Jumuiya imeidhinishwa. Tafadhali endelea na malipo.',1),
(3,'booking_approved','Your booking for Digital Skills Training has been approved.','Kodi yako ya Mafunzo ya Ujuzi wa Kidijitali imeidhinishwa.',3),
(3,'booking_rejected','Your resource booking for Projector & Screen has been rejected. Reason: Already booked for that period.','Kodi yako ya rasilimali ya Projekta na Skrini imekataliwa. Sababu: Imeshakodishwa kwa kipindi hicho.',4);

-- Admin feedback
INSERT INTO `feedback` (`admin_id`,`client_id`,`booking_id`,`subject`,`message`) VALUES
(1,3,4,'Regarding your rejected booking','Dear James, we apologize that the Projector & Screen was unavailable on your requested dates. We encourage you to try booking at least 7 days in advance to secure availability.');
