@use('App\Modules\SalesLimit\Enums\LimitLevel')
@use('App\Modules\SalesLimit\Support\Quarter')
@use('App\Modules\Shared\Support\Money')
@php
    $quarter = $summary->quarter;
    $previous = $quarter->previous();
    $address = fn (Quarter $to) => route('admin.sales-limit.index', $to->isCurrent() ? [] : ['kwartal' => $to->key()]);
    $today = now(Quarter::TIMEZONE)->toDateString();
    $card = 'min-w-0 rounded-[4px] border border-line bg-cream px-[18px] py-5 md:px-[26px] md:py-7';
    $row = 'flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5 border-t border-divider py-2.5 text-[14px]';
    $save = 'w-full rounded-full bg-ink p-4 text-[14px] text-linen transition duration-300 hover:bg-rose hover:text-ink active:scale-[.97]';
    $step = 'inline-flex min-h-11 items-center rounded-full border border-line-strong px-4 text-[13px] text-ink hover:border-ink hover:bg-sand hover:text-ink';
    $summaryRow = 'flex min-h-11 cursor-pointer list-none flex-wrap items-center gap-x-4 gap-y-0.5 px-[18px] py-3 [&::-webkit-details-marker]:hidden';
@endphp
<x-admin::layout title="Limit sprzedaży" lead="Ile sprzedałaś w kwartale i ile zostało do limitu działalności nierejestrowanej — ze sklepu i spoza niego.">
    <nav aria-label="Kwartały" class="mb-5 flex flex-wrap items-center gap-2.5">
        @if ($previous)
            <a href="{{ $address($previous) }}" class="{{ $step }}">← {{ $previous->label() }}</a>
        @endif
        @unless ($quarter->isCurrent())
            <a href="{{ $address($quarter->next()) }}" class="{{ $step }}">{{ $quarter->next()->label() }} →</a>
        @endunless
    </nav>

    <x-sales-limit::notice :summary="$summary" />

    <section aria-labelledby="kwartal-tytul" class="{{ $card }} mb-6">
        <h2 id="kwartal-tytul" class="font-serif text-[23px] leading-tight">{{ $quarter->label() }} <span class="text-[14px] text-label">{{ $quarter->months() }}{{ $quarter->isCurrent() ? ' · trwa' : '' }}</span></h2>
        <p class="mt-3 text-[14px] text-lead"><span class="font-serif text-[34px] leading-none font-light text-ink tabular-nums">{{ Money::format($summary->total()) }}</span> z {{ Money::format($summary->limit) }}</p>
        <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-sand-dark" role="img" aria-label="Wykorzystane {{ $summary->percent() }}% limitu">
            <span @class(['block h-full rounded-full', 'bg-ink' => $summary->level() === LimitLevel::Safe, 'bg-gold' => $summary->level() === LimitLevel::Near, 'bg-error' => $summary->level() === LimitLevel::Reached]) style="width: {{ min(100, $summary->percent()) }}%"></span>
        </div>
        <p class="mt-2 mb-4 text-[13.5px] text-label">
            {{ $summary->percent() }}% limitu ·
            @if ($summary->left() >= 0)
                zostało {{ Money::format($summary->left()) }}
            @else
                <span class="text-error">{{ Money::format(-$summary->left()) }} ponad limit</span>
            @endif
        </p>
        <dl>
            <div class="{{ $row }}"><dt class="text-lead">Zamówienia ze sklepu <span class="text-[12.5px] text-hint">· opłacone: {{ $summary->shopOrders }}</span></dt><dd class="tabular-nums">{{ Money::format($summary->shop) }}</dd></div>
            <div class="{{ $row }}"><dt class="text-lead">Sprzedaż poza sklepem <span class="text-[12.5px] text-hint">· wpisy: {{ $sales->count() }}</span></dt><dd class="tabular-nums">{{ Money::format($summary->outside) }}</dd></div>
            @if ($quarter->isCurrent())
                <div class="{{ $row }}"><dt class="text-lead">Czeka na wpłatę <span class="text-[12.5px] text-hint">· zamówienia: {{ $summary->pendingOrders }}, jeszcze nie w sumie</span></dt><dd class="tabular-nums">{{ Money::format($summary->pending) }}</dd></div>
            @endif
        </dl>
        @if ($summary->pending > 0 && $summary->left() >= 0 && $summary->overWithPending() > 0)
            <p class="mt-2 rounded-[4px] border border-alert-line bg-alert px-4 py-3 text-[13.5px] text-alert-text">Jeśli wszystkie te wpłaty przyjdą w tym kwartale, przekroczysz limit o {{ Money::format($summary->overWithPending()) }}.</p>
        @endif
        @if ($summary->uncounted->isNotEmpty())
            <div class="mt-2 rounded-[4px] border border-alert-line bg-alert px-4 py-3 text-[13.5px] text-alert-text">
                <p>Tych zamówień nie policzyłam, bo nie mają zapisanego kursu euro. Przelicz je i dopisz niżej jako sprzedaż poza sklepem:</p>
                <ul class="mt-1.5">
                    @foreach ($summary->uncounted as $order)
                        <li><a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-11 items-center text-alert-text underline underline-offset-4">{{ $order->number }} — {{ $order->money($order->amountDue()) }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="mt-3 border-t border-divider pt-4 text-[13px] leading-[1.6] text-label">
            <p>Liczę ostrożnie: całe kwoty zamówień razem z dostawą, w dniu, w którym zostały opłacone. Voucher liczy się raz, gdy ktoś go kupi — nie wtedy, gdy nim płaci. Zamówień próbnych nie liczę.</p>
            <p class="mt-1.5">Zwrotów nie odejmuję, bo sklep nie zapisuje zwróconych kwot. Jeśli oddałaś komuś pieniądze, prawdziwa suma może być niższa — potwierdź z księgową.</p>
        </div>
    </section>

    <div id="poza-sklepem" class="mb-11 flex scroll-mt-6 flex-wrap gap-[26px]">
        <section class="min-w-0 flex-[1_1_340px] max-sm:basis-full" aria-labelledby="poza-sklepem-tytul">
            <h2 id="poza-sklepem-tytul" class="mb-3.5 font-serif text-[23px] leading-tight">Sprzedaż poza sklepem <span class="text-[14px] text-label">{{ $quarter->label() }}</span></h2>
            @if ($sales->isEmpty())
                <div class="rounded-[4px] border border-dashed border-line-strong bg-linen px-7 py-10 text-center">
                    <div class="mb-2 font-serif text-[22px]">Jeszcze nic tu nie ma</div>
                    <p class="mx-auto max-w-[42ch] text-[13.5px] text-label">Dopisz warsztaty opłacone gotówką, sprzedaż przez SumUp i wypały — one też liczą się do limitu.</p>
                </div>
            @else
                <ul class="grid gap-2.5">
                    @foreach ($sales as $sale)
                        @php($bag = $errors->getBag('sale'.$sale->id))
                        <li id="sprzedaz-{{ $sale->id }}" class="scroll-mt-6 rounded-[4px] border border-line bg-cream">
                            <details @if ($bag->any()) open @endif>
                                <summary class="{{ $summaryRow }}">
                                    <span class="text-[12.5px] text-hint tabular-nums">{{ $sale->sold_on->format('j.m.Y') }}</span>
                                    <span class="min-w-0 flex-[1_1_140px] text-[14.5px] [overflow-wrap:anywhere] text-ink">{{ $sale->description }}</span>
                                    <span class="font-serif text-[19px] tabular-nums">{{ Money::format($sale->amount) }}</span>
                                    <span class="text-[12.5px] text-brown underline underline-offset-4">Popraw</span>
                                </summary>
                                <div class="border-t border-divider px-[18px] py-4">
                                    <form method="post" action="{{ route('admin.sales-limit.sales.update', $sale) }}" novalidate data-unsaved-name="{{ $sale->description }}" class="grid gap-[13px]">
                                        @csrf
                                        @method('put')
                                        <x-shared::field name="sold_on" id="sold_on-{{ $sale->id }}" type="date" label="Dzień sprzedaży" :bag="'sale'.$sale->id" min="{{ Quarter::FIRST_DAY }}" max="{{ $today }}"
                                                         :value="$bag->any() ? (string) old('sold_on') : $sale->sold_on->toDateString()" />
                                        <x-shared::field name="amount" id="amount-{{ $sale->id }}" label="Kwota w złotych" inputmode="decimal" autocomplete="off" :bag="'sale'.$sale->id"
                                                         :value="$bag->any() ? (string) old('amount') : Money::input($sale->amount)" />
                                        <x-shared::field name="description" id="description-{{ $sale->id }}" label="Co to było" maxlength="120" autocomplete="off" :bag="'sale'.$sale->id" hint="Bez imion i nazwisk."
                                                         :value="$bag->any() ? (string) old('description') : $sale->description" />
                                        <button class="{{ $save }}">Popraw i przelicz sumę</button>
                                    </form>
                                    <x-sales-limit::delete :action="route('admin.sales-limit.sales.destroy', $sale)" label="Usuń ten wpis" :name="$sale->description" />
                                </div>
                            </details>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @php($adding = $errors->getBag('sale')->any())
        <section id="nowa-sprzedaz" class="{{ $card }} flex-[0_1_340px] scroll-mt-6 self-start max-sm:basis-full" aria-labelledby="nowa-sprzedaz-tytul">
            <h2 id="nowa-sprzedaz-tytul" class="mb-1.5 font-serif text-[23px] leading-tight">Dopisz sprzedaż</h2>
            <p class="mb-4 text-[13.5px] leading-[1.55] text-label">Tylko to, czego nie ma w zamówieniach: gotówka, SumUp, wypał. Zapisy na warsztaty i vouchery kupione na stronie liczą się same.</p>
            <form method="post" action="{{ route('admin.sales-limit.sales.store') }}" novalidate class="grid gap-[13px]">
                @csrf
                <input type="hidden" name="kwartal" value="{{ $quarter->key() }}">
                <x-shared::field name="sold_on" id="new-sale-sold-on" type="date" label="Dzień sprzedaży" bag="sale" min="{{ Quarter::FIRST_DAY }}" max="{{ $today }}"
                                 :value="$adding ? (string) old('sold_on') : ($quarter->isCurrent() ? $today : '')" />
                <x-shared::field name="amount" id="new-sale-amount" label="Kwota w złotych" inputmode="decimal" autocomplete="off" bag="sale" hint="Cała kwota, bez odejmowania kosztów."
                                 :value="$adding ? (string) old('amount') : ''" />
                <x-shared::field name="description" id="new-sale-description" label="Co to było" maxlength="120" autocomplete="off" bag="sale" hint="Np. „warsztat, 4 osoby, gotówka”. Nie wpisuj imion ani nazwisk."
                                 :value="$adding ? (string) old('description') : ''" />
                <button class="{{ $save }}">Dopisz do limitu</button>
            </form>
        </section>
    </div>

    <div id="limity" class="flex scroll-mt-6 flex-wrap gap-[26px]">
        <section class="min-w-0 flex-[1_1_340px] max-sm:basis-full" aria-labelledby="limity-tytul">
            <h2 id="limity-tytul" class="mb-1.5 font-serif text-[23px] leading-tight">Limity na kwartał</h2>
            <p class="mb-3.5 text-[13.5px] leading-[1.55] text-label">To 225% minimalnego wynagrodzenia. Każdy kwartał liczy się według limitu, który wtedy obowiązywał.</p>
            <ul class="grid gap-2.5">
                @foreach ($limits as $limit)
                    @php($bag = $errors->getBag('limit'.$limit->id))
                    <li id="limit-{{ $limit->id }}" class="scroll-mt-6 rounded-[4px] border border-line bg-cream">
                        <details @if ($bag->any()) open @endif>
                            <summary class="{{ $summaryRow }}">
                                <span class="min-w-0 flex-[1_1_140px] text-[14.5px] text-ink">od {{ $limit->valid_from->format('j.m.Y') }}</span>
                                <span class="font-serif text-[19px] tabular-nums">{{ Money::format($limit->amount) }}</span>
                                <span class="text-[12.5px] text-brown underline underline-offset-4">Popraw</span>
                            </summary>
                            <div class="border-t border-divider px-[18px] py-4">
                                <form method="post" action="{{ route('admin.sales-limit.limits.update', $limit) }}" novalidate data-unsaved-name="Limit od {{ $limit->valid_from->format('j.m.Y') }}" class="grid gap-[13px]">
                                    @csrf
                                    @method('put')
                                    <x-shared::field name="amount" id="limit-amount-{{ $limit->id }}" label="Limit na kwartał w złotych" inputmode="decimal" autocomplete="off" :bag="'limit'.$limit->id"
                                                     :value="$bag->any() ? (string) old('amount') : Money::input($limit->amount)" />
                                    <button class="{{ $save }}">Popraw limit</button>
                                </form>
                                @if ($limit->valid_from->toDateString() > Quarter::FIRST_DAY)
                                    <x-sales-limit::delete :action="route('admin.sales-limit.limits.destroy', $limit)" label="Usuń ten limit" :name="'od '.$limit->valid_from->format('j.m.Y')" />
                                @endif
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>
        </section>

        @php($adding = $errors->getBag('limit')->any())
        <section id="nowy-limit" class="{{ $card }} flex-[0_1_340px] scroll-mt-6 self-start max-sm:basis-full" aria-labelledby="nowy-limit-tytul">
            <h2 id="nowy-limit-tytul" class="mb-1.5 font-serif text-[23px] leading-tight">Nowy limit</h2>
            <p class="mb-4 text-[13.5px] leading-[1.55] text-label">Dopisz go, gdy zmieni się minimalne wynagrodzenie. Kwotę potwierdź z księgową.</p>
            <form method="post" action="{{ route('admin.sales-limit.limits.store') }}" novalidate class="grid gap-[13px]">
                @csrf
                <x-shared::field name="valid_from" id="new-limit-valid-from" type="date" label="Obowiązuje od" bag="limit" min="{{ Quarter::FIRST_DAY }}" hint="Pierwszy dzień kwartału, zwykle 1 stycznia."
                                 :value="$adding ? (string) old('valid_from') : ''" />
                <x-shared::field name="amount" id="new-limit-amount" label="Limit na kwartał w złotych" inputmode="decimal" autocomplete="off" bag="limit" hint="Np. 11137,50"
                                 :value="$adding ? (string) old('amount') : ''" />
                <button class="{{ $save }}">Dodaj limit</button>
            </form>
        </section>
    </div>
</x-admin::layout>
