# seekhoza

A teacher-led learning portal. Teachers and students sign up, teachers share PDF notes and demo videos and schedule classes, and students browse curriculum and join invited sessions through external meeting links.

## Signup email verification

Student and teacher signup requires inbox access. Configure a delivery provider in the local .env file before registering users. For SMTP set MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_SCHEME and MAIL_FROM_ADDRESS using the provider's settings and a verified sender. Run `php artisan config:clear` after changing settings. The log and array mailers cannot deliver verification codes. Use a persistent cache shared by all web servers.

API clients first POST an email to `/api/register/code`, then include the six-digit string `email_code` with the same email in `/api/register`. Codes expire after ten minutes or five wrong attempts. Requesting a replacement takes a one-minute cooldown and invalidates the previous code.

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

For AI review, run `python scripts/install_review.py` before starting the worker (tested with Python 3.14 on Windows). Set DEMO_PYTHON to the Python executable if needed. Restart workers after changing configuration. Set DEMO_AI_REVIEW=false for manual-only approval.

New and replacement uploads at every fee level enter the review queue. FFmpeg checks playback, track coverage, volume, background noise and black frames. Technical failures return feedback to the teacher. For playable recordings, local OpenCV BRISQUE and Microsoft DNSMOS models sample three positions. The initial thresholds in config/demo-videos.php require median BRISQUE at most 55 and raw DNSMOS overall at least 3.0. Calibrate these on representative lessons. The models estimate recording quality only. They do not validate lesson accuracy, content safety or pricing.

Passing recordings are automatically published. Uncertain AI scores and processing errors stay unpublished for admin review. Admins can approve or reject pending demos in Demo videos. A completed manual decision takes precedence over a running job.

`composer dev` also starts the HLS encoding worker. Run `php artisan queue:work demo-video-streaming --queue=demo-video-streams` when managing workers separately. It needs FFmpeg with libx264 and write access to the same private storage as the web process. New uploads produce adaptive 360p, 480p, 720p, and 1080p HLS renditions, capped by the source dimensions. The player uses the original MP4 until a stream is ready and for older uploads without HLS.

Upload H.264 MP4 files up to 1 GB (1,000,000,000 bytes). Aim for 1 to 30 minutes, 500 MB, and 1080p. `composer dev` starts PHP with the upload settings below. On another web server, set `upload_max_filesize=1024M` and `post_max_size=1056M` in its PHP configuration and align any web server or proxy request limit. To start just the local PHP server, run the following commands:

```powershell
Set-Location public
php -d upload_max_filesize=1024M -d post_max_size=1056M -d upload_tmp_dir=../storage/app/private -d max_input_time=600 -d display_errors=Off -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

With JavaScript enabled, uploads of 16 MiB or more send up to three 8 MiB chunks at once. Retry from the same tab to keep the chunks that already reached the server. The web server needs concurrent request handling to benefit from parallel transfers. Keep the database worker on the `default` queue running so it can remove abandoned upload files.

Videos remain private pending review. The automated checks cover decodability, browser-compatible codecs, resolution, audio levels, and mostly black video. To requeue an interrupted review, run `php artisan demo-videos:review <id>`.

## Tests and pilot walkthrough

### Password recovery

Set `APP_URL` to the portal's public HTTPS URL and configure a delivery mailer and sender in deployed environments. Reset links use `APP_URL` and expire after 60 minutes. The local `log` mailer writes email content, including reset links, to the application log for development.

### Google Meet for regular live classes

Enable Google Calendar API in a Google Cloud project, configure the OAuth consent screen, and create a Web application OAuth client. Add the portal callback URL ending in `/teacher/google-calendar/callback` to the client's authorized redirect URIs. Set `GOOGLE_CALENDAR_CLIENT_ID` and `GOOGLE_CALENDAR_CLIENT_SECRET` in the portal deployment. Set `GOOGLE_CALENDAR_REDIRECT_URI` if the registered callback differs from `APP_URL` plus the callback path. When using Google's OAuth testing mode, add the pilot teachers as test users.

Run `php artisan migrate`. On **Teacher → Live classes**, select **Connect Google Calendar**, then choose **Create a Google Meet** when scheduling the class. Seekhoza creates the event in the teacher's primary calendar and updates or cancels it when the teacher changes the session in the portal. Students join from Seekhoza during the scheduled window, and the call opens in Google Meet. Seekhoza doesn't add Calendar guests automatically. Teachers manage admission in Meet. Existing links and marketplace batch meeting workflows use their original scheduling options.

### Contact-sharing controls

Class chat blocks detected contact details and external links. Chat attachments are unavailable, including historical chat attachments. Uploaded files remain on disk.

The live-class alert panels require a provider connector. The portal does not obtain captions from meeting URLs. The endpoint `POST /api/class-moderation/{provider}/{liveClass}/captions` accepts `zoom`, `google-meet`, and `teams` with a separate server-side bearer token for each provider. An authorized connector must verify the meeting and speaker against the scheduled class and send only the teacher's finalized segments with `segment_id`, `teacher_id`, and `text`. Enable only the providers you connect, and notify participants before processing captions.

Run `php artisan migrate` to create the alerts table. The portal stores the alert category, class, provider, and time without storing the caption text in the alerts table. Teacher and admin Live classes pages refresh alerts while open. Alerts are flags for review. This endpoint covers the regular Live classes schedule. Marketplace batch meetings use a separate schedule.

### Railway media smoke test

Attach a persistent volume to the **Laravel service** at `/app/storage/app/private` so uploads, streaming segments, PDFs, and chat files survive deploys. For a different mount path, set `PRIVATE_STORAGE_PATH` to the mount path for the web process and its queue workers. Do not mount media storage on the MySQL service. Size it for both the original uploads and their generated streaming files.

In a staging environment with a separate database and volume, upload a real H.264/AAC MP4, approve it, and play and seek within it as a student. Upload and open a note and a chat attachment. Redeploy the same build and repeat playback, seeking, and downloads without re-uploading the fixtures. Then test a missing source by restoring it through the teacher's **Demo videos** library and verify that the existing subscription still works after review. Use staging accounts and keep real payments disabled.

### Course marketplace

1. Sign in as admin and open **Marketplace**. Publish a curriculum using the board's source, academic session, class, subject, and syllabus.
2. Sign in as a teacher and open **Courses**. Submit a course and monthly fee, create a live batch, and add demos or notes. Use **Curriculum requests** if the syllabus is missing.
3. As admin, approve the course and each resource. The platform fee is calculated automatically.
4. Sign in as a student and open **Courses**. Save academic preferences, play a free approved demo, and start a test subscription for a batch. Check the payment receipt, subscriber notes, and join access when a scheduled session begins.

Teacher and admin dashboards include an **Earnings** page with captured marketplace transactions in the selected mode and a calculator. Seekhoza adds 10% of the listed teaching fee to the student’s price and deducts another 10% from the teacher’s share. For a ₹1,000 teaching fee, the student pays ₹1,100, the platform fee totals ₹200, and the teacher’s share before gateway charges is ₹900. The teacher share absorbs Razorpay fees, GST on those fees, and any configured additional charge. Admins can change the default estimates of 2% gateway fee, 18% GST on that fee, and ₹0 in other charges. Reported gateway fees and GST take precedence over estimates saved at checkout.

Students can choose **Subscribe** on an approved demo to review the monthly total and continue to **Razorpay Checkout**. Set `RAZORPAY_DEMO_TEST_KEY_ID` to a Razorpay `rzp_test_` key ID and set `RAZORPAY_DEMO_TEST_KEY_SECRET` to its matching secret in `.env`. A sandbox order includes the student’s platform fee and charges ₹0 in real money. Use `success@razorpay` for a successful UPI test. Sandbox checkout requires test credentials and an order total of at least ₹1. Verified test payments activate access and record the order price for earnings estimates.

Students see dashboard reminders starting seven days before expiry, with options to renew or reactivate eligible subscriptions. Verified manual renewals extend an active demo subscription from its existing expiry. The migration gives existing demo subscribers one month from the migration date.

### Teacher payouts

Teachers submit bank details under **Earnings → Payout details and statements**. Account details are encrypted with the Laravel application key and masked on dashboard pages. Preserve the application key with your deployment secrets. Admins can reveal details for verification or while a payout is processing after confirming their password. Account reveals and payout state changes are recorded in the payout audit table.

In **Admin → Monthly payouts**, verify the account against your bank or payout provider. Prepare one statement per teacher and closed billing month using a unique reconciliation reference from your live settlement records. Enter the gross amount, commission, fees, and deductions after checking for prior transfers. Seekhoza does not import amounts from its sandbox payments or earnings estimates. Approve the statement, select **Start manual transfer**, send the transfer externally, and record its final status and reference after the bank confirms it. A failed transfer can be approved again after the admin confirms that it failed and no payment remains pending.

Teachers can attach an optional syllabus PDF to a demo, and students can download it alongside the approved demo. Students can also upload a syllabus PDF under **Syllabus requests** for all teachers to review. The files are stored privately and downloads require portal access.

With `APP_ENV=local` and `RAZORPAY_ENABLED=false`, checkout simulates capture without credentials or money. For Razorpay Test Mode, set `RAZORPAY_ENABLED=true`, supply test credentials and a webhook secret, and point the provider's `payment.captured` webhook at `/api/razorpay/webhook`. In test mode the marketplace uses INR and requires a test key. Each payment snapshots the platform and teacher shares. The earnings ledger records shares of test payments, while teacher settlements and refunds require separate integration.

### Live Razorpay checkout

Both batch checkout and teacher demo subscriptions use one-time INR payments. Each renewal requires another payment. Keep sandbox orders on a separate database from production. Switching modes does not revoke existing student access.

1. Apply migrations using php artisan migrate --force. Existing orders are marked as test orders.
2. Configure the live Razorpay account for automatic capture. Subscribe to payment.captured at https://seekhoza.com/api/razorpay/webhook with a dedicated random signing secret.
3. In Railway's production service variables, set RAZORPAY_KEY_ID (rzp_live_ prefix), RAZORPAY_KEY_SECRET and RAZORPAY_WEBHOOK_SECRET. Keep the last two private. Set RAZORPAY_LIVE=true and RAZORPAY_ENABLED=true together when ready. Deploy this source revision with the settings and rebuild any cached routes and configuration.
4. Confirm that checkout shows the real charge and the correct price. Reconcile captured payments and successful webhook deliveries against the order records before fulfilling any missing access manually. The demo_test_checkout_orders table stores both modes for compatibility. Filter by is_live when reconciling.
5. To pause live orders, keep RAZORPAY_LIVE=true and set RAZORPAY_ENABLED=false. Keep the webhook secret configured for outstanding confirmations. Refunds and teacher disbursements are separate operations.

### Original teaching pilot

Run `php vendor/bin/phpunit` using the configured in-memory SQLite database. Run `npm run build` to verify the frontend build.

Use a separate staging database, storage disk, and queue. Set `APP_ENV=staging` and `APP_DEBUG=false`, and generate route and config caches in that environment. Keep `RAZORPAY_ENABLED=false` for the teaching pilot. The Razorpay API routes and webhook require an explicit opt-in for payment testing. Before accepting real payments, resolve prices on the server and test payment verification.

1. Create a teacher and two students through the admin portal.
2. Sign in as the teacher, upload a PDF note and a real H.264/AAC MP4, and check that the worker approves the video.
3. Sign in as a student, preview and download the note, play the demo, and subscribe.
4. Schedule a class from the teacher portal and invite that subscriber. Verify that the student can join during the class window and that the second student cannot join. Confirm the external meeting link opens correctly.
