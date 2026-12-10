@if (in_array($status, ['active', 'inactive'], true))
    <span>{{ $department->name_th }}</span>
@elseif ($status === 'deleted')
    <span class="text-slate-400 line-through" title="หน่วยงานนี้ถูกลบออกจากระบบแล้ว">{{ $department->name_th }}</span>
@else
    <span>-</span>
@endif
