@props(['disabled' => false])

{{-- A <textarea> that matches x-text-input line for line. --}}
<textarea @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500']) }}>{{ $slot }}</textarea>
