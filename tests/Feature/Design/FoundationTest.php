<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot open the table preview', function () {
    $this->get(route('design.foundation'))->assertRedirect(route('login'));
});

test('the table preview is sorted and paginated on the server', function () {
    $user = userWithPermissions(['dashboard.view', 'intakes.view']);

    $this->actingAs($user)
        ->get(route('design.foundation', [
            'status' => 'Draft',
            'sort' => 'amount',
            'direction' => 'asc',
            'per_page' => 12,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('design/foundation')
            ->where('meta.total', 18)
            ->where('meta.perPage', 12)
            ->where('meta.currentPage', 1)
            ->where('rows.0.status', 'Draft')
            ->where('rows.0.amount', 1000)
            ->where('tabCounts.Draft', 18)
            ->where('tabCounts.All', 1284)
        );
});

test('only drafts can be deleted from the table preview', function () {
    $user = userWithPermissions(['dashboard.view', 'intakes.delete']);

    $this->actingAs($user)
        ->from(route('design.foundation', ['status' => 'Draft']))
        ->post(route('design.foundation.destroy'), ['ids' => [1]])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->get(route('design.foundation', ['status' => 'Draft']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('meta.total', 17)
            ->where('tabCounts.Draft', 17)
        );

    $this->actingAs($user)
        ->from(route('design.foundation'))
        ->post(route('design.foundation.destroy'), ['ids' => [19]])
        ->assertSessionHasErrors('ids');
});

test('deleting from the table preview requires intakes.delete', function () {
    $user = userWithPermissions(['dashboard.view']);

    $this->actingAs($user)
        ->post(route('design.foundation.destroy'), ['ids' => [1]])
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/403')
            ->where('permission', 'intakes.delete')
        );
});

test('a user without intakes.view still receives the no access page for roles', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('roles.index'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('errors/403'));
});
