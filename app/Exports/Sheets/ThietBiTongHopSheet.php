<?php

namespace App\Exports\Sheets;

use App\Exports\Columns\ThietBiColumns;

class ThietBiTongHopSheet extends BangDuLieuSheet
{
    public function title(): string
    {
        return 'Tổng hợp';
    }

    protected function tieuDe(): string
    {
        return 'TỔNG HỢP THIẾT BỊ';
    }

    protected function danhSachCot(): array
    {
        return ThietBiColumns::tongHop();
    }
}
