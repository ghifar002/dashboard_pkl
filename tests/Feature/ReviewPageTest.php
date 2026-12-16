<?php

namespace Tests\Feature;

use App\Enums\VideoStatus;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_svp_sees_only_videos_waiting_for_review(): void
    {
        $svp = User::factory()->svp()->create();
        Video::factory()->create([
            'title' => 'Siap Direview',
            'status' => VideoStatus::MenungguReview->value,
            'result_link' => 'https://example.com/hasil',
            'submitted_at' => now(),
        ]);
        Video::factory()->create(['title' => 'Masih Dikerjakan', 'status' => VideoStatus::Dikerjakan->value]);

        $this->actingAs($svp)->get(route('review.index'))
            ->assertOk()
            ->assertSee('Siap Direview')
            ->assertDontSee('Masih Dikerjakan');
    }

    public function test_editor_cannot_open_review_page(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->get(route('review.index'))->assertForbidden();
    }

    public function test_review_from_the_queue_returns_to_the_queue(): void
    {
        $svp = User::factory()->svp()->create();
        $video = Video::factory()->create([
            'status' => VideoStatus::MenungguReview->value,
            'submitted_at' => now(),
        ]);

        $this->actingAs($svp)
            ->post(route('videos.review', $video), ['action' => 'acc', 'from' => 'review'])
            ->assertRedirect(route('review.index'));

        $this->assertSame(VideoStatus::Selesai, $video->fresh()->status);
    }
}
