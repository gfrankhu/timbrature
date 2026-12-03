-- Ultimo tocco accettato per ogni tag crittografato (NTAG 424 DNA): impedisce di riusare un indirizzo copiato.
CREATE TABLE tag_contatori (
    uid CHAR(14) PRIMARY KEY,
    contatore INT UNSIGNED NOT NULL,
    dispositivo_id INT UNSIGNED NULL,
    istante DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
