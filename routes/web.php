<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CloseBoxController;
use App\Http\Controllers\CloseTheBoxController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MonthlyClosureController;
use App\Http\Controllers\ReportBookDiaryController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WhatsappController;
use App\Http\Controllers\Auth\LoginController;
use App\Modules\Gateway\Presentation\Http\Controllers\DisconnectWhatsAppController;
use App\Modules\Gateway\Presentation\Http\Controllers\GetWhatsAppStatusController;
use App\Modules\Gateway\Presentation\Http\Controllers\ReconnectWhatsAppController;
use App\Modules\Gateway\Presentation\Http\Controllers\RenewWhatsAppQrController;
use App\Modules\Gateway\Presentation\Http\Controllers\ShowWhatsAppPanelController;
use App\Modules\Gateway\Presentation\Http\Controllers\ShowWhatsAppQrController;
use App\Modules\Gateway\Presentation\Http\Controllers\ReceiveGatewayLinkController;
use App\Modules\Gateway\Presentation\Http\Controllers\StartWhatsAppConnectionController;
use App\Modules\Gateway\Presentation\Http\Controllers\UpdateGatewayProjectSettingsController;
use App\Modules\Gateway\Presentation\Http\Middleware\ProtectGatewayLoginSession;
use App\Modules\Gateway\Presentation\Http\Middleware\ProtectGatewayWhatsAppResponse;
use App\Modules\Gateway\Presentation\Http\Middleware\RequireEnabledGatewayAdministrator;
use Illuminate\Support\Facades\Auth;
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
Route::get('/',function(){
    return redirect('admin/');
});
Route::get('/gateway/link', ReceiveGatewayLinkController::class)
    ->middleware([ProtectGatewayLoginSession::class, 'throttle:10,1'])
    ->name('gateway.link')
    ->block(10, 5);
Route::post('/gateway/login', [LoginController::class, 'login'])
    ->middleware(ProtectGatewayLoginSession::class)
    ->name('gateway.login')
    ->block(10, 5);
Route::prefix('reporte')->group(function(){
    Route::get('/',[BusinessController::class,"showReportPublic"])->name('report.public');
});
Route::prefix('admin')->group(function(){
    Route::middleware(["auth"])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard.index');
        Route::get('/management', [DashboardController::class, 'indexByGestion'])->name('management.index');



        Route::get('/category', [CategoryController::class, 'index'])->name('category.index');
        Route::post('/category', [CategoryController::class, 'store'])->name('category.store');
        Route::put('/category/{category}', [CategoryController::class, 'update'])->name('category.update');
        Route::delete('/category/{category}', [CategoryController::class, 'destroy'])->name('category.destroy');
        Route::get('/category/{category}/changeState', [CategoryController::class, 'changeState'])->name('category.change');


        Route::get('/book', [BookController::class, 'index'])->name('book.index');
        Route::post('/book', [BookController::class, 'store'])->name('book.store');

        Route::get('transfer',[BookController::class, 'transferIndex'])->name('transfer.index');
        Route::post('transfer',[BookController::class, 'transferSave'])->name('transfer.save');

        Route::get('report', [ReportBookDiaryController::class, 'index'])->name('report.book.index');
        Route::get('report/range', [ReportBookDiaryController::class, 'getBookRange'])->name('report.getBookRange');
        Route::get('report/range/v2', [ReportBookDiaryController::class, 'getBookRangeV2'])->name('report.getBookRange.v2');
        Route::delete('report/delete/{book}', [ReportBookDiaryController::class, 'deleteBook'])->name('report.delete.book');

        Route::get('report/yearly', [ReportBookDiaryController::class, 'indexReportYearly'])->name('report.yearly.index');
        Route::get('report/yearly/year', [ReportBookDiaryController::class, 'getReportByYear'])->name('report.getBookRangeYear');

        Route::get('close-box/', [CloseBoxController::class, 'index'])->name('close.box.index');
        Route::get('close-box/close/{year}', [CloseBoxController::class, 'closeManagement'])->name('close.box.year.index');
        Route::post('close-box/close/', [CloseBoxController::class, 'closeManagementConfirm'])->name('close.box.year.confirm.index');

        Route::get('monthly-box/', [MonthlyClosureController::class, 'index'])->name('monthly.closure.index');
        Route::get('close-monthly-box', [MonthlyClosureController::class, 'closeManagement'])->name('monthly.closure.box');
        Route::post('close-monthly-box/close', [MonthlyClosureController::class, 'closeManagementConfirm'])->name('monthly.closure.box.close');
        Route::get('close-monthly-box/report/pdf', [MonthlyClosureController::class, 'downloadBooksByRangePdf'])->name('monthly.closure.report.pdf');
        Route::post('close-monthly-box/report/pdf/enviar', [MonthlyClosureController::class, 'sendBooksByRangePdf'])->name('monthly.closure.report.pdf.send');


        Route::get('/home', [HomeController::class, 'index'])->name('home');

        Route::get('/libro-pdf', [ReportBookDiaryController::class, 'showPdf'])->name('show.book.web.pdf');
        Route::get('/download-libro-pdf', [ReportBookDiaryController::class, 'downloadBooksPdf'])->name('download.book.pdf');

        Route::get('business',[BusinessController::class,'index'])->name('business.index');
        Route::put('business/{business}',[BusinessController::class,'update'])->name('business.update');
        Route::post('business/clear/report/public',[BusinessController::class,'clearReportPublic'])->name('business.clear.report.public');

        Route::middleware('can:manage-user-accounts')->group(function () {
            Route::get('users/', [UserController::class, 'index'])->name('users.index');
            Route::post('users/', [UserController::class, 'store'])->name('users.store');
            Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->name('user.destroy');
            Route::patch('users/{user}/changeState', [UserController::class, 'changeState'])->name('user.change');
        });
        Route::get('users/profile/{user}', [UserController::class, 'myProfile'])->name('user.profile');
        Route::put('users/profile/{user}/update', [UserController::class, 'myProfileUpdate'])->name('user.profile.update');


        /*Route::get('rols/',[RolController::class,'index'])->name('rols.index');
        Route::post('rols/',[RolController::class,'store'])->name('rols.store');
        Route::put('rols/{user}', [RolController::class, 'update'])->name('rols.update');
        Route::delete('rols/{user}', [RolController::class, 'destroy'])->name('user.destroy');
        Route::get('rols/{user}/changeState', [RolController::class, 'changeState'])->name('user.change');*/

        Route::prefix('gateway/whatsapp')->name('admin.gateway.whatsapp.')
            ->middleware([RequireEnabledGatewayAdministrator::class, ProtectGatewayWhatsAppResponse::class])
            ->group(function () {
                Route::get('/', ShowWhatsAppPanelController::class)->name('index');
                Route::post('start', StartWhatsAppConnectionController::class)->name('start');
                Route::get('status', GetWhatsAppStatusController::class)->name('status');
                Route::post('qr', ShowWhatsAppQrController::class)->name('qr');
                Route::post('qr/renew', RenewWhatsAppQrController::class)->name('qr.renew');

                Route::middleware('password.confirm:password.confirm,300')->group(function () {
                    Route::post('disconnect', DisconnectWhatsAppController::class)->name('disconnect');
                    Route::post('reconnect', ReconnectWhatsAppController::class)->name('reconnect');
                });
            });

        Route::prefix('gateway/settings')->name('admin.gateway.settings.')
            ->middleware([
                ProtectGatewayWhatsAppResponse::class,
                RequireEnabledGatewayAdministrator::class,
                'password.confirm:password.confirm,300',
            ])->group(function () {
                Route::put('login', UpdateGatewayProjectSettingsController::class)->defaults('section', 'login')->name('login.update');
                Route::put('mcp', UpdateGatewayProjectSettingsController::class)->defaults('section', 'mcp')->name('mcp.update');
                Route::put('agent', UpdateGatewayProjectSettingsController::class)->defaults('section', 'agent')->name('agent.update');
            });

        Route::get('whatsapp/start-session',[WhatsappController::class,'startSession'])->name('admin.business.whatsapp.startSession');
        Route::get('whatsapp/status-session',[WhatsappController::class,'statusSession'])->name('admin.business.whatsapp.statusSession');
        Route::get('whatsapp/get-image-qr-base64',[WhatsappController::class,'getImageQrBase64'])->name('admin.business.whatsapp.getImageQrBase64');
        Route::get('whatsapp/get-image-qr',[WhatsappController::class,'getImageQr'])->name('admin.business.whatsapp.getImageQr');
        Route::get('whatsapp/get-chats',[WhatsappController::class,'getChats'])->name('admin.business.whatsapp.getChats');
        Route::get('whatsapp/get-chats-html',[WhatsappController::class,'getChatsHtml'])->name('admin.business.whatsapp.getChatsHtml');
        Route::get('whatsapp/get-contacts-html',[WhatsappController::class,'getContactsHtml'])->name('admin.business.whatsapp.getContactsHtml');
        Route::get('whatsapp/verify-session',[WhatsappController::class,'verifySession'])->name('admin.business.whatsapp.verifySession');
        //close session
        Route::get('whatsapp/close-session',[WhatsappController::class,'terminateSession'])->name('admin.business.whatsapp.terminateSession');

    });
    Auth::routes(['login' => false]);
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->middleware('guest');
});
