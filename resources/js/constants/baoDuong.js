// Nhãn của phiếu bảo dưỡng cho mọi trang. File Excel lấy nhãn ở App\Models\LichSuBaoDuong: sửa thì sửa cả hai.
export const LOAI_BAO_DUONG = {
    dinh_ky: { label: 'Bảo dưỡng định kỳ', color: 'blue' },
    sua_chua: { label: 'Sửa chữa', color: 'orange' },
    thay_the: { label: 'Thay thế linh kiện', color: 'red' },
};

export const TRANG_THAI_BAO_DUONG = {
    hoan_thanh: { label: 'Hoàn thành', color: 'green' },
    dang_thuc_hien: { label: 'Đang thực hiện', color: 'blue' },
    chua_thuc_hien: { label: 'Chưa thực hiện', color: 'orange' },
};

const ngayVN = (d) => (d ? String(d).slice(0, 10).split('-').reverse().join('/') : '…');

// Các đợt kiểm tra chọn được cho phiếu (server gửi xuống)
export const dotOptions = (dots) => dots.map((d) => ({
    value: d.id,
    label: `${d.ten_dot} (${ngayVN(d.ngay_bat_dau)} – ${ngayVN(d.ngay_ket_thuc)})${d.dang_mo ? '' : ' — đã đóng'}`,
}));

export const thanhOptions = (nhan) => Object.entries(nhan).map(([value, { label }]) => ({ value, label }));
