{{--
    The toolbar every report shares: an "export what I am looking at" button and
    a print button. The page header already hides its actions when printing, so
    neither appears on paper.
--}}
@props(['export' => null])

@if ($export)
    <x-link-button :href="$export">
        <x-icon name="arrow-down-tray" class="h-4 w-4" />
        Export CSV
    </x-link-button>
@endif

<x-secondary-button type="button" onclick="window.print()">
    <x-icon name="printer" class="h-4 w-4" />
    Print
</x-secondary-button>
