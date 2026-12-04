<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Proxies internos
    |--------------------------------------------------------------------------
    |
    | Redes desde las que se aceptan las cabeceras X-Forwarded-* (el ingress del
    | cluster o el proxy de Docker). Sin esto todos los visitantes comparten la
    | IP del proxy y los límites por IP se vuelven globales.
    |
    */

    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'TRUSTED_PROXIES',
        '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16',
    ))))),

    /*
    |--------------------------------------------------------------------------
    | Cloudflare
    |--------------------------------------------------------------------------
    |
    | `confiar_cf`: activar SOLO si el servidor no acepta tráfico que no venga de
    | Cloudflare (firewall o túnel). Sin activarlo, CF-Connecting-IP se cree
    | únicamente cuando la conexión llega desde un rango de Cloudflare.
    | Rangos publicados en https://www.cloudflare.com/ips/
    |
    */

    'confiar_cf' => (bool) env('TRUST_CF_CONNECTING_IP', false),

    'rangos_cloudflare' => [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ],

];
