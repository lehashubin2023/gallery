<?php

namespace Tests\Feature;

use App\Actions\CopyImageToReserveStorage as CopyImageToReserveStorageAction;
use App\Actions\DeletePin;
use App\Actions\StoreImage;
use App\Actions\StoreImages;
use App\DTOs\CreatePinDTO;
use App\Jobs\CopyImageToReserveStorage;
use App\Jobs\DeleteImageFiles;
use App\Jobs\MinifyImage;
use App\Models\Image;
use App\Models\Pin;
use App\Models\Tag;
use Illuminate\Database\DeadlockException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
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
        config(['scout.driver' => 'collection', 'queue.default' => 'sync', 'filesystems.default' => 'local']);
        Storage::fake('public');
        Storage::fake('windows');
    }

    private function image(Pin $pin, int $position): Image
    {
        $image = $pin->images()->create(['name' => "pin-{$pin->id}-{$position}.jpg", 'position' => $position, 'is_minified' => true]);
        Storage::disk('public')->put($image->name, 'original');
        Storage::disk('public')->put(Image::MINIFIED_DIR.'/'.$image->minified_name, 'preview');
        Storage::disk('windows')->put($image->name, 'backup');

        return $image;
    }

    private function assertFilesMissing(Image $image): void
    {
        Storage::disk('public')->assertMissing([$image->name, Image::MINIFIED_DIR.'/'.$image->minified_name]);
        Storage::disk('windows')->assertMissing($image->name);
    }

    public function test_each_upload_creates_one_pin_with_metadata_and_ordered_images(): void
    {
        Bus::fake();
        $tag = Tag::factory()->create();
        $this->postJson(route('upload'), [
            'images' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')],
            'title' => 'Coast',
            'date' => '2026-11-30',
            'tags' => [$tag->id],
        ])->assertCreated();
        $this->assertDatabaseCount('pins', 1);
        $firstPin = Pin::firstOrFail();
        $this->assertSame('Coast', $firstPin->title);
        $this->assertSame('2026-11-30', $firstPin->date->toDateString());
        $this->assertSame([$tag->id], $firstPin->tags->modelKeys());
        $this->assertSame([1, 2], $firstPin->images->pluck('position')->all());

        $this->postJson(route('upload'), [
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
        Bus::assertDispatchedTimes(MinifyImage::class, 5);
        Bus::assertChained([MinifyImage::class, CopyImageToReserveStorage::class]);
    }

    public function test_upload_processes_preview_and_backup_on_public_disk_with_local_as_default(): void
    {
        $this->postJson(route('upload'), ['images' => [UploadedFile::fake()->image('photo.jpg', 160, 120)]])->assertCreated();
        $image = Image::firstOrFail();
        $this->assertTrue($image->is_minified);
        $this->assertTrue($image->is_copied_to_reserve_storage);
        Storage::disk('public')->assertExists([$image->name, Image::MINIFIED_DIR.'/'.$image->minified_name]);
        Storage::disk('windows')->assertExists($image->name);
        $attributes = $image->toArray();
        $this->assertSame(Storage::disk('public')->path($image->name), $attributes['full_path']);
        $this->assertSame(Storage::disk('public')->path(Image::MINIFIED_DIR.'/'.$image->minified_name), $attributes['full_minified_path']);
        $this->assertSame(Storage::disk('public')->url($image->name), $attributes['url']);
        $this->assertSame(Storage::disk('public')->url(Image::MINIFIED_DIR.'/'.$image->minified_name), $attributes['minified_url']);
        $this->assertSame(pathinfo($image->name, PATHINFO_FILENAME).'.webp', $attributes['minified_name']);
    }

    public function test_failed_upload_rolls_back_rows_and_removes_all_written_files(): void
    {
        $otherPin = Pin::create(['date' => '2026-12-06']);
        $otherImage = $this->image($otherPin, 1);
        $tag = Tag::factory()->create();
        $storeImage = app(StoreImage::class);
        $mock = $this->mock(StoreImage::class);
        $mock->shouldReceive('exec')->once()->ordered()->andReturnUsing(fn ($file, $pin, $position) => $storeImage->exec($file, $pin, $position));
        $mock->shouldReceive('exec')->once()->ordered()->andThrow(new RuntimeException('Upload failed'));
        try {
            app(StoreImages::class)->exec(
                [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')],
                CreatePinDTO::fromArray(['tags' => [$tag->id]]),
            );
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
        $this->assertEqualsCanonicalizing(
            [$otherImage->name, ltrim(Image::MINIFIED_DIR, '/').'/'.$otherImage->minified_name],
            Storage::disk('public')->allFiles(),
        );
        $this->assertSame([$otherImage->name], Storage::disk('windows')->allFiles());
    }

    public function test_image_creation_failure_also_removes_the_current_original(): void
    {
        Image::creating(function (Image $image) {
            if ($image->position === 2) {
                throw new RuntimeException('Image creation failed');
            }
        });
        try {
            app(StoreImages::class)->exec(
                [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')],
                CreatePinDTO::fromArray([]),
            );
            $this->fail('The failed image creation must throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Image creation failed', $exception->getMessage());
        }
        $this->assertDatabaseCount('pins', 0);
        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('windows')->allFiles());
    }

    public function test_processing_failure_removes_previous_and_current_image_files(): void
    {
        $copyImage = app(CopyImageToReserveStorageAction::class);
        $this->mock(CopyImageToReserveStorageAction::class)
            ->shouldReceive('exec')->twice()->andReturnUsing(function (Image $image) use ($copyImage) {
                $copyImage->exec($image);
                if ($image->position === 2) {
                    throw new RuntimeException('Processing failed');
                }
            });
        try {
            app(StoreImages::class)->exec(
                [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')],
                CreatePinDTO::fromArray([]),
            );
            $this->fail('The failed processing must throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Processing failed', $exception->getMessage());
        }
        $this->assertDatabaseCount('pins', 0);
        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('windows')->allFiles());
    }

    public function test_uploaded_files_are_removed_only_after_the_outer_transaction_rolls_back(): void
    {
        DB::beginTransaction();
        app(StoreImages::class)->exec([UploadedFile::fake()->image('one.jpg')], CreatePinDTO::fromArray([]));
        $image = Image::firstOrFail();
        Storage::disk('public')->assertExists([$image->name, Image::MINIFIED_DIR.'/'.$image->minified_name]);
        Storage::disk('windows')->assertExists($image->name);

        DB::rollBack();

        $this->assertDatabaseCount('pins', 0);
        $this->assertDatabaseCount('images', 0);
        $this->assertFilesMissing($image);
    }

    public function test_transaction_retry_preserves_files_from_the_successful_attempt(): void
    {
        $attempts = 0;
        $file = UploadedFile::fake()->image('one.jpg');
        DB::transaction(function () use ($file, &$attempts) {
            app(StoreImages::class)->exec([$file], CreatePinDTO::fromArray([]));
            if (++$attempts === 1) {
                throw new DeadlockException('Deadlock found when trying to get lock');
            }
        }, 2);

        $this->assertSame(2, $attempts);
        $this->assertDatabaseCount('pins', 1);
        $this->assertDatabaseCount('images', 1);
        $image = Image::firstOrFail();
        Storage::disk('public')->assertExists([$image->name, Image::MINIFIED_DIR.'/'.$image->minified_name]);
        Storage::disk('windows')->assertExists($image->name);
        $this->assertCount(2, Storage::disk('public')->allFiles());
        $this->assertCount(1, Storage::disk('windows')->allFiles());
    }

    public function test_deleting_cover_promotes_first_remaining_image_and_keeps_other_files(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $cover = $this->image($pin, 1);
        $second = $this->image($pin, 2);
        $third = $this->image($pin, 3);
        $this->deleteJson(route('images.delete', $cover))->assertCreated();
        $this->assertSame([$second->id, $third->id], $pin->images->pluck('id')->all());
        $this->assertSame([1, 2], $pin->images->pluck('position')->all());
        $this->assertSame($second->id, $pin->mainImage->id);
        $this->assertFilesMissing($cover);
        Storage::disk('public')->assertExists([$second->name, $third->name]);
        $this->getJson(route('images.get-next'))->assertJsonPath('pins.0.id', $pin->id);
    }

    public function test_deleting_last_image_also_removes_pin_and_tag_links_but_keeps_tag(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $tag = Tag::factory()->create();
        $pin->tags()->attach($tag);
        $image = $this->image($pin, 1);
        $this->deleteJson(route('images.delete', $image))->assertCreated();
        $this->assertModelMissing($pin);
        $this->assertModelMissing($image);
        $this->assertModelExists($tag);
        $this->assertDatabaseCount('pin_tags', 0);
        $this->assertFilesMissing($image);
    }

    public function test_deleting_pin_cleans_all_group_files_without_touching_another_pin(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $first = $this->image($pin, 1);
        $second = $this->image($pin, 2);
        $other = Pin::create(['date' => '2026-12-06']);
        $otherImage = $this->image($other, 1);
        $this->deleteJson(route('pins.delete', $pin))->assertCreated();
        $this->assertModelMissing($pin);
        $this->assertFilesMissing($first);
        $this->assertFilesMissing($second);
        $this->assertModelExists($other);
        Storage::disk('public')->assertExists($otherImage->name);
        Storage::disk('windows')->assertExists($otherImage->name);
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
        Storage::disk('public')->assertExists([$image->name, Image::MINIFIED_DIR.'/'.$image->minified_name]);
        Storage::disk('windows')->assertExists($image->name);
    }

    public function test_cleanup_waits_for_commit_and_can_be_retried_without_model_records(): void
    {
        $pin = Pin::create(['date' => '2026-12-06']);
        $image = $this->image($pin, 1);
        DB::beginTransaction();
        app(DeletePin::class)->exec($pin);
        Storage::disk('public')->assertExists($image->name);
        DB::commit();
        $this->assertFilesMissing($image);
        (new DeleteImageFiles([$image->toArray()]))->handle();
        $this->assertFilesMissing($image);
    }
}
