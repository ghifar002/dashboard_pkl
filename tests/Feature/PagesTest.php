<?php

namespace Tests\Feature;

use App\Enums\VideoStatus;
use App\Models\User;
use App\Models\Video;
use App\Services\ProgressReport;
use App\Services\VideoWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_works_and_wrong_password_is_rejected(): void
    {
        $svp = User::factory()->svp()->create(['email' => 'svp@pkl.test']);

        $this->post(route('login.attempt'), ['email' => 'svp@pkl.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.attempt'), ['email' => 'svp@pkl.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($svp);
    }

    public function test_every_svp_page_renders(): void
    {
        $svp = User::factory()->svp()->create();
        $editor = User::factory()->editor()->create();
        $workflow = app(VideoWorkflow::class);

        $video = $workflow->create([
            'title' => 'Video Uji',
            'brief' => 'Briefing uji.',
            'drive_link' => 'https://drive.google.com/drive/folders/uji',
            'priority' => 'tinggi',
            'deadline' => now()->addDay()->toDateString(),
            'assigned_to' => $editor->id,
        ], $svp);
        $workflow->submit($video, $editor, 'https://drive.google.com/file/d/hasil', 'Siap.');

        $this->actingAs($svp);

        $this->get(route('dashboard'))->assertOk()->assertSee('Video Uji');
        $this->get(route('videos.index'))->assertOk()->assertSee('Video Uji');
        $this->get(route('videos.index', ['q' => 'tidak-ada', 'status' => 'semua']))->assertOk()->assertSee('Tidak ada video yang cocok');
        $this->get(route('videos.show', $video))->assertOk()->assertSee('Minta Revisi');
        $this->get(route('dashboard', ['periode' => 'minggu']))->assertOk();
        $this->get(route('dashboard', ['periode' => 'hari', 'tanggal' => now()->toDateString()]))->assertOk();
        $this->get(route('dashboard', ['tanggal' => 'bukan-tanggal']))->assertOk();
        $this->get(route('settings'))->assertOk();
    }

    public function test_every_editor_page_renders(): void
    {
        $editor = User::factory()->editor()->create();
        $video = Video::factory()->create(['assigned_to' => $editor->id, 'title' => 'Tugas Editor']);

        $this->actingAs($editor);

        foreach (['aktif', 'revisi', 'tinggi', 'mepet', 'menunggu', 'selesai'] as $filter) {
            $this->get(route('dashboard', ['filter' => $filter]))->assertOk();
        }

        $this->get(route('dashboard'))->assertSee('Tugas Editor');
        $this->get(route('videos.show', $video))->assertOk()->assertSee('Mulai Kerjakan');
        $this->get(route('settings'))->assertOk();
    }

    public function test_progress_report_counts_events_in_the_period(): void
    {
        $svp = User::factory()->svp()->create();
        $editor = User::factory()->editor()->create();
        $workflow = app(VideoWorkflow::class);

        $video = Video::factory()->create(['created_by' => $svp->id, 'assigned_to' => $editor->id]);
        $workflow->submit($video, $editor, 'https://drive.google.com/file/d/x');
        $workflow->approve($video, $svp);

        $pending = Video::factory()->dueIn(0)->create(['assigned_to' => $editor->id]);
        $late = Video::factory()->dueIn(-2)->create(['assigned_to' => $editor->id]);

        $report = app(ProgressReport::class)->build('hari', Carbon::today());

        $this->assertSame(1, $report['kpi']['submitted']);
        $this->assertSame(1, $report['kpi']['approved']);
        $this->assertSame(1, $report['kpi']['unfinished']);
        $this->assertSame(1, $report['kpi']['overdue']);
        $this->assertSame(VideoStatus::Selesai, $video->fresh()->status);
        $this->assertCount(7, $report['series']);
        $this->assertSame(1, $report['editors']->first()['submitted']);
    }

    public function test_password_can_be_changed_with_the_correct_current_password(): void
    {
        $user = User::factory()->editor()->create();

        $this->actingAs($user)->put(route('settings.password'), [
            'current_password' => 'salah',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('settings.password'), [
            'current_password' => 'password',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('kata-sandi-baru', $user->fresh()->password));
    }

    public function test_profile_name_can_be_changed_without_password(): void
    {
        $user = User::factory()->editor()->create(['name' => 'Nama Lama']);

        $this->actingAs($user)->put(route('settings.profile'), [
            'name' => 'Nama Baru',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);
    }

    public function test_changing_email_requires_the_current_password(): void
    {
        $user = User::factory()->editor()->create(['email' => 'lama@pkl.test']);

        $this->actingAs($user)->put(route('settings.profile'), [
            'name' => $user->name,
            'email' => 'baru@pkl.test',
        ])->assertSessionHasErrors('profile_password');

        $this->put(route('settings.profile'), [
            'name' => $user->name,
            'email' => 'Baru@PKL.test',
            'profile_password' => 'password',
        ])->assertSessionHasNoErrors();

        $this->assertSame('baru@pkl.test', $user->fresh()->email);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->svp()->create(['email' => 'dipakai@pkl.test']);
        $user = User::factory()->editor()->create();

        $this->actingAs($user)->put(route('settings.profile'), [
            'name' => $user->name,
            'email' => 'dipakai@pkl.test',
            'profile_password' => 'password',
        ])->assertSessionHasErrors('email');
    }
}
