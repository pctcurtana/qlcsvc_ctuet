<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LichSuBaoDuong extends Model
{
    use HasFactory;

    protected $table = 'lich_su_bao_duongs';

    /** Nhãn tiếng Việt, khớp với resources/js/constants/baoDuong.js: sửa thì sửa cả hai */
    const LOAI = [
        'dinh_ky'  => 'Bảo dưỡng định kỳ',
        'sua_chua' => 'Sửa chữa',
        'thay_the' => 'Thay thế linh kiện',
    ];

    const TRANG_THAI = [
        'hoan_thanh'     => 'Hoàn thành',
        'dang_thuc_hien' => 'Đang thực hiện',
        'chua_thuc_hien' => 'Chưa thực hiện',
    ];

    protected $fillable = [
        'thiet_bi_id',
        'ngay_bao_duong',
        'loai_bao_duong',
        'dot_bao_cao_id',
        'dot_kiem_tra_thiet_bi_id',
        'noi_dung',
        'chi_phi',
        'nguoi_thuc_hien',
        'don_vi_thuc_hien',
        'ghi_chu',
        'trang_thai',
    ];

    protected $casts = [
        'ngay_bao_duong' => 'date',
        'chi_phi' => 'decimal:2',
    ];

    protected $appends = ['nhan_hinh_thuc'];

    /**
     * Hình thức suy ra từ đợt kiểm tra. Cột hinh_thuc_sua_chua không còn được ghi,
     * chỉ đọc để nhận ra phiếu cũ theo đợt mà đợt đã bị xoá.
     */
    public function getNhanHinhThucAttribute(): string
    {
        if ($this->dot_kiem_tra_thiet_bi_id) {
            return 'Theo đợt kiểm tra';
        }

        return $this->hinh_thuc_sua_chua === 'dinh_ky_kiem_tra'
            ? 'Theo đợt kiểm tra (đợt đã bị xoá)'
            : 'Phát sinh ngoài đợt';
    }

    public function thietBi()
    {
        return $this->belongsTo(ThietBi::class, 'thiet_bi_id');
    }

    public function dotBaoCao()
    {
        return $this->belongsTo(DotBaoCao::class, 'dot_bao_cao_id');
    }

    public function dotKiemTraThietBi()
    {
        return $this->belongsTo(DotKiemTraThietBi::class, 'dot_kiem_tra_thiet_bi_id');
    }
}

