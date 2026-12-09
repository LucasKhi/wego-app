<?php

namespace Database\Seeders;

use App\Actions\CreateRideRequestAction;
use App\Actions\RespondRideRequestAction;
use App\Enums\RoutineType;
use App\Enums\UserGender;
use App\Enums\UserRole;
use App\Models\Routine;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PrivacyMaskService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $privacy = app(PrivacyMaskService::class);
        $createRequest = app(CreateRideRequestAction::class);
        $respondRequest = app(RespondRideRequestAction::class);

        $password = Hash::make('WeGo@2026!');

        // 0. Administrador da plataforma WeGo
        User::query()->updateOrCreate(
            ['email' => 'admin@wego.test'],
            [
                'name' => 'Administrador WeGo',
                'password' => Hash::make('Admin@WeGo2026!'),
                'email_verified_at' => now(),
                'phone' => '(27) 99900-0001',
                'birth_date' => '1990-01-15',
                'gender' => UserGender::PREFER_NOT_TO_SAY,
                'role' => UserRole::ADMIN,
                'organization_name' => 'WeGo Mobilidade — Administração',
                'is_verified' => true,
                'rating_avg' => 5.00,
                'trips_count' => 0,
            ]
        );

        // 1. Corredor Jardim Camburi -> UFES Goiabeiras (Horário de pico 07:15)
        $lucas = User::query()->updateOrCreate(
            ['email' => 'lucas@wego.test'],
            [
                'name' => 'Lucas Andrade',
                'password' => $password,
                'email_verified_at' => now(),
                'phone' => '(27) 99811-2201',
                'birth_date' => '1998-04-12',
                'gender' => UserGender::MALE,
                'role' => UserRole::USER,
                'organization_name' => 'UFES — Engenharia de Computação',
                'is_verified' => true,
                'rating_avg' => 4.95,
                'trips_count' => 42,
            ]
        );

        $hb20 = Vehicle::query()->updateOrCreate(
            ['plate' => 'RQA-4E21'],
            [
                'user_id' => $lucas->id,
                'model' => 'Hyundai HB20 Comfort',
                'color' => 'Prata',
                'default_seats' => 3,
            ]
        );

        $lucasOriginMasked = $privacy->maskCoordinates(-20.2569, -40.2683, "seed:user:{$lucas->id}");
        $lucasRoutine = Routine::query()->updateOrCreate(
            ['user_id' => $lucas->id, 'title' => 'Jardim Camburi → UFES Goiabeiras (Manhã)'],
            [
                'vehicle_id' => $hb20->id,
                'role_in_routine' => RoutineType::DRIVER,
                'origin_label' => 'Rua Carlos Martins, 420, Jardim Camburi, Vitória',
                'origin_lat' => -20.2569,
                'origin_lng' => -40.2683,
                'origin_public_lat' => $lucasOriginMasked['lat'],
                'origin_public_lng' => $lucasOriginMasked['lng'],
                'destination_label' => 'UFES — Campus Goiabeiras, Vitória',
                'destination_lat' => -20.2764,
                'destination_lng' => -40.3042,
                'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
                'departure_time' => '07:15:00',
                'time_tolerance_minutes' => 0,
                'detour_radius_km' => 3.0,
                'seats' => 3,
                'is_active' => true,
            ]
        );

        $mariana = User::query()->updateOrCreate(
            ['email' => 'mariana@wego.test'],
            [
                'name' => 'Mariana Souza',
                'password' => $password,
                'email_verified_at' => now(),
                'phone' => '(27) 99722-3302',
                'birth_date' => '1999-08-24',
                'gender' => UserGender::FEMALE,
                'role' => UserRole::USER,
                'organization_name' => 'UFES — Arquitetura e Urbanismo',
                'is_verified' => true,
                'rating_avg' => 4.90,
                'trips_count' => 19,
            ]
        );

        $marianaOriginMasked = $privacy->maskCoordinates(-20.2602, -40.2641, "seed:user:{$mariana->id}");
        $marianaRoutine = Routine::query()->updateOrCreate(
            ['user_id' => $mariana->id, 'title' => 'Jardim Camburi → UFES (Aula 07:30)'],
            [
                'role_in_routine' => RoutineType::PASSENGER,
                'origin_label' => 'Av. Dante Michelini, 2100, Jardim Camburi, Vitória',
                'origin_lat' => -20.2602,
                'origin_lng' => -40.2641,
                'origin_public_lat' => $marianaOriginMasked['lat'],
                'origin_public_lng' => $marianaOriginMasked['lng'],
                'destination_label' => 'UFES — Campus Goiabeiras, Vitória',
                'destination_lat' => -20.2771,
                'destination_lng' => -40.3035,
                'days_of_week' => ['mon', 'wed', 'fri'],
                'departure_time' => '07:20:00',
                'time_tolerance_minutes' => 15,
                'detour_radius_km' => 0.0,
                'seats' => 1,
                'is_active' => true,
            ]
        );

        // 2. Corredor Praia da Costa (Vila Velha) -> Enseada do Suá via Terceira Ponte (07:35)
        $rafael = User::query()->updateOrCreate(
            ['email' => 'rafael@wego.test'],
            [
                'name' => 'Rafael Costa',
                'password' => $password,
                'email_verified_at' => now(),
                'phone' => '(27) 99633-4403',
                'birth_date' => '1992-11-03',
                'gender' => UserGender::MALE,
                'role' => UserRole::USER,
                'organization_name' => 'FindesLab — Enseada do Suá',
                'is_verified' => true,
                'rating_avg' => 4.88,
                'trips_count' => 31,
            ]
        );

        $corolla = Vehicle::query()->updateOrCreate(
            ['plate' => 'PPX-8B90'],
            [
                'user_id' => $rafael->id,
                'model' => 'Toyota Corolla XEi',
                'color' => 'Branco',
                'default_seats' => 3,
            ]
        );

        $rafaelOriginMasked = $privacy->maskCoordinates(-20.3389, -40.2856, "seed:user:{$rafael->id}");
        $rafaelRoutine = Routine::query()->updateOrCreate(
            ['user_id' => $rafael->id, 'title' => 'Praia da Costa → Enseada do Suá (Terceira Ponte)'],
            [
                'vehicle_id' => $corolla->id,
                'role_in_routine' => RoutineType::DRIVER,
                'origin_label' => 'Rua Henrique Moscoso, 890, Praia da Costa, Vila Velha',
                'origin_lat' => -20.3389,
                'origin_lng' => -40.2856,
                'origin_public_lat' => $rafaelOriginMasked['lat'],
                'origin_public_lng' => $rafaelOriginMasked['lng'],
                'destination_label' => 'Av. Nossa Senhora dos Navegantes, Enseada do Suá, Vitória',
                'destination_lat' => -20.3156,
                'destination_lng' => -40.2908,
                'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
                'departure_time' => '07:35:00',
                'time_tolerance_minutes' => 0,
                'detour_radius_km' => 4.0,
                'seats' => 3,
                'is_active' => true,
            ]
        );

        $thiago = User::query()->updateOrCreate(
            ['email' => 'thiago@wego.test'],
            [
                'name' => 'Thiago Ribeiro',
                'password' => $password,
                'email_verified_at' => now(),
                'phone' => '(27) 99544-5504',
                'birth_date' => '1994-06-19',
                'gender' => UserGender::MALE,
                'role' => UserRole::USER,
                'organization_name' => 'Tribunal de Contas ES',
                'is_verified' => true,
                'rating_avg' => 4.85,
                'trips_count' => 14,
            ]
        );

        $thiagoOriginMasked = $privacy->maskCoordinates(-20.3474, -40.2892, "seed:user:{$thiago->id}");
        $thiagoRoutine = Routine::query()->updateOrCreate(
            ['user_id' => $thiago->id, 'title' => 'Itapuã → Enseada do Suá'],
            [
                'role_in_routine' => RoutineType::PASSENGER,
                'origin_label' => 'Rua Jair de Andrade, 315, Itapuã, Vila Velha',
                'origin_lat' => -20.3474,
                'origin_lng' => -40.2892,
                'origin_public_lat' => $thiagoOriginMasked['lat'],
                'origin_public_lng' => $thiagoOriginMasked['lng'],
                'destination_label' => 'Enseada do Suá, Vitória',
                'destination_lat' => -20.3148,
                'destination_lng' => -40.2899,
                'days_of_week' => ['mon', 'tue', 'wed', 'thu'],
                'departure_time' => '07:40:00',
                'time_tolerance_minutes' => 15,
                'detour_radius_km' => 0.0,
                'seats' => 1,
                'is_active' => true,
            ]
        );

        // 3. Corredor Laranjeiras (Serra) -> Centro de Vitória (06:55)
        $camila = User::query()->updateOrCreate(
            ['email' => 'camila@wego.test'],
            [
                'name' => 'Camila Ferreira',
                'password' => $password,
                'email_verified_at' => now(),
                'phone' => '(27) 99455-6605',
                'birth_date' => '1995-02-28',
                'gender' => UserGender::FEMALE,
                'role' => UserRole::USER,
                'organization_name' => 'Porto de Vitória',
                'is_verified' => true,
                'rating_avg' => 5.00,
                'trips_count' => 27,
            ]
        );

        $polo = Vehicle::query()->updateOrCreate(
            ['plate' => 'QRB-9C14'],
            [
                'user_id' => $camila->id,
                'model' => 'Volkswagen Polo Highline',
                'color' => 'Cinza',
                'default_seats' => 2,
            ]
        );

        $camilaOriginMasked = $privacy->maskCoordinates(-20.1972, -40.2547, "seed:user:{$camila->id}");
        Routine::query()->updateOrCreate(
            ['user_id' => $camila->id, 'title' => 'Laranjeiras → Centro de Vitória (Pico Manhã)'],
            [
                'vehicle_id' => $polo->id,
                'role_in_routine' => RoutineType::DRIVER,
                'origin_label' => 'Av. Central, 1120, Parque Residencial Laranjeiras, Serra',
                'origin_lat' => -20.1972,
                'origin_lng' => -40.2547,
                'origin_public_lat' => $camilaOriginMasked['lat'],
                'origin_public_lng' => $camilaOriginMasked['lng'],
                'destination_label' => 'Av. Jerônimo Monteiro, Centro, Vitória',
                'destination_lat' => -20.3204,
                'destination_lng' => -40.3375,
                'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
                'departure_time' => '06:55:00',
                'time_tolerance_minutes' => 0,
                'detour_radius_km' => 2.5,
                'seats' => 2,
                'is_active' => true,
            ]
        );

        $beatriz = User::query()->updateOrCreate(
            ['email' => 'beatriz@wego.test'],
            [
                'name' => 'Beatriz Lima',
                'password' => $password,
                'email_verified_at' => now(),
                'phone' => '(27) 99366-7706',
                'birth_date' => '1997-09-10',
                'gender' => UserGender::FEMALE,
                'role' => UserRole::USER,
                'organization_name' => 'Prefeitura de Vitória',
                'is_verified' => true,
                'rating_avg' => 4.92,
                'trips_count' => 11,
            ]
        );

        $beatrizOriginMasked = $privacy->maskCoordinates(-20.1918, -40.2494, "seed:user:{$beatriz->id}");
        Routine::query()->updateOrCreate(
            ['user_id' => $beatriz->id, 'title' => 'Colina de Laranjeiras → Centro de Vitória'],
            [
                'role_in_routine' => RoutineType::PASSENGER,
                'origin_label' => 'Av. Braúna, 540, Colina de Laranjeiras, Serra',
                'origin_lat' => -20.1918,
                'origin_lng' => -40.2494,
                'origin_public_lat' => $beatrizOriginMasked['lat'],
                'origin_public_lng' => $beatrizOriginMasked['lng'],
                'destination_label' => 'Centro de Vitória',
                'destination_lat' => -20.3210,
                'destination_lng' => -40.3368,
                'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
                'departure_time' => '07:00:00',
                'time_tolerance_minutes' => 15,
                'detour_radius_km' => 0.0,
                'seats' => 1,
                'is_active' => true,
            ]
        );

        // Create one realistic accepted match (Praia da Costa -> Enseada do Suá) via domain Actions
        $created = $createRequest->execute(
            actor: $thiago,
            data: [
                'driver_routine_id' => $rafaelRoutine->id,
                'passenger_routine_id' => $thiagoRoutine->id,
                'selected_days' => ['mon', 'tue', 'wed', 'thu'],
                'meeting_point_label' => 'Próximo ao Shopping Praia da Costa (Av. Dr. Olívio Lira)',
                'meeting_lat' => -20.3412,
                'meeting_lng' => -40.2870,
            ],
            idempotencyKey: 'seed_thiago_rafael_v1',
        );

        if (! $created['replayed']) {
            $respondRequest->execute(
                actor: $rafael,
                rideRequest: $created['ride_request'],
                decision: 'accept',
                idempotencyKey: 'seed_rafael_accept_v1',
            );
        }

        // Keep Lucas <-> Mariana unmatched so demo login as lucas@wego.test or mariana@wego.test
        // immediately sees live compatible matches ready to request!
        unset($lucasRoutine, $marianaRoutine);
    }
}
