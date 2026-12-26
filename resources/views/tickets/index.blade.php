<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800">
                {{ Auth::user()->role === 'employee' ? 'Мои заявки' : 'Все заявки' }}
            </h2>
            <a href="{{ route('tickets.create') }}" class="bg-blue-600 text-white px-4 py-2
            rounded text-sm font-semibold hover:bg-blue-700">+ Новая заявка</a>
        </div>
    </x-slot>
    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-sm rounded-lg p-6 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left">№</th>
                        <th class="px-4 py-2 text-left">Кабинет</th>
                        <th class="px-4 py-2 text-left">Категория</th>
                        <th class="px-4 py-2 text-left">Автор</th>
                        <th class="px-4 py-2 text-left">Исполнитель</th>
                        <th class="px-4 py-2 text-left">Статус</th>
                        <th class="px-4 py-2 text-left">Действие</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($tickets as $ticket)
                        <tr>
                            <td class="px-4 py-3">{{ $ticket->id }}</td>
                            <td class="px-4 py-3">{{ $ticket->room->number }} ({{ $ticket->room->name }})</td>
                            <td class="px-4 py-3">{{ $ticket->category->name }}</td>
                            <td class="px-4 py-3">{{ $ticket->author->name }}</td>
                            <td class="px-4 py-3">{{ $ticket->assignee?->name ?? 'Не назначен' }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $ticket->status }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('tickets.show', $ticket) }}" class="text-blue-600
                                hover:underline">Открыть</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">Заявок пока нет</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $tickets->links() }}</div>
        </div>
    </div>
</x-app-layout>
