<?php
// SQLite database initialiser & demo data seeder

/** Bring an existing SQLite database up to date (adds refund tracking columns to payments). */
function migrate_sqlite_database(PDO $pdo): void
{
    $cols = array_column($pdo->query('PRAGMA table_info(payments)')->fetchAll(), 'name');
    if ($cols && !in_array('refund_percent', $cols, true)) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN refund_percent INTEGER NULL');
    }
    if ($cols && !in_array('refund_amount', $cols, true)) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN refund_amount REAL NULL');
        // Older refunds were always full refunds.
        $pdo->exec("UPDATE payments SET refund_percent = 100, refund_amount = amount WHERE status = 'refunded'");
    }
}

function init_sqlite_database(PDO $pdo): void
{
    // Check if tables already exist
    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
    if ($tables) {
        migrate_sqlite_database($pdo);
        return;
    }

    $pdo->exec("PRAGMA foreign_keys = ON;");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          name TEXT NOT NULL,
          email TEXT NOT NULL UNIQUE,
          phone TEXT NULL,
          password_hash TEXT NOT NULL,
          role TEXT NOT NULL DEFAULT 'user',
          email_verified_at TEXT NULL,
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
          updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        );

        CREATE TABLE IF NOT EXISTS login_attempts (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          ip_address TEXT NOT NULL,
          email TEXT NOT NULL,
          attempted_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        );

        CREATE TABLE IF NOT EXISTS password_resets (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          email TEXT NOT NULL,
          token_hash TEXT NOT NULL,
          expires_at TEXT NOT NULL,
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        );

        CREATE TABLE IF NOT EXISTS coupons (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          code TEXT NOT NULL UNIQUE,
          discount_type TEXT NOT NULL DEFAULT 'fixed',
          discount_value REAL NOT NULL,
          min_order_amount REAL NOT NULL DEFAULT 0.00,
          max_uses INTEGER NOT NULL DEFAULT 100,
          times_used INTEGER NOT NULL DEFAULT 0,
          expires_at TEXT NULL,
          status TEXT NOT NULL DEFAULT 'active',
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        );

        CREATE TABLE IF NOT EXISTS categories (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          name TEXT NOT NULL UNIQUE,
          description TEXT NULL,
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        );

        CREATE TABLE IF NOT EXISTS events (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          category_id INTEGER NOT NULL,
          created_by INTEGER NULL,
          title TEXT NOT NULL,
          description TEXT NOT NULL,
          venue TEXT NOT NULL,
          city TEXT NOT NULL,
          start_at TEXT NOT NULL,
          end_at TEXT NOT NULL,
          banner TEXT NULL,
          status TEXT NOT NULL DEFAULT 'draft',
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
          updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
          FOREIGN KEY (category_id) REFERENCES categories (id),
          FOREIGN KEY (created_by) REFERENCES users (id)
        );

        CREATE TABLE IF NOT EXISTS ticket_types (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          event_id INTEGER NOT NULL,
          name TEXT NOT NULL,
          description TEXT NULL,
          price REAL NOT NULL DEFAULT 0.00,
          quantity INTEGER NOT NULL,
          max_per_order INTEGER NOT NULL DEFAULT 10,
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
          FOREIGN KEY (event_id) REFERENCES events (id)
        );

        CREATE TABLE IF NOT EXISTS registrations (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          booking_ref TEXT NOT NULL UNIQUE,
          user_id INTEGER NOT NULL,
          event_id INTEGER NOT NULL,
          ticket_type_id INTEGER NOT NULL,
          quantity INTEGER NOT NULL,
          unit_price REAL NOT NULL,
          discount_amount REAL NOT NULL DEFAULT 0.00,
          total_amount REAL NOT NULL,
          coupon_id INTEGER NULL,
          status TEXT NOT NULL DEFAULT 'pending_payment',
          admin_note TEXT NULL,
          decided_at TEXT NULL,
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
          updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
          FOREIGN KEY (user_id) REFERENCES users (id),
          FOREIGN KEY (event_id) REFERENCES events (id),
          FOREIGN KEY (ticket_type_id) REFERENCES ticket_types (id),
          FOREIGN KEY (coupon_id) REFERENCES coupons (id)
        );

        CREATE TABLE IF NOT EXISTS payments (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          registration_id INTEGER NOT NULL,
          amount REAL NOT NULL,
          method TEXT NOT NULL DEFAULT 'card',
          card_brand TEXT NULL,
          card_last4 TEXT NULL,
          cardholder TEXT NULL,
          transaction_ref TEXT NOT NULL UNIQUE,
          status TEXT NOT NULL,
          failure_reason TEXT NULL,
          refund_ref TEXT NULL,
          refund_percent INTEGER NULL,
          refund_amount REAL NULL,
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
          refunded_at TEXT NULL,
          FOREIGN KEY (registration_id) REFERENCES registrations (id)
        );

        CREATE TABLE IF NOT EXISTS tickets (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          registration_id INTEGER NOT NULL,
          ticket_code TEXT NOT NULL UNIQUE,
          attendee_name TEXT NOT NULL,
          status TEXT NOT NULL DEFAULT 'pending',
          checked_in_at TEXT NULL,
          checked_in_by INTEGER NULL,
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
          FOREIGN KEY (registration_id) REFERENCES registrations (id),
          FOREIGN KEY (checked_in_by) REFERENCES users (id)
        );

        CREATE TABLE IF NOT EXISTS contact_messages (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          name TEXT NOT NULL,
          email TEXT NOT NULL,
          subject TEXT NOT NULL,
          message TEXT NOT NULL,
          status TEXT NOT NULL DEFAULT 'unread',
          created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
        );
    ");

    // Insert demo accounts
    $pdo->exec(<<<'SQL'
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
        (1, 1, 1, 'Dhaka Indie Night 2026', 'An evening of the best independent bands in the city. Gates open one hour before the first act. Experience electrifying rock, indie pop, and soulful melodies under state-of-the-art stage lighting.', 'International Convention City Bashundhara', 'Dhaka', '2026-11-20 18:00:00', '2026-11-20 23:00:00', 'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=1200&q=80', 'published'),
        (2, 2, 1, 'Bangladesh Tech Summit', 'A premier one-day technology and innovation conference on AI, cloud engineering, cybersecurity, and startups with 25+ global leaders, interactive workshops, and a networking buffet lunch.', 'Radisson Blu Water Garden', 'Dhaka', '2026-11-28 09:00:00', '2026-11-28 18:00:00', 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1200&q=80', 'published'),
        (3, 3, 1, 'Web Development Bootcamp (PHP & MySQL)', 'A practical, intensive hands-on workshop: build, test, and deploy database-driven web applications with security hardening and modern design systems. Certificate and lunch included.', 'BRAC University, Merul Badda', 'Dhaka', '2026-12-12 10:00:00', '2026-12-12 17:00:00', 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=1200&q=80', 'published'),
        (4, 4, 1, 'Chattogram City Half Marathon', 'A scenic 21 km endurance run along the majestic coastline of Patenga Sea Beach, accompanied by 5 km and 10 km fun runs. Every finisher receives a bespoke medal, official chip timing, and hydration pack.', 'Patenga Sea Beach', 'Chattogram', '2027-01-09 06:00:00', '2027-01-09 11:00:00', 'https://images.unsplash.com/photo-1452626038306-9aae5e071dd3?auto=format&fit=crop&w=1200&q=80', 'published'),
        (5, 5, 1, 'Winter Pitha Utsab', 'A vibrant celebration of traditional Bengali winter heritage featuring 40+ artisanal pitha stalls, live baul and folk music ensembles, cultural craft displays, and children entertainment. Free entry, registration required.', 'Rabindra Sarobar, Dhanmondi', 'Dhaka', '2027-01-23 15:00:00', '2027-01-23 21:00:00', 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=1200&q=80', 'published'),
        (6, 2, 1, 'Data & AI Meetup (draft)', 'Monthly community tech gathering: deep-dives into LLMs, RAG architectures, and agentic workflows with live code demonstrations and Q&A session.', 'Silicon Valley Hub, Banani', 'Dhaka', '2027-02-06 17:00:00', '2027-02-06 20:00:00', 'https://images.unsplash.com/photo-1591115765373-5207764f72e7?auto=format&fit=crop&w=1200&q=80', 'draft'),
        (7, 1, 1, 'Symphony Under the Stars', 'An enchanting evening of classical symphony, string quartets, and cinematic film scores performed under the night sky.', 'Hatirjheel Amphitheatre', 'Dhaka', '2027-02-14 18:30:00', '2027-02-14 22:00:00', 'https://images.unsplash.com/photo-1465847899084-d164df4dedc6?auto=format&fit=crop&w=1200&q=80', 'published'),
        (8, 5, 1, 'Dhaka International Film Festival', 'Special screenings of award-winning international independent cinema, filmmaker Q&As, and masterclasses.', 'National Museum Auditorium, Shahbag', 'Dhaka', '2027-02-20 11:00:00', '2027-02-20 21:00:00', 'https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?auto=format&fit=crop&w=1200&q=80', 'published');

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

        UPDATE payments SET refund_percent = 100, refund_amount = amount WHERE status = 'refunded';

        INSERT INTO tickets (registration_id, ticket_code, attendee_name, status) VALUES
        (1, 'TKT-7KQ2-M9XA', 'Demo User',      'valid'),
        (1, 'TKT-7KQ2-M9XB', 'Farhan Ahmed',   'valid'),
        (2, 'TKT-3HTW-8RNP', 'Demo User',      'pending'),
        (3, 'TKT-9VDC-4LEZ', 'Demo User',      'void');
SQL
    );
}
