<?php

namespace Database\Seeders;

use App\Models\Assistance;
use Illuminate\Database\Seeder;

class AssistanceSeeder extends Seeder
{
    /**
     * Seed assistance categories used by the old AMS intake form.
     *
     * `description` stores the exact visibility tokens from PARITY_REFERENCE
     * (`hospital`, `medicine`, `laboratories`, `dialysis`, `burial`, `fire`,
     * `disaster`). Assessment templates keep `$gender`, `$relationship`, and
     * `$bill` placeholders verbatim for the later assessment-text service.
     *
     * The Hospital Bill wording is the old AMS seeder template, with `$amount`
     * stored as `$bill` so it matches `IntakeService::formatAssessment`.
     */
    public function run(): void
    {
        foreach ($this->assistances() as $assistance) {
            Assistance::withTrashed()->updateOrCreate(
                ['slug' => $assistance['slug']],
                [
                    'name' => $assistance['name'],
                    'description' => $assistance['description'],
                    'problem_presented' => $assistance['problem_presented'],
                ],
            );
        }
    }

    /**
     * @return list<array{name: string, slug: string, description: string, problem_presented: string}>
     */
    private function assistances(): array
    {
        return [
            [
                'name' => 'Hospital Bill',
                'slug' => 'hospital',
                'description' => 'hospital',
                'problem_presented' => 'The client is in need of financial/medical assistance for the payment of the Hospital Bill for $gender $relationship. Patient is admitted at $location due to $illness. The Family’s source of income is not enough to pay the remaining bill amounting to $bill.',
            ],
            [
                'name' => 'Medicine',
                'slug' => 'medicine',
                'description' => 'medicine',
                'problem_presented' => 'The client is in need of medical assistance |or| due to $illness.',
            ],
            [
                'name' => 'Laboratories',
                'slug' => 'laboratories',
                'description' => 'laboratories',
                'problem_presented' => 'The client is in need of financial/medical assistance for $gender $relationship laboratory procedure ($procedure) due to $illness.',
            ],
            [
                'name' => 'Dialysis',
                'slug' => 'dialysis',
                'description' => 'dialysis',
                'problem_presented' => 'The client is in need of financial/medical assistance for $gender $relationship dialysis treatment due to $illness.',
            ],
            [
                'name' => 'Burial Assistance',
                'slug' => 'burial',
                'description' => 'burial',
                'problem_presented' => 'The client is in need of burial assistance for $gender $relationship $deceased. Cause of death: $reason. Date of incident: $date. The remaining bill amounting to $bill cannot be paid by the family.',
            ],
            [
                'name' => 'Fire Incident',
                'slug' => 'fire',
                'description' => 'fire',
                'problem_presented' => 'The client is in need of assistance for $gender $relationship due to a fire incident on $date. Belongings damaged/lost: $items.',
            ],
            [
                'name' => 'Disaster',
                'slug' => 'disaster',
                'description' => 'disaster',
                'problem_presented' => 'The client is in need of assistance for $gender $relationship due to a disaster on $date at $time caused by $cause.',
            ],
        ];
    }
}
