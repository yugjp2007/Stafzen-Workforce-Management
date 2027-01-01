
CREATE TABLE IF NOT EXISTS notices (
    notice_id INT AUTO_INCREMENT PRIMARY KEY,
    notice_title VARCHAR(180) NOT NULL,
    notice_message TEXT NOT NULL,
    notice_type ENUM('General','Important','Urgent') NOT NULL DEFAULT 'General',
    target_department_id INT NULL,
    expiry_date DATE NULL,
    system_key VARCHAR(50) NULL UNIQUE,
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notice_department FOREIGN KEY (target_department_id)
        REFERENCES departments(department_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_notice_creator FOREIGN KEY (created_by)
        REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_notice_created (created_at),
    INDEX idx_notice_target (target_department_id),
    INDEX idx_notice_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO notices
    (notice_title, notice_message, notice_type, target_department_id, expiry_date, system_key, created_by)
SELECT
    'Welcome to StafZen',
    'Welcome to our employee management platform. Stay connected and updated with all company announcements.',
    'General', NULL, NULL, 'welcome', NULL
WHERE NOT EXISTS (SELECT 1 FROM notices WHERE system_key = 'welcome');
