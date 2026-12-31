<?php

declare(strict_types=1);

return [
    'title' => 'Order files',
    'mail_heading' => 'Your files',
    'mail_hint' => 'You can also find the files on your order page at any time.',
    'mail_account' => '{1} Your file is ready for download in your customer account.|[2,*] Your :count files are ready for download in your customer account.',
    'mail_account_link' => 'Go to the order in my account',
    'account_hint' => 'You download your files in your customer account.',
    'expires' => 'Download available until :date',
    'unavailable' => [
        'unpaid' => 'Download available once payment has been received.',
        'limit' => 'The maximum number of downloads has been reached.',
        'expired' => 'No longer available for download.',
    ],
    'admin' => [
        'file' => 'File',
        'name' => 'Display name',
        'name_hint' => 'Leave empty to use the file name.',
        'size' => 'Size',
        'created_at' => 'Uploaded',
        'download_count' => 'Downloads',
        'availability' => 'For customer',
        'available_until' => 'Download available until :date',
        'available_unlimited' => 'unlimited',
        'expired' => 'Download expired on :date',
        'expired_deletes' => 'Download expired on :date · file will be deleted on :deletes',
        'reactivate' => 'Unlock for customer',
        'reactivated' => 'The file is unlocked for the customer again until :date.',
        'reactivate_unavailable' => 'This file can no longer be unlocked.',
    ],
];
