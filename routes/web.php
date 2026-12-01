<?php

use App\Http\Controllers\AjaxController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GithubController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Dashboard\AuthorController;
use App\Http\Controllers\Dashboard\CategoryController;
use App\Http\Controllers\Dashboard\CommentController;
use App\Http\Controllers\Dashboard\HomeController;
use App\Http\Controllers\Dashboard\NotificationController;
use App\Http\Controllers\Dashboard\PostController;
use App\Http\Controllers\Dashboard\ProfileController;
use App\Http\Controllers\Dashboard\RolePermission\PermissionController;
use App\Http\Controllers\Dashboard\RolePermission\RoleController;
use App\Http\Controllers\Dashboard\SettingController;
use App\Http\Controllers\Dashboard\User\ArchivedUserController;
use App\Http\Controllers\Dashboard\User\UserController;
use App\Http\Controllers\Frontend\HomeController as FrontendHomeController;
use App\Http\Controllers\Dashboard\Social\SocialAccountController;
use App\Http\Controllers\Dashboard\Social\SocialPostStatusController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Dashboard\Social\RedditSubredditController;
use App\Http\Controllers\Dashboard\AiBlogScheduleController;
use App\Http\Middleware\CheckAccountActivation;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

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

Route::prefix('navbar')->group(function () {
    Route::get('/latest', [AjaxController::class, 'getLatestPosts'])->name('navbar.latest');
    Route::get('/category/{slug}', [AjaxController::class, 'getCategoryPosts'])->name('navbar.category');
    Route::get('/switcher/{slug}', [AjaxController::class, 'getCategorySwitcherPosts'])->name('navbar.switcher'); // Fixed
});

Route::get('/api/hot-now', [AjaxController::class, 'getHotNowPosts'])->name('navbar.hot-now');
Route::get('/api/category-sections-home', [AjaxController::class, 'getAllCategorySections'])->name('api.category.sections');
Route::get('/api/latest-posts', [AjaxController::class, 'getLatestPostsPaginated'])->name('api.latest.posts');
Route::get('/api/popular-posts', [AjaxController::class, 'getPopularPosts'])->name('api.popular.posts');
Route::get('/api/category-sections', [AjaxController::class, 'getCategorySections']);
Route::get('/api/category/{slug}/posts-infinite', [AjaxController::class, 'getCategoryPostsInfinite']);

Route::get('/api/category/{slug}/posts-infinite-scroll', [AjaxController::class, 'getCategoryPostsInfiniteScroll']);
Route::get('/api/category/{slug}/related-posts', [AjaxController::class, 'getRelatedCategoryPosts']);
Route::get('/api/most-watched-posts', [AjaxController::class, 'getMostWatchedPosts']);

Route::get('/api/post/{id}/navigation', [AjaxController::class, 'getPostNavigation']);
Route::get('/api/post/{id}/related', [AjaxController::class, 'getRelatedPosts']);
Route::get('/api/post/{id}/comments', [AjaxController::class, 'getPostComments']);
Route::post('/api/post/{id}/comment', [AjaxController::class, 'submitComment']);
Route::get('/api/post/{id}/comments/more', [AjaxController::class, 'loadMoreComments']);
Route::post('/api/post/{id}/like', [AjaxController::class, 'toggleLike']);
Route::get('/api/post/{id}/like-status', [AjaxController::class, 'getLikeStatus']);

Route::get('/lang/{lang}', function ($lang) {
    // dd($lang);
    if (! in_array($lang, ['en', 'fr', 'ar', 'de'])) {
        abort(404);
    } else {
        session(['locale' => $lang]);
        App::setLocale($lang);
        Log::info("Locale set to: " . $lang);
        return redirect()->back();
    }
})->name('lang');

Route::get('/current-time', function () {
    return response()->json([
        'time' => Carbon::now()->format('h:iA') // Returns time in 12-hour format with AM/PM
    ]);
});

Auth::routes();
// Guest Routes
Route::group(['middleware' => ['guest']], function () {

    //User Login Authentication Routes
    Route::get('login', [LoginController::class, 'login'])->name('login');
    Route::post('login-attempt', [LoginController::class, 'login_attempt'])->name('login.attempt');

    //User Register Authentication Routes
    Route::get('register', [RegisterController::class, 'register'])->name('register');
    Route::post('registration-attempt', [RegisterController::class, 'register_attempt'])->name('register.attempt');

    // Google Authentication Routes
    Route::get('auth/google', [GoogleController::class, 'redirectToGoogle'])->name('auth.google.login');
    Route::get('auth/google/callback', [GoogleController::class, 'handleGoogleCallback'])->name('auth.google.login.callback');
    // Github Authentication Routes
    Route::get('auth/github', [GithubController::class, 'redirectToGithub'])->name('auth.github.login');
    Route::get('auth/github/callback', [GithubController::class, 'handleGithubCallback'])->name('auth.github.login.callback');
    // Facebook Authentication Routes
    // Route::controller(FacebookController::class)->group(function () {
    //     Route::get('auth/facebook', 'redirectToFacebook')->name('auth.facebook');
    //     Route::get('auth/facebook/callback', 'handleFacebookCallback');
    // });

});

// Authentication Routes
Route::group(['middleware' => ['auth']], function () {
    Route::get('login-verification', [AuthController::class, 'login_verification'])->name('login.verification');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('verify-account', [AuthController::class, 'verify_account'])->name('verify.account');
    Route::post('resend-code', [AuthController::class, 'resend_code'])->name('resend.code');

    // Verified notification
    Route::get('email/verify/{id}/{hash}', [AuthController::class, 'verification_verify'])->middleware(['signed'])->name('verification.verify');
    Route::get('email/verify', [AuthController::class, 'verification_notice'])->name('verification.notice');
    Route::post('email/verification-notification', [AuthController::class, 'verification_send'])->middleware(['throttle:2,1'])->name('verification.send');
    // Verified notification
});

Route::get('/social/callback/{platform}', [SocialAccountController::class, 'callback'])->name('social.callback');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/deactivated', function () {
        return view('errors.deactivated');
    })->name('deactivated');
    Route::middleware(['check.activation'])->group(function () {

        Route::resource('profile', ProfileController::class);
        Route::post('profile/setting/account/{id}', [ProfileController::class, 'accountDeactivation'])->name('account.deactivate');
        Route::post('profile/security/password/{id}', [ProfileController::class, 'passwordUpdate'])->name('update.password');

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/{id}/mark-as-read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/mark-all-as-read', [NotificationController::class, 'markAllAsRead']);
        Route::post('/notifications/{id}/delete', [NotificationController::class, 'deleteNotification']);
        Route::get('/notifications/send-test-noti/{id}', [NotificationController::class, 'testNotification']);

        Route::get('dashboard', [HomeController::class, 'index'])->name('dashboard');

        // Admin Dashboard Authentication Routes
        Route::prefix('dashboard')->name('dashboard.')->group(function () {

            Route::resource('user', UserController::class);
            Route::resource('archived-user', ArchivedUserController::class);
            Route::get('user/restore/{id}', [ArchivedUserController::class, 'restoreUser'])->name('archived-user.restore');
            Route::get('user/status/{id}', [UserController::class, 'updateStatus'])->name('user.status.update');

            // Role & Permission Start
            Route::resource('permissions', PermissionController::class);

            Route::resource('roles', RoleController::class);
            //Role & Permission End

            // Setting Routes
            Route::resource('setting', SettingController::class);
            Route::put('company/setting/{id}', [SettingController::class, 'updateCompanySettings'])->name('setting.company.update');
            Route::put('recaptcha/setting/{id}', [SettingController::class, 'updateRecaptchaSettings'])->name('setting.recaptcha.update');
            Route::put('system/setting/{id}', [SettingController::class, 'updateSystemSettings'])->name('setting.system.update');
            Route::put('email/setting/{id}', [SettingController::class, 'updateEmailSettings'])->name('setting.email.update');
            Route::post('send-mail/setting', [SettingController::class, 'sendTestMail'])->name('setting.send_test_mail');
            Route::put('ai-blog/setting/{id}', [SettingController::class, 'updateAiBlogSettings'])->name('setting.ai_blog.update');
            Route::post('ai-blog/setting/run-now', [SettingController::class, 'runAiBlogNow'])->name('setting.ai_blog.run_now');
            Route::post('ai-blog/topic/{id}/regenerate', [SettingController::class, 'regenerateAiBlogTopic'])->name('setting.ai_blog.regenerate');

            Route::prefix('ai-blog/schedules')->name('ai_blog.schedules.')->group(function () {
                Route::get('/', [AiBlogScheduleController::class, 'index'])->name('index');
                Route::post('/', [AiBlogScheduleController::class, 'store'])->name('store');
                Route::put('/{schedule}', [AiBlogScheduleController::class, 'update'])->name('update');
                Route::post('/{schedule}/toggle', [AiBlogScheduleController::class, 'toggle'])->name('toggle');
                Route::delete('/{schedule}', [AiBlogScheduleController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('ai-blog/events')->name('ai_blog.events.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Dashboard\AiBlogEventController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\Dashboard\AiBlogEventController::class, 'store'])->name('store');
                Route::post('/{event}/toggle', [\App\Http\Controllers\Dashboard\AiBlogEventController::class, 'toggle'])->name('toggle');
                Route::delete('/{event}', [\App\Http\Controllers\Dashboard\AiBlogEventController::class, 'destroy'])->name('destroy');
            });

            // User Dashboard Authentication Routes


            //categories
            Route::resource('categories', CategoryController::class);
            Route::get('categories/status/{id}', [CategoryController::class, 'updateStatus'])->name('categories.status.update');

            //author
            Route::resource('authors', AuthorController::class);
            Route::get('authors/status/{id}', [AuthorController::class, 'updateStatus'])->name('authors.status.update');

            //posts
            Route::get('posts/export/indexing', [PostController::class, 'exportIndexing'])->name('posts.export.indexing');
            Route::resource('posts', PostController::class);
            Route::get('posts/status/{id}', [PostController::class, 'updateStatus'])->name('posts.status.update');

            // //posts
            // Route::resource('comments', CommentController::class);
            // Route::get('comments/status/{id}', [CommentController::class, 'updateStatus'])->name('comments.status.update');

            // Comments Routes
            Route::prefix('comments')->name('comments.')->group(function () {
                Route::get('/', [CommentController::class, 'index'])->name('index');
                Route::get('/data', [CommentController::class, 'getCommentsData'])->name('data');
                Route::get('/{comment}', [CommentController::class, 'show'])->name('show');
                Route::delete('/{comment}', [CommentController::class, 'destroy'])->name('destroy');
                Route::put('/{comment}/approve', [CommentController::class, 'approve'])->name('approve');
                Route::put('/{comment}/spam', [CommentController::class, 'markAsSpam'])->name('spam');
                Route::put('/{comment}/status', [CommentController::class, 'updateStatus'])->name('status.update');
                // New routes for replies and AJAX
                Route::post('/{comment}/reply', [CommentController::class, 'reply'])->name('reply');
                Route::put('/{comment}/status-ajax', [CommentController::class, 'updateStatusAjax'])->name('status.ajax');
                Route::delete('/reply/{reply}', [CommentController::class, 'deleteReply'])->name('reply.delete');
            });

            // Google Indexing module
            Route::prefix('google-indexing')->name('google_indexing.')->group(function () {
                $ns = '\\App\\Http\\Controllers\\Dashboard\\GoogleIndexing\\';

                Route::get('/', [$ns . 'SiteController', 'index'])->name('index');
                Route::get('/logs', [$ns . 'LogController', 'index'])->name('logs');

                Route::get('/oauth/callback', [$ns . 'OAuthController', 'callback'])->name('oauth.callback');

                Route::get('/sites/create', [$ns . 'SiteController', 'create'])->name('sites.create');
                Route::post('/sites', [$ns . 'SiteController', 'store'])->name('sites.store');
                Route::get('/sites/{site}', [$ns . 'SiteController', 'show'])->name('sites.show');
                Route::get('/sites/{site}/edit', [$ns . 'SiteController', 'edit'])->name('sites.edit');
                Route::put('/sites/{site}', [$ns . 'SiteController', 'update'])->name('sites.update');
                Route::delete('/sites/{site}', [$ns . 'SiteController', 'destroy'])->name('sites.destroy');
                Route::post('/sites/{site}/toggle', [$ns . 'SiteController', 'toggle'])->name('sites.toggle');
                Route::post('/sites/{site}/sync-sitemap', [$ns . 'SiteController', 'syncSitemap'])->name('sites.sync_sitemap');
                Route::post('/sites/{site}/submit-sitemap', [$ns . 'SiteController', 'submitSitemap'])->name('sites.submit_sitemap');
                Route::post('/sites/{site}/run-batch', [$ns . 'SiteController', 'runBatch'])->name('sites.run_batch');

                Route::get('/sites/{site}/connect', [$ns . 'OAuthController', 'connect'])->name('sites.connect');
                Route::post('/sites/{site}/disconnect', [$ns . 'OAuthController', 'disconnect'])->name('sites.disconnect');

                Route::get('/sites/{site}/urls', [$ns . 'UrlController', 'index'])->name('urls.index');
                Route::post('/sites/{site}/urls', [$ns . 'UrlController', 'store'])->name('urls.store');
                Route::get('/sites/{site}/urls/export', [$ns . 'UrlController', 'export'])->name('urls.export');
                Route::post('/sites/{site}/urls/bulk', [$ns . 'UrlController', 'bulk'])->name('urls.bulk');
                Route::post('/sites/{site}/urls/refresh', [$ns . 'UrlController', 'refresh'])->name('urls.refresh');
                Route::post('/sites/{site}/urls/{url}/inspect', [$ns . 'UrlController', 'inspect'])->name('urls.inspect');
                Route::post('/sites/{site}/urls/{url}/requested', [$ns . 'UrlController', 'markRequested'])->name('urls.requested');
                Route::delete('/sites/{site}/urls/{url}', [$ns . 'UrlController', 'destroy'])->name('urls.destroy');
            });

            Route::prefix('social')->name('social.')->group(function () {
                Route::get('/', [SocialAccountController::class, 'index'])->name('index');
                Route::get('/connect/{platform}', [SocialAccountController::class, 'connect'])->name('connect');
                Route::post('/credentials/{platform}', [SocialAccountController::class, 'updateCredentials'])->name('credentials.update');
                Route::post('/{account}/disconnect', [SocialAccountController::class, 'disconnect'])->name('disconnect');
                Route::post('/{account}/toggle', [SocialAccountController::class, 'toggle'])->name('toggle');

                Route::get('/posts/status', [SocialPostStatusController::class, 'index'])->name('posts.index');
                Route::put('/targets/{target}/caption', [SocialPostStatusController::class, 'updateCaption'])->name('targets.caption');
                Route::post('/targets/{target}/retry', [SocialPostStatusController::class, 'retry'])->name('targets.retry');
                Route::post('/targets/{target}/resend-now', [SocialPostStatusController::class, 'resendNow'])->name('targets.resend_now');

                Route::get('/subreddits', [RedditSubredditController::class, 'index'])->name('subreddits.index');
                Route::post('/subreddits', [RedditSubredditController::class, 'store'])->name('subreddits.store');
                Route::post('/subreddits/{subreddit}/approve', [RedditSubredditController::class, 'approve'])->name('subreddits.approve');
                Route::delete('/subreddits/{subreddit}', [RedditSubredditController::class, 'destroy'])->name('subreddits.destroy');
            });
        });
    });

    Route::post('/posts/upload-image', [PostController::class, 'uploadImage']);
    Route::get('/posts/data', [PostController::class, 'getPostsData'])->name('posts.data');

    Route::get('/comments/data', [CommentController::class, 'getCommentsData'])->name('comments.data');

});

// IndexNow ownership proof: https://yourdomain.com/{INDEXNOW_KEY}.txt
Route::get('/{key}.txt', function ($key) {
    $configured = config('site.indexnow_key');
    abort_unless($configured && hash_equals($configured, $key), 404);
    return response($configured, 200)->header('Content-Type', 'text/plain');
})->where('key', '[A-Za-z0-9\-]{8,128}');

// Frontend Pages Routes
Route::name('frontend.')->group(function () {
    Route::get('/', [FrontendHomeController::class, 'home'])->name('home');
    // Route::get('/posts/{slug?}', [FrontendHomeController::class, 'postDetail'])->name('post.details');
    // Route::get('/news/{category?}/{post?}', [FrontendHomeController::class, 'postDetail'])->name('post.details');
    // Route::get('/category/{slug}', [FrontendHomeController::class, 'category'])->name('category');
    Route::get('/news', [FrontendHomeController::class, 'postDetail'])->name('news.index');

    // Crawlable, server-rendered list of every published article (plain <a> links + real pagination)
    Route::get('/archive', [PageController::class, 'archive'])->name('archive');
    Route::get('/us-holiday-calendar', [PageController::class, 'holidays'])->name('holidays');
    Route::get('/author/{id}/{slug?}', [\App\Http\Controllers\Frontend\AuthorController::class, 'show'])->whereNumber('id')->name('author');

    // Static SEO pages: About, Contact, Privacy Policy, Terms of Service
    Route::get('/about', [PageController::class, 'about'])->name('about');
    Route::get('/contact', [PageController::class, 'contact'])->name('contact');
    Route::post('/contact', [PageController::class, 'contactSubmit'])->name('contact.submit');
    Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
    Route::get('/terms-of-service', [PageController::class, 'terms'])->name('terms');

    Route::get('/news/{category}', [FrontendHomeController::class, 'postDetail'])->name('news.category');

    Route::get('/news/{category}/{post}', [FrontendHomeController::class, 'postDetail'])->name('news.show');
    Route::post('/newsletter/store', [FrontendHomeController::class, 'newsletterStore'])->name('newsletter.store');

    // Sports: live scores, standings, schedules, rosters (data from ESPN, cached)
    Route::prefix('sports')->name('sports.')->group(function () {
        $c = \App\Http\Controllers\Frontend\SportsController::class;
        Route::get('/', [$c, 'hub'])->name('hub');
        Route::get('/live', [$c, 'live'])->name('live');
        Route::get('/_debug', [$c, 'debug'])->middleware('auth')->name('debug');
        Route::get('/{league}/standings', [$c, 'standings'])->name('standings');
        Route::get('/{league}/schedule', [$c, 'schedule'])->name('schedule');
        Route::get('/{league}/teams', [$c, 'teams'])->name('teams');
        Route::get('/{league}/teams/{teamSlug}', [$c, 'team'])->name('team');
        Route::get('/{league}/match/{slugId}/{tab?}', [$c, 'match'])->name('match');
        Route::get('/{slug}', [$c, 'show'])->name('show');
    });

    // RSS feed
    Route::get('/feed.xml', [\App\Http\Controllers\Frontend\FeedController::class, 'index'])->name('feed');
});

    // SEO sitemaps
    Route::get('/sitemap.xml', [\App\Http\Controllers\Frontend\SitemapController::class, 'index'])->name('sitemap.index');
    Route::get('/news-sitemap.xml', [\App\Http\Controllers\Frontend\SitemapController::class, 'news'])->name('sitemap.news');


//Artisan Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/clear-cache', function () {
        Artisan::call('cache:clear');
        return "Application cache cleared!";
    })->name('clear.cache');

    Route::get('/clear-config', function () {
        Artisan::call('config:clear');
        return "Configuration cache cleared!";
    })->name('clear.config');

    Route::get('/clear-view', function () {
        Artisan::call('view:clear');
        return "View cache cleared!";
    })->name('clear.view');

    Route::get('/clear-route', function () {
        Artisan::call('route:clear');
        return "Route cache cleared!";
    })->name('clear.route');

    Route::get('/clear-optimize', function () {
        Artisan::call('optimize:clear');
        return "Optimization cache cleared!";
    })->name('clear.optimize');
});
