<?php

namespace App\Exports\Columns;

use App\Models\ThietBi;
use Carbon\Carbon;

/**
 * Định nghĩa cột của file xuất Thiết bị. Thêm cột = thêm 1 dòng.
 *
 * Mỗi cột: key (thuộc tính lấy giá trị, đi qua được quan hệ: 'phong.ten_phong'), tiêu đề, nhóm,
 * kiểu (text | so | nam | so_le | tien | ngay), độ rộng, và hàm lấy giá trị ($dong, $stt) nếu không lấy thẳng theo key.
 */
class ThietBiColumns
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
    ];

    public static function chiTiet(): array
    {
        $homNay = now('Asia/Ho_Chi_Minh');

        return [
            self::cot('stt', 'STT', 'Định danh', 'so', 7, fn ($tb, $stt) => $stt),
            self::cot('ma_thiet_bi', 'Mã thiết bị', 'Định danh', 'text', 14),
            self::cot('ten_thiet_bi', 'Tên thiết bị', 'Định danh', 'text', 38),
            self::cot('serial_number', 'Serial', 'Định danh', 'text', 24),
            self::cot('loai_thiet_bi', 'Loại', 'Định danh', 'text', 13, fn ($tb) => self::loai($tb)),

            self::cot('phong.khuNha.coSo.ten_co_so', 'Cơ sở', 'Vị trí', 'text', 28),
            self::cot('phong.khuNha.ten_khu_nha', 'Toà nhà', 'Vị trí', 'text', 20),
            self::cot('phong.ma_phong', 'Mã phòng', 'Vị trí', 'text', 12),
            self::cot('phong.ten_phong', 'Tên phòng', 'Vị trí', 'text', 28),

            self::cot('hang_san_xuat', 'Hãng SX', 'Thông tin mua', 'text', 16),
            self::cot('model', 'Model', 'Thông tin mua', 'text', 18),
            self::cot('nam_san_xuat', 'Năm SX', 'Thông tin mua', 'nam', 9),
            self::cot('nam_mua', 'Năm mua', 'Thông tin mua', 'nam', 9),
            self::cot('ngay_mua', 'Ngày mua', 'Thông tin mua', 'ngay', 12),
            self::cot('gia_tri', 'Giá trị (VNĐ)', 'Thông tin mua', 'tien', 16),
            self::cot('tuoi', 'Tuổi thiết bị (năm)', 'Thông tin mua', 'so_le', 11, fn ($tb) => self::tuoi($tb->ngay_mua, $tb->nam_mua, $homNay)),

            self::cot('trang_thai', 'Trạng thái', 'Tình trạng', 'text', 15, fn ($tb) => ThietBi::TRANG_THAI[$tb->trang_thai] ?? $tb->trang_thai),

            self::cot('chu_ky_bao_duong', 'Chu kỳ (tháng)', 'Bảo dưỡng', 'so', 10),
            self::cot('ngay_bao_duong_cuoi', 'Ngày BD cuối', 'Bảo dưỡng', 'ngay', 12),
            self::cot('ngay_bao_duong_tiep_theo', 'Ngày BD tiếp theo', 'Bảo dưỡng', 'ngay', 12),
            self::cot('so_ngay_con_lai', 'Số ngày còn lại (≤ 0 = quá hạn)', 'Bảo dưỡng', 'so', 15),
            self::cot('tinh_trang_bd', 'Tình trạng BD', 'Bảo dưỡng', 'text', 15, fn ($tb) => self::tinhTrangBaoDuong($tb->so_ngay_con_lai)),

            self::cot('so_lan_bao_duong', 'Số lần bảo dưỡng/sửa chữa', 'Lịch sử vận hành', 'so', 14),
            self::cot('tong_chi_phi', 'Tổng chi phí (VNĐ)', 'Lịch sử vận hành', 'tien', 16),
            self::cot('ngay_sua_chua_gan_nhat', 'Ngày sửa chữa gần nhất', 'Lịch sử vận hành', 'ngay', 13),
            self::cot('so_su_co', 'Số sự cố đã báo', 'Lịch sử vận hành', 'so', 11),
            self::cot('so_su_co_mo', 'Số sự cố đang mở', 'Lịch sử vận hành', 'so', 11),

            self::cot('thong_so_ky_thuat', 'Thông số kỹ thuật', 'Chi tiết', 'text', 45),
            self::cot('mo_ta', 'Mô tả', 'Chi tiết', 'text', 45),
        ];
    }

    public static function tongHop(): array
    {
        return [
            self::cot('ten_co_so', 'Cơ sở', 'Vị trí', 'text', 28),
            self::cot('ten_khu_nha', 'Toà nhà', 'Vị trí', 'text', 20),
            self::cot('ma_phong', 'Mã phòng', 'Vị trí', 'text', 12),
            self::cot('ten_phong', 'Tên phòng', 'Vị trí', 'text', 28),

            self::cot('ten_thiet_bi', 'Tên thiết bị', 'Thiết bị', 'text', 38),
            self::cot('loai_thiet_bi', 'Loại', 'Thiết bị', 'text', 13, fn ($d) => self::loai($d)),
            self::cot('hang_san_xuat', 'Hãng SX', 'Thiết bị', 'text', 16),
            self::cot('model', 'Model', 'Thiết bị', 'text', 18),

            self::cot('so_luong', 'Số lượng', 'Số lượng', 'so', 11),
            self::cot('so_tot', 'Tốt', 'Số lượng', 'so', 11),
            self::cot('so_can_sua_chua', 'Cần sửa chữa', 'Số lượng', 'so', 11),
            self::cot('so_hu_hong', 'Hư hỏng', 'Số lượng', 'so', 11),

            self::cot('tong_gia_tri', 'Tổng giá trị (VNĐ)', 'Giá trị', 'tien', 20),
        ];
    }

    /** Đến hạn đúng hôm nay tính là quá hạn, giống trang Thống kê và bộ lọc "cần bảo dưỡng". */
    public static function tinhTrangBaoDuong($soNgayConLai): ?string
    {
        if ($soNgayConLai === null) {
            return null;
        }
        if ($soNgayConLai <= 0) {
            return 'Quá hạn';
        }
        return $soNgayConLai <= 30 ? 'Sắp đến hạn' : 'Trong hạn';
    }

    /** Tuổi tính từ ngày mua; không có ngày mua thì lấy theo năm mua. */
    public static function tuoi($ngayMua, $namMua, Carbon $homNay): ?float
    {
        if ($ngayMua) {
            return max(0, round(Carbon::parse($ngayMua)->diffInDays($homNay, false) / 365.25, 1));
        }
        return $namMua ? max(0, $homNay->year - $namMua) : null;
    }

    private static function loai($dong): string
    {
        return ThietBi::LOAI[$dong->loai_thiet_bi] ?? $dong->loai_thiet_bi;
    }

    private static function cot(string $key, string $tieuDe, string $nhom, string $kieu, int $rong, ?callable $lay = null): array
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
