<div class="flex flex-col gap-1">
    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ $label }}</span>
    <span class="text-sm font-semibold text-gray-900 break-words">{{ is_array($value) ? implode(', ', $value) : ($value ?: '—') }}</span>
</div>
