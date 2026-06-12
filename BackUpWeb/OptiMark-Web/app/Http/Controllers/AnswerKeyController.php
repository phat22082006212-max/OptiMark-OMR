<?php

namespace App\Http\Controllers;

use App\Models\ExamCode;
use App\Models\AnswerKey;
use App\Http\Requests\StoreAnswerKeyRequest;
use Illuminate\Http\Request;

class AnswerKeyController extends Controller
{
    public function create(ExamCode $exam_code)
    {
        $exam_code->load('exam');

        $existingAnswers = $exam_code->answerKeys()->pluck('correct_option', 'question_number')->toArray();

        return view('pages.answer_keys.create', compact('exam_code', 'existingAnswers'));
    }

    public function store(StoreAnswerKeyRequest $request, ExamCode $exam_code)
    {
        $validated = $request->validated();
        $answers = $validated['answers'];

        foreach ($answers as $questionNumber => $correctOption) {
            AnswerKey::updateOrCreate(
                [
                    'exam_id' => $exam_code->exam_id,
                    'exam_code_id' => $exam_code->id,
                    'question_number' => $questionNumber,
                ],
                [
                    'correct_option' => $correctOption
                ]
            );
        }

        // THÊM THÔNG BÁO TOAST Ở ĐÂY
        return redirect()->route('exams.show', $exam_code->exam_id)->with('success', 'Đã lưu thiết lập đáp án thành công!');
    }

    public function scanAi(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:10240', // Tối đa 10MB
        ]);

        $file = $request->file('image');

        try {
            // Gửi thẳng file ảnh đang ở trên RAM của Laravel sang Python
            $response = \Illuminate\Support\Facades\Http::attach(
                'image',
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName()
            )->post('http://127.0.0.1:8001/api/grade-omr'); // Đảm bảo cổng này khớp với Python của bạn

            if ($response->successful()) {
                $aiResult = $response->json();

                // Trả về JSON cho Javascript trên giao diện
                return response()->json([
                    'status' => 'success',
                    'answers' => $aiResult['data'] ?? [] // Mảng chứa {"1":"A", "2":"C", ...}
                ]);
            }

            return response()->json(['status' => 'error', 'message' => 'Lỗi xử lý từ AI Server'], 500);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Không thể kết nối đến AI'], 500);
        }
    }
}
