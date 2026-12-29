{{-- The warning from 80% and from 100% of the limit, and the reminder to check a new year's limit. The same on „Limit
     sprzedaży” and on „Na dziś”, where link leads to the screen. --}}
@props(['summary', 'link' => false])
@use('App\Modules\SalesLimit\Enums\LimitLevel')
@use('App\Modules\Shared\Support\Money')
@php
    $over = -$summary->left();
    $level = $summary->level();
    // Past quarters are closed: there is nothing left to plan in them.
    $current = $summary->quarter->isCurrent();
@endphp
@if ($level === LimitLevel::Reached)
    <div role="note" class="mb-5 rounded-[4px] border border-l-[3px] border-error bg-alert px-[18px] py-4 text-alert-text md:px-[22px]">
        <p class="font-serif text-[20px] leading-tight">{{ $over > 0 ? 'Limit sprzedaży przekroczony o '.Money::format($over) : 'Limit sprzedaży wykorzystany co do grosza' }}</p>
        <p class="mt-2 text-[14px] leading-[1.55]">
            Sprzedaż za {{ $summary->quarter->label() }}: {{ Money::format($summary->total()) }}, limit: {{ Money::format($summary->limit) }}.
            @if ($over > 0)
                Po przekroczeniu limitu trzeba zarejestrować firmę: masz 7 dni od dnia przekroczenia na wniosek w CEIDG. Potwierdź z księgową, co i kiedy złożyć.
            @else
                Następna sprzedaż go przekroczy, a wtedy trzeba zarejestrować firmę: masz 7 dni od dnia przekroczenia na wniosek w CEIDG. Potwierdź z księgową, co dalej.
            @endif
        </p>
        @if ($link)
            <a href="{{ route('admin.sales-limit.index') }}" class="mt-1 inline-flex min-h-11 items-center text-[13px] text-alert-text underline underline-offset-4">Zobacz, co się złożyło na kwotę →</a>
        @endif
    </div>
@elseif ($level === LimitLevel::Near && $current)
    <div role="note" class="mb-5 rounded-[4px] border border-l-[3px] border-line-strong border-l-gold bg-cream px-[18px] py-4 text-graphite md:px-[22px]">
        <p class="font-serif text-[20px] leading-tight text-ink">Zbliżasz się do limitu sprzedaży: {{ $summary->percent() }}%</p>
        <p class="mt-2 text-[14px] leading-[1.55]">Do końca kwartału możesz sprzedać jeszcze za {{ Money::format($summary->left()) }}. Po przekroczeniu limitu trzeba zarejestrować firmę: jest na to 7 dni od dnia przekroczenia (wniosek w CEIDG). Potwierdź z księgową, co wybrać.</p>
        @if ($link)
            <a href="{{ route('admin.sales-limit.index') }}" class="mt-1 inline-flex min-h-11 items-center text-[13px] underline underline-offset-4">Zobacz, co się złożyło na kwotę →</a>
        @endif
    </div>
@endif
@if ($summary->limitOutdated)
    <div role="note" class="mb-5 rounded-[4px] border border-line-strong bg-linen px-[18px] py-4 text-[14px] leading-[1.55] text-graphite md:px-[22px]">
        Sprawdź limit sprzedaży na {{ $summary->quarter->year }} rok. Zmienia się razem z minimalnym wynagrodzeniem, a ja liczę jeszcze według poprzedniego: {{ Money::format($summary->limit) }}.
        <a href="{{ route('admin.sales-limit.index') }}#nowy-limit" class="inline-flex min-h-11 items-center text-[13px] underline underline-offset-4">Wpisz nowy limit →</a>
    </div>
@endif
