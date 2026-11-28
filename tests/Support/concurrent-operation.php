<?php

use App\Domain\Loyalty;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing')) {
    exit(10);
}

[$file,$barrier,$slot,$operation,$userId,$branchId,$arg,$key] = $argv;
$user = User::findOrFail($userId);
file_put_contents($barrier.'/ready-'.$slot, 'ready');
$until = microtime(true) + 10;
while (! file_exists($barrier.'/go') && microtime(true) < $until) {
    usleep(10000);
}
if (! file_exists($barrier.'/go')) {
    exit(11);
}
try {
    $service = app(Loyalty::class);
    $result = $operation === 'redeem'
        ? $service->redeem($user, ['token' => $arg, 'branch_id' => $branchId, 'idempotency_key' => $key])
        : $service->award($user, ['membership_id' => $arg, 'amount' => 1, 'branch_id' => $branchId, 'idempotency_key' => $key]);
    echo json_encode(['status' => 200] + $result);
} catch (HttpExceptionInterface $e) {
    echo json_encode(['status' => $e->getStatusCode()]);
}
