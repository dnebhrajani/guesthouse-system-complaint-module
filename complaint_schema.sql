-- ==========================================
-- Guesthouse Complaint System - DB Schema
-- ==========================================

-- Table 1: Stores guest complaints
CREATE TABLE guest_complaint (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,

  -- Optional link to booking/application (can be NULL if unavailable)
  application_id BIGINT NULL,

  -- Public token embedded in QR code
  public_token CHAR(64) NOT NULL,

  guest_name VARCHAR(100) NOT NULL,
  guest_phone VARCHAR(20) NULL,
  guest_email VARCHAR(120) NULL,
  room_no VARCHAR(20) NULL,

  category VARCHAR(50) NOT NULL,
  description TEXT NOT NULL,

  status ENUM('OPEN','IN_PROGRESS','CLOSED') NOT NULL DEFAULT 'OPEN',

  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  closed_at DATETIME NULL,
  closed_by VARCHAR(80) NULL,

  UNIQUE KEY uq_complaint_token (public_token),
  INDEX idx_complaint_status (status),
  INDEX idx_complaint_created (created_at)
);

-- ==========================================

-- Table 2: Stores OTPs used for complaint closure
CREATE TABLE complaint_otp (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,

  complaint_id BIGINT NOT NULL,

  -- SHA-256 hash of the OTP (never store plaintext)
  otp_hash CHAR(64) NOT NULL,

  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,

  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  INDEX idx_otp_complaint (complaint_id),
  INDEX idx_otp_expires (expires_at)
);
