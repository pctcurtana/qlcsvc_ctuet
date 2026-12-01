<?php

namespace App\Exports\Sheets;

use App\Exports\Columns\ThietBiColumns;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ThietBiTongHopSheet extends BangDuLieuSheet
{
    /** @var array Số liệu tổng cộng theo key của cột */
    private $tongCong;

    public function __construct($query, array $tongCong, array $thongTin)
    {
        parent::__construct($query, $thongTin);
        $this->tongCong = $tongCong;
    }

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

    protected function sauDuLieu(Worksheet $sheet, int $dongCuoi): void
    {
        // Cách 1 dòng trống: Excel tự nới AutoFilter sang dòng liền kề, dòng tổng sẽ bị lọc/sắp xếp lẫn vào dữ liệu
        $dong = $dongCuoi + 2;
        $sheet->setCellValue("A{$dong}", 'TỔNG CỘNG');

        foreach ($this->cot as $i => $cot) {
            if (isset($this->tongCong[$cot['key']])) {
                $sheet->setCellValue($this->tenCot($i) . $dong, $this->giaTri($cot['kieu'], $this->tongCong[$cot['key']]));
            }
        }
        $sheet->getStyle("A{$dong}:" . $this->tenCot(count($this->cot) - 1) . $dong)->getFont()->setBold(true);
    }
}
