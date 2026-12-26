<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Заявка №{{ $ticket->id }}</h2>
    </x-slot>
    <div class="py-8 max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="bg-purple-50 border-l-4 border-purple-500 p-4 rounded">
            <h3 class="font-bold text-purple-800 mb-1">Совет ИИ</h3>
            @if ($ticket->ai_status === 'failed')
                <p class="text-red-600 text-sm">{{ $ticket->ai_advice }}</p>
            @else
                <p class="text-gray-800 italic">{{ $ticket->ai_advice }}</p>
            @endif
        </div>
        <div class="bg-white shadow-sm rounded-lg p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500">Кабинет:</span> <b>{{ $ticket->room->number }}
                        ({{ $ticket->room->name }})</b></div>
                <div><span class="text-gray-500">Категория:</span> <b>{{ $ticket->category->name }}
                    </b></div>
                <div><span class="text-gray-500">Статус:</span> <b>{{ $ticket->status }}</b></div>
                <div><span class="text-gray-500">Исполнитель:</span>
                    <b>{{ $ticket->assignee?->name ?? 'Не назначен' }}</b></div>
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
                    <img src="{{ asset('storage/' . $ticket->photo) }}" alt="Фото" class="max-w-md
                    rounded shadow">
                </div>
            @endif
            @if (Auth::id() === $ticket->user_id && $ticket->status === 'new')
                <form action="{{ route('tickets.cancel', $ticket) }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded textsm">Отменить
                        заявку</button>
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
                                <select name="assignee_id" class="mt-1 block w-full rounded-md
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
                            <label class="block text-sm">Причина отклонения</label>
                            <input type="text" name="reject_reason" value="{{ $ticket->reject_reason }}"
                                class="mt-1 block w-full rounded-md border-gray-300" placeholder="Если
                                отклонена">
                        </div>
                    </div>
                    <button type="submit"
                        class="bg-green-600 text-white px-4 py-2 rounded text-sm
                        font-semibold">Сохранить</button>
                </form>
            </div>
        @endif
        <div class="bg-white shadow-sm rounded-lg p-6">
            <h3 class="font-bold mb-2">История статусов</h3>
            <ul class="text-sm space-y-1 text-gray-600">
                @forelse($histories as $h)
                    <li>{{ $h->created_at->format('d.m.Y H:i') }} — <b>{{ $h->user->name }}</b>:
                        {{ $h->old_status }} → {{ $h->new_status }}</li>
                @empty
                    <li>Изменений пока не было</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>