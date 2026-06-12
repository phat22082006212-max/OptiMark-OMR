<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Submission;
use App\Models\Student; // KHÔNG ĐƯỢC QUÊN DÒNG NÀY
use App\Http\Requests\UploadSubmissionRequest;
use App\Models\AnswerKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GradingController extends Controller
{
    public function index()
    {
        $exams = Exam::where('user_id', Auth::id())->with('examCodes')->latest()->get();

        $submissions = Submission::whereHas('exam', function ($q) {
            $q->where('user_id', Auth::id());
        })->with(['exam', 'examCode'])->latest()->get();

        return view('pages.grading', compact('exams', 'submissions'));
    }

    public function upload(UploadSubmissionRequest $request)
    {
        $validated = $request->validated();

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $file->store('submissions', 'public');

                Submission::create([
                    'exam_id' => $validated['exam_id'],
                    'exam_code_id' => $validated['exam_code_id'],
                    'image_path' => $path,
                    'status' => 'pending'
                ]);
            }
        }

        return back()->with('success', 'Đã tải lên bài làm thành công. Vui lòng chờ AI chấm điểm.');
    }

    public function processAI(Request $request)
    {
        $pendingSubmissions = Submission::where('status', 'pending')
            ->whereHas('exam', function ($q) {
                $q->where('user_id', Auth::id());
            })->get();

        if ($pendingSubmissions->isEmpty()) {
            return back()->with('error', 'Không có bài thi nào đang chờ chấm.');
        }

        $countSuccess = 0;
        $countError = 0;

        foreach ($pendingSubmissions as $submission) {
            $imagePath = storage_path('app/public/' . $submission->image_path);

            if (!file_exists($imagePath)) {
                continue;
            }

            $answerKeys = AnswerKey::where('exam_code_id', $submission->exam_code_id)
                ->pluck('correct_option', 'question_number')
                ->toArray();

            $response = \Illuminate\Support\Facades\Http::attach(
                'image',
                file_get_contents($imagePath),
                basename($imagePath)
            )->post('http://127.0.0.1:8001/api/grade-omr', [
                'answer_key' => json_encode($answerKeys),
            ]);

            if ($response->successful()) {
                $aiResult = $response->json();

                // 1. LẤY THÔNG TIN TỪ AI (Hiện tại đang là null)
                $aiStudentCode = $aiResult['student_code'] ?? null;
                $aiExamCode = $aiResult['exam_code'] ?? null;
                $studentAnswers = $aiResult['data'] ?? [];

                // Lấy mã đề thực tế mà giáo viên đã gán cho lô ảnh này
                $expectedExamCode = $submission->examCode->code;

                // ==========================================================
                // 2. LOGIC BẢO VỆ CHÉO: BẮT QUẢ TANG BÀI LẠC MÃ ĐỀ
                // ==========================================================
                if ($aiExamCode !== null && $aiExamCode !== $expectedExamCode) {
                    // Nếu AI đọc được mã đề khác với giáo viên chọn -> ĐÁNH DẤU LỖI & BỎ QUA
                    $submission->update([
                        'status' => 'error_mismatched_code',
                        'note' => "⚠️ CẢNH BÁO LẠC MÃ ĐỀ: Nhóm đang chấm là {$expectedExamCode}, nhưng AI quét trên giấy lại ra mã {$aiExamCode}."
                    ]);
                    $countError++;
                    continue; // Ngừng chấm bài này, nhảy sang bài tiếp theo
                }

                // ==========================================================
                // 3. XỬ LÝ SINH VIÊN (Tạm thời lưu null)
                // ==========================================================
                $studentId = null;
                if ($aiStudentCode !== null) {

                    // Lấy Họ Tên AI trả về. Nếu AI trả về null thì dùng mặc định
                    $aiLastName = $aiResult['last_name'] ?? 'Sinh viên';
                    $aiFirstName = $aiResult['first_name'] ?? $aiStudentCode;

                    // Tìm sinh viên theo mã, nếu chưa có thì tạo mới với Họ Tên AI gửi qua
                    $student = Student::firstOrCreate(
                        ['student_code' => $aiStudentCode],
                        [
                            'last_name' => $aiLastName,
                            'first_name' => $aiFirstName
                        ]
                    );
                    $studentId = $student->id;
                }

                // ==========================================================
                // 4. THẦY GIÁO LARAVEL BẮT ĐẦU CHẤM ĐIỂM
                // ==========================================================
                $answerKeys = AnswerKey::where('exam_code_id', $submission->exam_code_id)
                    ->pluck('correct_option', 'question_number')
                    ->toArray();

                $totalCorrect = 0;
                $totalWrong = 0;
                $toDoi = 0;   // Đếm số câu tô đôi
                $boTrong = 0; // Đếm số câu bỏ trống
                $totalQuestions = 40;

                foreach ($answerKeys as $questionNumber => $correctOption) {
                    $studentSelected = $studentAnswers[(string)$questionNumber] ?? '';

                    // Kiểm tra xem AI có báo lỗi Tô đôi hoặc Bỏ trống không
                    if (str_contains($studentSelected, 'Tô đôi')) {
                        $toDoi++;
                        $totalWrong++;
                    } elseif ($studentSelected === 'Bỏ trống' || $studentSelected === '') {
                        $boTrong++;
                        $totalWrong++;
                    } elseif ($studentSelected === $correctOption) {
                        $totalCorrect++;
                    } else {
                        $totalWrong++;
                    }
                }

                $score = round(($totalCorrect / $totalQuestions) * 10, 2);

                // Tạo ghi chú chi tiết kèm CẢNH BÁO
                $note = "Đúng: {$totalCorrect}/{$totalQuestions} câu.";

                // Nếu phát hiện tô đôi hoặc bỏ trống, lập tức ghi chú lại
                if ($toDoi > 0 || $boTrong > 0) {
                    $note .= " [CẢNH BÁO: Phát hiện {$toDoi} câu tô đôi, {$boTrong} câu bỏ trống!]";
                    // Đánh dấu biến này để xíu nữa bật Toast màu vàng
                    $countWarning = ($countWarning ?? 0) + 1;
                }

                if ($aiExamCode !== null && $aiExamCode === $expectedExamCode) {
                    $note .= " (Khớp mã đề: {$expectedExamCode}).";
                }

                $resultImagePrefix = null;
                if (isset($aiResult['image_full']) && isset($aiResult['image_cols'])) {
                    // Tạo chung 1 cái mã nối cho lô ảnh này
                    $prefix = 'submissions/results/result_' . uniqid();

                    // Lưu ảnh full
                    \Illuminate\Support\Facades\Storage::disk('public')->put($prefix . '_full.jpg', base64_decode($aiResult['image_full']));

                    // Lưu 4 ảnh cột
                    foreach ($aiResult['image_cols'] as $idx => $colBase64) {
                        \Illuminate\Support\Facades\Storage::disk('public')->put($prefix . '_col' . $idx . '.jpg', base64_decode($colBase64));
                    }

                    // Chỉ lưu vào database cái Prefix (đoạn đầu của tên file)
                    $resultImagePrefix = $prefix;
                }

                // Lưu dữ liệu chấm điểm vào DB
                $submission->update([
                    'student_id' => $studentId,
                    'total_correct' => $totalCorrect,
                    'total_wrong' => $totalWrong,
                    'score' => $score,
                    'status' => 'completed',
                    'note' => $note,
                    'result_image_path' => $resultImagePrefix ?? $submission->result_image_path
                ]);

                $countSuccess++;
            }
        }

        $message = "Đã quét xong! Chấm thành công {$countSuccess} bài.";

        if ($countError > 0) {
            $message .= " Có {$countError} bài lạc mã đề/lỗi.";
            return back()->with('error', $message); // Bật Toast Đỏ
        }

        // Nếu quá trình chấm suôn sẻ, nhưng có sinh viên tô đôi/bỏ trống
        if (isset($countWarning) && $countWarning > 0) {
            $message .= " Tuy nhiên phát hiện {$countWarning} bài có lỗi Tô đôi/Bỏ trống. Vui lòng xem chi tiết.";
            return back()->with('warning', $message); // Bật Toast Vàng cảnh báo
        }

        return back()->with('success', $message);
    }
}
