# XOrder by AssurIO

Lichte, modulaire OOP PHP + MySQL webapplicatie voor traiteurs, slagers, bakkers en speciaalzaken om feestbestellingen zonder gedoe en in alle zekerheid te beheren, inclusief 1-klik lokale Excel-backup (`.xlsx`).

Live: https://assurio.be/xorder/

## Functies

Na het aanmelden vind je alles in de navigatie. De vaste onderdelen staan in de balk, de rest onder **Meer**.

| Onderdeel | Pagina | Wat het doet |
| --- | --- | --- |
| Overzicht | `/app` | Kerncijfers en eerstvolgende afhaaldagen |
| Bestellingen | `/app/orders` | Feestbestellingen beheren, afhaalbon afdrukken. Klant zoeken (live) of aanmaken (modal) in het bestelscherm |
| Klanten | `/app/customers` | Klantenlijst met zoeken, aanmaken, bewerken, verwijderen en bestelgeschiedenis per klant |
| Keukenlijst | `/app/kitchen` | Wat er per dag klaargemaakt moet worden |
| Assortiment | `/app/products` | Producten en prijzen |
| Meer: Dagplanning | `/app/day-plan` | Bestellingen van één afhaaldag per tijdslot |
| Meer: Bestelcontrole | `/app/order-check` | Spoort ontbrekende gegevens, verstreken afhaling en dubbele bestellingen op |
| Meer: Inzichten | `/app/insights` | Omzet, topgerechten, topklanten, piekmomenten en groeiprognose voor volgend jaar |
| Meer: Menukaart | `/app/menu` | Feestmenu per gang samenstellen uit je assortiment en afdrukken |
| Meer: Reviews | `/app/reviews` | Klantbeoordelingen met sterren |
| Meer: Nieuwsbrief | `/app/newsletter` | Nieuwsbriefconcepten met voorbeeld en een mailinglijst (er wordt nog niets verzonden) |
| Meer: Inkooplijst | `/app/shopping-list` | Wat er ingekocht moet worden, ook vanuit een eerdere bestelling |
| Meer: Kaasplank | `/app/cheese-board` | Interactieve 3D-kaasplank (Three.js, lokaal meegeleverd) |

Klanten worden per handelaar bijgehouden. Een bestelling bewaart altijd zelf ook naam, telefoon en e-mail, zodat afdrukken en Excel hetzelfde blijven als een klant later verwijderd wordt.

## 1. Lokaal starten (SQLite, zonder extra installatie)

```bash
php -S 127.0.0.1:8787 -t public
```

- Landingspagina + registratie (NL/FR): `http://127.0.0.1:8787/`
- App dashboard (na registratie/login): `http://127.0.0.1:8787/app`
- Features van de klas: `http://127.0.0.1:8787/features`

Zonder `config/config.php` gebruikt de app `config/config.example.php` (SQLite in `storage/xorder.sqlite`, debug aan). Tabellen worden automatisch aangemaakt bij het eerste verzoek.

### Dummydata laden

```bash
php bin/seed.php
```

Vult je lokale database met [database/seed.sql](database/seed.sql): drie zaken, 20 producten, 22 bestellingen, klanten, reviews, een menukaart, nieuwsbriefdata en een inkooplijst verspreid over alle feestdagen, tijdsloten, statussen en betaalstatussen. Werkt met SQLite en MySQL, zonder extra tools.

| Account | Zaak | Taal |
| --- | --- | --- |
| `traiteur@voorbeeld.test` | Traiteur De Gouden Lepel (12 bestellingen) | NL |
| `slager@voorbeeld.test` | Slagerij Van Damme (6 bestellingen) | NL |
| `bakker@voorbeeld.test` | Boulangerie Le Petit Four (4 bestellingen) | FR |

Wachtwoord voor alle drie: `xorder123`. Let op: het script wist eerst alle bestaande rijen, zodat iedereen vanaf dezelfde beginsituatie vertrekt. Draai het opnieuw wanneer je je data wil resetten. Op productie weigert het script (`app.env = production`) en de bestanden gaan niet mee met de deploy.

## 2. Features van cursisten

Elke cursist maakt `features/<voornaam>.php` met eigen assets in `public/features/<voornaam>/`.
De pagina verschijnt vanzelf op `/features/<voornaam>` en in het menu. Lees [CONTRIBUTING.md](CONTRIBUTING.md).
Op productie staan features uit (`features.enabled = false`) en worden ze niet mee gedeployed.

## Tests

```bash
php tests/run.php --mysql        # unit- en repositorytests op SQLite en lokale MySQL (root, geen wachtwoord)
bash tests/with-sqlite.sh        # HTTP-smoke-tests op een tijdelijke kopie met SQLite-seed
bash tests/with-mysql.sh         # idem op MySQL (database xorder_smoke)
```

De scripts raken je eigen `config/config.php` en SQLite-database niet aan.

## 3. Productie

Zie [DEPLOY.md](DEPLOY.md). Kort: `bash bin/deploy-assurio.sh --dry-run`, daarna zonder `--dry-run`.

## 4. Seizoensknop op assurio.be

Zie [widget/README.md](widget/README.md). De bestanden staan in `public/widget/`.

## 5. Extra's

- **Wachtwoord vergeten:** `/forgot` en `/reset/<token>` (token 1 uur geldig, eenmalig, enkel gehasht opgeslagen). Links in mails komen uit `app.url`, nooit uit de Host-header.
- **Brute-force bescherming:** max 8 loginpogingen per e-mail en IP per 15 minuten, max 5 resetaanvragen per IP per uur.
- **Juridische pagina's:** `/privacy` en `/cookies` (NL/FR).
- **Statistieken seizoensknop:** `php bin/widget-stats.php`.
- **Engels later activeren:** kopieer `lang/en.php.example` naar `lang/en.php`, vertaal, en voeg `'en'` toe aan `supported_locales`.
- **Interactieve rondleiding (onboarding):** nieuwe handelaars krijgen op `/app` een eenmalig welkomstpaneel met een interactieve rondleiding (Driver.js, lokaal meegeleverd) langs Overzicht, Bestellingen, Bestelling bewerken, Klanten, Klantfiche, Keuken, Assortiment en Instellingen (NL en FR). De rondleiding schakelt elke 8 seconden automatisch door naar de volgende stap (pauzeert bij hover), bewaart de voortgang per gebruiker en biedt op `/app` een hervat-dialoog als je halverwege gestopt bent. Je kan de rondleiding altijd opnieuw starten via **Meer: Rondleiding**.
