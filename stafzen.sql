

CREATE DATABASE IF NOT EXISTS stafzen_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE stafzen_db;



CREATE TABLE departments (
    department_id INT AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;



CREATE TABLE employees (
    employee_id INT AUTO_INCREMENT PRIMARY KEY,

    department_id INT NULL,

    employee_code VARCHAR(30) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,

    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20),

    designation VARCHAR(100),

    business_id VARCHAR(60) NULL,
    qualification VARCHAR(180) NULL,
    blood_group VARCHAR(3) NULL,
    address TEXT NULL,

    joining_date DATE NOT NULL,

    employment_status ENUM(
        'active',
        'inactive',
        'terminated'
    ) DEFAULT 'active',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_employee_department
        FOREIGN KEY (department_id)
        REFERENCES departments(department_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_employee_department (department_id),
    INDEX idx_employee_status (employment_status)
) ENGINE=InnoDB;



CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,

    employee_id INT NULL UNIQUE,

    username VARCHAR(60) NOT NULL UNIQUE,

    password_hash VARCHAR(255) NOT NULL,

    role ENUM(
        'admin',
        'employee'
    ) NOT NULL DEFAULT 'employee',

    account_status ENUM(
        'active',
        'inactive'
    ) DEFAULT 'active',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME NULL,

    CONSTRAINT fk_user_employee
        FOREIGN KEY (employee_id)
        REFERENCES employees(employee_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX idx_user_role (role)
) ENGINE=InnoDB;



CREATE TABLE attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,

    employee_id INT NOT NULL,

    attendance_date DATE NOT NULL,

    check_in TIME NULL,
    check_out TIME NULL,

    status ENUM(
        'present',
        'absent',
        'late',
        'half_day'
    ) NOT NULL DEFAULT 'present',

    remarks TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_attendance_employee
        FOREIGN KEY (employee_id)
        REFERENCES employees(employee_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    UNIQUE KEY unique_employee_attendance (
        employee_id,
        attendance_date
    ),

    INDEX idx_attendance_date (attendance_date),
    INDEX idx_attendance_status (status),
    INDEX idx_attendance_employee_date (employee_id, attendance_date)
) ENGINE=InnoDB;



CREATE TABLE leave_types (
    leave_type_id INT AUTO_INCREMENT PRIMARY KEY,

    leave_name VARCHAR(100) NOT NULL UNIQUE,

    description TEXT,

    is_paid BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;



CREATE TABLE leave_requests (
    leave_id INT AUTO_INCREMENT PRIMARY KEY,

    employee_id INT NOT NULL,

    leave_type_id INT NOT NULL,

    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    reason TEXT NOT NULL,

    status ENUM(
        'pending',
        'approved',
        'rejected',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',

    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,

    admin_remarks TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_leave_employee
        FOREIGN KEY (employee_id)
        REFERENCES employees(employee_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_leave_type
        FOREIGN KEY (leave_type_id)
        REFERENCES leave_types(leave_type_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_leave_reviewer
        FOREIGN KEY (reviewed_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CHECK (end_date >= start_date),

    INDEX idx_leave_employee (employee_id),
    INDEX idx_leave_status (status),
    INDEX idx_leave_dates (start_date, end_date),
    INDEX idx_leave_review_queue (status, created_at)
) ENGINE=InnoDB;



CREATE TABLE holidays (
    holiday_id INT AUTO_INCREMENT PRIMARY KEY,

    holiday_name VARCHAR(150) NOT NULL,

    holiday_date DATE NOT NULL UNIQUE,

    description TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;



CREATE TABLE company_settings (
    setting_id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,

    company_name VARCHAR(150) NOT NULL,

    company_email VARCHAR(150),
    company_phone VARCHAR(20),

    company_address TEXT,

    work_start_time TIME NOT NULL DEFAULT '09:00:00',

    work_end_time TIME NOT NULL DEFAULT '18:00:00',

    weekly_holidays VARCHAR(100)
        NOT NULL DEFAULT 'Saturday,Sunday',

    timezone VARCHAR(60)
        NOT NULL DEFAULT 'Asia/Kolkata',

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CHECK (setting_id = 1)
) ENGINE=InnoDB;



INSERT INTO departments (department_name, description)
VALUES
('Human Resources', 'Employee and workforce management'),
('Information Technology', 'Technology and IT operations'),
('Finance', 'Financial management and accounting'),
('Marketing', 'Marketing and business promotion'),
('Operations', 'Daily business operations');


INSERT INTO leave_types (leave_name, description, is_paid)
VALUES
('Casual Leave', 'Personal and casual leave', TRUE),
('Sick Leave', 'Medical and health-related leave', TRUE),
('Earned Leave', 'Earned annual leave', TRUE),
('Unpaid Leave', 'Leave without salary', FALSE);


INSERT INTO company_settings (
    setting_id,
    company_name,
    company_email,
    company_phone
)
VALUES (
    1,
    'STAFZEN Company',
    NULL,
    NULL
);


