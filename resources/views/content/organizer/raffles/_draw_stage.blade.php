{{-- Palco do sorteio ao vivo (aba "Sortear"). JS: resources/assets/js/raffle-draw.js --}}
@php
    $winnerDraw = $raffle->draws->first(fn($d) => $d->outcome === \App\Domain\Draws\Enums\DrawOutcome::Winner);
    $result = $winnerDraw
        ? ['number' => $raffle->formatNumber($winnerDraw->drawn_number), 'winner' => $winnerDraw->customer?->name]
        : null;
    $canDraw = $user->can('draw', $raffle);
    $cover = $raffle->coverUrl();
@endphp

<div class="draw-stage rounded" data-draw-stage data-digits="{{ $raffle->numberDigits() }}"
    data-reel='@json($reel)' @if ($result) data-result='@json($result)' @endif
    @if ($canDraw) data-draw-url="{{ route('painel.rifas.draw.random', $raffle) }}" @endif>
    <canvas class="draw-confetti" data-draw-confetti aria-hidden="true"></canvas>

    <div class="draw-topbar">
        <span class="draw-title text-truncate">{{ $raffle->title }}</span>
        <button type="button" class="btn btn-sm draw-btn-ghost" data-draw-fullscreen></button>
    </div>

    <div class="draw-body">
        <div class="draw-prize">
            @if ($cover)
                <img src="{{ $cover }}" alt="{{ $raffle->prize?->title }}" class="draw-prize-img">
            @else
                <div class="draw-prize-icon"><i class="ti ti-gift"></i></div>
            @endif
            <div class="draw-prize-title">{{ $raffle->prize?->title ?? $raffle->title }}</div>
            @if ($raffle->prize?->estimated_value_cents)
                <div class="draw-prize-value">Valor estimado {{ money_br($raffle->prize->estimated_value_cents) }}</div>
            @endif
        </div>

        <div class="draw-result" aria-live="polite">
            <div class="draw-label" data-draw-label>{{ $canDraw ? 'Pronto para sortear' : 'Aguardando sorteio' }}</div>
            <div class="draw-number" data-draw-number></div>
            <div class="draw-name" data-draw-name>&nbsp;</div>
        </div>
    </div>

    <div class="draw-actions">
        @if ($canDraw)
            <button type="button" class="btn btn-lg btn-success" data-draw-start><i
                    class="ti ti-arrows-shuffle me-2"></i>Sortear</button>
        @endif
        <button type="button" class="btn btn-lg draw-btn-ghost {{ $result ? '' : 'd-none' }}" data-draw-replay><i
                class="ti ti-player-play me-2"></i>Reapresentar</button>
        <a href="{{ route('painel.rifas.show', [$raffle, 'aba' => 'sorteio']) }}"
            class="btn btn-lg btn-light d-none" data-draw-done><i class="ti ti-check me-2"></i>Concluir</a>
    </div>
</div>
