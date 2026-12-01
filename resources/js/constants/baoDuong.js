// Nhãn của phiếu bảo dưỡng cho mọi trang. File Excel lấy nhãn ở App\Models\LichSuBaoDuong: sửa thì sửa cả hai.
export const LOAI_BAO_DUONG = {
    dinh_ky: { label: 'Bảo dưỡng định kỳ', color: 'blue' },
    sua_chua: { label: 'Sửa chữa', color: 'orange' },
    thay_the: { label: 'Thay thế linh kiện', color: 'red' },
};

export const HINH_THUC_SUA_CHUA = {
    dot_xuat: { label: 'Sửa chữa đột xuất' },
    dinh_ky_kiem_tra: { label: 'Sửa chữa kiểm tra định kỳ' },
};

export const TRANG_THAI_BAO_DUONG = {
    hoan_thanh: { label: 'Hoàn thành', color: 'green' },
    dang_thuc_hien: { label: 'Đang thực hiện', color: 'blue' },
    chua_thuc_hien: { label: 'Chưa thực hiện', color: 'orange' },
};

export const thanhOptions = (nhan) => Object.entries(nhan).map(([value, { label }]) => ({ value, label }));
