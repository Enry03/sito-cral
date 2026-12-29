<?php

/*
 * Solo le voci che il sito cambia rispetto a Livewire: il resto resta come da
 * pacchetto. I video della galleria arrivano già compressi dal browser, ma
 * possono comunque pesare decine di MB (il limite del server è 128 MB).
 */
return [
    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'max:131072'], // 128 MB
        'directory' => null,
        'middleware' => 'throttle:60,1',
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 20, // minuti: un video grande su una linea lenta ci mette un po'
        'cleanup' => true,
    ],
];
