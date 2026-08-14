-- 若报错 Unknown column 'qr_token'，在 phpMyAdmin 中选中数据库 vms_db 后执行本文件（或只执行下面这一句）
USE vms_db;
ALTER TABLE `visitors` ADD COLUMN `qr_token` VARCHAR(64) NULL UNIQUE COMMENT 'Unique token for QR scan' AFTER `qr_code_link`;
