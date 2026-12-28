<?php
function zoom_enabled() { return defined('ZOOM_ACCOUNT_ID') && ZOOM_ACCOUNT_ID !== '' && ZOOM_CLIENT_ID !== '' && ZOOM_CLIENT_SECRET !== ''; }
function teams_enabled() { return defined('TEAMS_TENANT_ID') && TEAMS_TENANT_ID !== '' && TEAMS_CLIENT_ID !== '' && TEAMS_CLIENT_SECRET !== '' && TEAMS_ORGANIZER !== ''; }

function http_json($method, $url, array $headers, $body = null) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 25]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $r = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [$code, json_decode((string)$r, true) ?: [], $err];
}
function utc_iso(DateTime $d) { $c = clone $d; $c->setTimezone(new DateTimeZone('UTC')); return $c->format('Y-m-d\TH:i:s'); }

function zoom_create_meeting($topic, DateTime $start, $dur) {
    [$c, $j, $e] = http_json('POST', 'https://zoom.us/oauth/token?grant_type=account_credentials&account_id=' . urlencode(ZOOM_ACCOUNT_ID),
        ['Authorization: Basic ' . base64_encode(ZOOM_CLIENT_ID . ':' . ZOOM_CLIENT_SECRET), 'Content-Type: application/x-www-form-urlencoded']);
    if ($c !== 200 || empty($j['access_token'])) throw new Exception('فشل التوثيق مع Zoom: ' . ($j['reason'] ?? $e ?: $c));
    $user = defined('ZOOM_USER_ID') && ZOOM_USER_ID !== '' ? ZOOM_USER_ID : 'me';
    $body = json_encode(['topic' => $topic, 'type' => 2, 'start_time' => utc_iso($start) . 'Z', 'duration' => (int)$dur, 'timezone' => 'UTC',
        'settings' => ['waiting_room' => true, 'join_before_host' => false]]);
    [$c, $j, $e] = http_json('POST', 'https://api.zoom.us/v2/users/' . rawurlencode($user) . '/meetings',
        ['Authorization: Bearer ' . $j['access_token'], 'Content-Type: application/json'], $body);
    if ($c !== 201 || empty($j['join_url'])) throw new Exception('فشل إنشاء اجتماع Zoom: ' . ($j['message'] ?? $e ?: $c));
    return ['url' => $j['join_url'], 'id' => (string)($j['id'] ?? ''), 'password' => $j['password'] ?? null];
}

function teams_create_meeting($subject, DateTime $start, $dur) {
    [$c, $j, $e] = http_json('POST', 'https://login.microsoftonline.com/' . rawurlencode(TEAMS_TENANT_ID) . '/oauth2/v2.0/token',
        ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query(['client_id' => TEAMS_CLIENT_ID, 'client_secret' => TEAMS_CLIENT_SECRET, 'scope' => 'https://graph.microsoft.com/.default', 'grant_type' => 'client_credentials']));
    if ($c !== 200 || empty($j['access_token'])) throw new Exception('فشل التوثيق مع Microsoft: ' . ($j['error_description'] ?? $e ?: $c));
    $end = (clone $start)->modify('+' . (int)$dur . ' minutes');
    $body = json_encode(['subject' => $subject, 'start' => ['dateTime' => utc_iso($start), 'timeZone' => 'UTC'], 'end' => ['dateTime' => utc_iso($end), 'timeZone' => 'UTC'],
        'isOnlineMeeting' => true, 'onlineMeetingProvider' => 'teamsForBusiness']);
    [$c, $j, $e] = http_json('POST', 'https://graph.microsoft.com/v1.0/users/' . rawurlencode(TEAMS_ORGANIZER) . '/events',
        ['Authorization: Bearer ' . $j['access_token'], 'Content-Type: application/json'], $body);
    $url = $j['onlineMeeting']['joinUrl'] ?? '';
    if ($c !== 201 || $url === '') throw new Exception('فشل إنشاء اجتماع Teams: ' . ($j['error']['message'] ?? $e ?: $c));
    return ['url' => $url, 'id' => (string)($j['id'] ?? ''), 'password' => null];
}
