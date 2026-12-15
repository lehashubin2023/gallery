<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\Pin;
use App\Models\Tag;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class PinEditingTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection', 'queue.default' => 'sync']);
        Storage::fake('public');
        $this->withoutVite();
    }

    private function image(Pin $pin, int $position): Image
    {
        $image = $pin->images()->create(['name' => "pin-{$pin->id}-{$position}.jpg", 'position' => $position]);
        Storage::disk('public')->put($image->name, 'original');

        return $image;
    }

    public function test_editor_saves_metadata_new_photos_and_cover_in_one_request(): void
    {
        $pin = Pin::create(['title' => 'Old', 'date' => '2026-01-01']);
        $first = $this->image($pin, 1);
        $second = $this->image($pin, 2);
        $tag = Tag::factory()->create();
        $this->post(route('pins.edit', $pin), [
            '_method' => 'PUT',
            'title' => 'New', 'date' => '2026-12-01', 'tags' => [$tag->id],
            'image_order' => [(string) $second->id, 'new:0', (string) $first->id],
            'images' => [UploadedFile::fake()->image('added.jpg')],
        ], ['Accept' => 'application/json'])->assertNoContent();

        $images = $pin->images()->get();
        $this->assertSame([1, 2, 3], $images->pluck('position')->all());
        $this->assertSame($second->id, $images[0]->id);
        $this->assertSame($first->id, $images[2]->id);
        $this->assertSame($second->id, $pin->mainImage->id);
        $this->assertSame('New', $pin->fresh()->title);
        $this->assertSame('2026-12-01', $pin->fresh()->date->toDateString());
        $this->assertSame([$tag->id], $pin->tags->modelKeys());
        Storage::disk('public')->assertExists($images[1]->name);
        $this->getJson(route('pins.get', $pin))->assertOk()->assertJsonPath('pin.images.0.url', $second->url);
    }

    public function test_uploads_keep_their_requested_positions_when_reordered(): void
    {
        $pin = Pin::create(['date' => '2026-01-01']);
        $existing = $this->image($pin, 1);
        $first = UploadedFile::fake()->image('first.jpg');
        $second = UploadedFile::fake()->image('second.jpg');

        $this->post(route('pins.edit', $pin), [
            '_method' => 'PUT',
            'image_order' => ['new:1', (string) $existing->id, 'new:0'],
            'images' => [$first, $second],
        ], ['Accept' => 'application/json'])->assertNoContent();

        $this->assertSame(
            [$second->hashName(), $existing->name, $first->hashName()],
            $pin->images()->pluck('name')->all(),
        );
    }

    public function test_missing_upload_in_order_is_rejected_before_updating_the_pin(): void
    {
        $pin = Pin::create(['title' => 'Old', 'date' => '2026-01-01']);
        $existing = $this->image($pin, 1);

        $this->post(route('pins.edit', $pin), [
            '_method' => 'PUT',
            'title' => 'Changed',
            'image_order' => ['new:0'],
            'images' => [UploadedFile::fake()->image('first.jpg'), UploadedFile::fake()->image('second.jpg')],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image_order');

        $this->assertSame('Old', $pin->fresh()->title);
        $this->assertSame([$existing->id], $pin->images()->pluck('id')->all());
        Storage::disk('public')->assertExists($existing->name);
    }

    public function test_out_of_range_upload_index_is_rejected_before_resolving_the_file(): void
    {
        $pin = Pin::create(['date' => '2026-01-01']);
        $existing = $this->image($pin, 1);

        $this->post(route('pins.edit', $pin), [
            '_method' => 'PUT',
            'image_order' => ['new:1'],
            'images' => [UploadedFile::fake()->image('first.jpg')],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image_order');

        $this->assertSame([$existing->id], $pin->images()->pluck('id')->all());
    }

    public function test_editor_removes_only_omitted_images_after_commit(): void
    {
        $pin = Pin::create(['date' => '2026-01-01']);
        $first = $this->image($pin, 1);
        $second = $this->image($pin, 2);
        $other = $this->image(Pin::create(['date' => '2026-01-01']), 1);
        $this->putJson(route('pins.edit', $pin), ['image_order' => [(string) $second->id]])->assertNoContent();
        $this->assertModelMissing($first);
        $this->assertSame(1, $second->fresh()->position);
        Storage::disk('public')->assertMissing($first->name);
        Storage::disk('public')->assertExists([$second->name, $other->name]);
    }

    public function test_invalid_orders_cannot_delete_or_steal_images(): void
    {
        $pin = Pin::create(['date' => '2026-01-01']);
        $image = $this->image($pin, 1);
        $other = $this->image(Pin::create(['date' => '2026-01-01']), 1);
        foreach ([[], [(string) $other->id], [(string) $image->id, (string) $image->id], ['new:0'], ['new:01']] as $order) {
            $this->putJson(route('pins.edit', $pin), ['title' => 'Changed', 'image_order' => $order])->assertUnprocessable();
        }
        $this->post(route('pins.edit', $pin), [
            '_method' => 'PUT', 'images' => [UploadedFile::fake()->image('extra.jpg')],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image_order');
        $this->assertModelExists($image);
        $this->assertModelExists($other);
        $this->assertNull($pin->fresh()->title);
        $this->assertDatabaseCount('images', 2);
    }

    public function test_limit_is_shared_by_home_upload_and_editor(): void
    {
        config(['gallery.max_images_per_pin' => 2]);
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('upload_limits.max_images', 2));
        $this->postJson(route('pins.create'), ['images' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg'), UploadedFile::fake()->image('3.jpg')]])
            ->assertUnprocessable()->assertJsonValidationErrors('images');
        $pin = Pin::create(['date' => '2026-01-01']);
        $first = $this->image($pin, 1);
        $second = $this->image($pin, 2);
        $this->post(route('pins.edit', $pin), [
            '_method' => 'PUT', 'image_order' => [(string) $first->id, (string) $second->id, 'new:0'],
            'images' => [UploadedFile::fake()->image('3.jpg')],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image_order');
        $this->assertDatabaseCount('images', 2);
    }

    public function test_failed_metadata_update_rolls_back_order_removals_and_new_files(): void
    {
        $pin = Pin::create(['title' => 'Old', 'date' => '2026-01-01']);
        $first = $this->image($pin, 1);
        $second = $this->image($pin, 2);
        Pin::updating(fn () => throw new RuntimeException('Update failed'));
        $this->withoutExceptionHandling();
        try {
            $this->post(route('pins.edit', $pin), [
                '_method' => 'PUT', 'title' => 'Changed',
                'image_order' => [(string) $second->id, 'new:0'],
                'images' => [UploadedFile::fake()->image('new.jpg')],
            ], ['Accept' => 'application/json']);
            $this->fail('The failed update must throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Update failed', $exception->getMessage());
        }
        $this->assertSame('Old', $pin->fresh()->title);
        $this->assertSame([$first->id, $second->id], $pin->images()->pluck('id')->all());
        $this->assertSame([1, 2], $pin->images()->pluck('position')->all());
        Storage::disk('public')->assertExists([$first->name, $second->name]);
        $this->assertCount(2, Storage::disk('public')->allFiles());
    }
}
