<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\TaxonomyController;
use App\Http\Controllers\Admin\ToolController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('directory');
})->name('home');

Route::get('/dashboard', function (Request $request) {
    return redirect()->route(
        $request->user()->isAdmin() ? 'admin.tools' : 'home',
    );
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('admin.categories');
        Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('admin.categories.destroy');
        Route::post('/tags', [TaxonomyController::class, 'storeTag'])->name('admin.tags.store');
        Route::put('/tags/{tag}', [TaxonomyController::class, 'updateTag'])->name('admin.tags.update');
        Route::delete('/tags/{tag}', [TaxonomyController::class, 'destroyTag'])->name('admin.tags.destroy');
        Route::post('/functions', [TaxonomyController::class, 'storeFunction'])->name('admin.functions.store');
        Route::put('/functions/{function}', [TaxonomyController::class, 'updateFunction'])->name('admin.functions.update');
        Route::delete('/functions/{function}', [TaxonomyController::class, 'destroyFunction'])->name('admin.functions.destroy');
        Route::get('/tools', [ToolController::class, 'index'])->name('admin.tools');
        Route::post('/tools', [ToolController::class, 'store'])->name('admin.tools.store');
        Route::get('/tools/{tool}/edit', [ToolController::class, 'edit'])->name('admin.tools.edit');
        Route::put('/tools/{tool}', [ToolController::class, 'update'])->name('admin.tools.update');
    });
});

require __DIR__.'/auth.php';
