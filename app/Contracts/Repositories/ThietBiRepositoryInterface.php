<?php

namespace App\Contracts\Repositories;

use App\Models\ThietBi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;

interface ThietBiRepositoryInterface
{
    /**
     * Lấy danh sách thiết bị có phân trang và filter
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    /**
     * Đếm thiết bị hiện hành khớp bộ lọc (cùng bộ lọc với paginate)
     *
     * @param array $filters
     * @return int
     */
    public function demTheoBoLoc(array $filters = []): int;

    /**
     * Query xuất Excel chi tiết: mỗi dòng 1 thiết bị, kèm số liệu vận hành gộp mọi phiên bản
     *
     * @param array $filters
     * @return Builder
     */
    public function queryXuatChiTiet(array $filters = []): Builder;

    /**
     * Query xuất Excel tổng hợp: nhóm theo vị trí, tên, loại, hãng, model
     *
     * @param array $filters
     * @return QueryBuilder
     */
    public function queryXuatTongHop(array $filters = []): QueryBuilder;

    /**
     * Dòng tổng cộng của sheet tổng hợp
     *
     * @param array $filters
     * @return array
     */
    public function tongCongXuat(array $filters = []): array;

    /**
     * Lấy tất cả thiết bị
     *
     * @param array $columns
     * @return Collection
     */
    public function all(array $columns = ['*']): Collection;

    /**
     * Lấy thiết bị theo ID
     *
     * @param int $id
     * @return ThietBi|null
     */
    public function find(int $id): ?ThietBi;

    /**
     * Tạo thiết bị mới
     *
     * @param array $data
     * @return ThietBi
     */
    public function create(array $data): ThietBi;

    /**
     * Cập nhật thiết bị
     *
     * @param int $id
     * @param array $data
     * @return ThietBi
     */
    public function update(int $id, array $data): ThietBi;

    /**
     * Xóa thiết bị
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * Lấy thiết bị đang hoạt động với thông tin phòng
     *
     * @param array $columns
     * @return Collection
     */
    public function getActive(array $columns = ['*']): Collection;

    /**
     * Đếm tổng số lượng thiết bị
     *
     * @return int
     */
    public function getTotalQuantity(): int;

    /**
     * Tính tổng giá trị thiết bị
     *
     * @return float
     */
    public function getTotalValue(): float;

    /**
     * Lấy thiết bị theo phòng
     *
     * @param int $phongId
     * @return Collection
     */
    public function getByPhong(int $phongId): Collection;

    /**
     * Lấy thống kê theo loại thiết bị
     *
     * @return Collection
     */
    public function getStatsByType(): Collection;

    /**
     * Lấy thiết bị cần bảo dưỡng
     *
     * @return Collection
     */
    public function getNeedMaintenance(): Collection;

    /**
     * Lấy danh sách thiết bị lịch sử (đã lưu kho) có phân trang và filter
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function paginateArchived(array $filters = [], int $perPage = 12): LengthAwarePaginator;

    /**
     * Thống kê tổng quan thiết bị trong kho
     *
     * @return array
     */
    public function getKhoStats(): array;

    /**
     * Lấy danh sách thiết bị cho quản lý QR có phân trang và filter (kèm phòng, khu nhà, cơ sở)
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function paginateForQr(array $filters = [], int $perPage = 10): LengthAwarePaginator;

    /**
     * Tạo lại QR token cho thiết bị
     *
     * @param int $id
     * @return bool
     */
    public function regenerateQrToken(int $id): bool;

    /**
     * Lấy thiết bị theo QR token (kèm phòng, khu nhà, cơ sở)
     *
     * @param string $token
     * @return ThietBi|null
     */
    public function getByQrToken(string $token): ?ThietBi;
}

