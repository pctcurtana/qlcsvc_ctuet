<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class Import extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'module',
        'file_path',
        'original_filename',
        'status',
        'total',
        'created',
        'updated',
        'errors',
        'error_details',
        'execution_time',
        'error_message',
    ];

    protected $casts = [
        'total' => 'integer',
        'created' => 'integer',
        'updated' => 'integer',
        'errors' => 'integer',
        'execution_time' => 'float',
        'error_details' => 'array',
    ];

    /**
     * Relationship với User thực hiện import.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Đánh dấu thất bại các import bị kẹt:
     * - pending quá 2 giờ: chưa có worker nhận job.
     * - processing quá timeout của job: worker dừng giữa chừng (job có tries = 1, không chạy lại).
     *
     * Không đẩy lại job: job đang chờ vẫn nằm trong hàng đợi, đẩy lại chỉ tạo bản trùng.
     * Được gọi trước khi hiển thị trạng thái import và trong vòng lặp của worker.
     */
    public static function cleanupStaleImports()
    {
        $biKet = self::where(function ($q) {
                $q->where('status', 'pending')->where('updated_at', '<=', now()->subSeconds(7200));
            })
            ->orWhere(function ($q) {
                $q->where('status', 'processing')
                  ->where('updated_at', '<=', now()->subSeconds(3660)); // = ProcessExcelImport::$timeout (3600) + 60
            })
            ->get();

        foreach ($biKet as $import) {
            $import->update([
                'status'        => 'failed',
                'error_message' => $import->status === 'pending'
                    ? 'Tiến trình import bị hủy do chưa có worker xử lý sau 2 giờ. Vui lòng kiểm tra worker rồi import lại.'
                    : 'Worker dừng giữa chừng khi đang import. Vui lòng import lại.',
            ]);

            if (Storage::disk('local')->exists($import->file_path)) {
                Storage::disk('local')->delete($import->file_path);
            }

            Log::warning("cleanupStaleImports: Import #{$import->id} bị kẹt, đánh dấu failed.");
        }
    }
}

