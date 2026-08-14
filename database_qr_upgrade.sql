-- ============================================================
-- QR & Badge upgrade for Visitor Management System
-- Run this after the main database.sql
-- ============================================================

USE vms_db;

-- Add qr_token for secure scan validation (unique per visitor)
-- Run once. If column exists, skip or comment out.
ALTER TABLE `visitors`
  ADD COLUMN `qr_token` VARCHAR(64) NULL UNIQUE COMMENT 'Unique token for QR scan' AFTER `qr_code_link`;

-- Add photo path for visitor badge (optional)
ALTER TABLE `visitors`
  ADD COLUMN `photo` VARCHAR(255) NULL COMMENT 'Visitor photo path' AFTER `company`;


-- Ensure check_in / check_out columns exist (they do in original schema)
-- No change if already present. If your DB uses different names, adjust:
-- check_in -> check_in (datetime)
-- check_out -> check_out (datetime)

-- Backfill qr_token for existing visitors (optional)
-- UPDATE visitors SET qr_token = LOWER(CONCAT(MD5(CONCAT(id, created_at)), SUBSTRING(MD5(RAND()), 1, 16))) WHERE qr_token IS NULL;
