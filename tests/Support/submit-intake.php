<?php

use App\Models\Intake;
use App\Models\User;
use App\Services\Intakes\IntakeStatusService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$intakeId = strtolower((string) ($argv[1] ?? ''));
$actorId = strtolower((string) ($argv[2] ?? ''));

if (! Str::isUlid($intakeId) || ! Str::isUlid($actorId)) {
    fwrite(STDERR, "Usage: submit-intake.php {intakeId} {actorId}\n");
    exit(1);
}

try {
    $updated = $app->make(IntakeStatusService::class)->submit(
        Intake::query()->findOrFail($intakeId),
        User::query()->findOrFail($actorId),
    );

    fwrite(STDOUT, $updated->id.' '.$updated->control_number.PHP_EOL);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
}
