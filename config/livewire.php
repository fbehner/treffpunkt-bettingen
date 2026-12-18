<?php

// Nur Abweichungen vom Livewire-Standard (übrige Werte aus dem Paket).
return [

    // Dateiablage im Projektbereich: grössere Dateien zulassen (40 MB statt 12 MB).
    // Die PHP-Grenzen upload_max_filesize / post_max_size des Hostings gelten zusätzlich.
    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'max:40960'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 10,
        'cleanup' => true,
    ],

];
