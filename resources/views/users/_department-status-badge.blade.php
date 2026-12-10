@php
    $badgeClasses = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'inactive' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'none' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'deleted' => 'bg-red-50 text-red-700 ring-red-600/20',
    ];
@endphp
<span class="{{ $badgeClasses[$status] }} inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset">
    {{ \App\Models\User::DEPARTMENT_STATUS_LABELS[$status] }}
</span>
