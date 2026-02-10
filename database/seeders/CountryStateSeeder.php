<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Country;
use App\Models\State;

class CountryStateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Define India and its States
        $indiaData = [
            'name' => 'India',
            'code' => 'IN',
            'states' => [
                'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
                'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand',
                'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur',
                'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab',
                'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura',
                'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
                // Union Territories
                'Andaman and Nicobar Islands', 'Chandigarh',
                'Dadra and Nagar Haveli and Daman and Diu', 'Delhi',
                'Jammu and Kashmir', 'Ladakh', 'Lakshadweep', 'Puducherry'
            ]
        ];

        // 2. Insert India
        $country = Country::firstOrCreate(
            ['name' => $indiaData['name']],
            ['code' => $indiaData['code']]
        );

        // 3. Insert States for India
        foreach ($indiaData['states'] as $stateName) {
            State::firstOrCreate([
                'country_id' => $country->id,
                'name' => $stateName
            ]);
        }

        // --- OPTIONAL: Add other countries (Skeleton for future) ---
        
        $otherCountries = [
            ['name' => 'United States', 'code' => 'US', 'states' => ['California', 'Texas', 'New York']],
            ['name' => 'United Kingdom', 'code' => 'UK', 'states' => ['England', 'Scotland', 'Wales']],
            ['name' => 'Canada', 'code' => 'CA', 'states' => ['Ontario', 'Quebec', 'British Columbia']],
        ];

        foreach ($otherCountries as $data) {
            $c = Country::firstOrCreate(
                ['name' => $data['name']],
                ['code' => $data['code']]
            );

            foreach ($data['states'] as $stateName) {
                State::firstOrCreate([
                    'country_id' => $c->id,
                    'name' => $stateName
                ]);
            }
        }
        
        $this->command->info('Countries and States seeded successfully!');
    }
}