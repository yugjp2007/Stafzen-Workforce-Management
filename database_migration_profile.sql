
ALTER TABLE employees
    ADD COLUMN business_id VARCHAR(60) NULL AFTER designation,
    ADD COLUMN qualification VARCHAR(180) NULL AFTER business_id,
    ADD COLUMN blood_group VARCHAR(3) NULL AFTER qualification,
    ADD COLUMN address TEXT NULL AFTER blood_group;
