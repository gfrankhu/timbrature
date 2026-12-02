-- Schema iniziale. Tutti gli istanti DATETIME sono in UTC.

CREATE TABLE amministratori (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    creato_il DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dipendenti (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cognome VARCHAR(100) NOT NULL,
    matricola VARCHAR(30) NULL,
    codice_fiscale VARCHAR(16) NULL,
    email VARCHAR(190) NULL,
    attivo TINYINT(1) NOT NULL DEFAULT 1,
    creato_il DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orari (
    dipendente_id INT UNSIGNED NOT NULL,
    dal DATE NOT NULL,
    giorno_settimana TINYINT UNSIGNED NOT NULL,
    minuti_previsti SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (dipendente_id, dal, giorno_settimana),
    CONSTRAINT fk_orari_dip FOREIGN KEY (dipendente_id) REFERENCES dipendenti (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dispositivi (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dipendente_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    user_agent VARCHAR(255) NULL,
    creato_il DATETIME NOT NULL,
    ultimo_uso DATETIME NULL,
    revocato_il DATETIME NULL,
    CONSTRAINT fk_disp_dip FOREIGN KEY (dipendente_id) REFERENCES dipendenti (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE codici_attivazione (
    codice_hash CHAR(64) PRIMARY KEY,
    dipendente_id INT UNSIGNED NOT NULL,
    scade_il DATETIME NOT NULL,
    usato_il DATETIME NULL,
    CONSTRAINT fk_cod_dip FOREIGN KEY (dipendente_id) REFERENCES dipendenti (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE timbrature (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dipendente_id INT UNSIGNED NOT NULL,
    istante DATETIME NOT NULL,
    fonte VARCHAR(20) NOT NULL,
    dispositivo_id INT UNSIGNED NULL,
    annullata TINYINT(1) NOT NULL DEFAULT 0,
    creato_da_admin_id INT UNSIGNED NULL,
    nota VARCHAR(255) NULL,
    INDEX idx_timb_dip_istante (dipendente_id, istante),
    CONSTRAINT fk_timb_dip FOREIGN KEY (dipendente_id) REFERENCES dipendenti (id),
    CONSTRAINT fk_timb_disp FOREIGN KEY (dispositivo_id) REFERENCES dispositivi (id) ON DELETE SET NULL,
    CONSTRAINT fk_timb_admin FOREIGN KEY (creato_da_admin_id) REFERENCES amministratori (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assenze (
    dipendente_id INT UNSIGNED NOT NULL,
    data DATE NOT NULL,
    minuti SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    giornata_intera TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (dipendente_id, data),
    CONSTRAINT fk_ass_dip FOREIGN KEY (dipendente_id) REFERENCES dipendenti (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE impostazioni (
    chiave VARCHAR(60) PRIMARY KEY,
    valore TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chiusure (
    data DATE PRIMARY KEY,
    descrizione VARCHAR(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE registro_modifiche (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NULL,
    istante DATETIME NOT NULL,
    entita VARCHAR(30) NOT NULL,
    entita_id BIGINT UNSIGNED NOT NULL,
    prima TEXT NULL,
    dopo TEXT NULL,
    nota VARCHAR(255) NOT NULL,
    CONSTRAINT fk_reg_admin FOREIGN KEY (admin_id) REFERENCES amministratori (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tentativi_login (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    istante DATETIME NOT NULL,
    INDEX idx_tent_ip (ip, istante)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
