<?php

namespace App\Services;

use App\Contracts\Repositories\LichSuBaoDuongRepositoryInterface;
use App\Contracts\Repositories\ThietBiRepositoryInterface;
use App\Contracts\Services\LichSuBaoDuongServiceInterface;
use App\Exports\Sheets\BangDuLieuSheet;
use App\Exports\Sheets\LichSuBaoDuongSheet;
use App\Models\LichSuBaoDuong;
use App\Models\ThietBi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Services\ThongKeSnapshotService;

class LichSuBaoDuongService
{
    /**
     * @var LichSuBaoDuongRepositoryInterface
     */
    protected $lichSuBaoDuongRepository;

    /**
     * @var ThietBiRepositoryInterface
     */
    protected $thietBiRepository;

    /**
     * LichSuBaoDuongService constructor.
     *
     * @param LichSuBaoDuongRepositoryInterface $lichSuBaoDuongRepository
     * @param ThietBiRepositoryInterface $thietBiRepository
     */
    /**
     * @var BaoCaoSuCoService
     */
    protected $baoCaoSuCoService;

    public function __construct(
        LichSuBaoDuongRepositoryInterface $lichSuBaoDuongRepository,
        ThietBiRepositoryInterface $thietBiRepository,
        BaoCaoSuCoService $baoCaoSuCoService
    ) {
        $this->lichSuBaoDuongRepository = $lichSuBaoDuongRepository;
        $this->thietBiRepository = $thietBiRepository;
        $this->baoCaoSuCoService = $baoCaoSuCoService;
    }

    /**
     * {@inheritDoc}
     */
    public function getAllPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->lichSuBaoDuongRepository->paginate($filters, $perPage);
    }

    /**
     * Dựng file Excel lịch sử bảo dưỡng theo bộ lọc của trang danh sách.
     *
     * @throws \App\Exceptions\ServiceException nếu vượt giới hạn số dòng
     */
    public function taoFileXuat(array $filters, User $nguoiXuat): LichSuBaoDuongSheet
    {
        $tong = $this->lichSuBaoDuongRepository->tongHopChiPhi($filters);
        BangDuLieuSheet::kiemTraGioiHan($tong['so_phieu'], 'phiếu', 'theo khoảng ngày, loại, trạng thái...');

        return new LichSuBaoDuongSheet(
            $this->lichSuBaoDuongRepository->queryDanhSach($filters),
            BangDuLieuSheet::thongTinXuat($nguoiXuat, $this->moTaBoLoc($filters)),
            [
                'Tổng chi phí phiếu đã hoàn thành' => ['chi_phi' => $tong['hoan_thanh']],
                'Tổng tất cả phiếu trong file'     => ['chi_phi' => $tong['tat_ca']],
            ]
        );
    }

    /** Bộ lọc đang áp dụng, dạng chữ để ghi vào đầu file xuất. */
    private function moTaBoLoc(array $filters): string
    {
        $ngay = fn ($key) => empty($filters[$key]) ? null : Carbon::parse($filters[$key])->format('d/m/Y');
        $tu   = $ngay('ngay_bao_duong_tu');
        $den  = $ngay('ngay_bao_duong_den');

        if ($tu && $den) {
            $khoang = "{$tu} - {$den}";
        } elseif ($tu) {
            $khoang = "từ {$tu}";
        } else {
            $khoang = $den ? "đến {$den}" : 'tất cả';
        }

        $moTa = ["Ngày bảo dưỡng: {$khoang}"];
        if (!empty($filters['search'])) {
            $moTa[] = "Từ khoá \"{$filters['search']}\"";
        }
        if (!empty($filters['thiet_bi_id'])) {
            $thietBi = ThietBi::find($filters['thiet_bi_id']);
            $moTa[] = 'Thiết bị: ' . ($thietBi ? "{$thietBi->ma_thiet_bi} - {$thietBi->ten_thiet_bi}" : 'không tồn tại');
        }
        if (!empty($filters['loai_bao_duong'])) {
            $moTa[] = 'Loại: ' . (LichSuBaoDuong::LOAI[$filters['loai_bao_duong']] ?? $filters['loai_bao_duong']);
        }
        if (!empty($filters['trang_thai'])) {
            $moTa[] = 'Trạng thái: ' . (LichSuBaoDuong::TRANG_THAI[$filters['trang_thai']] ?? $filters['trang_thai']);
        }

        return implode('; ', $moTa);
    }

    /**
     * {@inheritDoc}
     */
    public function getById(int $id): LichSuBaoDuong
    {
        $lichSu = $this->lichSuBaoDuongRepository->find($id);
        
        if (!$lichSu) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException('Không tìm thấy lịch sử bảo dưỡng');
        }

        // Load relationship
        $lichSu->load('thietBi');

        return $lichSu;
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $data): LichSuBaoDuong
    {
        $lichSu = DB::transaction(function () use ($data) {
            $lichSu = $this->lichSuBaoDuongRepository->create($data);

            // Cập nhật thông tin bảo dưỡng cho thiết bị nếu hoàn thành
            if ($data['trang_thai'] === 'hoan_thanh') {
                $this->updateThietBiMaintenanceInfo($data['thiet_bi_id'], $data['ngay_bao_duong']);
            }
            $this->dongBoBaoCaoSuCo($data, null, $lichSu->dot_kiem_tra_thiet_bi_id);

            return $lichSu;
        });

        app(ThongKeSnapshotService::class)->onEntityChanged('lich_su_bao_duong');

        return $lichSu;
    }

    /**
     * {@inheritDoc}
     */
    public function update(int $id, array $data): LichSuBaoDuong
    {
        $lichSu = $this->getById($id);
        $oldStatus = $lichSu->trang_thai;

        $updatedLichSu = DB::transaction(function () use ($id, $data, $lichSu, $oldStatus) {
            $updatedLichSu = $this->lichSuBaoDuongRepository->update($id, $data);
            $this->doiDotSuCo($lichSu, $updatedLichSu->dot_kiem_tra_thiet_bi_id);

            // Cập nhật thông tin bảo dưỡng cho thiết bị nếu trạng thái thay đổi thành hoàn thành
            if ($data['trang_thai'] === 'hoan_thanh' && $oldStatus !== 'hoan_thanh') {
                $this->updateThietBiMaintenanceInfo($data['thiet_bi_id'], $data['ngay_bao_duong']);
            }
            $this->dongBoBaoCaoSuCo($data, $oldStatus, $updatedLichSu->dot_kiem_tra_thiet_bi_id);

            return $updatedLichSu;
        });

        app(ThongKeSnapshotService::class)->onEntityChanged('lich_su_bao_duong');

        return $updatedLichSu;
    }

    /**
     * Sửa lại đợt của phiếu: sự cố đang mang đợt cũ của phiếu (tức nhận từ phiếu này) đổi theo, khác thì giữ.
     * Sự cố không lưu nó nhận đợt từ phiếu nào, nên còn phiếu khác cùng đợt cũ thì không đổi để tránh đổi nhầm.
     */
    protected function doiDotSuCo(LichSuBaoDuong $phieuCu, ?int $dotMoi): void
    {
        $dotCu = $phieuCu->dot_kiem_tra_thiet_bi_id;

        if ($dotCu === $dotMoi
            || $phieuCu->trang_thai === 'chua_thuc_hien' // chưa từng xử lý sự cố nào
            || $this->lichSuBaoDuongRepository->coPhieuKhacCungDot($phieuCu)) {
            return;
        }

        $this->baoCaoSuCoService->doiDotTheoPhieu($phieuCu->thiet_bi_id, $dotCu, $dotMoi);
    }

    /**
     * Đồng bộ báo cáo sự cố đang mở của thiết bị theo phiếu (dùng chung cho form admin và QR):
     * - chuyển sang "hoàn thành" → đóng các báo cáo đang mở;
     * - "đang thực hiện" → báo cáo chuyển sang "đang sửa chữa".
     * Báo cáo chưa có đợt thì nhận đợt của phiếu; đã có đợt thì giữ nguyên.
     */
    protected function dongBoBaoCaoSuCo(array $data, ?string $oldStatus, ?int $dotId): void
    {
        $nguoi = $data['nguoi_thuc_hien'] ?? null;
        if (!$nguoi) {
            $nguoi = optional(auth()->user())->name ?? optional(auth()->user())->email ?? 'Hệ thống';
        }

        if ($data['trang_thai'] === 'hoan_thanh' && $oldStatus !== 'hoan_thanh') {
            $this->baoCaoSuCoService->completeReportsForDevice($data['thiet_bi_id'], $nguoi, $dotId);
        } elseif ($data['trang_thai'] === 'dang_thuc_hien') {
            $this->baoCaoSuCoService->updateReportsStatusForDevice($data['thiet_bi_id'], 'dang_sua_chua', $nguoi, $dotId);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function delete(int $id): bool
    {
        $result = $this->lichSuBaoDuongRepository->delete($id);
        app(ThongKeSnapshotService::class)->onEntityChanged('lich_su_bao_duong');
        return $result;
    }

    /**
     * {@inheritDoc}
     * 
     * Cập nhật ngày bảo dưỡng cuối và tính ngày bảo dưỡng tiếp theo cho thiết bị
     */
    public function updateThietBiMaintenanceInfo(int $thietBiId, string $ngayBaoDuong): void
    {
        $thietBi = $this->thietBiRepository->find($thietBiId);

        if (!$thietBi) {
            return;
        }

        // Nhập bù phiếu cũ (ngày sớm hơn) không được kéo lùi ngày bảo dưỡng cuối / tiếp theo (#25)
        if ($thietBi->ngay_bao_duong_cuoi
            && Carbon::parse($ngayBaoDuong)->lt(Carbon::parse($thietBi->ngay_bao_duong_cuoi)->startOfDay())) {
            return;
        }

        $updateData = [
            'ngay_bao_duong_cuoi' => $ngayBaoDuong,
        ];

        // Tính ngày bảo dưỡng tiếp theo nếu có chu kỳ
        if ($thietBi->chu_ky_bao_duong) {
            $updateData['ngay_bao_duong_tiep_theo'] = Carbon::parse($ngayBaoDuong)
                ->addMonths($thietBi->chu_ky_bao_duong)
                ->format('Y-m-d');
        }

        $this->thietBiRepository->update($thietBiId, $updateData);
    }

    /**
     * Thống kê tổng quan lịch sử bảo dưỡng cho KPI cards.
     */
    public function getStats(): array
    {
        return $this->lichSuBaoDuongRepository->getStats();
    }

    /**
     * Đếm số lần sửa chữa của thiết bị.
     */
    public function countSuaChuaByThietBi(int $thietBiId): int
    {
        return $this->lichSuBaoDuongRepository->countByThietBiAndType($thietBiId, 'sua_chua');
    }

    /**
     * Lấy bản ghi đang thực hiện mới nhất của thiết bị.
     */
    public function getDangThucHienByThietBi(int $thietBiId): ?LichSuBaoDuong
    {
        return $this->lichSuBaoDuongRepository->getLatestByThietBiAndStatus($thietBiId, 'dang_thuc_hien');
    }
}

