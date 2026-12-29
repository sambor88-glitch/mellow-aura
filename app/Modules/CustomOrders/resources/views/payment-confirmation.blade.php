@php
    $number = '<strong class="font-medium select-all">'.e($order->number).'</strong>';
@endphp
<x-shared::layout title="Płatność za zamówienie indywidualne | MellowAura" :noindex="true">
    {{-- The kiln glow grows from the middle and the ✓ draws itself (mellowaura-design, „Żar potwierdzenia”). --}}
    <div class="relative overflow-hidden">
    @if ($paid)
        <div aria-hidden="true" class="pointer-events-none absolute top-[40%] left-1/2 -mt-[55vmax] -ml-[55vmax] size-[110vmax] animate-[auraGlow_2.4s_var(--ease-clay)_both] rounded-full bg-[radial-gradient(circle,#F2C39A_0%,#E4A58C_20%,rgb(214_163_156/.4)_38%,rgb(214_163_156/0)_62%)] blur-[30px]"></div>
    @endif
    <div class="relative mx-auto max-w-[1000px] animate-ma-view px-[clamp(18px,4vw,48px)] pt-14 pb-24 text-center">
        <div class="pt-10 pb-5">
            @if ($paid)
                <svg aria-hidden="true" viewBox="0 0 108 108" class="mx-auto mb-[26px] size-[108px] fill-none stroke-ink">
                    <circle cx="54" cy="54" r="50" stroke-width="1.5" class="animate-[auraDraw_1.1s_var(--ease-clay)_.3s_forwards] [stroke-dasharray:320] [stroke-dashoffset:320]"/>
                    <path d="M34 56 l14 14 l27 -30" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="animate-[auraDraw_.6s_var(--ease-clay)_1.1s_forwards] [stroke-dasharray:80] [stroke-dashoffset:80]"/>
                </svg>
            @endif
            <h1 class="mb-5 animate-[auraBlurIn_1.2s_var(--ease-clay)_.6s_both] font-serif text-[length:clamp(48px,7vw,104px)] leading-[.92] font-light tracking-[-0.03em] text-balance">
                {{ match (true) { $paid => 'Dziękuję, zaczynam', $awaited => 'Czekam na Twoją wpłatę', default => 'Czekam na potwierdzenie płatności' } }}
            </h1>
            <p class="mx-auto mb-8 max-w-[50ch] text-[17px] leading-[1.7] text-lead">
                @if ($paid)
                    Wpłata {!! $number !!} ({{ $order->money($order->total_gross) }}) doszła. Potwierdzenie przyjdzie na {{ $order->email }}.
                @elseif ($awaited)
                    Zamówienie {!! $number !!} zapisane{{ $order->payment_due_at ? ', na wpłatę czekam do '.$order->payment_due_at->locale('pl')->isoFormat('ddd[.] D MMMM, HH:mm') : '' }}.
                    Gdy ją zobaczę, zaczynam pracę, a potwierdzenie przyjdzie na {{ $order->email }}.
                @else
                    Czekam, aż bank potwierdzi wpłatę {!! $number !!}. Zwykle trwa to kilka sekund.
                    <a href="{{ route('custom-orders.payment.confirmation') }}" class="mt-2 block text-graphite underline underline-offset-4 hover:text-ink">Sprawdź jeszcze raz</a>
                @endif
            </p>
            @if ($awaited)
                @include('checkout::transfer-details', ['order' => $order])
            @endif
            <x-shared::button href="{{ route('home') }}" variant="secondary">Wracam na stronę</x-shared::button>
        </div>
    </div>
    </div>
</x-shared::layout>
