<?php

namespace App\Http\Requests;

use App\Enums\Priority;
use App\Enums\Role;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi form jadwal video (tambah & ubah) oleh SVP. */
class VideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSvp();
    }

    public function rules(): array
    {
        $deadline = ['required', 'date'];

        // Jadwal baru tidak boleh di masa lalu; video lama boleh diedit tanpa batas itu.
        if ($this->isMethod('post')) {
            $deadline[] = 'after_or_equal:today';
        }

        return [
            'title' => ['required', 'string', 'max:150'],
            'brief' => ['required', 'string', 'max:3000'],
            'drive_link' => [
                'required', 'string', 'max:500', 'url:https',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));

                    if (! in_array($host, ['drive.google.com', 'docs.google.com', 'drive.usercontent.google.com'], true)) {
                        $fail('Link harus berasal dari Google Drive (drive.google.com atau docs.google.com).');
                    }
                },
            ],
            'priority' => ['required', Rule::enum(Priority::class)],
            'deadline' => $deadline,
            'assigned_to' => [
                'required',
                Rule::exists('users', 'id')->where('role', Role::Editor->value),
            ],
        ];
    }
}
