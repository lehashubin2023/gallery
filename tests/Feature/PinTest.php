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

    private function pin(string $title = 'Sunset', bool $ready = true): Pin
    {
        $pin = Pin::create(['title' => $title, 'date' => '2026-12-06']);
        $pin->images()->create(['name' => "image-{$pin->id}.jpg", 'position' => 1, 'is_minified' => $ready]);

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
        $this->pin('Sunset pending', false)->tags()->attach($tag);
        Pin::create(['title' => 'Sunset empty', 'date' => '2026-12-06']);
        $filters = ['tags' => [(string) $tag->id], 'search_query' => 'Sunset', 'sort_by' => 'asc'];

        $this->get(route('home', $filters))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('pins', 2)
            ->where('pins.0.id', $first->id)
            ->where('pins.1.id', $second->id)
            ->where('last', $second->id)
            ->where('filters', $filters)
            ->missing('images')
            ->missing('selected_tags'));

        $this->getJson(route('images.get-next', [...$filters, 'last' => $first->id]))
            ->assertOk()->assertJsonCount(1, 'pins')
            ->assertJsonPath('pins.0.id', $second->id)
            ->assertJsonPath('last', $second->id)
            ->assertJsonMissingPath('images');
    }

    public function test_pagination_is_stable_in_both_directions_and_ends_with_an_empty_page(): void
    {
        $ids = [];
        for ($i = 0; $i < 14; $i++) {
            $ids[] = $this->pin()->id;
        }
        foreach (['asc' => $ids, 'desc' => array_reverse($ids)] as $direction => $expected) {
            $first = $this->getJson(route('images.get-next', ['sort_by' => $direction]))->assertOk();
            $this->assertSame(array_slice($expected, 0, 12), array_column($first->json('pins'), 'id'));
            $next = $this->getJson(route('images.get-next', ['sort_by' => $direction, 'last' => $first->json('last')]))->assertOk();
            $this->assertSame(array_slice($expected, 12), array_column($next->json('pins'), 'id'));
            $this->getJson(route('images.get-next', ['sort_by' => $direction, 'last' => $next->json('last')]))
                ->assertExactJson(['pins' => [], 'last' => null]);
        }
    }

    public function test_gallery_cards_include_ordered_previews_for_every_photo(): void
    {
        $pin = $this->pin();
        $third = $pin->images()->create(['name' => 'third.jpg', 'position' => 3, 'is_minified' => false]);
        $second = $pin->images()->create(['name' => 'second.jpg', 'position' => 2, 'is_minified' => true]);
        $this->pin('Another card');
        Model::preventLazyLoading();

        try {
            $this->get(route('home', ['sort_by' => 'asc']))->assertOk()->assertInertia(fn (Assert $page) => $page
                ->has('pins.0.images', 3)
                ->where('pins.0.images.1.id', $second->id)
                ->where('pins.0.images.1.minified_url', $second->minified_url)
                ->where('pins.0.images.2.id', $third->id)
                ->where('pins.0.images.2.minified_url', $third->url));
            $this->getJson(route('images.get-next', ['sort_by' => 'asc']))->assertOk()
                ->assertJsonCount(3, 'pins.0.images')
                ->assertJsonPath('pins.0.images.1.id', $second->id)
                ->assertJsonPath('pins.0.images.2.minified_url', $third->url);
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
        $tag = Tag::factory()->create();
        $this->putJson(route('pins.edit', $pin), ['title' => 'Mountains', 'date' => '2026-11-30', 'tags' => [$tag->id]])
            ->assertCreated();
        $this->assertSame('Mountains', $pin->fresh()->title);
        $this->assertSame('2026-11-30', $pin->fresh()->date->toDateString());
        $this->assertSame([$tag->id], $pin->tags()->pluck('tags.id')->all());

        $this->putJson(route('pins.edit', $pin), ['date' => '2026-12-01'])->assertCreated();
        $this->assertSame('Mountains', $pin->fresh()->title);
        $this->assertSame('2026-12-01', $pin->fresh()->date->toDateString());
        $this->assertSame(0, $pin->tags()->count());

        $this->putJson(route('pins.edit', $pin), ['title' => null, 'tags' => []])->assertCreated();
        $this->assertNull($pin->fresh()->title);
        $this->assertSame(date('Y-m-d'), $pin->fresh()->date->toDateString());
        $this->assertSame(0, $pin->tags()->count());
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
}
