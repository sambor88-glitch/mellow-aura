@use('App\Modules\Checkout\Enums\OrderStatus')
@use('App\Modules\Checkout\Enums\PaymentStatus')
@php
    $filter = 'flex min-h-11 items-center justify-center rounded-full border px-3 py-[9px] text-center text-[13px] md:inline-flex md:px-[18px]';
    $filterOn = 'border-ink bg-ink text-linen hover:text-linen';
    $filterOff = 'border-line-strong text-lead hover:border-ink hover:bg-sand hover:text-ink';
@endphp
<x-admin::layout title="Zamówienia">
    {{--
        On a phone the numbers are one row of counters, so the parcels to send start on the first screen (MA-313),
        and the counters and filters sit in an even grid instead of wrapping into ragged rows (MA-332).
    --}}
    <div class="mb-4 grid grid-cols-3 gap-2 md:mb-[30px] md:flex md:flex-wrap md:gap-4">
        @foreach ($tiles as $tile)
            <div class="flex min-w-0 flex-col items-center justify-center gap-1 rounded-[14px] border border-line bg-cream px-2 py-2.5 text-center md:block md:flex-[1_1_180px] md:rounded-[4px] md:px-[22px] md:py-5 md:text-left">
                <div class="font-serif text-[19px] leading-none tabular-nums md:text-[34px]">{{ $tile['value'] }}</div>
                <div class="text-[12.5px] text-label lowercase md:mt-1.5 md:text-[11.5px] md:tracking-[0.14em] md:uppercase">{{ $tile['label'] }}</div>
                <div class="mt-2 hidden text-[12.5px] text-hint md:block">{{ $tile['hint'] }}</div>
            </div>
        @endforeach
    </div>

    <nav aria-label="Filtry zamówień" class="mb-4 grid grid-cols-2 gap-2 md:flex md:flex-wrap md:gap-2.5">
        {{-- „Do wysłania” first and open by default: the old „Opłacone” showed the same orders under another name (MA-250). --}}
        @foreach ($filters as $option)
            <a href="{{ route('admin.orders.index', ['status' => $option['slug']]) }}" @if ($option['active']) aria-current="page" @endif class="{{ $filter }} {{ $option['active'] ? $filterOn : $filterOff }}">{{ $option['label'] }} ({{ $option['count'] }})</a>
        @endforeach
        <a href="{{ route('admin.orders.index', ['status' => 'wszystkie']) }}" @if ($allPaid) aria-current="page" @endif class="{{ $filter }} {{ $allPaid ? $filterOn : $filterOff }}">Wszystkie opłacone</a>
        <a href="{{ route('admin.orders.index', ['platnosc' => 'nieoplacone']) }}" @if ($unpaid) aria-current="page" @endif class="{{ $filter }} {{ $unpaid ? $filterOn : $filterOff }}">Nieopłacone ({{ $unpaidCount }})</a>
    </nav>

    @if ($orders->isEmpty())
        <div class="rounded-[4px] border border-dashed border-line-strong bg-linen px-7 py-10 text-center">
            <div class="mb-2 font-serif text-[22px]">Jeszcze nic tu nie ma</div>
            <p class="mx-auto max-w-[42ch] text-[13.5px] text-label">
                {{ match (true) {
                    $unpaid => 'Nie ma zamówień, które czekają na płatność albo się nie udały.',
                    $status === OrderStatus::InProgress => 'Wszystko wysłane. Nowe opłacone zamówienie pojawi się tutaj razem z adresem do wysyłki.',
                    $status !== null => 'Żadne opłacone zamówienie nie ma teraz tego statusu.',
                    default => 'Pierwsze opłacone zamówienie pojawi się tutaj razem z adresem do wysyłki i sposobem płatności.',
                } }}
            </p>
        </div>
    @else
        <div class="grid gap-2.5">
            @foreach ($orders as $order)
                @php
                    [$chip, $chipClass] = match (true) {
                        $order->payment_status === PaymentStatus::Failed => [$order->paymentLabel(), 'bg-alert text-error'],
                        $order->payment_status === PaymentStatus::Pending => [$order->payment_due_at ? 'Czeka na wpłatę do '.$order->payment_due_at->format('j.m') : 'Czeka na płatność', 'bg-linen text-label'],
                        $order->withdrawals->whereNull('handled_at')->isNotEmpty() => ['Odstąpienie od umowy', 'bg-alert text-error'],
                        $order->items->contains(fn ($item) => $item->missing_quantity > 0) => ['Problem: brak sztuki', 'bg-alert text-error'],
                        default => [$order->status->label(), $order->status->chipClass()],
                    };
                @endphp
                @php
                    // How long it has waited, and a red line once the dispatch time from the panel has passed (MA-250).
                    $waits = ! $unpaid && $order->status === OrderStatus::InProgress;
                    $late = $waits && $wait->overdue($order);
                @endphp
                <div @class(['flex flex-wrap items-center gap-3.5 rounded-[4px] border border-line bg-cream py-4 pr-[18px]', 'border-l-[3px] border-l-error pl-4' => $late, 'pl-[18px]' => ! $late])>
                    <div class="flex-none text-[12.5px] text-hint tabular-nums">
                        @if ($waits)
                            <div @class(['font-serif text-[17px] font-light', 'text-error' => $late, 'text-ink' => ! $late])>{{ $wait->label($order) }}</div>
                        @endif
                        <div>{{ $order->number }}</div>
                        <div>{{ ($order->paid_at ?? $order->created_at)->format('j.m, H:i') }}</div>
                    </div>
                    <div class="min-w-0 flex-[1_1_200px]">
                        <div class="text-[14.5px] text-ink">{{ $order->name }}</div>
                        @if ($unpaid)
                            <div class="mt-0.5 text-[12.5px] text-label">{{ $order->payment_method->label() }}</div>
                        @endif
                        <div class="mt-0.5 text-[12.5px] text-label">{{ $order->items->map(fn ($item) => $item->product_name.($item->variant_label === '' ? '' : ' ('.$item->variant_label.')').' × '.$item->quantity)->join(', ') }}</div>
                        @if ($late)
                            <div class="mt-1 text-[12.5px] text-error">Termin wysyłki minął {{ $wait->deadline($order)->format('j.m') }}</div>
                        @elseif ($waits && $wait->madeToOrder($order))
                            <div class="mt-1 text-[12.5px] text-brown">Na zamówienie — bez terminu z półki</div>
                        @endif
                    </div>
                    <div class="flex-none font-serif text-[19px] tabular-nums">{{ $order->money($order->total_gross) }}</div>
                    <span class="flex-none rounded-full px-3 py-[5px] text-[11.5px] {{ $chipClass }}">{{ $chip }}</span>
                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-11 flex-none items-center rounded-full border border-line-strong px-4 text-[12.5px] text-ink hover:border-ink hover:bg-sand-dark hover:text-ink">Szczegóły</a>
                </div>
            @endforeach
        </div>

        @if ($orders->hasPages())
            <div class="mt-6 flex justify-between gap-4 text-[13.5px]">
                @if ($orders->previousPageUrl())
                    <a href="{{ $orders->previousPageUrl() }}">← Nowsze</a>
                @else
                    <span></span>
                @endif
                @if ($orders->nextPageUrl())
                    <a href="{{ $orders->nextPageUrl() }}">Starsze →</a>
                @endif
            </div>
        @endif
    @endif
</x-admin::layout>
