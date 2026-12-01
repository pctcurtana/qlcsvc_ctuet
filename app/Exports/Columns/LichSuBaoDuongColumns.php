<?php

namespace App\Exports\Columns;

use App\Models\LichSuBaoDuong;

/**
 * Cột của file xuất Lịch sử bảo dưỡng. Thêm cột = thêm 1 dòng.
 *
 * Thiết bị và vị trí lấy theo phiên bản gắn với phiếu (bối cảnh lúc bảo dưỡng), giống trang danh sách.
 */
class LichSuBaoDuongColumns extends BoCot
{
    public static function danhSach(): array
    {
        return [
            self::cot('stt', 'STT', 'Phiếu', 'so', 7, fn ($p, $stt) => $stt),
            self::cot('ngay_bao_duong', 'Ngày bảo dưỡng', 'Phiếu', 'ngay', 13),
            self::cot('loai_bao_duong', 'Loại bảo dưỡng', 'Phiếu', 'text', 13, fn ($p) => LichSuBaoDuong::LOAI[$p->loai_bao_duong] ?? $p->loai_bao_duong),
            self::cot('hinh_thuc_sua_chua', 'Hình thức sửa chữa', 'Phiếu', 'text', 25, fn ($p) => LichSuBaoDuong::HINH_THUC[$p->hinh_thuc_sua_chua] ?? $p->hinh_thuc_sua_chua),
            self::cot('trang_thai', 'Trạng thái', 'Phiếu', 'text', 16, fn ($p) => LichSuBaoDuong::TRANG_THAI[$p->trang_thai] ?? $p->trang_thai),

            self::cot('thietBi.ma_thiet_bi', 'Mã thiết bị', 'Thiết bị', 'text', 14),
            self::cot('thietBi.ten_thiet_bi', 'Tên thiết bị', 'Thiết bị', 'text', 38),
            self::cot('thietBi.serial_number', 'Serial', 'Thiết bị', 'text', 24),

            self::cot('thietBi.phong.khuNha.coSo.ten_co_so', 'Cơ sở', 'Vị trí', 'text', 28),
            self::cot('thietBi.phong.khuNha.ten_khu_nha', 'Toà nhà', 'Vị trí', 'text', 20),
            self::cot('thietBi.phong.ma_phong', 'Mã phòng', 'Vị trí', 'text', 12),
            self::cot('thietBi.phong.ten_phong', 'Tên phòng', 'Vị trí', 'text', 28),

            self::cot('noi_dung', 'Nội dung', 'Thực hiện', 'text', 50),
            self::cot('chi_phi', 'Chi phí (VNĐ)', 'Thực hiện', 'tien', 16),
            self::cot('nguoi_thuc_hien', 'Người thực hiện', 'Thực hiện', 'text', 22),
            self::cot('don_vi_thuc_hien', 'Đơn vị thực hiện', 'Thực hiện', 'text', 24),
            self::cot('dot_kiem_tra', 'Đợt kiểm tra', 'Thực hiện', 'text', 36, fn ($p) => self::dotKiemTra($p->dotKiemTraThietBi)),
            self::cot('ghi_chu', 'Ghi chú', 'Thực hiện', 'text', 36),

            self::cot('created_at', 'Ngày tạo', 'Ghi nhận', 'ngay_gio', 17),
            self::cot('updated_at', 'Cập nhật lần cuối', 'Ghi nhận', 'ngay_gio', 17),
        ];
    }

    /** Tên đợt kèm khoảng ngày, giống cửa sổ chi tiết phiếu. */
    public static function dotKiemTra($dot): ?string
    {
        if (!$dot) {
            return null;
        }
        $ten  = $dot->ten_dot ?: 'Đợt không tên';
        $ngay = fn ($d) => $d ? $d->format('d/m/Y') : '—';

        return $dot->ngay_bat_dau || $dot->ngay_ket_thuc
            ? "{$ten} ({$ngay($dot->ngay_bat_dau)} - {$ngay($dot->ngay_ket_thuc)})"
            : $ten;
    }
}
