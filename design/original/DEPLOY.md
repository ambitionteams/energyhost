# EnergyHost website — deploy guide (cPanel)

## 1. Upload
1. cPanel → File Manager → `public_html` → Upload `energyhost-website.zip` → Extract.
2. Make sure files like `index.php` sit directly inside `public_html` (not in a sub-folder).

## 2. Database
1. cPanel → MySQL Databases → create database `energyhost` and a user; give the user ALL PRIVILEGES.
2. cPanel → phpMyAdmin → select the database → Import → `sql/schema.sql`.

## 3. Config (keep secrets out of public_html)
1. Copy `includes/config.sample.php` to `/home/<cpaneluser>/energyhost-config.php` (one level ABOVE public_html).
2. Fill in: database name/user/password, Razorpay key id + secret (start with TEST keys),
   Telegram bot token + chat id, USDT TRC20/BEP20 addresses (Bitget Wallet), `usd_inr` rate.
3. Set `'env' => 'production'`.

## 4. Domain prices
- `data/tld_costs.csv` = Cosmotown costs (USD). Replace with your reseller cost export, same columns: `tld,register,renew,transfer`.
- `data/tld_costs_namecheap.csv` = .in and .co.in costs (Namecheap).
- Selling price = cost + founder commission (`includes/domain_markup.php`), converted with `usd_inr`.
- `.ai` is never sold online (manual). Prices above $2,500 go to "Get a quote".

## 5. Test before going live
- Razorpay TEST mode: buy Spark with test UPI/card → you should get a Telegram alert and see the order as `paid` in the `orders` table.
- Pay the same order twice / refresh the success page → no second alert (idempotent).
- Switch to LIVE Razorpay keys only after the test passes.

## 6. Launch-time notes
- Provisioning is manual at launch: on every Telegram "PAID" alert, create the cPanel account / register the domain / prepare the VPS.
- USDT orders arrive as `awaiting_verification`; check the transaction on the explorer, then set `status='paid'`.
- Legal pages are drafts — get them reviewed before launch.
