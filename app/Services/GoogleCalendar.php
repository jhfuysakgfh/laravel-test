<?php

namespace App\Services;

use App\Models\GoogleCalendarConnection;
use DateTimeInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GoogleCalendar
{
    private const EVENTS = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';

    private const TOKEN = 'https://oauth2.googleapis.com/token';

    public function configured(): bool
    {
        return filled(config('services.google_calendar.client_id')) && filled(config('services.google_calendar.client_secret'));
    }

    public function consentUrl(string $state, string $verifier): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google_calendar.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid https://www.googleapis.com/auth/calendar.events.owned',
            'access_type' => 'offline',
            'prompt' => 'consent select_account',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $code, string $verifier): array
    {
        $tokens = $this->tokens([
            'grant_type' => 'authorization_code', 'code' => $code,
            'redirect_uri' => $this->redirectUri(), 'code_verifier' => $verifier,
        ]);
        $profile = $this->request($tokens['access_token'], 'GET', 'https://openidconnect.googleapis.com/v1/userinfo')->json();
        if (!is_string($profile['sub'] ?? null) || $profile['sub'] === '') {
            throw new GoogleMeetUnavailable('Google did not confirm the connected account. Connect your account again.');
        }

        return ['subject' => $profile['sub'], 'refresh_token' => $tokens['refresh_token'] ?? null];
    }

    public function createMeeting(GoogleCalendarConnection $connection, string $topic, DateTimeInterface $start, DateTimeInterface $end): array
    {
        $token = $this->accessToken($connection);
        $eventId = bin2hex(random_bytes(16));
        $url = self::EVENTS.'/'.$eventId;

        try {
            $event = $this->request($token, 'POST', self::EVENTS.'?conferenceDataVersion=1', $this->times($start, $end) + [
                'id' => $eventId,
                'summary' => $topic,
                'conferenceData' => ['createRequest' => [
                    'requestId' => $eventId,
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                ]],
            ])->json();

            // Google creates the conference asynchronously. Check the event before saving a join link.
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $meetingUrl = $event['hangoutLink'] ?? collect($event['conferenceData']['entryPoints'] ?? [])
                    ->firstWhere('entryPointType', 'video')['uri'] ?? null;
                if (is_string($meetingUrl) && preg_match('~\Ahttps://meet\.google\.com/[a-z]{3}-[a-z]{4}-[a-z]{3}\z~', $meetingUrl)) {
                    return ['google_calendar_event_id' => $eventId, 'meeting_url' => $meetingUrl];
                }
                if (($event['conferenceData']['createRequest']['status']['statusCode'] ?? null) !== 'pending') {
                    break;
                }
                if ($attempt < 4) {
                    usleep(400_000);
                    $event = $this->request($token, 'GET', $url)->json();
                }
            }
        } catch (GoogleMeetUnavailable $exception) {
            $this->discardMeeting($token, $eventId);
            throw $exception;
        }

        $this->discardMeeting($token, $eventId);
        throw new GoogleMeetUnavailable('Google Meet did not finish creating the meeting. Try again or add a meeting link.');
    }

    public function moveMeeting(GoogleCalendarConnection $connection, string $eventId, DateTimeInterface $start, DateTimeInterface $end): void
    {
        $this->request($this->accessToken($connection), 'PATCH', self::EVENTS.'/'.rawurlencode($eventId).'?conferenceDataVersion=1', $this->times($start, $end));
    }

    public function cancelMeeting(GoogleCalendarConnection $connection, string $eventId): void
    {
        $this->request($this->accessToken($connection), 'DELETE', self::EVENTS.'/'.rawurlencode($eventId), allowMissing: true);
    }

    private function discardMeeting(string $token, string $eventId): void
    {
        try {
            $this->request($token, 'DELETE', self::EVENTS.'/'.$eventId, allowMissing: true);
        } catch (GoogleMeetUnavailable) {
            logger()->warning('Could not confirm cleanup of an unlinked Google Calendar event.');
        }
    }

    private function accessToken(GoogleCalendarConnection $connection): string
    {
        return $this->tokens(['grant_type' => 'refresh_token', 'refresh_token' => $connection->refresh_token])['access_token'];
    }

    private function tokens(array $grant): array
    {
        try {
            $response = Http::asForm()->acceptJson()->connectTimeout(3)->timeout(8)->post(self::TOKEN, $grant + [
                'client_id' => config('services.google_calendar.client_id'),
                'client_secret' => config('services.google_calendar.client_secret'),
            ]);
        } catch (ConnectionException) {
            throw new GoogleMeetUnavailable('Google is temporarily unreachable. Try again.');
        }

        $tokens = $response->json();
        if (!$response->successful() || !is_string($tokens['access_token'] ?? null) || $tokens['access_token'] === '') {
            throw new GoogleMeetUnavailable('Could not authorize Google Calendar. Reconnect your Google account and try again.');
        }

        return $tokens;
    }

    private function request(string $token, string $method, string $url, array $json = [], bool $allowMissing = false): Response
    {
        try {
            $response = Http::withToken($token)->acceptJson()->connectTimeout(3)->timeout(8)
                ->send($method, $url, $json === [] ? [] : ['json' => $json]);
        } catch (ConnectionException) {
            throw new GoogleMeetUnavailable('Google Calendar did not respond. Try again.');
        }
        if (!$response->successful() && !($allowMissing && in_array($response->status(), [404, 410], true))) {
            throw new GoogleMeetUnavailable('Google Calendar could not complete the change. Check your connection and the Calendar event, then try again.');
        }

        return $response;
    }

    private function times(DateTimeInterface $start, DateTimeInterface $end): array
    {
        return ['start' => ['dateTime' => $start->format(DATE_ATOM)], 'end' => ['dateTime' => $end->format(DATE_ATOM)]];
    }

    private function redirectUri(): string
    {
        return config('services.google_calendar.redirect_uri')
            ?: rtrim(config('app.url'), '/').route('teacher.google-calendar.callback', absolute: false);
    }
}
