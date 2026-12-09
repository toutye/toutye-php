<?php

// Send a real WhatsApp text and wait until it is delivered.
//
//   TOUTYE_API_KEY=... TOUTYE_TO=+2250700000000 php examples/send.php
//
// Optional: TOUTYE_BASE_URL (https://api.staging.toutye.com for staging), TOUTYE_FROM (the id of
// your number that sends; by default your first connected number), TOUTYE_TEXT.

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Toutye\Toutye;
use Toutye\ToutyeError;

$env = static fn (string $name): ?string => is_string($v = getenv($name)) && $v !== '' ? $v : null;

$toutye = new Toutye(null, ['baseUrl' => $env('TOUTYE_BASE_URL') ?? Toutye::DEFAULT_BASE_URL]);
$to = $env('TOUTYE_TO') ?? throw new RuntimeException('Set TOUTYE_TO to the recipient\'s phone, like +2250700000000.');
$from = $env('TOUTYE_FROM');
if ($from === null) {
    foreach ($toutye->numbers->list()['data'] as $n) {
        if ($n['status'] === 'connected' && !$n['paused']) {
            $from = $n['id'];
            break;
        }
    }
}
if ($from === null) {
    throw new RuntimeException('No connected number on this account.');
}

try {
    $sent = $toutye->messages->send(['from' => $from, 'to' => $to, 'type' => 'text', 'text' => ['body' => $env('TOUTYE_TEXT') ?? 'Hello from Toutye']]);
    echo "sent {$sent['id']}: {$sent['status']}\n";
    $status = $sent['status'];
    for ($i = 0; $i < 60 && !in_array($status, ['delivered', 'read', 'failed', 'cancelled'], true); $i++) {
        sleep(2);
        $m = $toutye->messages->get($sent['id']);
        if ($m['status'] !== $status) {
            $err = $m['error'] !== null ? " ({$m['error']['code']}: {$m['error']['message']})" : '';
            echo "{$m['id']}: {$m['status']}{$err}\n";
        }
        $status = $m['status'];
    }
    echo "final {$sent['id']}: {$status}\n";
} catch (ToutyeError $e) {
    fwrite(STDERR, $e::class . " {$e->status} {$e->errorCode}: {$e->getMessage()}\n");
    exit(1);
}
