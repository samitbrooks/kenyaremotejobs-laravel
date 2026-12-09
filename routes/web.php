<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminTicketController;
use App\Http\Controllers\AdminWhatsAppController;
use App\Http\Controllers\AuthLinkController;
use App\Http\Controllers\CareerBotController;
use App\Http\Controllers\CategoryLandingController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\EmployerController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FreeTrialController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobsController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\UnsubscribeController;
use App\Http\Controllers\Webhooks\MpesaCallbackController;
use App\Http\Controllers\Webhooks\TelegramWebhookController;
use App\Http\Controllers\Webhooks\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index']);

Route::match(['get', 'post'], '/trial/activate', [FreeTrialController::class, 'activate'])
    ->name('trial.activate')
    ->middleware('throttle:15,1');
Route::get('/trial/claim/{user}', [FreeTrialController::class, 'claimViaSignedLink'])
    ->name('trial.claim')
    ->middleware('signed');

Route::get('/jobs', [JobsController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{id}/apply', [JobsController::class, 'apply'])->name('jobs.apply');
Route::get('/jobs/{id}', [JobsController::class, 'show'])->name('jobs.show');

Route::get('/remote-jobs/{slug}', [CategoryLandingController::class, 'show'])->name('jobs.category');
Route::permanentRedirect('/students', '/remote-jobs/student-jobs-kenya');
Route::permanentRedirect('/campus', '/remote-jobs/student-jobs-kenya');
Route::permanentRedirect('/student-jobs', '/remote-jobs/student-jobs-kenya');

Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
Route::get('/companies/{slug}', [CompanyController::class, 'show'])->name('companies.show');

Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
Route::get('/collections/{slug}', [CollectionController::class, 'show'])->name('collections.show');

Route::get('/pricing', [PricingController::class, 'index'])->name('pricing');
Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');

Route::get('/account', [AccountController::class, 'show']);
Route::post('/account/login', [AccountController::class, 'login'])
    ->name('account.login')
    ->middleware('throttle:10,1');
Route::post('/logout', [AccountController::class, 'logout']);

// The one destination every signup-confirmation and login-link email
// points at — see App\Mail\LoginLinkEmail and
// resources/views/components/⚡auth-forms.blade.php. Not single-use: some
// mail clients (Outlook/Gmail link-scanners) pre-fetch links in email
// bodies, which would silently burn a single-use token before the person
// ever clicks it — a short expiry is the safer trade-off here.
Route::get('/auth/link/{user}', AuthLinkController::class)
    ->name('auth.link')
    ->middleware('signed');

Route::get('/employers', [EmployerController::class, 'index']);
Route::get('/employers/post', [EmployerController::class, 'post']);
Route::get('/employers/dashboard', [EmployerController::class, 'dashboard']);
Route::post('/employers/jobs/{id}/remove', [EmployerController::class, 'removeJob']);

Route::get('/journal', [JournalController::class, 'index']);
Route::get('/journal/{blogPost}', [JournalController::class, 'show']);

Route::view('/match', 'match');
Route::view('/resume-builder', 'resume-builder');
Route::view('/about', 'about');
Route::get('/surveys', [SurveyController::class, 'index'])->name('surveys');
Route::get('/faqs', [FaqController::class, 'index'])->name('faqs');
Route::permanentRedirect('/faq', '/faqs');

// Signed so it works cold from an email client with no session — both verbs
// point at the same action: GET for a click from the footer link, POST for a
// mailbox provider's own one-click "Unsubscribe" button (RFC 8058), which
// fires List-Unsubscribe-Post as a bare POST with no confirmation page.
Route::match(['get', 'post'], '/unsubscribe/{user}', UnsubscribeController::class)
    ->name('unsubscribe')
    ->middleware('signed');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);
Route::get('/indexnow-key.txt', [SitemapController::class, 'indexNowKey']);
Route::get('/{key}.txt', [SitemapController::class, 'indexNowKey'])->where('key', '^[a-f0-9]{16,64}$');
Route::get('/llms.txt', [SitemapController::class, 'llms'])->name('llms.txt');
Route::get('/.well-known/llms.txt', [SitemapController::class, 'llms']);
Route::get('/llms-full.txt', [SitemapController::class, 'llmsFull'])->name('llms-full.txt');
Route::get('/feed/featured.rss', [FeedController::class, 'featured'])->name('feed.featured');
Route::get('/feed/jobs.rss', [FeedController::class, 'featured']);
Route::get('/feed/featured-jobs.rss', [FeedController::class, 'featured']);
Route::post('/api/career-bot', [CareerBotController::class, 'ask'])->middleware('throttle:15,1');

// Support Ticket System (Help Desk & Customer Service)
Route::redirect('/contact', '/support');
Route::get('/support', [SupportTicketController::class, 'create'])->name('support.index');
Route::post('/support', [SupportTicketController::class, 'store'])->name('support.store')->middleware('throttle:10,1');
Route::post('/support/lookup', [SupportTicketController::class, 'lookup'])->name('support.lookup')->middleware('throttle:15,1');
Route::get('/support/tickets/{ticketNumber}', [SupportTicketController::class, 'show'])->name('support.show');
Route::post('/support/tickets/{ticketNumber}/reply', [SupportTicketController::class, 'reply'])->name('support.reply')->middleware('throttle:15,1');

// Administrator Authentication (Protected with dedicated credentials and IP rate-limiting)
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit')->middleware('throttle:5,1');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// The 'admin' middleware (App\Http\Middleware\EnsureUserIsAdmin) guards the
// whole group; every mutation a page embeds still acts against the
// authenticated user itself, never a value trusted from the request.
Route::middleware('admin')->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard']);
    Route::post('/sync-jobs', [AdminController::class, 'syncJobsRealtime'])->name('admin.sync-jobs');
    Route::get('/jobs', [AdminController::class, 'jobs']);
    Route::get('/jobs/{job}/edit', [AdminController::class, 'jobEdit']);
    Route::get('/blog', [AdminController::class, 'blog']);
    Route::get('/blog/{post:id}/edit', [AdminController::class, 'blogEdit']);
    Route::get('/users', [AdminController::class, 'users']);
    Route::get('/users/{user}', [AdminController::class, 'userShow']);
    Route::patch('/users/{user}/ban', [AdminController::class, 'updateUserBan'])->name('admin.users.ban');
    Route::get('/email', [AdminController::class, 'email'])->name('admin.email');
    Route::post('/email/trial', [AdminController::class, 'sendFreeTrialBroadcast'])->name('admin.email.trial');
    Route::post('/email/follow-up', [AdminController::class, 'sendFollowUpBroadcast'])->name('admin.email.follow-up');
    Route::post('/email/digest', [AdminController::class, 'sendDigestBroadcast'])->name('admin.email.digest');
    Route::post('/email/pro', [AdminController::class, 'sendProBroadcast'])->name('admin.email.pro');
    Route::post('/email/test', [AdminController::class, 'sendTestEmail'])->name('admin.email.test');
    Route::post('/email/broadcast', [AdminController::class, 'sendCustomBroadcast'])->name('admin.email.broadcast');
    Route::get('/payments', [AdminController::class, 'payments']);

    // Support Ticket System (Admin Help Desk & Resolution Hub)
    Route::get('/tickets', [AdminTicketController::class, 'index'])->name('admin.tickets.index');
    Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('admin.tickets.show');
    Route::post('/tickets/{ticket}/reply', [AdminTicketController::class, 'reply'])->name('admin.tickets.reply');
    Route::post('/tickets/{ticket}/status', [AdminTicketController::class, 'updateStatus'])->name('admin.tickets.status');

    // WhatsApp Business Hub (Meta Cloud API Web-Based Command Center)
    Route::get('/whatsapp', [AdminWhatsAppController::class, 'index'])->name('admin.whatsapp');
    Route::post('/whatsapp/send', [AdminWhatsAppController::class, 'send'])->name('admin.whatsapp.send');
    Route::post('/whatsapp/job-alert', [AdminWhatsAppController::class, 'sendJobAlert'])->name('admin.whatsapp.job-alert');
});

// Meta WhatsApp Business Cloud API Webhook (Verification & Inbound Ingestion)
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:60,1');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:60,1');

// Telegram Bot API Webhook (Inbound Ingestion, Welcomes, Google AI Replies)
Route::post('/webhooks/telegram', [TelegramWebhookController::class, 'handle'])->middleware('throttle:60,1');
Route::get('/webhooks/telegram', [TelegramWebhookController::class, 'status'])->middleware('throttle:60,1');

// Safaricom posts here directly (no browser session, no CSRF token to send)
// — see App\Http\Controllers\Webhooks\MpesaCallbackController. {secret} is
// the callback's only defense against a forged request (Daraja sends no
// signature); it must match MPESA_CALLBACK_SECRET, which is also baked into
// the CallBackURL sent with every STK push (config('payments.mpesa.callback_url')).
// Exempted from CSRF via preventRequestForgery(except:) in bootstrap/app.php,
// not a route-level withoutMiddleware() — Laravel 13's CSRF middleware
// (PreventRequestForgery) reads its exclusion list from there.
Route::post('/webhooks/mpesa/callback/{secret}', MpesaCallbackController::class)->middleware('throttle:60,1');
