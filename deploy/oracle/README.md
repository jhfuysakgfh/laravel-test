# Oracle Always Free deployment

Use one Always Free-eligible Ampere A1 Flex VM in the tenancy's home region with 2 OCPUs, 12 GB RAM, a 50 GB boot disk, and an Always Free-eligible Ubuntu 24.04 image. Check the tenancy's remaining Always Free capacity before creating it. Keep the tenancy on the Free Tier and use only resources marked Always Free. If A1 capacity is unavailable, retry another availability domain in the home region.

Use the VM's disk for SQLite and Laravel's private file storage. The web app and workers share both. Keep a copy of the database and uploaded files outside the VM because Oracle can reclaim idle instances.

## Install on the VM

1. Deploy the checkout to `/var/www/lms`. Install Nginx, Supervisor, FFmpeg, Composer, PHP 8.3 CLI and FPM, and the PHP SQLite, mbstring, XML, cURL, and Zip extensions. Install Node.js 22.12 or later for the Vite build.
2. Run `composer install --no-dev --optimize-autoloader`, `npm install`, and `npm run build` as the deploy user. Keep the project root outside the web root.
3. Copy `.env.example` to `.env` for a fresh install. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` to the final HTTPS URL, `SESSION_SECURE_COOKIE=true`, and `DB_DATABASE=/var/www/lms/database/database.sqlite`. Use the SQLite database, database queues, and local storage. Generate an app key only for a fresh install. For a migration, transfer the existing app key, a consistent SQLite backup, and the private files over SSH.
4. For a fresh install, create `database/database.sqlite`. Grant `www-data` read access to `.env` and write access to `storage`, `bootstrap/cache`, and the SQLite file and its parent directory. Run `php artisan migrate --force` as `www-data`. Use the README instructions to initialize the academic data and first admin on a fresh install.
5. Install `php.ini` as `/etc/php/8.3/fpm/conf.d/99-lms.ini` and restart PHP-FPM. Install `nginx.conf` as an Nginx site, set the server name, and configure a free trusted TLS certificate before opening the LMS to users. Allow HTTPS and restrict SSH to the operator's IP in OCI. Allow HTTP if needed for certificate validation and redirect it to HTTPS once TLS is ready.
6. Install `supervisor.conf` in `/etc/supervisor/conf.d/lms.conf`, then run `sudo supervisorctl reread` and `sudo supervisorctl update`. Confirm all three workers are running.
7. Check the HTTPS home page, sign in with separate student and teacher accounts, upload a PDF and an MP4, and confirm that review and HLS encoding complete. Verify student playback and scheduled class access. Use the application's existing Razorpay Test Mode if payment testing is needed.
