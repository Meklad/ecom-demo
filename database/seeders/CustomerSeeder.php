<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customers = [
            ['name' => 'Ahmed Hassan', 'email' => 'ahmed@example.com', 'phone' => '+20 100 111 2222'],
            ['name' => 'Sara Mahmoud', 'email' => 'sara@example.com', 'phone' => '+20 100 333 4444'],
            ['name' => 'Omar Khaled',  'email' => 'omar@example.com', 'phone' => '+20 100 555 6666'],
            ['name' => 'Nour Ali',     'email' => 'nour@example.com', 'phone' => null],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}
