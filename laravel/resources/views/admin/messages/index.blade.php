@extends('layouts.admin')

@section('title', 'Messages')

@section('content')

    <div class="admin-page-head">
        <div>
            <h1>Contact Messages</h1>
            <p>{{ $messages->total() }} message{{ $messages->total() === 1 ? '' : 's' }} from the website contact form.</p>
        </div>
    </div>

    @forelse ($messages as $message)
        <div class="message-card unread">
            <div class="message-head">
                <div>
                    <h3>{{ $message->subject }}</h3>
                    <div class="message-meta">
                        From <strong>{{ $message->name }}</strong>
                        &lt;{{ $message->email }}&gt;
                        @if ($message->phone)
                            &middot; {{ $message->phone }}
                        @endif
                        &middot; {{ $message->created_at->format('d M Y, H:i') }}
                    </div>
                </div>
                <div class="row-actions">
                    <a href="mailto:{{ $message->email }}" class="btn btn-primary btn-sm">Reply by Email</a>
                    <form action="{{ route('admin.messages.destroy', $message) }}" method="post"
                          data-confirm="Delete this message?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Delete Message</button>
                    </form>
                </div>
            </div>
            <p class="message-body">{{ $message->message }}</p>
        </div>
    @empty
        <div class="empty-state">
            <div class="icon">✉️</div>
            <h3>No messages yet</h3>
            <p>Messages sent through the contact form will appear here.</p>
            <a href="{{ route('contact.create') }}" class="btn btn-outline" target="_blank">Open Contact Page</a>
        </div>
    @endforelse

    <div style="margin-top:18px;">
        {!! $messages->links() !!}
    </div>

@endsection
