<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Enums\VideoStatus;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    protected $model = Video::class;

    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'brief' => fake()->paragraph(),
            'drive_link' => fake()->boolean() ? 'https://drive.google.com/drive/folders/'.fake()->bothify('????####') : null,
            'priority' => Priority::Sedang,
            'status' => VideoStatus::Baru,
            'deadline' => now()->addDays(3)->toDateString(),
            'created_by' => User::factory()->svp(),
            'assigned_to' => User::factory()->editor(),
        ];
    }

    public function status(VideoStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function priority(Priority $priority): static
    {
        return $this->state(fn () => ['priority' => $priority]);
    }

    public function dueIn(int $days): static
    {
        return $this->state(fn () => ['deadline' => now()->addDays($days)->toDateString()]);
    }
}
