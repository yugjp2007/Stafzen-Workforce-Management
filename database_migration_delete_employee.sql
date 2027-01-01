

USE stafzen_db;

ALTER TABLE attendance
    DROP FOREIGN KEY fk_attendance_employee,
    ADD CONSTRAINT fk_attendance_employee
        FOREIGN KEY (employee_id)
        REFERENCES employees(employee_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE;

ALTER TABLE leave_requests
    DROP FOREIGN KEY fk_leave_employee,
    ADD CONSTRAINT fk_leave_employee
        FOREIGN KEY (employee_id)
        REFERENCES employees(employee_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE;

ALTER TABLE users
    DROP FOREIGN KEY fk_user_employee,
    ADD CONSTRAINT fk_user_employee
        FOREIGN KEY (employee_id)
        REFERENCES employees(employee_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE;

