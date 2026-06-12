<aside class="hidden md:flex flex-col h-screen w-64 fixed left-0 top-0 z-40 bg-white/70 py-6 px-4">
    <div class="flex items-center gap-3 mb-10 px-2">
        <div class="w-10 h-10 bg-primary-container rounded-sm flex items-center justify-center">
            <span class="material-symbols-outlined text-white text-2xl">lens_blur</span>

        </div>
        <div>
            <h1 class="text-lg font-black text-slate-900 tracking-tighter">OptiMark</h1>
            <p class="text-[7px] text-slate-500 font-bold uppercase tracking-widest">Academic Curator</p>
        </div>
    </div>

    <nav class="flex-1 space-y-1">
        <a class="{{ request()->routeIs('dashboard') ? 'bg-white text-slate-900 border-l-4 border-slate-900 shadow-sm translate-x-1' : 'text-slate-500 hover:bg-slate-200/50' }} flex items-center gap-3 px-4 py-3 rounded-sm transition-all duration-200"
            href="#">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-medium text-sm">Dashboard</span>
        </a>

        <a class="{{ request()->routeIs('exams.*') ? 'bg-white text-slate-900 border-l-4 border-slate-900 shadow-sm translate-x-1' : 'text-slate-500 hover:bg-slate-200/50' }} flex items-center gap-3 px-4 py-3 rounded-sm transition-all duration-200"
            href="{{ route('exams.index') }}">
            <span class="material-symbols-outlined">assignment_add</span>
            <span class="font-medium text-sm">Exam Setup</span>
        </a>

        <a class="{{ request()->routeIs('grading.*') ? 'bg-white text-slate-900 border-l-4 border-slate-900 shadow-sm translate-x-1' : 'text-slate-500 hover:bg-slate-200/50' }} flex items-center gap-3 px-4 py-3 rounded-sm transition-all duration-200"
            href="{{ route('grading.workspace') }}">
            <span class="material-symbols-outlined">cloud_upload</span>
            <span class="font-medium text-sm">Upload & Grade</span>
        </a>

        <a class="{{ request()->routeIs('results.*') ? 'bg-white text-slate-900 border-l-4 border-slate-900 shadow-sm translate-x-1' : 'text-slate-500 hover:bg-slate-200/50' }} flex items-center gap-3 px-4 py-3 rounded-sm transition-all duration-200"
            href="{{ route('results.index') }}">
            <span class="material-symbols-outlined">analytics</span>
            <span class="font-medium text-sm">Results & Reports</span>
        </a>
    </nav>

    <div class="mt-auto space-y-4">
        <div class="bg-surface-container-high rounded-sm p-4">
            <p class="text-[7.7px] font-bold text-on-surface-variant uppercase mb-2">Storage Usage</p>
            <div class="h-1.5 w-full bg-slate-300 rounded-sm overflow-hidden">
                <div class="h-full bg-secondary w-[72%]"></div>
            </div>
            <p class="text-[7.7px] mt-2 text-on-surface-variant">7.2 GB / 10 GB (Lecturer Plus)</p>
        </div>
        <div class="border-t border-slate-200 pt-4 space-y-1">
            <a class="flex items-center gap-3 px-4 py-2 text-slate-500 hover:bg-slate-200/50 rounded-sm" href="#">
                <span class="material-symbols-outlined">settings</span>
                <span class="font-medium text-sm">Settings</span>
            </a>
            <a class="flex items-center gap-3 px-4 py-2 text-error hover:bg-red-50 rounded-sm cursor-pointer"
                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <span class="material-symbols-outlined">logout</span>
                <span class="font-medium text-sm">Logout</span>
            </a>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                @csrf
            </form>
        </div>
    </div>
</aside>
