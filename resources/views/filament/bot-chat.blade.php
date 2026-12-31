<div class="space-y-3" style="max-height: 50vh; overflow-y: auto;">
    @forelse ($messages as $message)
    <div>
        <div class="text-xs text-gray-500">
            {{ ['customer' => 'Customer', 'bot' => 'Bot', 'staff' => 'Your team'][$message->sender] }},
            {{ $message->created_at->timezone(config('messages.timezone'))->format('d/m/Y H:i') }}
            @if ($message->error) <span class="text-danger-600">Not sent: {{ $message->error }}</span> @endif
        </div>
        <div dir="auto" class="text-sm" style="white-space: pre-line;">{{ $message->body }}</div>
    </div>
    @empty
    <p class="text-sm text-gray-500">No messages yet.</p>
    @endforelse
</div>
