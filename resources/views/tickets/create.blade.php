<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Создание заявки</h2>
    </x-slot>
    <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-sm rounded-lg p-6">
            <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700">Кабинет</label>
                    <select name="room_id" required class="mt-1 block w-full rounded-md bordergray-300 shadow-sm">
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}">{{ $room->number }} — {{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Категория</label>
                    <select name="category_id" required class="mt-1 block w-full rounded-md bordergray-300 shadow-sm">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Срочность</label>
                    <select name="priority" required class="mt-1 block w-full rounded-md bordergray-300 shadow-sm">
                        <option value="low">Низкая</option>
                        <option value="medium" selected>Средняя</option>
                        <option value="high">Высокая</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Описание проблемы</ label>
                        <textarea name="description" rows="4" required class="mt-1 block w-full
                            rounded-md border-gray-300 shadow-sm"
                            placeholder="Опишите неисправность..."></textarea>
                        @error('description')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Фото (необязательно)</ label>
                        <input type="file" name="photo" accept="image/*" class="mt-1 block w-full textsm">
                        @error('photo')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                </div>
                <div class="flex justify-end gap-3">
                    <a href="{{ route('tickets.index') }}" class="px-4 py-2 bg-gray-200 rounded
                    text-sm">Отмена</a>
                    <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white rounded text-sm font-semibold hover:bg-blue-700">Отправить</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
