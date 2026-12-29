@inject('details', 'App\Modules\Checkout\Support\TransferDetails')
@use('App\Modules\Checkout\Enums\PaymentMethod')
{{-- How to send the money for $order: BLIK to phone or a bank transfer. The same details as the mail, so nobody has to
     switch to the inbox to pay. Each one copies with a tap. Shared with Workshops and CustomOrders (MA-359). --}}
@php
    $t = fn (string $key, array $replace = []) => __('checkout::checkout.'.$key, $replace);
    $byPhone = $order->payment_method === PaymentMethod::PhoneTransfer;
@endphp
<section aria-labelledby="transfer-title" class="glass mx-auto mb-6 w-full max-w-[480px] rounded-[24px] px-[clamp(20px,4vw,30px)] py-[26px] text-left">
    <h2 id="transfer-title" class="eyebrow mb-4">{{ $t($byPhone ? 'blik_phone_details' : 'transfer_details') }}</h2>
    @if ($byPhone)
        <p class="mb-4 text-[14.5px] leading-[1.6] text-lead">{{ $t('blik_phone_how') }}</p>
    @endif
    <dl class="grid gap-3">
        @foreach ($details->for($order) as $key => $detail)
            <div x-data="{ copied: false }" class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-line pb-3 last:border-b-0 last:pb-0">
                <dt class="w-full text-[12.5px] text-label">{{ $t($key) }}</dt>
                <dd class="min-w-0 flex-1 text-[15.5px] [overflow-wrap:anywhere] tabular-nums select-all">{{ $detail['shown'] }}</dd>
                <dd class="flex-none">
                    <button type="button" x-on:click="navigator.clipboard && navigator.clipboard.writeText(@js($detail['copy'])).then(() => { copied = true; setTimeout(() => copied = false, 2000) }, () => {})"
                            aria-label="{{ $t('copy_label', ['field' => $t($key)]) }}"
                            class="min-h-11 rounded-full border border-line-strong px-4 text-[13px] text-ink transition-colors duration-300 hover:border-ink hover:bg-sand-dark">
                        <span x-text="copied ? @js($t('copied')) : @js($t('copy'))">{{ $t('copy') }}</span>
                    </button>
                    <span x-text="copied ? @js($t('copied')) : ''" role="status" class="sr-only"></span>
                </dd>
            </div>
        @endforeach
    </dl>
    @if ($order->payment_due_at)
        <p class="mt-4 border-t border-line pt-4 text-[13.5px] leading-[1.6] text-lead">{{ $t('pay_until', ['date' => $order->payment_due_at->locale(app()->getLocale())->isoFormat('dddd, D MMMM, HH:mm')]) }}</p>
    @endif
</section>
