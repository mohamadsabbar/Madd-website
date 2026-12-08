<?php

use App\Http\Controllers\Web\AdminActivityController;
use App\Http\Controllers\Web\AdminAnalyticsController;
use App\Http\Controllers\Web\AdminDashboardController;
use App\Http\Controllers\Web\AdminRouterController;
use App\Http\Controllers\Web\AdminOutageController;
use App\Http\Controllers\Web\AdminRenewalRequestController;
use App\Http\Controllers\Web\AdminSmsController;
use App\Http\Controllers\Web\AdminTicketController;
use App\Http\Controllers\Web\AdminSubscriberController;
use App\Http\Controllers\Web\AgentDashboardController;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\CustomerPortalController;
use App\Http\Controllers\Web\CustomerWifiPortalController;
use App\Http\Controllers\Web\WhatsAppExtendController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
 * إن كان document root = مجلد public فقط، قد يصل طلب GET إلى المسار /public/ بالخطأ — نعيد التوجيه إلى الرئيسية.
 */
Route::redirect('/public', '/', 301);
Route::redirect('/public/', '/', 301);

/** الرئيسية: للمسجّل لوحته؛ للزائر دخول المشترك (البوابة على my.madd.ps). */
Route::get('/', function () {
    if (Auth::check()) {
        return match (Auth::user()->role) {
            'admin' => redirect()->route('web.admin.dashboard'),
            'subscriber' => redirect()->route('web.customer.dashboard'),
            default => redirect()->route('web.agent.dashboard'),
        };
    }

    return redirect()->route('web.customer.login');
})->name('home');

/** توافق مع الروابط القديمة التي كانت تستخدم `/company` */
Route::permanentRedirect('/company', '/');

/** تمديد ذاتي من زر واتساب (بدون تسجيل دخول) — رابط ثابت أو توكن ديناميكي */
Route::get('/wa/extend', [WhatsAppExtendController::class, 'form'])->name('web.whatsapp.extend.form');
Route::get('/wa/extend/', [WhatsAppExtendController::class, 'form']);
Route::post('/wa/extend', [WhatsAppExtendController::class, 'submit'])->middleware('throttle:public-form')->name('web.whatsapp.extend.submit');
Route::post('/wa/extend/', [WhatsAppExtendController::class, 'submit'])->middleware('throttle:public-form');
Route::get('/wa/extend/{token}', [WhatsAppExtendController::class, 'show'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('web.whatsapp.extend');

/** بوابة المشترك — ويب (وأساس تطبيق الجوال عبر /api/customer/*) */
Route::middleware('guest')->group(function () {
    Route::get('/my/login', [CustomerPortalController::class, 'showLogin'])->name('web.customer.login');
    Route::post('/my/login', [CustomerPortalController::class, 'login'])->middleware('throttle:login')->name('web.customer.login.submit');
});

Route::middleware(['auth', 'role:subscriber'])->prefix('my')->group(function () {
    Route::get('/password', [CustomerPortalController::class, 'showPasswordForm'])->name('web.customer.password');
    Route::post('/password', [CustomerPortalController::class, 'updatePassword'])->middleware('throttle:login')->name('web.customer.password.update');
});

Route::middleware(['auth', 'role:subscriber', 'password.changed'])->prefix('my')->group(function () {
    Route::get('/', [CustomerPortalController::class, 'dashboard'])->name('web.customer.dashboard');
    Route::get('/invoices', [CustomerPortalController::class, 'invoices'])->name('web.customer.invoices');
    Route::get('/usage', [CustomerPortalController::class, 'usage'])->name('web.customer.usage');
    Route::get('/plans', [CustomerPortalController::class, 'plans'])->name('web.customer.plans');
    Route::post('/renewal', [CustomerPortalController::class, 'requestRenewal'])->name('web.customer.renewal');
    Route::get('/wifi', [CustomerWifiPortalController::class, 'show'])->name('web.customer.wifi');
    Route::post('/wifi/claim', [CustomerWifiPortalController::class, 'claim'])->middleware('throttle:router-claim')->name('web.customer.wifi.claim');
    Route::put('/wifi', [CustomerWifiPortalController::class, 'update'])->middleware('throttle:router-action')->name('web.customer.wifi.update');
    Route::post('/wifi/reboot', [CustomerWifiPortalController::class, 'reboot'])->middleware('throttle:router-action')->name('web.customer.wifi.reboot');
    Route::post('/wifi/devices/block', [CustomerWifiPortalController::class, 'block'])->middleware('throttle:router-action')->name('web.customer.wifi.block');
    Route::put('/wifi/guest', [CustomerWifiPortalController::class, 'guest'])->middleware('throttle:router-action')->name('web.customer.wifi.guest');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthWebController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthWebController::class, 'login'])->middleware('throttle:login')->name('web.login.submit');
});

Route::middleware('auth')->group(function () {
    Route::get('/logout', [AuthWebController::class, 'showLogoutConfirm'])->name('web.logout.confirm');
    Route::post('/logout', [AuthWebController::class, 'logout'])->name('web.logout');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('web.admin.dashboard');
        Route::get('/admin/subscribers', [AdminDashboardController::class, 'subscribers'])->name('web.admin.subscribers');
        Route::get('/admin/subscribers/create', [AdminSubscriberController::class, 'create'])->name('web.admin.subscribers.create');
        Route::post('/admin/subscribers', [AdminSubscriberController::class, 'store'])->name('web.admin.subscribers.store');
        Route::get('/admin/subscribers/{subscriber}/edit', [AdminSubscriberController::class, 'edit'])->name('web.admin.subscribers.edit');
        Route::put('/admin/subscribers/{subscriber}', [AdminSubscriberController::class, 'update'])->name('web.admin.subscribers.update');
        Route::get('/admin/subscribers/{subscriber}', [AdminSubscriberController::class, 'show'])->name('web.admin.subscribers.show');
        Route::post('/admin/subscribers/{subscriber}/extend', [AdminSubscriberController::class, 'extendSubscription'])->name('web.admin.subscribers.extend');
        Route::post('/admin/subscribers/{subscriber}/debt', [AdminSubscriberController::class, 'storeManualDebt'])->name('web.admin.subscribers.debt.store');
        Route::delete('/admin/subscribers/{subscriber}', [AdminSubscriberController::class, 'destroy'])->name('web.admin.subscribers.destroy');
        Route::get('/admin/analytics', [AdminAnalyticsController::class, 'index'])->name('web.admin.analytics');
        Route::get('/admin/activity', [AdminActivityController::class, 'index'])->name('web.admin.activity');
        Route::get('/admin/sms', [AdminSmsController::class, 'index'])->name('web.admin.sms');
        Route::post('/admin/sms/send', [AdminSmsController::class, 'send'])->name('web.admin.sms.send');

        Route::get('/admin/tickets', [AdminTicketController::class, 'index'])->name('web.admin.tickets');
        Route::get('/admin/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('web.admin.tickets.show');
        Route::post('/admin/tickets/{ticket}/reply', [AdminTicketController::class, 'reply'])->name('web.admin.tickets.reply');
        Route::post('/admin/tickets/{ticket}/close', [AdminTicketController::class, 'close'])->name('web.admin.tickets.close');
        Route::post('/admin/tickets/{ticket}/reopen', [AdminTicketController::class, 'reopen'])->name('web.admin.tickets.reopen');

        Route::get('/admin/outages', [AdminOutageController::class, 'index'])->name('web.admin.outages');
        Route::post('/admin/outages', [AdminOutageController::class, 'store'])->name('web.admin.outages.store');
        Route::post('/admin/outages/{outage}/update', [AdminOutageController::class, 'update'])->name('web.admin.outages.update');
        Route::post('/admin/outages/{outage}/resolve', [AdminOutageController::class, 'resolve'])->name('web.admin.outages.resolve');
        Route::get('/admin/renewals', [AdminRenewalRequestController::class, 'index'])->name('web.admin.renewals');
        Route::patch('/admin/renewals/{renewalRequest}', [AdminRenewalRequestController::class, 'update'])->name('web.admin.renewals.update');
        Route::get('/admin/plans', [AdminDashboardController::class, 'plans'])->name('web.admin.plans');
        Route::put('/admin/plans/{plan}', [AdminDashboardController::class, 'updatePlan'])->name('web.admin.plans.update');
        Route::delete('/admin/plans/{plan}', [AdminDashboardController::class, 'destroyPlan'])->name('web.admin.plans.destroy');
        Route::get('/admin/agents', [AdminDashboardController::class, 'agents'])->name('web.admin.agents');
        Route::get('/admin/agents/{agent}/settle', [AdminDashboardController::class, 'settleAgent'])->name('web.admin.agents.settle');
        Route::post('/admin/agents/{agent}/settle', [AdminDashboardController::class, 'storeSettlement'])->name('web.admin.agents.settle.store');

        Route::get('/admin/routers', [AdminRouterController::class, 'index'])->name('web.admin.routers');
        Route::post('/admin/routers', [AdminRouterController::class, 'store'])->name('web.admin.routers.store');
        Route::put('/admin/routers/{router}', [AdminRouterController::class, 'update'])->name('web.admin.routers.update');
        Route::delete('/admin/routers/{router}', [AdminRouterController::class, 'destroy'])->name('web.admin.routers.destroy');
        Route::post('/admin/routers/{router}/test', [AdminRouterController::class, 'test'])->name('web.admin.routers.test');
        Route::post('/admin/routers/{router}/sync', [AdminRouterController::class, 'sync'])->name('web.admin.routers.sync');
        Route::post('/admin/routers/{router}/sync-subscriber-plans', [AdminRouterController::class, 'syncSubscriberPlansFromMikrotik'])->name('web.admin.routers.sync-subscriber-plans');
        Route::get('/admin/routers/{router}/ppp-profiles', [AdminRouterController::class, 'pppProfiles'])->name('web.admin.routers.ppp-profiles');
        Route::post('/admin/routers/{router}/plans-from-profiles', [AdminRouterController::class, 'createPlansFromProfiles'])->name('web.admin.routers.plans-from-profiles');
        Route::get('/admin/routers/{router}/ppp', [AdminRouterController::class, 'ppp'])->name('web.admin.routers.ppp');
        Route::post('/admin/routers/{router}/ppp/sync-secrets', [AdminRouterController::class, 'syncSecrets'])->name('web.admin.routers.ppp.sync-secrets');
        Route::post('/admin/routers/{router}/ppp/import-subscribers', [AdminRouterController::class, 'importSubscribersFromPpp'])->name('web.admin.routers.ppp.import-subscribers');
        Route::post('/admin/routers/{router}/ppp/push-comments', [AdminRouterController::class, 'pushSubscriberCommentsToMikrotik'])->name('web.admin.routers.ppp.push-comments');
    });

    Route::middleware('role:agent')->group(function () {
        Route::get('/agent/dashboard', [AgentDashboardController::class, 'dashboard'])->name('web.agent.dashboard');
        Route::get('/agent/search', [AgentDashboardController::class, 'search'])->name('web.agent.search');
        Route::get('/agent/payments', [AgentDashboardController::class, 'payments'])->name('web.agent.payments');
        Route::get('/agent/invoices', [AgentDashboardController::class, 'invoices'])->name('web.agent.invoices');
        Route::get('/agent/subscribers/{subscriber}', [AgentDashboardController::class, 'showSubscriber'])->name('web.agent.subscribers.show');
        Route::post('/agent/subscribers/{subscriber}/renew', [AgentDashboardController::class, 'renew'])->name('web.agent.subscribers.renew');
        Route::get('/agent/collections', function () {
            return redirect()->route('web.agent.payments');
        })->name('web.agent.collections');
    });
});
