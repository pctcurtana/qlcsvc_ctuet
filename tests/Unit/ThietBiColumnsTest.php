<?php

namespace Tests\Unit;

use App\Exports\Columns\ThietBiColumns;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class ThietBiColumnsTest extends TestCase
{
    public function test_tinh_trang_bao_duong_theo_moc_ngay()
    {
        $this->assertNull(ThietBiColumns::tinhTrangBaoDuong(null));
        $this->assertSame('Quá hạn', ThietBiColumns::tinhTrangBaoDuong(-1));
        $this->assertSame('Quá hạn', ThietBiColumns::tinhTrangBaoDuong(0)); // khớp trang Thống kê
        $this->assertSame('Sắp đến hạn', ThietBiColumns::tinhTrangBaoDuong(1));
        $this->assertSame('Sắp đến hạn', ThietBiColumns::tinhTrangBaoDuong(30));
        $this->assertSame('Trong hạn', ThietBiColumns::tinhTrangBaoDuong(31));
    }

    public function test_tuoi_thiet_bi()
    {
        $homNay = Carbon::parse('2026-12-01');

        $this->assertEquals(2.5, ThietBiColumns::tuoi('2024-06-01', 2020, $homNay));
        $this->assertEquals(3, ThietBiColumns::tuoi(null, 2023, $homNay));
        $this->assertEquals(0, ThietBiColumns::tuoi('2027-01-01', null, $homNay));
        $this->assertNull(ThietBiColumns::tuoi(null, null, $homNay));
    }
}
