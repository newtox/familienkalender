# Familienkalender

**English** · [Deutsch](README.de.md)

A self-hosted shared calendar for family and friends, similar to Google Calendar. Everyone gets an account, creates as many calendars as they like and invites other users to them, whether it's the family schedule, birthdays, a shared flat or a club. Events can have a place picked via Google Maps search, and push notifications remind you of upcoming events and tell you when others change something. Built mobile-first and installable as an app on the home screen.

The interface is available in German and English.

<p>
  <img src="docs/screenshots/mobile-month.png" width="190" alt="Month view">
  <img src="docs/screenshots/mobile-event.png" width="190" alt="Event with location">
  <img src="docs/screenshots/mobile-new.png" width="190" alt="New event">
  <img src="docs/screenshots/mobile-push.png" width="190" alt="Notification settings">
</p>

## Features

- **Accounts with admin approval:** anyone can register, but can only sign in once an admin has approved the account. The first registered account automatically becomes admin
- **Multiple calendars per person**, each with its own colour, e.g. family, birthdays, waste collection
- **Sharing like Google Calendar:** invite registered users as *editor* (add and change events) or *viewer* (read only). Invitations show up in the app and can be accepted or declined. Every member can pick their own colour for a shared calendar and hide it
- **Views:** month, week, day and agenda (next 31 days) in a clean black and white look, with a mini calendar in the sidebar. Swipe left/right to change the period
- **Events** with all-day option, multi-day events, description (links are clickable), an optional own color and drag & drop
- **Person colors:** everyone can pick their own color. In shared calendars each person's events show up in that color for everyone, e.g. you orange, dad green and mum pink
- **Recurring events:** daily, weekly, monthly, yearly, every *n* days/weeks/…, optionally until a date. Edit only one occurrence or the whole series, delete one, the following or all
- **Locations via Google Maps:** place and address search while typing (Places API), map preview in the event, buttons for directions and Google Maps
- **Push notifications:** turn them on per device. Per calendar you choose a default reminder (at start up to one week before) and whether you want to be notified about new, changed or deleted events by others. Every event can have its own reminder, and invitations notify the invited person
- **Subscribe on the phone:** every calendar has a private ICS link for Google Calendar, Apple Calendar or Outlook (read only, including recurring events and time zone)
- **Import & export:** import .ics files, e.g. from Google Calendar, into a calendar or straight into a new one. Importing again updates events instead of duplicating them. Every calendar can be downloaded as an .ics file
- **Search** across all events by title, place or description
- **Forgot password without email:** request a reset on the sign-in page, an admin approves it, then you set a new password yourself on the same device (valid for 24 hours)
- **Installable PWA** with app icon, standalone mode, shortcut "New event" and offline page
- **Admin area:** approve or reject registrations and password requests, make admins, set passwords, delete users
- **Settings** with tabs for account (name, email), password, notifications, language (German/English) and appearance (system, light or dark theme plus an accent colour, black and white by default), saved per user

## Stack

Laravel 13, Livewire 4 with Alpine.js, Tailwind CSS 4, FullCalendar 7, SQLite (MySQL works too via `DB_*`), [php-rrule](https://github.com/rlanvin/php-rrule) for recurrence and [web-push-php](https://github.com/web-push-libs/web-push-php) for notifications.

Pages are Livewire components (`app/Livewire`) with Blade views (`resources/views/livewire`). Texts live in `lang/de/*.php` and `lang/en/*.php`.

## Local setup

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

Open `http://localhost:8000` and register, the first account becomes admin. Alternatively create one on the command line:

```bash
php artisan user:create you@example.com --name=You --admin
```

Without `--password` a password is generated and printed.

A [Nix flake](./flake.nix) with PHP 8.5 and Node 24 is included if you prefer a dev shell (`nix develop`) instead of installing them yourself.

For development with hot reload run `php artisan serve` and `npm run dev` side by side. Reminders are sent by the scheduler, locally run `php artisan schedule:work` for that.

Tests:

```bash
vendor/bin/phpunit
```

## Google Maps

The place search needs an API key from the [Google Cloud Console](https://console.cloud.google.com/google/maps-apis/credentials). Enable these APIs for the project:

- **Maps JavaScript API**
- **Places API (New)**
- **Maps Embed API** (map preview in the event, free)

Restrict the key to your domain under *Application restrictions → Websites* (e.g. `https://kalender.example.com/*`) and to these three APIs, then put it into `GOOGLE_MAPS_API_KEY`. The monthly free tier is far more than a family needs.

Without a key everything still works: the location is a plain text field and the buttons open Google Maps with a text search.

## Push notifications

Notifications use Web Push, no Firebase or Google account is needed. The VAPID keys are created automatically on first use and stored in `storage/app/private/vapid.json`, so they survive container updates as long as the storage volume stays. If you prefer to set them yourself, generate a pair with `php artisan push:vapid --generate` and put it into `VAPID_PUBLIC_KEY` and `VAPID_PRIVATE_KEY`. Never change the keys afterwards, otherwise every device has to turn notifications on again.

Notifications need HTTPS. On Android they work in Chrome right away, and best once the app is installed. On an iPhone the app has to be added to the home screen first.

## Deployment (Docker)

Every push to `main` runs the tests first, then the GitHub Action builds and pushes `ghcr.io/newtox/familienkalender:latest`.

1. Generate an app key once:
   ```bash
   docker run --rm --entrypoint php ghcr.io/newtox/familienkalender artisan key:generate --show
   ```
2. Deploy `docker-compose.yml` with the variables `APP_KEY`, `APP_URL`, `GOOGLE_MAPS_API_KEY`, `ADMIN_EMAIL` and `ADMIN_PASSWORD`, either in a `.env` file next to it or as a Portainer stack. In Portainer choose *Repository* with `https://github.com/newtox/familienkalender`, reference `refs/heads/main` and compose path `docker-compose.yml`, then add the variables under *Environment variables*. The admin is created on first start. You can remove the password afterwards, an existing account is never overwritten.
3. Put a reverse proxy in front, e.g. Caddy:
   ```
   kalender.example.com {
       reverse_proxy 127.0.0.1:8096
   }
   ```

Database, VAPID keys, sessions and logs live in the volume mounted at `/var/www/html/storage`. Migrations run automatically on container start. The scheduler for reminders runs in its own `familienkalender-scheduler` container from the same image.

More accounts can be created in the app (registration plus approval) or inside the container:

```bash
docker exec -it -u www-data familienkalender php artisan user:create someone@example.com --name=Someone
```

### Environment variables

| Variable | Default | Description |
| --- | --- | --- |
| `APP_KEY` | – | Required. Encrypts sessions and cookies |
| `PORT` | `8096` | Host port, bound to `127.0.0.1` (compose file only) |
| `DATA_PATH` | `/docker_volumes/familienkalender` | Host folder for the storage volume (compose file only) |
| `APP_URL` | – | Required. Public URL, also used for the subscription links |
| `GOOGLE_MAPS_API_KEY` | – | Optional. Enables place search and map preview |
| `VAPID_SUBJECT` | `APP_URL` | Contact for push services, an `https://` URL or `mailto:` address |
| `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` | generated | Optional. Push keys, created automatically if empty |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | – | Creates an admin on start if the account does not exist yet |
| `APP_LOCALE` | `de` | Language before sign-in. The browser language is used if it is German or English, otherwise this one |
| `APP_TIMEZONE` | `Europe/Berlin` | Time zone of all events |
| `SESSION_LIFETIME` | `43200` | Minutes until you are signed out (30 days) |
| `SESSION_SECURE_COOKIE` | `true` | Cookies only over HTTPS. Set to `false` only if the calendar runs without HTTPS |

## Contributing

Bug reports and ideas are welcome as issues. If you want to change something yourself:

1. Fork the repository
2. Create a branch: `git checkout -b feature/your-feature`
3. Commit your changes: `git commit -m 'Add your feature'`
4. Push the branch: `git push origin feature/your-feature`
5. Open a pull request

How to run it locally is described under [Local setup](#local-setup). For bigger changes, please open an issue first so we can talk about it.

## License

This project is licensed under the **Creative Commons Attribution-NonCommercial-ShareAlike (CC BY-NC-SA)** License.

- **License**: [CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)

By contributing, you agree that your contributions will be licensed under the same license.

## Contact

Have questions or found a bug?
- Open an issue on GitHub
- Or reach out to me at [justin.lys26@gmail.com](mailto:justin.lys26@gmail.com)
