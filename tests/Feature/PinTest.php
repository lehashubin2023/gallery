<?php

namespace Tests\Feature;

use App\Models\Pin;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection']);
        $this->withoutVite();
    }

    private function pin(string $title = 'Sunset'): Pin
    {
        $pin = Pin::create(['title' => $title, 'date' => '2026-12-06']);
        $pin->images()->create(['name' => "image-{$pin->id}.jpg", 'position' => 1]);

        return $pin;
    }

    public function test_home_returns_pins_and_nested_filters_and_next_page_uses_the_same_contract(): void
    {
        $tag = Tag::factory()->create();
        $otherTag = Tag::factory()->create();
        $first = $this->pin('Sunset coast');
        $second = $this->pin('Sunset mountains');
        $first->tags()->attach($tag);
        $second->tags()->attach($tag);
        $this->pin('Forest')->tags()->attach($tag);
        $this->pin('Sunset city')->tags()->attach($otherTag);
        Pin::create(['title' => 'Sunset empty', 'date' => '2026-12-06'])->tags()->attach($tag);
        $filters = ['tags' => [(string) $tag->id], 'search_query' => 'Sunset', 'sort_by' => 'asc'];

        $this->get(route('home', $filters))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('pins', 2)
            ->where('pins.0.id', $first->id)
            ->where('pins.1.id', $second->id)
            ->where('last', $second->id)
            ->where('filters', $filters)
            ->missing('images')
            ->missing('selected_tags'));

        $this->getJson(route('home.images', [...$filters, 'last' => $first->id]))
            ->assertOk()->assertJsonCount(1, 'pins')
            ->assertJsonPath('pins.0.id', $second->id)
            ->assertJsonPath('last', $second->id)
            ->assertJsonMissingPath('images');
    }

    public function test_tag_filter_requires_all_selected_tags_and_allows_extra_tags(): void
    {
        [$first, $second, $third] = Tag::factory()->count(3)->create();
        $this->pin()->tags()->attach($first);
        $this->pin()->tags()->attach($second);
        $both = $this->pin();
        $both->tags()->attach([$first->id, $second->id]);
        $all = $this->pin();
        $all->tags()->attach([$first->id, $second->id, $third->id]);

        $this->getJson(route('home.images', ['tags' => [$first->id, $second->id, $first->id]]))
            ->assertOk()->assertJsonCount(2, 'pins')
            ->assertJsonPath('pins.0.id', $all->id)
            ->assertJsonPath('pins.1.id', $both->id);
    }

    public function test_pagination_is_stable_in_both_directions_and_ends_with_an_empty_page(): void
    {
        $newest = $this->pin();
        $newest->update(['date' => '2026-12-07']);
        $ids = [];
        for ($i = 0; $i < 14; $i++) {
            $ids[] = $this->pin()->id;
        }
        $oldest = $this->pin();
        $oldest->update(['date' => '2026-12-05']);
        $ids = [$oldest->id, ...$ids, $newest->id];
        foreach (['asc' => $ids, 'desc' => array_reverse($ids)] as $direction => $expected) {
            $first = $this->getJson(route('home.images', ['sort_by' => $direction]))->assertOk();
            $this->assertSame(array_slice($expected, 0, 12), array_column($first->json('pins'), 'id'));
            $next = $this->getJson(route('home.images', ['sort_by' => $direction, 'last' => $first->json('last')]))->assertOk();
            $this->assertSame(array_slice($expected, 12), array_column($next->json('pins'), 'id'));
            $this->getJson(route('home.images', ['sort_by' => $direction, 'last' => $next->json('last')]))
                ->assertExactJson(['pins' => [], 'last' => null]);
        }
    }

    public function test_gallery_cards_include_ordered_originals_for_every_photo(): void
    {
        $pin = $this->pin();
        $third = $pin->images()->create(['name' => 'third.jpg', 'position' => 3]);
        $second = $pin->images()->create(['name' => 'second.jpg', 'position' => 2]);
        $this->pin('Another card');
        Model::preventLazyLoading();

        try {
            $this->get(route('home', ['sort_by' => 'asc']))->assertOk()->assertInertia(fn (Assert $page) => $page
                ->has('pins.0.images', 3)
                ->where('pins.0.images.1.id', $second->id)
                ->where('pins.0.images.1.url', $second->url)
                ->where('pins.0.images.2.id', $third->id)
                ->where('pins.0.images.2.url', $third->url));
            $this->getJson(route('home.images', ['sort_by' => 'asc']))->assertOk()
                ->assertJsonCount(3, 'pins.0.images')
                ->assertJsonPath('pins.0.images.1.id', $second->id)
                ->assertJsonPath('pins.0.images.2.url', $third->url);
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_pin_details_include_ordered_images_date_and_available_tags(): void
    {
        $pin = $this->pin();
        $third = $pin->images()->create(['name' => 'third.jpg', 'position' => 3]);
        $second = $pin->images()->create(['name' => 'second.jpg', 'position' => 2]);
        $tag = Tag::factory()->create();
        Tag::factory()->create();
        $pin->tags()->attach($tag);

        $this->getJson(route('pins.get', $pin))->assertOk()
            ->assertJsonPath('pin.title', 'Sunset')
            ->assertJsonPath('pin.date', '2026-12-06')
            ->assertJsonPath('pin.images.1.id', $second->id)
            ->assertJsonPath('pin.images.2.id', $third->id)
            ->assertJsonPath('pin.images.0.position', 1)
            ->assertJsonPath('pin.tags.0.id', $tag->id)
            ->assertJsonCount(2, 'tags');
    }

    public function test_pin_update_preserves_omitted_title_and_defaults_omitted_date_and_tags(): void
    {
        $pin = $this->pin();
        $imageIds = $pin->images()->pluck('id')->all();
        $tag = Tag::factory()->create();
        $this->putJson(route('pins.edit', $pin), ['title' => 'Mountains', 'date' => '2026-11-30', 'tags' => [$tag->id]])
            ->assertNoContent();
        $this->assertSame('Mountains', $pin->fresh()->title);
        $this->assertSame('2026-11-30', $pin->fresh()->date->toDateString());
        $this->assertSame([$tag->id], $pin->tags()->pluck('tags.id')->all());

        $this->putJson(route('pins.edit', $pin), ['date' => '2026-12-01'])->assertNoContent();
        $this->assertSame('Mountains', $pin->fresh()->title);
        $this->assertSame('2026-12-01', $pin->fresh()->date->toDateString());
        $this->assertSame(0, $pin->tags()->count());

        $this->putJson(route('pins.edit', $pin), ['title' => null, 'tags' => []])->assertNoContent();
        $this->assertNull($pin->fresh()->title);
        $this->assertSame(date('Y-m-d'), $pin->fresh()->date->toDateString());
        $this->assertSame(0, $pin->tags()->count());
        $this->assertSame($imageIds, $pin->images()->pluck('id')->all());
    }

    public function test_invalid_tag_and_date_return_validation_errors_without_partial_updates(): void
    {
        $pin = $this->pin();
        $tag = Tag::factory()->create();
        $pin->tags()->attach($tag);
        $this->putJson(route('pins.edit', $pin), ['title' => 'Changed', 'date' => '2026-02-31', 'tags' => [999999]])
            ->assertUnprocessable()->assertJsonValidationErrors(['date', 'tags.0']);
        $this->assertSame('Sunset', $pin->fresh()->title);
        $this->assertSame([$tag->id], $pin->tags()->pluck('tags.id')->all());
        $this->putJson(route('pins.edit', $pin), ['tags' => [$tag->id, $tag->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('tags.0');
    }

    public function test_invalid_filters_and_cursor_are_rejected(): void
    {
        $this->getJson(route('home.images', [
            'sort_by' => 'random',
            'tags' => ['invalid'],
            'last' => 'invalid',
            'search_query' => str_repeat('a', 256),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['sort_by', 'tags.0', 'last', 'search_query']);
    }
}
