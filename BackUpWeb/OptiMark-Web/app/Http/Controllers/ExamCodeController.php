<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamCode;
use Illuminate\Http\Request;

class ExamCodeController extends Controller
{
    public function store(Request $request, Exam $exam)
    {
        $request->validate([
            'code' => 'required|string|max:50',
        ]);

        $exam->examCodes()->create([
            'code' => $request->code,
        ]);

        return back()->with('success', 'Đã thêm mã đề mới.');
    }

    public function destroy($id)
    {
        ExamCode::destroy($id);

        // THÊM THÔNG BÁO TOAST Ở ĐÂY
        return back()->with('success', 'Đã xóa mã đề thành công!');
    }
}
