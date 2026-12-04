-- =====================================================================
--  TicketNest – Event Management & Ticketing System
--  SQL dump: schema + demo data (MySQL 5.7+ / MariaDB 10.3+)
--
--  Import with phpMyAdmin (Import tab) or:
--      mysql -u root -p < database.sql
--
--  Demo accounts
--      Admin   : admin@ticketnest.test   / Admin@123
--      Scanner : scanner@ticketnest.test / Scanner@123
--      User    : user@ticketnest.test    / User@123
-- =====================================================================

CREATE DATABASE IF NOT EXISTS ticketnest
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ticketnest;

SET NAMES utf8mb4;
SET time_zone = '+06:00';
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS ticket_types;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS coupons;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- users: everyone who can log in. role: admin, scanner (gate staff), user.
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  phone         VARCHAR(20)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin','scanner') NOT NULL DEFAULT 'user',
  email_verified_at DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- login_attempts: persistent rate limiting per IP and email.
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip_address   VARCHAR(45) NOT NULL,
  email        VARCHAR(150) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_attempts_ip_time (ip_address, attempted_at),
  KEY idx_login_attempts_email_time (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- password_resets: secure cryptographic tokens for self-service reset.
-- ---------------------------------------------------------------------
CREATE TABLE password_resets (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email      VARCHAR(150) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pwd_resets_email (email),
  KEY idx_pwd_resets_token (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- coupons: promotional discount codes.
-- ---------------------------------------------------------------------
CREATE TABLE coupons (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code             VARCHAR(30) NOT NULL,
  discount_type    ENUM('percent', 'fixed') NOT NULL DEFAULT 'fixed',
  discount_value   DECIMAL(10,2) NOT NULL,
  min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  max_uses         INT UNSIGNED NOT NULL DEFAULT 100,
  times_used       INT UNSIGNED NOT NULL DEFAULT 0,
  expires_at       DATETIME NULL,
  status           ENUM('active', 'disabled') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_coupons_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories: Concert, Workshop, ...
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(60)  NOT NULL,
  description VARCHAR(255) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- events: created by an admin, belongs to one category.
-- ---------------------------------------------------------------------
CREATE TABLE events (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  created_by  INT UNSIGNED NULL,
  title       VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  venue       VARCHAR(150) NOT NULL,
  city        VARCHAR(80)  NOT NULL,
  start_at    DATETIME NOT NULL,
  end_at      DATETIME NOT NULL,
  banner      VARCHAR(255) NULL,
  status      ENUM('draft','published','cancelled') NOT NULL DEFAULT 'draft',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_events_start (start_at),
  KEY idx_events_status (status),
  CONSTRAINT fk_events_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_events_creator FOREIGN KEY (created_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- ticket_types: several per event (General, VIP, ...). quantity = capacity.
-- ---------------------------------------------------------------------
CREATE TABLE ticket_types (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_id      INT UNSIGNED NOT NULL,
  name          VARCHAR(60)  NOT NULL,
  description   VARCHAR(255) NULL,
  price         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  quantity      INT UNSIGNED NOT NULL,
  max_per_order TINYINT UNSIGNED NOT NULL DEFAULT 10,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ticket_types_event_name (event_id, name),
  CONSTRAINT fk_ticket_types_event FOREIGN KEY (event_id)
    REFERENCES events (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- registrations: one booking (order) by a user for N tickets of one type.
--   pending_payment  -> seats held for HOLD_MINUTES while user pays
--   pending_approval -> paid (or free), waiting for admin
--   confirmed        -> approved, tickets valid, PDF downloadable
--   rejected / cancelled / expired -> seats released automatically
-- ---------------------------------------------------------------------
CREATE TABLE registrations (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_ref     VARCHAR(20)  NOT NULL,
  user_id         INT UNSIGNED NOT NULL,
  event_id        INT UNSIGNED NOT NULL,
  ticket_type_id  INT UNSIGNED NOT NULL,
  quantity        TINYINT UNSIGNED NOT NULL,
  unit_price      DECIMAL(10,2) NOT NULL,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_amount    DECIMAL(10,2) NOT NULL,
  coupon_id       INT UNSIGNED NULL,
  status          ENUM('pending_payment','pending_approval','confirmed','rejected','cancelled','expired')
                  NOT NULL DEFAULT 'pending_payment',
  admin_note      VARCHAR(255) NULL,
  decided_at      DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_registrations_ref (booking_ref),
  KEY idx_registrations_status (status),
  KEY idx_registrations_ticket_status (ticket_type_id, status),
  KEY idx_registrations_event_status (event_id, status),
  CONSTRAINT fk_registrations_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_registrations_event FOREIGN KEY (event_id)
    REFERENCES events (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_registrations_ticket_type FOREIGN KEY (ticket_type_id)
    REFERENCES ticket_types (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_registrations_coupon FOREIGN KEY (coupon_id)
    REFERENCES coupons (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- payments: simulated payment attempts (no real money). Only card brand
-- and last 4 digits are stored - never the full card number or CVV.
-- ---------------------------------------------------------------------
CREATE TABLE payments (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  registration_id INT UNSIGNED NOT NULL,
  amount          DECIMAL(10,2) NOT NULL,
  method          ENUM('card','free') NOT NULL DEFAULT 'card',
  card_brand      VARCHAR(20)  NULL,
  card_last4      CHAR(4)      NULL,
  cardholder      VARCHAR(100) NULL,
  transaction_ref VARCHAR(30)  NOT NULL,
  status          ENUM('success','failed','refunded','partially_refunded') NOT NULL,
  failure_reason  VARCHAR(255) NULL,
  refund_ref      VARCHAR(30)  NULL,
  refund_percent  TINYINT UNSIGNED NULL,   -- 100 / 50 / 0 depending on how early the booking was cancelled
  refund_amount   DECIMAL(10,2) NULL,      -- money actually returned to the customer
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  refunded_at     DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_txn (transaction_ref),
  KEY idx_payments_status (status),
  CONSTRAINT fk_payments_registration FOREIGN KEY (registration_id)
    REFERENCES registrations (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- tickets: one row per seat / attendee, with a unique scannable code.
-- ---------------------------------------------------------------------
CREATE TABLE tickets (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  registration_id INT UNSIGNED NOT NULL,
  ticket_code     VARCHAR(20)  NOT NULL,
  attendee_name   VARCHAR(100) NOT NULL,
  status          ENUM('pending','valid','void','used') NOT NULL DEFAULT 'pending',
  checked_in_at   DATETIME NULL,
  checked_in_by   INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tickets_code (ticket_code),
  KEY idx_tickets_status (status),
  CONSTRAINT fk_tickets_registration FOREIGN KEY (registration_id)
    REFERENCES registrations (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_tickets_checker FOREIGN KEY (checked_in_by)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- contact_messages: inquiries and feedback submitted via contact page.
-- ---------------------------------------------------------------------
CREATE TABLE contact_messages (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  subject    VARCHAR(200) NOT NULL,
  message    TEXT NOT NULL,
  status     ENUM('unread','read','replied') NOT NULL DEFAULT 'unread',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_contact_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  Demo data
-- =====================================================================

-- Passwords: Admin@123 for admin, Scanner@123 for scanner, User@123 for users.
INSERT INTO users (id, name, email, phone, password_hash, role) VALUES
(1, 'Site Admin',   'admin@ticketnest.test',   '01700000000', '$2y$10$6dqIsFk2TDKAPHcpxLPjFOvVN.7XSfCA9abKFuoW2K3BhJzE/Nxxy', 'admin'),
(2, 'Demo User',    'user@ticketnest.test',    '01711111111', '$2y$10$jnoQXZ8j8qqPybkKU2RyRu/yzyJCv33muSQi7qc7PppUpbLlAK6sy', 'user'),
(3, 'Rahim Uddin',  'rahim@ticketnest.test',   '01722222222', '$2y$10$jnoQXZ8j8qqPybkKU2RyRu/yzyJCv33muSQi7qc7PppUpbLlAK6sy', 'user'),
(4, 'Ayesha Khan',  'ayesha@ticketnest.test',  '01733333333', '$2y$10$jnoQXZ8j8qqPybkKU2RyRu/yzyJCv33muSQi7qc7PppUpbLlAK6sy', 'user'),
(5, 'Gate Scanner', 'scanner@ticketnest.test', '01744444444', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'scanner');

INSERT INTO coupons (id, code, discount_type, discount_value, min_order_amount, max_uses, times_used, expires_at, status) VALUES
(1, 'WELCOME10', 'percent', 10.00, 500.00, 500, 0, '2027-12-31 23:59:59', 'active'),
(2, 'SAVE200',   'fixed',   200.00, 1000.00, 100, 0, '2027-12-31 23:59:59', 'active');

INSERT INTO categories (id, name, description) VALUES
(1, 'Concert',    'Live music and performances'),
(2, 'Conference', 'Talks, panels and networking'),
(3, 'Workshop',   'Hands-on learning sessions'),
(4, 'Sports',     'Matches, runs and tournaments'),
(5, 'Festival',   'Food, culture and community festivals');

INSERT INTO events (id, category_id, created_by, title, description, venue, city, start_at, end_at, banner, status) VALUES
(1, 1, 1, 'Dhaka Indie Night 2026',
 'An evening of the best independent bands in the city. Gates open one hour before the first act. Experience electrifying rock, indie pop, and soulful melodies under state-of-the-art stage lighting.',
 'International Convention City Bashundhara', 'Dhaka', '2026-11-20 18:00:00', '2026-11-20 23:00:00', 'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=1200&q=80', 'published'),
(2, 2, 1, 'Bangladesh Tech Summit',
 'A premier one-day technology and innovation conference on AI, cloud engineering, cybersecurity, and startups with 25+ global leaders, interactive workshops, and a networking buffet lunch.',
 'Radisson Blu Water Garden', 'Dhaka', '2026-11-28 09:00:00', '2026-11-28 18:00:00', 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1200&q=80', 'published'),
(3, 3, 1, 'Web Development Bootcamp (PHP & MySQL)',
 'A practical, intensive hands-on workshop: build, test, and deploy database-driven web applications with security hardening and modern design systems. Certificate and lunch included.',
 'BRAC University, Merul Badda', 'Dhaka', '2026-12-12 10:00:00', '2026-12-12 17:00:00', 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=1200&q=80', 'published'),
(4, 4, 1, 'Chattogram City Half Marathon',
 'A scenic 21 km endurance run along the majestic coastline of Patenga Sea Beach, accompanied by 5 km and 10 km fun runs. Every finisher receives a bespoke medal, official chip timing, and hydration pack.',
 'Patenga Sea Beach', 'Chattogram', '2027-01-09 06:00:00', '2027-01-09 11:00:00', 'https://images.unsplash.com/photo-1452626038306-9aae5e071dd3?auto=format&fit=crop&w=1200&q=80', 'published'),
(5, 5, 1, 'Winter Pitha Utsab',
 'A vibrant celebration of traditional Bengali winter heritage featuring 40+ artisanal pitha stalls, live baul and folk music ensembles, cultural craft displays, and children entertainment. Free entry, registration required.',
 'Rabindra Sarobar, Dhanmondi', 'Dhaka', '2027-01-23 15:00:00', '2027-01-23 21:00:00', 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=1200&q=80', 'published'),
(6, 2, 1, 'Data & AI Meetup (draft)',
 'Monthly community tech gathering: deep-dives into LLMs, RAG architectures, and agentic workflows with live code demonstrations and Q&A session.',
 'Silicon Valley Hub, Banani', 'Dhaka', '2027-02-06 17:00:00', '2027-02-06 20:00:00', 'https://images.unsplash.com/photo-1591115765373-5207764f72e7?auto=format&fit=crop&w=1200&q=80', 'draft'),
(7, 1, 1, 'Symphony Under the Stars',
 'An enchanting evening of classical symphony, string quartets, and cinematic film scores performed under the night sky.',
 'Hatirjheel Amphitheatre', 'Dhaka', '2027-02-14 18:30:00', '2027-02-14 22:00:00', 'https://images.unsplash.com/photo-1465847899084-d164df4dedc6?auto=format&fit=crop&w=1200&q=80', 'published'),
(8, 5, 1, 'Dhaka International Film Festival',
 'Special screenings of award-winning international independent cinema, filmmaker Q&As, and masterclasses.',
 'National Museum Auditorium, Shahbag', 'Dhaka', '2027-02-20 11:00:00', '2027-02-20 21:00:00', 'https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?auto=format&fit=crop&w=1200&q=80', 'published');

INSERT INTO ticket_types (id, event_id, name, description, price, quantity, max_per_order) VALUES
(1, 1, 'General Admission', 'Standing area',                        800.00, 300, 6),
(2, 1, 'VIP',               'Front zone + free drink + merchandise', 2500.00, 40, 4),
(3, 2, 'Standard Pass',     'All talks + lunch',                    1500.00, 200, 5),
(4, 2, 'Student Pass',      'Valid student ID required at entry',    600.00, 80, 2),
(5, 2, 'VIP Pass',          'Reserved seating + speaker dinner',    5000.00, 20, 2),
(6, 3, 'Workshop Seat',     'Includes lunch and certificate',       1200.00, 30, 2),
(7, 4, '21 km Half Marathon','Timing chip + medal + T-shirt',       1000.00, 500, 1),
(8, 4, '10 km Run',         'Medal + T-shirt',                       700.00, 400, 1),
(9, 4, '5 km Fun Run',      'Medal',                                 300.00, 600, 4),
(10, 5, 'Free Entry',       'Registration required',                   0.00, 1000, 8),
(11, 6, 'General',          NULL,                                      0.00, 100, 2);

INSERT INTO registrations (id, booking_ref, user_id, event_id, ticket_type_id, quantity, unit_price, discount_amount, total_amount, status, admin_note, decided_at, created_at) VALUES
(1, 'BK-7KQ2M9XA', 2, 1, 1, 2,  800.00, 0.00, 1600.00, 'confirmed',        NULL, '2026-10-20 12:10:00', '2026-10-20 11:55:00'),
(2, 'BK-3HTW8RNP', 2, 2, 5, 1, 5000.00, 0.00, 5000.00, 'pending_approval', NULL, NULL,                  '2026-10-22 16:30:00'),
(3, 'BK-9VDC4LEZ', 2, 3, 6, 1, 1200.00, 0.00, 1200.00, 'cancelled',        'Cancelled by user', '2026-10-21 09:00:00', '2026-10-19 20:15:00'),
(4, 'BK-5MPA2GUY', 3, 2, 4, 2,  600.00, 0.00, 1200.00, 'pending_approval', NULL, NULL,                  '2026-10-23 10:05:00'),
(5, 'BK-8RFX6JKS', 4, 1, 2, 1, 2500.00, 0.00, 2500.00, 'rejected',         'Duplicate booking - please use your other order', '2026-10-23 14:00:00', '2026-10-23 13:20:00'),
(6, 'BK-2NBE7QWT', 4, 5, 10, 3,   0.00, 0.00,    0.00, 'confirmed',        NULL, '2026-10-23 18:00:00', '2026-10-23 17:45:00');

INSERT INTO payments (registration_id, amount, method, card_brand, card_last4, cardholder, transaction_ref, status, failure_reason, refund_ref, created_at, refunded_at) VALUES
(1, 1600.00, 'card', 'Visa',       '4242', 'DEMO USER',   'TXN20261020K7Q2M9XA', 'success',  NULL, NULL, '2026-10-20 11:57:00', NULL),
(2, 5000.00, 'card', 'Visa',       '0002', 'DEMO USER',   'TXN20261022FAIL0001', 'failed',   'Card declined by issuer', NULL, '2026-10-22 16:31:00', NULL),
(2, 5000.00, 'card', 'Mastercard', '4444', 'DEMO USER',   'TXN20261022H3TW8RNP', 'success',  NULL, NULL, '2026-10-22 16:33:00', NULL),
(3, 1200.00, 'card', 'Visa',       '4242', 'DEMO USER',   'TXN20261019V9DC4LEZ', 'refunded', NULL, 'RFD20261021V9DC4LEZ', '2026-10-19 20:17:00', '2026-10-21 09:00:00'),
(4, 1200.00, 'card', 'Visa',       '1881', 'RAHIM UDDIN', 'TXN20261023M5PA2GUY', 'success',  NULL, NULL, '2026-10-23 10:07:00', NULL),
(5, 2500.00, 'card', 'Mastercard', '4444', 'AYESHA KHAN', 'TXN20261023R8FX6JKS', 'refunded', NULL, 'RFD20261023R8FX6JKS', '2026-10-23 13:22:00', '2026-10-23 14:00:00'),
(6,    0.00, 'free', NULL,         NULL,   NULL,          'FREE20261023N2BE7QWT', 'success', NULL, NULL, '2026-10-23 17:45:00', NULL);

-- Demo refunds above were full refunds made by the organiser.
UPDATE payments SET refund_percent = 100, refund_amount = amount WHERE status = 'refunded';

INSERT INTO tickets (registration_id, ticket_code, attendee_name, status) VALUES
(1, 'TKT-7KQ2-M9XA', 'Demo User',      'valid'),
(1, 'TKT-7KQ2-M9XB', 'Farhan Ahmed',   'valid'),
(2, 'TKT-3HTW-8RNP', 'Demo User',      'pending'),
(3, 'TKT-9VDC-4LEZ', 'Demo User',      'void');
