<?php

namespace Tests\Feature\Intakes;

use App\Enums\IntakeType;
use App\Models\Intake;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Process\Process;
use Tests\TransactionlessTestCase;

class ControlNumberConcurrencyTest extends TransactionlessTestCase
{
    #[Test]
    public function parallel_submits_issue_unique_contiguous_control_numbers(): void
    {
        if (config('database.default') !== 'mysql') {
            $this->markTestSkipped(
                'Control-number concurrency requires MySQL row locks; SQLite :memory: cannot share a database across processes.',
            );
        }

        $this->artisan('migrate:fresh');

        try {
            $user = userWithPermissions(['intakes.submit']);
            $intakes = Intake::factory()->count(8)->draft()->create([
                'intake_type' => IntakeType::GuaranteeLetter,
            ]);

            $this->assertSame(0, DB::transactionLevel());
            $this->assertCount(8, $intakes);

            $env = $this->childProcessEnv();

            $processes = $intakes->map(function (Intake $intake) use ($user, $env): Process {
                $process = new Process(
                    [PHP_BINARY, base_path('tests/Support/submit-intake.php'), (string) $intake->id, (string) $user->id],
                    base_path(),
                    $env,
                );
                $process->setTimeout(60);
                $process->start();

                return $process;
            });

            $processes->each(function (Process $process): void {
                $process->wait();
            });

            $failed = $processes->filter(fn (Process $process): bool => ! $process->isSuccessful());

            $this->assertSame(
                [],
                $failed->map(fn (Process $process): string => 'exit='.$process->getExitCode().' err='.$process->getErrorOutput().' out='.$process->getOutput())->all(),
            );

            $numbers = Intake::query()
                ->whereIn('id', $intakes->modelKeys())
                ->orderBy('control_number')
                ->pluck('control_number')
                ->all();

            $this->assertCount(8, $numbers);
            $this->assertCount(8, array_unique($numbers));

            $year = explode('-', (string) $numbers[0])[1] ?? '';
            $this->assertMatchesRegularExpression('/^\d{4}$/', $year);

            foreach ($numbers as $index => $number) {
                $this->assertSame('MED-'.$year.'-'.sprintf('%05d', $index + 1), $number);
            }
        } finally {
            $this->artisan('migrate:fresh');
        }
    }

    /**
     * @return array<string, string>
     */
    private function childProcessEnv(): array
    {
        $inherited = [];

        foreach (array_merge($_SERVER, $_ENV, getenv() ?: []) as $key => $value) {
            if (is_string($key) && (is_string($value) || is_numeric($value))) {
                $inherited[$key] = (string) $value;
            }
        }

        $mysql = config('database.connections.mysql');

        $inherited['APP_ENV'] = 'testing';
        $inherited['APP_KEY'] = (string) config('app.key');
        $inherited['DB_CONNECTION'] = 'mysql';
        $inherited['DB_HOST'] = (string) ($mysql['host'] ?? '127.0.0.1');
        $inherited['DB_PORT'] = (string) ($mysql['port'] ?? '3306');
        $inherited['DB_DATABASE'] = (string) ($mysql['database'] ?? '');
        $inherited['DB_USERNAME'] = (string) ($mysql['username'] ?? 'root');
        $inherited['DB_PASSWORD'] = (string) ($mysql['password'] ?? '');

        return $inherited;
    }
}
