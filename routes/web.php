<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VideoController;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::controller(VideoController::class)->group(function () {
    // TikTok
    Route::get('/tiktok', 'indexTiktok')->name('tiktok.index');
    Route::post('/tiktok', 'processTiktok')->name('tiktok.process');

    // Instagram
    Route::get('/instagram', 'indexInsta')->name('instagram.index');
    Route::post('/instagram', 'processInsta')->name('instagram.process');

    // Twitter / X
    Route::get('/x', 'indexTwitter')->name('twitter.index');
    Route::post('/x', 'processTwitter')->name('twitter.process');
    // Single image download proxy (forces download from server)
    Route::get('/download-image', 'downloadImage')->name('image.download');
});