<?php

namespace Tests\Unit;

use App\DTOs\CreatePinDTO;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

class CreatePinDTOTest extends TestCase
{
    public function test_files_and_tag_ids_are_normalized_and_kept_out_of_pin_attributes(): void
    {
        $first = UploadedFile::fake()->create('first.jpg');
        $second = UploadedFile::fake()->create('second.jpg');

        $dto = CreatePinDTO::fromArray([
            'title' => 'Coast',
            'date' => '2026-12-01',
            'tags' => [3 => '7', 5 => 8],
            'images' => [2 => $first, 4 => $second],
        ]);

        $this->assertSame(['title' => 'Coast', 'date' => '2026-12-01'], $dto->toArray());
        $this->assertSame([7, 8], $dto->tags->ids);
        $this->assertSame($first, $dto->images[0]->file);
        $this->assertSame(1, $dto->images[0]->position);
        $this->assertSame($second, $dto->images[1]->file);
        $this->assertSame(2, $dto->images[1]->position);
    }
}
