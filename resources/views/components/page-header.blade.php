@props(['title', 'description' => null])

@php
    // Breadcrumbs are worked out from the route name, so every screen gets
    // them without repeating the same markup: Dashboard / Section / This page.
    $routeName = request()->route()?->getName() ?? '';
    $segments = explode('.', $routeName);
    $section = $segments[0] ?? '';
    $isSectionIndex = ($segments[1] ?? '') === 'index';

    $crumbs = [];

    if ($routeName !== '' && $section !== '' && $section !== 'dashboard') {
        $crumbs[] = ['label' => 'Dashboard', 'url' => route('dashboard')];

        // A sub-page (create, show, edit, a report) gets a link back to the
        // section's own list, when that list exists.
        if (! $isSectionIndex) {
            $sectionRoute = $section.'.index';

            $crumbs[] = [
                'label' => \Illuminate\Support\Str::headline($section),
                'url' => \Illuminate\Support\Facades\Route::has($sectionRoute) ? route($sectionRoute) : null,
            ];
        }
    }

    // The page itself is always the last crumb, and is never a link.
    $crumbs[] = ['label' => $title, 'url' => null];
@endphp

<div class="mb-6">
    <nav aria-label="Breadcrumb" class="mb-2 print:hidden">
        <ol class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-xs text-slate-500">
            @foreach ($crumbs as $crumb)
                <li class="flex items-center gap-1.5">
                    @unless ($loop->first)
                        <span aria-hidden="true" class="text-slate-300">/</span>
                    @endunless

                    @if ($crumb['url'])
                        <a href="{{ $crumb['url'] }}" class="rounded transition hover:text-emerald-700">
                            {{ $crumb['label'] }}
                        </a>
                    @else
                        <span class="font-medium text-slate-700" aria-current="page">{{ $crumb['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $title }}</h1>

            @if ($description)
                <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2 print:hidden">{{ $actions }}</div>
        @endisset
    </div>
</div>
