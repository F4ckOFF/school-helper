<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function index()
    {
        $users = User::where('id', '!=', Auth::id())->latest()->get();
        $rooms = Room::orderBy('number')->get();
        $categories = Category::all();

        return view('admin.index', compact('users', 'rooms', 'categories'));
    }

    // --- РАБОТНИКИ ---
    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:employee,executor,admin',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return back()->with('success', 'Работник добавлен!');
    }

    public function updateUser(Request $request, User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['Свои личные данные и пароль меняются в разделе «Профиль» в верхнем меню.']);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => 'required|in:employee,executor,admin',
            'password' => 'nullable|string|min:6',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return back()->with('success', 'Данные работника обновлены!');
    }

    public function destroyUser(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['Нельзя удалить свой собственный аккаунт.']);
        }

        $user->delete();
        return back()->with('success', 'Работник удалён!');
    }

    // --- КАБИНЕТЫ ---
    public function storeRoom(Request $request)
    {
        $validated = $request->validate([
            'number' => 'required|string|max:50',
            'name' => 'nullable|string|max:255',
        ]);

        Room::create($validated);

        return back()->with('success', 'Кабинет добавлен!');
    }

    public function updateRoom(Request $request, Room $room)
    {
        $validated = $request->validate([
            'number' => 'required|string|max:50',
            'name' => 'nullable|string|max:255',
        ]);

        $room->update($validated);

        return back()->with('success', 'Кабинет обновлён!');
    }

    public function destroyRoom(Room $room)
    {
        if (Ticket::where('room_id', $room->id)->exists()) {
            return back()->withErrors(['Нельзя удалить кабинет, к которому уже привязаны заявки.']);
        }

        $room->delete();
        return back()->with('success', 'Кабинет удалён!');
    }

    // --- КАТЕГОРИИ ---
    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ]);

        Category::create($validated);

        return back()->with('success', 'Категория добавлена!');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
        ]);

        $category->update($validated);

        return back()->with('success', 'Категория обновлена!');
    }

    public function destroyCategory(Category $category)
    {
        if (Ticket::where('category_id', $category->id)->exists()) {
            return back()->withErrors(['Нельзя удалить категорию, в которой уже есть заявки.']);
        }

        $category->delete();
        return back()->with('success', 'Категория удалена!');
    }
}
