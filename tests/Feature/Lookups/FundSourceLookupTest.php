<?php

use App\Models\AuditLog;
use App\Models\FundSource;
use App\Models\Intake;
use App\Services\Intakes\FundSourceTotals;
use Illuminate\Support\Carbon;

test('fund source index is searchable and filterable', function () {
    $user = userWithPermissions(['fund_sources.view']);
    $match = FundSource::factory()->create([
        'title' => 'General Fund',
        'code' => 'GF',
    ]);
    FundSource::factory()->create([
        'title' => 'Special Purpose',
        'code' => 'SP',
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->get(route('fund-sources.index', ['search' => 'General']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('fund-sources/index')
            ->has('fundSources.data', 1)
            ->where('fundSources.data.0.id', $match->id)
            ->where('filters.search', 'General')
            ->where('filters.per_page', 15)
            ->where('totalsCaption', 'Approved and released')
            ->has('totals.year')
            ->has('totals.total')
            ->has('totals.items')
        );

    $this->actingAs($user)
        ->get(route('fund-sources.index', ['status' => 'deactivated']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('fundSources.data', 1)
            ->where('fundSources.data.0.code', 'SP')
            ->where('filters.status', 'deactivated')
        );
});

test('fund source yearly totals match approved and released amounts and omit budget fields', function () {
    $user = userWithPermissions(['fund_sources.view']);
    $source = FundSource::factory()->create([
        'title' => 'General Fund',
        'code' => 'GF',
    ]);
    Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '250.00',
        'approved_at' => Carbon::parse('2026-06-15 08:00:00', 'Asia/Manila'),
    ]);
    Intake::factory()->draft()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '999.00',
    ]);

    $expected = app(FundSourceTotals::class)->forYear(2026);

    $this->actingAs($user)
        ->get(route('fund-sources.index', ['year' => 2026]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.year', 2026)
            ->where('totals.year', 2026)
            ->where('totals.total', $expected['total'])
            ->where('totals.items.0.id', $source->id)
            ->where('totals.items.0.amount', $expected['items'][0]['amount'])
            ->where('totalsCaption', 'Approved and released')
            ->missing('totals.budget')
            ->missing('totals.percent')
            ->missing('totals.items.0.share')
            ->missing('totals.items.0.budget')
        );
});

test('an invalid fund source year falls back to the current manila year', function () {
    $user = userWithPermissions(['fund_sources.view']);
    $year = app(FundSourceTotals::class)->currentYear();

    $this->actingAs($user)
        ->get(route('fund-sources.index', ['year' => 1990]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('filters.year', $year));
});

test('a view-only user cannot create or change a fund source', function () {
    $user = userWithPermissions(['fund_sources.view']);
    $source = FundSource::factory()->create();

    $this->actingAs($user)
        ->post(route('fund-sources.store'), [
            'title' => 'Blocked Fund',
            'code' => 'BLK',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('fund-sources.update', $source), [
            'title' => 'Blocked Fund',
            'code' => 'BLK',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('fund-sources.deactivate', $source))
        ->assertForbidden();
});

test('managing a fund source writes audit rows and rejects a duplicate code', function () {
    $user = userWithPermissions(['fund_sources.view', 'fund_sources.manage']);
    FundSource::factory()->create(['code' => 'GF', 'title' => 'General Fund']);

    $this->actingAs($user)
        ->post(route('fund-sources.store'), [
            'title' => 'Calamity Fund',
            'code' => 'cf',
        ])
        ->assertRedirect(route('fund-sources.index'));

    $created = FundSource::query()->where('code', 'CF')->firstOrFail();

    expect($created->title)->toBe('Calamity Fund')
        ->and($created->is_active)->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $user->id,
        'action' => 'fund_source.created',
        'subject_type' => $created->getMorphClass(),
        'subject_id' => $created->id,
    ]);

    $this->actingAs($user)
        ->from(route('fund-sources.index'))
        ->post(route('fund-sources.store'), [
            'title' => 'Another Fund',
            'code' => 'GF',
        ])
        ->assertRedirect(route('fund-sources.index'))
        ->assertSessionHasErrors('code');

    $this->actingAs($user)
        ->put(route('fund-sources.update', $created), [
            'title' => 'Calamity Assistance',
            'code' => 'CF',
        ])
        ->assertRedirect(route('fund-sources.index'));

    expect($created->refresh()->title)->toBe('Calamity Assistance');

    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $user->id,
        'action' => 'fund_source.updated',
        'subject_id' => $created->id,
    ]);
});

test('an unused fund source is soft-deleted and one in use is only deactivated', function () {
    $user = userWithPermissions(['fund_sources.manage']);
    $unused = FundSource::factory()->create();
    $used = FundSource::factory()->create();
    $intake = Intake::factory()->create(['fund_source_id' => $used->id]);
    $intake->delete();

    $this->actingAs($user)
        ->post(route('fund-sources.deactivate', $unused))
        ->assertRedirect(route('fund-sources.index'));

    expect(FundSource::query()->find($unused->id))->toBeNull()
        ->and(FundSource::withTrashed()->find($unused->id)?->trashed())->toBeTrue();

    $this->actingAs($user)
        ->post(route('fund-sources.deactivate', $used))
        ->assertRedirect(route('fund-sources.index'));

    $used->refresh();

    expect($used->is_active)->toBeFalse()
        ->and($used->trashed())->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'fund_source.deactivated',
        'subject_id' => $used->id,
        'actor_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->post(route('fund-sources.reactivate', $used))
        ->assertRedirect(route('fund-sources.index'));

    expect($used->refresh()->is_active)->toBeTrue();

    expect(AuditLog::query()->where('action', 'fund_source.reactivated')->where('subject_id', $used->id)->exists())->toBeTrue();
});
