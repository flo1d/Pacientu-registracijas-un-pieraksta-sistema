-- PRS prototips: datu bāzes struktūra (PPA 3. nodaļa; prototipā izmantota tās daļa)
-- Ierobežojumi atbilst PPS 3.2.4 (datu kvalitāte)

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS Pieraksti;
DROP TABLE IF EXISTS Laiki;
DROP TABLE IF EXISTS Grafiki;
DROP TABLE IF EXISTS ArstaPakalpojumi;
DROP TABLE IF EXISTS Pakalpojumi;
DROP TABLE IF EXISTS Arsti;
DROP TABLE IF EXISTS Kabineti;
DROP TABLE IF EXISTS Specialitates;
DROP TABLE IF EXISTS Pacienti;
DROP TABLE IF EXISTS Lietotaji;
DROP TABLE IF EXISTS Parametri;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE Parametri (
  nosaukums VARCHAR(50) NOT NULL PRIMARY KEY,
  vertiba   VARCHAR(100) NOT NULL,
  apraksts  VARCHAR(200) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Lietotaji (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  epasts VARCHAR(100) NOT NULL,
  paroles_hash VARCHAR(255) NOT NULL,
  loma ENUM('pacients','arsts','administrators') NOT NULL,
  statuss ENUM('gaida','aktivs','neaktivs') NOT NULL DEFAULT 'aktivs',
  neveiksmigi_meg TINYINT UNSIGNED NOT NULL DEFAULT 0,
  blokets_lidz DATETIME NULL,
  UNIQUE KEY uq_lietotaji_epasts (epasts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Pacienti (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lietotajs_id INT UNSIGNED NOT NULL,
  vards VARCHAR(50) NOT NULL,
  uzvards VARCHAR(50) NOT NULL,
  personas_kods CHAR(12) NOT NULL,
  talrunis VARCHAR(20) NULL,
  pazinojumu_kanals ENUM('epasts','sms','abi') NOT NULL DEFAULT 'epasts',
  piekrisana_datums DATETIME NOT NULL,
  UNIQUE KEY uq_pacienti_pk (personas_kods),
  UNIQUE KEY uq_pacienti_liet (lietotajs_id),
  CONSTRAINT fk_pacienti_liet FOREIGN KEY (lietotajs_id) REFERENCES Lietotaji(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Specialitates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nosaukums VARCHAR(50) NOT NULL,
  UNIQUE KEY uq_spec (nosaukums)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Kabineti (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nosaukums VARCHAR(50) NOT NULL,
  UNIQUE KEY uq_kab (nosaukums)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Arsti (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lietotajs_id INT UNSIGNED NOT NULL,
  vards VARCHAR(50) NOT NULL,
  uzvards VARCHAR(50) NOT NULL,
  specialitate_id INT UNSIGNED NOT NULL,
  kabinets_id INT UNSIGNED NULL,
  talrunis VARCHAR(20) NULL,
  statuss ENUM('aktivs','neaktivs') NOT NULL DEFAULT 'aktivs',
  piezimes VARCHAR(250) NULL,
  UNIQUE KEY uq_arsti_liet (lietotajs_id),
  CONSTRAINT fk_arsti_liet FOREIGN KEY (lietotajs_id) REFERENCES Lietotaji(id),
  CONSTRAINT fk_arsti_spec FOREIGN KEY (specialitate_id) REFERENCES Specialitates(id),
  CONSTRAINT fk_arsti_kab FOREIGN KEY (kabinets_id) REFERENCES Kabineti(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Pakalpojumi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nosaukums VARCHAR(60) NOT NULL,
  ilgums_min SMALLINT UNSIGNED NOT NULL,           -- 5-120, solis 5
  apraksts VARCHAR(250) NULL,
  statuss ENUM('aktivs','neaktivs') NOT NULL DEFAULT 'aktivs',
  UNIQUE KEY uq_pakalp_nos (nosaukums)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ArstaPakalpojumi (
  arsts_id INT UNSIGNED NOT NULL,
  pakalpojums_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (arsts_id, pakalpojums_id),
  CONSTRAINT fk_ap_arsts FOREIGN KEY (arsts_id) REFERENCES Arsti(id) ON DELETE CASCADE,
  CONSTRAINT fk_ap_pak FOREIGN KEY (pakalpojums_id) REFERENCES Pakalpojumi(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Grafiki (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  arsts_id INT UNSIGNED NOT NULL,
  kabinets_id INT UNSIGNED NOT NULL,
  datums_no DATE NOT NULL,
  datums_lidz DATE NOT NULL,
  nedelas_dienas VARCHAR(20) NULL,                 -- piem. "1,2,3" (ISO), NULL = visas dienas
  laiks_no TIME NOT NULL,
  laiks_lidz TIME NOT NULL,
  intervals_min SMALLINT UNSIGNED NOT NULL,        -- 5-120, solis 5
  partraukums_no TIME NULL,
  partraukums_lidz TIME NULL,
  statuss ENUM('aktivs','neaktivs') NOT NULL DEFAULT 'aktivs',
  izveidots DATETIME NOT NULL,
  CONSTRAINT fk_graf_arsts FOREIGN KEY (arsts_id) REFERENCES Arsti(id) ON DELETE CASCADE,
  CONSTRAINT fk_graf_kab FOREIGN KEY (kabinets_id) REFERENCES Kabineti(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Laiki (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  grafiks_id INT UNSIGNED NOT NULL,
  arsts_id INT UNSIGNED NOT NULL,
  kabinets_id INT UNSIGNED NOT NULL,
  sakums DATETIME NOT NULL,
  beigas DATETIME NOT NULL,
  statuss ENUM('brivs','aiznemts') NOT NULL DEFAULT 'brivs',
  UNIQUE KEY uq_laiki_arsts_sakums (arsts_id, sakums),        -- PPS 3.2.4: divi pieraksti vienā laikā nav iespējami
  KEY ix_laiki_arsts_statuss (arsts_id, statuss, sakums),     -- PPS 3.2.1: ātra brīvo laiku atlase
  CONSTRAINT fk_laiki_graf FOREIGN KEY (grafiks_id) REFERENCES Grafiki(id) ON DELETE CASCADE,
  CONSTRAINT fk_laiki_arsts FOREIGN KEY (arsts_id) REFERENCES Arsti(id) ON DELETE CASCADE,
  CONSTRAINT fk_laiki_kab FOREIGN KEY (kabinets_id) REFERENCES Kabineti(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Pieraksti (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pacients_id INT UNSIGNED NOT NULL,
  arsts_id INT UNSIGNED NOT NULL,
  pakalpojums_id INT UNSIGNED NOT NULL,
  laiks_id INT UNSIGNED NULL,                      -- NULL pēc atcelšanas (laiks atbrīvots)
  vizites_sakums DATETIME NOT NULL,
  vizites_beigas DATETIME NOT NULL,
  kabinets_id INT UNSIGNED NOT NULL,
  statuss ENUM('aktivs','atcelts','notikusi','neierasanas') NOT NULL DEFAULT 'aktivs',
  piezimes VARCHAR(250) NULL,
  izveidoja_lietotajs_id INT UNSIGNED NOT NULL,
  izveidots DATETIME NOT NULL,
  atcelsanas_iemesls VARCHAR(250) NULL,
  atcelsanas_laiks DATETIME NULL,
  atcelsa_lietotajs_id INT UNSIGNED NULL,
  atgadinajums_nosutits DATETIME NULL,
  UNIQUE KEY uq_pieraksti_laiks (laiks_id),        -- PPS 3.2.4: laiks pieder ne vairāk kā vienam aktīvam pierakstam
  KEY ix_pier_pacients (pacients_id, vizites_sakums),
  KEY ix_pier_arsts (arsts_id, vizites_sakums),
  CONSTRAINT fk_pier_pac FOREIGN KEY (pacients_id) REFERENCES Pacienti(id),
  CONSTRAINT fk_pier_arsts FOREIGN KEY (arsts_id) REFERENCES Arsti(id),
  CONSTRAINT fk_pier_pak FOREIGN KEY (pakalpojums_id) REFERENCES Pakalpojumi(id),
  CONSTRAINT fk_pier_laiks FOREIGN KEY (laiks_id) REFERENCES Laiki(id),
  CONSTRAINT fk_pier_kab FOREIGN KEY (kabinets_id) REFERENCES Kabineti(id),
  CONSTRAINT fk_pier_liet FOREIGN KEY (izveidoja_lietotajs_id) REFERENCES Lietotaji(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
