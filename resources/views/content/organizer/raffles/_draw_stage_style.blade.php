<style>
    .draw-stage {
        --draw-accent: #ffd54f;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        gap: clamp(1rem, 3vw, 2rem);
        min-height: 460px;
        padding: clamp(1rem, 3vw, 2rem);
        color: #fff;
        background: radial-gradient(circle at 50% 35%, #4a3fb5 0%, #2a2170 45%, #14103a 100%);
        box-shadow: 0 .5rem 1.5rem rgba(0, 0, 0, .2);
    }

    .draw-confetti {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 3;
    }

    .draw-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        position: relative;
        z-index: 4;
    }

    .draw-title {
        font-weight: 600;
        opacity: .85;
        font-size: clamp(.875rem, 2vw, 1.125rem);
    }

    .draw-btn-ghost {
        color: #fff;
        background: rgba(255, 255, 255, .12);
        border: 1px solid rgba(255, 255, 255, .25);
        white-space: nowrap;
    }

    .draw-btn-ghost:hover,
    .draw-btn-ghost:focus {
        color: #fff;
        background: rgba(255, 255, 255, .22);
    }

    .draw-body {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: clamp(1rem, 3vw, 2rem);
        text-align: center;
        position: relative;
        z-index: 2;
    }

    .draw-prize {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: .5rem;
        max-width: 100%;
    }

    .draw-prize-img {
        max-width: min(100%, 420px);
        max-height: 170px;
        object-fit: contain;
        border-radius: .75rem;
        border: 3px solid rgba(255, 255, 255, .35);
        box-shadow: 0 .75rem 2rem rgba(0, 0, 0, .35);
    }

    .draw-prize-icon {
        font-size: clamp(3rem, 8vw, 4.5rem);
        line-height: 1;
        color: var(--draw-accent);
    }

    .draw-prize-title {
        font-size: clamp(1.125rem, 3.2vw, 1.75rem);
        font-weight: 700;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }

    .draw-prize-value {
        opacity: .75;
        font-size: .9375rem;
    }

    .draw-label {
        text-transform: uppercase;
        letter-spacing: .15em;
        font-size: clamp(.75rem, 2vw, 1rem);
        opacity: .8;
        margin-bottom: .75rem;
    }

    .draw-number {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: clamp(.25rem, 1vw, .6rem);
    }

    .draw-digit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: clamp(2.6rem, 11vw, 5rem);
        padding: .1em .15em;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-weight: 800;
        font-size: clamp(2.25rem, 10vw, 4.5rem);
        line-height: 1.1;
        color: #1c164d;
        background: linear-gradient(180deg, #fff 0%, #e7e4ff 100%);
        border-radius: .6rem;
        box-shadow: inset 0 -4px 0 rgba(0, 0, 0, .12), 0 .5rem 1rem rgba(0, 0, 0, .3);
    }

    .draw-name {
        margin-top: .75rem;
        min-height: 1.4em;
        font-size: clamp(1.125rem, 4vw, 2rem);
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .draw-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: .75rem;
        position: relative;
        z-index: 4;
    }

    /* Estados */
    .draw-stage.is-spinning .draw-digit {
        animation: draw-flicker .13s linear infinite alternate;
    }

    .draw-stage.is-spinning .draw-name {
        opacity: .7;
        filter: blur(.5px);
    }

    .draw-stage.is-revealed .draw-digit {
        color: #1c164d;
        background: linear-gradient(180deg, #fff6cf 0%, var(--draw-accent) 100%);
        animation: draw-pop .6s cubic-bezier(.2, 1.6, .4, 1) both;
    }

    .draw-stage.is-revealed .draw-name {
        color: var(--draw-accent);
        animation: draw-rise .6s .25s ease-out both;
    }

    .draw-stage.is-revealed .draw-label {
        opacity: 1;
        color: var(--draw-accent);
        font-weight: 700;
    }

    @keyframes draw-flicker {
        from { transform: translateY(-2px); }
        to { transform: translateY(2px); }
    }

    @keyframes draw-pop {
        0% { transform: scale(.6); }
        100% { transform: scale(1); box-shadow: 0 0 2.5rem rgba(255, 213, 79, .6); }
    }

    @keyframes draw-rise {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: none; }
    }

    /* Tela cheia (nativa ou fallback para iPhone) */
    .draw-stage:fullscreen,
    .draw-stage.is-pseudo-fullscreen {
        border-radius: 0 !important;
        width: 100vw;
        height: 100vh;
        height: 100dvh;
    }

    .draw-stage:-webkit-full-screen {
        width: 100vw;
        height: 100vh;
    }

    .draw-stage.is-pseudo-fullscreen {
        position: fixed;
        inset: 0;
        z-index: 2000;
        padding-top: max(1rem, env(safe-area-inset-top));
        padding-bottom: max(1rem, env(safe-area-inset-bottom));
    }

    .draw-stage.is-fullscreen .draw-prize-img {
        max-height: 30vh;
        max-width: min(100%, 680px);
    }

    .draw-stage.is-fullscreen .draw-prize-title {
        font-size: clamp(1.5rem, 4.5vmin, 3rem);
    }

    .draw-stage.is-fullscreen .draw-digit {
        font-size: clamp(3rem, 16vmin, 10rem);
        min-width: clamp(3.4rem, 17vmin, 11rem);
    }

    .draw-stage.is-fullscreen .draw-name {
        font-size: clamp(1.5rem, 6vmin, 4rem);
    }

    /* Telas baixas em paisagem (celular deitado): prêmio ao lado do número */
    @media (orientation: landscape) and (max-height: 500px) {
        .draw-stage.is-fullscreen .draw-body {
            flex-direction: row;
        }

        .draw-stage.is-fullscreen .draw-prize {
            max-width: 40%;
        }

        .draw-stage.is-fullscreen .draw-prize-img {
            max-height: 45vh;
        }
    }

    @media (max-width: 575.98px) {
        .draw-stage {
            min-height: 420px;
        }

        .draw-actions .btn {
            flex: 1 1 100%;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .draw-stage * {
            animation: none !important;
        }
    }
</style>
