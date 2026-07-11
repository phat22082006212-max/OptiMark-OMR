<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

/**
 * Thực thi các thao tác "an toàn" cho trợ lý AI (tool use của Claude).
 * Mọi thao tác đều: kiểm tra quyền + sở hữu (teacher_id), validate dữ liệu như form thật,
 * và không bao giờ ném exception ra ngoài (luôn trả về mảng ['ok', 'message']).
 *
 * Chỉ gồm thao tác tạo/sửa không phá huỷ và không gửi email ra ngoài:
 * tạo kỳ thi, tạo mã đề, tạo nhóm thi, sửa thông tin kỳ thi.
 */
class AssistantActionExecutor
{
    /**
     * Danh sách tool khai báo cho Claude, lọc theo quyền của giảng viên.
     */
    public function toolDefinitions(User $teacher): array
    {
        $tools = [];

        $canCreateExam = $teacher->hasPermission('exam.create');
        $canUpdateExam = $teacher->hasPermission('exam.update');

        if ($canCreateExam) {
            $tools[] = [
                'name' => 'create_exam',
                'description' => 'Tạo một kỳ thi mới (trạng thái nháp) cho giảng viên hiện tại. Chỉ gọi SAU KHI đã hỏi đủ thông tin và giảng viên xác nhận.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'subject_name' => ['type' => 'string', 'description' => 'Tên học phần, ví dụ "An toàn hệ thống".'],
                        'subject_code' => ['type' => 'string', 'description' => 'Mã học phần, chỉ gồm chữ/số/dấu . _ - , ví dụ "ATHT01".'],
                        'credits' => ['type' => 'integer', 'description' => 'Số tín chỉ, 1-10.'],
                        'semester' => ['type' => 'string', 'description' => 'Học kỳ, ví dụ "1", "2", "II".'],
                        'school_year' => ['type' => 'string', 'description' => 'Năm học dạng "2025 - 2026".'],
                        'question_count' => ['type' => 'integer', 'description' => 'Số câu hỏi, 1-100. Bỏ trống sẽ dùng mặc định của hệ thống.'],
                        'score_scale' => ['type' => 'number', 'description' => 'Thang điểm, 1-100. Bỏ trống sẽ dùng mặc định (thường là 10).'],
                    ],
                    'required' => ['subject_name', 'subject_code', 'credits', 'semester', 'school_year'],
                ],
            ];
        }

        if ($canUpdateExam) {
            $tools[] = [
                'name' => 'create_exam_code',
                'description' => 'Thêm một mã đề vào kỳ thi của giảng viên. Chỉ gọi sau khi giảng viên xác nhận.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'exam_id' => ['type' => 'integer', 'description' => 'ID kỳ thi (lấy từ danh sách kỳ thi trong ngữ cảnh).'],
                        'code' => ['type' => 'string', 'description' => 'Mã đề, chỉ gồm chữ/số/gạch ngang/gạch dưới, ví dụ "101".'],
                    ],
                    'required' => ['exam_id', 'code'],
                ],
            ];

            $tools[] = [
                'name' => 'create_exam_group',
                'description' => 'Thêm một nhóm thi vào kỳ thi của giảng viên. Chỉ gọi sau khi giảng viên xác nhận.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'exam_id' => ['type' => 'integer', 'description' => 'ID kỳ thi.'],
                        'group_name' => ['type' => 'string', 'description' => 'Tên nhóm thi, ví dụ "Nhóm 01".'],
                        'exam_code_id' => ['type' => 'integer', 'description' => 'ID mã đề gắn cho nhóm (tuỳ chọn, phải thuộc kỳ thi này).'],
                        'exam_date' => ['type' => 'string', 'description' => 'Ngày thi dạng YYYY-MM-DD (tuỳ chọn).'],
                        'exam_shift' => ['type' => 'string', 'description' => 'Ca thi, ví dụ "Ca 1" (tuỳ chọn).'],
                        'exam_room' => ['type' => 'string', 'description' => 'Phòng thi, ví dụ "A101" (tuỳ chọn).'],
                    ],
                    'required' => ['exam_id', 'group_name'],
                ],
            ];

            $tools[] = [
                'name' => 'update_exam',
                'description' => 'Cập nhật thông tin cơ bản của một kỳ thi đã có. Chỉ truyền các trường cần đổi. Chỉ gọi sau khi giảng viên xác nhận.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'exam_id' => ['type' => 'integer', 'description' => 'ID kỳ thi cần sửa.'],
                        'subject_name' => ['type' => 'string'],
                        'subject_code' => ['type' => 'string'],
                        'credits' => ['type' => 'integer'],
                        'semester' => ['type' => 'string'],
                        'school_year' => ['type' => 'string', 'description' => 'Dạng "2025 - 2026".'],
                        'question_count' => ['type' => 'integer', 'description' => 'Không đổi được nếu kỳ thi đã có bài chấm.'],
                        'score_scale' => ['type' => 'number'],
                    ],
                    'required' => ['exam_id'],
                ],
            ];
        }

        return $tools;
    }

    /**
     * Thực thi một tool call. Luôn trả về ['ok' => bool, 'message' => string].
     */
    public function execute(User $teacher, string $name, array $input): array
    {
        try {
            return match ($name) {
                'create_exam' => $this->createExam($teacher, $input),
                'create_exam_code' => $this->createExamCode($teacher, $input),
                'create_exam_group' => $this->createExamGroup($teacher, $input),
                'update_exam' => $this->updateExam($teacher, $input),
                default => ['ok' => false, 'message' => "Không hỗ trợ thao tác \"{$name}\"."],
            };
        } catch (\Throwable $exception) {
            report($exception);

            return ['ok' => false, 'message' => 'Có lỗi khi thực hiện thao tác: ' . $exception->getMessage()];
        }
    }

    private function createExam(User $teacher, array $input): array
    {
        if (!$teacher->hasPermission('exam.create')) {
            return $this->deny();
        }

        $data = [
            'subject_name' => trim((string) ($input['subject_name'] ?? '')),
            'subject_code' => strtoupper(trim((string) ($input['subject_code'] ?? ''))),
            'credits' => $input['credits'] ?? null,
            'semester' => trim((string) ($input['semester'] ?? '')),
            'school_year' => $this->normalizeYear((string) ($input['school_year'] ?? '')),
            'question_count' => $input['question_count'] ?? (int) SystemSetting::getValue('omr_default_question_count', 40),
            'score_scale' => $input['score_scale'] ?? (float) SystemSetting::getValue('omr_default_score_scale', 10),
        ];

        $validator = Validator::make($data, [
            'subject_name' => ['required', 'string', 'min:2', 'max:255'],
            'subject_code' => ['required', 'string', 'min:2', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
            'credits' => ['required', 'integer', 'min:1', 'max:10'],
            'semester' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'regex:/^[0-9]{4}\s*-\s*[0-9]{4}$/'],
            'question_count' => ['required', 'integer', 'min:1', 'max:100'],
            'score_scale' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->invalid($validator);
        }

        $data['academic_year'] = preg_replace('/\s*-\s*/', '-', $data['school_year']);
        $data['credit_count'] = $data['credits'];
        $data['teacher_id'] = $teacher->id;
        $data['status'] = 'draft';
        $data['is_published'] = false;

        $exam = Exam::create($data);

        SystemLogWriter::write(
            'exam',
            'exam_create',
            "Trợ lý AI tạo kỳ thi {$exam->subject_code} - {$exam->subject_name}.",
            $exam,
            [],
            ['via' => 'assistant']
        );

        return [
            'ok' => true,
            'message' => "Đã tạo kỳ thi \"{$exam->subject_name}\" (mã học phần {$exam->subject_code}), {$exam->question_count} câu, thang điểm {$exam->score_scale}, trạng thái nháp. Xem tại /teacher/exams/{$exam->id}. Bước tiếp theo nên tạo mã đề và nhập đáp án.",
        ];
    }

    private function createExamCode(User $teacher, array $input): array
    {
        if (!$teacher->hasPermission('exam.update')) {
            return $this->deny();
        }

        $exam = $this->ownedExam($teacher, $input['exam_id'] ?? null);

        if (!$exam) {
            return $this->examNotFound();
        }

        $code = strtoupper(trim((string) ($input['code'] ?? '')));

        $validator = Validator::make(['code' => $code], [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        if ($validator->fails()) {
            return $this->invalid($validator);
        }

        if ($exam->examCodes()->where('code', $code)->exists()) {
            return ['ok' => false, 'message' => "Mã đề \"{$code}\" đã tồn tại trong kỳ thi {$exam->subject_code}."];
        }

        $examCode = $exam->examCodes()->create(['code' => $code]);

        SystemLogWriter::write(
            'exam',
            'exam_code_create',
            "Trợ lý AI tạo mã đề {$code} cho kỳ thi {$exam->subject_code}.",
            $exam,
            [],
            ['via' => 'assistant', 'exam_code_id' => $examCode->id]
        );

        return [
            'ok' => true,
            'message' => "Đã tạo mã đề \"{$code}\" cho kỳ thi {$exam->subject_code}. Nhập đáp án đúng tại /teacher/exam-codes/{$examCode->id}/answer-keys/edit.",
        ];
    }

    private function createExamGroup(User $teacher, array $input): array
    {
        if (!$teacher->hasPermission('exam.update')) {
            return $this->deny();
        }

        $exam = $this->ownedExam($teacher, $input['exam_id'] ?? null);

        if (!$exam) {
            return $this->examNotFound();
        }

        $data = [
            'group_name' => trim((string) ($input['group_name'] ?? '')),
            'exam_code_id' => $input['exam_code_id'] ?? null,
            'exam_date' => $input['exam_date'] ?? null,
            'exam_shift' => isset($input['exam_shift']) ? trim((string) $input['exam_shift']) : null,
            'exam_room' => isset($input['exam_room']) ? trim((string) $input['exam_room']) : null,
        ];

        $validator = Validator::make($data, [
            'group_name' => ['required', 'string', 'max:150'],
            'exam_code_id' => ['nullable', 'integer'],
            'exam_date' => ['nullable', 'date'],
            'exam_shift' => ['nullable', 'string', 'max:50'],
            'exam_room' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->invalid($validator);
        }

        if (!empty($data['exam_code_id']) && !$exam->examCodes()->whereKey($data['exam_code_id'])->exists()) {
            return ['ok' => false, 'message' => 'Mã đề được chọn không thuộc kỳ thi này.'];
        }

        $group = $exam->examGroups()->create([
            'exam_code_id' => $data['exam_code_id'] ?: null,
            'group_name' => $data['group_name'],
            'exam_date' => $data['exam_date'] ?: null,
            'exam_shift' => $data['exam_shift'] ?: null,
            'exam_room' => $data['exam_room'] ?: null,
            'status' => 'active',
        ]);

        SystemLogWriter::write(
            'exam',
            'exam_group_create',
            "Trợ lý AI tạo nhóm thi {$group->group_name} cho kỳ thi {$exam->subject_code}.",
            $exam,
            [],
            ['via' => 'assistant', 'exam_group_id' => $group->id]
        );

        return [
            'ok' => true,
            'message' => "Đã tạo nhóm thi \"{$group->group_name}\" cho kỳ thi {$exam->subject_code}. Quản lý tại /teacher/exams/{$exam->id}.",
        ];
    }

    private function updateExam(User $teacher, array $input): array
    {
        if (!$teacher->hasPermission('exam.update')) {
            return $this->deny();
        }

        $exam = $this->ownedExam($teacher, $input['exam_id'] ?? null);

        if (!$exam) {
            return $this->examNotFound();
        }

        $fields = ['subject_name', 'subject_code', 'credits', 'semester', 'school_year', 'question_count', 'score_scale'];
        $data = [];

        foreach ($fields as $field) {
            $data[$field] = array_key_exists($field, $input) && $input[$field] !== null && $input[$field] !== ''
                ? $input[$field]
                : $exam->{$field};
        }

        $data['subject_code'] = strtoupper(trim((string) $data['subject_code']));
        $data['subject_name'] = trim((string) $data['subject_name']);
        $data['semester'] = trim((string) $data['semester']);
        $data['school_year'] = $this->normalizeYear((string) $data['school_year']);

        $validator = Validator::make($data, [
            'subject_name' => ['required', 'string', 'min:2', 'max:255'],
            'subject_code' => ['required', 'string', 'min:2', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
            'credits' => ['required', 'integer', 'min:1', 'max:10'],
            'semester' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'regex:/^[0-9]{4}\s*-\s*[0-9]{4}$/'],
            'question_count' => ['required', 'integer', 'min:1', 'max:100'],
            'score_scale' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->invalid($validator);
        }

        // Không cho đổi số câu khi kỳ thi đã có bài chấm (sẽ lệch dữ liệu chấm).
        if ((int) $data['question_count'] !== (int) $exam->question_count && $exam->submissions()->exists()) {
            return ['ok' => false, 'message' => 'Không thể đổi số câu hỏi vì kỳ thi này đã có bài chấm.'];
        }

        $data['academic_year'] = preg_replace('/\s*-\s*/', '-', $data['school_year']);
        $data['credit_count'] = $data['credits'];

        if (isset($input['status']) && trim((string) $input['status']) !== '') {
            $status = trim((string) $input['status']);

            if (!in_array($status, ['draft', 'ready', 'grading', 'reviewing', 'completed', 'published', 'archived'], true)) {
                return ['ok' => false, 'message' => 'Trạng thái kỳ thi không hợp lệ.'];
            }

            $data['status'] = $status;
        }

        $exam->update($data);

        SystemLogWriter::write(
            'exam',
            'exam_update',
            "Trợ lý AI cập nhật kỳ thi {$exam->subject_code} - {$exam->subject_name}.",
            $exam,
            [],
            ['via' => 'assistant']
        );

        return [
            'ok' => true,
            'message' => "Đã cập nhật kỳ thi {$exam->subject_code} - {$exam->subject_name} ({$exam->question_count} câu, thang điểm {$exam->score_scale}). Xem tại /teacher/exams/{$exam->id}.",
        ];
    }

    private function ownedExam(User $teacher, mixed $examId): ?Exam
    {
        if (!$examId) {
            return null;
        }

        return Exam::query()
            ->where('id', (int) $examId)
            ->where('teacher_id', $teacher->id)
            ->first();
    }

    private function normalizeYear(string $value): string
    {
        return preg_replace('/\s+/', ' ', trim($value));
    }

    private function deny(): array
    {
        return ['ok' => false, 'message' => 'Bạn không có quyền thực hiện thao tác này.'];
    }

    private function examNotFound(): array
    {
        return ['ok' => false, 'message' => 'Không tìm thấy kỳ thi hoặc kỳ thi không thuộc quyền của bạn. Hãy xác nhận lại đúng kỳ thi (exam_id).'];
    }

    private function invalid(\Illuminate\Contracts\Validation\Validator $validator): array
    {
        return ['ok' => false, 'message' => 'Thông tin chưa hợp lệ: ' . implode(' ', $validator->errors()->all())];
    }
}
