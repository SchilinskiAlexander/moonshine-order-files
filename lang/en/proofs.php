<?php

declare(strict_types=1);

return [
    'title' => 'Proof',
    'version' => 'Version :version',
    'comment' => 'Customer comment',
    'file_alt' => 'Proof :name',
    'open_pdf' => 'Open :name (PDF)',

    'status' => [
        'pending' => 'In preparation',
        'awaiting_approval' => 'Awaiting approval',
        'approved' => 'Approved',
        'changes_requested' => 'Changes requested',
    ],

    'hint' => [
        'pending' => 'We are preparing your proof and will email it to you for approval.',
        'awaiting_approval' => 'Your proof (version :version) is awaiting your approval. Production starts afterwards.',
        'approved' => 'You approved the proof. Thank you!',
        'changes_requested' => 'We are making your changes and will send you a new version.',
        'link' => 'View proof',
    ],

    'page' => [
        'title' => 'Proof for order :number',
        'pending' => 'Your proof is being prepared. You will receive an email as soon as it is ready.',
        'sent_at' => 'Sent on :date',
        'approve_heading' => 'Approve',
        'approve_intro' => 'Please check texts, spelling, colours and layout carefully.',
        'confirm' => 'I have checked the proof. After approval it will be produced exactly like this; later changes are no longer possible.',
        'approve' => 'Approve proof',
        'changes_heading' => 'Request changes',
        'changes_intro' => 'What should we change?',
        'request_changes' => 'Send change request',
        'approved' => 'Approved on :date. Thank you, we are starting production.',
        'changes_requested' => 'We have received your change request and will send you a new version.',
        'history' => 'Earlier versions',
        'back' => 'Back to order',
    ],

    'done' => [
        'approve' => 'Thank you, the proof is approved.',
        'request_changes' => 'Thank you, your change request has been sent.',
        'sent' => 'Proof version :version was sent to the customer.',
    ],

    'errors' => [
        'no_proof' => 'This order has no proof.',
        'not_sendable' => 'The proof is awaiting the customer or has already been approved.',
        'no_files' => 'Please choose at least one file.',
        'file_type' => 'Allowed are PDF, PNG, JPG and SVG.',
        'not_open' => 'This proof has already been answered.',
        'comment_required' => 'Please describe the changes you would like.',
        'confirm_required' => 'Please confirm that you have checked the proof.',
    ],

    'notes' => [
        'sent' => 'Proof version :version sent to the customer.',
        'approved' => 'Proof version :version approved by the customer.',
        'changes_requested' => 'Changes requested for proof version :version:',
    ],

    'mail' => [
        'sent' => [
            'subject' => 'Your proof for order :number',
            'heading' => 'Your proof is ready',
            'intro' => 'the proof (version :version) for your order :number is ready for review.',
            'button' => 'Review proof',
            'hint' => 'Please approve the proof or tell us what to change. Production starts only after your approval.',
        ],
        'approved' => [
            'subject' => 'Proof approved: order :number',
            'heading' => 'Proof approved',
            'intro' => ':name approved proof version :version for order :number.',
        ],
        'changes_requested' => [
            'subject' => 'Changes requested: order :number',
            'heading' => 'Changes requested for proof',
            'intro' => ':name requested changes to proof version :version for order :number.',
        ],
    ],

    'admin' => [
        'menu' => 'Proofs',
        'menu_open' => 'Proofs (:count open)',
        'none' => 'No proof for this order.',
        'order' => 'Order',
        'version' => 'Version',
        'status' => 'Status',
        'files' => 'Files',
        'sent_at' => 'Sent',
        'responded_at' => 'Answered',
        'upload' => 'Upload proof',
        'upload_hint' => 'PDF, PNG, JPG or SVG, up to :max MB per file, several allowed.',
        'message' => 'Message to the customer (optional)',
        'send' => 'Upload and send',
        'generate' => 'Generate from design and send',
        'tags' => [
            'action' => 'Action required',
            'waiting' => 'Waiting for customer',
            'all' => 'All',
        ],
    ],
];
