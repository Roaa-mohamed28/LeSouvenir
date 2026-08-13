<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | بعد دمج الـReact داخل Laravel (تطبيق واحد بنطاق واحد) لا توجد أي طلبات
    | cross-origin — الـSPA والـAPI على نفس الأصل تمامًا. لذلك تُترك allowed_origins
    | فارغة (أرفع مستوى إغلاق: لا يُسمح بأي origin خارجي إطلاقًا، ولا credentials).
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
