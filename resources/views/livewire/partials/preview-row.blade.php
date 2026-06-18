<div class="flex flex-col gap-1 pl-3 border-l-[3px] border-amber-200/70 hover:border-amber-400 transition-colors">
    <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">{{ $label }}</span>
    <span class="text-sm font-bold text-gray-900 break-words">{!! nl2br(e(is_array($value) ? implode(', ', $value) : ($value ?: '—'))) !!}</span>
</div>
