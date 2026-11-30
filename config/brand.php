<?php
// config/brand.php
// Fonte única de verdade para identidade da marca, domínio, contactos e SEO (White-Label).
// Permite sobrescrever valores base via .env sem alterar templates nem lógica de negócio.

require_once __DIR__ . '/env.php';

if (!function_exists('tt_brand_config')) {
    function tt_brand_config(): array
    {
        static $config = null;
        if ($config !== null) {
            return $config;
        }

        $url = rtrim(tt_env('APP_URL', 'https://toptop.pt'), '/');
        if ($url === '') {
            $url = 'https://toptop.pt';
        }
        $domain = (string)(parse_url($url, PHP_URL_HOST) ?: 'toptop.pt');

        $verificationsEnv = trim(tt_env('GOOGLE_SITE_VERIFICATION', ''));
        if ($verificationsEnv !== '') {
            $googleVerifications = array_values(array_filter(
                array_map('trim', explode(',', $verificationsEnv)),
                static fn(string $v): bool => $v !== ''
            ));
        } else {
            $googleVerifications = [
                'Ojp_OX708v7vUvpub0aHPKnx1XKHF7sn86EpICZcMh4',
                'Q3I4uZFr6bLSBI6UCuPvydE0sXvWaH_6st--lc0tT8I',
            ];
        }

        $config = [
            'name'             => 'TopTop',
            'legal_name'       => 'TopTop Clothing Store',
            'slug'             => 'toptop',
            'url'              => $url,
            'domain'           => $domain,
            'locale'           => 'pt_PT',
            'lang'             => 'pt',
            'currency'         => 'EUR',
            'currency_symbol'  => '€',
            'tagline'          => 'Loja de Roupa Online',
            'description'      => 'A tua loja de moda online: roupa feminina, acessórios e peças para bebé com curadoria exclusiva. Entregas rápidas em Portugal e em toda a Europa.',
            'home_description' => 'Bem-vindo à TopTop (Top Top)! Descubra as últimas tendências em roupa de mulher, moda e acessórios. Envios rápidos para todo o país.',
            'about_fallback'   => 'O teu destino de moda preferido, onde o estilo se une ao conforto. Descobre a nossa curadoria exclusiva de moda feminina, acessórios e peças para bebé com a máxima qualidade.',
            'logo_fallback'    => '/public/assets/logo1_branco.jpg',
            'favicon'          => '/public/assets/logo1_branco.jpg',
            'email'            => 'toptopclothingstore@gmail.com',
            'noreply_email'    => 'noreply@toptop.pt',
            'mail_host'        => 'mail.toptop.pt',
            'phone_display'    => '(+351) 933 169 009',
            'phone_raw'        => '351933169009',
            'address'          => [
                'street'       => 'Edifício Chafariz, Rua dos Fontenários',
                'street_lines' => ['Edifício Chafariz', 'Rua dos Fontenários'],
                'postal_code'  => '4535-221',
                'city'         => 'Lourosa, Portugal',
                'pickup_label' => 'Edifício Chafariz, Rua dos Fontenários, Lourosa, Portugal',
            ],
            'map_embed_url'    => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3011.918137026178!2d-8.539019487734008!3d40.98327337123456!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xd247f5b2be8d2d3%3A0x221c8b982d8842cd!2sChafariz!5e0!3m2!1spt-PT!2spt!4v1757012161468!5m2!1spt-PT!2spt',
            'social'           => [
                'whatsapp'  => 'https://chat.whatsapp.com/K7IhtBOBJNtHRGysYttqnY?fbclid=PAZXh0bgNhZW0CMTEAAafGr0PtcF54B-Xs-3vTdfud9IjlLX7_8aIYPl4AbcuzcyR6YggHigJmb1gQ0g_aem_FI_fPyaedJRcm1Ctl243uA',
                'instagram' => 'https://www.instagram.com/toptop_clothingstore',
                'facebook'  => 'https://www.facebook.com/share/1AqqQZ8YmL/',
            ],
            'sku_prefix'                => 'TOPTOP',
            'google_site_verifications' => $googleVerifications,
            'shipping_free_defaults'    => [
                'country'      => 'PT',
                'region_label' => 'Portugal Continental',
                'cp_min'       => 1000,
                'cp_max'       => 8999,
            ],
            'marquee_items'             => [
                'Nova Coleção',
                'Edições Limitadas',
                'Estilo Atemporal',
                'Envios Rápidos',
                'Feito para Ti',
            ],
        ];

        return $config;
    }
}

if (!function_exists('brand')) {
    function brand(string $key, mixed $default = ''): mixed
    {
        $cursor = tt_brand_config();
        foreach (explode('.', $key) as $segment) {
            if (!is_array($cursor) || !array_key_exists($segment, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$segment];
        }
        return $cursor;
    }
}

if (!function_exists('brand_url')) {
    function brand_url(string $path = ''): string
    {
        $base = rtrim((string)brand('url', ''), '/');
        if ($path === '' || $path === '/') {
            return $base . '/';
        }
        return $base . '/' . ltrim($path, '/');
    }
}
