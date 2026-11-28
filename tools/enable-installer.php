<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$root = dirname(__DIR__);
$storage = $root.'/storage';
if (file_exists($root.'/.env') || file_exists($storage.'/installed.lock')) {
    fwrite(STDERR, "An existing configuration or installation lock prevents setup.\n");
    exit(1);
}
umask(0077);
$key = bin2hex(random_bytes(24));
$tmp = tempnam($storage, 'setup-');
file_put_contents($tmp, json_encode(['hash' => hash('sha256', $key), 'expires' => time() + 1800], JSON_THROW_ON_ERROR));
rename($tmp, $storage.'/installer.token');
echo "Open /install/ over HTTPS. The private setup key expires in 30 minutes.\n$key\n";
