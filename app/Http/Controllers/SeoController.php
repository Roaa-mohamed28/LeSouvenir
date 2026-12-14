<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Services\StoreSettingsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * SeoController — خدمة صفحات الـ SPA مع SSR fallback للزواحف،
 * بالإضافة إلى sitemap.xml و robots.txt و llms.txt و MCP server card و HTTP 404 حقيقي.
 */
class SeoController extends Controller
{
    public function __construct(private readonly StoreSettingsService $settings)
    {
    }

    /**
     * عرض تطبيق React مع محتوى HTML دلالي + JSON-LD + Link headers للزواحف والذكاء الاصطناعي.
     */
    public function spa(Request $request): Response
    {
        return $this->renderSpa($request, 200);
    }

    /** مسارات غير موجودة: ترجع HTTP 404 حقيقي مع واجهة NotFound في React. */
    public function notFound(Request $request): Response
    {
        return $this->renderSpa($request, 404);
    }

    private function renderSpa(Request $request, int $status = 200): Response
    {
        $data = $this->loadSeoData();

        // Agent-native: إذا طلب العميل/الوكيل Markdown عبر Accept: text/markdown
        if ($status === 200 && $this->wantsMarkdown($request)) {
            return response($this->buildMarkdown($data), 200, [
                'Content-Type' => 'text/markdown; charset=utf-8',
                'Vary' => 'Accept',
            ]);
        }

        $response = response()->view('app', [
            'seo' => $data,
            'canonical' => $request->url(),
        ], $status);

        if ($request->path() === '/') {
            $response->headers->set(
                'Link',
                '</sitemap.xml>; rel="sitemap"; type="application/xml", '
                .'</llms.txt>; rel="alternate"; type="text/markdown", '
                .'</.well-known/mcp/server-card.json>; rel="service-desc"; type="application/json"'
            );
        }

        $response->headers->set('Vary', 'Accept');

        return $response;
    }

    /** robots.txt ديناميكي مع Content-Signal ورابط Sitemap. */
    public function robots(): Response
    {
        $sitemapUrl = url('/sitemap.xml');
        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            'Content-Signal: ai-train=yes, search=yes, ai-input=yes',
            '',
            'User-agent: GPTBot',
            'Allow: /',
            '',
            'User-agent: ClaudeBot',
            'Allow: /',
            '',
            'User-agent: PerplexityBot',
            'Allow: /',
            '',
            'User-agent: Google-Extended',
            'Allow: /',
            '',
            "Sitemap: {$sitemapUrl}",
            '',
        ]);

        return response($content, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /** sitemap.xml ديناميكي لجميع الصفحات والمنتجات والمجموعات. */
    public function sitemap(): Response
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => url('/shop'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => url('/collections'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => url('/about'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => url('/contact'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => url('/faq'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => url('/privacy-policy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => url('/refund-policy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => url('/shipping-policy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => url('/terms'), 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        try {
            Product::select(['slug', 'updated_at'])->orderByDesc('updated_at')->limit(500)->get()
                ->each(function ($p) use (&$urls) {
                    $urls[] = [
                        'loc' => url('/products/'.$p->slug),
                        'lastmod' => $p->updated_at?->toAtomString(),
                        'priority' => '0.8',
                        'changefreq' => 'weekly',
                    ];
                });

            Collection::where('is_visible', true)->select(['slug', 'updated_at'])->get()
                ->each(function ($c) use (&$urls) {
                    $urls[] = [
                        'loc' => url('/collections/'.$c->slug),
                        'lastmod' => $c->updated_at?->toAtomString(),
                        'priority' => '0.7',
                        'changefreq' => 'weekly',
                    ];
                });

            Category::where('is_archived', false)->select(['slug', 'updated_at'])->get()
                ->each(function ($cat) use (&$urls) {
                    $urls[] = [
                        'loc' => url('/categories/'.$cat->slug),
                        'lastmod' => $cat->updated_at?->toAtomString(),
                        'priority' => '0.7',
                        'changefreq' => 'weekly',
                    ];
                });
        } catch (\Throwable) {
            // إذا لم تكن الجداول مهيأة بعد، نكتفي بالصفحات الثابتة
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.e($u['loc'])."</loc>\n";
            if (! empty($u['lastmod'])) {
                $xml .= '    <lastmod>'.e($u['lastmod'])."</lastmod>\n";
            }
            $xml .= '    <changefreq>'.e($u['changefreq'])."</changefreq>\n";
            $xml .= '    <priority>'.e($u['priority'])."</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    /** llms.txt مطابق لمعيار llmstxt.org لتعريف نماذج الذكاء الاصطناعي بالبراند والمنتجات. */
    public function llms(): Response
    {
        $data = $this->loadSeoData();

        return response($this->buildMarkdown($data), 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
        ]);
    }

    /** MCP Server Card (/.well-known/mcp/server-card.json) لاكتشاف الـ API العام بواسطة الوكلاء. */
    public function mcpServerCard(): Response
    {
        $card = [
            'name' => 'Le Souvenir Storefront API',
            'version' => '1.0.0',
            'description' => 'Luxury handcrafted scented candles, wax melts, ceramic burners, and gift sets in Egypt.',
            'homepage' => url('/'),
            'transport' => [
                'type' => 'http-rest',
                'baseUrl' => url('/api/v1'),
            ],
            'capabilities' => [
                'tools' => [
                    [
                        'name' => 'list_products',
                        'description' => 'Browse and search Le Souvenir candles, wax melts, burners, and gift sets.',
                        'endpoint' => url('/api/v1/products'),
                        'method' => 'GET',
                    ],
                    [
                        'name' => 'list_featured_products',
                        'description' => 'Retrieve featured Le Souvenir products.',
                        'endpoint' => url('/api/v1/products/featured'),
                        'method' => 'GET',
                    ],
                    [
                        'name' => 'list_collections',
                        'description' => 'Retrieve curated candle collections.',
                        'endpoint' => url('/api/v1/collections'),
                        'method' => 'GET',
                    ],
                    [
                        'name' => 'get_store_settings',
                        'description' => 'Retrieve store contact details, delivery options, and policies.',
                        'endpoint' => url('/api/v1/store/settings'),
                        'method' => 'GET',
                    ],
                ],
            ],
        ];

        return response(json_encode($card, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), 200, [
            'Content-Type' => 'application/json; charset=utf-8',
        ]);
    }

    private function wantsMarkdown(Request $request): bool
    {
        $accept = strtolower((string) $request->header('Accept', ''));

        return str_contains($accept, 'text/markdown') || str_contains($accept, 'text/x-markdown');
    }

    private function loadSeoData(): array
    {
        $store = [
            'contact' => [
                'phone' => '01012345678',
                'whatsapp' => '01012345678',
                'instagram' => 'lesouvenir',
                'facebook' => 'lesouvenir',
                'tiktok' => 'lesouvenir',
            ],
            'homepage' => [
                'heading' => 'Scent the Moment',
                'description' => 'Handcrafted wax melts, candles, burners, tealights, and gift rituals designed to make your home feel personal, warm, and remembered.',
            ],
        ];
        $products = collect();
        $categories = collect();

        try {
            $all = $this->settings->all();
            $store = array_replace_recursive($store, $all);

            $products = Product::with('category:id,name,slug')
                ->orderByDesc('is_featured')
                ->orderByDesc('created_at')
                ->limit(12)
                ->get(['id', 'category_id', 'name', 'slug', 'subtitle', 'description', 'price', 'image', 'stock_quantity']);

            $categories = Category::where('is_archived', false)
                ->orderBy('name')
                ->get(['id', 'name', 'slug']);
        } catch (\Throwable) {
            // fallback آمن قبل الترحيل أو أثناء الاختبارات
        }

        $socialLinks = [];
        if (! empty($store['contact']['instagram'])) {
            $socialLinks[] = 'https://www.instagram.com/'.ltrim((string) $store['contact']['instagram'], '@');
        }
        if (! empty($store['contact']['facebook'])) {
            $socialLinks[] = 'https://www.facebook.com/'.ltrim((string) $store['contact']['facebook'], '@');
        }
        if (! empty($store['contact']['tiktok'])) {
            $socialLinks[] = 'https://www.tiktok.com/@'.ltrim((string) $store['contact']['tiktok'], '@');
        }

        return [
            'store' => $store,
            'products' => $products,
            'categories' => $categories,
            'socialLinks' => $socialLinks,
        ];
    }

    private function buildMarkdown(array $data): string
    {
        $store = $data['store'];
        $contact = $store['contact'] ?? [];
        $desc = $store['homepage']['description'] ?? 'Hand-poured luxury scented candles, wax melts, and home fragrance in Egypt.';

        $lines = [
            '# Le Souvenir',
            '',
            "> {$desc}",
            '',
            'Le Souvenir is an Egyptian handcrafted home fragrance brand specializing in luxury scented candles, soy wax melts, ceramic burners, tealights, and curated gift sets with nationwide delivery across Egypt.',
            '',
            '## Key Pages',
            '- [Home]('.url('/').'): Brand overview and featured scented candles.',
            '- [Shop All Candles & Wax Melts]('.url('/shop').'): Full catalog with category and scent filters.',
            '- [Curated Collections]('.url('/collections').'): Seasonal and signature collections.',
            '- [About Le Souvenir]('.url('/about').'): Our craft, natural wax ingredients, and story.',
            '- [Contact Us]('.url('/contact').'): Customer support, phone, WhatsApp, and social channels.',
            '- [FAQ]('.url('/faq').'): Ordering, shipping across Egypt, and candle care.',
            '- [Shipping Policy]('.url('/shipping-policy').')',
            '- [Refund Policy]('.url('/refund-policy').')',
            '- [Privacy Policy]('.url('/privacy-policy').')',
            '- [Terms & Conditions]('.url('/terms').')',
            '',
        ];

        if ($data['categories']->isNotEmpty()) {
            $lines[] = '## Categories';
            foreach ($data['categories'] as $cat) {
                $lines[] = "- [{$cat->name}](".url('/categories/'.$cat->slug).')';
            }
            $lines[] = '';
        }

        if ($data['products']->isNotEmpty()) {
            $lines[] = '## Featured Products';
            foreach ($data['products'] as $p) {
                $subtitle = $p->subtitle ? " — {$p->subtitle}" : '';
                $lines[] = "- [{$p->name}](".url('/products/'.$p->slug).") ({$p->price} EGP){$subtitle}";
            }
            $lines[] = '';
        }

        $lines[] = '## Contact & Social';
        if (! empty($contact['phone'])) {
            $lines[] = "- Phone: {$contact['phone']}";
        }
        if (! empty($contact['whatsapp'])) {
            $lines[] = "- WhatsApp: {$contact['whatsapp']}";
        }
        foreach ($data['socialLinks'] as $url) {
            $lines[] = "- {$url}";
        }
        $lines[] = '';

        return implode("\n", $lines);
    }
}
