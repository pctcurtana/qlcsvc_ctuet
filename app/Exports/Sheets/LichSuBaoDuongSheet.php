<?php

namespace App\Exports\Sheets;

use App\Exports\Columns\LichSuBaoDuongColumns;

class LichSuBaoDuongSheet extends BangDuLieuSheet
{
    public function title(): string
    {
        return 'Lịch sử bảo dưỡng';
    }

    protected function tieuDe(): string
    {
        return 'LỊCH SỬ BẢO DƯỠNG THIẾT BỊ';
    }

    protected function danhSachCot(): array
    {
        return LichSuBaoDuongColumns::danhSach();
    }
}
