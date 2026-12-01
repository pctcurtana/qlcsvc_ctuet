<?php

namespace App\Exports\Sheets;

use App\Exports\Columns\ThietBiColumns;

class ThietBiChiTietSheet extends BangDuLieuSheet
{
    public function title(): string
    {
        return 'Chi tiết';
    }

    protected function tieuDe(): string
    {
        return 'DANH SÁCH THIẾT BỊ';
    }

    protected function danhSachCot(): array
    {
        return ThietBiColumns::chiTiet();
    }
}
