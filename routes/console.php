<?php

use App\Jobs\ReviewDemoVideo;
use App\Models\DemoVideo;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('classes:remind-starts')->timezone('Asia/Kolkata')
    ->hourly()->between('09:00', '23:00')->withoutOverlapping();

Schedule::command('subscriptions:remind-expiry')->timezone('Asia/Kolkata')->hourly()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('portal:link-phone {email}', function () {
    $user = User::where('email', $this->argument('email'))->first();
    if (!$user) {
        $this->error('No account uses that email address.');
        return 1;
    }

    $phone = trim((string) $this->ask('Enter the account owner’s confirmed mobile number including its country code'));
    if (!preg_match('/\A\+[1-9][0-9]{7,14}\z/', $phone)) {
        $this->error('Enter an international mobile number such as +919876543210.');
        return 1;
    }

    try {
        $user->forceFill(['sign_in_phone' => $phone])->save();
    } catch (UniqueConstraintViolationException) {
        $this->error('That mobile number is already linked to another account.');
        return 1;
    }

    $this->info('Mobile number linked for SMS sign-in.');
    return 0;
})->purpose('Link a confirmed mobile number to an existing portal account');

Artisan::command('demo-videos:review {id}', function () {
    $video = DemoVideo::find($this->argument('id'));
    if (!$video || !in_array($video->review_status, [DemoVideo::PENDING, DemoVideo::REVIEW_FAILED, DemoVideo::MANUAL_REVIEW], true)) {
        $this->error('Choose a demo video with a pending, manual or unavailable review.');

        return 1;
    }

    $updated = DemoVideo::whereKey($video->id)
        ->where('review_status', $video->review_status)
        ->where('file_path', $video->file_path)
        ->update(['review_status' => DemoVideo::PENDING, 'review_message' => null]);
    if (! $updated) {
        $this->error('The recording or review decision changed. No job was queued.');

        return 1;
    }

    ReviewDemoVideo::dispatch($video->id, $video->file_path);
    $this->info('Demo video queued for review.');

    return 0;
})->purpose('Queue an existing demo video for a quality review');
