# Laravel Test

A teacher-led learning portal. Teachers and students sign up, teachers share PDF notes and demo videos and schedule classes, and students browse curriculum and join invited sessions through external meeting links.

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

Teachers and students create accounts at `/register` by choosing their role. Students choose a class and can optionally choose one of its subjects. Teachers can choose their teaching subject during signup. Students can request curriculum materials from their dashboard, and admins can review and update them under **Student requests**. Curriculum writes through the API require an admin's Sanctum token. Authenticated curriculum reads retain their existing access rules.

The student, teacher, and admin web portals use the account password with either the account email or a linked mobile number. The portal operator can link a mobile number with `php artisan portal:link-phone user@example.com` and enter the number with its country code at the prompt.

## Demo video reviews

`composer dev` starts a dedicated review worker. To run one separately, use `php artisan queue:work --queue=demo-video-reviews --sleep=1`. The worker and web process must share the private storage disk. Set `FFMPEG_BINARY` and `FFPROBE_BINARY` to absolute executable paths if the binaries are outside their PATH. Keep the queue retry interval above the 270-second job timeout.

For monthly teaching fees below ₹500 per student, automatic review is queued immediately after upload with a five-minute decision target. Fees of ₹500 or more require admin approval. If the checks cannot finish, an admin can review the video manually. The worker skips videos an admin has already decided on. Meeting the target depends on worker availability, queue depth, and processing speed.

`composer dev` also starts the HLS encoding worker. Run `php artisan queue:work demo-video-streaming --queue=demo-video-streams` when managing workers separately. It needs FFmpeg with libx264 and write access to the same private storage as the web process. New uploads produce adaptive 360p, 480p, 720p, and 1080p HLS renditions, capped by the source dimensions. The player uses the original MP4 until a stream is ready and for older uploads without HLS.

Upload H.264 MP4 files up to 1 GB (1,000,000,000 bytes). Aim for 1 to 30 minutes, 500 MB, and 1080p. `composer dev` starts PHP with the upload settings below. On another web server, set `upload_max_filesize=1024M` and `post_max_size=1056M` in its PHP configuration and align any web server or proxy request limit. To start just the local PHP server, run the following commands:

```powershell
Set-Location public
php -d upload_max_filesize=1024M -d post_max_size=1056M -d upload_tmp_dir=../storage/app/private -d max_input_time=600 -d display_errors=Off -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

With JavaScript enabled, uploads of 16 MiB or more send up to three 8 MiB chunks at once. Retry from the same tab to keep the chunks that already reached the server. The web server needs concurrent request handling to benefit from parallel transfers. Keep the database worker on the `default` queue running so it can remove abandoned upload files.

Videos remain private pending review. The automated checks cover decodability, browser-compatible codecs, resolution, audio levels, and mostly black video. To requeue an interrupted review, run `php artisan demo-videos:review <id>`.

## Tests and pilot walkthrough

### Railway media smoke test

Attach a persistent volume to the **Laravel service** at `/app/storage/app/private` so uploads, streaming segments, PDFs, and chat files survive deploys. For a different mount path, set `PRIVATE_STORAGE_PATH` to the mount path for the web process and its queue workers. Do not mount media storage on the MySQL service. Size it for both the original uploads and their generated streaming files.

In a staging environment with a separate database and volume, upload a real H.264/AAC MP4, approve it, and play and seek within it as a student. Upload and open a note and a chat attachment. Redeploy the same build and repeat playback, seeking, and downloads without re-uploading the fixtures. Then test a missing source by restoring it through the teacher's **Demo videos** library and verify that the existing subscription still works after review. Use staging accounts and keep real payments disabled.

### Course marketplace

1. Sign in as admin and open **Marketplace**. Publish a curriculum using the board's source, academic session, class, subject, and syllabus.
2. Sign in as a teacher and open **Courses**. Submit a course and monthly fee, create a live batch, and add demos or notes. Use **Curriculum requests** if the syllabus is missing.
3. As admin, approve the course, set its commission, and approve each resource. The default platform share is 20%.
4. Sign in as a student and open **Courses**. Save academic preferences, play a free approved demo, and start a test subscription for a batch. Check the payment receipt, subscriber notes, and join access when a scheduled session begins.

Teacher and admin dashboards include an **Earnings** page with captured marketplace test transactions and a calculator. New payments use an 80% teacher and 20% platform split before fees. The teacher share absorbs Razorpay fees, GST on those fees, and any configured additional charge. Admins can change the default estimates of 2% gateway fee, 18% GST on that fee, and ₹0 in other charges. Reported gateway fees and GST take precedence over estimates saved at checkout. Free demo subscriptions do not create payment or payout records.

Students can choose **Subscribe** on an approved demo to review the listed monthly fee and continue to **Razorpay Checkout**. Set `RAZORPAY_DEMO_TEST_KEY_ID` to a Razorpay `rzp_test_` key ID and set `RAZORPAY_DEMO_TEST_KEY_SECRET` to its matching secret in `.env`. The sandbox order uses the listed fee with ₹0 charged in real money. Use `success@razorpay` for a successful UPI test. Free signup is available when test credentials are missing or the listed fee is below ₹1. Verified test payments activate access and record the order price for earnings estimates.

With `APP_ENV=local` and `RAZORPAY_ENABLED=false`, checkout simulates capture without credentials or money. For Razorpay Test Mode, set `RAZORPAY_ENABLED=true`, supply test credentials and a webhook secret, and point the provider's `payment.captured` webhook at `/api/razorpay/webhook`. The marketplace uses INR and requires a test key. Each payment snapshots the platform and teacher shares. The earnings ledger records shares of test payments, while teacher settlements and refunds require separate integration.

### Original teaching pilot

Run `php vendor/bin/phpunit` using the configured in-memory SQLite database. Run `npm run build` to verify the frontend build.

Use a separate staging database, storage disk, and queue. Set `APP_ENV=staging` and `APP_DEBUG=false`, and generate route and config caches in that environment. Keep `RAZORPAY_ENABLED=false` for the teaching pilot. The Razorpay API routes and webhook require an explicit opt-in for payment testing. Before accepting real payments, resolve prices on the server and test payment verification.

1. Create a teacher and two students through the admin portal.
2. Sign in as the teacher, upload a PDF note and a real H.264/AAC MP4, and check that the worker approves the video.
3. Sign in as a student, preview and download the note, play the demo, and subscribe.
4. Schedule a class from the teacher portal and invite that subscriber. Verify that the student can join during the class window and that the second student cannot join. Confirm the external meeting link opens correctly.
