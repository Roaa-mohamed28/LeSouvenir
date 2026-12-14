<?php

use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

// ملفات الاكتشاف للزواحف ومحركات الذكاء الاصطناعي والوكلاء
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/llms.txt', [SeoController::class, 'llms']);
Route::get('/.well-known/mcp/server-card.json', [SeoController::class, 'mcpServerCard']);

// الصفحة الرئيسية — تُقدَّم الـReact SPA من Laravel نفسه مع SSR fallback + Link headers
Route::get('/', [SeoController::class, 'spa']);

// مسارات الـSPA المعروفة — ترجع HTTP 200
Route::get('/shop', [SeoController::class, 'spa']);
Route::get('/categories/{slug?}', [SeoController::class, 'spa'])->where('slug', '[a-zA-Z0-9\-_]+');
Route::get('/collections/{slug?}', [SeoController::class, 'spa'])->where('slug', '[a-zA-Z0-9\-_]+');
Route::get('/seasonal', [SeoController::class, 'spa']);
Route::get('/festival-drops', [SeoController::class, 'spa']);
Route::get('/products/{slug}', [SeoController::class, 'spa'])->where('slug', '[a-zA-Z0-9\-_]+');
Route::get('/cart', [SeoController::class, 'spa']);
Route::get('/wishlist', [SeoController::class, 'spa']);
Route::get('/checkout', [SeoController::class, 'spa']);
Route::get('/contact', [SeoController::class, 'spa']);
Route::get('/about', [SeoController::class, 'spa']);
Route::get('/faq', [SeoController::class, 'spa']);
Route::get('/login', [SeoController::class, 'spa']);
Route::get('/register', [SeoController::class, 'spa']);
Route::get('/profile', [SeoController::class, 'spa']);
Route::get('/privacy-policy', [SeoController::class, 'spa']);
Route::get('/refund-policy', [SeoController::class, 'spa']);
Route::get('/shipping-policy', [SeoController::class, 'spa']);
Route::get('/terms', [SeoController::class, 'spa']);
Route::get('/admin/{any?}', [SeoController::class, 'spa'])->where('any', '.*');

// أي مسار غير معروف يرجع HTTP 404 حقيقي للزواحف مع عرض صفحة NotFound في React
Route::get('/{path}', [SeoController::class, 'notFound'])
    ->where('path', '^(?!api($|/)|storage/|up).*');
