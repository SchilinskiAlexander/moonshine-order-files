<?php

declare(strict_types=1);

return [
    'title' => 'Dateien zur Bestellung',
    'mail_heading' => 'Deine Dateien',
    'mail_hint' => 'Die Dateien findest du auch jederzeit auf der Seite deiner Bestellung.',
    'mail_account' => '{1} Deine Datei steht in deinem Kundenkonto zum Download bereit.|[2,*] Deine :count Dateien stehen in deinem Kundenkonto zum Download bereit.',
    'mail_account_link' => 'Zur Bestellung in meinem Kundenkonto',
    'account_hint' => 'Deine Dateien lädst du in deinem Kundenkonto herunter.',
    'expires' => 'Download verfügbar bis :date',
    'unavailable' => [
        'unpaid' => 'Download nach Zahlungseingang verfügbar.',
        'limit' => 'Die maximale Anzahl an Downloads ist erreicht.',
        'expired' => 'Nicht mehr zum Download verfügbar.',
    ],
    'admin' => [
        'file' => 'Datei',
        'name' => 'Anzeigename',
        'name_hint' => 'Leer lassen, um den Dateinamen zu verwenden.',
        'size' => 'Größe',
        'created_at' => 'Hochgeladen',
        'download_count' => 'Downloads',
        'availability' => 'Für Kunden',
        'available_until' => 'Download verfügbar bis :date',
        'available_unlimited' => 'unbegrenzt',
        'expired' => 'Download abgelaufen am :date',
        'expired_deletes' => 'Download abgelaufen am :date · Datei wird am :deletes gelöscht',
        'reactivate' => 'Für Kunden freischalten',
        'reactivated' => 'Die Datei ist für den Kunden wieder freigeschaltet bis :date.',
        'reactivate_unavailable' => 'Diese Datei kann nicht mehr freigeschaltet werden.',
    ],
];
