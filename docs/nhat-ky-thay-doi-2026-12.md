# Nhật ký thay đổi 01–02/12/2026

Ghi lại những gì đã làm, vì sao làm như vậy, và sửa ở đâu nếu sau này cần đổi tiếp.

| # | Phần | Commit |
|---|---|---|
| 1 | Sửa bộ lọc Select ở các trang danh sách | `0c70403` |
| 2 | Xuất Excel thiết bị | `96870e7`, `ac09dba` |
| 3 | Lịch sử bảo dưỡng: lọc khoảng ngày + xuất Excel | `d3f0997` |
| 4 | Thống nhất nhãn bảo dưỡng | `131c5d8` (bản đầu là `4380f98`, đã sửa lời nhắn commit) |
| 5 | Hình thức sửa chữa suy ra từ đợt kiểm tra | `36a1946` |
| 6 | Queue import: cách chạy worker, sửa job bị đẩy lặp | chưa commit lúc viết mục này |
| 7 | Múi giờ (chấp nhận lỗi lúc 0h–7h), sửa giờ in ra và ô Thiết bị | `459b321` |
| 8 | Việc còn tồn | — |

Không phần nào có migration.

---

## 1. Bộ lọc Select ở các trang danh sách

**Lỗi ban đầu (trang Quản lý mã QR)**
- Chọn bộ lọc xong, Select hiện ID thay vì tên.
- Bấm X, trang tải lại nhưng bộ lọc vẫn còn.
- Bộ lọc cấp con (toà nhà, phòng) hiện "No data".

**Nguyên nhân**
1. `MainLayout` có `key={url}` và thay nội dung bằng Skeleton khi điều hướng, nên `TabPhong` / `TabThietBi` bị dựng lại, state khởi tạo lại từ `filters`.
2. `filters` từ URL là chuỗi (`"8"`), còn `option.value` là số: Select không khớp, so sánh `===` luôn sai.
3. `params.x ?? state`: khi xoá (`undefined`) lại rơi về giá trị cũ.

**Cách sửa**
- Ép số khi khởi tạo state: `Number(filters.x) || ''`.
- Truyền tham số theo mẫu `doFilter(overrides)` với `...overrides`, để "không truyền" khác "truyền rỗng".
- Helper [boParamRong.js](../resources/js/utils/boParamRong.js) bỏ tham số rỗng khỏi URL (giữ số 0 vì là tầng trệt). Dùng ở 10 trang danh sách.

**Không sửa `MainLayout`:** nếu bỏ remount, các dòng đã tick để in QR được giữ qua trang, trong khi chức năng in chỉ lấy dữ liệu trang hiện tại nên sẽ in thiếu.

---

## 2. Xuất Excel thiết bị

Nút "Xuất Excel" ở trang Danh sách thiết bị, route `GET /thiet-bi/export`, quyền `thiet-bi,can_export`.

### Quyết định chính
- **Tải trực tiếp, không queue.** Tối đa 10.000 dòng; vượt thì báo người dùng lọc bớt. Production chỉ khoảng 1.200 thiết bị.
- **Cùng bộ lọc với trang danh sách:** `ThietBiRepository::queryDanhSach()` dùng cho cả phân trang, sheet chi tiết và sheet tổng hợp.
- **Số liệu vận hành gộp mọi phiên bản** của thiết bị: phiếu và sự cố đã xong nằm lại ở bản cũ, nên gom theo `COALESCE(ban_ghi_goc_id, id)` bằng `leftJoinSub`. `withCount` không làm được việc này.
- **Đến hạn hôm nay = Quá hạn**, khớp trang Thống kê. Tính bằng `CURDATE()` của MySQL vì app chạy giờ UTC.
- **Sheet Tổng hợp** nhóm theo id phòng và thêm cột Mã phòng (có 34 phòng trùng tên trong một toà). Nhóm chữ theo `utf8mb4_bin` để "Đèn" không gộp với "Đen"; hệ quả là "Dell" và "DELL" cũng là hai nhóm.
- **Dòng tổng cách dữ liệu 1 dòng trống**, vì Excel tự nới AutoFilter sang dòng liền kề.
- **Chữ luôn ghi dạng text:** giữ số 0 đầu của mã/serial, chặn dữ liệu bắt đầu bằng `=` thành công thức.
- **Định dạng đặt theo cột trước khi ghi** (không duyệt từng ô) nên nhanh và nhẹ; vì vậy vùng dữ liệu không kẻ khung. Đo được: 10.000 dòng mất 11 giây, 246 MB RAM.

### Khung export dùng chung

| Muốn làm | Sửa ở đâu |
|---|---|
| Thêm cột | 1 dòng trong [ThietBiColumns](../app/Exports/Columns/ThietBiColumns.php) hoặc [LichSuBaoDuongColumns](../app/Exports/Columns/LichSuBaoDuongColumns.php); số liệu mới thì thêm cả vào query |
| Thêm nhóm màu | `MAU_NHOM` trong [BoCot](../app/Exports/Columns/BoCot.php) |
| Thêm kiểu định dạng | `DINH_DANG` và `giaTri()` trong [BangDuLieuSheet](../app/Exports/Sheets/BangDuLieuSheet.php) |
| Thêm sheet thiết bị | 1 class kế thừa `BangDuLieuSheet`, khai báo trong [ThietBiExport](../app/Exports/ThietBiExport.php) |
| Thêm bộ lọc thiết bị | `queryDanhSach()` ở `ThietBiRepository`, `BO_LOC` ở `ThietBiController`, `moTaBoLoc()` ở `ThietBiService` |
| Đổi giới hạn dòng | `BangDuLieuSheet::GIOI_HAN` |

---

## 3. Lịch sử bảo dưỡng: lọc khoảng ngày và xuất Excel

### Lọc khoảng ngày
- RangePicker theo `ngay_bao_duong`, mốc nhanh: Tháng này, Quý này, Năm nay, Năm trước (trọn kỳ).
- Tham số URL: `ngay_bao_duong_tu`, `ngay_bao_duong_den`. Chỉ có một đầu cũng lọc được.
- Ngày sai định dạng trên URL bị bỏ qua (`LichSuBaoDuongController::boLoc()`), không lọt xuống SQL.
- Bộ lọc nằm trong `LichSuBaoDuongRepository::queryLoc()`, dùng chung cho danh sách, tổng chi phí và Excel.

### Xuất Excel
- Route `GET /lich-su-bao-duong/export`, quyền `lich-su-bao-duong,can_export`, tối đa 10.000 phiếu.
- **Thiết bị và vị trí lấy theo phiên bản gắn với phiếu** (bối cảnh lúc bảo dưỡng), giống màn hình và khớp với tìm kiếm.
- **Hai dòng tổng:** "Tổng chi phí phiếu đã hoàn thành" và "Tổng tất cả phiếu trong file". File thiết bị chỉ tính phiếu hoàn thành, nên so hai file thì dùng dòng thứ nhất.
- Ngày tạo, cập nhật đổi sang giờ Việt Nam (DB lưu UTC).

---

## 4. Thống nhất nhãn bảo dưỡng

| `loai_bao_duong` | Nhãn |
|---|---|
| `dinh_ky` | Bảo dưỡng định kỳ |
| `sua_chua` | Sửa chữa |
| `thay_the` | Thay thế linh kiện |

- Frontend: [constants/baoDuong.js](../resources/js/constants/baoDuong.js). Backend (Excel): `LOAI`, `TRANG_THAI` trong [LichSuBaoDuong](../app/Models/LichSuBaoDuong.php). **Đổi nhãn thì sửa cả hai nơi.**
- Form QR vẫn ghi "Đang sửa chữa" (mã riêng `dang_sua_chua`, trùng cách gọi của Báo cáo sự cố), còn phiếu ghi "Đang thực hiện". Cố ý để nguyên.

---

## 5. Hình thức sửa chữa suy ra từ đợt kiểm tra

### Trước đây
- `loai_bao_duong` = làm gì. `hinh_thuc_sua_chua` = trong hay ngoài đợt. `dot_kiem_tra_thiet_bi_id` = đợt nào. Hai trường sau lặp thông tin của nhau.
- Form quản trị không có ô hình thức nên phiếu luôn là `dot_xuat` và **không bao giờ gắn được đợt**; sự cố xử lý qua đó bị thiếu khi lọc theo đợt.
- Phiếu mở trong đợt, hoàn thành sau khi đợt đóng thì mất đợt, hoặc bị chuyển sang đợt mới.
- Đóng sự cố bằng phiếu ngoài đợt thì đợt của sự cố bị ghi đè thành null.
- Xoá đợt đã đóng làm phiếu và sự cố mất đợt (khoá ngoại `nullOnDelete`).

### Bây giờ: một nguồn duy nhất là `dot_kiem_tra_thiet_bi_id`

**Nhãn "Hình thức"** (`LichSuBaoDuong::getNhanHinhThucAttribute()`, gửi xuống frontend là `nhan_hinh_thuc`; hiện ở chi tiết phiếu và cột D của Excel):

| Đợt của phiếu | Cột cũ `hinh_thuc_sua_chua` | Nhãn |
|---|---|---|
| có | bất kỳ | Theo đợt kiểm tra |
| không | `dinh_ky_kiem_tra` | Theo đợt kiểm tra (đợt đã bị xoá) |
| không | còn lại | Phát sinh ngoài đợt |

Cột `hinh_thuc_sua_chua` **vẫn còn trong DB** nhưng không ghi nữa, chỉ đọc cho dòng thứ hai. Phiếu mới nhận mặc định `dot_xuat` của DB, giá trị này không còn ý nghĩa.

### Quy tắc

**Phiếu**
1. Ô "Đợt kiểm tra" có ở form Thêm, Sửa và form QR. Để trống = không thuộc đợt.
2. Chọn được: đợt đang mở, và đợt sẵn có của phiếu dù đã đóng (`DotKiemTraThietBiService::dotChoPhieu()`). Server kiểm tra lại bằng đúng danh sách này.
3. Form QR: phiếu đã có đợt thì ô bị khoá, server luôn giữ đợt đó.
4. Form Sửa của quản trị: đổi hoặc bỏ đợt được, để chữa khi chọn nhầm.
5. Trang cũ chưa có ô đợt gửi lên vẫn lưu được và không làm mất đợt của phiếu.

**Sự cố**
1. Báo qua QR phòng thì chưa gắn đợt. Sự cố nhận đợt từ phiếu xử lý nó.
2. Đã có đợt thì giữ, dù được sửa bằng phiếu ngoài đợt, phiếu của đợt khác, hay sau khi đợt đóng (`BaoCaoSuCoRepository::nhanDot()`, dùng `COALESCE`).
3. Quản trị đổi đợt của phiếu: sự cố của cùng thiết bị, **đã được xử lý** và đang mang đúng đợt cũ của phiếu thì đổi theo (bỏ đợt thì về null). Mang đợt khác thì giữ nguyên (`LichSuBaoDuongService::doiDotSuCo()`).
   - Thiết bị còn phiếu khác cùng đợt cũ: **không đổi**, vì sự cố không lưu nó nhận đợt từ phiếu nào.
   - Phiếu chưa có đợt rồi thêm đợt: sự cố đã xử lý, chưa có đợt sẽ nhận theo. Nhờ vậy lỡ bỏ đợt rồi chọn lại thì sự cố có lại đợt.
   - Phiếu ở trạng thái "Chưa thực hiện" không đụng tới sự cố.

**Xoá đợt:** chặn nếu đang bật, hoặc đã có phiếu / sự cố (báo kèm số lượng).

### Luồng xử lý

```text
Lưu phiếu (form quản trị hoặc QR)
 ├─ kiểm tra đợt có trong dotChoPhieu()
 ├─ QR: đợt = đợt sẵn có của phiếu, không có thì lấy ô vừa chọn
 ├─ lưu phiếu
 ├─ sửa phiếu mà đợt thay đổi → doiDotSuCo()
 └─ dongBoBaoCaoSuCo(): chuyển trạng thái sự cố đang mở, sự cố chưa có đợt thì nhận đợt của phiếu
(tất cả trong một transaction)
```

### File đã sửa

| File | Thay đổi |
|---|---|
| [DotKiemTraThietBiService](../app/Services/DotKiemTraThietBiService.php) | `dotChoPhieu()`, chặn xoá đợt có dữ liệu |
| [LichSuBaoDuongService](../app/Services/LichSuBaoDuongService.php) | `doiDotSuCo()` gọi trong `update()` |
| [LichSuBaoDuongRepository](../app/Repositories/LichSuBaoDuongRepository.php) + interface | `coPhieuKhacCungDot()` |
| [BaoCaoSuCoRepository](../app/Repositories/BaoCaoSuCoRepository.php) + interface | `nhanDot()`, `doiDot()` |
| [BaoCaoSuCoService](../app/Services/BaoCaoSuCoService.php) | `doiDotTheoPhieu()` |
| [BaoCaoSuCoController](../app/Http/Controllers/BaoCaoSuCoController.php) | Form QR: bỏ hình thức, nhận ô đợt, giữ đợt của phiếu |
| [LichSuBaoDuongController](../app/Http/Controllers/LichSuBaoDuongController.php) | Gửi `dots` xuống form Thêm, Sửa |
| [Store](../app/Http/Requests/LichSuBaoDuong/StoreLichSuBaoDuongRequest.php) / [UpdateLichSuBaoDuongRequest](../app/Http/Requests/LichSuBaoDuong/UpdateLichSuBaoDuongRequest.php) | Kiểm tra ô đợt |
| [LichSuBaoDuong](../app/Models/LichSuBaoDuong.php), [BaoCaoSuCo](../app/Models/BaoCaoSuCo.php) | Nhãn suy ra, bỏ fillable cột cũ; sửa chú thích |
| [LichSuBaoDuongColumns](../app/Exports/Columns/LichSuBaoDuongColumns.php) | Cột "Hình thức" |
| [Create](../resources/js/components/LichSuBaoDuong/Create.jsx), [Edit](../resources/js/components/LichSuBaoDuong/Edit.jsx), [SuaChuaForm](../resources/js/components/BaoCao/SuaChuaForm.jsx) | Ô "Đợt kiểm tra" |
| [Index](../resources/js/components/LichSuBaoDuong/Index.jsx) | Dòng "Hình thức" trong chi tiết phiếu |
| [baoDuong.js](../resources/js/constants/baoDuong.js) | `dotOptions()`, bỏ nhãn hình thức cũ |

Báo cáo sự cố (danh sách, bộ lọc đợt, Excel) không phải sửa, vì vốn đã đọc cột đợt của sự cố.

### Hạn chế
Phiếu **cũ** có `dinh_ky_kiem_tra` mà quản trị tự bỏ đợt sẽ hiện "(đợt đã bị xoá)". Cột cũ chỉ đọc không ghi nên không phân biệt được với đợt bị xoá thật.

### Đã kiểm tra
Chạy trên DB tạm (đã xoá), gọi qua route thật: chọn đợt hợp lệ / không hợp lệ, phiếu mở trong đợt rồi hoàn thành sau khi đợt đóng, sự cố giữ đợt, sửa nhầm đợt, nhãn đợt đã xoá (chi tiết và Excel), chặn xoá, lọc sự cố theo đợt. Trên trình duyệt: form Thêm, Sửa, QR và chi tiết phiếu; riêng bước bấm Lưu ở form QR chỉ thử qua route. Script test không giữ lại trong repo.

---

## 6. Queue import

### Import quay mãi không xong

Job import nằm ở hàng đợi `imports`. `php artisan queue:work` chỉ nghe `default` nên không bao giờ thấy job. Chạy đúng:

```powershell
php artisan queue:work --queue=imports,default --timeout=3600
```

Cần bật cả Redis và MySQL. Hai chức năng xuất Excel ở mục 2 và 3 **không** dùng queue.

### Job import bị đẩy lặp (đã sửa)

**Lỗi:** `Import::cleanupStaleImports()` coi import `pending` quá 30 giây là kẹt, đặt lại `pending` rồi đẩy thêm job. Import vốn đã `pending` nên lệnh `update()` không đổi gì; Laravel không ghi xuống DB, `updated_at` đứng yên, và lần gọi nào cũng đẩy thêm một job. Hàm này chạy mỗi lần mở trang có nút Import, mở Lịch sử import, và mỗi 60 giây ở mọi worker. Khi worker tắt hoặc nghe sai hàng đợi, job dồn lên (lần 01/12: 18 job trong 10 phút). Không nhập trùng vì job nhận việc nguyên tử, các bản trùng tự bỏ qua.

Đẩy lại job cũng không giúp gì: job gốc vẫn nằm trong hàng đợi, chỉ là chưa có worker nhận.

**Lỗi đi kèm:** import `processing` quá 3.660 giây bị đặt lại và đẩy job mới, va với `$tries = 1`. Khi worker lấy lại job cũ, Laravel đánh hỏng nó và gọi `failed()`, mà `failed()` ghi `failed` cả khi import đã `completed`.

**Cách sửa:**
- `cleanupStaleImports()` không đẩy lại job nữa, chỉ đánh dấu thất bại: `pending` quá 2 giờ ("chưa có worker xử lý"), `processing` quá 3.660 giây ("worker dừng giữa chừng"). Có xoá file tạm.
- `ProcessExcelImport::failed()` không ghi đè import đã `completed`.

**Đánh đổi:** nếu Redis làm mất job (hiếm), import chờ 2 giờ rồi báo thất bại để import lại, thay vì tự đẩy lại.

**Đã kiểm tra** (DB tạm và Redis DB riêng, đã xoá): gọi dọn dẹp 10 lần không đẩy job nào; pending quá 2 giờ và processing quá 3.660 giây thành `failed`; `failed()` không đụng import đã xong; chạy đầu cuối với worker thật: lúc worker tắt gọi `/imports/status` 5 lần vẫn chỉ 1 job, bật worker thì import xong.

---

## 7. Múi giờ: chấp nhận lỗi lúc 0h–7h, chỉ sửa giờ in ra

**Lỗi đã biết:** app chạy giờ UTC (`config/app.php` → `timezone`), nên mọi chỗ PHP tính "hôm nay" lệch 7 tiếng so với giờ Việt Nam. Hệ quả chỉ xảy ra **từ 0h đến 7h sáng**:
- Không nhập được phiếu bảo dưỡng ngày hôm nay ("không được ở tương lai"), ở cả form quản trị và form QR.
- Đợt kiểm tra mở lúc 7h sáng thay vì 0h; ngày kết thúc vẫn nhận phiếu đến 7h sáng hôm sau.
- Bộ lọc "cần bảo dưỡng", lọc ngày và "tháng này" ở trang Kho lệch một ngày với việc làm trong khoảng giờ đó.
- Sáng mùng 1 Tết dương lịch không nhập được năm sản xuất là năm mới.

Dữ liệu không hỏng (DB vẫn lưu UTC). **Quyết định 02/12/2026: chấp nhận**, vì ít ai thao tác trong khoảng giờ đó, mà sửa tận gốc phải đụng khoảng 24 file. Đã thử sửa rồi hoàn tác.

**Đã sửa, vì sai ở mọi giờ:**
- `BaoCaoSuCoExport`: cột "Thời Gian" trong Excel báo cáo sự cố in giờ UTC (báo lúc 14:30 hiện 07:30).
- `XuatBaoCaoController`: ngày tạo của đợt báo cáo BGD.

Cả hai thêm `->timezone('Asia/Ho_Chi_Minh')` trước `->format(...)`, giống export thiết bị và lịch sử bảo dưỡng.

**Cùng đợt:** form Thêm lịch sử mở bằng `?thiet_bi_id=` hiện số thay vì tên thiết bị (chuỗi so với số). `LichSuBaoDuongController::create()` giờ ép về số.

**Nếu sau này cần sửa hẳn** (có người trực đêm, chạy nhắc bảo dưỡng tự động lúc 0h...): đừng đổi `timezone` của app (dữ liệu cũ đang lưu UTC). Thêm một múi giờ nghiệp vụ trong config, rồi ở mọi chỗ tính ngày dùng `now(<múi giờ đó>)` thay cho `now()`, `today()`, `date('Y')`, `'before_or_equal:today'`; trong SQL truyền ngày bằng tham số thay cho `CURDATE()`. Các chỗ cần đổi tìm bằng:

```powershell
git grep -nE "before_or_equal:today|now\(\)->toDateString|whereDate\(.*now\(\)|whereYear|whereMonth|CURDATE|date\('Y"
```

---

## 8. Việc còn tồn

| Việc | Ghi chú |
|---|---|
| Xoá cột `hinh_thuc_sua_chua` | Chỉ khi không cần nhãn "(đợt đã bị xoá)" nữa |
| Cột `lich_su_bao_duongs.dot_bao_cao_id` | Không chỗ nào ghi, có thể dọn |
| `memory_limit` production | Xuất gần 10.000 thiết bị cần khoảng 250 MB; nếu đang là 128 MB thì nên nâng lên 512 MB |
| Chưa mở file bằng Excel thật | Mới đọc lại bằng PhpSpreadsheet |
