USE rapha_healthcare;

ALTER TABLE appointments
    MODIFY status ENUM(
        'pending_payment',
        'pending',
        'approved',
        'rejected',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'pending';

CREATE TABLE IF NOT EXISTS invoices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(40) NOT NULL UNIQUE,
    appointment_id BIGINT UNSIGNED NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('unpaid','paid','cancelled') NOT NULL DEFAULT 'unpaid',
    issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at DATETIME NULL,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id),
    FOREIGN KEY (patient_id) REFERENCES patient_profiles(id),
    INDEX (patient_id, status)
) ENGINE=InnoDB;
