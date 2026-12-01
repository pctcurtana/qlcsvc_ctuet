<?php

namespace App\Exports\Sheets;

use App\Exceptions\ServiceException;
use App\Exports\Columns\BoCot;
use App\Models\User;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet dạng bảng dựng từ danh sách cột: dòng thông tin, dòng nhóm, dòng tiêu đề, dữ liệu, dòng tổng.
 *
 * Định dạng đặt theo CỘT trước khi ghi dữ liệu nên ô mới tự thừa hưởng, không phải duyệt lại từng ô.
 */
abstract class BangDuLieuSheet extends DefaultValueBinder implements FromQuery, WithTitle, WithHeadings, WithMapping, WithCustomValueBinder, WithStrictNullComparison, WithEvents
{
    /** Số dòng tối đa mỗi lần xuất (tải trực tiếp, không qua queue) */
    const GIOI_HAN = 10000;

    const DINH_DANG = [
        'text'     => '@',
        'so'       => '#,##0',
        'nam'      => '0',
        'so_le'    => '0.0',
        'tien'     => '#,##0',
        'ngay'     => 'dd/mm/yyyy',
        'ngay_gio' => 'dd/mm/yyyy hh:mm',
    ];

    /** @var \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder */
    protected $query;

    /** @var string[] Các dòng thông tin ở đầu sheet (ngày xuất, người xuất, bộ lọc) */
    protected $thongTin;

    /** @var array[] Các dòng tổng ở cuối sheet: nhãn => [key cột => giá trị] */
    protected $tongCong;

    /** @var array[] */
    protected $cot;

    /** @var int */
    private $stt = 0;

    public function __construct($query, array $thongTin, array $tongCong = [])
    {
        $this->query    = $query;
        $this->thongTin = $thongTin;
        $this->tongCong = $tongCong;
        $this->cot      = $this->danhSachCot();
    }

    /**
     * @throws ServiceException nếu vượt giới hạn số dòng
     */
    public static function kiemTraGioiHan(int $soDong, string $doiTuong, string $goiYLoc): void
    {
        if ($soDong > self::GIOI_HAN) {
            $so = fn ($n) => number_format($n, 0, ',', '.');
            throw new ServiceException(
                "Có {$so($soDong)} {$doiTuong} khớp bộ lọc, vượt giới hạn {$so(self::GIOI_HAN)} dòng mỗi lần xuất. Vui lòng lọc bớt ({$goiYLoc}) rồi xuất lại.",
                422
            );
        }
    }

    /** Các dòng đầu sheet. */
    public static function thongTinXuat(User $nguoiXuat, string $boLoc): array
    {
        return [
            'Ngày xuất: ' . now('Asia/Ho_Chi_Minh')->format('H:i d/m/Y'),
            'Người xuất: ' . $nguoiXuat->name,
            'Bộ lọc: ' . $boLoc,
        ];
    }

    abstract protected function danhSachCot(): array;

    abstract protected function tieuDe(): string;

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        $nhom = array_column($this->cot, 'nhom');

        return array_merge(
            [[$this->tieuDe()]],
            array_map(fn ($dong) => [$dong], $this->thongTin),
            // Tên nhóm chỉ ghi ở cột đầu của nhóm (các cột sau được gộp ô)
            [array_map(fn ($i) => $i > 0 && $nhom[$i] === $nhom[$i - 1] ? null : $nhom[$i], array_keys($nhom))],
            [array_column($this->cot, 'tieu_de')]
        );
    }

    public function map($dong): array
    {
        $this->stt++;

        return array_map(fn ($cot) => $this->giaTri($cot['kieu'], $cot['lay']($dong, $this->stt)), $this->cot);
    }

    private function giaTri(string $kieu, $giaTri)
    {
        if ($giaTri === null || $giaTri === '') {
            return null;
        }
        if ($kieu === 'text') {
            return (string) $giaTri;
        }
        if ($kieu === 'ngay') {
            return Date::dateTimeToExcel(Carbon::parse($giaTri));
        }
        if ($kieu === 'ngay_gio') { // DB lưu giờ UTC
            return Date::dateTimeToExcel(Carbon::parse($giaTri)->timezone('Asia/Ho_Chi_Minh'));
        }
        return (float) $giaTri;
    }

    /** Chữ luôn ghi dạng text: giữ số 0 đầu của mã/serial và không cho dữ liệu bắt đầu bằng "=" thành công thức. */
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }
        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event) {
                $this->dinhDangCot($event->sheet->getDelegate());
            },
            AfterSheet::class => function (AfterSheet $event) {
                $sheet    = $event->sheet->getDelegate();
                $dongCuoi = $sheet->getHighestDataRow();
                $this->trinhBayTieuDe($sheet, $dongCuoi);
                $this->ghiTongCong($sheet, $dongCuoi);
                $sheet->setSelectedCell('A1');
            },
        ];
    }

    private function dinhDangCot(Worksheet $sheet): void
    {
        foreach ($this->cot as $i => $cot) {
            $ten = $this->tenCot($i);
            $sheet->getStyle("{$ten}:{$ten}")->getNumberFormat()->setFormatCode(self::DINH_DANG[$cot['kieu']]);
            $sheet->getColumnDimension($ten)->setWidth($cot['rong']);
        }
    }

    private function trinhBayTieuDe(Worksheet $sheet, int $dongCuoi): void
    {
        $dongTieuDe = count($this->thongTin) + 3; // tên sheet + thông tin + nhóm + tiêu đề
        $dongNhom   = $dongTieuDe - 1;
        $cotCuoi    = $this->tenCot(count($this->cot) - 1);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->getStyle("A{$dongNhom}:{$cotCuoi}{$dongTieuDe}")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);
        $sheet->getRowDimension($dongTieuDe)->setRowHeight(48);

        $viTri = [];
        foreach ($this->cot as $i => $cot) {
            $viTri[$cot['nhom']][] = $i;
        }
        foreach ($viTri as $nhom => $cacCot) {
            $dau  = $this->tenCot(min($cacCot));
            $cuoi = $this->tenCot(max($cacCot));
            $sheet->getStyle("{$dau}{$dongNhom}:{$cuoi}{$dongTieuDe}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(BoCot::MAU_NHOM[$nhom] ?? '595959');
            if ($dau !== $cuoi) {
                $sheet->mergeCells("{$dau}{$dongNhom}:{$cuoi}{$dongNhom}");
            }
        }

        $sheet->setAutoFilter("A{$dongTieuDe}:{$cotCuoi}{$dongCuoi}");
        $sheet->freezePane('A' . ($dongTieuDe + 1));
    }

    private function ghiTongCong(Worksheet $sheet, int $dongCuoi): void
    {
        // Cách 1 dòng trống: Excel tự nới AutoFilter sang dòng liền kề, dòng tổng sẽ bị lọc/sắp xếp lẫn vào dữ liệu
        $dong = $dongCuoi + 2;
        foreach ($this->tongCong as $nhan => $giaTri) {
            $sheet->setCellValue("A{$dong}", $nhan);
            foreach ($this->cot as $i => $cot) {
                if (isset($giaTri[$cot['key']])) {
                    $sheet->setCellValue($this->tenCot($i) . $dong, $this->giaTri($cot['kieu'], $giaTri[$cot['key']]));
                }
            }
            $sheet->getStyle("A{$dong}:" . $this->tenCot(count($this->cot) - 1) . $dong)->getFont()->setBold(true);
            $dong++;
        }
    }

    private function tenCot(int $i): string
    {
        return Coordinate::stringFromColumnIndex($i + 1);
    }
}
