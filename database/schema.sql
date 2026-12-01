-- TenderBoard: šema baze (MySQL 8, InnoDB, utf8mb4)
CREATE DATABASE IF NOT EXISTS tenderboard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tenderboard;

CREATE TABLE companies (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(150) NOT NULL,
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    city          VARCHAR(100) NOT NULL,
    industry      VARCHAR(100) NULL,
    description   TEXT NULL,
    website       VARCHAR(255) NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_companies_email (email)
) ENGINE=InnoDB;

CREATE TABLE categories (
    id   SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE tenders (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id  INT UNSIGNED NOT NULL,
    category_id SMALLINT UNSIGNED NOT NULL,
    title       VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    city        VARCHAR(100) NOT NULL,
    budget      DECIMAL(14,2) NULL,
    deadline    DATE NOT NULL,
    status      ENUM('open','closed') NOT NULL DEFAULT 'open',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tenders_company  FOREIGN KEY (company_id)  REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_tenders_category FOREIGN KEY (category_id) REFERENCES categories(id),
    -- indeksi za najčešće upite na listi tendera
    KEY idx_tenders_status_deadline (status, deadline),
    KEY idx_tenders_category (category_id),
    KEY idx_tenders_city (city),
    FULLTEXT KEY ft_tenders_text (title, description)
) ENGINE=InnoDB;

-- Dodatak ako stigneš (nedelja 3): firme šalju ponude na tendere
CREATE TABLE bids (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tender_id  INT UNSIGNED NOT NULL,
    company_id INT UNSIGNED NOT NULL,
    amount     DECIMAL(14,2) NOT NULL,
    message    TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bids_tender  FOREIGN KEY (tender_id)  REFERENCES tenders(id)   ON DELETE CASCADE,
    CONSTRAINT fk_bids_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    UNIQUE KEY uq_bids_tender_company (tender_id, company_id)
) ENGINE=InnoDB;

INSERT INTO categories (name, slug) VALUES
 ('Građevina', 'gradjevina'), ('IT i softver', 'it-softver'), ('Energetika', 'energetika'),
 ('Saobraćaj', 'saobracaj'), ('Zdravstvo', 'zdravstvo'), ('Usluge', 'usluge');
