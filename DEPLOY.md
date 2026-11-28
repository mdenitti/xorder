# Deploy naar assurio.be/xorder

## Opbouw op de server (hellocodebe@ssh.hellocode.be)

| Pad | Inhoud |
| --- | --- |
| `~/xorder-app/` | app-code, `config/config.php`, `storage/` (buiten de webroot) |
| `~/subsites/assurio.be/xorder/` | enkel de inhoud van `public/` |
| `~/subsites/assurio.be/xorder/xorder-path.php` | `return '/data/sites/web/hellocodebe/xorder-app';` |

Database: MySQL bij Combell (`ID324796_xorder`). Tabellen worden automatisch aangemaakt bij het eerste verzoek.

## Eerste keer

1. `config/config.production.example.php` als `~/xorder-app/config/config.php` op de server zetten en de MySQL-gegevens invullen. Nooit in git.
2. Controleer dat `noreply@assurio.be` mag versturen (SPF van assurio.be), anders komen reset-mails in spam.

## Elke deploy

0. **Back-up eerst.** Maak een dump van de MySQL-database en een kopie van `~/xorder-app` en de webroot (bv. in `~/backups/xorder-<datum>/`). De migratie voegt enkel tabellen en kolommen toe, maar een back-up is goedkoop.
1. De eerste aanvraag na een deploy voert de migratie uit: nieuwe tabellen aanmaken, kolom `orders.customer_id` toevoegen en klanten aanmaken uit bestaande bestellingen (eenmalig, per handelaar gegroepeerd op e-mail, anders telefoon, anders naam).

```bash
bash bin/deploy-assurio.sh --dry-run   # bekijk wat er verandert
bash bin/deploy-assurio.sh             # echt deployen (vraagt bevestiging)
```

Wordt nooit overschreven: `config/config.php`, `storage/`, `xorder-path.php`.
Gaat nooit mee: `features/`, `public/features/`, `.git`, `mcp-crashcourse/`.

## Rooktest na deploy

- [ ] `https://assurio.be/xorder/` laadt in NL, `?lang=fr` in FR
- [ ] Registreren met testaccount, voorbeelddata verschijnt, dashboard laadt
- [ ] Bestelling aanmaken, keukenlijst klopt, printknop werkt
- [ ] Excel-backup downloaden en openen (5 tabbladen, o.a. Klanten)
- [ ] Klanten: bestaande bestellingen hebben een klant, klant aanmaken en verwijderen werkt
- [ ] Nieuwe bestelling: klant zoeken (live) en **+ Nieuwe klant** (modal) werken
- [ ] Elke pagina onder **Meer** laadt (Dagplanning, Bestelcontrole, Inzichten, Menukaart, Reviews, Nieuwsbrief, Inkooplijst, Kaasplank)
- [ ] Kaasplank toont de 3D-scène (ook zonder internet): `assets/vendor/three/` is bereikbaar
- [ ] Wachtwoord vergeten: mail komt aan, link begint met `https://assurio.be/xorder/reset/`
- [ ] `/xorder/features` geeft 404 (features staan uit op productie)
- [ ] `/xorder/widget/assurio-xorder-widget.js` is bereikbaar
- [ ] Browserconsole: geen CSP-fouten
- [ ] Testaccount verwijderen

## Seizoensknop op assurio.be

Pas als de rooktest klopt: snippet uit `widget/README.md` in de statische pagina's van assurio.be plakken.

## Terugdraaien

De vorige versie staat in git: `git checkout <vorige-commit>` en opnieuw `bash bin/deploy-assurio.sh`, of zet de back-up van de bestanden terug.
De database blijft onaangeroerd: de nieuwe tabellen en de kolom `orders.customer_id` zijn additief en mogen blijven staan, oudere code negeert ze.
