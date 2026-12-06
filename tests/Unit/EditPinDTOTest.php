<?php

namespace Tests\Unit;

use App\DTOs\EditPinDTO;
use PHPUnit\Framework\TestCase;

class EditPinDTOTest extends TestCase
{
    public function test_omitted_fields_are_not_written_and_tags_are_separate_from_attributes(): void
    {
        $dto = EditPinDTO::fromArray(['date' => '2026-12-06', 'tags' => ['2', 3]]);

        $this->assertSame(['date' => '2026-12-06'], $dto->toArray());
        $this->assertSame([2, 3], $dto->tags);
        $this->assertNull(EditPinDTO::fromArray([])->tags);
        $this->assertSame([], EditPinDTO::fromArray([])->toArray());
    }

    public function test_explicit_null_title_and_empty_tags_clear_values(): void
    {
        $dto = EditPinDTO::fromArray(['title' => null, 'tags' => []]);

        $this->assertSame(['title' => null], $dto->toArray());
        $this->assertSame([], $dto->tags);
    }
}
