# Familienkalender

[English](README.md) · **Deutsch**

Ein selbst gehosteter, gemeinsamer Kalender für Familie und Freunde, ähnlich wie Google Kalender. Jeder bekommt ein Konto, legt beliebig viele Kalender an und lädt andere Nutzer dazu ein, egal ob Familienplan, Geburtstage, WG oder Verein. Termine können einen Ort bekommen, der über die Google-Maps-Suche ausgewählt wird, und Push-Benachrichtigungen erinnern an Termine und melden, wenn andere etwas ändern. Gebaut fürs Handy und als App auf dem Startbildschirm installierbar.

Die Oberfläche gibt es auf Deutsch und Englisch.

<p>
  <img src="docs/screenshots/mobile-month.png" width="190" alt="Monatsansicht">
  <img src="docs/screenshots/mobile-event.png" width="190" alt="Termin mit Ort">
  <img src="docs/screenshots/mobile-new.png" width="190" alt="Neuer Termin">
  <img src="docs/screenshots/mobile-push.png" width="190" alt="Benachrichtigungen">
</p>

## Funktionen

- **Konten mit Admin-Freigabe:** Jeder kann sich registrieren, sich aber erst anmelden, wenn ein Admin das Konto freigegeben hat. Das erste registrierte Konto wird automatisch Admin
- **Mehrere Kalender pro Person**, jeder mit eigener Farbe, z. B. Familie, Geburtstage, Müllabfuhr
- **Teilen wie bei Google Kalender:** Registrierte Nutzer als *Bearbeiter* (Termine anlegen und ändern) oder *Leser* (nur ansehen) einladen. Einladungen erscheinen in der App und können angenommen oder abgelehnt werden. Jedes Mitglied kann für einen geteilten Kalender eine eigene Farbe wählen und ihn ausblenden
- **Ansichten:** Monat, Woche, Tag und Terminliste (nächste 31 Tage) in schlichtem Schwarz-Weiß, mit Mini-Kalender in der Seitenleiste. Wischen nach links/rechts wechselt den Zeitraum
- **Termine** ganztägig oder mit Uhrzeit, auch über mehrere Tage, mit Beschreibung (Links sind anklickbar), optional eigener Farbe und Drag & Drop
- **Farben pro Person:** Jeder kann sich eine eigene Farbe aussuchen. In geteilten Kalendern erscheinen die Termine einer Person bei allen in ihrer Farbe, z. B. du Orange, Papa Grün und Mama Pink
- **Wiederkehrende Termine:** täglich, wöchentlich, monatlich, jährlich, alle *n* Tage/Wochen/…, optional bis zu einem Datum. Nur einen Termin oder die ganze Serie bearbeiten, einen, die folgenden oder alle löschen
- **Orte über Google Maps:** Orts- und Adresssuche beim Tippen (Places API), Kartenvorschau im Termin, Buttons für Route und Google Maps
- **Push-Benachrichtigungen:** pro Gerät einschalten. Pro Kalender wählst du eine Standard-Erinnerung (zu Beginn bis eine Woche vorher) und ob du bei neuen, geänderten oder gelöschten Terminen durch andere benachrichtigt wirst. Jeder Termin kann eine eigene Erinnerung bekommen, und Einladungen benachrichtigen die eingeladene Person
- **Auf dem Handy abonnieren:** Jeder Kalender hat einen privaten ICS-Link für Google Kalender, Apple Kalender oder Outlook (nur lesen, inklusive Wiederholungen und Zeitzone)
- **Import & Export:** .ics-Dateien, z. B. aus Google Kalender, in einen Kalender oder direkt in einen neuen importieren. Erneutes Importieren aktualisiert Termine, statt sie doppelt anzulegen. Jeder Kalender lässt sich als .ics-Datei herunterladen
- **Suche** über alle Termine nach Titel, Ort oder Beschreibung
- **Passwort vergessen ohne E-Mail:** Auf der Anmeldeseite eine Anfrage stellen, ein Admin gibt sie frei, danach trägst du auf demselben Gerät selbst ein neues Passwort ein (24 Stunden gültig)
- **Installierbare PWA** mit App-Icon, Vollbildmodus, Shortcut „Neuer Termin“ und Offline-Seite
- **Admin-Bereich:** Registrierungen und Passwort-Anfragen freigeben oder ablehnen, Admins ernennen, Passwörter setzen, Nutzer löschen
- **Einstellungen** mit Tabs für Konto (Name, E-Mail), Passwort, Benachrichtigungen, Sprache (Deutsch/Englisch) und Darstellung (Design System, Hell oder Dunkel plus Akzentfarbe, standardmäßig Schwarz-Weiß), pro Nutzer gespeichert

## Stack

Laravel 13, Livewire 4 mit Alpine.js, Tailwind CSS 4, FullCalendar 7, SQLite (MySQL geht über `DB_*` auch), [php-rrule](https://github.com/rlanvin/php-rrule) für Wiederholungen und [web-push-php](https://github.com/web-push-libs/web-push-php) für Benachrichtigungen.

Die Seiten sind Livewire-Komponenten (`app/Livewire`) mit Blade-Views (`resources/views/livewire`). Die Texte liegen in `lang/de/*.php` und `lang/en/*.php`.

## Lokal einrichten

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run build
php artisan serve
```

Dann `http://localhost:8000` öffnen und registrieren, das erste Konto wird Admin. Alternativ eins auf der Kommandozeile anlegen:

```bash
php artisan user:create du@example.com --name=Du --admin
```

Ohne `--password` wird ein Passwort erzeugt und ausgegeben.

Ein [Nix-Flake](./flake.nix) mit PHP 8.5 und Node 24 liegt bei, falls du lieber eine Dev-Shell (`nix develop`) nutzt, statt beides selbst zu installieren.

Zum Entwickeln mit Hot Reload `php artisan serve` und `npm run dev` parallel laufen lassen. Erinnerungen verschickt der Scheduler, lokal startest du ihn mit `php artisan schedule:work`.

Tests:

```bash
vendor/bin/phpunit
```

## Google Maps

Für die Ortssuche brauchst du einen API-Key aus der [Google Cloud Console](https://console.cloud.google.com/google/maps-apis/credentials). Aktiviere im Projekt diese APIs:

- **Maps JavaScript API**
- **Places API (New)**
- **Maps Embed API** (Kartenvorschau im Termin, kostenlos)

Beschränke den Key unter *Anwendungseinschränkungen → Websites* auf deine Domain (z. B. `https://kalender.example.com/*`) und auf diese drei APIs, und trag ihn dann in `GOOGLE_MAPS_API_KEY` ein. Das monatliche Freikontingent reicht für eine Familie locker.

Ohne Key funktioniert trotzdem alles: Der Ort ist dann ein normales Textfeld, und die Buttons öffnen Google Maps mit einer Textsuche.

## Push-Benachrichtigungen

Die Benachrichtigungen laufen über Web Push, Firebase oder ein Google-Konto braucht es nicht. Die VAPID-Schlüssel werden beim ersten Gebrauch automatisch erzeugt und in `storage/app/private/vapid.json` gespeichert. Sie bleiben also bei Container-Updates erhalten, solange das Storage-Volume bleibt. Willst du sie lieber selbst setzen, erzeugst du mit `php artisan push:vapid --generate` ein Paar und trägst es in `VAPID_PUBLIC_KEY` und `VAPID_PRIVATE_KEY` ein. Ändere die Schlüssel danach nicht mehr, sonst muss jedes Gerät die Benachrichtigungen neu einschalten.

Benachrichtigungen brauchen HTTPS. Auf Android funktionieren sie in Chrome direkt, am besten mit installierter App. Auf dem iPhone muss die App vorher zum Home-Bildschirm hinzugefügt werden.

## Deployment (Docker)

Bei jedem Push auf `main` laufen zuerst die Tests, danach baut die GitHub Action das Image und pusht `ghcr.io/newtox/familienkalender:latest`.

1. Einmalig einen App-Key erzeugen:
   ```bash
   docker run --rm --entrypoint php ghcr.io/newtox/familienkalender artisan key:generate --show
   ```
2. `docker-compose.yml` mit den Variablen `APP_KEY`, `APP_URL`, `GOOGLE_MAPS_API_KEY`, `ADMIN_EMAIL` und `ADMIN_PASSWORD` deployen, entweder über eine `.env` daneben oder als Portainer-Stack. In Portainer *Repository* wählen mit `https://github.com/newtox/familienkalender`, Referenz `refs/heads/main` und Compose-Pfad `docker-compose.yml`, die Variablen kommen dann unter *Environment variables*. Der Admin wird beim ersten Start angelegt. Das Passwort kannst du danach wieder entfernen, ein bestehendes Konto wird nie überschrieben.
3. Einen Reverse Proxy davorsetzen, z. B. Caddy:
   ```
   kalender.example.com {
       reverse_proxy 127.0.0.1:8096
   }
   ```

Datenbank, VAPID-Schlüssel, Sessions und Logs liegen im Volume unter `/var/www/html/storage`. Migrationen laufen beim Containerstart automatisch. Der Scheduler für die Erinnerungen läuft im eigenen Container `familienkalender-scheduler` aus demselben Image.

Weitere Konten entstehen in der App (Registrierung plus Freigabe) oder im Container:

```bash
docker exec -it -u www-data familienkalender php artisan user:create jemand@example.com --name=Jemand
```

### Umgebungsvariablen

| Variable | Standard | Beschreibung |
| --- | --- | --- |
| `APP_KEY` | – | Pflicht. Verschlüsselt Sessions und Cookies |
| `PORT` | `8096` | Port auf dem Host, an `127.0.0.1` gebunden (nur Compose-Datei) |
| `DATA_PATH` | `/docker_volumes/familienkalender` | Ordner auf dem Host für das Storage-Volume (nur Compose-Datei) |
| `APP_URL` | – | Pflicht. Öffentliche URL, wird auch für die Abo-Links verwendet |
| `GOOGLE_MAPS_API_KEY` | – | Optional. Aktiviert Ortssuche und Kartenvorschau |
| `VAPID_SUBJECT` | `APP_URL` | Kontakt für die Push-Dienste, eine `https://`-URL oder `mailto:`-Adresse |
| `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` | erzeugt | Optional. Push-Schlüssel, werden automatisch erzeugt, wenn leer |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | – | Legt beim Start einen Admin an, falls das Konto noch nicht existiert |
| `APP_LOCALE` | `de` | Sprache vor der Anmeldung. Ist die Browsersprache Deutsch oder Englisch, wird diese genommen, sonst diese hier |
| `APP_TIMEZONE` | `Europe/Berlin` | Zeitzone aller Termine |
| `SESSION_LIFETIME` | `43200` | Minuten bis zur automatischen Abmeldung (30 Tage) |
| `SESSION_SECURE_COOKIE` | `true` | Cookies nur über HTTPS. Nur auf `false` setzen, wenn der Kalender ohne HTTPS läuft |

## Mitwirken

Fehler und Ideen sind als Issue willkommen. Wenn du selbst etwas ändern willst:

1. Forke das Repository
2. Erstelle einen Branch: `git checkout -b feature/dein-feature`
3. Committe deine Änderungen: `git commit -m 'Add your feature'`
4. Pushe den Branch: `git push origin feature/dein-feature`
5. Öffne einen Pull Request

Wie du das Projekt lokal startest, steht unter [Lokal einrichten](#lokal-einrichten). Bei größeren Änderungen öffne bitte zuerst ein Issue, damit wir darüber reden können.

## Lizenz

Dieses Projekt steht unter der **Creative Commons Attribution-NonCommercial-ShareAlike (CC BY-NC-SA)** Lizenz.

- **Lizenz**: [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)

Mit einem Beitrag erklärst du dich einverstanden, dass er unter derselben Lizenz steht.

## Kontakt

Fragen oder einen Fehler gefunden?
- Öffne ein Issue auf GitHub
- Oder schreib mir an [justin.lys26@gmail.com](mailto:justin.lys26@gmail.com)
