<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageMemoryLimitTest extends TestCase
{
    use RefreshDatabase;

    private string $originalLimit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalLimit = (string) ini_get('memory_limit');
        Storage::fake(config('media-library.disk_name'));
    }

    protected function tearDown(): void
    {
        ini_set('memory_limit', $this->originalLimit);
        parent::tearDown();
    }

    public function test_resizing_an_image_raises_a_low_memory_limit(): void
    {
        ini_set('memory_limit', '500M');
        $this->attachImage();

        $this->assertSame('512M', ini_get('memory_limit'));
    }

    public function test_a_higher_or_unlimited_memory_limit_is_left_alone(): void
    {
        foreach (['1G', '-1'] as $limit) {
            ini_set('memory_limit', $limit);
            $this->attachImage();

            $this->assertSame($limit, ini_get('memory_limit'));
        }
    }

    private function attachImage(): void
    {
        $post = Post::create(['author_id' => User::factory()->create()->id, 'title' => 'Photo', 'content' => 'x', 'post_type' => 'article', 'status' => 'draft']);
        $media = $post->addMedia(UploadedFile::fake()->image('photo.jpg', 300, 200))->toMediaCollection('featured_image');

        $this->assertTrue($media->fresh()->hasGeneratedConversion('large'));
    }
}
