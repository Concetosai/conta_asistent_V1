<?php

declare(strict_types=1);

return [
    'env' => env('SENDFACTURA_ENV', 'demo'),

    'endpoints' => [
        'demo' => [
            'stamp'  => env('SENDFACTURA_STAMP_WSDL', 'https://demo-timbrado.sendfactura.com/api-soap/timbrado/soap/Timbrado40.php?wsdl'),
            'cancel' => env('SENDFACTURA_CANCEL_WSDL', 'https://demo-timbrado.sendfactura.com/api-soap/cancelacion/soap/Cancelar.php?wsdl'),
        ],
        'prod' => [
            'stamp'  => env('SENDFACTURA_STAMP_WSDL_PROD'),
            'cancel' => env('SENDFACTURA_CANCEL_WSDL_PROD'),
        ],
    ],

    'credentials' => [
        'contrato' => env('SENDFACTURA_CONTRATO'),
        'username' => env('SENDFACTURA_USERNAME'),
        'password' => env('SENDFACTURA_PASSWORD'),
    ],

    'tipo_cfdi'    => env('SENDFACTURA_TIPO_CFDI', 'I'),
    'storage_path' => env('SENDFACTURA_STORAGE_PATH', 'sendfactura'),
];
