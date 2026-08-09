<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | 🔒 أمان: لا `*` مع credentials أبدًا. يُسمح فقط بـorigins المطلوبة فعليًا:
    |   - http://localhost:5173  → Vite dev server (الـFrontend React)
    |   - http://127.0.0.1:5173  → نفس الخادم عبر loopback IPv4
    |   - http://localhost:8000  → خادم Laravel نفسه (اختبارات/proxy محلي)
    |
    | أي origin آخر → يُرفض الطلب تلقائيًا (لا CORS headers).
    | عند الإنتاج: استبدل هذه القائمة بـالـdomain الفعلي للمتجر فقط.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:8000',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept', 'Authorization', 'X-Requested-With', 'X-XSRF-TOKEN'],

    'exposed_headers' => [],

    'max_age' => 0,

    // مطلوب لأن الـAuth يستخدم Bearer tokens (Authorization header) عبر origins مختلفة
    'supports_credentials' => true,

];
