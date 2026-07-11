<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Mail\ExamResultPublishedMail;
use App\Models\ExamGroup;
use App\Models\SchoolStudent;
use App\Models\SystemSetting;
use App\Support\StudentCodeHelper;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class ExamGroupResultController extends Controller
{
    /**
     * Lưới an toàn: các URL công bố/hủy công bố/gửi thông báo chỉ nhận POST (bấm bằng nút
     * trên trang kỳ thi). Nếu vì lý do nào đó bị mở bằng GET (ví dụ trợ lý AI lỡ đưa thành
     * link), chuyển hướng về trang kỳ thi kèm nhắc nhở thay vì hiện lỗi 405.
     */
    public function redirectActionToExam(ExamGroup $examGroup): RedirectResponse
    {
        return redirect()
            ->route('teacher.exams.show', $examGroup->exam_id)
            ->with('warning', 'Thao tác công bố/hủy công bố/gửi thông báo điểm phải bấm bằng nút trong nhóm thi trên trang kỳ thi, không mở trực tiếp bằng đường link.');
    }

    public function publish(Request $request, ExamGroup $examGroup): RedirectResponse
    {
        $this->ensurePermission($request, 'result.publish');
        $this->ensureOwner($request, $examGroup);

        $validationMessage = $this->validatePublishable($examGroup);

        if ($validationMessage !== null) {
            return back()->with('error', $validationMessage);
        }

        $examGroup->forceFill([
            'results_published_at' => now(),
            'results_published_by' => $request->user()->id,
        ])->save();

        $notificationResult = $this->sendResultNotifications($examGroup);

        SystemLogWriter::write(
            'exam_group',
            'result_publish',
            "Công bố điểm nhóm thi {$examGroup->group_name}.",
            $examGroup,
            [],
            [
                'exam_group_id' => $examGroup->id,
                'sent_count' => $notificationResult['sent_count'],
                'skipped_count' => $notificationResult['skipped_count'],
                'failed_count' => $notificationResult['failed_count'],
            ]
        );

        return back()->with(
            $notificationResult['failed_count'] > 0 ? 'warning' : 'success',
            $this->notificationMessage('Đã công bố điểm', $notificationResult)
        );
    }

    public function unpublish(Request $request, ExamGroup $examGroup): RedirectResponse
    {
        $this->ensurePermission($request, 'result.publish');
        $this->ensureOwner($request, $examGroup);

        $examGroup->forceFill([
            'results_published_at' => null,
            'results_published_by' => null,
        ])->save();

        SystemLogWriter::write(
            'exam_group',
            'result_unpublish',
            "Hủy công bố điểm nhóm thi {$examGroup->group_name}.",
            $examGroup,
            [],
            [
                'exam_group_id' => $examGroup->id,
            ]
        );

        return back()->with('success', 'Đã hủy công bố điểm nhóm thi.');
    }

    public function sendNotifications(Request $request, ExamGroup $examGroup): RedirectResponse
    {
        $this->ensurePermission($request, 'result.publish');
        $this->ensureOwner($request, $examGroup);

        if (!$examGroup->results_published_at) {
            return back()->with('error', 'Chỉ gửi thông báo khi nhóm thi đã được công bố điểm.');
        }

        $notificationResult = $this->sendResultNotifications($examGroup);

        SystemLogWriter::write(
            'exam_group',
            'result_notification_resend',
            "Gửi lại thông báo công bố điểm nhóm thi {$examGroup->group_name}.",
            $examGroup,
            [],
            [
                'exam_group_id' => $examGroup->id,
                'sent_count' => $notificationResult['sent_count'],
                'skipped_count' => $notificationResult['skipped_count'],
                'failed_count' => $notificationResult['failed_count'],
            ]
        );

        return back()->with(
            $notificationResult['failed_count'] > 0 ? 'warning' : 'success',
            $this->notificationMessage('Đã gửi thông báo', $notificationResult)
        );
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403);
    }

    private function ensureOwner(Request $request, ExamGroup $examGroup): void
    {
        $examGroup->loadMissing('exam');

        if ((int) $examGroup->exam?->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền thao tác nhóm thi này.');
        }
    }

    private function validatePublishable(ExamGroup $examGroup): ?string
    {
        if (!$examGroup->submissions()->exists()) {
            return 'Không thể công bố vì nhóm thi chưa có bài chấm.';
        }

        $blockManualReview = SystemSetting::boolValue('omr_block_manual_review_publish', true);
        $allowWarning = SystemSetting::boolValue('omr_allow_warning_publish', true);

        $manualReviewCount = $blockManualReview
            ? $examGroup->submissions()
                ->where('status', 'manual_review')
                ->count()
            : 0;

        if ($manualReviewCount > 0) {
            return "Không thể công bố vì nhóm thi còn {$manualReviewCount} bài cần kiểm tra bắt buộc như thiếu MSSV hoặc sai mã đề.";
        }

        $warningCount = !$allowWarning
            ? $examGroup->submissions()
                ->where('status', 'warning')
                ->count()
            : 0;

        if ($warningCount > 0) {
            return "Không thể công bố vì cấu hình hệ thống đang chặn công bố khi còn bài cảnh báo. Nhóm thi còn {$warningCount} bài trạng thái warning.";
        }

        return null;
    }

    private function sendResultNotifications(ExamGroup $examGroup): array
    {
        $examGroup->loadMissing(['exam', 'examCode']);

        $submissions = $examGroup->submissions()
            ->select(['id', 'student_code'])
            ->whereNotNull('student_code')
            ->get();

        $studentsByKey = $this->studentsBySubmissionCode($submissions);

        $sentCount = 0;
        $skippedCount = 0;
        $failedCount = 0;

        foreach ($submissions->pluck('student_code')->filter()->unique() as $studentCode) {
            $studentKey = StudentCodeHelper::matchKey($studentCode);
            $schoolStudent = $studentKey !== '' ? $studentsByKey->get($studentKey) : null;
            $user = $schoolStudent?->user;

            if (!$schoolStudent || !$user || !$user->email) {
                $skippedCount++;
                continue;
            }

            try {
                Mail::to($user->email)->send(new ExamResultPublishedMail(
                    $examGroup,
                    $schoolStudent,
                    route('student.results.index')
                ));

                $sentCount++;
            } catch (\Throwable) {
                $failedCount++;
            }
        }

        if ($sentCount > 0) {
            $examGroup->forceFill([
                'result_notification_sent_at' => now(),
                'result_notification_count' => (int) $examGroup->result_notification_count + $sentCount,
            ])->save();
        }

        return [
            'sent_count' => $sentCount,
            'skipped_count' => $skippedCount,
            'failed_count' => $failedCount,
        ];
    }

    private function studentsBySubmissionCode(Collection $submissions): Collection
    {
        $studentKeys = $submissions
            ->pluck('student_code')
            ->map(fn($studentCode) => StudentCodeHelper::matchKey($studentCode))
            ->filter()
            ->unique()
            ->values();

        if ($studentKeys->isEmpty()) {
            return collect();
        }

        return SchoolStudent::query()
            ->with('user')
            ->whereIn('student_code_key', $studentKeys)
            ->get()
            ->keyBy('student_code_key');
    }

    private function notificationMessage(string $prefix, array $result): string
    {
        return "{$prefix}. Đã gửi {$result['sent_count']} email, bỏ qua {$result['skipped_count']} sinh viên chưa có tài khoản/email, lỗi {$result['failed_count']} email.";
    }
}
