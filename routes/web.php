<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\ForkController;
use App\Http\Controllers\IdeaController;
use App\Http\Controllers\ModController;
use App\Http\Controllers\PhoneVerificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShowcaseController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FeedController::class, 'index'])->name('feed');

Route::get('/health', fn () => response()->json(['status' => 'ok']))->name('health');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/i/{ideaSlug}', [IdeaController::class, 'show'])->name('ideas.show');
Route::get('/i/{ideaSlug}/tree', [IdeaController::class, 'tree'])->name('ideas.tree');

Route::get('/trung-bay', [ShowcaseController::class, 'index'])->name('showcases.index');
Route::get('/trung-bay/tao', [ShowcaseController::class, 'create'])->middleware(['auth', 'verified', 'phone.verified'])->name('showcases.create');
Route::get('/trung-bay/{idSlug}', [ShowcaseController::class, 'show'])->name('showcases.show');

Route::middleware(['auth', 'verified', 'phone.verified'])->group(function () {
    Route::get('/phone/verify', [PhoneVerificationController::class, 'notice'])->withoutMiddleware('phone.verified')->name('phone.notice');
    Route::post('/phone/send', [PhoneVerificationController::class, 'send'])->withoutMiddleware('phone.verified')->name('phone.send');
    Route::post('/phone/verify', [PhoneVerificationController::class, 'verify'])->withoutMiddleware('phone.verified')->name('phone.verify');

    Route::get('/toi/ideas', [\App\Http\Controllers\MyIdeasController::class, 'index'])->name('ideas.mine');
    Route::get('/ideas/create', [IdeaController::class, 'create'])->name('ideas.create');
    Route::post('/ideas', [IdeaController::class, 'store'])->name('ideas.store');
    Route::get('/ideas/{idea}/edit', [IdeaController::class, 'edit'])->name('ideas.edit');
    Route::patch('/ideas/{idea}', [IdeaController::class, 'update'])->name('ideas.update');
    Route::post('/ideas/{idea}/publish', [IdeaController::class, 'publish'])->name('ideas.publish');
    Route::patch('/ideas/{idea}/progress', [IdeaController::class, 'progress'])->name('ideas.progress');
    Route::delete('/ideas/{idea}', [IdeaController::class, 'destroy'])->name('ideas.destroy');

    Route::get('/ho-so', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/ho-so', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/cai-dat', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/cai-dat/thong-bao', [SettingsController::class, 'updateNotifications'])->name('settings.notifications');
    Route::patch('/cai-dat/mat-khau', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::delete('/cai-dat/tai-khoan', [SettingsController::class, 'destroy'])->name('settings.destroy');

    Route::post('/ideas/{idea}/forks', [ForkController::class, 'store'])->name('ideas.forks.store');
    Route::get('/forks/{idea}/edit', [ForkController::class, 'edit'])->name('forks.edit');
    Route::post('/forks/{idea}/publish', [ForkController::class, 'publish'])->name('forks.publish');

    Route::put('/ideas/{idea}/votes/{criterion}', [VoteController::class, 'store'])->name('votes.store');
    Route::delete('/ideas/{idea}/votes/{criterion}', [VoteController::class, 'destroy'])->name('votes.destroy');

    Route::post('/ideas/{idea}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::patch('/comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/comments/{comment}/resolve', [CommentController::class, 'resolve'])->name('comments.resolve');

    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');

    Route::post('/trung-bay', [ShowcaseController::class, 'store'])->name('showcases.store');
    Route::get('/trung-bay/{showcase}/sua', [ShowcaseController::class, 'edit'])->name('showcases.edit');
    Route::patch('/trung-bay/{showcase}', [ShowcaseController::class, 'update'])->name('showcases.update');
    Route::delete('/trung-bay/{showcase}', [ShowcaseController::class, 'destroy'])->name('showcases.destroy');
});

Route::middleware(['auth', 'verified'])->prefix('mod')->name('mod.')->group(function () {
    Route::get('/', [ModController::class, 'index'])->name('index');
    Route::post('/ideas/{idea}/approve', [ModController::class, 'approveIdea'])->name('ideas.approve');
    Route::post('/ideas/{idea}/reject', [ModController::class, 'rejectIdea'])->name('ideas.reject');
    Route::post('/ideas/{idea}/hide', [ModController::class, 'hideIdea'])->name('ideas.hide');
    Route::post('/ideas/{idea}/restore', [ModController::class, 'restoreIdea'])->name('ideas.restore');
    Route::post('/ideas/{idea}/duplicate', [ModController::class, 'markDuplicate'])->name('ideas.duplicate');
    Route::post('/ideas/{idea}/lock', [ModController::class, 'toggleLock'])->name('ideas.lock');
    Route::post('/comments/{comment}/hide', [ModController::class, 'hideComment'])->name('comments.hide');
    Route::post('/showcases/{showcase}/hide', [ModController::class, 'hideShowcase'])->name('showcases.hide');
    Route::post('/showcases/{showcase}/restore', [ModController::class, 'restoreShowcase'])->name('showcases.restore');
    Route::post('/users/{user}/ban', [ModController::class, 'banUser'])->name('users.ban');
    Route::post('/users/{user}/unban', [ModController::class, 'unbanUser'])->name('users.unban');
    Route::post('/reports/{report}/resolve', [ModController::class, 'resolveReport'])->name('reports.resolve');
    Route::get('/mat-khau', [\App\Http\Controllers\StaffPasswordController::class, 'edit'])->name('password.edit');
    Route::patch('/mat-khau', [\App\Http\Controllers\StaffPasswordController::class, 'update'])->name('password.update');
});

require __DIR__.'/auth.php';
