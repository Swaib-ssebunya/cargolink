-- =====================================================
-- CARGO LINK UGANDA - COMPLETE DATABASE WITH OTP AUTH
-- Run this in phpMyAdmin
-- =====================================================

CREATE DATABASE IF NOT EXISTS cargolink_db;
USE cargolink_db;

-- USERS TABLE (with password)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    user_type ENUM('customer', 'asset_owner', 'admin') DEFAULT 'customer',
    company_name VARCHAR(100),
    location VARCHAR(100),
    email_verified BOOLEAN DEFAULT FALSE,
    rating DECIMAL(3,2) DEFAULT 0,
    total_trips INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- EMAIL OTP TABLE (for verification codes)
CREATE TABLE email_otps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    purpose ENUM('login', 'register', 'password_reset') DEFAULT 'login',
    expires_at TIMESTAMP NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_otp (email, otp_code, expires_at)
);

-- ASSETS TABLE
CREATE TABLE assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT,
    asset_type ENUM('truck', 'trailer', 'container', 'boda', 'pickup', 'trailer_head') DEFAULT 'truck',
    registration VARCHAR(50),
    capacity_kg INT,
    capacity_cubic_m DECIMAL(10,2),
    current_location VARCHAR(100),
    current_city VARCHAR(50),
    is_returning BOOLEAN DEFAULT FALSE,
    intended_return_city VARCHAR(50),
    status ENUM('available', 'on_trip', 'maintenance') DEFAULT 'available',
    daily_rate INT,
    price_per_km INT,
    last_location_update TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- CARGO POSTINGS
CREATE TABLE cargo_postings (
    id VARCHAR(36) PRIMARY KEY,
    customer_id INT,
    cargo_type VARCHAR(100),
    description TEXT,
    weight_kg INT,
    dimensions VARCHAR(100),
    pickup_location VARCHAR(200),
    pickup_city VARCHAR(50),
    dropoff_location VARCHAR(200),
    dropoff_city VARCHAR(50),
    pickup_deadline DATE,
    preferred_asset_type VARCHAR(30),
    budget INT,
    status ENUM('open', 'assigned', 'picked_up', 'delivered', 'cancelled') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- BIDS
CREATE TABLE bids (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cargo_id VARCHAR(36),
    asset_owner_id INT,
    asset_id INT,
    amount INT,
    is_return_trip BOOLEAN DEFAULT FALSE,
    message TEXT,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cargo_id) REFERENCES cargo_postings(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_owner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE
);

-- TRIPS
CREATE TABLE trips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cargo_id VARCHAR(36),
    customer_id INT,
    asset_owner_id INT,
    asset_id INT,
    agreed_amount INT,
    release_code VARCHAR(6),
    escrow_reference VARCHAR(100),
    status ENUM('escrow_pending', 'escrow_paid', 'picked_up', 'in_transit', 'delivered', 'completed', 'disputed', 'flagged') DEFAULT 'escrow_pending',
    pickup_confirmed_at TIMESTAMP NULL,
    delivery_confirmed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    dispute_reason TEXT NULL,
    flagged_by_admin INT NULL,
    FOREIGN KEY (cargo_id) REFERENCES cargo_postings(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_owner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE
);

-- ESCROW TRANSACTIONS
CREATE TABLE escrow_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT,
    total_amount INT,
    commission_amount INT,
    asset_owner_payout INT,
    status ENUM('pending', 'paid', 'released', 'refunded', 'held') DEFAULT 'pending',
    momo_payment_ref VARCHAR(100),
    momo_payout_ref VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    paid_at TIMESTAMP NULL,
    released_at TIMESTAMP NULL,
    held_by_admin INT NULL,
    hold_reason TEXT NULL,
    FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE
);

-- SYSTEM LOGS
CREATE TABLE system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(100),
    user_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- INSERT SAMPLE DATA
-- =====================================================

-- Admin user (password: admin123)
INSERT INTO users (phone, name, email, password_hash, user_type, email_verified, verified) VALUES 
('admin', 'Administrator', 'admin@cargolink.ug', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', TRUE, TRUE);

-- Sample asset owner (password: password123)
INSERT INTO users (phone, name, email, password_hash, user_type, company_name, location, email_verified) VALUES
('0777123456', 'John Mukasa', 'john@mukasalogistics.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'asset_owner', 'Mukasa Logistics', 'Kampala', TRUE);

-- Sample customer (password: password123)
INSERT INTO users (phone, name, email, password_hash, user_type, location, email_verified) VALUES
('0755123456', 'Robert Kato', 'robert@kato.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'Kampala', TRUE);

-- Sample assets
INSERT INTO assets (owner_id, asset_type, registration, capacity_kg, current_location, current_city, status, daily_rate, price_per_km) VALUES
(2, 'truck', 'UBA 123C', 5000, 'Kampala Warehouse', 'Kampala', 'available', 150000, 2500);

INSERT INTO assets (owner_id, asset_type, registration, capacity_kg, current_location, current_city, is_returning, intended_return_city, status, daily_rate, price_per_km) VALUES
(2, 'truck', 'UBD 456E', 8000, 'Gulu Main Market', 'Gulu', TRUE, 'Kampala', 'available', 180000, 3000);

-- Sample cargo posting
INSERT INTO cargo_postings (id, customer_id, cargo_type, description, weight_kg, pickup_location, pickup_city, dropoff_location, dropoff_city, pickup_deadline, budget, status) VALUES
('CARGO-001', 3, 'Household Items', 'Moving furniture from apartment to new house', 500, 'Namirembe Road', 'Kampala', 'Ntinda', 'Kampala', DATE_ADD(CURDATE(), INTERVAL 3 DAY), 120000, 'open');