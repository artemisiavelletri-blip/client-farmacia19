<?php
return [
    'key'=>env('GEMINI_API_KEY',''),
    // Prezzi standard USD per milione di token; microdollari per token equivalenti.
    'models'=>[
        'gemini-3.1-flash-lite'=>['label'=>'Gemini 3.1 Flash-Lite (economico)','in'=>0.25,'out'=>1.50],
        'gemini-3.5-flash-lite'=>['label'=>'Gemini 3.5 Flash-Lite','in'=>0.30,'out'=>2.50],
    ],
    'site_url'=>'https://farmacia19.it',
];
