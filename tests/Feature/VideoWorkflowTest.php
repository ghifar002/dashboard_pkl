<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\VideoStatus;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function payload(User $editor, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Review Produk Episode 01',
            'brief' => 'Fokus pada unboxing detail.',
            'drive_link' => 'https://drive.google.com/drive/folders/abc123',
            'priority' => 'tinggi',
            'deadline' => now()->addDays(2)->toDateString(),
            'assigned_to' => $editor->id,
        ], $overrides);
    }

    public function test_svp_can_schedule_a_video_and_it_goes_to_the_editor(): void
    {
        $svp = User::factory()->svp()->create();
        $editor = User::factory()->editor()->create();

        $this->actingAs($svp)
            ->post(route('videos.store'), $this->payload($editor))
            ->assertRedirect(route('videos.index'));

        $video = Video::firstOrFail();
        $this->assertSame(VideoStatus::Baru, $video->status);
        $this->assertSame(Priority::Tinggi, $video->priority);
        $this->assertSame($editor->id, $video->assigned_to);
        $this->assertSame($svp->id, $video->created_by);
        $this->assertDatabaseHas('video_logs', ['video_id' => $video->id, 'to_status' => 'baru']);
    }

    public function test_drive_link_must_be_a_google_drive_https_link(): void
    {
        $svp = User::factory()->svp()->create();
        $editor = User::factory()->editor()->create();

        $this->actingAs($svp)
            ->post(route('videos.store'), $this->payload($editor, ['drive_link' => 'https://example.com/folder']))
            ->assertSessionHasErrors('drive_link');

        $this->actingAs($svp)
            ->post(route('videos.store'), $this->payload($editor, ['drive_link' => 'http://drive.google.com/drive/folders/abc']))
            ->assertSessionHasErrors('drive_link');

        $this->assertSame(0, Video::count());
    }

    public function test_new_schedule_cannot_have_a_past_deadline(): void
    {
        $svp = User::factory()->svp()->create();
        $editor = User::factory()->editor()->create();

        $this->actingAs($svp)
            ->post(route('videos.store'), $this->payload($editor, ['deadline' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('deadline');
    }

    public function test_full_flow_with_revision_then_approval_is_logged(): void
    {
        $svp = User::factory()->svp()->create();
        $editor = User::factory()->editor()->create();
        $video = Video::factory()->create(['created_by' => $svp->id, 'assigned_to' => $editor->id]);

        $this->actingAs($editor)->post(route('videos.start', $video));
        $this->assertSame(VideoStatus::Dikerjakan, $video->fresh()->status);

        $this->post(route('videos.submit', $video), [
            'result_link' => 'https://drive.google.com/file/d/hasil1',
            'note' => 'Versi 1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(VideoStatus::MenungguReview, $video->fresh()->status);

        $this->actingAs($svp)->post(route('videos.review', $video), [
            'action' => 'revisi',
            'note' => 'Naikkan volume musik.',
        ])->assertSessionHasNoErrors();
        $video->refresh();
        $this->assertSame(VideoStatus::Revisi, $video->status);
        $this->assertSame(1, $video->revision_count);

        $this->actingAs($editor)->post(route('videos.submit', $video), [
            'result_link' => 'https://drive.google.com/file/d/hasil2',
        ])->assertSessionHasNoErrors();

        $this->actingAs($svp)->post(route('videos.review', $video), ['action' => 'acc'])
            ->assertSessionHasNoErrors();

        $video->refresh();
        $this->assertSame(VideoStatus::Selesai, $video->status);
        $this->assertNotNull($video->completed_at);
        $this->assertSame(5, $video->logs()->count());
        $this->assertDatabaseHas('video_logs', ['video_id' => $video->id, 'to_status' => 'revisi', 'note' => 'Naikkan volume musik.']);
    }

    public function test_revision_requires_a_note(): void
    {
        $svp = User::factory()->svp()->create();
        $video = Video::factory()->status(VideoStatus::MenungguReview)->create(['created_by' => $svp->id]);

        $this->actingAs($svp)
            ->post(route('videos.review', $video), ['action' => 'revisi'])
            ->assertSessionHasErrors('note');

        $this->assertSame(VideoStatus::MenungguReview, $video->fresh()->status);
    }

    public function test_invalid_transitions_are_rejected(): void
    {
        $svp = User::factory()->svp()->create();
        $video = Video::factory()->status(VideoStatus::Dikerjakan)->create(['created_by' => $svp->id]);

        // SVP tidak bisa me-review video yang belum dikirim editor.
        $this->actingAs($svp)
            ->post(route('videos.review', $video), ['action' => 'acc'])
            ->assertSessionHasErrors('status');

        $this->assertSame(VideoStatus::Dikerjakan, $video->fresh()->status);
    }

    public function test_editor_cannot_touch_videos_assigned_to_someone_else(): void
    {
        $other = User::factory()->editor()->create();
        $intruder = User::factory()->editor()->create();
        $video = Video::factory()->create(['assigned_to' => $other->id]);

        $this->actingAs($intruder)->get(route('videos.show', $video))->assertForbidden();
        $this->actingAs($intruder)->post(route('videos.start', $video))->assertForbidden();
    }

    public function test_editor_cannot_use_svp_pages(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->get(route('videos.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('progress'))->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('videos.index'))->assertRedirect(route('login'));
    }

    public function test_urgency_order_is_overdue_then_priority_then_deadline(): void
    {
        $make = fn (string $title, Priority $priority, int $days) => Video::factory()
            ->priority($priority)->dueIn($days)->create(['title' => $title]);

        $make('mid-soon', Priority::Sedang, 1);
        $make('high-later', Priority::Tinggi, 5);
        $make('late-low', Priority::Rendah, -1);
        $make('high-soon', Priority::Tinggi, 2);

        $this->assertSame(
            ['late-low', 'high-soon', 'high-later', 'mid-soon'],
            Video::active()->orderByUrgency()->pluck('title')->all()
        );
    }
}
