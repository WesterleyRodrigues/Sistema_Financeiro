-- Migration 005: Criação da tabela de faturas de cartão de crédito (credit_card_invoices)
CREATE TABLE IF NOT EXISTS credit_card_invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    credit_card_id INT NOT NULL,
    user_id INT NOT NULL,
    month_reference VARCHAR(7) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('open', 'closed', 'paid') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by INT NULL,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT NULL,
    INDEX idx_invoices_credit_card_id (credit_card_id),
    INDEX idx_invoices_user_id (user_id),
    INDEX idx_invoices_due_date (due_date),
    CONSTRAINT uq_invoices_card_month UNIQUE (credit_card_id, month_reference),
    CONSTRAINT fk_invoices_credit_card FOREIGN KEY (credit_card_id)
        REFERENCES credit_cards(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_invoices_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
