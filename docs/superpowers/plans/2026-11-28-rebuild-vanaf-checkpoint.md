# XOrder herbouw vanaf checkpoint: implementation plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Op branch `rebuild/vanaf-checkpoint` (vanaf `ae5895a`) de 8 cursistfeatures als echte appmodules inbouwen, klantenbeheer toevoegen, de navigatie opschonen en deployen naar https://assurio.be/xorder.

**Architecture:** Bestaande MVC: `public/index.php` (front controller + `.htaccess`) → `Router` → controller in `src/Controllers/` → repository in `src/Repositories/` → view in `views/app/`. Elke feature: eigen controller, repository (indien eigen tabellen), view, NL+FR teksten, tabellen in beide schema's, extern JS/CSS-bestand. Gedrag volgt de cursistoriginelen in tag `backup/main-voor-rebuild-2026-11-28` (lezen met `git show backup/main-voor-rebuild-2026-11-28:public/<naam>.php`).

**Tech Stack:** PHP 8 (strict_types), PDO (SQLite lokaal, MySQL op Combell), vanilla JS, geen Composer. Lokale MySQL (`root`, geen wachtwoord, 127.0.0.1) staat beschikbaar voor tests.

**Spec:** `docs/superpowers/specs/2026-11-28-rebuild-vanaf-checkpoint-design.md`

## Global Constraints

- Elk PHP-bestand begint met `declare(strict_types=1);`. Klassen `final`, namespace `App\...`, volgen de stijl van bestaande controllers en repositories.
- Elke query filtert op `user_id` van de ingelogde handelaar. Id's uit formulieren of querystring worden altijd tegen `user_id` gecontroleerd.
- Elke POST verifieert CSRF via `BaseController::verifyCsrf()`; elk formulier bevat `<?= $csrfField() ?>`. JSON-POST's sturen `_csrf` mee in de formulierdata.
- CSP `script-src 'self'`: geen inline scripts, geen `onclick`, geen importmap. Stijl mag inline (`style-src 'unsafe-inline'`), maar gebruik liever klassen in CSS-bestanden.
- Alle zichtbare tekst via `$t('sleutel')` met sleutels in `lang/nl.php` en `lang/fr.php` (zelfde sleutels in beide). Alles dat uit gebruikersdata komt via `$e(...)`.
- SQL moet identiek werken op SQLite en MySQL: geen `AUTOINCREMENT`/`PRAGMA`/`INSERT OR IGNORE`/`ON DUPLICATE KEY` buiten de twee schemabestanden; `LIMIT` met geïnterpoleerd `(int)`.
- Nieuwe tabellen staan in `database/schema.mysql.sql` én `database/schema.sqlite.sql` (`CREATE TABLE IF NOT EXISTS`), tabelnamen zonder cursistprefix.
- Geen namen van cursisten in menu, titels, URL's, tabellen of CSS-klassen. CSS-klassen krijgen het prefix van de functie (`insights-`, `menu-`, `newsletter-`, `reviews-`, `shopping-`, `customers-`).
- Alles wat een pagina extra nodig heeft aan CSS/JS wordt geladen via `$pageStyles` / `$pageScripts` (arrays van paden, zie Task 1), niet via eigen `<link>`/`<script>` in de view.
- Route-stijl zoals het checkpoint: clean paths onder `/app/...`, statische routes vóór `:param`-routes registreren.
- Commits klein per task, bericht `feat(<onderdeel>): ...`, eindigend op de attributieregel van de sessie. Nooit `git push` of force-push; `main` blijft onaangeroerd.

## Review Focus

- Niet-ingelogde GET/POST op elke nieuwe route redirect naar `/login` (geen data); POST zonder geldige `_csrf` wordt geweigerd (Task 1 harness, getest per task in `tests/smoke/`).
- Cross-tenant id's: `customer_id`, item-, review-, ontvanger- en menu-item-id van een andere handelaar mogen niets lezen, wijzigen of koppelen (repositorytests per task).
- Lege toestanden: nieuw account zonder bestellingen, klanten, producten of reviews geeft op elke pagina 200 zonder deling door nul of lege datumlijst (smoke met nieuw geregistreerd account, Task 17).
- Vijandige tekst: klantnaam/zoekterm met `<script>`, aanhalingstekens, `%`, `_`, 300 tekens, Unicode (`Zoë`, `Bœuf`) wordt veilig getoond en zoekt letterlijk (Task 3 en 4).
- Migratie op gevulde database: tweede run doet niets, geen dubbele klanten, bestellingen zonder e-mail/telefoon worden op naam gegroepeerd, bestaande data blijft intact (Task 2, beide drivers).

---

### Task 1: Testharnas, layout-hooks en baseline

**Files:**
- Create: `tests/bootstrap.php`, `tests/run.php`, `tests/smoke.php`, `tests/smoke/00_baseline.php`, `tests/with-mysql.sh`
- Modify: `views/layouts/base.php` (kop en voet van `<head>`/`<body>`)
- Modify: `README.md` (korte sectie "Tests")

**Interfaces:**
- Produces (`tests/bootstrap.php`): `test(string $name, callable $fn): void` (de callable krijgt `App\Core\Database $db`), `assertSame(mixed $expected, mixed $actual, string $msg = ''): void`, `assertTrue(bool $v, string $msg = ''): void`, `assertContains(string $needle, string $haystack, string $msg = ''): void`, `freshDb(string $driver): App\Core\Database` (SQLite: nieuw tijdelijk bestand; MySQL: database `xorder_test` leeggemaakt en opnieuw gemigreerd), `makeUser(App\Core\Database $db, string $email = 'a@test.local'): int` (rij in `users`, geeft id).
- Produces (`tests/smoke.php`): class `Http` met `get(string $path): array{status:int, body:string, headers:string}`, `post(string $path, array $fields, bool $withCsrf = true): array` (zelfde vorm), `login(string $email, string $password): void`, `logout(): void`; smoke-bestanden in `tests/smoke/*.php` krijgen `$http` (Http) en `$base` in scope en gebruiken `assertSame/assertTrue/assertContains`.
- Produces (layout): variabelen `$pageStyles` en `$pageScripts` (arrays van paden onder `public/`, standaard `[]`) die de layout met `$assetUrl()` als `<link rel="stylesheet">` in `<head>` en als `<script src defer>` na `app.js` rendert.

- [ ] **Step 1: Schrijf `tests/bootstrap.php` en `tests/run.php`**: `run.php` laadt `tests/bootstrap.php` en alle `tests/*Test.php`, draait elke geregistreerde test voor driver `sqlite` en, met argument `--mysql`, ook voor `mysql`; print per test OK/FAIL met boodschap, sluit af met totaal en exitcode 1 bij een fout. `freshDb` bouwt een `Config` in het geheugen (`new App\Core\Config([...])`), `Database`, voert `Migrator::ensureSchema()` uit.
- [ ] **Step 2: Schrijf `tests/ExampleTest.php`** met één test `migrator_creates_core_tables` die controleert dat `users`, `orders`, `order_items`, `products` bestaan (`SELECT COUNT(*)` werpt geen fout). Run: `php tests/run.php --mysql` → alle tests OK op beide drivers.
- [ ] **Step 3: Schrijf `tests/smoke.php`** (cURL met cookiejar; `login()` haalt `/login` op, leest `_csrf`, post e-mail+wachtwoord; `post()` haalt vóór de POST een CSRF-token van `/app` op tenzij `$withCsrf === false`; roept alle `tests/smoke/*.php` aan in volgorde; argument 1 = basis-URL, standaard `http://127.0.0.1:8787`). `00_baseline.php`: `/app` zonder login → status 302 met `Location` die `/login` bevat; na `login('traiteur@voorbeeld.test','xorder123')` geeft `/app/orders` status 200.
- [ ] **Step 4: Schrijf `tests/with-mysql.sh`**: rsynct de repo naar een tijdelijke map, schrijft daar `config/config.php` met driver `mysql` (database `xorder_test`, root, leeg wachtwoord), draait `php bin/seed.php`, start `php -S 127.0.0.1:8788 -t public` in de achtergrond, draait `php tests/smoke.php http://127.0.0.1:8788`, stopt de server (trap) en ruimt op. `chmod +x`.
- [ ] **Step 5: Layout-hooks.** In `views/layouts/base.php` na de `app.css`-link: `foreach (($pageStyles ?? []) as $css)` link met `$assetUrl('/assets/css/' . $css)`; na de `app.js`-script: `foreach (($pageScripts ?? []) as $js)` `<script src="..." defer>` met `/assets/js/` + naam. Controllers geven `'pageStyles' => ['insights.css']` enz. mee aan `view->render`.
- [ ] **Step 6: Baseline draaien.** `php bin/seed.php`; `php -S 127.0.0.1:8787 -t public` (achtergrond); `php tests/smoke.php` → OK; `bash tests/with-mysql.sh` → OK. Noteer afwijkingen van het checkpoint als die er zijn.
- [ ] **Step 7: Commit** `feat(tests): testharnas, smoke-tests en layout-hooks voor css/js per pagina`.

---

### Task 2: Schema, Migrator en klantenbackfill

**Files:**
- Modify: `database/schema.mysql.sql`, `database/schema.sqlite.sql` (tabel `customers`; kolom `customer_id` zit NIET in het schema van `orders`, wordt door de Migrator toegevoegd)
- Modify: `src/Core/Migrator.php`
- Test: `tests/MigratorTest.php`

**Interfaces:**
- Produces: `customers` (`id`, `user_id` FK cascade, `name` 160, `phone` 60, `email` 190, `address` 255, `notes` TEXT, `is_demo`, `created_at`, `updated_at`; index `(user_id, name)`; index `(user_id, email)`). `orders.customer_id` nullable met index en (MySQL) FK `ON DELETE SET NULL`.
- Produces: `Migrator::ensureSchema(): void` blijft de publieke ingang en is veilig bij herhaald/gelijktijdig aanroepen. Intern: `REQUIRED_TABLES` (array; latere tasks voegen hun tabellen toe), `ensureColumns()`, `backfillCustomers()`.

- [ ] **Step 1: Schrijf de falende tests** in `tests/MigratorTest.php`: (a) `migrator_adds_customer_id_to_existing_orders`: bouw eerst een database met het checkpoint-schema van `orders` zonder `customer_id` (SQL uit `git show ae5895a:database/schema.<driver>.sql` of handmatig `CREATE TABLE`), roep `ensureSchema()`, verwacht dat `SELECT customer_id FROM orders` werkt en `customers` bestaat; (b) `backfill_groups_orders_by_email_then_phone_then_name`: voor één gebruiker orders met (1) e-mail `a@x.be`, naam `Anna`; (2) e-mail `A@X.BE`, naam `Anna V.` (recenter); (3) geen e-mail, tel `0470 12 34 56`, naam `Piet`; (4) geen e-mail, tel `0470123456`, naam `Pieter` (recenter); (5) geen e-mail/tel, naam `Els`; (6) geen e-mail/tel, naam `els ` → verwacht precies 3 klanten (`a@x.be` met naam `Anna V.`, telefoon `0470123456` met naam `Pieter`, `Els`), elke order heeft `customer_id`; (c) `backfill_is_idempotent_and_per_tenant`: tweede `ensureSchema()` verandert het aantal klanten niet; dezelfde e-mail bij twee gebruikers geeft twee klanten; (d) `backfill_keeps_order_snapshot_fields`: `orders.customer_name` blijft ongewijzigd. Run: `php tests/run.php --mysql` → FAIL.
- [ ] **Step 2: Schemas.** Voeg `customers` toe aan beide schemabestanden (MySQL: InnoDB utf8mb4_unicode_ci zoals de rest; SQLite: `INTEGER PRIMARY KEY AUTOINCREMENT`). Geen `customer_id` in `orders` hier.
- [ ] **Step 3: Migrator herschrijven.** `ensureSchema()`: (1) als één van `REQUIRED_TABLES` ontbreekt (`tableExists` per tabel, MySQL via `information_schema`), voer het schemabestand uit (idempotent); (2) `ensureColumns()`: als `orders.customer_id` ontbreekt voeg toe (SQLite: `ALTER TABLE orders ADD COLUMN customer_id INTEGER NULL` + `CREATE INDEX IF NOT EXISTS idx_orders_customer ON orders (customer_id)`; MySQL: `ALTER TABLE orders ADD COLUMN customer_id INT UNSIGNED NULL DEFAULT NULL, ADD KEY idx_orders_customer (customer_id), ADD CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL`); kolom-bestaan via `information_schema.COLUMNS` resp. `PRAGMA table_info`; vang een "duplicate column" fout op zodat gelijktijdige verzoeken niet crashen; (3) `backfillCustomers()` alleen voor orders met `customer_id IS NULL`, in één transactie: groepeer per `user_id` op `LOWER(TRIM(customer_email))` indien niet leeg, anders op telefoon enkel-cijfers indien niet leeg, anders op `LOWER(TRIM(customer_name))`; klantvelden komen van de recentste order van de groep; zet `customer_id` op alle orders van de groep; bestaande klanten van dezelfde gebruiker met dezelfde sleutel worden hergebruikt (idempotent).
- [ ] **Step 4: Run** `php tests/run.php --mysql` → alle OK. Controleer ook dat de volledige app nog laadt: `php tests/smoke.php` → OK.
- [ ] **Step 5: Commit** `feat(customers): tabel customers, orders.customer_id en backfill in de migrator`.

---

### Task 3: Customer model en repository

**Files:**
- Create: `src/Models/Customer.php`, `src/Repositories/CustomerRepository.php`
- Modify: `src/Repositories/OrderRepository.php` (`createWithItems`/`updateWithItems` nemen `customer_id` uit `$data`; `Order` model en `fromArray` krijgen `?int $customerId` als laatste constructorparameter vóór `$items`... zie Interfaces)
- Modify: `src/Models/Order.php`
- Test: `tests/CustomerRepositoryTest.php`

**Interfaces:**
- Produces `Customer` (publieke eigenschappen `id`, `userId`, `name`, `phone`, `email`, `address`, `notes`, `isDemo`, `createdAt`, `updatedAt`; `static fromArray(array $row): self`).
- Produces `CustomerRepository::__construct(Database $db)` met:
  - `listForUser(int $userId, string $search = ''): array` → `array<int, array{customer: Customer, order_count: int, total_amount: float, last_order_date: ?string}>`, gesorteerd op naam, zoekt letterlijk (LIKE met `%`/`_`/`\` ge-escaped, `ESCAPE '\'`) in naam, e-mail en telefoon;
  - `search(int $userId, string $term, int $limit = 10): array<int, Customer>` (leeg of `< 1` teken → `[]`; term ingekort tot 100 tekens);
  - `findForUser(int $id, int $userId): ?Customer`;
  - `create(int $userId, array $data, bool $isDemo = false): int` (`$data`: `name`, `phone`, `email`, `address`, `notes`; trimt; velden ingekort tot kolomlengtes);
  - `update(int $id, int $userId, array $data): bool`;
  - `delete(int $id, int $userId): void` (orders behouden hun momentopname; `customer_id` wordt NULL, ook in SQLite waar FK-actie via migrator-ALTER niet bestaat: voer expliciet `UPDATE orders SET customer_id = NULL WHERE customer_id = ? AND user_id = ?` uit vóór de delete);
  - `ordersFor(int $customerId, int $userId): array<int, Order>` (via `OrderRepository`-hydratatie: voeg daar `listForCustomer(int $userId, int $customerId): array` toe);
  - `validateForUser(?int $customerId, int $userId): ?int` (geeft het id terug als de klant bij de gebruiker hoort, anders `null`).
- Produces `OrderRepository`: `$data['customer_id']` (int|null) wordt opgeslagen na `validateForUser`-controle in de controller; `listForCustomer(int $userId, int $customerId): array<int, Order>`.

- [ ] **Step 1: Schrijf falende tests** (beide drivers): `search_is_literal_for_wildcards` (klanten `100% Vers`, `Piet_X`, `Piet Y`: zoek `%` geeft alleen de eerste, `_` alleen de tweede), `search_scoped_to_tenant`, `search_returns_empty_for_blank_and_limits_to_10`, `create_trims_and_truncates_300_char_name_to_160`, `unicode_names_roundtrip` (`Zoë Bœuf`), `html_in_name_is_stored_verbatim` (escapen is taak van de view), `update_and_delete_are_tenant_scoped` (andere gebruiker kan niet wijzigen/verwijderen), `delete_keeps_orders_and_nulls_customer_id`, `validate_for_user_rejects_foreign_customer`, `list_for_user_aggregates_orders` (aantal, som `total_amount` zonder geannuleerde, laatste datum). Run → FAIL.
- [ ] **Step 2: Implementeer** `Customer`, `CustomerRepository` en de `OrderRepository`/`Order`-aanpassingen met de signaturen hierboven (`Order` krijgt publieke `?int $customerId`, gevuld uit `$row['customer_id'] ?? null` in `Order::fromArray`; in de constructor als laatste, optionele parameter `?int $customerId = null` (na `array $items = []`) zodat bestaande aanroepen blijven werken).
- [ ] **Step 3: Run** `php tests/run.php --mysql` → alles OK; `php tests/smoke.php` → OK (orders-pagina's werken nog).
- [ ] **Step 4: Commit** `feat(customers): Customer-model en repository met letterlijke zoekfunctie`.

---

### Task 4: Klanten-CRUD (pagina's)

**Files:**
- Create: `src/Controllers/CustomerController.php`, `views/app/customers.php`, `views/app/customer-form.php`, `views/app/customer-show.php`, `public/assets/css/customers.css`
- Modify: `public/index.php` (instantiëren + routes), `lang/nl.php`, `lang/fr.php`
- Test: `tests/smoke/10_customers.php`

**Interfaces:**
- Consumes: `CustomerRepository` (Task 3), `BaseController::requireUser()/verifyCsrf()`, `Router`.
- Produces `CustomerController::__construct(App $app, AuthService $auth, CustomerRepository $customers, OrderRepository $orders)` met `index(Request): Response`, `create(Request)`, `store(Request)`, `show(Request, array $params)`, `edit(Request, array $params)`, `update(Request, array $params)`, `delete(Request, array $params)`, `search(Request): Response` (JSON `{"customers":[{"id","name","phone","email"}]}`), `quick(Request): Response` (JSON `{"ok":true,"customer":{...}}` of `{"ok":false,"error":"..."}` met status 422/403).
- Produces routes (registratievolgorde!): `GET /app/customers`, `GET /app/customers/new`, `GET /app/customers/search`, `POST /app/customers/quick`, `POST /app/customers`, `GET /app/customers/:id`, `GET /app/customers/:id/edit`, `POST /app/customers/:id`, `POST /app/customers/:id/delete`. Sleutels `customers.*` in beide taalbestanden (titel, kolommen, formulier, lege toestand, foutmeldingen, bevestiging verwijderen).

- [ ] **Step 1: Schrijf smoke-test `10_customers.php`**: uitgelogd `GET /app/customers` → 302 `/login`, `POST /app/customers` zonder `_csrf` → geweigerd (redirect met flash, geen klant aangemaakt); ingelogd als traiteur: lijst 200 met tekst uit `customers.title`; aanmaken van klant `<script>x</script> %_` → detailpagina bevat `&lt;script&gt;` en niet `<script>x`; `GET /app/customers/search?q=%25` → JSON met enkel die klant; `POST /app/customers/quick` zonder naam → status 422 `ok:false`; id van de slager-gebruiker (`login` als slager, klant aanmaken, id onthouden, terug als traiteur) → `GET /app/customers/<id>` en `/edit` redirecten met "niet gevonden", `POST .../delete` verwijdert niets; verwijderen van eigen klant met orders laat de orders bestaan. Run → FAIL.
- [ ] **Step 2: Implementeer controller, routes, views, taalsleutels, CSS.** Lijst: zoekformulier (GET `q`), tabel met naam, telefoon, e-mail, aantal bestellingen, totaal, laatste bestelling, knoppen Bewerken/Verwijderen (`data-confirm`), lege toestand. Detail: gegevens + tabel bestelgeschiedenis (nummer, afhaaldatum, status-badge, bedrag) met link naar `/app/orders/:id/edit` en knop "Nieuwe bestelling" naar `/app/orders/new?customer_id=<id>`. Formulier: naam verplicht (max 160), e-mail gevalideerd met `filter_var` indien ingevuld, telefoon, adres, notities. `quick()` en `search()` retourneren JSON via `Response::json`; `search` met `Cache-Control: no-store`.
- [ ] **Step 3: Run** smoke op SQLite én `bash tests/with-mysql.sh` → OK. Controleer in de browser (`/app/customers`, NL en `?lang=fr`) dat de pagina's er netjes uitzien.
- [ ] **Step 4: Commit** `feat(customers): klantenlijst, detail en CRUD`.

---

### Task 5: Klant kiezen in het bestelscherm (async zoeken + modal)

**Files:**
- Modify: `views/app/order-form.php`, `src/Controllers/OrderController.php` (`create`, `edit`, `extractOrderPayload`, `store`, `update`), `lang/nl.php`, `lang/fr.php`, `public/assets/css/customers.css`
- Create: `public/assets/js/customer-picker.js`
- Test: `tests/smoke/20_order_customer.php`

**Interfaces:**
- Consumes: `GET /app/customers/search?q=`, `POST /app/customers/quick` (Task 4), `CustomerRepository::validateForUser` (Task 3), layout `$pageScripts`/`$pageStyles` (Task 1).
- Produces: verborgen veld `customer_id` in het bestelformulier; `OrderController::extractOrderPayload()` levert `customer_id` (int|null, alleen indien `validateForUser` slaagt; bij een geldige klant en leeg naamveld wordt naam/telefoon/e-mail uit de klant overgenomen). `GET /app/orders/new?customer_id=<id>` vult de klant voor (enkel als hij van de gebruiker is). Edit-formulier toont de gekoppelde klant als gekozen chip.

- [ ] **Step 1: Smoke-test `20_order_customer.php`**: klant aanmaken, `POST /app/orders` met `customer_id` en volledige itemdata → bestelling bestaat met die `customer_id` (zichtbaar op klantdetail); met `customer_id` van een andere handelaar → bestelling wordt toch opgeslagen (handmatige naam) maar zónder koppeling; `GET /app/orders/new?customer_id=<vreemd id>` toont geen vreemde naam; bestelformulier-HTML bevat `data-customer-picker`, `<dialog` en `customer-picker.js` en geen `<script>` zonder `src`. Run → FAIL.
- [ ] **Step 2: Backend.** Pas de controller aan zoals bij Interfaces beschreven; `Order`-edit geeft `selectedCustomer` aan de view.
- [ ] **Step 3: View + JS.** In `order-form.php` boven de klantvelden een blok `data-customer-picker` (met `data-search-url`, `data-quick-url`); de `<dialog>` staat BUITEN het hoofdformulier (geen geneste formulieren) en heeft een eigen `<?= $csrfField() ?>`: zoekveld "Klant zoeken" (debounce 250 ms, `fetch` GET, resultatenlijst met naam/telefoon/e-mail, toetsenbord: pijltjes + Enter + Escape, "geen resultaten" melding), knop "+ Nieuwe klant" opent `<dialog>` met formulier (naam*, telefoon, e-mail, adres) dat via `fetch` POST (`FormData` incl. `_csrf`) naar `quick` gaat; bij `ok:true` sluit de modal, wordt de klant gekozen; bij fout toont de modal de foutmelding. Kiezen vult `customer_name`, `customer_phone`, `customer_email` en `customer_id`; een "Wissen"-knop haalt de koppeling weg (velden blijven bewerkbaar). Zonder JS blijft handmatig invullen mogelijk. Resultaten worden met `textContent` opgebouwd (nooit `innerHTML` met data). Laad via `'pageScripts' => ['customer-picker.js']`, `'pageStyles' => ['customers.css']`.
- [ ] **Step 4: Run** smoke op SQLite en MySQL; handmatig in de browser: zoeken, nieuw aanmaken via modal, opslaan, bestelling bewerken met bestaande klant, console zonder CSP-fouten (Chrome-tools of handmatig).
- [ ] **Step 5: Commit** `feat(customers): klant zoeken en aanmaken vanuit het bestelscherm`.

---

### Task 6: Bestelcontrole (was: Jeroen)

**Files:**
- Create: `src/Services/OrderHealthService.php`, `src/Controllers/OrderCheckController.php`, `views/app/order-check.php`, `public/assets/css/order-check.css`
- Modify: `public/index.php`, `lang/nl.php`, `lang/fr.php`
- Test: `tests/OrderHealthServiceTest.php`, `tests/smoke/30_order_check.php`

**Interfaces:**
- Produces `OrderHealthService::evaluate(array $orders, \DateTimeImmutable $now): array` → `array{results: array<int, array{order: Order, status: 'healthy'|'warning'|'problem', messages: array<int, string>}>, counts: array{healthy:int, warning:int, problem:int}, percentage: int}`; `messages` zijn vertaalsleutels (`order_check.msg.*`), geen vaste tekst. Verwerkt alleen orders met status niet `cancelled`/`picked_up`. Regels zoals `public/jeroen.php`: lege klantnaam, geen telefoon én geen e-mail, ongeldig e-mail (warning), ongeldige/lege afhaaldatum, leeg tijdslot, geen items, item met hoeveelheid ≤ 0, afhaaldag verstreken, tijdslot van vandaag verstreken (regex op `HH:MM - HH:MM`), mogelijke dubbele bestelling (zelfde telefoon-cijfers of e-mail, zelfde datum en tijdslot) als warning.
- Produces `OrderCheckController::index(Request): Response`, route `GET /app/order-check`.

- [ ] **Step 1: Schrijf falende unit-tests** met handgemaakte `Order`-objecten: één test per regel hierboven met de verwachte sleutel en status, plus `no_orders_gives_zero_percentage` (geen deling door nul, `percentage` = 100 of 0 conform origineel: lees `jeroen.php` sectie 5) en `cancelled_and_picked_up_are_ignored`. Run → FAIL.
- [ ] **Step 2: Implementeer service, controller, route, view** (samenvattingskaarten, filter op status via `?status=`, lijst met badges en meldingen, link naar bestelling bewerken), taalsleutels NL+FR, CSS uit `public/jeroen.php` opgeschoond.
- [ ] **Step 3: Smoke `30_order_check.php`**: uitgelogd → `/login`; ingelogd → 200 met `order_check.title`; nieuw geregistreerd account zonder bestellingen → 200.
- [ ] **Step 4: Run** unit (beide drivers) + smoke (SQLite + MySQL) → OK. **Step 5: Commit** `feat(order-check): bestelcontrole`.

---

### Task 7: Dagplanning (was: Robin)

**Files:**
- Create: `src/Controllers/DayPlanController.php`, `views/app/day-plan.php`
- Create: `public/assets/css/day-plan.css`
- Modify: `public/index.php`, `src/Repositories/OrderRepository.php` (`countsByPickupDate(int $userId): array<string, int>`), `lang/nl.php`, `lang/fr.php`
- Test: `tests/OrderRepositoryTest.php` (`counts_by_pickup_date`), `tests/smoke/40_day_plan.php`

**Interfaces:**
- Produces `OrderRepository::countsByPickupDate(int $userId): array<string,int>`; `DayPlanController::index(Request)`, route `GET /app/day-plan?date=YYYY-MM-DD`.

- [ ] **Step 1: Test** `counts_by_pickup_date` (twee gebruikers, tel enkel eigen, ook geannuleerde mee zoals origineel) en smoke: ingelogd → 200; `?date=` met onzin (`abc`, `2026-13-45`) valt terug op vandaag/eerste beschikbare dag zonder fout; nieuw account zonder datums/bestellingen → 200. Run → FAIL.
- [ ] **Step 2: Implementeer** volgens `public/robin.php`: beschikbare dagen = orderdagen ∪ `user->pickupDates`, geselecteerde dag (vandaag, anders eerste), per tijdslot gegroepeerd (eerst de ingestelde slots, dan onbekende, dan "zonder tijdslot"), dagtotalen (aantal, omzet, openstaand saldo), vorige/volgende (disabled i.p.v. verborgen), dropdown met `data-autosubmit`, afdrukken met `data-print`, status- en betaalbadges via bestaande `status.*`/`payment.*` sleutels, datumnotatie via I18n-vriendelijke dag-/maandnamen in beide talen (sleutels `date.day.0..6`, `date.month.1..12`).
- [ ] **Step 3: Run** tests + smoke (SQLite + MySQL). **Step 4: Commit** `feat(day-plan): dagplanning per tijdslot`.

---

### Task 8: Inzichten (was: Lily)

**Files:**
- Create: `src/Repositories/InsightsRepository.php`, `src/Controllers/InsightsController.php`, `views/app/insights.php`, `views/app/insights-results.php` (fragment), `public/assets/css/insights.css`, `public/assets/js/insights.js`
- Modify: `public/index.php`, `lang/*.php`
- Test: `tests/InsightsRepositoryTest.php`, `tests/smoke/50_insights.php`

**Interfaces:**
- Produces `InsightsRepository::__construct(Database $db)` met `years(int $userId): array<int,string>`, `summary(int $userId, ?string $year): array` (zelfde sleutels als `$summary` in `lily.php`: total_orders, active_orders, cancelled_orders, revenue, open_balance, paid_orders), `topDishes(...)`, `topCustomers(...)` (nu gegroepeerd op `customer_id` indien gezet, anders op de momentopname-naam), `customerStats(...)`, `peakDays(...)`, `peakSlots(...)`, `unsoldProducts(...)`. Elke methode `(int $userId, ?string $year)`. Jaar-filter via `SUBSTR(o.pickup_date, 1, 4) = ?`.
- Produces `InsightsController::index(Request)`, route `GET /app/insights?year=&growth=`; met `?partial=1` alleen het fragment `insights-results` (voor AJAX). Groeipercentage: standaard 10, ongeldig → 10 met melding, ≤ 1 → 2 met melding, ≥ 100 → 99 met melding, anders afgerond binnen 2..99 (zoals `lily.php`); prognose volgens de berekening in het origineel.

- [ ] **Step 1: Tests**: `summary_excludes_cancelled_from_revenue`, `year_filter_limits_rows`, `top_customers_group_by_customer_id`, `empty_tenant_returns_zeroes_without_errors` (beide drivers); smoke: `/app/insights` 200, `?growth=abc`, `?growth=1`, `?growth=100`, `?growth=-5`, `?year=1999` → 200 met passende melding resp. geen fout, `?partial=1` bevat geen `<html`. Run → FAIL.
- [ ] **Step 2: Implementeer** met SQL uit `public/lily.php` (controleer elke query op MySQL-compatibiliteit, `ONLY_FULL_GROUP_BY`: alle niet-geaggregeerde kolommen in `GROUP BY` of aggregaat). `insights.js`: filter-/groeiformulier verstuurt via `fetch` naar `?partial=1` en vervangt de container (`innerHTML` van server-HTML is toegestaan: die is al ge-escaped), met fallback op normale form-submit.
- [ ] **Step 3: Run** tests + smoke (SQLite + MySQL) + browsercheck dat AJAX-verversing werkt. **Step 4: Commit** `feat(insights): inzichtenpagina met omzet, topgerechten en prognose`.

---

### Task 9: Menukaart (was: Wesley1)

**Files:**
- Create: `src/Repositories/MenuRepository.php`, `src/Controllers/MenuController.php`, `views/app/menu.php`, `public/assets/css/menu.css`
- Modify: `database/schema.*.sql` (`menu_cards`, `menu_items`), `src/Core/Migrator.php` (`REQUIRED_TABLES`), `public/index.php`, `lang/*.php`
- Test: `tests/MenuRepositoryTest.php`, `tests/smoke/60_menu.php`

**Interfaces:**
- Produces tabellen `menu_cards` (`user_id` uniek, `title`, `subtitle`, `updated_at`) en `menu_items` (`id`, `user_id`, `product_id` NULL FK set null, `name`, `description`, `price` DECIMAL(10,2), `position` INT, `course` ENUM-achtig VARCHAR(16): `starter|main|dessert`, `created_at`).
- Produces `MenuRepository`: `card(int $userId): array{title:string,subtitle:string}` (standaardtitel uit i18n als er nog geen rij is), `saveCard(int $userId, string $title, string $subtitle): void`, `items(int $userId): array` (gesorteerd op gang `starter,main,dessert` dan `position`), `addFromProduct(int $userId, int $productId): bool` (alleen eigen actief product; geen dubbele product_id), `addCustom(int $userId, array $data): int`, `updateItem(int $id, int $userId, array $data): bool`, `deleteItem(int $id, int $userId): void`, `move(int $id, int $userId, string $direction): void` (`up|down`, binnen dezelfde gang, wisselt `position` met de buur), `courseForCategory(string $category): string` (zelfde woordenlijsten als `gangVoorCategorie` in het origineel). Prijs-validatie: komma of punt, 0..99999, afgerond op 2 decimalen.
- Produces `MenuController::index(Request)` (`GET /app/menu`) en `MenuController::action(Request)` (`POST /app/menu`, veld `action` ∈ `settings|take_over|add_product|add_custom|update|move_up|move_down|delete`).

- [ ] **Step 1: Tests** (beide drivers): `course_for_category_matches_original_words`, `add_from_product_rejects_foreign_or_inactive_product`, `no_duplicate_product_on_card`, `move_swaps_only_within_course_and_tenant`, `price_parsing_accepts_comma_and_rejects_negative`, `item_ops_are_tenant_scoped`; smoke: uitgelogd → login; `GET /app/menu` 200 voor nieuw account (lege toestand); POST zonder CSRF geweigerd; item toevoegen/verplaatsen/verwijderen via POST's; pagina bevat voor-/hoofd-/nagerechten in NL en FR. Run → FAIL.
- [ ] **Step 2: Implementeer** zoals `public/wesley1.php` (gedrag, afdrukmodus met print-CSS in `menu.css`, `data-print`-knop). Alle SQL zonder SQLite-specifieke syntax; geen migratiecode in de controller.
- [ ] **Step 3: Run** tests + smoke (SQLite + MySQL). **Step 4: Commit** `feat(menu): feestmenukaart uit het assortiment`.

---

### Task 10: Reviews (was: Wesley2)

**Files:**
- Create: `src/Repositories/ReviewRepository.php`, `src/Controllers/ReviewController.php`, `views/app/reviews.php`, `public/assets/css/reviews.css`
- Modify: `database/schema.*.sql` (`reviews`), `src/Core/Migrator.php`, `public/index.php`, `lang/*.php`
- Test: `tests/ReviewRepositoryTest.php`, `tests/smoke/70_reviews.php`

**Interfaces:**
- Produces tabel `reviews` (`id`, `user_id`, `reviewer_name` 120, `title` 160, `rating` TINYINT/INTEGER 1..5, `comment` TEXT, `is_demo`, `created_at`, `updated_at`, `deleted_at` NULL; indexen zoals de oude `wesley2_reviews`). Optioneel `customer_id` NIET toevoegen (niet in scope).
- Produces `ReviewRepository`: `list(int $userId, array $filters): array` (filters: `rating` 1..5, `search`, sortering zoals origineel), `stats(int $userId): array{count:int, average:float, distribution: array<int,int>}`, `create(int $userId, array $data): int`, `update(int $id, int $userId, array $data): bool`, `softDelete(int $id, int $userId): void`, `seedDemo(int $userId, string $locale, bool $onlyIfNeverSeeded): int` (6 Belgische demo-reviews uit `wesley2_seed_dummy_reviews`, NL en FR). Validatie: rating 1..5 verplicht, naam verplicht, commentaar max 2000 tekens.
- Produces `ReviewController::index` (`GET /app/reviews`) en `::action` (`POST /app/reviews`, `action` ∈ `create|update|delete|seed_demo`).

- [ ] **Step 1: Tests**: `rating_outside_1_to_5_rejected`, `soft_delete_hides_from_list_and_stats`, `stats_on_empty_is_zero_without_error`, `ops_are_tenant_scoped`, `demo_seed_only_once_when_flagged`, `html_in_comment_stored_verbatim`; smoke zoals Task 9 (nieuw account → 200, CSRF, tenantgrens). Run → FAIL.
- [ ] **Step 2: Implementeer** volgens `public/wesley2.php` (sterren, filterformulier, bewerken via `?edit=<id>`, bevestiging verwijderen). Geen eigen i18n-array: alle tekst via lang-bestanden.
- [ ] **Step 3: Run** tests + smoke (SQLite + MySQL). **Step 4: Commit** `feat(reviews): klantreviews met sterren`.

---

### Task 11: Nieuwsbrief (was: Joachim)

**Files:**
- Create: `src/Repositories/NewsletterRepository.php`, `src/Controllers/NewsletterController.php`, `views/app/newsletter.php`, `public/assets/css/newsletter.css`, `public/assets/js/newsletter.js` (live preview indien het origineel dat heeft)
- Modify: `database/schema.*.sql` (`newsletters`, `mailing_recipients`), `src/Core/Migrator.php`, `public/index.php`, `lang/*.php`
- Test: `tests/NewsletterRepositoryTest.php`, `tests/smoke/80_newsletter.php`

**Interfaces:**
- Produces tabellen `newsletters` (`id`, `user_id`, `subject`, `preheader`, `headline`, `body`, `cta_label`, `cta_url`, `created_at`, `updated_at`; één rij per gebruiker is voldoende, volg het origineel) en `mailing_recipients` (`id`, `user_id`, `name`, `email`, `status` `subscribed|unsubscribed`, `created_at`; unieke `(user_id, email)`).
- Produces `NewsletterRepository`: `draft(int $userId): ?array`, `saveDraft(int $userId, array $data): void`, `deleteDraft(int $userId): void`, `recipients(int $userId): array`, `addRecipient(int $userId, string $name, string $email): int|false` (geeft `false` bij duplicaat of ongeldig e-mail), `updateRecipient(int $id, int $userId, string $name, string $email): bool`, `toggleRecipient(int $id, int $userId): bool`, `deleteRecipient(int $id, int $userId): void`, `importCustomers(int $userId): int` (nieuw t.o.v. origineel: klanten met e-mail als ontvanger toevoegen, duplicaten overslaan; knop op de ontvangerstab).
- Produces `NewsletterController::index` (`GET /app/newsletter?view=editor|recipients`) en `::action` (`POST /app/newsletter`, `action` ∈ `save|delete|add_recipient|update_recipient|toggle_recipient|delete_recipient|import_customers`). `cta_url` moet `http(s)://` zijn, anders opslaan geweigerd. Er wordt niets verzonden (zoals origineel); de "verzend"-knop uit het origineel: lees `joachim.php` en neem exact dat gedrag over (zonder echte mail).

- [ ] **Step 1: Tests**: `duplicate_email_rejected_case_insensitive`, `invalid_email_rejected`, `cta_url_must_be_http`, `recipient_ops_tenant_scoped`, `import_customers_skips_existing_and_blank_email`; smoke zoals eerder + tabswitch `?view=recipients`. Run → FAIL.
- [ ] **Step 2: Implementeer** volgens `public/joachim.php` met teksten uit de `$joachimMessages`-array verplaatst naar `lang/nl.php`/`lang/fr.php` (let op: de locale komt uit `$app->i18n`, niet uit eigen detectie).
- [ ] **Step 3: Run** tests + smoke (SQLite + MySQL). **Step 4: Commit** `feat(newsletter): nieuwsbriefeditor en mailinglijst`.

---

### Task 12: Inkooplijst (was: Timothy)

**Files:**
- Create: `src/Repositories/ShoppingListRepository.php`, `src/Controllers/ShoppingListController.php`, `views/app/shopping-list.php`, `public/assets/css/shopping-list.css`, `public/assets/js/shopping-list.js`
- Modify: `database/schema.*.sql` (`shopping_list_items`), `src/Core/Migrator.php`, `public/index.php`, `lang/*.php`
- Test: `tests/ShoppingListRepositoryTest.php`, `tests/smoke/90_shopping_list.php`

**Interfaces:**
- Produces tabel `shopping_list_items` (`id`, `user_id`, `product_name` 160, `quantity` DECIMAL(10,2), `unit_price` DECIMAL(10,2), `is_bought` TINYINT, `created_at`).
- Produces `ShoppingListRepository`: `items(int $userId): array`, `add(int $userId, string $name, float $qty, float $price): int` (qty > 0, naam verplicht), `setQuantity(int $id, int $userId, float $qty): bool`, `toggleBought(int $id, int $userId): bool`, `delete(int $id, int $userId): void`, `clear(int $userId): void`, `addFromOrder(int $userId, int $orderId): int` (kopieert de items van een eigen eerdere bestelling; geeft aantal toegevoegde regels; vreemde bestelling → 0), `totals(int $userId): array{open:float, bought:float, count:int}`.
- Produces `ShoppingListController::index` (`GET /app/shopping-list`; toont lijst, totalen, recente eigen bestellingen met knop "opnieuw bestellen", seizoensvoorstellen en promoties) en `::action` (`POST /app/shopping-list`, `action` ∈ `add|reorder|set_quantity|toggle|delete|clear|add_seasonal`). Seizoensvoorstellen: vaste lijst per seizoen (winter/lente/zomer/herfst) uit het origineel, vertaald via `lang`; de maandkalender uit het origineel mag vervallen indien hij enkel hardcoded demo-data toonde (noteer de keuze in de commit). Promo's/hardcoded klanten verdwijnen.

- [ ] **Step 1: Tests**: `quantity_must_be_positive`, `add_from_order_copies_items_and_rejects_foreign_order`, `toggle_and_delete_tenant_scoped`, `totals_split_open_and_bought`, `clear_only_own_items`; smoke (nieuw account → 200, `reorder` met bestaand order-id uit de seed, CSRF, tenantgrens). Run → FAIL.
- [ ] **Step 2: Implementeer** (`shopping-list.js` enkel indien AJAX in het origineel nodig is, anders weglaten). **Step 3: Run** tests + smoke (SQLite + MySQL). **Step 4: Commit** `feat(shopping-list): inkooplijst op echte bestellingen`.

---

### Task 13: Kaasplank (was: Maarten)

**Files:**
- Create: `src/Controllers/CheeseBoardController.php`, `views/app/cheese-board.php`, `public/assets/js/cheese-board.js`, `public/assets/css/cheese-board.css`, `public/assets/vendor/three/three.module.js`, `public/assets/vendor/three/OrbitControls.js`
- Modify: `public/index.php`, `lang/*.php`
- Test: `tests/smoke/95_cheese_board.php`

**Interfaces:**
- Produces `CheeseBoardController::index(Request)`, route `GET /app/cheese-board` (ingelogd). Pagina rendert in de normale layout (header/menu blijven zichtbaar); het canvas vult de ruimte onder de header.

- [ ] **Step 1: Smoke**: uitgelogd → `/login`; ingelogd → 200, bevat `cheese-board.js`, bevat geen `importmap` en geen `cdn.jsdelivr`; `GET /assets/vendor/three/three.module.js` → 200. Run → FAIL.
- [ ] **Step 2: Vendor Three.js.** Download `three@0.170.0` `build/three.module.js` en `examples/jsm/controls/OrbitControls.js` (van de CDN die het origineel gebruikt, via `curl`) naar `public/assets/vendor/three/`; pas in `OrbitControls.js` de import `from 'three'` aan naar `from './three.module.js'`. Controleer via `grep` of er andere addon-imports in het origineel zijn (`git show backup/main-voor-rebuild-2026-11-28:public/maarten.php | grep -n "three/addons"`) en vendor die ook.
- [ ] **Step 3: Verplaats de inline module-script** uit `public/maarten.php` naar `public/assets/js/cheese-board.js` met `import * as THREE from '../vendor/three/three.module.js'` en `import { OrbitControls } from '../vendor/three/OrbitControls.js'`; CSS naar `cheese-board.css` met klassenprefix `cheese-` en variabelen binnen een scope-klasse (niet op `:root`/`body`, om de rest van de app niet te raken); HUD-teksten via `$t('cheese.*')`. Laad het script als `type="module"` (de layout-hook rendert `<script src defer>`; breid de hook uit zodat paden die eindigen op `.mjs` of een `['src'=>..., 'module'=>true]`-array `type="module"` krijgen, of voeg de module-tag in de view toe met `src` zonder inline code).
- [ ] **Step 4: Run** smoke en controleer in de browser dat de 3D-scène rendert en de console geen CSP-fouten toont (draait ook zonder internet). **Step 5: Commit** `feat(cheese-board): 3D-kaasplank zonder externe CDN`.

---

### Task 14: Navigatie

**Files:**
- Modify: `views/layouts/base.php`, `public/assets/css/app.css` (of `nav.css` via vaste link in layout), `lang/nl.php`, `lang/fr.php`
- Test: `tests/smoke/97_navigation.php`

**Interfaces:**
- Consumes: alle routes uit Task 4 en 6 t/m 13.
- Produces: ingelogde hoofdbalk Dashboard, Bestellingen, Klanten, Keukenlijst, Assortiment, Instellingen en een CSS-only `<details class="nav-more">` "Meer" (sleutel `nav.more`) met links: Dagplanning (`nav.day_plan`), Bestelcontrole (`nav.order_check`), Inzichten (`nav.insights`), Menukaart (`nav.menu`), Reviews (`nav.reviews`), Nieuwsbrief (`nav.newsletter`), Inkooplijst (`nav.shopping_list`), Kaasplank (`nav.cheese_board`). `is-active` volgens `$currentPath`; "Meer" is `open` en gemarkeerd als een van de subpagina's actief is. Mobiel: klapt onder de balk open, volledige breedte. Uitgelogde balk blijft ongewijzigd. De "Features"-link blijft enkel bij `featureNames !== []`.

- [ ] **Step 1: Smoke**: ingelogde `/app` bevat voor elke route een link; HTML bevat geen van de cursistnamen (`Jeroen`, `Robin`, `Lily`, `Timothy`, `Wesley`, `Joachim`, `Maarten`, case-insensitief) in de header (`<header`…`</header>`); elke gelinkte URL geeft 200. Run → FAIL.
- [ ] **Step 2: Implementeer** met `<details>`/`<summary>`; sluit bij klik buiten het menu is niet vereist (geen JS). Test op 1280 en 390 px breed in de browser.
- [ ] **Step 3: Run** smoke + visuele controle. **Step 4: Commit** `feat(nav): navigatie op functienaam met Meer-menu`.

---

### Task 15: Export, demodata en seed

**Files:**
- Modify: `src/Services/XlsxExporter.php` (`generate(User $user, array $orders, array $kitchenRows, array $customers = []): string`, extra tabblad), `src/Controllers/ExportController.php`, `src/Services/DemoSeederService.php`, `database/seed.sql`, `bin/seed.php` (telling uitbreiden), `lang/*.php` (`xlsx.sheet_customers`, kolomkoppen)
- Test: `tests/ExporterTest.php`, `tests/smoke/98_export.php`

**Interfaces:**
- Consumes: `CustomerRepository::listForUser`.
- Produces: tabblad "Klanten" (naam, telefoon, e-mail, adres, aantal bestellingen, totaal) in de export; `DemoSeederService::seedForUser` maakt ook demoklanten (`is_demo = 1`) en koppelt de demobestellingen; `clearDemo` verwijdert die klanten mee (volgorde: orders eerst, dan klanten). `seed.sql`: `DELETE FROM` voor alle nieuwe tabellen vóór `users`; 8 klanten voor gebruiker 1, 3 voor 2, 2 voor 3; `customer_id` op de seedbestellingen; 3 reviews, 1 menukaart met 4 items, 1 nieuwsbriefconcept, 3 ontvangers, 3 inkooplijstregels.

- [ ] **Step 1: Tests**: `exporter_creates_five_sheets_including_customers` (zip openen, `xl/workbook.xml` bevat de nieuwe sheetnaam), smoke: `GET /app/export/xlsx` → 200 en zip-header `PK`; na `POST /app/demo/clear` bestaan er geen demoklanten meer. Run → FAIL.
- [ ] **Step 2: Implementeer**; draai `php bin/seed.php` op SQLite en op MySQL (`tests/with-mysql.sh`) en controleer dat het script slaagt en de nieuwe tellers toont.
- [ ] **Step 3: Run** alle tests + smoke (beide). **Step 4: Commit** `feat(customers): klantentabblad in Excel, demoklanten en seeddata`.

---

### Task 16: Documentatie

**Files:** Modify `README.md`, `DEPLOY.md`, `CONTRIBUTING.md`, `widget/README.md` indien routes erin staan.

- [ ] **Step 1:** README: nieuwe functies, routes, tests (`php tests/run.php --mysql`, `bash tests/with-mysql.sh`). DEPLOY: back-upstap (zie Task 18), aangevulde rooktest (klanten, bestelscherm-modal, elke pagina in "Meer", Kaasplank zonder CSP-fouten, Excel met 5 tabbladen). CONTRIBUTING: ongewijzigd behalve verwijzing dat de klasfeatures nu in de app zitten. Controleer dat `grep -rn "\.php?name\|wesley\|jeroen\|lily\|timothy\|joachim\|maarten\|robin" --include=*.md --include=*.php . -il` buiten `features/`, `docs/` en `mcp-crashcourse/` niets oplevert.
- [ ] **Step 2: Commit** `docs: functies, tests en deploy-checklist bijgewerkt`.

---

### Task 17: Eindverificatie

- [ ] **Step 1:** `find src views public config lang tests -name '*.php' -print0 | xargs -0 -n1 php -l` → geen fouten. `php tests/run.php --mysql` → alles OK. `php bin/seed.php` en `php tests/smoke.php` (SQLite) → OK. `bash tests/with-mysql.sh` → OK.
- [ ] **Step 2: Browsercontrole** (Chrome-tools): server op SQLite-seed, inloggen als traiteur en doorloop elke pagina in NL en `?lang=fr`; klant zoeken/aanmaken in bestelscherm; nieuw geregistreerd account zonder data: elke pagina 200 en netjes leeg; console zonder CSP-fouten; `bakker@voorbeeld.test` ziet niets van de traiteur (klanten, reviews, menu). Fouten → fix met eigen commit en herhaal Step 1.
- [ ] **Step 3: Review van de volledige diff** (`git diff ae5895a...HEAD --stat`, daarna `/code-review`-achtige controle op tenant-filters, CSRF en SQL-portabiliteit); fix bevindingen.

---

### Task 18: Back-up en deploy (na akkoord op Task 17)

**Files:** geen codewijzigingen; commando's via SSH (`hellocodebe@ssh.hellocode.be`).

- [ ] **Step 1: Back-up productie.** Lees MySQL-gegevens uit `~/xorder-app/config/config.php` op de server (niet tonen/loggen). Maak `~/backups/xorder-<datum>/` met `mysqldump` (indien beschikbaar, anders PHP-script dat per tabel exporteert) en een `tar` van `~/xorder-app` en `~/subsites/assurio.be/xorder`. Controleer dat de bestanden bestaan en niet leeg zijn (`ls -l`).
- [ ] **Step 2: Dry-run.** `bash bin/deploy-assurio.sh --dry-run`; controleer dat `features/`, `config/config.php`, `storage/`, `xorder-path.php` niet worden aangeraakt en dat er geen onverwachte `--delete`-regels zijn. Toon de samenvatting aan de gebruiker.
- [ ] **Step 3: Echte deploy** (alleen na expliciete bevestiging van de gebruiker op de dry-run): `bash bin/deploy-assurio.sh` (antwoord `deploy`). De eerste request voert de migratie uit.
- [ ] **Step 4: Rooktest op productie** volgens `DEPLOY.md`: aanmelden met een eigen testaccount, elke pagina in "Meer", klant aanmaken en kiezen in het bestelscherm, Excel-back-up (5 tabbladen), `/features` geeft 404, migratie: bestaande bestellingen hebben klanten, `storage/logs/app.log` zonder nieuwe fouten (`ssh ... tail`). Testaccount en testdata verwijderen.
- [ ] **Step 5:** Terugdraaien indien nodig: bestanden uit de back-up terugzetten; de nieuwe tabellen en kolom `orders.customer_id` zijn additief en mogen blijven staan.
- [ ] **Step 6:** Rapporteer aan de gebruiker; vraag wat er met `main` moet gebeuren (PR, merge of reset met force-push). Niets pushen zonder antwoord.
