<?php

namespace App\Jobs;

use App\Http\Controllers\Teacher\SubmissionController;
use App\Models\GradingQueueItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Chấm 1 ảnh phiếu trả lời ở phía server (hàng đợi).
 *
 * Nhờ chạy trong queue worker, quá trình chấm KHÔNG phụ thuộc trình duyệt:
 * người dùng có thể đóng tab / tắt màn hình, worker vẫn chấm tiếp.
 *
 * tries = 1: gradeSingleImage() đã tự bắt mọi lỗi AI và lưu bản ghi "ảnh lỗi",
 * nên không cần retry tự động (tránh tạo bản ghi trùng khi chạy lại).
 */
class GradeQueuedImageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public int $queueItemId)
    {
    }

    public function handle(): void
    {
        $item = GradingQueueItem::find($this->queueItemId);

        if (!$item) {
            return;
        }

        app(SubmissionController::class)->processQueueItem($item);
    }
}
