<?php

namespace Tests\Unit;

use App\Enums\Priority;
use App\Enums\VideoStatus;
use PHPUnit\Framework\TestCase;

class EnumsTest extends TestCase
{
    public function test_priority_rank_orders_tinggi_above_rendah(): void
    {
        $this->assertGreaterThan(Priority::Sedang->rank(), Priority::Tinggi->rank());
        $this->assertGreaterThan(Priority::Rendah->rank(), Priority::Sedang->rank());
    }

    public function test_options_use_value_as_key_and_label_as_text(): void
    {
        $this->assertSame('Tinggi', Priority::options()['tinggi']);
        $this->assertSame('Menunggu Review', VideoStatus::options()['menunggu_review']);
    }

    public function test_editor_work_statuses_exclude_review_and_done(): void
    {
        $this->assertSame(['baru', 'dikerjakan', 'revisi'], VideoStatus::editorWorkValues());
    }
}
