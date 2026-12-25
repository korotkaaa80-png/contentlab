SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS contentlab
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE contentlab;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  login VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(255) NOT NULL,
  phone VARCHAR(32) NOT NULL DEFAULT '',
  email VARCHAR(255) NOT NULL DEFAULT '',
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  consent_pd TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE halls (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  base_price INT UNSIGNED NOT NULL,
  area VARCHAR(32),
  height VARCHAR(32),
  equipment TEXT,
  rules TEXT,
  photo VARCHAR(255),
  gallery JSON,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  price INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE promo_codes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(64) NOT NULL UNIQUE,
  discount_type ENUM('percent','fixed') NOT NULL,
  discount_value INT UNSIGNED NOT NULL,
  valid_until DATE DEFAULT NULL,
  usage_limit INT UNSIGNED DEFAULT NULL,
  used_count INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  hall_id INT UNSIGNED NOT NULL,
  date_start DATETIME NOT NULL,
  duration TINYINT UNSIGNED NOT NULL,
  status ENUM('new','scheduled','done','cancelled') NOT NULL DEFAULT 'new',
  payment ENUM('onsite','sbp') NOT NULL DEFAULT 'onsite',
  promo_id INT UNSIGNED DEFAULT NULL,
  total_price INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_book_user  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_book_hall  FOREIGN KEY (hall_id) REFERENCES halls(id),
  CONSTRAINT fk_book_promo FOREIGN KEY (promo_id) REFERENCES promo_codes(id) ON DELETE SET NULL,
  INDEX idx_slot (hall_id, date_start, duration)
) ENGINE=InnoDB;

CREATE TABLE booking_services (
  booking_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  price_at_moment INT UNSIGNED NOT NULL,
  PRIMARY KEY (booking_id, service_id),
  CONSTRAINT fk_bs_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_bs_service FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment TEXT,
  status ENUM('pending','approved','hidden') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rev_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_rev_user    FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  text VARCHAR(500) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO halls (name, description, base_price, area, height, equipment, rules, photo, gallery) VALUES
('Зал с циклорамой', 'Идеален для предметной и fashion-съёмки', 2500, '60 м²', '3.5 м',
 'Софтбоксы, циклорама 5×6, импульсный свет',
 'Без обуви на циклораме. Переобувка обязательна.',
 'images/photo_2026-12-04_08-51-14.jpg',
 JSON_ARRAY('images/photo_2026-12-04_08-51-14.jpg')),
('Неоновая комната', 'RGB-свет и дым-машина', 3000, '45 м²', '3 м',
 'RGB-панели, дым-машина, вентилятор',
 'Использование дым-машины строго по согласованию.',
 'images/photo_2026-12-04_08-51-24.jpg',
 JSON_ARRAY('images/photo_2026-12-04_08-51-24.jpg')),
('Интерьерный зал', 'Уютные фотозоны и мягкий свет', 2200, '50 м²', '3.2 м',
 'Постоянный свет, декорации, диван',
 'Можно передвигать мебель, возвращать на место.',
 'images/photo_2026-12-04_08-51-32.jpg',
 JSON_ARRAY('images/photo_2026-12-04_08-51-32.jpg'));

INSERT INTO services (name, price) VALUES
('Базовый свет', 0),
('Цветной свет RGB', 500),
('Дым-машина', 1000);

INSERT INTO promo_codes (code, discount_type, discount_value, valid_until, usage_limit)
VALUES ('START10', 'percent', 10, '2027-12-31', 100);

SET FOREIGN_KEY_CHECKS = 1;