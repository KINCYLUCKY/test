{{--
    A shimmering placeholder for content that is still on its way.

    Used behind the chart cards: while Chart.js is being fetched the canvas is
    empty, so a skeleton keeps the card from looking broken. The page scripts
    remove anything marked data-chart-skeleton once the charts have drawn.
--}}
@props(['variant' => 'block'])

@if ($variant === 'chart')
    <div
        {{ $attributes->merge(['class' => 'flex items-end gap-2 rounded-lg bg-slate-50 p-4']) }}
        aria-hidden="true"
    >
        @foreach ([40, 65, 35, 80, 55, 70, 45, 60] as $height)
            <div class="flex-1 animate-pulse rounded-t bg-slate-200" style="height: {{ $height }}%"></div>
        @endforeach
    </div>
@else
    <div
        {{ $attributes->merge(['class' => 'animate-pulse rounded-lg bg-slate-200/70']) }}
        aria-hidden="true"
    ></div>
@endif
