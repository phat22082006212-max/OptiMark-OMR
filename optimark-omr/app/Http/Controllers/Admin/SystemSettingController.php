<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SystemSettingController extends Controller
{
    public function index(): View
    {
        $definitions = $this->settingDefinitions();

        $storedSettings = SystemSetting::query()
            ->pluck('value', 'key')
            ->toArray();

        $settings = collect($definitions)
            ->mapWithKeys(function (array $definition, string $key) use ($storedSettings) {
                return [
                    $key => array_key_exists($key, $storedSettings)
                        ? (string) ($storedSettings[$key] ?? '')
                        : ($definition['default'] ?? ''),
                ];
            })
            ->toArray();

        $groups = collect($definitions)
            ->groupBy(fn(array $definition) => $definition['group'] ?? 'general', true)
            ->toArray();

        return view('admin.settings.index', compact('settings', 'groups'));
    }

    public function update(Request $request): RedirectResponse
    {
        $definitions = $this->settingDefinitions();

        $validated = $request->validate([
            'active_tab' => ['nullable', 'string', 'max:50'],
            'settings' => ['nullable', 'array'],
            'settings.*' => ['nullable'],
        ]);

        $activeTab = $validated['active_tab'] ?? $request->query('tab', 'general');

        if (!in_array($activeTab, ['general', 'omr', 'ai', 'prompt', 'security', 'ui'], true)) {
            $activeTab = 'general';
        }

        $inputSettings = $request->input('settings', []);

        $tabDefinitions = collect($definitions)
            ->filter(fn(array $definition) => ($definition['group'] ?? 'general') === $activeTab);

        $tabKeys = $tabDefinitions->keys()->values();
        $storedSettings = DB::table('system_settings')
            ->whereIn('key', $tabKeys)
            ->pluck('value', 'key')
            ->map(fn($value) => (string) ($value ?? ''))
            ->toArray();
        $changedKeys = [];

        foreach ($tabDefinitions as $key => $definition) {
            $type = $definition['type'] ?? 'string';

            if ($type === 'boolean') {
                $value = array_key_exists($key, $inputSettings) ? '1' : '0';
            } elseif ($type === 'secret') {
                $submittedValue = array_key_exists($key, $inputSettings)
                    ? trim((string) ($inputSettings[$key] ?? ''))
                    : '';

                $oldValueForSecret = array_key_exists($key, $storedSettings)
                    ? $storedSettings[$key]
                    : (string) ($definition['default'] ?? '');

                // Secret để trống thì giữ giá trị cũ, không ghi đè mất key.
                $value = $submittedValue !== '' ? $submittedValue : $oldValueForSecret;
            } else {
                $value = array_key_exists($key, $inputSettings)
                    ? (string) ($inputSettings[$key] ?? '')
                    : '';
            }

            if ($type === 'number') {
                $value = is_numeric($value) ? (string) $value : (string) ($definition['default'] ?? 0);
            }

            $oldValue = array_key_exists($key, $storedSettings)
                ? $storedSettings[$key]
                : (string) ($definition['default'] ?? '');

            if ($oldValue !== $value) {
                $changedKeys[] = $key;
            }

            $exists = DB::table('system_settings')
                ->where('key', $key)
                ->exists();

            if ($exists) {
                DB::table('system_settings')
                    ->where('key', $key)
                    ->update([
                        'group' => $definition['group'] ?? 'general',
                        'value' => $value,
                        'type' => $type,
                        'description' => $definition['description'] ?? null,
                        'updated_by' => $request->user()?->id,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('system_settings')->insert([
                    'group' => $definition['group'] ?? 'general',
                    'key' => $key,
                    'value' => $value,
                    'type' => $type,
                    'description' => $definition['description'] ?? null,
                    'updated_by' => $request->user()?->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        SystemSetting::clearSettingCache();

        if ($changedKeys !== []) {
            SystemLogWriter::write(
                'setting',
                'system_setting_update',
                'Cap nhat cau hinh he thong.',
                null,
                [
                    'tab' => $activeTab,
                    'changed_keys' => $changedKeys,
                    'changed_count' => count($changedKeys),
                ],
                [
                    'tab' => $activeTab,
                    'changed_keys' => $changedKeys,
                    'changed_count' => count($changedKeys),
                    'saved_at' => now()->format('Y-m-d H:i:s'),
                ]
            );
        }

        return redirect()
            ->route('admin.settings.index', ['tab' => $activeTab, 'saved' => now()->timestamp])
            ->with('success', 'Đã lưu cấu hình hệ thống.');
    }

    public function resetPrompts(Request $request): RedirectResponse
    {
        $defaults = [
            'assistant_system_prompt' => $this->defaultAssistantSystemPrompt(),
            'assistant_sql_planner_prompt_extra' => $this->defaultSqlPlannerPromptExtra(),
            'assistant_final_rules_prompt' => $this->defaultFinalRulesPrompt(),
        ];

        $oldPromptMeta = [];
        $newPromptMeta = [];

        foreach ($defaults as $key => $value) {
            $definition = $this->settingDefinitions()[$key];
            $oldValue = (string) SystemSetting::getValue($key, '');

            $oldPromptMeta[$key] = [
                'length' => mb_strlen($oldValue),
            ];
            $newPromptMeta[$key] = [
                'length' => mb_strlen($value),
                'reset_to_default' => true,
            ];

            SystemSetting::setValue(
                key: $key,
                value: $value,
                group: $definition['group'],
                type: $definition['type'],
                description: $definition['description'],
                updatedBy: $request->user()?->id
            );
        }

        SystemSetting::clearSettingCache();

        SystemLogWriter::write(
            'setting',
            'assistant_prompt_reset',
            'Khoi phuc prompt tro ly AI ve mac dinh.',
            null,
            [
                'prompts' => $oldPromptMeta,
            ],
            [
                'prompts' => $newPromptMeta,
                'reset_to_default' => true,
            ]
        );

        return back()->with('success', 'Đã khôi phục prompt mặc định.');
    }

    private function settingDefinitions(): array
    {
        return [
            'app_display_name' => [
                'group' => 'general',
                'label' => 'Tên hệ thống',
                'type' => 'string',
                'default' => 'OptiMark OMR',
                'description' => 'Tên hiển thị trên giao diện.',
            ],
            'school_name' => [
                'group' => 'general',
                'label' => 'Tên đơn vị',
                'type' => 'string',
                'default' => 'Khoa Công nghệ thông tin',
                'description' => 'Tên khoa/trường/đơn vị quản lý.',
            ],
            'default_timezone' => [
                'group' => 'general',
                'label' => 'Múi giờ mặc định',
                'type' => 'string',
                'default' => 'Asia/Ho_Chi_Minh',
                'description' => 'Múi giờ dùng để hiển thị thời gian.',
            ],
            'maintenance_note' => [
                'group' => 'general',
                'label' => 'Ghi chú bảo trì',
                'type' => 'textarea',
                'default' => '',
                'description' => 'Thông báo nội bộ khi cần bảo trì hệ thống.',
            ],

            'omr_default_score_scale' => [
                'group' => 'omr',
                'label' => 'Thang điểm mặc định',
                'type' => 'number',
                'default' => '10',
                'description' => 'Thang điểm mặc định khi tạo kỳ thi.',
            ],
            'omr_default_question_count' => [
                'group' => 'omr',
                'label' => 'Số câu mặc định',
                'type' => 'number',
                'default' => '40',
                'description' => 'Số câu mặc định cho phiếu OMR.',
            ],
            'omr_allow_warning_publish' => [
                'group' => 'omr',
                'label' => 'Cho phép công bố bài warning',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Bài tô đôi/cảnh báo vẫn được phép công bố điểm.',
            ],
            'omr_block_manual_review_publish' => [
                'group' => 'omr',
                'label' => 'Chặn công bố khi còn manual_review',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Thiếu MSSV/sai mã đề phải kiểm tra trước khi công bố.',
            ],
            'omr_store_original_image' => [
                'group' => 'omr',
                'label' => 'Lưu ảnh gốc',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Lưu ảnh phiếu bài làm ban đầu.',
            ],
            'omr_store_annotated_image' => [
                'group' => 'omr',
                'label' => 'Lưu ảnh đã đánh dấu',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Lưu ảnh có tô màu đúng/sai/cảnh báo.',
            ],
            'omr_max_upload_mb' => [
                'group' => 'omr',
                'label' => 'Dung lượng upload tối đa MB',
                'type' => 'number',
                'default' => '10',
                'description' => 'Giới hạn dung lượng mỗi file ảnh/PDF upload.',
            ],

            'assistant_enabled' => [
                'group' => 'ai',
                'label' => 'Bật trợ lý AI',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Cho phép giảng viên sử dụng trợ lý AI.',
            ],
            'assistant_base_url' => [
                'group' => 'ai',
                'label' => 'Claude Base URL',
                'type' => 'string',
                'default' => 'https://1gw.gwai.cloud',
                'description' => 'Base URL/proxy dùng để gọi Claude.',
            ],
            'assistant_api_key' => [
                'group' => 'ai',
                'label' => 'Claude API key',
                'type' => 'secret',
                'default' => '',
                'description' => 'Khóa API dùng để gọi Claude. Để trống nếu không muốn thay đổi key hiện tại.',
            ],
            'assistant_model' => [
                'group' => 'ai',
                'label' => 'Claude model',
                'type' => 'string',
                'default' => 'claude-sonnet-4-6',
                'description' => 'Model dùng cho trợ lý AI.',
            ],
            'assistant_max_tokens' => [
                'group' => 'ai',
                'label' => 'Max tokens mỗi câu trả lời',
                'type' => 'number',
                'default' => '1200',
                'description' => 'Giới hạn token output mỗi lần gọi AI.',
            ],
            'assistant_allow_sql_lookup' => [
                'group' => 'ai',
                'label' => 'Cho phép AI truy vấn SQL read-only',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Claude được lập SELECT, Laravel kiểm tra an toàn rồi mới chạy.',
            ],
            'assistant_show_sql_debug' => [
                'group' => 'ai',
                'label' => 'Hiển thị SQL debug',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Hiện SQL Claude viết khi APP_DEBUG=true.',
            ],

            'assistant_system_prompt' => [
                'group' => 'prompt',
                'label' => 'System prompt chính',
                'type' => 'textarea',
                'default' => $this->defaultAssistantSystemPrompt(),
                'description' => 'Prompt điều khiển hành vi chính của trợ lý giảng viên.',
            ],
            'assistant_sql_planner_prompt_extra' => [
                'group' => 'prompt',
                'label' => 'Prompt bổ sung cho SQL planner',
                'type' => 'textarea',
                'default' => $this->defaultSqlPlannerPromptExtra(),
                'description' => 'Quy tắc bổ sung cho Claude lần 1 khi viết SQL.',
            ],
            'assistant_final_rules_prompt' => [
                'group' => 'prompt',
                'label' => 'Prompt quy tắc trả lời cuối',
                'type' => 'textarea',
                'default' => $this->defaultFinalRulesPrompt(),
                'description' => 'Quy tắc bổ sung khi Claude tổng hợp câu trả lời cuối.',
            ],

            'security_session_lifetime' => [
                'group' => 'security',
                'label' => 'Thời gian phiên đăng nhập phút',
                'type' => 'number',
                'default' => '120',
                'description' => 'Thời gian duy trì session.',
            ],
            'security_force_change_password' => [
                'group' => 'security',
                'label' => 'Ép đổi mật khẩu lần đầu',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Tài khoản mới cần đổi mật khẩu khi đăng nhập lần đầu.',
            ],
            'ui_compact_mode' => [
                'group' => 'ui',
                'label' => 'Bảng compact',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Dùng bảng nhỏ gọn cho giao diện admin.',
            ],
            'ui_enable_animations' => [
                'group' => 'ui',
                'label' => 'Bật hiệu ứng giao diện',
                'type' => 'boolean',
                'default' => '1',
                'description' => 'Bật/tắt reveal animation và hover animation.',
            ],
        ];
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
