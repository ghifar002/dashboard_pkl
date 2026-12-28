<?php

namespace App\Http\Requests;

use App\Enums\Priority;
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
            // Link bahan mentah bersifat opsional: bahan kadang dikirim offline (SSD/flash disk).
            // Hanya http/https agar tidak ada link berbahaya seperti javascript:.
            'drive_link' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'deadline' => $deadline,
        ];
    }
}
