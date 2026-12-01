<?php

namespace App\Exports\Columns;

/**
 * Nền của các bộ cột file xuất.
 *
 * Mỗi cột: key (thuộc tính lấy giá trị, đi qua được quan hệ: 'phong.ten_phong'), tiêu đề, nhóm,
 * kiểu (khoá của BangDuLieuSheet::DINH_DANG), độ rộng, và hàm lấy giá trị ($dong, $stt) nếu không lấy thẳng theo key.
 */
abstract class BoCot
{
    const MAU_NHOM = [
        'Định danh'          => '1F4E79',
        'Vị trí'             => '2E75B6',
        'Thông tin mua'      => '548235',
        'Tình trạng'         => 'BF8F00',
        'Bảo dưỡng'          => 'C55A11',
        'Lịch sử vận hành'   => '7030A0',
        'Chi tiết'           => '595959',
        'Thiết bị'           => '1F4E79',
        'Số lượng'           => '548235',
        'Giá trị'            => 'BF8F00',
        'Phiếu'              => 'C55A11',
        'Thực hiện'          => '548235',
        'Ghi nhận'           => '595959',
    ];

    protected static function cot(string $key, string $tieuDe, string $nhom, string $kieu, int $rong, ?callable $lay = null): array
    {
        return [
            'key'     => $key,
            'tieu_de' => $tieuDe,
            'nhom'    => $nhom,
            'kieu'    => $kieu,
            'rong'    => $rong,
            'lay'     => $lay ?? fn ($dong) => data_get($dong, $key),
        ];
    }
}
