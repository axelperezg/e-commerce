<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Miguel Bonifaz',
            'email' => 'miguelbonifaz126@gmail.com',
            'password' => Hash::make('password'),
        ]);

        Company::factory()->create([
            'name' => 'Joyeria el Sol',
            'credentials' => [
                'access_token' => 'EAAPw6MYoyZA0BQuEiSyPF6BdenCNlHZCZCjCESKD7qvO0ppt6MlhG3SQ0HS9NYP4ioED5T6zj24hd8lODnK9d50ZCRFlPtga1flzaYD74V6sKIGRNdJZAZAblGaqwkcrdfIZAmoqbPkGiFu7iYf3hzaZCWHNtVjaZAgvE2q5hfZCSJVe6cv9QjY7sp3zn4E1ODsgZDZD',
                'catalog_id' => '1952187525577855',
                'phone_number_id' => '658152867390804',
                'waba_id' => '1180659210497397',
            ],
        ]);
    }
}
