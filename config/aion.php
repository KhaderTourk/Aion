<?php

return [

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'blueprint_model' => env('OPENAI_BLUEPRINT_MODEL', 'gpt-4o'),
    ],

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'audit_model' => env('ANTHROPIC_AUDIT_MODEL', 'claude-3-5-sonnet-20241022'),
    ],

    /*
    | LangChain / Python sidecar: POST /audit with JSON body.
    | When set, audit submissions are sent here instead of direct Anthropic from PHP.
    */
    'ai_auditor_url' => env('AION_AI_AUDITOR_URL'),
    'ai_auditor_token' => env('AION_AI_AUDITOR_TOKEN'),

    'polygon' => [
        'rpc_url' => env('POLYGON_RPC_URL', 'https://polygon-amoy.drpc.org'),
        'chain_id' => (int) env('POLYGON_CHAIN_ID', 80002),
    ],

    'escrow' => [
        'sync_interval_minutes' => (int) env('AION_ESCROW_SYNC_INTERVAL', 5),
        'allow_complete_without_escrow' => filter_var(
            env('AION_ALLOW_COMPLETE_WITHOUT_ESCROW', false),
            FILTER_VALIDATE_BOOL
        ),
    ],

    'payments' => [
        'platform_fee_usd' => (float) env('AION_PLATFORM_FEE_USD', 10),
    ],

];
