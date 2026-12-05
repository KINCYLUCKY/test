@props(['active'])

{{-- Products are archived rather than erased, so a product can still exist in
     the table while being off sale. This badge is what says so. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.($active
    ? 'bg-emerald-100 text-emerald-800 ring-emerald-600/20'
    : 'bg-slate-100 text-slate-600 ring-slate-500/20')]) }}>
    {{ $active ? 'Active' : 'Inactive' }}
</span>
