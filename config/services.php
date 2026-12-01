<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // SEO / Analytics — todos opcionais. Sem GA_MEASUREMENT_ID definido, o
    // Google Analytics simplesmente não é carregado (nenhum script, nenhum
    // cookie de terceiros) em vez de quebrar a página.
    'google' => [
        'analytics_id' => env('GA_MEASUREMENT_ID'),
        'site_verification' => env('GOOGLE_SITE_VERIFICATION'),
    ],

    // Correios (CWS — https://cws.correios.com.br). Usuário = login do Meu
    // Correios; código de acesso = gerado em "Gestão de acesso a API's".
    'correios' => [
        'base_url' => env('CORREIOS_BASE_URL', 'https://api.correios.com.br'),
        'usuario' => env('CORREIOS_USUARIO'),
        'codigo_acesso' => env('CORREIOS_CODIGO_ACESSO'),
        'cartao_postagem' => env('CORREIOS_CARTAO_POSTAGEM'),
        'contrato' => env('CORREIOS_CONTRATO'),
        'cnpj' => env('CORREIOS_CNPJ'),
    ],

];
