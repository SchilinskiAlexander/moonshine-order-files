<?php

declare(strict_types=1);

return [
    'title' => 'Korrekturabzug',
    'version' => 'Version :version',
    'comment' => 'Kommentar des Kunden',
    'file_alt' => 'Korrekturabzug :name',
    'open_pdf' => ':name öffnen (PDF)',

    'status' => [
        'pending' => 'In Vorbereitung',
        'awaiting_approval' => 'Wartet auf Freigabe',
        'approved' => 'Freigegeben',
        'changes_requested' => 'Änderung gewünscht',
    ],

    'hint' => [
        'pending' => 'Wir bereiten Ihren Korrekturabzug vor und senden ihn Ihnen per E-Mail zur Freigabe.',
        'awaiting_approval' => 'Ihr Korrekturabzug (Version :version) wartet auf Ihre Freigabe. Die Produktion beginnt erst danach.',
        'approved' => 'Sie haben den Korrekturabzug freigegeben. Vielen Dank!',
        'changes_requested' => 'Wir arbeiten Ihre Änderungswünsche ein und senden Ihnen eine neue Version.',
        'link' => 'Korrekturabzug ansehen',
    ],

    'page' => [
        'title' => 'Korrekturabzug zur Bestellung :number',
        'pending' => 'Ihr Korrekturabzug wird vorbereitet. Sie erhalten eine E-Mail, sobald er bereitsteht.',
        'sent_at' => 'Gesendet am :date',
        'approve_heading' => 'Freigeben',
        'approve_intro' => 'Bitte prüfen Sie Texte, Schreibweisen, Farben und Anordnung sorgfältig.',
        'confirm' => 'Ich habe den Korrekturabzug geprüft. Nach der Freigabe wird genau so produziert; spätere Änderungen sind nicht mehr möglich.',
        'approve' => 'Korrekturabzug freigeben',
        'changes_heading' => 'Änderungen wünschen',
        'changes_intro' => 'Was sollen wir ändern?',
        'request_changes' => 'Änderungswunsch senden',
        'approved' => 'Freigegeben am :date. Vielen Dank, wir starten die Produktion.',
        'changes_requested' => 'Ihr Änderungswunsch ist bei uns eingegangen. Wir senden Ihnen eine neue Version.',
        'history' => 'Frühere Versionen',
        'back' => 'Zur Bestellung',
    ],

    'done' => [
        'approve' => 'Vielen Dank, der Korrekturabzug ist freigegeben.',
        'request_changes' => 'Vielen Dank, Ihr Änderungswunsch wurde gesendet.',
        'sent' => 'Korrekturabzug Version :version wurde an den Kunden gesendet.',
    ],

    'errors' => [
        'no_proof' => 'Diese Bestellung hat keinen Korrekturabzug.',
        'not_sendable' => 'Der Korrekturabzug wartet auf den Kunden oder ist bereits freigegeben.',
        'no_files' => 'Bitte wählen Sie mindestens eine Datei aus.',
        'file_type' => 'Erlaubt sind PDF, PNG, JPG und SVG.',
        'not_open' => 'Dieser Korrekturabzug wurde bereits beantwortet.',
        'comment_required' => 'Bitte beschreiben Sie die gewünschten Änderungen.',
        'confirm_required' => 'Bitte bestätigen Sie, dass Sie den Korrekturabzug geprüft haben.',
    ],

    'notes' => [
        'sent' => 'Korrekturabzug Version :version an den Kunden gesendet.',
        'approved' => 'Korrekturabzug Version :version vom Kunden freigegeben.',
        'changes_requested' => 'Änderung am Korrekturabzug Version :version gewünscht:',
    ],

    'mail' => [
        'sent' => [
            'subject' => 'Ihr Korrekturabzug zur Bestellung :number',
            'heading' => 'Ihr Korrekturabzug ist bereit',
            'intro' => 'der Korrekturabzug (Version :version) zu Ihrer Bestellung :number steht zur Prüfung bereit.',
            'button' => 'Korrekturabzug prüfen',
            'hint' => 'Bitte geben Sie den Abzug frei oder teilen Sie uns Ihre Änderungswünsche mit. Die Produktion beginnt erst nach Ihrer Freigabe.',
        ],
        'approved' => [
            'subject' => 'Korrekturabzug freigegeben: Bestellung :number',
            'heading' => 'Korrekturabzug freigegeben',
            'intro' => ':name hat den Korrekturabzug Version :version zur Bestellung :number freigegeben.',
        ],
        'changes_requested' => [
            'subject' => 'Änderung gewünscht: Bestellung :number',
            'heading' => 'Änderung am Korrekturabzug gewünscht',
            'intro' => ':name wünscht Änderungen am Korrekturabzug Version :version zur Bestellung :number.',
        ],
    ],

    'admin' => [
        'menu' => 'Korrekturabzüge',
        'menu_open' => 'Korrekturabzüge (:count offen)',
        'none' => 'Kein Korrekturabzug für diese Bestellung.',
        'order' => 'Bestellung',
        'version' => 'Version',
        'status' => 'Status',
        'files' => 'Dateien',
        'sent_at' => 'Gesendet',
        'responded_at' => 'Beantwortet',
        'upload' => 'Korrekturabzug hochladen',
        'upload_hint' => 'PDF, PNG, JPG oder SVG, bis :max MB je Datei, mehrere möglich.',
        'message' => 'Nachricht an den Kunden (optional)',
        'send' => 'Hochladen und senden',
        'generate' => 'Aus Gestaltung erzeugen und senden',
        'tags' => [
            'action' => 'Handlung nötig',
            'waiting' => 'Wartet auf Kunden',
            'all' => 'Alle',
        ],
    ],
];
