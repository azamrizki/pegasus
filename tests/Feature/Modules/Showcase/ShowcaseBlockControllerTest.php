<?php

use App\Models\Operator;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-12-07 12:00:00');
});

describe('index', function () {
    it('shows the blocks page with the figures of the dashboard stat cards', function () {
        $this->actingAs(Operator::factory()->withPermissions(['showcase.read'])->create());

        $this->get(route('showcase.blocks'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Showcase::Blocks')
                ->has('stats.deposits', fn (Assert $figure) => $figure->hasAll(['amount', 'count', 'previous']))
                ->has('stats.withdrawals')
                ->has('stats.net')
                ->has('stats.pending'));
    });

    it('refuses an operator without showcase.read', function () {
        $this->actingAs(Operator::factory()->create());

        $this->get(route('showcase.blocks'))->assertForbidden();
    });
});
