-- Old Age Home Volunteer Coordination Portal - PostgreSQL Schema & Seed
-- Target database: old_age_home_db

DROP TABLE IF EXISTS activity_logs CASCADE;
DROP TABLE IF EXISTS visit_schedules CASCADE;
DROP TABLE IF EXISTS admin_profiles CASCADE;
DROP TABLE IF EXISTS old_age_homes CASCADE;
DROP TABLE IF EXISTS volunteer_profiles CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- 1. Core Users Table
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('volunteer', 'home_admin', 'admin')),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 2. Volunteer Profiles
CREATE TABLE volunteer_profiles (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    bio TEXT NOT NULL DEFAULT '',
    skills TEXT NOT NULL DEFAULT '',
    availability VARCHAR(150) NOT NULL DEFAULT '',
    background_check_status VARCHAR(20) NOT NULL DEFAULT 'pending'
        CHECK (background_check_status IN ('pending', 'approved', 'rejected')),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 3. Old Age Homes
CREATE TABLE old_age_homes (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    home_name VARCHAR(180) NOT NULL,
    address VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    contact_person VARCHAR(120) NOT NULL,
    capacity INTEGER NOT NULL DEFAULT 0 CHECK (capacity >= 0),
    current_needs TEXT NOT NULL DEFAULT '',
    verification_status VARCHAR(20) NOT NULL DEFAULT 'pending'
        CHECK (verification_status IN ('pending', 'approved', 'rejected')),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 4. Admin Profiles
CREATE TABLE admin_profiles (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    designation VARCHAR(120) NOT NULL,
    department VARCHAR(120) NOT NULL DEFAULT 'Operations',
    assigned_region VARCHAR(120) NOT NULL DEFAULT 'All Regions',
    access_level VARCHAR(20) NOT NULL DEFAULT 'coordinator'
        CHECK (access_level IN ('super_admin', 'coordinator')),
    office_phone VARCHAR(30) NOT NULL DEFAULT '',
    bio TEXT NOT NULL DEFAULT '',
    last_login_at TIMESTAMPTZ,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 5. Visit Schedules
CREATE TABLE visit_schedules (
    id SERIAL PRIMARY KEY,
    volunteer_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    home_id INTEGER NOT NULL REFERENCES old_age_homes(id) ON DELETE CASCADE,
    scheduled_date DATE NOT NULL,
    time_slot VARCHAR(50) NOT NULL,
    activity_type VARCHAR(30) NOT NULL
        CHECK (activity_type IN ('companionship', 'recreational', 'basic_assistance')),
    status VARCHAR(20) NOT NULL DEFAULT 'pending'
        CHECK (status IN ('pending', 'confirmed', 'completed', 'cancelled')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 6. Activity Logs
CREATE TABLE activity_logs (
    id SERIAL PRIMARY KEY,
    visit_id INTEGER NOT NULL REFERENCES visit_schedules(id) ON DELETE CASCADE,
    verified_by_admin_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    attendance_verified BOOLEAN NOT NULL DEFAULT FALSE,
    notes TEXT NOT NULL DEFAULT '',
    logged_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Helpful Indexes
CREATE INDEX idx_users_role_active ON users (role, is_active);
CREATE INDEX idx_homes_city_status ON old_age_homes (city, verification_status);
CREATE INDEX idx_visits_date_status ON visit_schedules (scheduled_date, status);
CREATE INDEX idx_logs_visit ON activity_logs (visit_id);

-- Seed Data (demo password hashes use bcrypt placeholders; replace before production)
INSERT INTO users (full_name, email, password_hash, phone, role, is_active) VALUES
('Ananya Rao', 'admin@careconnect.local', '$2b$10$demoAdminHashReplaceBeforeProd000000000000000000000', '9876543210', 'admin', TRUE),
('Rahul Sharma', 'volunteer@careconnect.local', '$2b$10$demoVolunteerHashReplaceBeforeProd00000000000000000', '9876500001', 'volunteer', TRUE),
('Meera Nair', 'home@careconnect.local', '$2b$10$demoHomeHashReplaceBeforeProd000000000000000000000', '9876500002', 'home_admin', TRUE);

INSERT INTO admin_profiles (user_id, designation, department, assigned_region, access_level, office_phone, bio, last_login_at)
SELECT id, 'Portal Lead Administrator', 'Community & Elder Care', 'Bengaluru Zone', 'super_admin', '080-41234567',
       'Coordinating volunteer onboarding, home verifications, and regional elder-care schedules.', NOW()
FROM users WHERE email = 'admin@careconnect.local';

INSERT INTO volunteer_profiles (user_id, bio, skills, availability, background_check_status)
SELECT id, 'Passionate about spending time with seniors and leading music sessions.',
       'Companionship, Storytelling, Acoustic Guitar', 'Weekends (9 AM - 1 PM)', 'approved'
FROM users WHERE email = 'volunteer@careconnect.local';

INSERT INTO old_age_homes (user_id, home_name, address, city, contact_person, capacity, current_needs, verification_status)
SELECT id, 'Silver Oak Elder Care Home', '42 Indiranagar 2nd Stage', 'Bengaluru', 'Meera Nair', 45,
       'Afternoon companionship visits, board games, reading assistance', 'approved'
FROM users WHERE email = 'home@careconnect.local';

INSERT INTO visit_schedules (volunteer_id, home_id, scheduled_date, time_slot, activity_type, status)
VALUES (
    (SELECT id FROM users WHERE email = 'volunteer@careconnect.local'),
    (SELECT id FROM old_age_homes WHERE home_name = 'Silver Oak Elder Care Home'),
    CURRENT_DATE + INTERVAL '2 days',
    '10:00 AM - 12:00 PM',
    'recreational',
    'confirmed'
);

INSERT INTO activity_logs (visit_id, verified_by_admin_id, attendance_verified, notes)
VALUES (
    (SELECT id FROM visit_schedules LIMIT 1),
    (SELECT id FROM users WHERE email = 'admin@careconnect.local'),
    TRUE,
    'Initial orientation visit scheduled and verified.'
);
