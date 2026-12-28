<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800">Заявка №{{ $ticket->id }}</h2>
            <a href="{{ route('tickets.index') }}"
                class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                ← К списку заявок
            </a>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <!-- Совет ИИ -->
        <div class="bg-purple-50 border-l-4 border-purple-500 p-4 rounded">
            <h3 class="font-bold text-purple-800 mb-1">Совет ИИ</h3>
            <div id="ai-advice-box">
                @if ($ticket->ai_status === 'queue')
                    <p class="text-purple-700 text-sm animate-pulse">Ответ ИИ готовится, пожалуйста подождите...</p>
                @elseif($ticket->ai_status === 'failed')
                    <p class="text-red-600 text-sm">{{ $ticket->ai_advice }}</p>
                @else
                    <p class="text-gray-800 italic">{{ $ticket->ai_advice }}</p>
                @endif
            </div>
        </div>

        @if ($ticket->ai_status === 'queue')
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    fetch("{{ route('tickets.generate-ai', $ticket) }}", {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            const box = document.getElementById('ai-advice-box');
                            if (data.status === 'failed') {
                                box.innerHTML = `<p class="text-red-600 text-sm">${data.advice}</p>`;
                            } else {
                                box.innerHTML = `<p class="text-gray-800 italic">${data.advice}</p>`;
                            }
                        })
                        .catch(() => {
                            document.getElementById('ai-advice-box').innerHTML =
                                '<p class="text-red-600 text-sm">Ошибка при получении ответа от ИИ.</p>';
                        });
                });
            </script>
        @endif

        <div class="bg-white shadow-sm rounded-lg p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500">Кабинет:</span>
                    <b>{{ $ticket->room->number }}{{ $ticket->room->name ? ' (' . $ticket->room->name . ')' : '' }}</b>
                </div>
                <div><span class="text-gray-500">Категория:</span> <b>{{ $ticket->category->name }}
                    </b></div>
                <div><span class="text-gray-500">Статус:</span>
                    <b>{{ \App\Models\Ticket::statusLabel($ticket->status) }}</b></div>
                <div><span class="text-gray-500">Исполнитель:</span>
                    <b>{{ $ticket->assignee?->name ?? 'Не назначен' }}</b>
                </div>
            </div>
            <div>
                <p class="text-gray-500 text-sm">Описание:</p>
                <p class="mt-1">{{ $ticket->description }}</p>
            </div>
            @if ($ticket->reject_reason)
                <div class="p-3 bg-red-50 text-red-700 rounded text-sm">
                    <b>Причина отклонения:</b> {{ $ticket->reject_reason }}
                </div>
            @endif
            @if ($ticket->photo)
                <div>
                    <img src="{{ asset('storage/' . $ticket->photo) }}" alt="Фото"
                        class="max-w-md
                    rounded shadow">
                </div>
            @endif
            @if (Auth::id() === $ticket->user_id && $ticket->status === 'new')
                <form action="{{ route('tickets.cancel', $ticket) }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Отменить заявку
                    </button>
                </form>
            @endif
        </div>
        @if (Auth::user()->role !== 'employee')
            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-bold mb-4">Управление заявкой</h3>
                <form action="{{ route('tickets.update-status', $ticket) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm">Статус</label>
                            <select name="status" class="mt-1 block w-full rounded-md bordergray-300">
                                <option value="in_progress" @selected($ticket->status === 'in_progress')>В работе</option>
                                <option value="completed" @selected($ticket->status === 'completed')>Выполнена</option>
                                <option value="rejected" @selected($ticket->status === 'rejected')>Отклонена</option>
                            </select>
                        </div>
                        @if (Auth::user()->role === 'admin')
                            <div>
                                <label class="block text-sm">Исполнитель</label>
                                <select name="assignee_id"
                                    class="mt-1 block w-full rounded-md
                                border-gray-300">
                                    <option value="">-- Не назначен --</option>
                                    @foreach ($executors as $exec)
                                        <option value="{{ $exec->id }}" @selected($ticket->assignee_id === $exec->id)>
                                            {{ $exec->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="block text-sm">Комментарий</label>
                            <input type="text" name="reject_reason" value="{{ $ticket->reject_reason }}"
                                style="text-align: left;" class="mt-1 block w-full rounded-md border-gray-300 text-left"
                                placeholder="Пояснение">
                        </div>
                    </div>
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Сохранить
                    </button>
                </form>
                @if (Auth::user()->role === 'admin')
                    <div class="mt-6 pt-4 border-t border-gray-200 flex justify-end">
                        <form action="{{ route('tickets.destroy', $ticket) }}" method="POST"
                            onsubmit="return confirm('Точно удалить эту заявку навсегда?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700">
                                Удалить заявку навсегда
                            </button>
                        </form>
                    </div>
                @endif

            </div>
        @endif
        <div class="bg-white shadow-sm rounded-lg p-6">
            <h3 class="font-bold mb-2">История статусов</h3>
            <ul class="text-sm space-y-1 text-gray-600">
                @forelse($histories as $h)
                    <li>{{ $h->created_at->format('d.m.Y H:i') }} — <b>{{ $h->user->name }}</b>:
                        {{ \App\Models\Ticket::statusLabel($h->old_status) }} →
                        {{ \App\Models\Ticket::statusLabel($h->new_status) }}</li>
                @empty
                    <li>Изменений пока не было</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>
