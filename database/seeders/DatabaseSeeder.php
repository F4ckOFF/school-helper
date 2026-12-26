<?php
namespace Database\Seeders;
use App\Models\Category;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Администратор',
            'email' => 'admin@school.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
        User::create([
            'name' => 'Иван Завхоз',
            'email' => 'executor@school.test',
            'password' => Hash::make('password'),
            'role' => 'executor',
        ]);
        User::create([
            'name' => 'Марья Ивановна',
            'email' => 'teacher@school.test',
            'password' => Hash::make('password'),
            'role' => 'employee',
        ]);
        Room::insert([
            ['number' => '101', 'name' => 'Кабинет математики'],
            ['number' => '102', 'name' => 'Кабинет информатики'],
            ['number' => '205', 'name' => 'Актовый зал'],
        ]);
        Category::insert([
            ['name' => 'Компьютеры и техника'],
            ['name' => 'Интернет и Wi-Fi'],
            ['name' => 'Электрика'],
            ['name' => 'Мебель и сантехника'],
        ]);
    }
}
