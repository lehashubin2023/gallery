<?php

namespace Tests\Feature;

use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_creates_tags_with_unique_titles_without_timestamp_columns(): void
    {
        $tags = Tag::factory()->count(22)->create();

        $this->assertDatabaseCount('tags', 22);
        $this->assertCount(22, $tags->pluck('title')->unique());
        $this->assertNotEmpty($tags->first()->title);
    }

    public function test_tag_can_be_created_with_its_title(): void
    {
        $response = $this->postJson(route('tags.create'), ['title' => 'Nature'])->assertCreated();

        $tag = Tag::sole();
        $this->assertSame('Nature', $tag->title);
        $response->assertExactJson(['id' => $tag->id, 'title' => 'Nature']);
    }

    public function test_tag_can_be_renamed_and_returns_its_updated_title(): void
    {
        $tag = Tag::factory()->create(['title' => 'Nature']);

        $this->putJson(route('tags.edit', $tag), ['title' => 'Landscape'])
            ->assertOk()
            ->assertExactJson(['id' => $tag->id, 'title' => 'Landscape']);
        $this->assertSame('Landscape', $tag->fresh()->title);
    }

    public function test_duplicate_tag_title_is_rejected_without_changing_the_tag(): void
    {
        $tag = Tag::factory()->create(['title' => 'Nature']);
        Tag::factory()->create(['title' => 'Landscape']);

        $this->putJson(route('tags.edit', $tag), ['title' => 'Landscape'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
        $this->assertSame('Nature', $tag->fresh()->title);
    }

    public function test_deleting_a_tag_removes_its_links_but_keeps_images_and_other_tags(): void
    {
        $tag = Tag::factory()->create();
        $otherTag = Tag::factory()->create();
        $pinId = DB::table('pins')->insertGetId(['date' => '2026-12-06']);
        $imageId = DB::table('images')->insertGetId(['pin_id' => $pinId, 'name' => 'tag-deletion-test.jpg']);
        DB::table('pin_tags')->insert([
            ['pin_id' => $pinId, 'tag_id' => $tag->id],
            ['pin_id' => $pinId, 'tag_id' => $otherTag->id],
        ]);

        $secondPinId = DB::table('pins')->insertGetId(['date' => '2026-12-07']);
        DB::table('pin_tags')->insert(['pin_id' => $secondPinId, 'tag_id' => $tag->id]);

        $this->deleteJson(route('tags.delete', $tag))->assertNoContent();

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertDatabaseMissing('pin_tags', ['tag_id' => $tag->id]);
        $this->assertDatabaseHas('images', ['id' => $imageId]);
        $this->assertDatabaseHas('pins', ['id' => $pinId]);
        $this->assertDatabaseHas('pins', ['id' => $secondPinId]);
        $this->assertDatabaseHas('tags', ['id' => $otherTag->id]);
        $this->assertDatabaseHas('pin_tags', ['pin_id' => $pinId, 'tag_id' => $otherTag->id]);
    }

    public function test_tag_titles_must_be_non_empty_and_unique_except_on_the_same_tag(): void
    {
        $tag = Tag::factory()->create(['title' => 'Nature']);

        foreach (['   ', 'Nature'] as $title) {
            $this->postJson(route('tags.create'), ['title' => $title])
                ->assertUnprocessable()->assertJsonValidationErrors('title');
        }

        $this->putJson(route('tags.edit', $tag), ['title' => 'Nature'])->assertOk();
        $this->assertDatabaseCount('tags', 1);
    }
}
