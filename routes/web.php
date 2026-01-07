<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Auth::routes();

Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::get('/dashboard', [App\Http\Controllers\HomeController::class, 'index'])->name('dashboard');
Route::post('/get-distance',[App\Http\Controllers\HomeController::class, 'getDistance'])->name('getdistance');
Route::get('/getOnRides', [App\Http\Controllers\HomeController::class, 'getOnRides'])->name('getOnRides');
Route::post('/get-drivers',[App\Http\Controllers\HomeController::class, 'getDrivers'])->name('getDrivers');

Route::get('lang/change', [App\Http\Controllers\LanguageController::class, 'change'])->name('changeLang');
Route::get('/getlang', [App\Http\Controllers\LanguageController::class, 'getLangauage'])->name('language.header');
Route::post('/gecode/{slugid}', [App\Http\Controllers\LanguageController::class, 'getCode'])->name('lang.code');

Route::get('/create-user', [App\Http\Controllers\UserController::class, 'create'])->name('createuser');
Route::post('/store-User', [App\Http\Controllers\UserController::class, 'store'])->name('storeuser');
Route::get('/users/profile', [App\Http\Controllers\UserController::class, 'profile'])->name('users.profile');
Route::post('/users/profile/update/{id}', [App\Http\Controllers\UserController::class, 'update'])->name('users.profile.update');

Route::get('/rides', [App\Http\Controllers\RidesController::class, 'index'])->name('rides');
Route::get('/ride/show/{id}', [App\Http\Controllers\RidesController::class, 'show'])->name('ride.show');
Route::get('/ride-book', [App\Http\Controllers\RidesController::class, 'rideBook'])->name('ridebook');
Route::post('/ride-book/store', [App\Http\Controllers\RidesController::class, 'rideBookStore'])->name('ridebook.store');
Route::post('/ride-change-driver', [App\Http\Controllers\RidesController::class, 'changeDriver'])->name('ridebook.changedriver');

Route::get('/rental', [App\Http\Controllers\RentalController::class, 'index'])->name('rental');
Route::get('/rental/show/{id}', [App\Http\Controllers\RentalController::class, 'show'])->name('rental.show');
Route::get('/rental-book', [App\Http\Controllers\RentalController::class, 'rentalBook'])->name('rentalbook');
Route::post('/rental-book/store', [App\Http\Controllers\RentalController::class, 'rentalBookStore'])->name('rentalbook.store');
Route::post('/rental-change-driver', [App\Http\Controllers\RentalController::class, 'changeDriver'])->name('rentalbook.changedriver');

Route::get('/parcel', [App\Http\Controllers\ParcelController::class, 'index'])->name('parcel');
Route::get('/parcel/show/{id}', [App\Http\Controllers\ParcelController::class, 'show'])->name('parcel.show');
Route::get('/parcel-book', [App\Http\Controllers\ParcelController::class, 'parcelBook'])->name('parcelbook');
Route::post('/parcel-book/store', [App\Http\Controllers\ParcelController::class, 'parcelBookStore'])->name('parcelbook.store');
Route::post('/parcel-change-driver', [App\Http\Controllers\ParcelController::class, 'changeDriver'])->name('parcelbook.changedriver');
Route::post('/get-parcel-distance',[App\Http\Controllers\ParcelController::class, 'getDistance'])->name('parcelbook.getdistance');
