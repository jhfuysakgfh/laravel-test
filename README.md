# Laravel Test

A teacher-led learning portal. Admins provision accounts, teachers share PDF notes and demo videos and schedule classes, and students browse curriculum and join invited sessions through external meeting links.

## Local setup

Install PHP 8.2 or later with PDO SQLite, Composer, Node.js 22.12 or later, npm, FFmpeg, and FFprobe. On Windows, run the following from the project root in PowerShell:

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env; php artisan key:generate }
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
php artisan migrate
php artisan db:seed --class=AcademicSeeder
npm install
composer dev
```

The sample seeder creates grades, subjects, and subject assignments for local testing. It does not create credentials or published lessons. To bootstrap the first admin, open `php artisan tinker` and create an account using your own email and a unique password:

```php
$admin = new \App\Models\User(['name' => 'Pilot Admin', 'email' => 'admin@example.test', 'password' => \Laravel\Prompts\password('Admin password', required: true)]);
$admin->role = 'admin';
$admin->save();
```

Sign in at `/admin/login` and create teacher and student accounts under **Accounts**. The other portals are at `/teacher/login` and `/student/login`. Curriculum writes through the API require an admin's Sanctum token. Authenticated curriculum reads retain their existing access rules.

## Demo video reviews

`composer dev` starts a worker for both `demo-video-reviews` and `default`. To run a dedicated worker, use `php artisan queue:work --queue=demo-video-reviews`. The worker and web process must share the private storage disk. Set `FFMPEG_BINARY` and `FFPROBE_BINARY` to absolute executable paths if the binaries are outside the worker's PATH. Keep the queue retry interval above the 75-second job timeout.

Demo videos can be up to 64 MiB. Set `upload_max_filesize=64M` and `post_max_size=72M` in the PHP configuration used by the web server. Check any web server or proxy request limit as well. To use the local PHP development server with explicit overrides, run these commands in place of the server started by `composer dev`, with Vite and the queue worker running separately:

```powershell
Set-Location public
php -d upload_max_filesize=64M -d post_max_size=72M -d display_errors=Off -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Videos remain private pending review. The automated checks cover decodability, browser-compatible codecs, resolution, audio levels, and mostly black video. To requeue an interrupted review, run `php artisan demo-videos:review <id>`.

## Tests and pilot walkthrough

Run `php vendor/bin/phpunit` using the configured in-memory SQLite database. Run `npm run build` to verify the frontend build.

Use a separate staging database, storage disk, and queue. Set `APP_ENV=staging` and `APP_DEBUG=false`, and generate route and config caches in that environment. The development routes are registered only when `APP_ENV=local`. Keep `RAZORPAY_ENABLED=false` for the teaching pilot. The Razorpay API routes and webhook require an explicit opt-in for payment testing. Before accepting real payments, resolve prices on the server and test payment verification.

1. Create a teacher and two students through the admin portal.
2. Sign in as the teacher, upload a PDF note and a real H.264/AAC MP4, and check that the worker approves the video.
3. Sign in as a student, preview and download the note, play the demo, and subscribe.
4. Schedule a class from the teacher portal and invite that subscriber. Verify that the student can join during the class window and that the second student cannot join. Confirm the external meeting link opens correctly.
