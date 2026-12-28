<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800">Название страницы</h2>
            <a href="{{ route('tickets.index') }}"
                class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                ← К списку заявок
            </a>
        </div>
    </x-slot>


    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
        @if (session('success'))
            <div class="p-4 bg-green-100 text-green-800 rounded-lg text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 bg-red-100 text-red-800 rounded-lg text-sm">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 1. РАБОТНИКИ -->
        <div class="bg-white shadow-sm rounded-lg p-6">
            <h3 class="font-bold text-lg mb-4">Работники</h3>
            <form action="{{ route('admin.users.store') }}" method="POST"
                class="grid grid-cols-1 md:grid-cols-5 gap-3 mb-6">
                @csrf
                <input type="text" name="name" required placeholder="ФИО"
                    class="rounded-md border-gray-300 text-sm">
                <input type="email" name="email" required placeholder="Email для входа"
                    class="rounded-md border-gray-300 text-sm">

                <div class="relative flex items-center">
                    <input id="new-user-password" type="password" name="password" required
                        placeholder="Пароль (от 6 симв.)" class="w-full rounded-md border-gray-300 text-sm pr-10">
                    <button type="button" onclick="togglePassword('new-user-password', this)"
                        title="Показать / скрыть пароль"
                        class="absolute right-2.5 text-gray-500 hover:text-gray-900 focus:outline-none">
                        <!-- Открытый глаз (по умолчанию) -->
                        <svg class="eye-open w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <!-- Перечёркнутый глаз (скрыт по умолчанию) -->
                        <svg class="eye-closed w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>


                <select name="role" class="rounded-md border-gray-300 text-sm">
                    <option value="employee">Сотрудник / Учитель</option>
                    <option value="executor">Исполнитель (Мастер)</option>
                    <option value="admin">Администратор</option>
                </select>

                <button type="submit"
                    class="inline-flex justify-center items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    Создать
                </button>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left">ФИО</th>
                            <th class="px-3 py-2 text-left">Email</th>
                            <th class="px-3 py-2 text-left">Новый пароль</th>
                            <th class="px-3 py-2 text-left">Роль</th>
                            <th class="px-3 py-2 text-right">Действия</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($users as $user)
                            <tr>
                                <form action="{{ route('admin.users.update', $user) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <td class="px-3 py-2">
                                        <input type="text" name="name" value="{{ $user->name }}" required
                                            class="w-full rounded-md border-gray-300 text-sm">
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="email" name="email" value="{{ $user->email }}" required
                                            class="w-full rounded-md border-gray-300 text-sm">
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="password" name="password" placeholder="Не менять"
                                            class="w-36 rounded-md border-gray-300 text-sm">
                                    </td>
                                    <td class="px-3 py-2">
                                        <select name="role" class="rounded-md border-gray-300 text-sm">
                                            <option value="employee" @selected($user->role === 'employee')>Сотрудник</option>
                                            <option value="executor" @selected($user->role === 'executor')>Исполнитель</option>
                                            <option value="admin" @selected($user->role === 'admin')>Админ</option>
                                        </select>
                                    </td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                        <button type="submit"
                                            class="px-3 py-1 bg-gray-800 text-white rounded text-xs font-semibold hover:bg-gray-700">
                                            Сохранить
                                        </button>
                                </form>
                                @if ($user->id !== Auth::id())
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                        class="inline" onsubmit="return confirm('Удалить работника?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-3 py-1 bg-gray-200 text-gray-800 rounded text-xs font-semibold hover:bg-gray-300">
                                            Удалить
                                        </button>
                                    </form>
                                @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <!-- 2. КАБИНЕТЫ И КАТЕГОРИИ -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Кабинеты -->
            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-bold text-lg mb-4">Кабинеты</h3>
                <form action="{{ route('admin.rooms.store') }}" method="POST" class="flex gap-2 mb-4">
                    @csrf
                    <input type="text" name="number" required placeholder="№ (напр. 304)"
                        class="w-28 rounded-md border-gray-300 text-sm">
                    <input type="text" name="name" placeholder="Название (необязательно)"
                        class="flex-1 rounded-md border-gray-300 text-sm">
                    <button type="submit"
                        class="px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase hover:bg-gray-700">
                        +
                    </button>
                </form>

                <div class="divide-y divide-gray-200 text-sm">
                    @foreach ($rooms as $room)
                        <div class="py-2 flex items-center gap-2">
                            <form action="{{ route('admin.rooms.update', $room) }}" method="POST"
                                class="flex-1 flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="number" value="{{ $room->number }}" required
                                    class="w-20 rounded-md border-gray-300 text-sm">
                                <input type="text" name="name" value="{{ $room->name }}"
                                    placeholder="Без названия" class="flex-1 rounded-md border-gray-300 text-sm">
                                <button type="submit"
                                    class="px-2.5 py-1.5 bg-gray-800 text-white rounded text-xs font-semibold hover:bg-gray-700">
                                    Сохр.
                                </button>
                            </form>
                            <form action="{{ route('admin.rooms.destroy', $room) }}" method="POST"
                                onsubmit="return confirm('Удалить кабинет?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="px-2.5 py-1.5 bg-gray-200 text-gray-800 rounded text-xs font-semibold hover:bg-gray-300">
                                    ✕
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Категории -->
            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-bold text-lg mb-4">Категории заявок</h3>
                <form action="{{ route('admin.categories.store') }}" method="POST" class="flex gap-2 mb-4">
                    @csrf
                    <input type="text" name="name" required placeholder="Новая категория..."
                        class="flex-1 rounded-md border-gray-300 text-sm">
                    <button type="submit"
                        class="px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase hover:bg-gray-700">
                        +
                    </button>
                </form>

                <div class="divide-y divide-gray-200 text-sm">
                    @foreach ($categories as $category)
                        <div class="py-2 flex items-center gap-2">
                            <form action="{{ route('admin.categories.update', $category) }}" method="POST"
                                class="flex-1 flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $category->name }}" required
                                    class="flex-1 rounded-md border-gray-300 text-sm">
                                <button type="submit"
                                    class="px-2.5 py-1.5 bg-gray-800 text-white rounded text-xs font-semibold hover:bg-gray-700">
                                    Сохр.
                                </button>
                            </form>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                                onsubmit="return confirm('Удалить категорию?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="px-2.5 py-1.5 bg-gray-200 text-gray-800 rounded text-xs font-semibold hover:bg-gray-300">
                                    ✕
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const eyeOpen = btn.querySelector('.eye-open');
            const eyeClosed = btn.querySelector('.eye-closed');

            if (input.type === 'password') {
                input.type = 'text';
                eyeOpen.classList.add('hidden');
                eyeClosed.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeOpen.classList.remove('hidden');
                eyeClosed.classList.add('hidden');
            }
        }
    </script>
</x-app-layout>
