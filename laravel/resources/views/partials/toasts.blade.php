{{-- Flash notifications: added by the controllers, shown once, hidden by JS. --}}
@if (session('toast'))
    @php
        $flashes = session('toast');
        // A single flash is stored as one array, older flashes as a list of arrays.
        $flashes = isset($flashes['message']) ? [$flashes] : $flashes;
    @endphp
    <div class="toast-stack" id="toastStack">
        @foreach ($flashes as $toast)
            <div class="toast toast-{{ $toast['type'] }}">
                <span>{{ $toast['message'] }}</span>
                <button type="button" class="toast-close" aria-label="Close">&times;</button>
            </div>
        @endforeach
    </div>
@endif