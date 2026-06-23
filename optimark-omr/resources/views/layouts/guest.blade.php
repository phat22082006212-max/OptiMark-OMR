@php
    $appDisplayName = 'OptiMark OMR';
    $maintenanceNote = '';
    $uiCompactMode = true;
    $uiAnimationsEnabled = true;

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('system_settings')) {
            $appDisplayName = trim((string) \App\Models\SystemSetting::getValue('app_display_name', $appDisplayName)) ?: $appDisplayName;
            $maintenanceNote = trim((string) \App\Models\SystemSetting::getValue('maintenance_note', ''));
            $uiCompactMode = \App\Models\SystemSetting::boolValue('ui_compact_mode', true);
            $uiAnimationsEnabled = \App\Models\SystemSetting::boolValue('ui_enable_animations', true);
        }
    } catch (\Throwable) {
        // Fall back to defaults when settings are not available yet.
    }
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="{{ $uiCompactMode ? 'ui-compact' : 'ui-comfortable' }} {{ $uiAnimationsEnabled ? 'ui-animations-enabled' : 'ui-animations-disabled' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $appDisplayName }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased {{ $uiCompactMode ? 'ui-compact' : 'ui-comfortable' }} {{ $uiAnimationsEnabled ? 'ui-animations-enabled' : 'ui-animations-disabled' }}" data-ui-animations="{{ $uiAnimationsEnabled ? '1' : '0' }}">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div>
                <a href="/">
                    <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                </a>
            </div>

            @if ($maintenanceNote !== '')
                <div class="mt-6 w-full max-w-md rounded-[2px] border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">
                    {{ $maintenanceNote }}
                </div>
            @endif

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
