<?php

namespace Tests\Feature;

use App\Actions\CreatePin;
use App\Actions\DeletePin;
use App\DTOs\CreatePinDTO;
use App\Models\Image;
use App\Models\Pin;
use App\Models\Tag;
use Illuminate\Database\DeadlockException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PinStorageTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection', 'scout.queue' => false, 'queue.default' => 'sync', 'filesystems.default' => 'local']);
        Storage::fake('public');
    }

    private function image(Pin $pin, int $position): Image
    {
        $image = $pin->images()->create(['name' => "pin-{$pin->id}-{$position}.jpg", 'position' => $position]);
        Storage::disk('public')->put($image->name, 'original');

        return $image;
    }

    public function test_each_upload_creates_one_pin_with_metadata_and_ordered_images(): void
    {
        $tag = Tag::factory()->create();
        $this->postJson(route('pins.create'), [
            'images' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')],
            'title' => 'Coast',
            'date' => '2026-11-30',
            'tags' => [(string) $tag->id],
        ])->assertCreated();
        $this->assertDatabaseCount('pins', 1);
        $firstPin = Pin::firstOrFail();
        $this->assertSame('Coast', $firstPin->title);
        $this->assertSame('2026-11-30', $firstPin->date->toDateString());
        $this->assertSame([$tag->id], $firstPin->tags->modelKeys());
        $this->assertSame([1, 2], $firstPin->images->pluck('position')->all());

        $this->postJson(route('pins.create'), [
            'images' => [UploadedFile::fake()->image('three.jpg'), UploadedFile::fake()->image('four.jpg'), UploadedFile::fake()->image('five.jpg')],
        ])->assertCreated();
        $this->assertDatabaseCount('pins', 2);
        $this->assertDatabaseCount('images', 5);
        $pin = Pin::orderByDesc('id')->firstOrFail();
        $this->assertSame([1, 2, 3], $pin->images->pluck('position')->all());
        $this->assertSame($pin->images->first()->id, $pin->mainImage->id);
        $this->assertSame(date('Y-m-d'), $pin->date->toDateString());
        $this->assertNull($pin->title);
        $this->assertSame(0, $pin->tags()->count());
        foreach (Image::all() as $image) {
            Storage::disk('public')->assertExists($image->name);
        }
    }

    public function test_upload_stores_only_the_original_and_makes_it_immediately_visible(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 160, 120);
        $contents = $file->get();
        $this->postJson(route('pins.create'), ['images' => [$file]])->assertCreated();

        $image = Image::firstOrFail();
        $disk = Storage::disk('public');
        $this->assertSame([$image->name], $disk->allFiles());
        $this->assertSame($contents, $disk->get($image->name));
        $photo = ['id' => $image->id, 'position' => 1, 'url' => "/images/{$image->id}"];

        $this->getJson(route('home.images'))->assertOk()
            ->assertExactJson(['pins' => [['id' => $image->pin_id, 'images' => [$photo]]], 'last' => $image->pin_id]);
        $this->getJson(route('pins.get', $image->pin_id))->assertOk()
            ->assertJsonPath('pin.images', [$photo]);

        $this->get($photo['url'])->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertStreamedContent($contents);
    }

    public function test_image_route_returns_not_found_for_a_missing_file_or_record(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $image = $pin->images()->create(['name' => 'missing.jpg', 'position' => 1]);
        $url = $image->url;

        $this->get($url)->assertNotFound();

        $image->delete();
        Storage::disk('public')->put($image->name, 'orphaned');
        $this->get($url)->assertNotFound();
    }

    public function test_failed_upload_rolls_back_rows_and_removes_all_written_files(): void
    {
        $otherPin = Pin::create(['date' => '2026-12-06']);
        $otherImage = $this->image($otherPin, 1);
        $tag = Tag::factory()->create();
        Image::creating(function (Image $image) {
            if ($image->position === 2) {
                throw new RuntimeException('Upload failed');
            }
        });

        try {
            app(CreatePin::class)->exec(CreatePinDTO::fromArray([
                'images' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')],
                'tags' => [$tag->id],
            ]));
            $this->fail('The failed upload must throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Upload failed', $exception->getMessage());
        }
        $this->assertDatabaseCount('pins', 1);
        $this->assertDatabaseCount('images', 1);
        $this->assertDatabaseCount('pin_tags', 0);
        $this->assertModelExists($otherPin);
        $this->assertModelExists($otherImage);
        $this->assertModelExists($tag);
        $this->assertSame([$otherImage->name], Storage::disk('public')->allFiles());
    }

    public function test_uploaded_files_are_removed_only_after_the_outer_transaction_rolls_back(): void
    {
        DB::beginTransaction();
        app(CreatePin::class)->exec(CreatePinDTO::fromArray(['images' => [UploadedFile::fake()->image('one.jpg')]]));
        $image = Image::firstOrFail();
        Storage::disk('public')->assertExists($image->name);

        DB::rollBack();

        $this->assertDatabaseCount('pins', 0);
        $this->assertDatabaseCount('images', 0);
        Storage::disk('public')->assertMissing($image->name);
    }

    public function test_transaction_retry_preserves_files_from_the_successful_attempt(): void
    {
        $attempts = 0;
        $file = UploadedFile::fake()->image('one.jpg');
        DB::transaction(function () use ($file, &$attempts) {
            app(CreatePin::class)->exec(CreatePinDTO::fromArray(['images' => [$file]]));
            if (++$attempts === 1) {
                throw new DeadlockException('Deadlock found when trying to get lock');
            }
        }, attempts: 2);

        $this->assertSame(2, $attempts);
        $this->assertDatabaseCount('pins', 1);
        $this->assertDatabaseCount('images', 1);
        $image = Image::firstOrFail();
        Storage::disk('public')->assertExists($image->name);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_deleting_cover_promotes_first_remaining_image_and_keeps_other_files(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $cover = $this->image($pin, 1);
        $second = $this->image($pin, 2);
        $third = $this->image($pin, 3);
        $this->putJson(route('pins.edit', $pin), [
            'image_order' => [(string) $second->id, (string) $third->id],
        ])->assertNoContent();
        $this->assertSame([$second->id, $third->id], $pin->images->pluck('id')->all());
        $this->assertSame([1, 2], $pin->images->pluck('position')->all());
        $this->assertSame($second->id, $pin->mainImage->id);
        Storage::disk('public')->assertMissing($cover->name);
        Storage::disk('public')->assertExists([$second->name, $third->name]);
        $this->getJson(route('home.images'))->assertJsonPath('pins.0.id', $pin->id);
    }

    public function test_deleting_single_image_pin_removes_tag_links_but_keeps_tag(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $tag = Tag::factory()->create();
        $pin->tags()->attach($tag);
        $image = $this->image($pin, 1);
        $this->deleteJson(route('pins.delete', $pin))->assertNoContent();
        $this->assertModelMissing($pin);
        $this->assertModelMissing($image);
        $this->assertModelExists($tag);
        $this->assertDatabaseCount('pin_tags', 0);
        Storage::disk('public')->assertMissing($image->name);
    }

    public function test_deleting_pin_cleans_all_group_files_without_touching_another_pin(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $first = $this->image($pin, 1);
        $second = $this->image($pin, 2);
        $other = Pin::create(['date' => '2026-12-06']);
        $otherImage = $this->image($other, 1);
        $this->deleteJson(route('pins.delete', $pin))->assertNoContent();
        $this->assertModelMissing($pin);
        Storage::disk('public')->assertMissing($first->name);
        Storage::disk('public')->assertMissing($second->name);
        $this->assertModelExists($other);
        Storage::disk('public')->assertExists($otherImage->name);
    }

    public function test_failed_pin_deletion_rolls_back_database_and_preserves_files(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $image = $this->image($pin, 1);
        Pin::deleting(fn () => throw new RuntimeException('Delete failed'));
        try {
            app(DeletePin::class)->exec($pin);
            $this->fail('The failed deletion must throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Delete failed', $exception->getMessage());
        }
        $this->assertModelExists($pin);
        $this->assertModelExists($image);
        Storage::disk('public')->assertExists($image->name);
    }

    public function test_pin_file_cleanup_waits_for_commit(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $image = $this->image($pin, 1);
        DB::beginTransaction();
        app(DeletePin::class)->exec($pin);
        Storage::disk('public')->assertExists($image->name);
        DB::commit();
        Storage::disk('public')->assertMissing($image->name);
    }

    public function test_invalid_uploads_leave_no_pins_or_files(): void
    {
        config(['gallery.max_image_size_kb' => 10]);

        $this->postJson(route('pins.create'), [])->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->postJson(route('pins.create'), [
            'images' => [UploadedFile::fake()->create('notes.txt'), UploadedFile::fake()->image('large.jpg')->size(11)],
        ])->assertUnprocessable()->assertJsonValidationErrors(['images.0', 'images.1']);

        $this->assertDatabaseCount('pins', 0);
        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
