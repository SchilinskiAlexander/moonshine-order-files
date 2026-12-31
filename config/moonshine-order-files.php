<?php

declare(strict_types=1);

return [
    /*
    | Speicherort der Dateien (nicht öffentlich, Download nur über den Shop).
    */
    'disk' => env('ORDER_FILES_DISK', 'local'),
    'directory' => 'order-files',

    /*
    | Download erst nach Zahlungseingang erlauben.
    */
    'require_paid' => true,

    /*
    | Downloads nur im Kundenkonto: Download nur angemeldet und nur für den
    | Besteller, Mails enthalten statt Datei-Links einen Link ins Konto.
    */
    'account_only' => false,

    /*
    | Optionale Grenzen je Datei: maximale Downloads und Gültigkeit in Tagen
    | ab Lieferung (null = unbegrenzt).
    */
    'max_downloads' => null,
    'expires_after_days' => null,

    /*
    | Nach Ablauf: Der Admin kann eine Datei für weitere `reactivate_days` Tage
    | freischalten, solange sie noch nicht gelöscht ist. `delete_after_days` Tage
    | nach dem regulären Ablauf löscht `order-files:prune` (täglich) Datei und
    | Eintrag (null = nie löschen).
    */
    'reactivate_days' => 30,
    'delete_after_days' => null,

    /*
    | Erlaubte Dateiendungen beim Hochladen und maximale Größe in KB.
    */
    /*
    | Korrekturabzug: Speicherordner (auf `disk`), maximale Dateigröße in KB und
    | Empfänger der Antworten (leer = moonshine-shop.mail.admin_address).
    */
    'proofs' => [
        'directory' => 'order-proofs',
        'max_size_kb' => 20480,
        'notify_address' => env('ORDER_PROOFS_NOTIFY_EMAIL'),
    ],

    'allowed_extensions' => ['zip', 'rar', '7z', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'psd', 'pdf', 'txt', 'html', 'css'],
    'max_size_kb' => 204800,
];
