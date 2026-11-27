<?php

use App\Http\Controllers\AdminListingController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminPasswordResetController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\KprSimulationController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ManagedPropertyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicPropertyController;
use App\Http\Controllers\RevenueController;
use App\Http\Controllers\PropertySeoController;
use Illuminate\Support\Facades\Route;

Route::get('/locations', LocationController::class)->middleware('throttle:120,1')->name('locations.search');
Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{project:slug}', [ProjectController::class, 'show'])->middleware('auth')->name('projects.show');
Route::get('/', [PublicPropertyController::class, 'home'])->name('home');
Route::view('/mobile/install', 'mobile.install')->name('install.help');
Route::view('/mobile/menu', 'mobile.menu')->name('mobile.menu');
Route::get('/listing-jual', [PublicPropertyController::class, 'sell'])->name('properties.sell');
Route::get('/listing-sewa', [PublicPropertyController::class, 'rent'])->name('properties.rent');
Route::get('/properties', [PublicPropertyController::class, 'index'])->name('properties.index');
Route::get('/properties/{property:slug}', [PublicPropertyController::class, 'show'])
    ->name('properties.show');
Route::get('/properties/{property:slug}/lanjut', [PublicPropertyController::class, 'continueToListing'])
    ->name('properties.continue');
Route::get('/{transaction}/rumah/{region}', [PropertySeoController::class, 'location'])
    ->where('transaction', 'jual|sewa')->name('properties.location');
Route::get('/sitemap.xml', [PropertySeoController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemap-listings-{page}.xml', [PropertySeoController::class, 'listings'])
    ->whereNumber('page')->name('sitemap.listings');
Route::get('/robots.txt', [PropertySeoController::class, 'robots'])->name('robots');
Route::get('/agents', [AgentController::class, 'index'])->name('agents.index');
Route::get('/agents/{agent:public_id}', [AgentController::class, 'show'])->name('agents.show');
Route::view('/about', 'about')->name('about');
Route::view('/contact', 'contact')->name('contact');
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::view('/forgot-password', 'auth.forgot')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get(
        '/reset-password/{token}',
        fn (string $token) => response()->view('auth.reset', ['token' => $token])
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer'),
    )->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});
Route::middleware('auth')->group(function () {
    Route::get('/session-status', function (\Illuminate\Http\Request $request) {
        return response()->json([
            'account' => (string) $request->user()->id,
            'csrf_token' => csrf_token(),
        ])->header('Cache-Control', 'no-store, private');
    })->name('session.status');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:10,1')->name('profile.password');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::middleware('role:customer,external_agent')->group(function () {
        Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
        Route::post('/favorites/{property:slug}', [FavoriteController::class, 'store'])->name(
            'favorites.store',
        );
        Route::delete('/favorites/{property:slug}', [FavoriteController::class, 'destroy'])->name(
            'favorites.destroy',
        );
    });
    foreach (['admin', 'agent'] as $role) {
        Route::prefix($role)
            ->name($role.'.')
            ->middleware('role:'.$role)
            ->group(function () use ($role) {
                Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
                Route::view('/simulasi-kpr', 'dashboard.kpr')->name('kpr');
                Route::post('/simulasi-kpr', KprSimulationController::class)->name('kpr.calculate');
                if ($role === 'agent') {
                    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
                    Route::post('/leads/read-all', [LeadController::class, 'readAll'])->name('leads.read-all');
                    Route::post('/leads/{lead}/read', [LeadController::class, 'read'])->name('leads.read');
                    Route::resource('properties', ManagedPropertyController::class)
                        ->except('show')
                        ->scoped(['property' => 'slug']);
                } else {
                    Route::get('/properties', [ManagedPropertyController::class, 'index'])->name(
                        'properties.index',
                    );
                }
            });
    }
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () {
            Route::get('/projects', [ProjectController::class, 'manage'])->name('projects.index');
            Route::resource('projects', ProjectController::class)->except(['index', 'show']);
            Route::post('/users/{user}/password-reset-link', [AdminPasswordResetController::class, 'store'])
                ->middleware('throttle:10,1')->name('users.password-reset-link');
            Route::get('/agents', [AdminUserController::class, 'agents'])->name('agents');
            Route::post('/agents', [AdminUserController::class, 'store'])->name('agents.store');
            Route::put('/agents/{agent}', [AdminUserController::class, 'update'])->name(
                'agents.update',
            );
            Route::delete('/agents/{agent}', [AdminUserController::class, 'destroy'])->name(
                'agents.destroy',
            );
            Route::get('/properties/{property:slug}/preview', [
                AdminListingController::class,
                'preview',
            ])->name('properties.preview');
            Route::post('/properties/{property:slug}/review', [
                AdminListingController::class,
                'review',
            ])->name('properties.review');
            Route::get('/properties/{property:slug}/views', [
                AdminListingController::class,
                'views',
            ])->name('properties.views');
            Route::get('/revenues', [RevenueController::class, 'index'])->name('revenues.index');
            Route::post('/revenues', [RevenueController::class, 'store'])->name('revenues.store');
            Route::put('/revenues/{revenue}', [RevenueController::class, 'update'])->name(
                'revenues.update',
            );
            Route::get('/customers', [AdminUserController::class, 'customers'])->name('customers');
        });
});
