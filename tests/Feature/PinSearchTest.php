<?php

namespace Tests\Feature;

use App\Models\Pin;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PinSearchTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('pin-search');
        config([
            'scout.driver' => 'tntsearch',
            'scout.queue' => false,
            'scout.tntsearch.storage' => Storage::disk('pin-search')->path(''),
            'scout.tntsearch.fuzziness' => false,
        ]);
    }

    public function test_new_pin_index_supports_search_and_updates_title_after_commit(): void
    {
        $pin = Pin::create(['title' => 'Sunset', 'date' => '2026-12-06']);
        $pin->images()->create(['name' => 'sunset.jpg', 'position' => 1, 'is_minified' => true]);
        $this->getJson(route('images.get-next', ['search_query' => 'Sunset']))
            ->assertOk()->assertJsonPath('pins.0.id', $pin->id);
        $this->putJson(route('pins.edit', $pin), ['title' => 'Forest'])->assertCreated();
        $this->getJson(route('images.get-next', ['search_query' => 'Forest']))
            ->assertOk()->assertJsonPath('pins.0.id', $pin->id);
        $this->getJson(route('images.get-next', ['search_query' => 'Sunset']))
            ->assertOk()->assertJsonCount(0, 'pins');
    }

    public function test_rollback_does_not_change_search_index_or_index_a_discarded_pin(): void
    {
        $pin = Pin::create(['title' => 'Sunset', 'date' => '2026-12-06']);
        DB::beginTransaction();
        $pin->update(['title' => 'Forest']);
        Pin::create(['title' => 'Mountains', 'date' => '2026-12-06']);
        DB::rollBack();

        $this->assertSame([$pin->id], Pin::search('Sunset')->keys()->map(fn ($id) => (int) $id)->all());
        $this->assertSame([], Pin::search('Forest')->keys()->all());
        $this->assertSame([], Pin::search('Mountains')->keys()->all());
    }
}
