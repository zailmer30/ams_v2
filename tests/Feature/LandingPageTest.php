<?php

use App\Models\Payee;
use Illuminate\Support\Facades\Storage;

test('the public landing lists active hospital and funeral payees only', function () {
    $hospital = Payee::factory()->create([
        'name' => 'Digos Doctors Hospital',
        'title' => 'DDH',
        'address' => 'Rizal Avenue, Digos City',
        'payee_type' => 'hospital',
        'is_active' => true,
        'signatory_name' => 'Should Stay Private',
    ]);

    Payee::factory()->create([
        'name' => 'Closed Funeral Home',
        'payee_type' => 'burial',
        'is_active' => false,
    ]);

    $removed = Payee::factory()->create([
        'name' => 'Removed Hospital',
        'payee_type' => 'hospital',
        'is_active' => true,
    ]);
    $removed->delete();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('welcome')
            ->has('partners', 1)
            ->where('partners.0.id', $hospital->id)
            ->where('partners.0.name', 'Digos Doctors Hospital')
            ->where('partners.0.title', 'DDH')
            ->where('partners.0.address', 'Rizal Avenue, Digos City')
            ->where('partners.0.type', 'hospital')
            ->where('partners.0.logo_url', null)
            ->missing('partners.0.signatory_name')
            ->missing('partners.0.logo_path'));
});

test('the public landing shows only a stored partner logo', function () {
    Storage::fake('public');

    Storage::disk('public')->put('payee-logos/ddh.png', 'logo');
    $hospital = Payee::factory()->create([
        'name' => 'Digos Doctors Hospital',
        'payee_type' => 'hospital',
        'is_active' => true,
        'logo_path' => 'payee-logos/ddh.png',
    ]);

    Payee::factory()->create([
        'name' => 'Outside Logo',
        'payee_type' => 'hospital',
        'is_active' => true,
        'logo_path' => 'https://evil.example/logo.png',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('partners', 2)
            ->where('partners.0.id', $hospital->id)
            ->where('partners.0.logo_url', '/storage/payee-logos/ddh.png')
            ->where('partners.1.name', 'Outside Logo')
            ->where('partners.1.logo_url', null)
            ->missing('partners.0.logo_path'));
});
