<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Panel\BrokerController;
use App\Http\Controllers\Panel\ClientController;
use App\Http\Controllers\Panel\HomeController;
use App\Http\Controllers\Panel\LeadController;
use App\Http\Controllers\Panel\NegotiationController;
use App\Http\Controllers\Panel\PropertyController;
use App\Http\Controllers\Panel\ReportController;
use App\Http\Controllers\Panel\VisitController;
use App\Http\Controllers\Public\CatalogController;
use App\Http\Controllers\Public\HomeController as PublicHomeController;
use App\Http\Controllers\Public\InterestController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PropertyController as PublicPropertyController;
use App\Http\Controllers\Public\RobotsController;
use App\Http\Controllers\Public\SitemapController;
use Illuminate\Support\Facades\Route;

Route::name('public.')->group(function () {
    Route::get('/', [PublicHomeController::class, 'index'])->name('home');
    Route::get('/imoveis', [CatalogController::class, 'index'])->name('catalog');
    Route::get('/imoveis/{property:slug}', [PublicPropertyController::class, 'show'])->name('properties.show');
    Route::get('/sobre', [PageController::class, 'about'])->name('about');
    Route::get('/contato', [PageController::class, 'contact'])->name('contact');
    Route::post('/interesse', [InterestController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('interest.store');
    Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
    Route::get('/robots.txt', RobotsController::class)->name('robots');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->prefix('painel')->name('panel.')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('relatorios', [ReportController::class, 'index'])->name('reports');
    Route::patch('corretores/{broker}/situacao', [BrokerController::class, 'updateStatus'])->name('brokers.status');
    Route::patch('corretores/{broker}/perfil', [BrokerController::class, 'updateProfile'])->name('brokers.profile');
    Route::resource('corretores', BrokerController::class)
        ->except(['destroy'])
        ->parameters(['corretores' => 'broker'])
        ->names('brokers');
    Route::resource('imoveis', PropertyController::class)
        ->parameters(['imoveis' => 'property'])
        ->names('properties');
    Route::post('clientes/{client}/historico', [ClientController::class, 'storeHistory'])->name('clients.history.store');
    Route::resource('clientes', ClientController::class)
        ->parameters(['clientes' => 'client'])
        ->names('clients');
    Route::post('interessados/{lead}/historico', [LeadController::class, 'storeHistory'])->name('leads.history.store');
    Route::resource('interessados', LeadController::class)
        ->parameters(['interessados' => 'lead'])
        ->names('leads');
    Route::patch('visitas/{visit}/situacao', [VisitController::class, 'updateStatus'])->name('visits.status');
    Route::resource('visitas', VisitController::class)
        ->parameters(['visitas' => 'visit'])
        ->names('visits');
    Route::patch('negociacoes/{negotiation}/etapa', [NegotiationController::class, 'updateStage'])->name('negotiations.stage');
    Route::resource('negociacoes', NegotiationController::class)
        ->parameters(['negociacoes' => 'negotiation'])
        ->names('negotiations');
});
