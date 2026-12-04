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
        /** @var array<int, array{name: string, email: string, phone: ?string}> $customers */
        $customers = [
            ['name' => 'Ahmed Hassan',       'email' => 'ahmed.hassan@gmail.com',       'phone' => '+20 100 111 2222'],
            ['name' => 'Sara Mahmoud',       'email' => 'sara.mahmoud@yahoo.com',       'phone' => '+20 101 333 4444'],
            ['name' => 'Omar Khaled',        'email' => 'omar.khaled@outlook.com',      'phone' => '+20 102 555 6666'],
            ['name' => 'Nour Ali',           'email' => 'nour.ali@gmail.com',           'phone' => null],
            ['name' => 'Youssef Ibrahim',    'email' => 'youssef.ibrahim@gmail.com',    'phone' => '+20 109 482 1173'],
            ['name' => 'Mariam Adel',        'email' => 'mariam.adel@hotmail.com',      'phone' => '+20 111 230 8854'],
            ['name' => 'Karim Mostafa',      'email' => 'karim.mostafa@gmail.com',      'phone' => '+20 112 674 3390'],
            ['name' => 'Laila Samir',        'email' => 'laila.samir@outlook.com',      'phone' => '+20 114 908 2217'],
            ['name' => 'Mohamed Tarek',      'email' => 'm.tarek@gmail.com',            'phone' => '+20 120 341 7765'],
            ['name' => 'Hana Fathy',         'email' => 'hana.fathy@yahoo.com',         'phone' => '+20 122 590 4431'],
            ['name' => 'Mahmoud Saeed',      'email' => 'mahmoud.saeed@gmail.com',      'phone' => '+20 127 803 1192'],
            ['name' => 'Salma Nabil',        'email' => 'salma.nabil@gmail.com',        'phone' => '+20 128 416 7709'],
            ['name' => 'Amr Ezzat',          'email' => 'amr.ezzat@outlook.com',        'phone' => null],
            ['name' => 'Dina Raafat',        'email' => 'dina.raafat@gmail.com',        'phone' => '+20 100 772 9014'],
            ['name' => 'Hassan El-Sayed',    'email' => 'hassan.elsayed@yahoo.com',     'phone' => '+20 101 265 3348'],
            ['name' => 'Yasmin Farouk',      'email' => 'yasmin.farouk@gmail.com',      'phone' => '+20 106 938 5521'],
            ['name' => 'Khaled Abdelrahman', 'email' => 'khaled.abdelrahman@gmail.com', 'phone' => '+20 109 117 6083'],
            ['name' => 'Rana Hamdy',         'email' => 'rana.hamdy@hotmail.com',       'phone' => '+20 111 854 2276'],
            ['name' => 'Tamer Gamal',        'email' => 'tamer.gamal@gmail.com',        'phone' => '+20 112 309 6647'],
            ['name' => 'Aya Hesham',         'email' => 'aya.hesham@outlook.com',       'phone' => '+20 115 462 1938'],
            ['name' => 'Mostafa Reda',       'email' => 'mostafa.reda@gmail.com',       'phone' => null],
            ['name' => 'Farida Sherif',      'email' => 'farida.sherif@gmail.com',      'phone' => '+20 122 718 0354'],
            ['name' => 'Ali Mansour',        'email' => 'ali.mansour@yahoo.com',        'phone' => '+20 127 046 8812'],
            ['name' => 'Habiba Wael',        'email' => 'habiba.wael@gmail.com',        'phone' => '+20 128 593 2260'],
            ['name' => 'Ibrahim Soliman',    'email' => 'ibrahim.soliman@outlook.com',  'phone' => '+20 100 681 4479'],
            ['name' => 'Malak Ashraf',       'email' => 'malak.ashraf@gmail.com',       'phone' => '+20 101 927 3305'],
            ['name' => 'Hossam Zaki',        'email' => 'hossam.zaki@gmail.com',        'phone' => '+20 106 214 7786'],
            ['name' => 'Rania Fouad',        'email' => 'rania.fouad@hotmail.com',      'phone' => '+20 109 356 0921'],
            ['name' => 'Sherif Lotfy',       'email' => 'sherif.lotfy@gmail.com',       'phone' => '+20 114 740 6658'],
            ['name' => 'Nada Osama',         'email' => 'nada.osama@yahoo.com',         'phone' => '+20 120 883 1547'],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}
