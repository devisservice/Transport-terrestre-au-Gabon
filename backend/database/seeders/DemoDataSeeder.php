<?php

namespace Database\Seeders;

use App\Enums\DepartureStatus;
use App\Enums\UserRole;
use App\Enums\VehicleClass;
use App\Enums\VehicleStatus;
use App\Models\Agency;
use App\Models\City;
use App\Models\Company;
use App\Models\Departure;
use App\Models\TransportLine;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration (environnement local uniquement) : une entreprise fictive,
 * des villes du Gabon, quatre lignes et des départs sur les 7 prochains jours.
 * Distances, durées et prix sont indicatifs.
 *
 * Comptes créés (mot de passe : variable SEED_DEMO_PASSWORD, « password » par défaut) :
 *  - superadmin@demo.test    administrateur plateforme
 *  - admin@demo.test         administrateur transporteur
 *  - superviseur@demo.test   superviseur
 *  - agent@demo.test         agent de l'agence de Libreville
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('SEED_DEMO_PASSWORD', 'password');

        $cities = collect([
            ['Libreville', 'Estuaire'], ['Lambaréné', 'Moyen-Ogooué'], ['Mouila', 'Ngounié'], ['Ndendé', 'Ngounié'],
            ['Tchibanga', 'Nyanga'], ['Oyem', 'Woleu-Ntem'], ['Bitam', 'Woleu-Ntem'], ['Makokou', 'Ogooué-Ivindo'],
            ['Koulamoutou', 'Ogooué-Lolo'], ['Franceville', 'Haut-Ogooué'], ['Moanda', 'Haut-Ogooué'], ['Ndjolé', 'Moyen-Ogooué'],
        ])->mapWithKeys(fn (array $city): array => [$city[0] => City::firstOrCreate(['name' => $city[0]], ['province' => $city[1]])]);

        $company = Company::firstOrCreate(['slug' => 'transport-demo'], [
            'name' => 'Transport Démo',
            'legal_name' => 'Transport Démo SARL',
            'tax_id' => 'NIF-DEMO-000',
            'rccm' => 'RCCM-DEMO-000',
            'phone' => '+241 01 00 00 00',
            'email' => 'contact@demo.test',
        ]);

        $libreville = Agency::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Agence Libreville'],
            ['city_id' => $cities['Libreville']->id, 'address' => 'Gare routière, Libreville'],
        );

        Agency::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Agence Lambaréné'],
            ['city_id' => $cities['Lambaréné']->id, 'address' => 'Centre-ville, Lambaréné'],
        );

        $this->createUser('superadmin@demo.test', 'Administrateur Plateforme', $password, null, null, UserRole::SuperAdmin);
        $this->createUser('admin@demo.test', 'Admin Transport Démo', $password, $company, null, UserRole::CompanyAdmin);
        $this->createUser('superviseur@demo.test', 'Superviseur Démo', $password, $company, null, UserRole::Supervisor);
        $this->createUser('agent@demo.test', 'Agent Libreville', $password, $company, $libreville, UserRole::AgencyAgent);

        $vehicles = collect([
            ['G-1234-AB', 'Yutong', 'ZK6122', 50, VehicleClass::Standard],
            ['G-5678-CD', 'Toyota', 'Coaster', 30, VehicleClass::Standard],
            ['G-9012-EF', 'Higer', 'KLQ6129', 45, VehicleClass::Vip],
        ])->map(fn (array $vehicle): Vehicle => Vehicle::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $company->id, 'registration_number' => $vehicle[0]],
            ['brand' => $vehicle[1], 'model' => $vehicle[2], 'seat_count' => $vehicle[3], 'vehicle_class' => $vehicle[4], 'status' => VehicleStatus::Active],
        ));

        $lines = collect([
            ['Libreville', 'Lambaréné', 240, 240, 10000],
            ['Libreville', 'Mouila', 430, 420, 15000],
            ['Libreville', 'Oyem', 410, 420, 15000],
            ['Libreville', 'Franceville', 780, 720, 25000],
        ])->map(fn (array $line): TransportLine => TransportLine::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $company->id, 'origin_city_id' => $cities[$line[0]]->id, 'destination_city_id' => $cities[$line[1]]->id],
            ['distance_km' => $line[2], 'estimated_duration_minutes' => $line[3], 'base_price' => $line[4], 'vip_price' => (int) ($line[4] * 1.5)],
        ));

        foreach ($lines as $lineIndex => $line) {
            for ($day = 0; $day < 7; $day++) {
                foreach ([6, 13] as $slotIndex => $hour) {
                    $vehicle = $vehicles[($lineIndex + $slotIndex) % $vehicles->count()];

                    Departure::withoutGlobalScopes()->firstOrCreate(
                        ['transport_line_id' => $line->id, 'departs_at' => now()->addDays($day + 1)->setTime($hour, 0)],
                        [
                            'company_id' => $company->id,
                            'vehicle_id' => $vehicle->id,
                            'departure_agency_id' => $libreville->id,
                            'price' => $line->priceFor($vehicle->vehicle_class),
                            'seat_count' => $vehicle->seat_count,
                            'status' => DepartureStatus::Scheduled,
                        ],
                    );
                }
            }
        }
    }

    private function createUser(string $email, string $name, string $password, ?Company $company, ?Agency $agency, UserRole $role): void
    {
        $user = User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => $password,
            'company_id' => $company?->id,
            'agency_id' => $agency?->id,
            'email_verified_at' => now(),
        ]);

        $user->syncRoles([$role->value]);
    }
}
