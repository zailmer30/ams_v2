<?php

namespace App\Http\Controllers;

use App\Models\Payee;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('welcome', [
            'partners' => $this->partners(),
        ]);
    }

    /**
     * Active hospital and funeral-home payees. Signatory names stay off this public page.
     *
     * @return list<array{id: string, name: string, title: string|null, address: string|null, type: string, logo_url: string|null}>
     */
    private function partners(): array
    {
        $partners = [];

        $rows = Payee::query()
            ->where('is_active', true)
            ->whereIn('payee_type', Payee::TYPES)
            ->orderBy('name')
            ->get(['id', 'name', 'title', 'address', 'payee_type', 'logo_path']);

        foreach ($rows as $payee) {
            if (! is_string($payee->payee_type)) {
                continue;
            }

            $partners[] = [
                'id' => $payee->id,
                'name' => $payee->name,
                'title' => $payee->title,
                'address' => $payee->address,
                'type' => $payee->payee_type,
                'logo_url' => $payee->logoUrl(),
            ];
        }

        return $partners;
    }
}
