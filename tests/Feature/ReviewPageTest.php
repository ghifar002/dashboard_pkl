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

    public function test_svp_can_switch_to_approved_videos(): void
    {
        $svp = User::factory()->svp()->create();
        Video::factory()->create(['title' => 'Sudah Beres', 'status' => VideoStatus::Selesai->value, 'completed_at' => now()]);
        Video::factory()->create(['title' => 'Siap Direview', 'status' => VideoStatus::MenungguReview->value, 'submitted_at' => now()]);

        $this->actingAs($svp)->get(route('review.index', ['filter' => 'selesai']))
            ->assertOk()
            ->assertSee('Sudah Beres')
            ->assertDontSee('Siap Direview');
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

    public function test_editor_queue_shows_videos_and_sent_page_works(): void
    {
        $editor = User::factory()->editor()->create();
        Video::factory()->create(['title' => 'Antrean Satu', 'status' => VideoStatus::Baru->value]);
        Video::factory()->create([
            'title' => 'Sudah Terkirim',
            'status' => VideoStatus::MenungguReview->value,
            'submitted_at' => now(),
        ]);

        $this->actingAs($editor)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Antrean Satu')
            ->assertSee('Mulai Kerjakan')
            ->assertDontSee('Sudah Terkirim');

        $this->actingAs($editor)->get(route('sent'))
            ->assertOk()
            ->assertSee('Sudah Terkirim')
            ->assertDontSee('Antrean Satu');
    }

    public function test_svp_cannot_open_editor_sent_page(): void
    {
        $svp = User::factory()->svp()->create();

        $this->actingAs($svp)->get(route('sent'))->assertForbidden();
    }
}
