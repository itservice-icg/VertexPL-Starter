<x-guest-layout>
    <main class="min-h-screen bg-slate-100 px-4 py-6">
        <div class="mx-auto max-w-6xl">
            <h1 class="text-2xl font-bold text-slate-900">VertexPL — Dev Login</h1>
            <p class="mt-1 text-sm text-slate-600">เลือกบัญชีเพื่อเข้าสู่ระบบทดสอบโดยไม่ต้องกรอกรหัสผ่าน · ใช้ได้เฉพาะ local/testing</p>

            <x-auth-session-status class="mt-6 text-sm text-emerald-700" :status="session('status')" />
            <x-auth-validation-errors class="mt-6" :errors="$errors" />

            <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="dev-login-accounts-heading">
                <header class="flex flex-col gap-1 border-b border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <h2 id="dev-login-accounts-heading" class="text-base font-semibold text-slate-900">บัญชีทดสอบ</h2>
                    <p class="text-sm text-slate-500">{{ number_format($userCount) }} บัญชี · เลือกตามหน่วยงาน</p>
                </header>
                @forelse ($usersByDepartment as $departmentUsers)
                    @php
                        $departmentStatus = $departmentUsers->first()->departmentStatus();
                        $departmentName = $departmentStatus === 'none' ? 'ไม่มีหน่วยงาน' : $departmentUsers->first()->departmentWithTrashed->name_th;
                    @endphp
                    <section aria-label="บัญชีทดสอบหน่วยงาน {{ $departmentName }}" class="border-b border-slate-200 last:border-b-0" data-department-status="{{ $departmentStatus }}">
                        <header class="flex items-center justify-between gap-3 bg-slate-50 px-4 py-2 sm:px-5">
                            <h3 class="flex flex-wrap items-center gap-2 text-sm font-bold text-slate-800">
                                <span class="{{ $departmentStatus === 'deleted' ? 'text-slate-400 line-through' : '' }}">{{ $departmentName }}</span>
                                @include('users._department-status-badge', ['status' => $departmentStatus])
                            </h3>
                            <span class="shrink-0 text-xs font-medium text-slate-500">{{ number_format($departmentUsers->count()) }} บัญชี</span>
                        </header>
                        @foreach ($departmentUsers as $user)
                            @php($departmentClosed = $departmentStatus === 'inactive')
                            <form method="POST" action="{{ route('dev.store') }}" data-login-disabled="{{ $departmentClosed ? 'true' : 'false' }}" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1.5 border-t border-slate-100 px-4 py-2.5 sm:px-5 md:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_auto] md:gap-4 {{ $departmentClosed ? 'bg-slate-100 opacity-60 grayscale' : '' }}">
                                @csrf
                                <div class="order-1 min-w-0">
                                    <p class="text-sm font-semibold text-slate-900 md:truncate">{{ $user->name }}</p>
                                    <p class="break-all font-mono text-xs text-slate-500">{{ $user->email }}</p>
                                </div>
                                <div class="order-3 col-span-2 flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-xs md:order-2 md:col-span-1">
                                    @forelse ($user->roles as $role)
                                        <span class="inline-flex rounded-md bg-indigo-50 px-2 py-0.5 font-medium text-indigo-700">{{ $role->name }}</span>
                                    @empty
                                        <span class="text-slate-500">ไม่มีบทบาท</span>
                                    @endforelse
                                    @if ($user->departmentRole)
                                        <span class="text-slate-500">{{ $user->departmentRole->name_th }}</span>
                                    @endif
                                </div>
                                @if ($departmentClosed)
                                    <button type="button" disabled aria-disabled="true"
                                        aria-label="ไม่สามารถเข้าใช้บัญชี {{ $user->email }} เนื่องจากหน่วยงานปิดใช้งาน"
                                        title="หน่วยงานปิดใช้งาน"
                                        class="order-2 inline-flex min-h-11 shrink-0 cursor-not-allowed items-center justify-center rounded-lg bg-slate-300 px-4 py-1.5 text-sm font-semibold text-slate-600 md:order-3 md:min-h-9">
                                        หน่วยงานปิดใช้งาน
                                    </button>
                                @else
                                    <button type="submit" name="user_id" value="{{ $user->id }}"
                                        aria-label="เข้าสู่ระบบด้วยบัญชี {{ $user->email }}"
                                        class="order-2 inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-indigo-600 px-5 py-1.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 md:order-3 md:min-h-9">
                                        เข้าใช้
                                    </button>
                                @endif
                            </form>
                        @endforeach
                    </section>
                @empty
                    <div class="px-4 py-5 sm:px-5">
                        <p class="font-semibold text-slate-900">ยังไม่มีบัญชีทดสอบที่ active</p>
                        <p class="mt-1 text-sm leading-6 text-slate-600">สร้างบัญชีด้วย <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">NcrMockupSeeder</code> หรือ <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">NcrReporterUsersSeeder</code> ตามขั้นตอนใน README.md แล้วโหลดหน้านี้ใหม่</p>
                    </div>
                @endforelse
            </section>

            <a href="{{ route('login') }}" class="mt-5 inline-flex min-h-11 items-center text-sm font-semibold text-indigo-600 underline underline-offset-4 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">ไปหน้าเข้าสู่ระบบปกติ</a>
        </div>
    </main>
</x-guest-layout>
