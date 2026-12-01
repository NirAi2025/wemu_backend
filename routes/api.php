<?php

use \App\Http\Controllers\Api\AnalyticsController;
use \App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ArtistController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CmsController;
use App\Http\Controllers\Api\CommonController;
use App\Http\Controllers\Api\HelpAndSupportController;
use App\Http\Controllers\Api\MasterController;
use App\Http\Controllers\Api\PlayerController;
use App\Http\Controllers\Api\SongController;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;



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

Route::controller(AuthController::class)->group(function () {
    Route::post('/signup', 'signup')->name('signup');
    Route::post('/login', 'login')->name('login');
    Route::post('/login/verification', 'loginVerification')->name('login.verification');
    Route::post('/resend-otp', 'resendOtp')->name('resend.otp');
    Route::post('/login-email', 'loginViaEmail')->name('login-email');
    Route::post('/logout', 'logout')->name('logout');
    Route::post('/forgot/password', 'forgotPassword')->name('forgot.password');
    Route::post('/change/password', 'changePassword')->name('change.password');
    Route::post('/reset/password', 'resetPassword')->name('reset.password');

    Route::post('/forgot/pin', 'forgotPin')->name('forgot.pin');
    Route::post('/verify/pin', 'verifyPin')->name('verify.pin');
    Route::post('/change/pin', 'changePin')->name('change.pin');

    Route::post('/category/list', 'categoryList')->name('category.list');
    Route::get('/service/frequency/list', 'serviceFrequencyList')->name('service.frequency.list');
    Route::get('/setting', 'setting')->name('setting');
    Route::get('/feature', 'feature')->name('feature');
    Route::get('/cms', 'cms')->name('cms');
    Route::get('/faq', 'faq')->name('faq');
    Route::post('/contact-us', 'contactUs')->name('contact.us');
    Route::post('/social-login', 'socialLogin')->name('social.login');
});
Route::controller(CmsController::class)->group(function () {
    Route::get('/pages', 'cmsPages')->name('pages');
});

Route::controller(CommonController::class)->group(function () {
    Route::match(['get', 'post'], '/get-error', 'getError')->name('get.error');
    Route::match(['get', 'post'], '/common/get-error', 'getError')->name('common.get-error');
});

Route::controller(MasterController::class)->group(function () {
    Route::get('/albums', 'albums')->name('albums');
    Route::get('/genres', 'genres')->name('genres');
    Route::post('/song/increase-play-count/{id}', 'songsCountIncrease')->name('song.increase-play-count');
    Route::get('/songs-by-album/{albumId}', 'songsByAlbum')->name('songs.by.album');
    Route::get('/songs-by-genre/{genreId}', 'songsByGenre')->name('songs.by.genre');
});
Route::controller(SubscriptionController::class)->group(function () {
    Route::get('/subscriptions', 'subscriptions')->name('subscriptions');
});

Route::middleware('auth.optional:api')->controller(ArtistController::class)->group(function () {
    Route::get('/artists', 'artists')->name('artists');
    Route::get('/artist/details/{id}', 'artistDetails')->name('artist.details');
    Route::get('/artist/songs/{id}', 'artistSongs')->name('artist.songs');
    Route::get('/artist/albums/{id}', 'artistAlbums')->name('artist.albums');
});

Route::middleware('auth.optional:api')->controller(PlayerController::class)->group(function () {
    Route::get('/player/queue', 'playerQueue')->name('player.queue');
});

Route::middleware('auth:api')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('user.dashboard');
    Route::get('/dashboard/section-details', [DashboardController::class, 'sectionDetails'])->name('user.dashboard.sectionDetails');
    Route::get('/artist/analytics/streams', [AnalyticsController::class, 'artistStreamsChart'])->name('artist.analytics.streams');

    // Route::controller(UserController::class)->group(function () {
    //     Route::post('/user/list', 'userList')->name('user.list');
    //     Route::get('/user/get/profile', 'profileDetails')->name('user.get.profile');
    //     Route::post('/user/update/profile', 'updateProfile')->name('user.update.profile');
    //     Route::post('/user/income/add', 'userIncomeAdd')->name('user.income.add')->middleware('CheckSubscription');
    //     Route::post('/user/income/recurring/stop', 'userIncomeRecurringStop')->name('user.income.recurring.stop');
    //     Route::post('/user/income/list', 'userIncomeList')->name('user.income.list');
    //     Route::post('/user/income/delete', 'userIncomeDelete')->name('user.income.delete');
    //     Route::post('/user/item/add', 'userItemAdd')->name('user.item.add')->middleware('CheckSubscription');
    //     Route::post('/user/item/list', 'userItemList')->name('user.item.list');
    //     Route::post('/user/item/delete', 'userItemDelete')->name('user.item.delete');
    //     Route::post('/user/item/image/delete', 'userItemImageDelete')->name('user.item.delete');
    //     Route::post('/user/expense/add', 'userExpenseAdd')->name('user.expense.add')->middleware('CheckSubscription');
    //     Route::post('/user/expense/recurring/stop', 'userExpenseRecurringStop')->name('user.expense.recurring.stop');
    //     Route::post('/user/expense/delete', 'userExpenseDelete')->name('user.expense.delete');
    //     Route::post('/user/expense/list', 'userExpenseList')->name('user.expense.list');
    //     Route::post('/user/budget/add', 'userBudgetAdd')->name('user.budget.add')->middleware('CheckSubscription');
    //     Route::post('/user/budget/recurring/stop', 'userBudgetRecurringStop')->name('user.budget.recurring.stop');
    //     Route::post('/user/budget/delete', 'userBudgetDelete')->name('user.budget.delete');
    //     Route::post('/user/budget/list', 'userBudgetList')->name('user.budget.list');
    //     Route::post('/user/goal/add', 'userGoalAdd')->name('user.goal.add')->middleware('CheckSubscription');
    //     Route::post('/user/goal/delete', 'userGoalDelete')->name('user.goal.delete');
    //     Route::post('/user/goal/list', 'userGoalList')->name('user.goal.add');
    //     Route::post('/user/statistics', 'userStatistics')->name('user.statistics');
    //     Route::post('/user/goal/mark', 'userGoalMark')->name('user.goal.mark');
    //     Route::post('/user/task/mark', 'userTaskMark')->name('user.task.mark');
    //     Route::post('/user/task/delete', 'userTaskDelete')->name('user.task.delete');
    //     Route::post('/user/notification/list', 'userNotificationList')->name('user.notification.list');
    //     Route::post('/user/notification/delete', 'userNotificationDelete')->name('user.notification.delete');
    //     Route::get('/user/subscription/list', 'userSubscriptionList')->name('user.subscription.list');

    //     Route::post('/user/subscription/purchase', 'userSubscriptionPurchase')->name('user.subscription.purchase');
    //     Route::post('/user/subscription/response', 'userSubscriptionResponse')->name('user.subscription.response');

    //     Route::get('/coupon/list', 'couponList')->name('coupon.list');
    //     Route::get('/banner/list', 'bannerList')->name('banner.list');

    //     Route::post('/account/delete', 'deleteAccount')->name('account.delete');
    // });

    Route::controller(SubscriptionController::class)->group(function () {
        Route::post('/user/subscription/purchase', 'purchase')->name('user.subscription.purchase');
        Route::get('/user/subscription/cancel', 'cancel')->name('user.subscription.cancel');
    });
    Route::controller(AuthController::class)->group(function () {
        Route::post('/logout', 'logout')->name('logout');
        Route::get('my-profile', 'myProfile')->name('my-profile');
        Route::post('update-profile', 'updateProfile')->name('update-profile');
    });
    Route::controller(MasterController::class)->group(function () {
        Route::post('/song/add-play-history/{id}', 'songsPlayed')->name('song.add-play-history');
    });
    Route::controller(UserController::class)->group(function () {
        Route::get('/recently-played', 'recentlyPlayedSongs')->name('recently.played');
        Route::get('/toggle-song-like/{songId}', 'toggleSongLike')->name('toggle.song.like');
        Route::get('/liked-songs', 'likedSong')->name('liked.songs');
        Route::get('/made-for-you', 'madeForYouSongs')->name('made.for.you');
        Route::get('/toggle-artist-follow/{artistId}', 'toggleArtistFollow')->name('toggle.artist.follow');
        Route::post('/toggle-artist-preference', 'toggleArtistPreference')->name('toggle.artist.preference');
        Route::get('/favourite-artists', 'favouriteArtists')->name('favourite.artists');
    });
    Route::controller(SongController::class)->group(function () {
        Route::post('/playlist/create-or-update', 'createUpdatePlaylist')->name('playlist.create-or-update');
        Route::get('/playlist/my-playlists', 'myPlayLists')->name('playlist.my-playlists');
        Route::get('/playlist/songs-to-add', 'songsToAdd')->name('playlist.songs-to-add');
        Route::post('/playlist/add-remove-song', 'songAddRemovePlayList')->name('playlist.add-remove-song');
        Route::get('/playlist/details/{playlistId}', 'playListDetails')->name('playlist.details');
        Route::get('/playlist/delete/{playlistId}', 'deletePlaylist')->name('playlist.delete');
        Route::post('/playlist/bulk-add-remove-song', 'bulkSongAddRemovePlayList')->name('playlist.bulk-add-remove-song');
        Route::get('/recommend-songs', 'recomendateSongs')->name('recommend.songs');
        Route::get('/radio/artist/{artistId}', 'artistRadio')->name('radio.artist');
        Route::post('/search', 'searchSongs')->name('search.songs');
        Route::get('/trending-search-items', 'trendingSearches')->name('trending.search.items');
        Route::get('/biggest-hits', 'biggestHits')->name('biggest.hits');
        Route::get('/song/skip', 'skipSong')->name('song.skip');
        Route::get('/song/details/{id}', 'songDetails')->name('song.details');
    });
    Route::controller(SubscriptionController::class)->group(function () {
        Route::get('/my-current-subscription', 'myCurrentSubscription')->name('my-current-subscription');
    });
    Route::controller(HelpAndSupportController::class)->group(function () {
        Route::get('/support-articles', 'supportArticles')->name('support.articles');
        Route::post('/raise-help', 'raiseHelp')->name('raise.help');
    });
});

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('api.stripe.webhook');

Route::post('/cron/publish-scheduled-songs', function () {

    Artisan::call('songs:publish-scheduled');

    return response()->json([
        'success' => true,
        'message' => 'Scheduled songs command executed successfully.'
    ]);
});


Route::post('/cron/publish-scheduled-albums', function () {

    Artisan::call('albums:publish-scheduled');

    return response()->json([
        'success' => true,
        'message' => 'Scheduled albums command executed successfully.'
    ]);
});

Route::get('/debug-auth', fn() => [
    'header' => request()->header('Authorization'),
    'bearer' => request()->bearerToken(),
]);
