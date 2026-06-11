<div class="flex flex-col gap-1">
    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ $label }}</span>
    <span class="text-sm font-semibold text-gray-900 break-words">{!! nl2br(e(is_array($value) ? implode(', ', $value) : ($value ?: '—'))) !!}</span>
</div>
