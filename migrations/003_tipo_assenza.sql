-- Tipo di assenza: ferie, malattia o altra (le assenze già presenti diventano "altra").
ALTER TABLE assenze ADD COLUMN tipo ENUM('ferie','malattia','altra') NOT NULL DEFAULT 'altra' AFTER giornata_intera;
