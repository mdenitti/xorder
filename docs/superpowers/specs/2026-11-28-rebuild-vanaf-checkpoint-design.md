# XOrder: herbouw vanaf checkpoint met cursistfeatures en klantenbeheer

Datum: 2026-11-28. Status: wacht op goedkeuring.

## Doel en waarom

De eindversie van XOrder moet vertrekken van commit `ae5895a` (cache-busting fix). De klas bouwde daarna 9 features als losse pagina's in `public/` met de namen van de cursisten in het menu. Die pagina's starten de app elk zelf op, gebruiken inline scripts (botsen met de CSP), schrijven SQLite-only SQL (crasht op MySQL van Combell) en een ervan (Jeroen) geeft op productie een 404.

Doel: dezelfde functionaliteit als echte onderdelen van de app, met een nette navigatie op functienaam, plus een nieuw klantenbeheer (tabel `customers`, CRUD, klant zoeken/aanmaken in het bestelscherm) zodat de handelaar overzicht heeft van wie wat besteld heeft. Daarna deploy naar https://assurio.be/xorder.

Referentie voor het gedrag van de cursistfeatures: tag `backup/main-voor-rebuild-2026-11-28` (de oude `main`, bv. `git show backup/main-voor-rebuild-2026-11-28:public/jeroen.php`).

## Niet-doelen

- Geen force-push op `main` zonder expliciet akkoord. Werk gebeurt op branch `rebuild/vanaf-checkpoint`.
- De "plain .php entry points"-refactor (`92a9452`, na het checkpoint) komt niet terug. We blijven bij de `.htaccess` front controller van het checkpoint.
- Geen nieuwe externe diensten of Composer-pakketten. Geen echt verzenden van nieuwsbrieven (Joachims pagina verstuurt ook niets).
- De klasinfrastructuur (`features/`, `FeatureController`, de PR-check) blijft zoals ze is. `features/voorbeeld.php` blijft. Cursistfeatures worden niet meer als feature-pagina's geserveerd.

## Anti-doelen (zou mislukt zijn, ook al werkt het technisch)

- Een pagina die op SQLite werkt maar op MySQL crasht.
- Data van een andere handelaar zichtbaar (alles filtert op `user_id`).
- Inline JavaScript of een CSP-uitzondering.
- Namen van cursisten in menu, titels of URL's.
- Productiegegevens verliezen of een deploy zonder back-up.

## Aanpak (gekozen: A)

| | Aanpak | Afweging |
|---|---|---|
| **A (gekozen)** | Elke feature als controller + repository + view in de bestaande MVC, met i18n (NL/FR), CSRF, extern JS-bestand, tabellen in beide schema's | Meeste werk, maar consistent en veilig op MySQL en CSP |
| B | Pagina's bijna ongewijzigd in `public/` zetten, enkel SQL en menu fixen | Snel, maar inline JS blokkeert, dubbele opstartcode, lappendeken |
| C | Logica letterlijk overnemen in dunne controllers/views | Halfslachtig: toch alles herschrijven voor MySQL en i18n |

Gedrag van elke cursistfeature blijft zo trouw mogelijk behouden. Afwijkingen staan hieronder.

## Features en nieuwe namen

Alle routes onder `/app/...` (ingelogd, `requireUser`). Elke feature heeft één URL: `GET` toont de pagina, `POST` op dezelfde URL verwerkt formulieracties via een verborgen veld `action` (zoals de originelen). Teksten in `lang/nl.php` en `lang/fr.php`.

| Cursist | Nieuwe naam | Route | Opmerkingen |
|---|---|---|---|
| Jeroen | Bestelcontrole | `/app/order-check` | Regels uit het origineel (ontbrekende klant/contact, ongeldig e-mailadres, verstreken dag of slot, bestelling zonder producten, mogelijke dubbele). Zonder de `app.env=local`-blokkade. Enkel actieve bestellingen (niet geannuleerd of afgehaald). |
| Robin | Dagplanning | `/app/day-plan` | Bestellingen per tijdslot voor een gekozen afhaaldag, vorige/volgende dag, dagtotalen, afdrukken. Bestaande `OrderRepository`-methoden hergebruiken. |
| Lily | Inzichten | `/app/insights` | Omzet, open saldo, topgerechten, topklanten, jaarfilter, groeiprognose met validatie (2 tot 99 procent, standaard 10) en AJAX-verversing. SQL moet op MySQL en SQLite werken (let op `SUBSTR`, `MAX(NULLIF(...))`). |
| Timothy | Inkooplijst | `/app/shopping-list` | Herbouwd op echte data: eigen tabel `shopping_list_items` per handelaar (niet in de sessie), "bestelling opnieuw" kopieert items van een echte eerdere bestelling, seizoensitems en maandkalender behouden. Hardcoded klanten/producten verdwijnen. |
| Wesley1 | Menukaart | `/app/menu` | Titel/ondertitel, items uit het assortiment overnemen of eigen gerecht, drie gangen, volgorde aanpassen, afdrukken met print-CSS. Tabellen `menu_cards` en `menu_items`. |
| Wesley2 | Reviews | `/app/reviews` | Reviews met sterren, soft delete (`deleted_at`), demo-reviews. Tabel `reviews`. |
| Joachim | Nieuwsbrief | `/app/newsletter` | Editor + mailinglijst, NL/FR. Tabellen `newsletters` en `mailing_recipients`. |
| Maarten | Kaasplank | `/app/cheese-board` | 3D Bourgondische kaasplank. Three.js lokaal in `public/assets/vendor/three/`, eigen JS in `public/assets/js/cheese-board.js`, importmap vervangen door relatieve imports (CSP `script-src 'self'`). |

De oude tabelnamen met cursistprefix (`wesley1_*`, `wesley2_reviews`, `joachim_*`) worden niet gebruikt: dit is een nieuwe installatie vanaf het checkpoint, er bestaat geen productiedata in die tabellen.

## Klantenbeheer (nieuw)

- Tabel `customers`: `id`, `user_id`, `name`, `phone`, `email`, `address`, `notes`, `is_demo`, `created_at`, `updated_at`. Index op `(user_id, name)`. Per handelaar.
- `orders.customer_id` (nullable, FK `ON DELETE SET NULL`, index). De velden `customer_name`, `customer_phone`, `customer_email` blijven op de bestelling staan als momentopname, zodat afdrukken, Excel, Inzichten en Bestelcontrole ongewijzigd werken en een verwijderde klant de geschiedenis niet breekt.
- Klanten-CRUD (routes in de RESTful stijl van het checkpoint): `GET /app/customers` (lijst, `?q=` zoeken, aantal bestellingen en totaal), `GET /app/customers/new`, `POST /app/customers`, `GET /app/customers/:id` (detail met bestelgeschiedenis, totalen, laatste bestelling), `GET /app/customers/:id/edit`, `POST /app/customers/:id`, `POST /app/customers/:id/delete`.
- Async: `GET /app/customers/search?q=` geeft JSON (max 10 resultaten, enkel eigen klanten), `POST /app/customers/quick` (JSON, CSRF-token `_csrf` in de formulierdata) maakt een klant aan vanuit de modal.
- Bestelscherm: veld "Klant" met live zoeken (debounce), kies een resultaat en naam/telefoon/e-mail worden ingevuld plus verborgen `customer_id`. Knop "+ Nieuwe klant" opent een modal (`<dialog>`) met naam (verplicht), telefoon, e-mail, adres. Na opslaan is de nieuwe klant meteen gekozen. Handmatig typen zonder klant blijft mogelijk (`customer_id` leeg).
- Server controleert bij opslaan dat `customer_id` bij de ingelogde handelaar hoort, anders genegeerd.
- Bestaande bestellingen: bij de migratie klanten aanmaken uit bestaande bestellingen (groeperen op e-mail, anders telefoon, anders naam; per handelaar) en `customer_id` invullen. Idempotent.
- Excel-back-up krijgt een extra tabblad Klanten (mijn keuze: back-up moet alle data dekken). Demo-seeder en `database/seed.sql` krijgen demoklanten.

## Navigatie

Hoofdbalk (ingelogd): Dashboard, Bestellingen, Klanten, Keukenlijst, Assortiment, Instellingen, plus een CSS-only uitklapmenu "Meer" (`<details>`, geen JS) met: Dagplanning, Bestelcontrole, Inzichten, Menukaart, Reviews, Nieuwsbrief, Inkooplijst, Kaasplank. Het menu "Features" voor klasfeatures blijft enkel zichtbaar waar `features.enabled` aan staat (lokaal). Actieve pagina wordt gemarkeerd. Werkt op mobiel (menu klapt onder de balk open).

## Database en migraties

- Alle nieuwe tabellen in `database/schema.mysql.sql` en `database/schema.sqlite.sql` (`CREATE TABLE IF NOT EXISTS`). Geen `AUTOINCREMENT`/`PRAGMA` buiten het SQLite-schema.
- `Migrator::ensureSchema()` controleert alle verwachte tabellen (niet enkel één marker) en de kolom `orders.customer_id` (aanmaken via `ALTER TABLE` per driver als hij ontbreekt), voert dan de backfill van klanten uit. Moet veilig zijn op een bestaande productiedatabase en bij gelijktijdige verzoeken.
- `bin/seed.php` en `database/seed.sql` bijwerken (nieuwe tabellen leeg maken, demoklanten, enkele reviews, nieuwsbriefdata).

## Git, tests en deploy

- Branch `rebuild/vanaf-checkpoint` vanaf `ae5895a`. Tag `backup/main-voor-rebuild-2026-11-28` op de oude `main` (`c2dae0e`). Kleine commits per onderdeel. Wat er met `main` gebeurt (PR, merge, of reset plus force-push) beslist de gebruiker aan het einde.
- Er bestaat geen testsuite. Verificatie: `php -l` op alles, lokaal draaien met SQLite (seed) en elke pagina doorlopen in de browser (inclusief FR, CSRF-fout, andere handelaar), plus de nieuwe schema's en migratie uitproberen op een lokale MySQL als die beschikbaar is, anders een gescripte controle van de MySQL-SQL. Console zonder CSP-fouten.
- Deploy: eerst een back-up van de productiedatabase en de huidige `xorder-app` (via SSH), dan `bash bin/deploy-assurio.sh --dry-run`, controleren, echte deploy, en de rooktest uit `DEPLOY.md` aangevuld met de nieuwe pagina's. `DEPLOY.md`, `README.md` en `CONTRIBUTING.md` bijwerken. Productie-`config.php` en `storage/` blijven onaangeroerd.

## Wat aan de bouwer wordt overgelaten

Exacte kolomtypes en validatiegrenzen per feature (volgen het origineel), CSS-opmaak (bestaande klassen in `app.css` hergebruiken, cursist-CSS opschonen en samenvoegen), de precieze demodata, en de volgorde waarin de onderdelen gebouwd worden (klanten eerst, daarna de features).
