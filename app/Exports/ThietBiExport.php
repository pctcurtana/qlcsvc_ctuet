<?php

namespace App\Exports;

use App\Exports\Sheets\ThietBiChiTietSheet;
use App\Exports\Sheets\ThietBiTongHopSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ThietBiExport implements WithMultipleSheets
{
    /** @var \Illuminate\Database\Eloquent\Builder */
    protected $queryChiTiet;

    /** @var \Illuminate\Database\Query\Builder */
    protected $queryTongHop;

    /** @var array */
    protected $tongCong;

    /** @var string[] */
    protected $thongTin;

    public function __construct($queryChiTiet, $queryTongHop, array $tongCong, array $thongTin)
    {
        $this->queryChiTiet = $queryChiTiet;
        $this->queryTongHop = $queryTongHop;
        $this->tongCong     = $tongCong;
        $this->thongTin     = $thongTin;
    }

    public function sheets(): array
    {
        return [
            new ThietBiChiTietSheet($this->queryChiTiet, $this->thongTin),
            new ThietBiTongHopSheet($this->queryTongHop, $this->thongTin, ['TỔNG CỘNG' => $this->tongCong]),
        ];
    }
}
