<?php

use App\Models\Intake;
use App\Models\User;
use App\Services\Intakes\IntakeStatusService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$intakeId = (int) ($argv[1] ?? 0);
$actorId = (int) ($argv[2] ?? 0);

if ($intakeId < 1 || $actorId < 1) {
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
