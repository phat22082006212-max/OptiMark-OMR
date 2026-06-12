@extends('layouts.app')

@section('header_title', 'Dashboard')

@section('content')
    <div class="space-y-8">
        <div>
            <h2 class="text-3xl font-extrabold text-primary tracking-tight">Tổng quan</h2>
            <p class="text-on-surface-variant">Chào mừng bạn quay trở lại hệ thống OptiMark.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-surface-container-lowest p-6 rounded-2xl shadow-sm">
                <h3 class="text-lg font-bold text-primary">Kỳ thi đang mở</h3>
                <p class="text-3xl font-black text-secondary mt-2">2</p>
            </div>
            <div class="bg-surface-container-lowest p-6 rounded-2xl shadow-sm">
                <h3 class="text-lg font-bold text-primary">Bài thi chờ chấm AI</h3>
                <p class="text-3xl font-black text-secondary mt-2">145</p>
            </div>
            <div class="bg-surface-container-lowest p-6 rounded-2xl shadow-sm">
                <h3 class="text-lg font-bold text-primary">Báo cáo hoàn thành</h3>
                <p class="text-3xl font-black text-secondary mt-2">8</p>
            </div>
        </div>
    </div>
@endsection
