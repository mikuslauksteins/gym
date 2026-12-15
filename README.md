# Treniņi

A gym tracker. The calendar is a wall of lockers: a day lights up once at least one set is
logged on it, and opening it shows what was done. Each exercise has a drawing of its
equipment that shows the weight or level that is set.

Laravel 13, Inertia, Vue 3 and SQLite. Latvian and English.

## Start it on this computer

```
php artisan serve
```

Then open http://localhost:8000 and create an account.

On a new computer, run this first: `composer install`, copy `.env.example` to `.env`,
`php artisan key:generate`, `php artisan migrate`, `npm install`, `npm run build`. PHP 8.4 or newer.

- After changing anything in `resources/`: `npm run build` (or keep `npm run dev` running)
- Tests: `php artisan test`
- A made-up user with two months of training: `php artisan db:seed`. The login is in
  `database/seeders/DatabaseSeeder.php`. It never runs in production.

## Putting it online

See [DEPLOY.md](DEPLOY.md). Updates after that: push to GitHub, then run `./deploy.sh` on the server.

## Where things are

| What | Where |
|---|---|
| Equipment: fields, steps and limits (shared by server and browser) | `resources/equipment.json` |
| The drawings | `resources/js/equipment.js` |
| All interface text, both languages | `resources/js/i18n.js`, emails and errors in `lang/` |
| Exercises everyone has and the starter routines | `app/Support/ExerciseLibrary.php` |
| "Last time", personal bests, history | `app/Support/TrainingHistory.php` |
| Styles: the approved design, then everything added to it | `resources/css/app.css`, `pages.css` |
