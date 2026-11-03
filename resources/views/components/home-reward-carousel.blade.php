@php
    $posters = ['Hainan.jpeg', 'Guilin.jpeg', 'Umroh.jpeg', 'Europe.jpeg'];
@endphp

@once
    <style>
        .hero.hero--rewards {
            position: relative;
            isolation: isolate;
            background: #102f54;
        }

        .hero--rewards > .hero-grid,
        .hero--rewards > .search-container {
            position: relative;
            z-index: 1;
        }

        .hero--rewards > .hero-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .hero--rewards .hero-copy {
            max-width: 820px;
        }

        .hero-reward-background {
            position: absolute;
            inset: 0;
            z-index: auto;
            pointer-events: none;
        }

        .hero-reward-background__images {
            position: absolute;
            inset: 0;
            opacity: 0.35;
        }

        .hero-reward-background__image {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center 18%;
            background-repeat: no-repeat;
            transition: opacity 900ms ease-in-out;
        }

        .hero-reward-background__pause {
            position: absolute;
            top: 16px;
            right: 16px;
            z-index: 2;
            min-width: 44px;
            min-height: 44px;
            padding: 8px 12px;
            border: 1px solid #ffffff60;
            border-radius: 10px;
            color: #fff;
            background: #102f54b3;
            pointer-events: auto;
            cursor: pointer;
        }

        .hero-reward-background__pause:focus-visible {
            outline: 3px solid #ff922b;
            outline-offset: 3px;
        }

        @media (max-width: 767px) {
            .hero-reward-background__image {
                background-size: 100% auto;
                background-position: center top;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .hero-reward-background__image {
                transition: none;
            }
        }
    </style>
@endonce

<div
    class="hero-reward-background"
    x-data="{
        index: 0,
        total: 4,
        paused: false,
        timer: null,
        init() {
            this.paused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.timer = setInterval(() => {
                if (!this.paused && !document.hidden) this.index = (this.index + 1) % this.total;
            }, 5000);
        },
        destroy() {
            clearInterval(this.timer);
        }
    }"
>
    <div class="hero-reward-background__images" aria-hidden="true">
        @foreach ($posters as $poster)
            <div
                class="hero-reward-background__image"
                style="background-image: url('{{ asset('images/' . $poster) }}'); opacity: {{ $loop->first ? '1' : '0' }};"
                :style="{ opacity: index === {{ $loop->index }} ? 1 : 0 }"
            ></div>
        @endforeach
    </div>
    <button
        type="button"
        class="hero-reward-background__pause"
        @click="paused = !paused"
        :aria-label="paused ? 'Putar pergantian background' : 'Jeda pergantian background'"
        :aria-pressed="paused"
    ><span x-text="paused ? '▶' : 'Ⅱ'">Ⅱ</span></button>
</div>
