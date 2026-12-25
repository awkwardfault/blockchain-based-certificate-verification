-- ============================================================
-- Varendra University — Consolidated Database Schema
-- Merges: database.sql + migrate.sql + migrate_v3.sql
-- Safe to run on a FRESH database or an EXISTING one — every
-- statement is idempotent (IF NOT EXISTS / INSERT IGNORE).
-- ============================================================

CREATE DATABASE IF NOT EXISTS university_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE university_db;

-- ============================================================
-- 1. CORE / ORG STRUCTURE
-- (ordered so referenced tables exist before their FKs)
-- ============================================================

-- ── Departments ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS departments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    slug        VARCHAR(120) UNIQUE NOT NULL,
    description TEXT,
    head_name   VARCHAR(120),
    icon        VARCHAR(50) DEFAULT 'building',
    color       VARCHAR(7)  DEFAULT '#4F46E5',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── Users & Authentication ──────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120) NOT NULL,
    email         VARCHAR(160) UNIQUE NOT NULL,
    password      VARCHAR(255) NOT NULL,
    role          ENUM('admin','student','faculty','applicant') DEFAULT 'applicant',
    avatar        VARCHAR(255) DEFAULT NULL,
    department_id INT DEFAULT NULL,
    employee_id   VARCHAR(40) DEFAULT NULL,
    phone         VARCHAR(30) DEFAULT NULL,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- ── Programs / Courses ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS programs (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    department_id    INT NOT NULL,
    name             VARCHAR(160) NOT NULL,
    slug             VARCHAR(160) UNIQUE NOT NULL,
    level            ENUM('certificate','diploma','bachelor','master','phd') DEFAULT 'bachelor',
    duration_years   DECIMAL(3,1) DEFAULT 4.0,
    credits          INT DEFAULT 120,
    description      TEXT,
    tuition_per_year DECIMAL(10,2) DEFAULT 0.00,
    is_active        TINYINT(1) DEFAULT 1,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

-- ── Faculty / Staff ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS faculty (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    department_id   INT,
    name            VARCHAR(120) NOT NULL,
    title           VARCHAR(80),
    designation     VARCHAR(120),
    email           VARCHAR(160),
    phone           VARCHAR(30),
    photo           VARCHAR(255),
    bio             TEXT,
    specializations TEXT,
    is_featured     TINYINT(1) DEFAULT 0,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- ============================================================
-- 2. PUBLIC WEBSITE CONTENT
-- ============================================================

-- ── News & Events ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS posts (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    type        ENUM('news','event','announcement') DEFAULT 'news',
    title       VARCHAR(255) NOT NULL,
    slug        VARCHAR(255) UNIQUE NOT NULL,
    excerpt     TEXT,
    content     LONGTEXT,
    thumbnail   VARCHAR(255),
    author_id   INT,
    event_date  DATETIME,
    event_venue VARCHAR(255),
    status      ENUM('draft','published') DEFAULT 'published',
    views       INT DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ── Admissions ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admissions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    first_name  VARCHAR(80) NOT NULL,
    last_name   VARCHAR(80) NOT NULL,
    email       VARCHAR(160) NOT NULL,
    phone       VARCHAR(30),
    dob         DATE,
    gender      ENUM('male','female','other'),
    address     TEXT,
    program_id  INT,
    academic_bg TEXT,
    ssc_result  VARCHAR(20),
    hsc_result  VARCHAR(20),
    statement   TEXT,
    documents   VARCHAR(255),
    status      ENUM('pending','reviewing','accepted','rejected','waitlisted') DEFAULT 'pending',
    applied_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL
);

-- ── Contact Messages ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(160) NOT NULL,
    subject    VARCHAR(255),
    message    TEXT NOT NULL,
    is_read    TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── Testimonials ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS testimonials (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    program     VARCHAR(160),
    grad_year   YEAR,
    photo       VARCHAR(255),
    quote       TEXT NOT NULL,
    rating      TINYINT(1) DEFAULT 5,
    is_featured TINYINT(1) DEFAULT 1,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── Gallery ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS gallery (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(255),
    image_url  VARCHAR(255) NOT NULL,
    category   VARCHAR(80) DEFAULT 'campus',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── Site Settings (key-value store for branding & theme) ────
CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(80) PRIMARY KEY,
    setting_value TEXT,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── Stats / Key Numbers ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS stats (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(80) NOT NULL,
    value VARCHAR(40) NOT NULL,
    icon  VARCHAR(50) DEFAULT 'star',
    sort  INT DEFAULT 0
);

-- ============================================================
-- 3. STUDENT PORTAL
-- ============================================================

-- ── Notice Board ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notices (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(255) NOT NULL,
    content         TEXT NOT NULL,
    category        ENUM('academic','administrative','exam','scholarship','general') DEFAULT 'general',
    priority        ENUM('normal','important','urgent') DEFAULT 'normal',
    attachment      VARCHAR(255),
    attachment_name VARCHAR(255),
    is_published    TINYINT(1) DEFAULT 1,
    published_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at      DATETIME DEFAULT NULL,
    created_by      INT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ── Lost & Found ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS lost_found (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    type         ENUM('lost','found') DEFAULT 'lost',
    title        VARCHAR(255) NOT NULL,
    description  TEXT NOT NULL,
    location     VARCHAR(255),
    category     ENUM('electronics','clothing','books','documents','accessories','other') DEFAULT 'other',
    image        VARCHAR(255),
    contact      VARCHAR(160),
    status       ENUM('open','claimed','closed') DEFAULT 'open',
    posted_by    INT,
    student_name VARCHAR(120),
    student_id   VARCHAR(40),
    is_approved  TINYINT(1) DEFAULT 0,
    is_locked    TINYINT(1) DEFAULT 0,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ── Student Profiles ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS student_profiles (
    user_id       INT PRIMARY KEY,
    student_id    VARCHAR(40) UNIQUE NOT NULL,
    department_id INT,
    program_id    INT,
    batch_no    INT,
    phone         VARCHAR(30),
    photo         VARCHAR(255),
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)       REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (program_id)    REFERENCES programs(id) ON DELETE SET NULL
);

-- ============================================================
-- 4. SEED DATA
-- ============================================================

-- ── Site settings (branding / theme) ─────────────────────────
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('site_logo',         ''),
('site_name',         'Varendra University'),
('site_tagline',      'Shaping Minds. Building Futures.'),
('color_primary',     '#4F46E5'),
('color_primary_dark','#1E1B4B'),
('color_accent',      '#0D9488'),
('color_highlight',   '#F59E0B'),
('font_body',         'Inter'),
('font_display',      'Playfair Display'),
('font_base_size',    '16'),
('hero_bg_type',      'gradient'),
('hero_bg_image',     ''),
('hero_title',        'Shaping Minds.<br><span>Building Futures.</span>'),
('hero_subtitle',     'Varendra University offers world-class education, cutting-edge research facilities, and a vibrant campus life to prepare you for a successful global career.');

-- ── Departments ──────────────────────────────────────────────
INSERT IGNORE INTO departments (id, name, slug, description, head_name, icon, color) VALUES
(1, 'Computer Science & Engineering',   'cse',      'Cutting-edge programs in software, AI, and systems engineering.',        'Prof. Dr. Rahim Uddin',    'cpu',       '#4F46E5'),
(2, 'Business Administration',         'bba',      'Developing future leaders in business, finance, and management.',       'Prof. Dr. Nasrin Akter',   'briefcase', '#0891B2'),
(3, 'Electrical & Electronic Engineering','eee',   'Powering innovation in circuits, power systems, and IoT.',               'Prof. Dr. Kamal Hossain',  'zap',       '#D97706'),
(4, 'Civil Engineering',               'civil',    'Building tomorrow''s infrastructure with modern engineering.',          'Prof. Dr. Shahida Khatun', 'home',      '#059669'),
(5, 'Pharmacy',                        'pharmacy', 'Advancing pharmaceutical sciences and drug development.',               'Prof. Dr. Farhan Islam',   'activity',  '#7C3AED'),
(6, 'English Language & Literature',   'english',  'Exploring language, culture, and literary traditions.',                 'Prof. Dr. Marium Begum',   'book-open', '#DB2777');

-- ── Programs ─────────────────────────────────────────────────
INSERT IGNORE INTO programs (department_id, name, slug, level, duration_years, credits, description, tuition_per_year) VALUES
(1, 'B.Sc. in Computer Science & Engineering', 'bsc-cse',   'bachelor', 4.0, 160, 'A comprehensive program covering algorithms, software engineering, AI, and networking.', 55000.00),
(1, 'M.Sc. in Computer Science',               'msc-cs',    'master',   2.0, 72,  'Advanced research-oriented program in AI, machine learning, and distributed systems.',  65000.00),
(2, 'Bachelor of Business Administration',     'bba',       'bachelor', 4.0, 130, 'Core business competencies including finance, marketing, HRM, and strategic management.', 50000.00),
(2, 'Master of Business Administration',       'mba',       'master',   2.0, 66,  'Professional graduate degree designed for working executives and aspiring managers.',   70000.00),
(3, 'B.Sc. in Electrical & Electronic Engineering', 'bsc-eee', 'bachelor', 4.0, 160, 'Foundations in circuit theory, power electronics, signal processing, and embedded systems.', 55000.00),
(4, 'B.Sc. in Civil Engineering',              'bsc-civil', 'bachelor', 4.0, 160, 'Structural analysis, environmental engineering, geotechnics, and construction management.', 55000.00),
(5, 'B.Pharm (Honors)',                        'bpharm',    'bachelor', 4.0, 160, 'Pharmaceutical chemistry, pharmacology, and drug delivery systems.',                    58000.00),
(6, 'B.A. in English Language & Literature',   'ba-english','bachelor', 3.0, 120, 'Critical reading, creative writing, linguistics, and comparative literature.',           40000.00);

-- ── Faculty ──────────────────────────────────────────────────
INSERT IGNORE INTO faculty (department_id, name, title, designation, email, specializations, is_featured, photo) VALUES
(1, 'Prof. Dr. Rahim Uddin',    'Ph.D', 'Professor & Head',      'rahim@varendra.edu.bd',   'Artificial Intelligence, Machine Learning, Data Mining', 1, 'https://images.unsplash.com/photo-1560250097-0b93528c311a?w=300&q=80'),
(1, 'Dr. Tanzila Hossain',      'Ph.D', 'Associate Professor',   'tanzila@varendra.edu.bd', 'Cybersecurity, Cloud Computing',                         1, 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=300&q=80'),
(1, 'Md. Rafiqul Islam',        'M.Sc.','Assistant Professor',   'rafiq@varendra.edu.bd',   'Web Technologies, Database Systems',                     1, 'https://images.unsplash.com/photo-1599566150163-29194dcaad36?w=300&q=80'),
(2, 'Prof. Dr. Nasrin Akter',   'Ph.D', 'Professor & Head',      'nasrin@varendra.edu.bd',  'Finance, Capital Markets, Corporate Governance',         1, 'https://images.unsplash.com/photo-1580489944761-15a19d654956?w=300&q=80'),
(3, 'Prof. Dr. Kamal Hossain',  'Ph.D', 'Professor & Head',      'kamal@varendra.edu.bd',   'Power Systems, Renewable Energy',                        1, 'https://images.unsplash.com/photo-1556157382-97eda2d62296?w=300&q=80'),
(4, 'Prof. Dr. Shahida Khatun', 'Ph.D', 'Professor & Head',      'shahida@varendra.edu.bd', 'Structural Engineering, Geotechnics',                    0, 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?w=300&q=80');

-- ── News & Events ────────────────────────────────────────────
INSERT IGNORE INTO posts (type, title, slug, excerpt, content, author_id, event_date, event_venue, status) VALUES
('news', 'VU Ranked Among Top Universities in Bangladesh 2025', 'vu-ranked-top-2025',
 'Varendra University has been recognized among the top private universities in Bangladesh by the UGC annual ranking report.',
 '<p>Varendra University (VU) has been officially recognized among the top 10 private universities in Bangladesh in the University Grants Commission (UGC) annual ranking report for 2025. This milestone reflects the university''s unwavering commitment to academic excellence, research output, and student outcomes.</p><p>The ranking evaluated institutions across multiple dimensions including faculty qualifications, research publications, industry partnerships, and graduate employment rates. VU scored particularly high in the CSE and Business Administration departments.</p>',
 1, NULL, NULL, 'published'),
('event', 'Spring Convocation 2025', 'spring-convocation-2025',
 'The Spring Convocation Ceremony will be held on 15th August 2025 at the Central Auditorium.',
 '<p>We are delighted to announce that the Spring Convocation 2025 will take place on <strong>15th August 2025</strong> at the Central Auditorium, Varendra University Campus.</p><p>All graduating students from the 2024-25 academic session are requested to collect their gowns from the Registrar''s Office by 10th August. Guests are limited to two per graduate.</p>',
 1, '2025-08-15 10:00:00', 'Central Auditorium, VU Campus', 'published'),
('announcement', 'Admission Open — Fall 2025 Semester', 'admission-fall-2025',
 'Applications are now open for the Fall 2025 semester. Apply before 31st July 2025.',
 '<p>Varendra University is pleased to announce that admissions are now open for the <strong>Fall 2025 semester</strong>. Prospective students can apply online through our admission portal.</p><p>Application deadline: <strong>31st July 2025</strong>. Merit scholarships are available for high achievers.</p>',
 1, '2025-07-31 23:59:59', 'Online / Admission Office', 'published'),
('news', 'New Research Lab Inaugurated at CSE Department', 'new-research-lab-cse',
 'A state-of-the-art AI & Robotics Research Lab has been inaugurated at the CSE Department.',
 '<p>The CSE Department of Varendra University inaugurated a brand new <strong>AI & Robotics Research Laboratory</strong> this week. The lab is equipped with high-performance GPU workstations, robotic kits, and an IoT testbed.</p><p>The lab will support undergraduate final-year projects, graduate thesis work, and collaborative industry research.</p>',
 1, NULL, NULL, 'published'),
('event', 'Tech Fest 2025 — Annual Technology Festival', 'tech-fest-2025',
 'VU Tech Fest 2025 will feature hackathons, project exhibitions, and guest lectures from leading industry experts.',
 '<p>Varendra University''s annual <strong>Tech Fest 2025</strong> is back and bigger than ever! The three-day festival (20–22 September 2025) will feature competitive programming, a national-level hackathon, project exhibitions, and inspirational talks from industry leaders.</p>',
 1, '2025-09-20 09:00:00', 'VU Campus Grounds', 'published');

-- ── Testimonials ─────────────────────────────────────────────
INSERT IGNORE INTO testimonials (name, program, grad_year, quote, rating, is_featured, photo) VALUES
('Farhan Ahmed',   'B.Sc. in CSE, 2023', 2023, 'The CSE program at VU gave me the theoretical depth and practical skills to land my dream job at a top tech firm. The faculty are incredibly supportive and the research opportunities are unmatched.', 5, 1, 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200&q=80'),
('Sabrina Sultana','MBA, 2022',          2022, 'VU''s MBA transformed how I think about business. The case-study approach and guest lectures from industry leaders prepared me for real-world challenges from day one.', 5, 1, 'https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?w=200&q=80'),
('Riad Hasan',     'B.Sc. in EEE, 2024', 2024, 'The hands-on lab work and industry internship facilitated by VU gave me a competitive edge. I secured a position at a multinational engineering firm before graduation.', 5, 1, 'https://images.unsplash.com/photo-1492562080023-ab3db95bfbce?w=200&q=80'),
('Nusrat Jahan',   'B.Pharm, 2023',      2023, 'The Pharmacy department has world-class facilities and dedicated faculty. The clinical attachment program was an invaluable experience.', 4, 1, 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=200&q=80');

-- ── Stats ────────────────────────────────────────────────────
INSERT IGNORE INTO stats (label, value, icon, sort) VALUES
('Students Enrolled',   '12,000+', 'users',      1),
('Academic Programs',   '30+',     'book',       2),
('Expert Faculty',      '350+',    'user-check', 3),
('Years of Excellence', '15+',     'award',      4);

-- ── Gallery ──────────────────────────────────────────────────
INSERT IGNORE INTO gallery (title, image_url, category) VALUES
('Main Campus Building',          'https://images.unsplash.com/photo-1562774053-701939374585?w=800', 'campus'),
('Modern Library',                'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=800', 'campus'),
('Computer Lab',                  'https://images.unsplash.com/photo-1571260899304-425eee4c7efc?w=800', 'academic'),
('Science Laboratory',            'https://images.unsplash.com/photo-1532094349884-543559c0c4bb?w=800', 'academic'),
('Sports Complex',                'https://images.unsplash.com/photo-1576013551627-0cc20b96c2a7?w=800', 'sports'),
('Student Lounge',                'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=800', 'campus'),
('Annual Convocation',            'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=800', 'events'),
('Tech Fest Hackathon',           'https://images.unsplash.com/photo-1504384308090-c894fdcc538d?w=800', 'events'),
('Students Studying Together',    'https://images.unsplash.com/photo-1523580494863-6f3031224c94?w=800', 'student-life'),
('Campus Cafeteria',              'https://images.unsplash.com/photo-1567521464027-f127ff144326?w=800', 'student-life'),
('Lecture Hall',                  'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?w=800', 'academic'),
('University Auditorium',         'https://images.unsplash.com/photo-1517457373958-b7bdd4587205?w=800', 'campus');

-- ── Notices ──────────────────────────────────────────────────
INSERT IGNORE INTO notices (id, title, content, category, priority, is_published, created_by) VALUES
(1, 'Mid-Term Examination Schedule — Fall 2025', 'Mid-term examinations for all departments will be held from October 15–25, 2025. Students must carry their ID cards. No electronic devices are allowed inside the exam hall. Department-wise schedules will be posted on notice boards.', 'exam', 'important', 1, 1),
(2, 'Merit Scholarship Applications Open', 'Applications for the VU Merit Scholarship 2025–26 are now open. Eligible students (CGPA 3.75+) must submit applications to the Financial Aid Office by September 30. Required documents: transcript, recommendation letter, income certificate.', 'scholarship', 'important', 1, 1),
(3, 'Class Suspension Notice — National Holiday', 'All classes will be suspended on September 16, 2025 in observance of the National Mourning Day. Regular classes will resume on September 17.', 'academic', 'urgent', 1, 1),
(4, 'Library Extended Hours During Exams', 'The Central Library will remain open 24 hours during the mid-term examination period (Oct 15–25). Students must carry valid student ID for entry after 10 PM.', 'general', 'normal', 1, 1),
(5, 'Online Payment System Launched for Tuition Fees', 'Students can now pay tuition fees online through the VU payment portal. Accepted methods: bKash, Nagad, Rocket, and all major credit/debit cards. Visit accounts.varendra.edu.bd for details.', 'administrative', 'normal', 1, 1);

-- ── Users (admin / demo accounts) ──────────────────────────────
INSERT IGNORE INTO users (full_name, email, password, role) VALUES
('Admin User', 'admin@varendra.edu.bd', '$2b$12$xjL4/rMPHeHv9SYQLYMpO.lqNglY1U4R5BovFz3419QGLbuOBOJaC', 'admin'),
('Sakie',       'sakie',                '$2b$12$HejfdCT2v/JHIXyG/f9Vr.TGnTKS0OLz2sUT52.J3HeULkK5nGryK', 'admin'),
('Demo Student','231311090@vu.edu.bd',  '$2b$12$xjL4/rMPHeHv9SYQLYMpO.lqNglY1U4R5BovFz3419QGLbuOBOJaC', 'student');

-- Fix admin password hash if an older/broken (non-bcrypt) one is present
UPDATE users
SET password = '$2b$12$xjL4/rMPHeHv9SYQLYMpO.lqNglY1U4R5BovFz3419QGLbuOBOJaC'
WHERE email = 'admin@varendra.edu.bd'
  AND password NOT LIKE '$2%';

-- Demo faculty accounts
INSERT IGNORE INTO users (full_name, email, password, role, department_id) VALUES
('Dr. Tanzila Hossain (Demo)',   'tanzila.demo@varendra.edu.bd', '$2b$12$xjL4/rMPHeHv9SYQLYMpO.lqNglY1U4R5BovFz3419QGLbuOBOJaC', 'faculty', 1),
('Prof. Dr. Nasrin Akter (Demo)','nasrin.demo@varendra.edu.bd',  '$2b$12$xjL4/rMPHeHv9SYQLYMpO.lqNglY1U4R5BovFz3419QGLbuOBOJaC', 'faculty', 2);

-- Demo student accounts
INSERT IGNORE INTO users (full_name, email, password, role, department_id) VALUES
('Farhan Ahmed (Demo)',   '221101001@vu.edu.bd', '$2b$12$xjL4/rMPHeHv9SYQLYMpO.lqNglY1U4R5BovFz3419QGLbuOBOJaC', 'student', 1),
('Sabrina Sultana (Demo)','221202001@vu.edu.bd', '$2b$12$xjL4/rMPHeHv9SYQLYMpO.lqNglY1U4R5BovFz3419QGLbuOBOJaC', 'student', 2);

-- ============================================================
-- 5. BLOCKCHAIN CERTIFICATE VERIFICATION
-- ============================================================

-- ── Certificates ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS certificates (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    cert_id           VARCHAR(40) UNIQUE NOT NULL,       -- human-readable ID, e.g. VU-2026-00042
    student_id        INT NOT NULL,
    department_id     INT,
    program_id        INT,
    grad_year         YEAR,
    cgpa              DECIMAL(3,2) DEFAULT NULL,
    status            ENUM('pending','issued','revoked') DEFAULT 'pending',
    issued_by         INT,                                -- admin user_id who issued it
    issued_at         DATETIME DEFAULT CURRENT_TIMESTAMP,
    revoked_at        DATETIME DEFAULT NULL,
    verify_code       VARCHAR(255),
    cert_hash         CHAR(64) DEFAULT NULL,              -- SHA-256 of the certificate's core fields, for tamper detection
    tx_hash           VARCHAR(66) DEFAULT NULL,           -- Ethereum/Ganache tx hash (0x + 64 hex) for registration
    anchored_at       DATETIME DEFAULT NULL,              -- when the registration tx was confirmed and recorded
    revoke_tx_hash    VARCHAR(66) DEFAULT NULL,           -- Ethereum/Ganache tx hash (0x + 64 hex) for revocation
    FOREIGN KEY (student_id)    REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (program_id)    REFERENCES programs(id) ON DELETE SET NULL,
    FOREIGN KEY (issued_by)     REFERENCES users(id) ON DELETE SET NULL
);

-- Idempotent column adds for existing databases created before these features —
-- CREATE TABLE IF NOT EXISTS above won't touch a table that already exists, so
-- each block checks information_schema and adds the column if it isn't there.
SET @cert_hash_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'certificates' AND COLUMN_NAME = 'cert_hash'
);
SET @add_cert_hash_sql = IF(
    @cert_hash_exists = 0,
    'ALTER TABLE certificates ADD COLUMN cert_hash CHAR(64) DEFAULT NULL AFTER verify_code',
    'SELECT 1'
);
PREPARE add_cert_hash_stmt FROM @add_cert_hash_sql;
EXECUTE add_cert_hash_stmt;
DEALLOCATE PREPARE add_cert_hash_stmt;

SET @tx_hash_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'certificates' AND COLUMN_NAME = 'tx_hash'
);
SET @add_tx_hash_sql = IF(
    @tx_hash_exists = 0,
    'ALTER TABLE certificates ADD COLUMN tx_hash VARCHAR(66) DEFAULT NULL AFTER cert_hash',
    'SELECT 1'
);
PREPARE add_tx_hash_stmt FROM @add_tx_hash_sql;
EXECUTE add_tx_hash_stmt;
DEALLOCATE PREPARE add_tx_hash_stmt;

SET @anchored_at_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'certificates' AND COLUMN_NAME = 'anchored_at'
);
SET @add_anchored_at_sql = IF(
    @anchored_at_exists = 0,
    'ALTER TABLE certificates ADD COLUMN anchored_at DATETIME DEFAULT NULL AFTER tx_hash',
    'SELECT 1'
);
PREPARE add_anchored_at_stmt FROM @add_anchored_at_sql;
EXECUTE add_anchored_at_stmt;
DEALLOCATE PREPARE add_anchored_at_stmt;

SET @revoke_tx_hash_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'certificates' AND COLUMN_NAME = 'revoke_tx_hash'
);
SET @add_revoke_tx_hash_sql = IF(
    @revoke_tx_hash_exists = 0,
    'ALTER TABLE certificates ADD COLUMN revoke_tx_hash VARCHAR(66) DEFAULT NULL AFTER anchored_at',
    'SELECT 1'
);
PREPARE add_revoke_tx_hash_stmt FROM @add_revoke_tx_hash_sql;
EXECUTE add_revoke_tx_hash_stmt;
DEALLOCATE PREPARE add_revoke_tx_hash_stmt;

-- ── Audit log (who did what to which certificate) ───────────
CREATE TABLE IF NOT EXISTS audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    actor_id    INT NULL,                 -- admin user id (no foreign key on purpose: the history must outlive the user)
    actor_name  VARCHAR(120) NULL,
    action      VARCHAR(40) NOT NULL,     -- created / registered / revoked_chain / revoked_db / deleted / issue_refused
    cert_id     VARCHAR(40) NULL,
    details     VARCHAR(500) NULL,
    tx_hash     VARCHAR(66) NULL,
    ip          VARCHAR(45) NULL,
    INDEX idx_audit_created (created_at),
    INDEX idx_audit_cert (cert_id),
    INDEX idx_audit_action (action)
);

-- Done!
SELECT 'Consolidated schema applied successfully' AS status;