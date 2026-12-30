{{-- Removing asks in place first, as on „Konta”. The question takes the focus, so the keyboard does not lose its place. --}}
@props(['action', 'label', 'name'])
<div x-data="{ asking: false }" class="mt-3">
    <button type="button" x-ref="ask" x-show="! asking" x-on:click="asking = true; $nextTick(() => $refs.cancel.focus())" aria-label="{{ $label }}: {{ $name }}"
            class="inline-flex min-h-11 items-center rounded-full border border-line-strong px-4 text-[12.5px] text-lead hover:border-error hover:text-error">{{ $label }}</button>
    <form method="post" action="{{ $action }}" x-show="asking" x-cloak class="flex flex-wrap items-center gap-2.5">
        @csrf
        @method('delete')
        <span id="{{ $id = 'pytanie-'.md5($action) }}" class="text-[12.5px] text-error">Na pewno?</span>
        <button aria-describedby="{{ $id }}" class="min-h-11 rounded-full bg-error px-4 text-[12.5px] text-linen">Tak, usuń</button>
        <button type="button" x-ref="cancel" aria-describedby="{{ $id }}" x-on:click="asking = false; $nextTick(() => $refs.ask.focus())" class="min-h-11 rounded-full px-3 text-[12.5px] text-label hover:text-ink">Anuluj</button>
    </form>
</div>
