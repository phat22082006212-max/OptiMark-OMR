<?php

namespace App\Console\Commands;

use App\Http\Controllers\Teacher\SubmissionController;
use App\Models\GradingQueueItem;
use App\Models\SubmissionBatch;
use Illuminate\Console\Command;

/**
 * Chốt các đợt chấm bị "treo": đang ở trạng thái uploading/processing, lâu không
 * cập nhật, nhưng không còn ảnh nào trong hàng đợi (pending/processing).
 *
 * Gồm: đợt cũ của luồng chấm phía trình duyệt trước đây, hoặc đợt bị ngắt giữa chừng
 * (máy sleep, worker chết...). Chạy định kỳ trên VPS qua scheduler, hoặc chạy tay.
 */
class FinalizeStaleGradingBatches extends Command
{
    protected $signature = 'grading:finalize-stale {--minutes=3 : Chỉ xử lý đợt cũ hơn N phút}';

    protected $description = 'Chốt các đợt chấm bị treo (uploading/processing) không còn ảnh trong hàng đợi.';

    public function handle(): int
    {
        $threshold = now()->subMinutes((int) $this->option('minutes'));

        $batches = SubmissionBatch::query()
            ->whereIn('status', ['uploading', 'processing'])
            ->where('updated_at', '<', $threshold)
            ->get(['id', 'title']);

        $controller = app(SubmissionController::class);
        $count = 0;

        foreach ($batches as $batch) {
            $hasPending = GradingQueueItem::where('submission_batch_id', $batch->id)
                ->whereIn('status', ['pending', 'processing'])
                ->exists();

            if ($hasPending) {
                // Còn ảnh thật trong hàng đợi -> để worker xử lý, không chốt.
                continue;
            }

            $controller->maybeFinalizeBatch($batch->id);
            $count++;
            $this->line("Đã chốt đợt #{$batch->id} — {$batch->title}");
        }

        $this->info("Hoàn tất. Đã chốt {$count} đợt bị treo.");

        return self::SUCCESS;
    }
}
