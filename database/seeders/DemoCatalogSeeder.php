<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\AirDeparture;
use App\Models\AirRoute;
use App\Models\BusinessCategory;
use App\Models\CompanyReview;
use App\Models\DepartureSeries;
use App\Models\DestinationCity;
use App\Models\DestinationListing;
use App\Models\DestinationListingOffer;
use App\Models\MasterRoute;
use App\Models\Organization;
use App\Models\OrganizationModality;
use App\Models\Payment;
use App\Models\Port;
use App\Models\Reservation;
use App\Models\ReservationSeat;
use App\Models\Role;
use App\Models\RouteDeparture;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Ticket;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselSeat;
use App\Support\CompanyPermissions;
use App\Support\DepartureSchedule;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Datos de demostración para el entorno de prueba (Railway).
 *
 * Todo lleva nombres inventados con la palabra «Demo» y correos @navegaya-demo.test.
 * Solo corre con NAVEGAYA_DEMO_DATA=on y DEMO_ACCOUNTS_PASSWORD definida (8+ caracteres):
 * así nunca se ejecuta por accidente en el servidor real. Se puede correr varias veces.
 */
class DemoCatalogSeeder extends Seeder
{
    public const EMAIL_DOMAIN = 'navegaya-demo.test';

    private string $password;

    public function run(): void
    {
        if (env('NAVEGAYA_DEMO_DATA') !== 'on') {
            throw new RuntimeException('DemoCatalogSeeder solo corre con NAVEGAYA_DEMO_DATA=on (entorno de prueba).');
        }
        $password = (string) env('DEMO_ACCOUNTS_PASSWORD', '');
        if (mb_strlen($password) < 8) {
            throw new RuntimeException('Falta DEMO_ACCOUNTS_PASSWORD (mínimo 8 caracteres) para las cuentas demo.');
        }
        $this->password = $password;

        $ports = $this->ports();
        $cities = $this->cities();

        $amazonas = $this->company('20000000011', 'Amazonas Demo Fluvial S.A.C.', 'Amazonas Demo Fluvial', 'fluvial', 'Iquitos', 'Rápidos de pasajeros entre Iquitos, Nauta, Requena y Caballococha. Empresa de demostración.');
        $maranon = $this->company('20000000022', 'Marañón Demo Rápido E.I.R.L.', 'Marañón Demo Rápido', 'fluvial', 'Yurimaguas', 'Lanchas y rápidos por el Huallaga y el Marañón. Empresa de demostración.');
        $selva = $this->company('20000000033', 'Selva Demo Air S.A.C.', 'Selva Demo Air', 'aereo', 'Iquitos', 'Vuelos cortos en avioneta entre Iquitos y Contamana. Empresa de demostración.');

        $delfin1 = $this->vessel($amazonas, $ports['Iquitos'], 'Delfín Demo I', 'DEMO-AMZ-01', 6);
        $delfin2 = $this->vessel($amazonas, $ports['Iquitos'], 'Delfín Demo II', 'DEMO-AMZ-02', 6);
        $huallaga = $this->vessel($maranon, $ports['Yurimaguas'], 'Huallaga Demo', 'DEMO-MAR-01', 8);

        $iqtNau = $this->route($amazonas, $ports['Iquitos'], $ports['Nauta'], 'DEMO-IQT-NAU', 150);
        $nauIqt = $this->route($amazonas, $ports['Nauta'], $ports['Iquitos'], 'DEMO-NAU-IQT', 150);
        $iqtReq = $this->route($amazonas, $ports['Iquitos'], $ports['Requena'], 'DEMO-IQT-REQ', 600);
        $iqtCab = $this->route($amazonas, $ports['Iquitos'], $ports['Caballococha'], 'DEMO-IQT-CAB', 660);
        $yurIqt = $this->route($maranon, $ports['Yurimaguas'], $ports['Iquitos'], 'DEMO-YUR-IQT', 1440);
        $yurNau = $this->route($maranon, $ports['Yurimaguas'], $ports['Nauta'], 'DEMO-YUR-NAU', 1080);

        $this->series($amazonas, $iqtNau, $delfin1, [1, 2, 3, 4, 5, 6], '07:00', 60);
        $this->series($amazonas, $nauIqt, $delfin1, [1, 2, 3, 4, 5, 6], '15:00', 60);
        $this->series($amazonas, $iqtReq, $delfin2, [1, 3, 5], '05:30', 110);
        $this->series($amazonas, $iqtCab, $delfin2, [2, 4, 6], '05:00', 180);
        $this->series($maranon, $yurIqt, $huallaga, [2, 5], '12:00', 140);
        $this->series($maranon, $yurNau, $huallaga, [7], '10:00', 120);

        $caravan = $this->aircraft($selva);
        $this->airRoute($selva, $caravan, 'Iquitos', 'Contamana', 'DEMO-AIR-IQT-CTM', 75, 290, [1, 3, 5], '09:00');
        $this->airRoute($selva, $caravan, 'Contamana', 'Iquitos', 'DEMO-AIR-CTM-IQT', 75, 290, [1, 3, 5], '12:30');

        $this->staff($amazonas, 'admin', 'Rosa Demo (Administradora)', CompanyPermissions::ADMIN);
        $this->staff($amazonas, 'operador', 'Mario Demo (Operador)', CompanyPermissions::OPERATOR);
        $this->staff($amazonas, 'vendedor', 'Lucía Demo (Vendedora)', CompanyPermissions::SELLER);
        $this->staff($amazonas, 'finanzas', 'Jorge Demo (Finanzas)', CompanyPermissions::FINANCE);
        $this->staff($maranon, 'admin.maranon', 'Pedro Demo (Administrador)', CompanyPermissions::ADMIN);
        $this->staff($selva, 'admin.selva', 'Carla Demo (Administradora)', CompanyPermissions::ADMIN);

        $traveler1 = $this->traveler('viajero1', 'Ana Demo Viajera');
        $traveler2 = $this->traveler('viajero2', 'Luis Demo Viajero');
        $this->tripHistory($amazonas, $iqtNau, $delfin1, $traveler1, $traveler2);

        $owner = $this->listings($cities);

        $this->command?->info('Datos demo listos. Cuentas: *@'.self::EMAIL_DOMAIN.' con la contraseña de DEMO_ACCOUNTS_PASSWORD. Negocio: '.$owner->email.'.');
    }

    /**
     * @return array<string, Port>
     */
    private function ports(): array
    {
        $data = [
            'Iquitos' => ['Terminal Fluvial de Iquitos', 'Amazonas'],
            'Nauta' => ['Puerto de Nauta', 'Marañón'],
            'Requena' => ['Muelle Principal de Requena', 'Ucayali'],
            'Caballococha' => ['Puerto de Caballococha', 'Amazonas'],
            'Yurimaguas' => ['Puerto de Yurimaguas', 'Huallaga'],
        ];
        $ports = [];
        foreach ($data as $city => [$name, $river]) {
            $ports[$city] = Port::query()->where('city', $city)->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('modality')->orWhere('modality', 'fluvial'))
                ->orderBy('id')->first()
                ?? Port::query()->create(['name' => $name, 'city' => $city, 'region' => 'Loreto', 'river' => $river, 'modality' => 'fluvial', 'is_active' => true]);
        }

        return $ports;
    }

    /**
     * @return array<string, DestinationCity>
     */
    private function cities(): array
    {
        $cities = [];
        foreach ([
            'Iquitos' => ['Amazonas', 'La ciudad más grande de la Amazonía peruana, a orillas del Amazonas. Punto de partida de casi todos los viajes por río.'],
            'Nauta' => ['Marañón', 'Donde el Marañón y el Ucayali forman el Amazonas. Puerta de entrada a la Reserva Pacaya Samiria.'],
            'Requena' => ['Ucayali', 'Ciudad tranquila a orillas del Ucayali, con lagunas y comunidades ribereñas cerca.'],
            'Yurimaguas' => ['Huallaga', 'La «perla del Huallaga»: aquí empiezan las lanchas hacia Iquitos.'],
            'Contamana' => ['Ucayali', 'Ciudad del Ucayali conocida por sus aguas termales y bosques.'],
        ] as $name => [$river, $summary]) {
            $city = DestinationCity::query()->firstOrCreate(
                ['name' => $name],
                ['department' => 'Loreto', 'river' => $river, 'summary' => $summary, 'is_active' => true, 'show_in_discover' => true, 'sort_order' => 50]
            );
            if (blank($city->summary)) {
                $city->update(['summary' => $summary]);
            }
            $cities[$name] = $city;
        }

        return $cities;
    }

    private function company(string $ruc, string $legalName, string $commercialName, string $modality, string $baseCity, string $description): Organization
    {
        $slug = str($commercialName)->slug('.')->toString();
        $organization = Organization::query()->updateOrCreate(['ruc' => $ruc], [
            'type' => 'transport_company',
            'modality' => $modality,
            'base_city' => $baseCity,
            'legal_name' => $legalName,
            'commercial_name' => $commercialName,
            'contact_name' => 'Contacto Demo',
            'email' => 'contacto.'.$slug.'@'.self::EMAIL_DOMAIN,
            'phone' => '999000'.substr($ruc, -3),
            'address' => $baseCity.', Loreto',
            'public_description' => $description,
            'status' => 'active',
            'verified_at' => now(),
            'contact_verified_at' => now(),
        ]);
        OrganizationModality::query()->updateOrCreate(
            ['organization_id' => $organization->id, 'code' => $modality],
            ['status' => 'approved', 'reviewed_at' => now()]
        );

        return $organization;
    }

    private function vessel(Organization $organization, Port $base, string $name, string $registration, int $rows): Vessel
    {
        $vessel = Vessel::query()->updateOrCreate(['registration_number' => $registration], [
            'organization_id' => $organization->id,
            'base_port_id' => $base->id,
            'name' => $name,
            'vessel_type' => 'Rápido',
            'seat_capacity' => $rows * 4,
            'crew_capacity' => 3,
            'life_vest_count' => $rows * 4 + 3,
            'insurance_policy' => 'POL-'.$registration,
            'insurance_expires_at' => now()->addYear()->toDateString(),
            'inspection_expires_at' => now()->addYear()->toDateString(),
            'status' => 'ready',
            'reviewed_at' => now(),
            'description' => 'Embarcación de demostración.',
        ]);
        foreach (range(1, $rows) as $row) {
            foreach (['A' => 1, 'B' => 2, 'C' => 4, 'D' => 5] as $letter => $column) {
                VesselSeat::query()->firstOrCreate(
                    ['vessel_id' => $vessel->id, 'code' => $row.$letter],
                    ['deck' => 'principal', 'seat_class' => 'standard', 'space_type' => 'seat', 'row_position' => $row, 'column_position' => $column, 'is_available' => true]
                );
            }
        }

        return $vessel;
    }

    private function route(Organization $organization, Port $origin, Port $destination, string $code, int $minutes): TransportRoute
    {
        $masterRouteId = MasterRoute::query()->where('modality', 'fluvial')
            ->where('origin_port_id', $origin->id)->where('destination_port_id', $destination->id)->value('id');

        return TransportRoute::query()->updateOrCreate(['code' => $code], [
            'organization_id' => $organization->id,
            'master_route_id' => $masterRouteId,
            'origin_port_id' => $origin->id,
            'destination_port_id' => $destination->id,
            'estimated_duration_minutes' => $minutes,
            'status' => 'active',
            'description' => 'Ruta de demostración.',
        ]);
    }

    /**
     * @param  list<int>  $weekdays  1 = lunes … 7 = domingo
     */
    private function series(Organization $organization, TransportRoute $route, Vessel $vessel, array $weekdays, string $time, float $fare): void
    {
        $startsOn = now(DepartureSchedule::ZONE)->toDateString();
        $endsOn = now(DepartureSchedule::ZONE)->addDays(30)->toDateString();
        $series = DepartureSeries::query()->updateOrCreate(
            ['organization_id' => $organization->id, 'transport_route_id' => $route->id, 'departure_time' => $time],
            ['vessel_id' => $vessel->id, 'weekdays' => $weekdays, 'starts_on' => $startsOn, 'ends_on' => $endsOn, 'boarding_offset_minutes' => 45, 'fare' => $fare, 'cargo_enabled' => false, 'status' => 'active', 'notes' => 'Serie de demostración.']
        );
        foreach (DepartureSchedule::dates($startsOn, $endsOn, $weekdays, $time) as $moment) {
            if ($moment->isPast()) {
                continue;
            }
            RouteDeparture::query()->firstOrCreate(
                ['transport_route_id' => $route->id, 'departure_at' => $moment],
                [
                    'departure_series_id' => $series->id,
                    'vessel_id' => $vessel->id,
                    'boarding_starts_at' => $moment->copy()->subMinutes(45),
                    'estimated_arrival_at' => $moment->copy()->addMinutes($route->estimated_duration_minutes),
                    'fare' => $fare,
                    'cargo_enabled' => false,
                    'status' => 'scheduled',
                    'is_published' => true,
                    'notes' => 'Salida de demostración. Presentarse 45 minutos antes.',
                ]
            );
        }
    }

    private function aircraft(Organization $organization): Aircraft
    {
        $aircraft = Aircraft::query()->updateOrCreate(['registration_number' => 'OB-DEMO-1'], [
            'organization_id' => $organization->id,
            'name' => 'Caravan Demo',
            'model' => 'Cessna 208B',
            'seat_capacity' => 9,
            'status' => 'ready',
            'reviewed_at' => now(),
            'description' => 'Avioneta de demostración.',
        ]);
        foreach (range(1, 3) as $row) {
            foreach (['A' => 1, 'B' => 2, 'C' => 3] as $letter => $column) {
                AircraftSeat::query()->firstOrCreate(
                    ['aircraft_id' => $aircraft->id, 'code' => $row.$letter],
                    ['cabin' => 'Económica', 'row_position' => $row, 'column_position' => $column, 'is_available' => true]
                );
            }
        }

        return $aircraft;
    }

    /**
     * @param  list<int>  $weekdays
     */
    private function airRoute(Organization $organization, Aircraft $aircraft, string $origin, string $destination, string $code, int $minutes, float $fare, array $weekdays, string $time): void
    {
        $route = AirRoute::query()->updateOrCreate(['code' => $code], [
            'organization_id' => $organization->id,
            'master_route_id' => MasterRoute::query()->where('modality', 'aereo')->where('origin_city', $origin)->where('destination_city', $destination)->value('id'),
            'origin_city' => $origin,
            'destination_city' => $destination,
            'estimated_duration_minutes' => $minutes,
            'status' => 'active',
            'description' => 'Ruta aérea de demostración.',
        ]);
        $startsOn = now(DepartureSchedule::ZONE)->toDateString();
        $endsOn = now(DepartureSchedule::ZONE)->addDays(30)->toDateString();
        foreach (DepartureSchedule::dates($startsOn, $endsOn, $weekdays, $time) as $moment) {
            if ($moment->isPast()) {
                continue;
            }
            AirDeparture::query()->firstOrCreate(
                ['air_route_id' => $route->id, 'departure_at' => $moment],
                [
                    'aircraft_id' => $aircraft->id,
                    'boarding_starts_at' => $moment->copy()->subMinutes(60),
                    'estimated_arrival_at' => $moment->copy()->addMinutes($minutes),
                    'fare' => $fare,
                    'cargo_enabled' => false,
                    'status' => 'scheduled',
                    'is_published' => true,
                    'notes' => 'Vuelo de demostración. Presentarse 60 minutos antes con documento.',
                ]
            );
        }
    }

    private function account(string $local, string $name): User
    {
        $user = User::query()->firstOrNew(['email' => $local.'@'.self::EMAIL_DOMAIN]);
        $user->fill(['name' => $name, 'password' => $this->password, 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        return $user;
    }

    private function staff(Organization $organization, string $local, string $name, string $roleCode): void
    {
        $user = $this->account($local, $name);
        $role = Role::query()->firstOrCreate(['code' => $roleCode], ['name' => $roleCode]);
        $user->organizations()->syncWithoutDetaching([$organization->id => ['status' => 'active']]);
        if (! $user->roles()->where('roles.id', $role->id)->wherePivot('organization_id', $organization->id)->exists()) {
            $user->roles()->attach($role->id, ['organization_id' => $organization->id]);
        }
    }

    private function traveler(string $local, string $name): User
    {
        $user = $this->account($local, $name);
        $role = Role::query()->firstOrCreate(['code' => 'customer'], ['name' => 'Cliente / pasajero', 'description' => 'Compra pasajes y consulta sus boletos.']);
        if (! $user->roles()->where('roles.id', $role->id)->exists()) {
            $user->roles()->attach($role->id);
        }

        return $user;
    }

    /**
     * Un viaje ya realizado con opiniones publicadas y un viaje próximo pagado.
     */
    private function tripHistory(Organization $company, TransportRoute $route, Vessel $vessel, User $traveler1, User $traveler2): void
    {
        $pastAt = DepartureSchedule::at(now(DepartureSchedule::ZONE)->subDays(6)->toDateString(), '07:00');
        $past = RouteDeparture::query()->firstOrCreate(
            ['transport_route_id' => $route->id, 'departure_at' => $pastAt],
            ['vessel_id' => $vessel->id, 'boarding_starts_at' => $pastAt->copy()->subMinutes(45), 'estimated_arrival_at' => $pastAt->copy()->addMinutes(150), 'fare' => 60, 'cargo_enabled' => false, 'status' => 'completed', 'is_published' => true, 'notes' => 'Salida de demostración ya realizada.']
        );

        $done1 = $this->paidTrip('DEMO-VJ-01', $traveler1, $past, $vessel, '2A', 'boarded');
        $done2 = $this->paidTrip('DEMO-VJ-02', $traveler2, $past, $vessel, '2B', 'boarded');
        foreach ([[$traveler1, $done1, 5, 'Salimos puntuales y la tripulación fue muy amable. El rápido estaba limpio.'], [$traveler2, $done2, 4, 'Buen viaje y precio justo. El embarque en Nauta pudo ser más ordenado.']] as [$user, $reservation, $rating, $comment]) {
            CompanyReview::query()->updateOrCreate(
                ['organization_id' => $company->id, 'user_id' => $user->id, 'reservation_id' => $reservation->id],
                ['rating' => $rating, 'comment' => $comment, 'status' => 'published']
            );
        }

        $next = RouteDeparture::query()->where('transport_route_id', $route->id)->where('status', 'scheduled')
            ->where('departure_at', '>', now()->addDay())->orderBy('departure_at')->first();
        if ($next) {
            $this->paidTrip('DEMO-VJ-03', $traveler1, $next, $vessel, '3A', 'confirmed');
        }
    }

    private function paidTrip(string $code, User $user, RouteDeparture $departure, Vessel $vessel, string $seatCode, string $ticketStatus): Reservation
    {
        $fare = (float) $departure->fare;
        $reservation = Reservation::query()->updateOrCreate(['code' => $code], [
            'user_id' => $user->id,
            'route_departure_id' => $departure->id,
            'contact_name' => $user->name,
            'contact_email' => $user->email,
            'contact_phone' => '999000111',
            'contact_document' => '7000'.substr($code, -4),
            'base_amount' => $fare,
            'discount_amount' => 0,
            'service_fee_amount' => 0,
            'total_amount' => $fare,
            'status' => 'confirmed',
            'sales_channel' => 'web',
            'payment_method' => 'card',
            'expires_at' => null,
            'paid_at' => $departure->departure_at->copy()->subDays(2),
        ]);
        $seat = VesselSeat::query()->where('vessel_id', $vessel->id)->where('code', $seatCode)->firstOrFail();
        $reservationSeat = ReservationSeat::query()->updateOrCreate(
            ['reservation_id' => $reservation->id],
            ['route_departure_id' => $departure->id, 'vessel_seat_id' => $seat->id, 'passenger_name' => $user->name, 'document_type' => 'DNI', 'document_number' => '7000'.substr($code, -4), 'passenger_type' => 'adult']
        );
        Payment::query()->updateOrCreate(['provider_reference' => 'demo-'.strtolower($code)], [
            'reservation_id' => $reservation->id,
            'purpose' => 'ticket',
            'method' => 'card',
            'provider' => 'sandbox',
            'amount' => $fare,
            'currency_code' => 'PEN',
            'commission_amount' => 0,
            'operator_net' => $fare,
            'status' => 'confirmed',
            'paid_at' => $reservation->paid_at,
            'provider_payload' => ['source' => 'demo_catalog'],
        ]);
        $boarded = $ticketStatus === 'boarded';
        Ticket::query()->updateOrCreate(['code' => 'TK-'.$code], [
            'reservation_seat_id' => $reservationSeat->id,
            'boarding_token' => hash('sha256', 'navegaya-demo-'.$code),
            'status' => $ticketStatus,
            'issued_at' => $reservation->paid_at,
            'boarded_at' => $boarded ? $departure->departure_at->copy()->subMinutes(10) : null,
        ]);

        return $reservation;
    }

    /**
     * Seis negocios publicados en la Guía Loreto. Dos tienen cuenta y plan; el resto los publica NavegaYA.
     *
     * @param  array<string, DestinationCity>  $cities
     */
    private function listings(array $cities): User
    {
        $plan = SubscriptionPlan::query()->where('is_active', true)->orderByDesc('monthly_price')->first();
        $owner = $this->account('negocio', 'Marta Demo (Hostal)');

        $businesses = [
            ['Hostal Demo Malecón', 'lodging', 'Iquitos', 'Hostal familiar frente al malecón Tarapacá, a pasos de la plaza de armas. Habitaciones con aire acondicionado y desayuno amazónico.', 'Wifi, desayuno, aire acondicionado, recojo del puerto', 'Calle Malecón Demo 123, Iquitos', 'Desde S/ 90 la noche', 'Recepción 24 horas', ['Habitación doble con desayuno', 'Habitación', 120, 'por noche'], true],
            ['Lodge Demo Río Momón', 'lodging', 'Iquitos', 'Bungalows en la selva a 40 minutos de Iquitos, con caminatas guiadas y avistamiento de delfines.', 'Pensión completa, guía, traslado en bote', 'Río Momón, Iquitos', 'Desde S/ 250 por persona', 'Reservas de 8:00 a 20:00', ['Paquete 2 días y 1 noche', 'Paquete', 480, 'por persona'], false],
            ['Restaurante Demo Sabores del Amazonas', 'gastronomy', 'Iquitos', 'Cocina regional: juane, tacacho con cecina, patarashca y jugos de frutas de la selva.', 'Delivery, mesas al aire libre, menú del día', 'Jr. Próspero Demo 456, Iquitos', 'Platos desde S/ 25', '12:00 a 22:00', ['Menú del día', 'Menú', 18, 'por persona'], true],
            ['Juguería Demo Belén', 'gastronomy', 'Iquitos', 'Jugos de camu camu, aguaje y cocona, preparados al momento cerca del mercado de Belén.', 'Para llevar, desayunos', 'Mercado de Belén, Iquitos', 'Jugos desde S/ 6', '06:00 a 14:00', ['Jugo de camu camu', 'Bebida', 7, 'por vaso'], false],
            ['Tour Demo Pacaya Samiria', 'attraction', 'Nauta', 'Excursión en bote a la Reserva Nacional Pacaya Samiria, con guía local y noche en comunidad ribereña.', 'Guía, alimentación, bote, chalecos', 'Puerto de Nauta', 'Desde S/ 350 por persona', 'Salidas diarias a las 06:00', ['Tour 3 días y 2 noches', 'Paquete', 950, 'por persona'], false],
            ['Tour Demo Isla de los Monos', 'attraction', 'Iquitos', 'Medio día en bote para conocer monos rescatados y la fauna del Amazonas.', 'Bote, guía, entrada', 'Embarcadero de Bellavista Nanay, Iquitos', 'S/ 80 por persona', 'Salidas 09:00 y 14:00', ['Tour medio día', 'Tour', 80, 'por persona'], false],
        ];

        foreach ($businesses as $index => [$name, $type, $city, $description, $services, $address, $priceReference, $hours, [$offerTitle, $offerType, $offerPrice, $offerUnit], $withAccount]) {
            $category = BusinessCategory::query()->where('listing_type', $type)->where('is_active', true)->orderBy('sort_order')->first();
            $organizationId = null;
            if ($withAccount && $plan) {
                $organization = Organization::query()->updateOrCreate(['ruc' => '1000000000'.($index + 1)], [
                    'type' => 'marketplace_business',
                    'legal_name' => $name.' E.I.R.L.',
                    'commercial_name' => $name,
                    'contact_name' => $owner->name,
                    'email' => $owner->email,
                    'phone' => '999111'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                    'whatsapp' => '51999111'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                    'base_city' => $city,
                    'status' => 'active',
                ]);
                Subscription::query()->updateOrCreate(['organization_id' => $organization->id], [
                    'subscription_plan_id' => $plan->id,
                    'status' => 'active',
                    'monthly_price' => $plan->monthly_price,
                    'currency' => $plan->currency,
                    'benefits_snapshot' => $plan->benefits,
                    'starts_on' => today(),
                    'ends_on' => today()->addYear(),
                ]);
                $role = Role::query()->firstOrCreate(['code' => 'marketplace_admin'], ['name' => 'Administrador de negocio turístico']);
                $owner->organizations()->syncWithoutDetaching([$organization->id => ['status' => 'active']]);
                if (! $owner->roles()->where('roles.id', $role->id)->wherePivot('organization_id', $organization->id)->exists()) {
                    $owner->roles()->attach($role->id, ['organization_id' => $organization->id]);
                }
                $organizationId = $organization->id;
            }

            $listing = DestinationListing::query()->updateOrCreate(['name' => $name], [
                'organization_id' => $organizationId,
                'owner_user_id' => $organizationId ? $owner->id : null,
                'destination_city_id' => $cities[$city]->id,
                'business_category_id' => $category?->id,
                'type' => $type,
                'category' => $category?->name,
                'status' => 'published',
                'description' => $description,
                'services' => $services,
                'address' => $address,
                'contact_phone' => '999111'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'price_reference' => $priceReference,
                'opening_hours' => $hours,
                'is_featured' => $index < 2,
                'sort_order' => 10 + $index,
                'is_active' => true,
            ]);
            DestinationListingOffer::query()->updateOrCreate(
                ['destination_listing_id' => $listing->id, 'title' => $offerTitle],
                ['offer_type' => $offerType, 'description' => 'Oferta de demostración.', 'price' => $offerPrice, 'price_unit' => $offerUnit, 'is_active' => true, 'sort_order' => 1]
            );
        }

        return $owner;
    }
}
