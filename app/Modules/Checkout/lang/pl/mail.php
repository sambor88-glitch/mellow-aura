<?php

// The parts of the order e-mails shared by every letter; the letters themselves are templates per language.
return [
    'from' => 'Kasia z MellowAury',
    'items' => [
        'text' => 'Napis',
        'glaze' => 'Kolor wnętrza',
        'deviation' => 'Zaakceptowana cecha',
        'subtotal' => 'Produkty',
        'delivery' => 'Dostawa',
        'free' => 'gratis',
        'voucher' => 'Voucher',
        'due' => 'Dopłata',
        'total' => 'Razem',
    ],
    'delivery' => [
        'email' => 'Na adres :email',
        'locker' => 'Paczkomat :code',
        'locker_to_agree' => 'Napiszę do Ciebie i ustalimy paczkomat',
        'courier' => 'Adres dostawy potwierdzę z Tobą przed wysyłką',
        'pickup' => 'Napiszę, kiedy i gdzie możesz odebrać zamówienie',
    ],
    // Under the details to pay by BLIK to phone or bank transfer, by what the order is for.
    'after_transfer' => [
        'shop' => 'Paczkę wyślę, gdy wpłata dojdzie.',
        'pdf' => 'PDF wyślę, gdy wpłata dojdzie.',
        'workshop' => 'Zapis potwierdzę mailem, gdy wpłata dojdzie.',
        'custom_order' => 'Wpłatę potwierdzę mailem, gdy dojdzie.',
    ],
    // What to do next once an order expired without the money, by what it was for.
    'expired_next' => [
        'shop' => 'Jeśli dalej chcesz te rzeczy, zamów je jeszcze raz w sklepie.',
        'workshop' => 'Miejsce na warsztacie nie jest już dla Ciebie trzymane. Jeśli dalej chcesz przyjść, zapisz się jeszcze raz.',
        'custom_order' => 'Jeśli dalej chcesz, żebym to zrobiła, odezwij się — ustalimy wpłatę na nowo.',
    ],
    'expired_button' => ['shop' => 'Zobacz, co jest w sklepie', 'workshop' => 'Zobacz terminy warsztatów'],
    'expired_voucher' => 'Kwota z vouchera — :amount — wróciła na jego saldo.',
    // The made-up order the panel previews the mails with.
    'sample' => [
        'product' => 'Miska ze szkliwem',
        'variant' => 'Średnia',
    ],
];
