# EnergyHost

Self-hosted Laravel website, cart, checkout, client area, admin billing portal and live chat for EnergyHost
(shared, cloud, VPS and AI agent hosting, domains). The public design is the original EnergyHost design in
`design/original/`, served unchanged from `public/assets/`.

- Project rules: [`CLAUDE.md`](CLAUDE.md)
- Progress & next step: [`PROGRESS.md`](PROGRESS.md)

## Setup

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
npm run build && php artisan serve
```

First admin: `php artisan admin:user`. Production cron: `* * * * * php artisan schedule:run`.

Run tests with `php artisan test`.
