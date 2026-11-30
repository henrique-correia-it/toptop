<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/http.php';

if (!is_admin_manager()) {
    json_response(['rua' => '', 'cp' => '', 'localidade' => '']);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/brand.php';
require_once __DIR__ . '/../config/footer_functions.php';

json_response([
    'rua'        => getFooterText('morada_rua', (string)brand('address.street')),
    'cp'         => getFooterText('morada_cp', (string)brand('address.postal_code')),
    'localidade' => getFooterText('morada_localidade', (string)brand('address.city')),
]);
