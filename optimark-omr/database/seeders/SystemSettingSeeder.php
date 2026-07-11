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
                'description' => 'Model Claude dùng cho câu trả lời cuối.',
            ],
            [
                'group' => 'ai',
                'key' => 'assistant_planner_model',
                'value' => 'claude-haiku-4-5',
                'type' => 'string',
                'description' => 'Model Claude dùng cho lượt 1 viết SQL (nên dùng model rẻ/nhanh).',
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
                'key' => 'assistant_allow_actions',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Cho phép trợ lý thực hiện thao tác (tạo kỳ thi/mã đề/nhóm thi, sửa kỳ thi) có validate + kiểm tra quyền và luôn hỏi xác nhận.',
            ],
            [
                'group' => 'ai',
                'key' => 'assistant_quick_reply_enabled',
                'value' => '0',
                'type' => 'boolean',
                'description' => 'Bật câu trả lời mẫu cố định cho chào hỏi/câu hỏi lập trình. Tắt để AI tự trả lời.',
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
            [
                'group' => 'prompt',
                'key' => 'assistant_answer_instruction',
                'value' => $this->defaultAnswerInstruction(),
                'type' => 'textarea',
                'description' => 'Khối BẮT BUỘC ghép kèm mỗi câu hỏi ở lượt trả lời cuối.',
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
        return \App\Support\AssistantPrompts::system();
    }

    private function defaultSqlPlannerPromptExtra(): string
    {
        return \App\Support\AssistantPrompts::sqlPlannerExtra();
    }

    private function defaultFinalRulesPrompt(): string
    {
        return \App\Support\AssistantPrompts::finalRules();
    }

    private function defaultAnswerInstruction(): string
    {
        return \App\Support\AssistantPrompts::answerInstruction();
    }
}
