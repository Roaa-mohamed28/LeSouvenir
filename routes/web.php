<?php

use Illuminate\Support\Facades\Route;

// الصفحة الرئيسية — تُقدَّم الـReact SPA من Laravel نفسه
Route::get('/', fn () => view('app'));

// SPA fallback — الروابط العميقة (/shop, /product/..., /admin/...) تصل إلى الـSPA.
// يُستثنى /api و /storage و /up من الـcatch-all حتى لا تتغير دلالاتها
// (الـAPI يحتفظ بـ404 JSON، والملفات تبقى تخدم مباشرة، و/up يبقى health check).
Route::get('/{path}', fn () => view('app'))
    ->where('path', '^(?!api($|/)|storage/|up).*');
