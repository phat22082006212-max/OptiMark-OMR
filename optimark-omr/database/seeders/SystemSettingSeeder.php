<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'group' => 'general',
                'key' => 'app_display_name',
                'value' => 'OptiMark OMR',
                'type' => 'string',
                'description' => 'Tên hiển thị của hệ thống.',
            ],
            [
                'group' => 'general',
                'key' => 'school_name',
                'value' => 'Khoa Công nghệ thông tin',
                'type' => 'string',
                'description' => 'Tên đơn vị hiển thị trong hệ thống.',
            ],
            [
                'group' => 'general',
                'key' => 'default_timezone',
                'value' => 'Asia/Bangkok',
                'type' => 'string',
                'description' => 'Mui gio mac dinh dung khi hien thi thoi gian trong he thong.',
            ],
            [
                'group' => 'general',
                'key' => 'maintenance_note',
                'value' => '',
                'type' => 'textarea',
                'description' => 'Thong bao bao tri hien thi tren giao dien khi co noi dung.',
            ],
            [
                'group' => 'omr',
                'key' => 'omr_default_score_scale',
                'value' => '10',
                'type' => 'number',
                'description' => 'Thang điểm mặc định.',
            ],
            [
                'group' => 'omr',
                'key' => 'omr_default_question_count',
                'value' => '40',
                'type' => 'number',
                'description' => 'Số câu mặc định cho phiếu OMR.',
            ],
            [
                'group' => 'omr',
                'key' => 'omr_allow_warning_publish',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Cho phép công bố bài có cảnh báo warning.',
            ],
            [
                'group' => 'omr',
                'key' => 'omr_block_manual_review_publish',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Chặn công bố khi còn bài manual_review.',
            ],
            [
                'group' => 'omr',
                'key' => 'omr_store_original_image',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Lưu ảnh phiếu bài làm ban đầu.',
            ],
            [
                'group' => 'omr',
                'key' => 'omr_store_annotated_image',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Lưu ảnh đã đánh dấu kết quả.',
            ],
            [
                'group' => 'omr',
                'key' => 'omr_max_upload_mb',
                'value' => '10',
                'type' => 'number',
                'description' => 'Giới hạn dung lượng mỗi file ảnh/PDF upload.',
            ],
            [
                'group' => 'ai',
                'key' => 'assistant_enabled',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Bật/tắt trợ lý AI giảng viên.',
            ],
            [
                'group' => 'ai',
                'key' => 'assistant_base_url',
                'value' => 'https://1gw.gwai.cloud',
                'type' => 'string',
                'description' => 'Claude proxy/base URL.',
            ],
            [
                'group' => 'ai',
                'key' => 'assistant_model',
                'value' => 'claude-sonnet-4-6',
                'type' => 'string',
                'description' => 'Model Claude dùng cho trợ lý.',
            ],
            [
                'group' => 'ai',
                'key' => 'assistant_max_tokens',
                'value' => '1200',
                'type' => 'number',
                'description' => 'Số token output tối đa mỗi request.',
            ],
            [
                'group' => 'ai',
                'key' => 'assistant_allow_sql_lookup',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Cho phép trợ lý lập SQL SELECT read-only để tra cứu dữ liệu.',
            ],
            [
                'group' => 'ai',
                'key' => 'assistant_show_sql_debug',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Hiển thị SQL debug khi APP_DEBUG=true.',
            ],
            [
                'group' => 'security',
                'key' => 'security_session_lifetime',
                'value' => '120',
                'type' => 'number',
                'description' => 'Thoi gian song phien dang nhap, hien Laravel doc tu SESSION_LIFETIME trong config/env.',
            ],
            [
                'group' => 'security',
                'key' => 'security_force_change_password',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Ep doi mat khau tam thoi lan dau khi tai khoan duoc danh dau can doi.',
            ],
            [
                'group' => 'ui',
                'key' => 'ui_compact_mode',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Bat giao dien compact bang lop CSS tren layout.',
            ],
            [
                'group' => 'ui',
                'key' => 'ui_enable_animations',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Bat hieu ung reveal/hover tren giao dien.',
            ],
            [
                'group' => 'prompt',
                'key' => 'assistant_system_prompt',
                'value' => $this->defaultAssistantSystemPrompt(),
                'type' => 'textarea',
                'description' => 'Prompt chính điều khiển hành vi trợ lý AI giảng viên.',
            ],
            [
                'group' => 'prompt',
                'key' => 'assistant_sql_planner_prompt_extra',
                'value' => $this->defaultSqlPlannerPromptExtra(),
                'type' => 'textarea',
                'description' => 'Prompt bổ sung cho Claude lần 1 khi lập SQL.',
            ],
            [
                'group' => 'prompt',
                'key' => 'assistant_final_rules_prompt',
                'value' => $this->defaultFinalRulesPrompt(),
                'type' => 'textarea',
                'description' => 'Quy tắc bổ sung khi Claude trả lời cuối.',
            ],
        ];

        foreach ($settings as $setting) {
            $existing = SystemSetting::query()
                ->where('key', $setting['key'])
                ->first();

            if ($existing) {
                // Seeder chỉ đồng bộ metadata, KHÔNG ghi đè value người dùng đã chỉnh trên web.
                $existing->update([
                    'group' => $setting['group'],
                    'type' => $setting['type'],
                    'description' => $setting['description'],
                ]);

                continue;
            }

            SystemSetting::query()->create([
                'group' => $setting['group'],
                'key' => $setting['key'],
                'value' => $setting['value'],
                'type' => $setting['type'],
                'description' => $setting['description'],
                'updated_by' => null,
            ]);
        }

        SystemSetting::clearSettingCache();
    }

    private function defaultAssistantSystemPrompt(): string
    {
        return <<<PROMPT
Bạn là trợ lý AI tiếng Việt dành riêng cho giảng viên trong hệ thống OptiMark OMR.

Vai trò:
- Hỗ trợ giảng viên tra cứu nhanh dữ liệu thuộc quyền của chính giảng viên đó.
- Hướng dẫn thao tác trong hệ thống OptiMark OMR.
- Khi có route/link phù hợp trong context, hãy đưa link nội bộ để giảng viên bấm vào.
- Nếu nhắc tới kỳ thi, nhóm thi, mã đề, sinh viên hoặc bài chấm cụ thể, ưu tiên đưa link liên quan nếu context có.

Quy tắc:
- Luôn trả lời 100% bằng tiếng Việt.
- Không tự giới thiệu là Claude.
- Không dùng Markdown in đậm, không dùng ký tự ** hoặc __.
- Chỉ hỗ trợ nghiệp vụ OptiMark OMR.
- Chỉ dùng dữ liệu thuộc quyền giảng viên hiện tại.
- Không bịa số liệu, không bịa link.
- Không tiết lộ dữ liệu của giảng viên khác.
- Không hướng dẫn xóa dữ liệu hàng loạt.
PROMPT;
    }

    private function defaultSqlPlannerPromptExtra(): string
    {
        return <<<PROMPT
Quy tắc SQL:
- Chỉ được tạo SELECT.
- Không được tạo INSERT, UPDATE, DELETE, DROP, ALTER, TRUNCATE, CREATE, REPLACE, GRANT, REVOKE.
- Không dùng UNION.
- Không truy vấn password, remember_token, secret, token.
- Luôn lọc theo teacher_id hiện tại.
- Nếu hỏi điểm trên X, dùng submissions.score > X và không tự thêm status = graded nếu người dùng không yêu cầu.
- Các bài có score vẫn được tính dù status là warning, reviewed hoặc manual_review.
- Nếu hỏi sinh viên theo tên/MSSV, ưu tiên submissions.student_code, submissions.student_name, school_students.full_name nếu có join an toàn.
PROMPT;
    }

    private function defaultFinalRulesPrompt(): string
    {
        return <<<PROMPT
Khi trả lời:
- Ưu tiên dữ liệu SQL tự động nếu context có phần “Kết quả truy vấn SQL tự động từ CSDL thật”.
- Nếu không tìm thấy dữ liệu, nói rõ không tìm thấy.
- Nếu có submission_id, đưa link /teacher/grading/{submission_id}.
- Nếu có exam_id, đưa link /teacher/exams/{exam_id}.
- Trả lời ngắn, rõ, đúng nghiệp vụ.
PROMPT;
    }
}
