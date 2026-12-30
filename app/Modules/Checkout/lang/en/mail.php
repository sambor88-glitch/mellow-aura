<?php

return [
    'from' => 'Kasia from MellowAura',
    'items' => [
        'text' => 'Text',
        'glaze' => 'Inside colour',
        'deviation' => 'Accepted feature',
        'subtotal' => 'Items',
        'delivery' => 'Delivery',
        'free' => 'free',
        'voucher' => 'Gift voucher',
        'due' => 'Paid by card or transfer',
        'total' => 'Total',
    ],
    'delivery' => [
        'email' => 'To :email',
        'locker' => 'Parcel locker :code',
        'locker_to_agree' => 'I’ll write to you and we’ll agree on a parcel locker',
        'courier' => 'I’ll confirm the delivery address with you before sending',
        'pickup' => 'I’ll write to you about when and where to pick it up',
    ],
    // Under the details to pay by BLIK to phone or bank transfer, by what the order is for.
    'after_transfer' => [
        'shop' => 'I’ll send your parcel once the payment arrives.',
        'pdf' => 'I’ll send the PDF once the payment arrives.',
        'workshop' => 'I’ll confirm your place by e-mail once the payment arrives.',
        'custom_order' => 'I’ll confirm by e-mail once the payment arrives.',
    ],
    // What to do next once an order expired without the money, by what it was for.
    'expired_next' => [
        'shop' => 'If you’d still like these pieces, just order them again in the shop.',
        'workshop' => 'I’m no longer holding your place at the workshop. If you’d still like to come, please book again.',
        'custom_order' => 'If you’d still like me to make it, write to me and we’ll arrange the payment again.',
    ],
    'expired_button' => ['shop' => 'See what’s in the shop', 'workshop' => 'See workshop dates'],
    'expired_voucher' => 'The voucher’s part — :amount — is back on its balance.',
    // The made-up order the panel previews the mails with.
    'sample' => [
        'product' => 'Glazed bowl',
        'variant' => 'Medium',
    ],
];
