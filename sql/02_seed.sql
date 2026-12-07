-- PRS prototips: testa dati (sk. PRS.TST 1.5. nodaļu)
-- Piezīme: dinamiskie dati izmanto NOW(). Skriptus ieteicams palaist ar bin/setup.php,
-- kas iestata DB laika joslu atbilstoši PHP laika joslai.

INSERT INTO Parametri (nosaukums, vertiba, apraksts) VALUES
 ('min_laiks_pirms_pieraksta_h', '2',  'Minimālais laiks (stundas) līdz vizītei, kad vēl var izveidot pierakstu'),
 ('atcelsanas_termins_h',        '24', 'Pacients var atcelt pierakstu ne vēlāk kā tik stundas pirms vizītes'),
 ('planosanas_dienas',           '90', 'Cik dienas uz priekšu var pierakstīties'),
 ('atgadinajuma_h',              '24', 'Cik stundas pirms vizītes sūta atgādinājumu');

-- Demonstrācijas lietotāji (prototipā nav autorizācijas; paroles netiek izmantotas)
INSERT INTO Lietotaji (id, epasts, paroles_hash, loma, statuss) VALUES
 (1, 'admin@demo.lv',   '-', 'administrators', 'aktivs'),
 (2, 'janis@demo.lv',   '-', 'pacients',       'aktivs'),
 (3, 'anna@demo.lv',    '-', 'pacients',       'aktivs'),
 (4, 'ozols@demo.lv',   '-', 'arsts',          'aktivs'),
 (5, 'kalnina@demo.lv', '-', 'arsts',          'aktivs');

INSERT INTO Pacienti (id, lietotajs_id, vards, uzvards, personas_kods, talrunis, pazinojumu_kanals, piekrisana_datums) VALUES
 (1, 2, 'Jānis', 'Bērziņš', '010190-12345', '+37120000001', 'epasts', NOW()),
 (2, 3, 'Anna',  'Liepa',   '020291-23456', '+37120000002', 'abi',    NOW());

INSERT INTO Specialitates (id, nosaukums) VALUES (1, 'Terapeits'), (2, 'Kardiologs');
INSERT INTO Kabineti (id, nosaukums) VALUES (1, '101'), (2, '102'), (3, '103');

INSERT INTO Arsti (id, lietotajs_id, vards, uzvards, specialitate_id, kabinets_id, talrunis, statuss) VALUES
 (1, 4, 'Pēteris', 'Ozols',   1, 1, '+37120000011', 'aktivs'),
 (2, 5, 'Laura',   'Kalniņa', 2, 2, '+37120000012', 'aktivs');

INSERT INTO Pakalpojumi (id, nosaukums, ilgums_min, apraksts, statuss) VALUES
 (1, 'Ģimenes ārsta konsultācija', 20, 'Vispārēja konsultācija pie terapeita', 'aktivs'),
 (2, 'Kardiologa konsultācija',    30, 'Sirds un asinsvadu sistēmas konsultācija', 'aktivs'),
 (3, 'EKG izmeklēšana',            20, 'Elektrokardiogramma', 'aktivs'),
 (4, 'Arhīva pakalpojums',         20, 'Neaktīvs pakalpojums (testam)', 'neaktivs');

INSERT INTO ArstaPakalpojumi (arsts_id, pakalpojums_id) VALUES (1,1), (2,2), (2,3), (1,4);

-- Dinamiskie dati (TP.012 un TP.022)
-- 1) P. Ozols: brīvs laiks pēc 1 stundas (nedrīkst tikt rādīts, jo tuvāks par 2 stundām)
INSERT INTO Grafiki (id, arsts_id, kabinets_id, datums_no, datums_lidz, nedelas_dienas, laiks_no, laiks_lidz, intervals_min, statuss, izveidots)
VALUES (1, 1, 1, DATE(NOW() + INTERVAL 1 HOUR), DATE(NOW() + INTERVAL 1 HOUR), NULL,
        TIME(NOW() + INTERVAL 1 HOUR), TIME(NOW() + INTERVAL 80 MINUTE), 20, 'aktivs', NOW());
INSERT INTO Laiki (id, grafiks_id, arsts_id, kabinets_id, sakums, beigas, statuss)
VALUES (1, 1, 1, 1, NOW() + INTERVAL 1 HOUR, NOW() + INTERVAL 80 MINUTE, 'brivs');

-- 2) L. Kalniņa: pēc 5 stundām aizņemts laiks ar Pacienta 1 aktīvu pierakstu (atcelšana pārāk vēlu)
INSERT INTO Grafiki (id, arsts_id, kabinets_id, datums_no, datums_lidz, nedelas_dienas, laiks_no, laiks_lidz, intervals_min, statuss, izveidots)
VALUES (2, 2, 2, DATE(NOW() + INTERVAL 5 HOUR), DATE(NOW() + INTERVAL 5 HOUR), NULL,
        TIME(NOW() + INTERVAL 5 HOUR), TIME(NOW() + INTERVAL 330 MINUTE), 30, 'aktivs', NOW());
INSERT INTO Laiki (id, grafiks_id, arsts_id, kabinets_id, sakums, beigas, statuss)
VALUES (2, 2, 2, 2, NOW() + INTERVAL 5 HOUR, NOW() + INTERVAL 330 MINUTE, 'aiznemts');
INSERT INTO Pieraksti (id, pacients_id, arsts_id, pakalpojums_id, laiks_id, vizites_sakums, vizites_beigas, kabinets_id, statuss, piezimes, izveidoja_lietotajs_id, izveidots)
VALUES (1, 1, 2, 2, 2, NOW() + INTERVAL 5 HOUR, NOW() + INTERVAL 330 MINUTE, 2, 'aktivs', 'Testa pieraksts (seed)', 2, NOW());
