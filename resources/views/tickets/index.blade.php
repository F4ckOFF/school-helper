<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800">
                {{ Auth::user()->role === 'employee' ? 'Мои заявки' : 'Все заявки' }}
            </h2>
            <a href="{{ route('tickets.create') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + Новая заявка
            </a>
        </div>
    </x-slot>



    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="mb-4 p-4 bg-green-100 text-green-800 rounded-lg text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <!-- Панель фильтров и поиска -->
        <div
            class="bg-white shadow-sm rounded-lg p-4 mb-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap gap-2 text-sm">
                @php $currentStatus = request('status'); @endphp
                <a href="{{ route('tickets.index') }}"
                    style="{{ !$currentStatus ? 'background-color: #1f2937; color: #ffffff;' : 'background-color: #f3f4f6; color: #374151;' }}"
                    class="px-3 py-1.5 rounded-md font-medium">
                    Все ({{ $counts['all'] }})
                </a>
                <a href="{{ route('tickets.index', ['status' => 'new']) }}"
                    style="{{ $currentStatus === 'new' ? 'background-color: #1f2937; color: #ffffff;' : 'background-color: #f3f4f6; color: #374151;' }}"
                    class="px-3 py-1.5 rounded-md font-medium">
                    Новые ({{ $counts['new'] }})
                </a>
                <a href="{{ route('tickets.index', ['status' => 'in_progress']) }}"
                    style="{{ $currentStatus === 'in_progress' ? 'background-color: #1f2937; color: #ffffff;' : 'background-color: #f3f4f6; color: #374151;' }}"
                    class="px-3 py-1.5 rounded-md font-medium">
                    В работе ({{ $counts['in_progress'] }})
                </a>
                <a href="{{ route('tickets.index', ['status' => 'completed']) }}"
                    style="{{ $currentStatus === 'completed' ? 'background-color: #1f2937; color: #ffffff;' : 'background-color: #f3f4f6; color: #374151;' }}"
                    class="px-3 py-1.5 rounded-md font-medium">
                    Выполненные ({{ $counts['completed'] }})
                </a>
            </div>

            <form action="{{ route('tickets.index') }}" method="GET" class="flex gap-2">
                @if ($currentStatus)
                    <input type="hidden" name="status" value="{{ $currentStatus }}">
                @endif
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Поиск по тексту или кабинету..." class="rounded-md border-gray-300 text-sm w-64">
                <button type="submit"
                    class="px-3 py-1.5 bg-gray-800 text-white rounded-md text-xs font-semibold uppercase hover:bg-gray-700">
                    Найти
                </button>
                @if (request('search'))
                    <a href="{{ route('tickets.index', $currentStatus ? ['status' => $currentStatus] : []) }}"
                        class="px-3 py-1.5 bg-gray-200 text-gray-700 rounded-md text-xs font-semibold flex items-center">
                        ✕
                    </a>
                @endif
            </form>
        </div>
        <!-- Таблица заявок -->
        <div class="bg-white shadow-sm rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">№ / Дата</th>
                            <th class="px-4 py-3 text-left">Кабинет</th>
                            <th class="px-4 py-3 text-left">Категория и проблема</th>
                            <th class="px-4 py-3 text-left">Участники</th>
                            <th class="px-4 py-3 text-left">Статус</th>
                            <th class="px-4 py-3 text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($tickets as $ticket)
                            @php
                                $isClosed = in_array($ticket->status, ['completed', 'rejected', 'canceled']);

                                $borderLeft = match ($ticket->priority) {
                                    'high' => 'border-left: 4px solid #ef4444;', // Красный (высокая)
                                    'medium' => 'border-left: 4px solid #f59e0b;', // Жёлтый (средняя)
                                    default => 'border-left: 4px solid #22c55e;', // Зелёный (низкая)
                                };

                                $badgeStyle = match ($ticket->status) {
                                    'new' => 'background-color: #dbeafe; color: #1e40af;',
                                    'in_progress' => 'background-color: #fef3c7; color: #92400e;',
                                    'completed' => 'background-color: #dcfce7; color: #166534;',
                                    'rejected' => 'background-color: #fee2e2; color: #991b1b;',
                                    default => 'background-color: #f3f4f6; color: #4b5563;',
                                };
                            @endphp
                            <tr onclick="window.location='{{ route('tickets.show', $ticket) }}'"
                                style="{{ $borderLeft }} {{ $isClosed ? 'background-color: #f9fafb;' : '' }} cursor: pointer;"
                                class="hover:bg-gray-50 transition">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-bold {{ $isClosed ? 'text-gray-400' : 'text-gray-900' }}">
                                        #{{ $ticket->id }}</div>
                                    <div class="text-xs mt-0.5">
                                        @if ($ticket->created_at->isToday())
                                            <span
                                                style="{{ $isClosed ? 'color: #9ca3af;' : 'color: #16a34a; font-weight: 600;' }}">
                                                Сегодня, {{ $ticket->created_at->format('H:i') }}
                                            </span>
                                        @elseif($ticket->created_at->isYesterday())
                                            <span
                                                style="{{ $isClosed ? 'color: #9ca3af;' : 'color: #2563eb; font-weight: 600;' }}">
                                                Вчера, {{ $ticket->created_at->format('H:i') }}
                                            </span>
                                        @else
                                            <span
                                                class="text-gray-400">{{ $ticket->created_at->format('d.m.Y H:i') }}</span>
                                        @endif
                                    </div>
                                </td>



                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-semibold {{ $isClosed ? 'text-gray-400' : 'text-gray-900' }}">Каб.
                                        {{ $ticket->room->number }}</div>
                                    @if ($ticket->room->name)
                                        <div class="text-xs text-gray-500">{{ $ticket->room->name }}</div>
                                    @endif
                                </td>

                                <td class="px-4 py-3 max-w-md">
                                    <div
                                        class="flex items-center gap-1.5 font-medium {{ $isClosed ? 'text-gray-400' : 'text-gray-900' }}">
                                        <span>{{ $ticket->category->name }}</span>
                                        @if ($ticket->photo)
                                            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none"
                                                viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
                                                title="Прикреплено фото">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                            </svg>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 truncate mt-0.5">
                                        {{ \Illuminate\Support\Str::limit($ticket->description, 65) }}
                                    </div>
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    <div class="{{ $isClosed ? 'text-gray-400' : 'text-gray-700' }}">От:
                                        {{ $ticket->author->name }}</div>
                                    <div
                                        class="mt-0.5 {{ $ticket->assignee ? 'text-gray-600 font-medium' : 'text-gray-400' }}">
                                        Мастер: {{ $ticket->assignee?->name ?? 'не назначен' }}
                                    </div>
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span style="{{ $badgeStyle }}"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold">
                                        {{ \App\Models\Ticket::statusLabel($ticket->status) }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('tickets.show', $ticket) }}"
                                        class="inline-flex items-center px-3 py-1.5 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                        Открыть
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    Заявок не найдено
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tickets->hasPages() || Auth::user()->role !== 'employee')
                <div
                    class="px-4 py-3 border-t border-gray-200 bg-gray-50 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <!-- Слева: текст о количестве записей -->
                    <div class="text-sm text-gray-700">
                        @if ($tickets->total() > 0)
                            Показано с <span class="font-medium">{{ $tickets->firstItem() }}</span> по <span
                                class="font-medium">{{ $tickets->lastItem() }}</span> из <span
                                class="font-medium">{{ $tickets->total() }}</span> записей
                        @endif
                    </div>

                    <!-- Справа: кнопки навигации и кнопка отчёта -->
                    <!-- Справа: кнопка отчёта и кнопки навигации -->
                    <div class="flex items-center gap-3">
                        @if (Auth::user()->role !== 'employee')
                            <a href="{{ route('tickets.export', request()->only('status')) }}"
                                class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-100">
                                Скачать отчёт (CSV)
                            </a>
                        @endif

                        @if ($tickets->hasPages())
                            <div class="flex items-center gap-1">
                                @if ($tickets->onFirstPage())
                                    <span class="px-2.5 py-1.5 bg-gray-200 text-gray-400 rounded-md text-xs">&lt;</span>
                                @else
                                    <a href="{{ $tickets->previousPageUrl() }}"
                                        class="px-2.5 py-1.5 bg-gray-800 text-white rounded-md text-xs hover:bg-gray-700">&lt;</a>
                                @endif

                                @foreach ($tickets->getUrlRange(1, $tickets->lastPage()) as $page => $url)
                                    @if ($page == $tickets->currentPage())
                                        <span
                                            class="px-3 py-1.5 bg-gray-800 text-white rounded-md text-xs font-bold">{{ $page }}</span>
                                    @else
                                        <a href="{{ $url }}"
                                            class="px-3 py-1.5 bg-white border border-gray-300 text-gray-700 rounded-md text-xs hover:bg-gray-100">{{ $page }}</a>
                                    @endif
                                @endforeach

                                @if ($tickets->hasMorePages())
                                    <a href="{{ $tickets->nextPageUrl() }}"
                                        class="px-2.5 py-1.5 bg-gray-800 text-white rounded-md text-xs hover:bg-gray-700">&gt;</a>
                                @else
                                    <span class="px-2.5 py-1.5 bg-gray-200 text-gray-400 rounded-md text-xs">&gt;</span>
                                @endif
                            </div>
                        @endif
                    </div>

                </div>
            @endif

        </div>
    </div>
</x-app-layout>
