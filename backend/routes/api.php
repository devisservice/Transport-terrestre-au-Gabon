<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\V1\Admin\AgencyController;
use App\Http\Controllers\Api\V1\Admin\BookingController;
use App\Http\Controllers\Api\V1\Admin\BookingPaymentController;
use App\Http\Controllers\Api\V1\Admin\CityController as AdminCityController;
use App\Http\Controllers\Api\V1\Admin\CompanyController;
use App\Http\Controllers\Api\V1\Admin\DepartureController;
use App\Http\Controllers\Api\V1\Admin\DepartureGenerationController;
use App\Http\Controllers\Api\V1\Admin\RefundController;
use App\Http\Controllers\Api\V1\Admin\ReportController;
use App\Http\Controllers\Api\V1\Admin\TicketBoardingController;
use App\Http\Controllers\Api\V1\Admin\TransportLineController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Admin\VehicleController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\PublicSpace\CityController;
use App\Http\Controllers\Api\V1\PublicSpace\DepartureSearchController;
use App\Http\Controllers\Api\V1\PublicSpace\PublicBookingController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
| /public : espace voyageur, sans authentification.
| /auth   : connexion du personnel (jeton Bearer Sanctum).
| /admin  : back-office, données isolées par entreprise.
|
| Back-office : la lecture des référentiels (agences, lignes, véhicules, départs) est ouverte
| à tout le personnel (listes de choix) ; l'écriture exige la permission correspondante.
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {

    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

        Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function (): void {
            Route::get('me', [AuthController::class, 'me'])->name('me');
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        });
    });

    Route::prefix('public')->name('public.')->group(function (): void {
        Route::get('cities', [CityController::class, 'index'])->name('cities.index');
        Route::get('departures', [DepartureSearchController::class, 'index'])->name('departures.index');
        Route::get('departures/{departure}/seats', [DepartureSearchController::class, 'seats'])->name('departures.seats');
        Route::post('bookings', [PublicBookingController::class, 'store'])->middleware('throttle:public-booking')->name('bookings.store');
        Route::get('bookings/{reference}', [PublicBookingController::class, 'show'])->middleware('throttle:public-booking')->name('bookings.show');
        Route::get('bookings/{reference}/tickets', [PublicBookingController::class, 'tickets'])->middleware('throttle:public-booking')->name('bookings.tickets');
    });

    Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function (): void {

        // Référentiels : lecture pour tout le personnel.
        Route::get('agencies', [AgencyController::class, 'index'])->name('agencies.index');
        Route::get('agencies/{agency}', [AgencyController::class, 'show'])->name('agencies.show');
        Route::get('transport-lines', [TransportLineController::class, 'index'])->name('transport-lines.index');
        Route::get('transport-lines/{transportLine}', [TransportLineController::class, 'show'])->name('transport-lines.show');
        Route::get('vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('vehicles/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
        Route::get('departures', [DepartureController::class, 'index'])->name('departures.index');
        Route::get('departures/{departure}', [DepartureController::class, 'show'])->name('departures.show');

        Route::get('departures/{departure}/manifest', [DepartureController::class, 'manifest'])->name('departures.manifest');

        // Référentiels : écriture (administrateur, superviseur).
        Route::middleware('can:'.Permission::ManageNetwork->value)->group(function (): void {
            Route::post('agencies', [AgencyController::class, 'store'])->name('agencies.store');
            Route::patch('agencies/{agency}', [AgencyController::class, 'update'])->name('agencies.update');
            Route::post('transport-lines', [TransportLineController::class, 'store'])->name('transport-lines.store');
            Route::patch('transport-lines/{transportLine}', [TransportLineController::class, 'update'])->name('transport-lines.update');
            Route::post('vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
            Route::patch('vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
            Route::post('departures', [DepartureController::class, 'store'])->name('departures.store');
            Route::post('departures/generate', [DepartureGenerationController::class, 'store'])->name('departures.generate');
            Route::patch('departures/{departure}', [DepartureController::class, 'update'])->name('departures.update');
            Route::post('departures/{departure}/cancel', [DepartureController::class, 'cancel'])->name('departures.cancel');
        });

        // Avancement du départ (embarquement, parti, arrivé) : personnel qui gère l'embarquement.
        Route::patch('departures/{departure}/status', [DepartureController::class, 'updateStatus'])
            ->middleware('can:'.Permission::BoardPassengers->value)
            ->name('departures.status');

        Route::middleware('can:'.Permission::SellTickets->value)->group(function (): void {
            Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
            Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
            Route::get('bookings/{booking}/tickets', [BookingController::class, 'tickets'])->name('bookings.tickets');
            Route::post('bookings/{booking}/payments', [BookingPaymentController::class, 'store'])->name('bookings.payments.store');
        });

        Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])
            ->middleware('can:'.Permission::CancelBookings->value)
            ->name('bookings.cancel');

        // Remboursements (administrateur, superviseur).
        Route::middleware('can:'.Permission::CancelBookings->value)->group(function (): void {
            Route::get('refunds', [RefundController::class, 'index'])->name('refunds.index');
            Route::post('refunds/{refund}/pay', [RefundController::class, 'pay'])->name('refunds.pay');
        });

        Route::post('tickets/board', [TicketBoardingController::class, 'store'])
            ->middleware('can:'.Permission::BoardPassengers->value)
            ->name('tickets.board');

        // Comptes du personnel (administrateur transporteur).
        Route::middleware('can:'.Permission::ManageCompany->value)->group(function (): void {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::get('users/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
            Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
        });

        // Rapports d'activité (administrateur, superviseur).
        Route::prefix('reports')->name('reports.')->middleware('can:'.Permission::ViewReports->value)->group(function (): void {
            Route::get('sales', [ReportController::class, 'sales'])->name('sales');
            Route::get('sales/export', [ReportController::class, 'salesExport'])->name('sales.export');
            Route::get('payments', [ReportController::class, 'payments'])->name('payments');
            Route::get('occupancy', [ReportController::class, 'occupancy'])->name('occupancy');
            Route::get('occupancy/export', [ReportController::class, 'occupancyExport'])->name('occupancy.export');
        });

        // Villes et transporteurs (administrateur plateforme).
        Route::middleware('can:manage-platform')->group(function (): void {
            Route::post('cities', [AdminCityController::class, 'store'])->name('cities.store');
            Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
            Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
            Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
            Route::patch('companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
        });
    });
});
