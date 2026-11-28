-- XOrder by AssurIO - dummydata voor lokale ontwikkeling (SQLite en MySQL)
--
-- Laden:   php bin/seed.php
-- Werkt op een lege of bestaande lokale database. LET OP: alle bestaande rijen worden eerst gewist.
-- Nooit op productie gebruiken (bin/seed.php weigert als app.env = production).
--
-- Testaccounts (wachtwoord voor alle drie: xorder123)
--   traiteur@voorbeeld.test    Traiteur De Gouden Lepel (traiteur, nl)
--   slager@voorbeeld.test      Slagerij Van Damme (slager, nl)
--   bakker@voorbeeld.test      Boulangerie Le Petit Four (bakker, fr)
--
-- Regels voor wie dit bestand aanpast: geen puntkomma in tekstwaarden (de loader splitst op puntkomma),
-- geen backticks of databasespecifieke functies, zodat het bestand op SQLite en MySQL blijft werken.
-- Opnieuw genereren met kloppende totalen kan, maar handmatig aanpassen mag ook: tel dan line_total en total_amount na.

DELETE FROM order_items;
DELETE FROM orders;
DELETE FROM shopping_list_items;
DELETE FROM mailing_recipients;
DELETE FROM newsletters;
DELETE FROM menu_items;
DELETE FROM menu_cards;
DELETE FROM reviews;
DELETE FROM customers;
DELETE FROM products;
DELETE FROM password_resets;
DELETE FROM login_attempts;
DELETE FROM widget_events;
DELETE FROM users;

-- Gebruikers
INSERT INTO users (id, business_name, sector, email, password_hash, locale, pickup_dates_json, time_slots_json, is_founding_user, has_demo_data, last_backup_at, created_at, updated_at) VALUES (1, 'Traiteur De Gouden Lepel', 'traiteur', 'traiteur@voorbeeld.test', '$2y$12$sLCicQINwSCubuxH8iqV5eLYr.uSrhVnhUtW8xByanB7ZH8Sy.vjC', 'nl', '["2026-12-24", "2026-12-25", "2026-12-31", "2027-01-01"]', '["09:00 - 10:00", "10:00 - 11:00", "11:00 - 12:00", "13:00 - 15:00", "15:00 - 17:00"]', 1, 0, NULL, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO users (id, business_name, sector, email, password_hash, locale, pickup_dates_json, time_slots_json, is_founding_user, has_demo_data, last_backup_at, created_at, updated_at) VALUES (2, 'Slagerij Van Damme', 'slager', 'slager@voorbeeld.test', '$2y$12$sLCicQINwSCubuxH8iqV5eLYr.uSrhVnhUtW8xByanB7ZH8Sy.vjC', 'nl', '["2026-12-24", "2026-12-25", "2026-12-31", "2027-01-01"]', '["09:00 - 10:00", "10:00 - 11:00", "11:00 - 12:00", "13:00 - 15:00", "15:00 - 17:00"]', 1, 0, NULL, '2026-10-28 14:30:00', '2026-10-28 14:30:00');
INSERT INTO users (id, business_name, sector, email, password_hash, locale, pickup_dates_json, time_slots_json, is_founding_user, has_demo_data, last_backup_at, created_at, updated_at) VALUES (3, 'Boulangerie Le Petit Four', 'bakker', 'bakker@voorbeeld.test', '$2y$12$sLCicQINwSCubuxH8iqV5eLYr.uSrhVnhUtW8xByanB7ZH8Sy.vjC', 'fr', '["2026-12-24", "2026-12-25", "2026-12-31", "2027-01-01"]', '["09:00 - 10:00", "10:00 - 11:00", "11:00 - 12:00", "13:00 - 15:00", "15:00 - 17:00"]', 1, 0, NULL, '2026-11-03 07:45:00', '2026-11-03 07:45:00');

-- Producten
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (1, 1, 'Feestmenu 3 gangen (kreeft, hertenfilet, dessert)', 'Menu', 'pers.', 58.00, 1, 0, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (2, 1, 'Kreeft Belle-Vue (halve kreeft)', 'Voorgerecht', 'stuk', 24.50, 1, 0, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (3, 1, 'Kalkoenrollade met kroketten en champagnesaus', 'Hoofdgerecht', 'pers.', 22.00, 1, 0, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (4, 1, 'Hertenkalfsfilet met wildsaus en stoofpeertjes', 'Hoofdgerecht', 'pers.', 31.50, 1, 0, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (5, 1, 'Huisgemaakte vissoep met rouille', 'Soep', 'liter', 14.00, 1, 0, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (6, 1, 'Kaas- en charcuterieschotel feestelijk', 'Schotel', 'schotel', 36.00, 1, 0, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (7, 1, 'Aperitiefhapjes warm (12 stuks)', 'Aperitief', 'doos', 19.50, 1, 0, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (8, 1, 'Ambachtelijke kerststronk praline (6 pers.)', 'Dessert', 'stuk', 29.00, 1, 0, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (9, 1, 'Gerookte zalm op toast (vorig seizoen)', 'Voorgerecht', 'pers.', 12.00, 0, 0, '2026-10-20 09:12:00', '2026-10-20 09:12:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (10, 2, 'Gevulde kalkoen (ca. 5 kg)', 'Gevogelte', 'stuk', 64.00, 1, 0, '2026-10-28 14:30:00', '2026-10-28 14:30:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (11, 2, 'Fondue vlees gemengd', 'Fondue', 'kg', 26.90, 1, 0, '2026-10-28 14:30:00', '2026-10-28 14:30:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (12, 2, 'Gourmetschotel 6 soorten', 'Gourmet', 'pers.', 15.50, 1, 0, '2026-10-28 14:30:00', '2026-10-28 14:30:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (13, 2, 'Varkenshaasje in bladerdeeg', 'Hoofdgerecht', 'stuk', 18.75, 1, 0, '2026-10-28 14:30:00', '2026-10-28 14:30:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (14, 2, 'Pate van wild met veenbessen', 'Charcuterie', 'kg', 32.00, 1, 0, '2026-10-28 14:30:00', '2026-10-28 14:30:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (15, 2, 'Kalfsgebraad met jus', 'Hoofdgerecht', 'kg', 39.90, 1, 0, '2026-10-28 14:30:00', '2026-10-28 14:30:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (16, 3, 'Buche de Noel moka (6 pers.)', 'Dessert', 'pièce', 27.50, 1, 0, '2026-11-03 07:45:00', '2026-11-03 07:45:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (17, 3, 'Buche glacée vanille-framboise (8 pers.)', 'Dessert', 'pièce', 34.00, 1, 0, '2026-11-03 07:45:00', '2026-11-03 07:45:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (18, 3, 'Pain festif aux noix', 'Pain', 'pièce', 5.80, 1, 0, '2026-11-03 07:45:00', '2026-11-03 07:45:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (19, 3, 'Assortiment mignardises (24 pièces)', 'Pâtisserie', 'boîte', 32.00, 1, 0, '2026-11-03 07:45:00', '2026-11-03 07:45:00');
INSERT INTO products (id, user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at) VALUES (20, 3, 'Galette des rois frangipane', 'Pâtisserie', 'pièce', 18.00, 1, 0, '2026-11-03 07:45:00', '2026-11-03 07:45:00');

-- Bestellingen
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (1, 1, 'XO-26-001', 'Fam. Peeters', '0475 12 34 56', 'peeters@voorbeeld.test', '2026-12-24', '10:00 - 11:00', 'ready', 'paid', 261.00, 261.00, 'Graag 1x zonder noten bij het dessert.', 0, '2026-11-02 10:14:00', '2026-11-02 10:14:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (2, 1, 'XO-26-002', 'De Smet BV', '011 45 67 89', 'onthaal@desmet.voorbeeld.test', '2026-12-24', '11:00 - 12:00', 'confirmed', 'deposit', 50.00, 105.00, 'Factuur op bedrijfsnaam gewenst.', 0, '2026-11-04 16:02:00', '2026-11-04 16:02:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (3, 1, 'XO-26-003', 'Claesen An', '0498 76 54 32', '', '2026-12-31', '13:00 - 15:00', 'new', 'unpaid', 0.00, 204.00, 'Extra portie saus apart verpakken.', 0, '2026-11-20 19:40:00', '2026-11-20 19:40:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (4, 1, 'XO-26-004', 'Janssens Marc', '0472 11 22 33', 'marc.janssens@voorbeeld.test', '2026-12-24', '09:00 - 10:00', 'confirmed', 'deposit', 100.00, 387.00, '', 0, '2026-11-06 08:55:00', '2026-11-06 08:55:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (5, 1, 'XO-26-005', 'Wouters Els', '0486 44 55 66', '', '2026-12-24', '13:00 - 15:00', 'new', 'unpaid', 0.00, 154.00, 'Belt nog terug voor het dessert.', 0, '2026-11-22 12:10:00', '2026-11-22 12:10:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (6, 1, 'XO-26-006', 'Fam. Maes', '0495 98 76 54', 'maes@voorbeeld.test', '2026-12-25', '10:00 - 11:00', 'confirmed', 'paid', 522.00, 522.00, '', 0, '2026-11-08 20:31:00', '2026-11-08 20:31:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (7, 1, 'XO-26-007', 'Vermeulen Tom', '0479 00 11 22', '', '2026-12-25', '11:00 - 12:00', 'cancelled', 'unpaid', 0.00, 44.00, 'Geannuleerd: viert dit jaar in het buitenland.', 0, '2026-11-09 11:00:00', '2026-11-09 11:00:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (8, 1, 'XO-26-008', 'Goossens Lies', '0468 33 44 55', 'lies.goossens@voorbeeld.test', '2026-12-31', '10:00 - 11:00', 'confirmed', 'deposit', 75.00, 260.00, 'Allergie: geen schaaldieren voor 1 persoon.', 0, '2026-11-12 09:20:00', '2026-11-12 09:20:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (9, 1, 'XO-26-009', 'Bakker & Zonen', '03 210 45 67', 'info@bakkerzonen.voorbeeld.test', '2026-12-31', '15:00 - 17:00', 'confirmed', 'paid', 186.00, 186.00, 'Levering aan de achterdeur.', 0, '2026-11-15 15:45:00', '2026-11-15 15:45:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (10, 1, 'XO-26-010', 'Willems Sarah', '0493 22 11 00', '', '2027-01-01', '10:00 - 11:00', 'new', 'unpaid', 0.00, 130.00, '', 0, '2026-11-24 18:05:00', '2026-11-24 18:05:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (11, 1, 'XO-26-011', 'Fam. Mertens', '0477 55 66 77', 'mertens@voorbeeld.test', '2027-01-01', '11:00 - 12:00', 'confirmed', 'deposit', 40.00, 232.00, '', 0, '2026-11-25 10:30:00', '2026-11-25 10:30:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (12, 1, 'XO-26-012', 'Dubois Karel', '0484 77 88 99', '', '2026-12-24', '15:00 - 17:00', 'picked_up', 'paid', 33.50, 33.50, 'Vroeg afgehaald (testrij voor status afgehaald).', 0, '2026-11-01 13:00:00', '2026-11-01 13:00:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (13, 2, 'XO-26-001', 'Fam. Hermans', '0476 10 20 30', 'hermans@voorbeeld.test', '2026-12-24', '09:00 - 10:00', 'confirmed', 'deposit', 30.00, 80.00, 'Kalkoen graag opgebonden.', 0, '2026-11-05 09:00:00', '2026-11-05 09:00:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (14, 2, 'XO-26-002', 'Lambrechts Jan', '0489 40 50 60', '', '2026-12-24', '11:00 - 12:00', 'new', 'unpaid', 0.00, 40.35, '', 0, '2026-11-21 17:22:00', '2026-11-21 17:22:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (15, 2, 'XO-26-003', 'Fam. Smets', '0471 70 80 90', 'smets@voorbeeld.test', '2026-12-25', '10:00 - 11:00', 'confirmed', 'paid', 130.50, 130.50, '', 0, '2026-11-10 12:12:00', '2026-11-10 12:12:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (16, 2, 'XO-26-004', 'Pauwels Ine', '0497 12 12 12', '', '2026-12-31', '13:00 - 15:00', 'ready', 'deposit', 20.00, 47.88, '', 0, '2026-11-14 08:40:00', '2026-11-14 08:40:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (17, 2, 'XO-26-005', 'Michiels Bart', '0473 34 34 34', 'bart.michiels@voorbeeld.test', '2026-12-31', '11:00 - 12:00', 'confirmed', 'unpaid', 0.00, 63.40, 'Fonduevlees in aparte bakjes per soort.', 0, '2026-11-18 19:01:00', '2026-11-18 19:01:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (18, 2, 'XO-26-006', 'Fam. Jacobs', '0499 56 56 56', '', '2027-01-01', '10:00 - 11:00', 'new', 'unpaid', 0.00, 62.00, '', 0, '2026-11-25 16:16:00', '2026-11-25 16:16:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (19, 3, 'XO-26-001', 'Famille Dupont', '0470 11 11 11', 'dupont@exemple.test', '2026-12-24', '10:00 - 11:00', 'confirmed', 'paid', 39.10, 39.10, 'Inscription Joyeux Noel sur la buche.', 0, '2026-11-07 10:00:00', '2026-11-07 10:00:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (20, 3, 'XO-26-002', 'Martin Sophie', '0485 22 22 22', '', '2026-12-24', '11:00 - 12:00', 'new', 'unpaid', 0.00, 66.00, '', 0, '2026-11-23 14:44:00', '2026-11-23 14:44:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (21, 3, 'XO-26-003', 'Lefebvre Paul', '0494 33 33 33', 'paul.lefebvre@exemple.test', '2026-12-31', '09:00 - 10:00', 'confirmed', 'deposit', 15.00, 55.00, '', 0, '2026-11-16 09:30:00', '2026-11-16 09:30:00');
INSERT INTO orders (id, user_id, order_number, customer_name, customer_phone, customer_email, pickup_date, pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at) VALUES (22, 3, 'XO-26-004', 'Famille Leroy', '0478 44 44 44', '', '2027-01-01', '13:00 - 15:00', 'confirmed', 'unpaid', 0.00, 41.80, 'Fève en porcelaine si possible.', 0, '2026-11-25 11:11:00', '2026-11-25 11:11:00');

-- Bestelregels
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (1, 1, 1, 'Feestmenu 3 gangen (kreeft, hertenfilet, dessert)', 'pers.', 4.00, 58.00, 232.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (2, 1, 8, 'Ambachtelijke kerststronk praline (6 pers.)', 'stuk', 1.00, 29.00, 29.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (3, 2, 2, 'Kreeft Belle-Vue (halve kreeft)', 'stuk', 2.00, 24.50, 49.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (4, 2, 5, 'Huisgemaakte vissoep met rouille', 'liter', 4.00, 14.00, 56.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (5, 3, 3, 'Kalkoenrollade met kroketten en champagnesaus', 'pers.', 6.00, 22.00, 132.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (6, 3, 6, 'Kaas- en charcuterieschotel feestelijk', 'schotel', 2.00, 36.00, 72.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (7, 4, 1, 'Feestmenu 3 gangen (kreeft, hertenfilet, dessert)', 'pers.', 6.00, 58.00, 348.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (8, 4, 7, 'Aperitiefhapjes warm (12 stuks)', 'doos', 2.00, 19.50, 39.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (9, 5, 4, 'Hertenkalfsfilet met wildsaus en stoofpeertjes', 'pers.', 4.00, 31.50, 126.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (10, 5, 5, 'Huisgemaakte vissoep met rouille', 'liter', 2.00, 14.00, 28.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (11, 6, 1, 'Feestmenu 3 gangen (kreeft, hertenfilet, dessert)', 'pers.', 8.00, 58.00, 464.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (12, 6, 8, 'Ambachtelijke kerststronk praline (6 pers.)', 'stuk', 2.00, 29.00, 58.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (13, 7, 3, 'Kalkoenrollade met kroketten en champagnesaus', 'pers.', 2.00, 22.00, 44.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (14, 8, 2, 'Kreeft Belle-Vue (halve kreeft)', 'stuk', 3.00, 24.50, 73.50);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (15, 8, 4, 'Hertenkalfsfilet met wildsaus en stoofpeertjes', 'pers.', 5.00, 31.50, 157.50);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (16, 8, 8, 'Ambachtelijke kerststronk praline (6 pers.)', 'stuk', 1.00, 29.00, 29.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (17, 9, 6, 'Kaas- en charcuterieschotel feestelijk', 'schotel', 3.00, 36.00, 108.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (18, 9, 7, 'Aperitiefhapjes warm (12 stuks)', 'doos', 4.00, 19.50, 78.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (19, 10, 5, 'Huisgemaakte vissoep met rouille', 'liter', 3.00, 14.00, 42.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (20, 10, 3, 'Kalkoenrollade met kroketten en champagnesaus', 'pers.', 4.00, 22.00, 88.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (21, 11, 1, 'Feestmenu 3 gangen (kreeft, hertenfilet, dessert)', 'pers.', 4.00, 58.00, 232.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (22, 12, 7, 'Aperitiefhapjes warm (12 stuks)', 'doos', 1.00, 19.50, 19.50);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (23, 12, 5, 'Huisgemaakte vissoep met rouille', 'liter', 1.00, 14.00, 14.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (24, 13, 10, 'Gevulde kalkoen (ca. 5 kg)', 'stuk', 1.00, 64.00, 64.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (25, 13, 14, 'Pate van wild met veenbessen', 'kg', 0.50, 32.00, 16.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (26, 14, 11, 'Fondue vlees gemengd', 'kg', 1.50, 26.90, 40.35);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (27, 15, 12, 'Gourmetschotel 6 soorten', 'pers.', 6.00, 15.50, 93.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (28, 15, 13, 'Varkenshaasje in bladerdeeg', 'stuk', 2.00, 18.75, 37.50);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (29, 16, 15, 'Kalfsgebraad met jus', 'kg', 1.20, 39.90, 47.88);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (30, 17, 11, 'Fondue vlees gemengd', 'kg', 2.00, 26.90, 53.80);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (31, 17, 14, 'Pate van wild met veenbessen', 'kg', 0.30, 32.00, 9.60);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (32, 18, 12, 'Gourmetschotel 6 soorten', 'pers.', 4.00, 15.50, 62.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (33, 19, 16, 'Buche de Noel moka (6 pers.)', 'pièce', 1.00, 27.50, 27.50);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (34, 19, 18, 'Pain festif aux noix', 'pièce', 2.00, 5.80, 11.60);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (35, 20, 17, 'Buche glacée vanille-framboise (8 pers.)', 'pièce', 1.00, 34.00, 34.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (36, 20, 19, 'Assortiment mignardises (24 pièces)', 'boîte', 1.00, 32.00, 32.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (37, 21, 16, 'Buche de Noel moka (6 pers.)', 'pièce', 2.00, 27.50, 55.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (38, 22, 20, 'Galette des rois frangipane', 'pièce', 2.00, 18.00, 36.00);
INSERT INTO order_items (id, order_id, product_id, product_name, unit, quantity, unit_price, line_total) VALUES (39, 22, 18, 'Pain festif aux noix', 'pièce', 1.00, 5.80, 5.80);

-- Klanten (een per bestelling, id gelijk aan het bestelnummer-id) en koppeling
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (1, 1, 'Fam. Peeters', '0475 12 34 56', 'peeters@voorbeeld.test', 'Kerkstraat 12, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (2, 1, 'De Smet BV', '011 45 67 89', 'onthaal@desmet.voorbeeld.test', 'Dorpsplein 3, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (3, 1, 'Claesen An', '0498 76 54 32', '', 'Molenweg 45, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (4, 1, 'Janssens Marc', '0472 11 22 33', 'marc.janssens@voorbeeld.test', 'Stationsstraat 8, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (5, 1, 'Wouters Els', '0486 44 55 66', '', 'Markt 21, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (6, 1, 'Fam. Maes', '0495 98 76 54', 'maes@voorbeeld.test', 'Bosstraat 17, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (7, 1, 'Vermeulen Tom', '0479 00 11 22', '', 'Lindenlaan 5, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (8, 1, 'Goossens Lies', '0468 33 44 55', 'lies.goossens@voorbeeld.test', 'Schoolstraat 30, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (9, 1, 'Bakker & Zonen', '03 210 45 67', 'info@bakkerzonen.voorbeeld.test', 'Heuvelstraat 9, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (10, 1, 'Willems Sarah', '0493 22 11 00', '', 'Nieuwstraat 14, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (11, 1, 'Fam. Mertens', '0477 55 66 77', 'mertens@voorbeeld.test', 'Koningin Astridlaan 2, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (12, 1, 'Dubois Karel', '0484 77 88 99', '', 'Rue de la Gare 6, 2000 Antwerpen', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (13, 2, 'Fam. Hermans', '0476 10 20 30', 'hermans@voorbeeld.test', 'Kerkstraat 12', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (14, 2, 'Lambrechts Jan', '0489 40 50 60', '', 'Bosstraat 17', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (15, 2, 'Fam. Smets', '0471 70 80 90', 'smets@voorbeeld.test', 'Koningin Astridlaan 2', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (16, 2, 'Pauwels Ine', '0497 12 12 12', '', 'Stationsstraat 8', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (17, 2, 'Michiels Bart', '0473 34 34 34', 'bart.michiels@voorbeeld.test', 'Heuvelstraat 9', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (18, 2, 'Fam. Jacobs', '0499 56 56 56', '', 'Dorpsplein 3', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (19, 3, 'Famille Dupont', '0470 11 11 11', 'dupont@exemple.test', 'Lindenlaan 5', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (20, 3, 'Martin Sophie', '0485 22 22 22', '', 'Rue de la Gare 6', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (21, 3, 'Lefebvre Paul', '0494 33 33 33', 'paul.lefebvre@exemple.test', 'Markt 21', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (22, 3, 'Famille Leroy', '0478 44 44 44', '', 'Nieuwstraat 14', '', 0, '2026-11-01 10:00:00', '2026-11-01 10:00:00');
INSERT INTO customers (id, user_id, name, phone, email, address, notes, is_demo, created_at, updated_at) VALUES (23, 1, 'Van den Broeck Eva', '0481 90 80 70', 'eva.vandenbroeck@voorbeeld.test', 'Lindenlaan 11, 2000 Antwerpen', 'Vraagt altijd naar glutenvrije opties.', 0, '2026-11-05 09:00:00', '2026-11-05 09:00:00');
UPDATE orders SET customer_id = id;

-- Reviews
INSERT INTO reviews (id, user_id, reviewer_name, title, rating, comment, is_demo, created_at, updated_at, deleted_at) VALUES (1, 1, 'Sofie Peeters', 'Feestmenu tot in de puntjes verzorgd', 5, 'Alles stond op het afgesproken uur klaar en heel netjes verpakt.', 0, '2026-12-02 10:00:00', '2026-12-02 10:00:00', NULL);
INSERT INTO reviews (id, user_id, reviewer_name, title, rating, comment, is_demo, created_at, updated_at, deleted_at) VALUES (2, 1, 'Marc De Smet', 'Vlotte afhaling', 4, 'Geen wachttijd aan de toog ondanks de drukte.', 0, '2026-12-03 11:30:00', '2026-12-03 11:30:00', NULL);
INSERT INTO reviews (id, user_id, reviewer_name, title, rating, comment, is_demo, created_at, updated_at, deleted_at) VALUES (3, 1, 'Katrien Janssens', '', 3, 'Lekker gegeten, rond de middag even moeten wachten.', 0, '2026-12-05 12:15:00', '2026-12-05 12:15:00', NULL);

-- Menukaart
INSERT INTO menu_cards (user_id, title, subtitle, updated_at) VALUES (1, 'Feestmenu Kerst en Nieuwjaar', 'Bestel tijdig voor de feestdagen', '2026-11-10 09:00:00');
INSERT INTO menu_items (id, user_id, product_id, name, description, price, position, course, created_at) VALUES (1, 1, 5, 'Huisgemaakte vissoep met rouille', 'Met geroosterd brood', 14.00, 1, 'starter', '2026-11-10 09:00:00');
INSERT INTO menu_items (id, user_id, product_id, name, description, price, position, course, created_at) VALUES (2, 1, 4, 'Hertenkalfsfilet met wildsaus en stoofpeertjes', '', 31.50, 2, 'main', '2026-11-10 09:00:00');
INSERT INTO menu_items (id, user_id, product_id, name, description, price, position, course, created_at) VALUES (3, 1, 3, 'Kalkoenrollade met kroketten en champagnesaus', '', 22.00, 3, 'main', '2026-11-10 09:00:00');
INSERT INTO menu_items (id, user_id, product_id, name, description, price, position, course, created_at) VALUES (4, 1, 8, 'Ambachtelijke kerststronk praline (6 pers.)', 'Naar keuze met chocolade of koffie', 29.00, 4, 'dessert', '2026-11-10 09:00:00');

-- Nieuwsbrief en mailinglijst
INSERT INTO newsletters (id, user_id, subject, preheader, headline, body, cta_label, cta_url, created_at, updated_at) VALUES (1, 1, 'Ons feestmenu is er', 'Bestel nu voor 20 december', 'Feestelijk genieten', 'Beste klant, ons feestmenu staat klaar. Bestel tijdig om zeker te zijn van je afhaaldag.', 'Bekijk het menu', 'https://voorbeeld.test/menu', '2026-11-12 10:00:00', '2026-11-12 10:00:00');
INSERT INTO mailing_recipients (id, user_id, name, email, status, created_at) VALUES (1, 1, 'Fam. Peeters', 'peeters@voorbeeld.test', 'subscribed', '2026-11-12 10:00:00');
INSERT INTO mailing_recipients (id, user_id, name, email, status, created_at) VALUES (2, 1, 'Janssens Marc', 'marc.janssens@voorbeeld.test', 'subscribed', '2026-11-12 10:00:00');
INSERT INTO mailing_recipients (id, user_id, name, email, status, created_at) VALUES (3, 1, 'Fam. Maes', 'maes@voorbeeld.test', 'unsubscribed', '2026-11-12 10:00:00');

-- Inkooplijst
INSERT INTO shopping_list_items (id, user_id, product_name, quantity, unit_price, is_bought, created_at) VALUES (1, 1, 'Hertenkalfsfilet', 12, 18.50, 0, '2026-11-15 08:00:00');
INSERT INTO shopping_list_items (id, user_id, product_name, quantity, unit_price, is_bought, created_at) VALUES (2, 1, 'Verse kreeft', 8, 22.00, 1, '2026-11-15 08:05:00');
INSERT INTO shopping_list_items (id, user_id, product_name, quantity, unit_price, is_bought, created_at) VALUES (3, 1, 'Slagroom', 6, 3.20, 0, '2026-11-15 08:10:00');

