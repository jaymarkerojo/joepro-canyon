<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Use the real JoePro operator when it already exists. This keeps the
        // official packages visible in the account used to manage the business.
        $operator = User::where('email', 'operator@canyonadventures.ph')
            ->where('role', 'operator')
            ->first()
            ?? User::where('role', 'operator')->orderBy('id')->first();

        if (! $operator) {
            $operator = User::updateOrCreate(['email' => 'operator@joepro.test'], [
                'role' => 'operator',
                'full_name' => 'JoePro Operator',
                'password_hash' => Hash::make('Password123!'),
                'phone' => '09355314072',
                'status' => 'active',
            ]);
        }

        $tourist = User::updateOrCreate(['email' => 'tourist@joepro.test'], [
            'role' => 'tourist',
            'full_name' => 'Juan Dela Cruz',
            'password_hash' => Hash::make('Password123!'),
            'phone' => '09191234567',
            'status' => 'active',
        ]);

        // Keep historical records, but hide packages that are not official JoePro offers.
        Package::query()->update(['is_available' => false]);

        $packages = [
            [
                'operator_id' => $operator->id,
                'title' => 'Standard Package',
                'package_type' => 'standard',
                'description' => 'Perfect for solo travelers, small groups, and budget-conscious adventurers. Group transportation to the canyoneering starting point is included.',
                'location' => 'Badian, Cebu',
                'price' => 2100,
                'duration_hours' => 5,
                'max_guests' => 15,
                'difficulty' => 'moderate',
                'image' => 'images/packages/joepro-standard.png',
                'inclusions' => [
                    'Eco entrance fee',
                    'Transport to the canyoneering starting point',
                    'Life vest',
                    'Helmet',
                    'Water shoes',
                    'Candy bar and bottled water',
                    'Lunch with fruits and drinks',
                ],
                'itinerary' => [
                    'Arrive in Badian',
                    'Travel to the canyoneering starting point',
                    'Begin the canyoneering adventure',
                    'Explore Kawasan Falls',
                    'Lunch break',
                ],
                'important_notes' => 'Advance booking of at least 2 days is recommended. Safety equipment is sanitized and regularly inspected. Contact JoePro for special rates for groups of 15 or more.',
                'is_available' => true,
            ],
            [
                'operator_id' => $operator->id,
                'title' => 'Private Package',
                'package_type' => 'private',
                'description' => 'The complete JoePro experience with dedicated guidance and private transportation from Cebu City. Transportation is added to the ₱2,100 per-person adventure price.',
                'location' => 'Badian, Cebu',
                'price' => 2100,
                'duration_hours' => 8,
                'max_guests' => 30,
                'difficulty' => 'moderate',
                'image' => 'images/packages/joepro-private.png',
                'inclusions' => [
                    'Eco entrance fee',
                    'Transport to the canyoneering starting point',
                    'Life vest',
                    'Helmet',
                    'Water shoes',
                    'Candy bar and bottled water',
                    'Lunch with fruits and drinks',
                    'Private transportation',
                    'Dedicated tour guide',
                ],
                'transport_options' => [
                    ['vehicle' => 'SUV', 'capacity' => '6–7 passengers', 'roundtrip' => 6500, 'dropoff' => 5500],
                    ['vehicle' => 'Sedan', 'capacity' => '2–4 passengers', 'roundtrip' => 4500, 'dropoff' => 3500],
                    ['vehicle' => 'Van', 'capacity' => '10+ passengers', 'roundtrip' => 8500, 'dropoff' => 5000],
                ],
                'itinerary' => [
                    'Pick-up from Cebu City',
                    'Travel to Badian',
                    'Begin the canyoneering adventure',
                    'Explore Kawasan Falls',
                    'Lunch break',
                    'Optional return trip to Cebu City',
                ],
                'important_notes' => 'Roundtrip includes Cebu City pick-up and return. Drop-off is one-way to Badian. Transportation fees are added to the ₱2,100 per-person adventure price. JoePro also lists a ₱500-per-person van drop-off option; confirm this arrangement directly before approval.',
                'is_available' => true,
            ],
            [
                'operator_id' => $operator->id,
                'title' => 'Barkada / Family Room',
                'package_type' => 'hotel',
                'description' => 'A shared room with double-deck beds for barkadas and families visiting JoePro Canyoneering.',
                'location' => 'Badian, Cebu',
                'price' => 500,
                'duration_hours' => 24,
                'max_guests' => 8,
                'difficulty' => 'easy',
                'inclusions' => ['Double-deck beds', 'One-night stay', 'Basic room amenities'],
                'important_notes' => 'Rate is ₱500 per person. Maximum of 8 guests.',
                'is_available' => true,
            ],
            [
                'operator_id' => $operator->id,
                'title' => '1BR Private Room',
                'package_type' => 'hotel',
                'description' => 'A private one-bedroom stay, ideal for couples, small families, or a quiet workcation.',
                'location' => 'Badian, Cebu',
                'price' => 2700,
                'duration_hours' => 24,
                'max_guests' => 4,
                'difficulty' => 'easy',
                'inclusions' => ['1 queen bed', 'One-night stay', 'Basic room amenities'],
                'important_notes' => 'Good for 2 guests and can accommodate up to 4 guests. Rate is ₱2,700 per night.',
                'is_available' => true,
            ],
            [
                'operator_id' => $operator->id,
                'title' => 'Private 2BR Room',
                'package_type' => 'hotel',
                'description' => 'A private two-bedroom room designed for families and barkadas staying near JoePro Canyoneering.',
                'location' => 'Badian, Cebu',
                'price' => 4000,
                'duration_hours' => 24,
                'max_guests' => 6,
                'difficulty' => 'easy',
                'inclusions' => ['2 queen beds', 'One-night stay', 'Basic room amenities'],
                'important_notes' => 'Good for 4 guests and can accommodate up to 6 guests. Rate is ₱4,000 per night.',
                'is_available' => true,
            ],
        ];

        foreach ($packages as $data) {
            // Match by official title so packages are transferred instead of
            // duplicated if a different demo operator owned them previously.
            $package = Package::updateOrCreate(['title' => $data['title']], $data);

            foreach ([3, 4, 5, 6, 7] as $offset) {
                $package->availability()->updateOrCreate(
                    ['available_date' => today()->addDays($offset)],
                    ['slots_total' => $package->max_guests],
                );
            }
        }
    }
}
