CREATE TABLE IF NOT EXISTS admins (
 id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(60) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, full_name VARCHAR(120) NOT NULL,
 role ENUM('admin') NOT NULL DEFAULT 'admin', active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS students (
 id INT AUTO_INCREMENT PRIMARY KEY, student_id VARCHAR(40) NOT NULL UNIQUE,
 student_name VARCHAR(150) NOT NULL, course VARCHAR(100) NOT NULL,
 academic_year VARCHAR(30) NULL, category VARCHAR(80) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS rule_parameters (
 id INT AUTO_INCREMENT PRIMARY KEY, parameter_name VARCHAR(80) NOT NULL,
 parameter_value VARCHAR(255) NOT NULL, valid_from DATE NOT NULL, valid_to DATE NULL,
 description TEXT NULL, updated_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_rule_admin FOREIGN KEY(updated_by) REFERENCES admins(id),
 INDEX idx_rule_active(parameter_name,valid_from,valid_to)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS applications (
 id INT AUTO_INCREMENT PRIMARY KEY, reference_no VARCHAR(40) NOT NULL UNIQUE,
 student_id INT NOT NULL, application_date DATE NOT NULL, applicant_category VARCHAR(80) NOT NULL,
 status VARCHAR(80) NOT NULL DEFAULT 'Pending Verification', rule_result JSON NULL,
 decision_date DATE NULL, approving_authority VARCHAR(150) NULL, concession_amount DECIMAL(10,2) NULL,
 amount_confirmed TINYINT(1) NOT NULL DEFAULT 0, created_by INT NULL, decided_by INT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_app_student FOREIGN KEY(student_id) REFERENCES students(id),
 CONSTRAINT fk_app_creator FOREIGN KEY(created_by) REFERENCES admins(id),
 CONSTRAINT fk_app_decider FOREIGN KEY(decided_by) REFERENCES admins(id),
 CONSTRAINT chk_concession_nonnegative CHECK(concession_amount IS NULL OR concession_amount>=0),
 UNIQUE KEY uq_student(student_id), INDEX idx_app_status(status), INDEX idx_app_date(application_date)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS document_types (
 id INT AUTO_INCREMENT PRIMARY KEY, document_name VARCHAR(120) NOT NULL UNIQUE,
 active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS application_documents (
 id INT AUTO_INCREMENT PRIMARY KEY, application_id INT NOT NULL, document_type_id INT NOT NULL,
 status ENUM('Received','Pending') NOT NULL DEFAULT 'Pending', remarks VARCHAR(255) NULL,
 original_name VARCHAR(255) NULL, stored_name VARCHAR(255) NULL, mime_type VARCHAR(100) NULL,
 file_size INT UNSIGNED NULL, uploaded_at TIMESTAMP NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_doc_app FOREIGN KEY(application_id) REFERENCES applications(id) ON DELETE CASCADE,
 CONSTRAINT fk_doc_type FOREIGN KEY(document_type_id) REFERENCES document_types(id),
 UNIQUE KEY uq_app_doc(application_id,document_type_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS audit_log (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, admin_id INT NULL, action_name VARCHAR(100) NOT NULL,
 entity_name VARCHAR(80) NOT NULL, entity_id INT NULL, details TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_audit_admin FOREIGN KEY(admin_id) REFERENCES admins(id)
) ENGINE=InnoDB;
INSERT IGNORE INTO document_types(document_name) VALUES
 ('College Identity / Staff Category Proof'),('Concession Application Form'),('Supporting Document');
INSERT INTO rule_parameters(parameter_name,parameter_value,valid_from,valid_to,description)
SELECT 'ELIGIBLE_CATEGORY','College Staff Member','2025-01-01',NULL,'Default eligibility category'
WHERE NOT EXISTS (SELECT 1 FROM rule_parameters WHERE parameter_name='ELIGIBLE_CATEGORY');


-- Student portal accounts are separate from administrator credentials.
CREATE TABLE IF NOT EXISTS student_accounts (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_record_id INT NOT NULL UNIQUE,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_student_account_record FOREIGN KEY(student_record_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

DELIMITER $$
DROP TRIGGER IF EXISTS trg_application_approval_guard$$
CREATE TRIGGER trg_application_approval_guard
BEFORE UPDATE ON applications
FOR EACH ROW
BEGIN
    DECLARE pending_count INT DEFAULT 0;
    DECLARE eligible_category VARCHAR(80);

    IF NEW.concession_amount IS NOT NULL AND NEW.concession_amount < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'R-06: Concession amount cannot be negative';
    END IF;

    IF NEW.status = 'Approved' AND OLD.status <> 'Approved' THEN
        SELECT COUNT(*) INTO pending_count
        FROM application_documents
        WHERE application_id = OLD.id AND (status = 'Pending' OR stored_name IS NULL);

        IF pending_count > 0 OR NOT EXISTS (SELECT 1 FROM application_documents WHERE application_id=OLD.id) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'R-04: Required documents are still pending';
        END IF;

        SELECT parameter_value INTO eligible_category
        FROM rule_parameters
        WHERE parameter_name = 'ELIGIBLE_CATEGORY'
          AND valid_from <= CURDATE()
          AND (valid_to IS NULL OR valid_to >= CURDATE())
        ORDER BY valid_from DESC, id DESC
        LIMIT 1;

        IF eligible_category IS NULL THEN
            SET eligible_category = 'College Staff Member';
        END IF;

        IF NEW.applicant_category <> eligible_category THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'R-03: Applicant category is not eligible';
        END IF;
    END IF;
END$$
DELIMITER ;
