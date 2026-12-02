<?php

namespace App\Contracts\Repositories;

use App\Models\LichSuBaoDuong;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

interface LichSuBaoDuongRepositoryInterface
{
    /**
     * Lấy danh sách lịch sử bảo dưỡng có phân trang và filter
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    /**
     * Query danh sách theo bộ lọc, đã sắp xếp và nạp sẵn quan hệ: dùng cho phân trang và xuất Excel
     *
     * @param array $filters
     * @return Builder
     */
    public function queryDanhSach(array $filters = []): Builder;

    /**
     * Số phiếu và tổng chi phí (tất cả / đã hoàn thành) theo bộ lọc
     *
     * @param array $filters
     * @return array{so_phieu: int, tat_ca: string, hoan_thanh: string}
     */
    public function tongHopChiPhi(array $filters = []): array;

    /**
     * Lấy tất cả lịch sử bảo dưỡng
     *
     * @param array $columns
     * @return Collection
     */
    public function all(array $columns = ['*']): Collection;

    /**
     * Lấy lịch sử bảo dưỡng theo ID
     *
     * @param int $id
     * @return LichSuBaoDuong|null
     */
    public function find(int $id): ?LichSuBaoDuong;

    /**
     * Tạo lịch sử bảo dưỡng mới
     *
     * @param array $data
     * @return LichSuBaoDuong
     */
    public function create(array $data): LichSuBaoDuong;

    /**
     * Cập nhật lịch sử bảo dưỡng
     *
     * @param int $id
     * @param array $data
     * @return LichSuBaoDuong
     */
    public function update(int $id, array $data): LichSuBaoDuong;

    /**
     * Xóa lịch sử bảo dưỡng
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * Lấy lịch sử bảo dưỡng mới nhất của thiết bị
     *
     * @param int $thietBiId
     * @return LichSuBaoDuong|null
     */
    public function getLatestByThietBi(int $thietBiId): ?LichSuBaoDuong;

    /**
     * Thống kê tổng quan lịch sử bảo dưỡng cho KPI cards
     *
     * @return array
     */
    public function getStats(): array;

    /**
     * Đếm số lần bảo dưỡng theo loại cho thiết bị
     *
     * @param int $thietBiId
     * @param string $loaiBaoDuong
     * @return int
     */
    public function countByThietBiAndType(int $thietBiId, string $loaiBaoDuong): int;

    /**
     * Thiết bị của phiếu còn phiếu khác (đã xử lý) cùng đợt không
     *
     * @param LichSuBaoDuong $phieu
     * @return bool
     */
    public function coPhieuKhacCungDot(LichSuBaoDuong $phieu): bool;

    /**
     * Lấy bản ghi mới nhất theo trạng thái cho thiết bị
     *
     * @param int $thietBiId
     * @param string $trangThai
     * @return LichSuBaoDuong|null
     */
    public function getLatestByThietBiAndStatus(int $thietBiId, string $trangThai): ?LichSuBaoDuong;
}

