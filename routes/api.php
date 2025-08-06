<?php

use Illuminate\Http\Request;
use App\Http\Controllers\API\Auth\LoginController;
use App\Http\Controllers\API\Auth\RegisterController;
use App\Http\Controllers\API\SystemSetting\SystemSettingController;
use App\Http\Controllers\API\Faq\FaqController;
use App\Http\Controllers\API\Blog\BlogCategoryController;
use App\Http\Controllers\API\Blog\BlogController;
use App\Http\Controllers\API\Auth\ProfileUpdateController;
use App\Http\Controllers\API\Goal\GoalController;
use App\Http\Controllers\API\Goal\WithdrawController;
use App\Http\Controllers\API\Goal\AddAmountController;
use App\Http\Controllers\API\Calculation\CalculationController;
use App\Http\Controllers\API\Notification\NotificationController;
use App\Http\Controllers\API\Icon\IconController;
use App\Http\Controllers\API\AIChatBot\AIChatBotController;
use Illuminate\Support\Facades\Route;


// Common routes
Route::get('/system-setting', [SystemSettingController::class, 'systemSetting']);

// FAQ routes
Route::get('/faqs',[FaqController::class,'index']);
Route::get('/faq/show/{id}',[FaqController::class,'show']);

// Blog Category routes
Route::get('/blog-category/list',[BlogCategoryController::class,'index']);
Route::get('/blog-category/show/{id}',[BlogCategoryController::class,'show']);

// Blog routes
Route::get('/blog/list',[BlogController::class,'index']);
Route::get('/blog/show/{id}',[BlogController::class,'show']);

// Icon routes
Route::get('/icon/list',[IconController::class,'index']);
Route::get('/icon/show/{id}',[IconController::class,'show']);

// Calculation routes
Route::post('/calculation', [CalculationController::class, 'calculate']);

// Guest Routes
Route::group(['middleware' => 'guest:sanctum'], function ($router) {
    Route::post('login',[LoginController::class, 'login'])->name('login');
    Route::post('register', [RegisterController::class, 'register']);
    Route::post('resend_otp', [RegisterController::class, 'resend_otp']);
    Route::post('verify_otp', [RegisterController::class, 'verify_otp']);
    Route::post('forgot-password', [RegisterController::class, 'forgot_password']);
    Route::post('forgot-verify-otp', [RegisterController::class, 'forgot_verify_otp']);
    Route::post('reset-password', [RegisterController::class, 'reset_password']);

    Route::post('login-google', [LoginController::class, 'loginGoogle']);

});

Route::group(['middleware' => 'auth:sanctum'], function ($router) {
    // common routes
    Route::get('/user-detail', [LoginController::class, 'userDetails']);
    Route::post('/logout', [LoginController::class, 'logout']);

    // Profile Update routes
    Route::post('/profile/update', [ProfileUpdateController::class, 'profileUpdate']);
    Route::post('/push-notification', [ProfileUpdateController::class, 'pushNotification']);

    // Goal routes
    Route::get('/goal/list', [GoalController::class, 'index']);
    Route::get('/goal/show/{id}', [GoalController::class, 'show']);
    Route::post('/goal/store', [GoalController::class, 'store']);
    Route::post('/goal/update/{id}', [GoalController::class, 'update']);
    Route::post('/goal/delete/{id}', [GoalController::class, 'destroy']);

    Route::get('/transaction/{id}', [GoalController::class, 'transaction']);
    Route::get('/total-goal-amount', [GoalController::class, 'totalGoalAmount']);
    Route::get('/goal/left-percentage/{id}', [GoalController::class, 'leftPercentage']);
    Route::get('/goal/completed-percentage/{id}', [GoalController::class, 'completedPercentage']);

    // Withdraw routes
    Route::get('/withdraw/list/{goalId}', [WithdrawController::class, 'index']);
    Route::get('/withdraw/show/{id}', [WithdrawController::class, 'show']);
    Route::post('/withdraw/store', [WithdrawController::class, 'store']);

    // Add Amount routes
    Route::get('/add-amount/list/{goalId}', [AddAmountController::class, 'index']);
    Route::get('/add-amount/show/{id}', [AddAmountController::class, 'show']);
    Route::post('/add-amount/store', [AddAmountController::class, 'store']);


    // Notifications routes
    Route::get('/notification/list', [NotificationController::class, 'getNotifications']);
    Route::get('/notification/mark-as-read/{id}', [NotificationController::class, 'markAsRead']);

    //AI Chat Bot routes
    Route::post('/chat', [AIChatBotController::class, 'sendMessage']);
    Route::get('/messages', [AIChatBotController::class, 'messages']);

});
