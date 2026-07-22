@props([
    'id' => null,
    'name' => null,
    'placeholder' => 'Password',
    'required' => false,
    'class' => ''
])
<div class="relative">
    <input
        type="password"
        id="{{ $id ?? 'password' }}"
        name="{{ $name ?? 'password' }}"
        placeholder="{{ $placeholder ?? 'Password' }}"
        {{ $attributes->merge([
            'class' => $class ?: 'form-input h-[56px] bg-transparent dark:bg-transparent text-base rounded-[10px] ps-5 pe-5'
        ]) }}
    >
</div>
