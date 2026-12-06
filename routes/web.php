<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/upload', [UploadController::class, 'storeImages'])->name('upload');

Route::post('/tags', [TagController::class, 'create'])->name('tags.create');
Route::put('/tags/{tag}', [TagController::class, 'edit'])->name('tags.edit');
Route::delete('/tags/{tag}', [TagController::class, 'delete'])->name('tags.delete');

Route::get('/images', [HomeController::class, 'getNext'])->name('images.get-next');
Route::delete('/images/{image}', [ImageController::class, 'delete'])->name('images.delete');

Route::get('/pins/{pin}', [PinController::class, 'get'])->name('pins.get');
Route::put('/pins/{pin}', [PinController::class, 'edit'])->name('pins.edit');
Route::delete('/pins/{pin}', [PinController::class, 'delete'])->name('pins.delete');
