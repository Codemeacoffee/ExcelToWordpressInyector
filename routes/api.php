<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CourseUpdateController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::post('/', [CourseUpdateController::class, 'update']);

Route::post('notifyErrors', [CourseUpdateController::class, 'notifyUpdateErrors']);
