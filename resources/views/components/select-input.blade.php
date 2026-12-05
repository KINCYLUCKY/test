@props(['disabled' => false])

{{-- A <select> that matches x-text-input. The @tailwindcss/forms plugin does
     most of the work; these classes keep the focus ring emerald like the
     rest of the app. --}}
<select @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500']) }}>
    {{ $slot }}
</select>
