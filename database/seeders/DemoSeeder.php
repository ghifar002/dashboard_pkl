<?php

namespace Database\Seeders;

use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\VideoStatus;
use App\Models\User;
use App\Models\Video;
use App\Services\VideoWorkflow;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk mencoba tampilan. JANGAN dijalankan di production.
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(VideoWorkflow $workflow): void
    {
        $svp = User::where('role', Role::Svp->value)->first();
        $editor = User::where('role', Role::Editor->value)->first();

        if (! $svp || ! $editor) {
            $this->command?->error('Jalankan `php artisan db:seed` dulu agar akun SVP dan Editor ada.');

            return;
        }

        $samples = [
            ['Review Produk Episode 01', 'Fokus pada unboxing detail, perbandingan kualitas audio, dan B-roll pencahayaan studio.', Priority::Tinggi, 1, 'baru'],
            ['Tips Editing Cepat', 'Sertakan shortcut keyboard di layar dan transisi dinamis berdurasi singkat untuk pemula.', Priority::Sedang, 2, 'dikerjakan'],
            ['Video Unboxing Gadget Baru', 'Gunakan color grading kontras tinggi dengan musik latar bertempo cepat di 30 detik pertama.', Priority::Tinggi, 3, 'menunggu_review'],
            ['Behind The Scene Studio', 'Kompilasi klip persiapan kru dan setup kamera dengan gaya dokumenter santai.', Priority::Rendah, 4, 'baru'],
            ['Tutorial Color Grading Sinematik', 'Bandingkan footage log sebelum dan sesudah LUT dengan penanda split-screen.', Priority::Sedang, 5, 'revisi'],
            ['Rekap Konten Viral Mingguan', 'Gabungkan 5 klip highlight dengan subtitle dinamis dan rasio vertikal 9:16.', Priority::Rendah, 6, 'selesai'],
            ['Highlight Event Akhir Tahun', 'Durasi maksimal 60 detik, ritme cepat, tambahkan logo di pojok kanan atas.', Priority::Tinggi, -1, 'dikerjakan'],
        ];

        foreach ($samples as $i => [$title, $brief, $priority, $days, $target]) {
            $video = $workflow->create([
                'title' => $title,
                'brief' => $brief,
                // Sebagian bahan dikirim online, sebagian offline (tanpa link).
                'drive_link' => $i % 2 === 0 ? 'https://drive.google.com/drive/folders/demo-'.str($title)->slug() : null,
                'priority' => $priority,
                'deadline' => now()->addDays($days)->toDateString(),
                'assigned_to' => $editor->id,
            ], $svp);

            $this->advance($workflow, $video, $svp, $editor, $target);
        }

        $this->command?->info('Data contoh dibuat: '.Video::count().' video.');
    }

    private function advance(VideoWorkflow $workflow, Video $video, User $svp, User $editor, string $target): void
    {
        $link = 'https://drive.google.com/file/d/hasil-'.$video->id;

        match ($target) {
            VideoStatus::Dikerjakan->value => $workflow->start($video, $editor),
            VideoStatus::MenungguReview->value => $workflow->submit($video, $editor, $link, 'Versi pertama siap direview.'),
            VideoStatus::Revisi->value => $this->toRevision($workflow, $video, $svp, $editor, $link),
            VideoStatus::Selesai->value => $this->toDone($workflow, $video, $svp, $editor, $link),
            default => null,
        };
    }

    private function toRevision(VideoWorkflow $workflow, Video $video, User $svp, User $editor, string $link): void
    {
        $workflow->submit($video, $editor, $link, 'Mohon direview.');
        $workflow->requestRevision($video, $svp, 'Tolong naikkan volume musik latar dan perpendek intro jadi 5 detik.');
    }

    private function toDone(VideoWorkflow $workflow, Video $video, User $svp, User $editor, string $link): void
    {
        $workflow->submit($video, $editor, $link);
        $workflow->approve($video, $svp, 'Mantap, lanjut upload.');
    }
}
