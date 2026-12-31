@php
    $tourUser = auth()->user();
    $tourReplay = (bool) session('tutorial_replay', false);
    $tourPayload = app(\App\Services\TutorialService::class)->payloadFor($tourUser, request());
@endphp

@if ($tourPayload && ! empty($tourPayload['step']))
    @php
        $tourStep = $tourPayload['step'];
        $tourIndex = $tourPayload['index'];
        $tourTotal = count($tourPayload['steps']);
    @endphp

    <div
        x-data="tutorialTour(@js([
            'steps' => $tourPayload['steps'],
            'initialIndex' => $tourIndex,
            'replay' => $tourReplay,
            'progressUrl' => route('tutorial.progress'),
            'completeUrl' => route('tutorial.complete'),
            'stopUrl' => route('tutorial.stop'),
        ]))"
        x-init="init()"
        x-show="open"
        class="tutorial-root"
        role="dialog"
        aria-modal="true"
        aria-label="Tur singkat"
        @keydown.window="handleKey($event)"
        @keydown.tab="trapFocus($event)"
    >
        <div class="tutorial-scrim" x-show="!hasSpotlight && !finished" aria-hidden="true"></div>
        <div
            x-ref="spotlight"
            class="tutorial-spotlight"
            x-show="hasSpotlight && !finished"
            x-cloak
            :style="spotlightStyle"
            aria-hidden="true"
        ></div>

        <section
            x-ref="tutorialCard"
            class="tutorial-card"
            :class="{ 'tutorial-card-centered': missingTarget || finished }"
            :style="cardStyle"
            x-show="!finished"
            aria-labelledby="tutorial-title"
            aria-describedby="tutorial-body"
        >
            <div class="flex items-center justify-between gap-3">
                <span class="tutorial-eyebrow">
                    <x-icon name="compass" class="h-3 w-3" />
                    Tur singkat
                </span>
                <span class="tutorial-step-label">
                    Langkah <span x-text="index + 1">{{ $tourIndex + 1 }}</span> dari <span x-text="steps.length">{{ $tourTotal }}</span>
                </span>
            </div>

            <h2 id="tutorial-title" class="tutorial-title" x-text="step.title">{{ $tourStep['title'] }}</h2>
            <p id="tutorial-body" class="tutorial-body" x-text="step.body">{{ $tourStep['body'] }}</p>

            <p class="tutorial-missing" x-show="missingTarget && !step.final" x-cloak>
                Tambahkan data pertama untuk melihat bagian ini.
            </p>

            <p class="tutorial-error" x-show="error" x-text="error" x-cloak></p>

            <div class="mt-4">
                <div
                    class="tutorial-progress-track"
                    role="progressbar"
                    aria-label="Progres tutorial"
                    aria-valuemin="1"
                    :aria-valuemax="steps.length"
                    :aria-valuenow="index + 1"
                >
                    <span class="tutorial-progress-fill" :style="{ width: progressPercent + '%' }"></span>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    @if ($tourReplay)
                        <form method="POST" action="{{ route('tutorial.stop') }}" x-ref="exitForm">
                            @csrf
                            <button type="submit" class="btn-ghost btn-sm px-2 text-faint">
                                <x-icon name="x" class="h-3.5 w-3.5" />
                                Keluar
                            </button>
                        </form>
                    @else
                        <button type="button" class="btn-ghost btn-sm px-2 text-faint" @click="skip()" :disabled="busy" x-show="!step.final">
                            Lewati
                        </button>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="btn-secondary btn-sm"
                        @click="back()"
                        :disabled="index === 0 || busy"
                    >
                        <x-icon name="chevron-left" class="h-3.5 w-3.5" />
                        Kembali
                    </button>
                    <button
                        type="button"
                        class="btn-primary btn-sm"
                        @click="next()"
                        :disabled="busy"
                    >
                        <span x-text="step.final ? 'Selesai' : 'Lanjut'">{{ ! empty($tourStep['final']) ? 'Selesai' : 'Lanjut' }}</span>
                        <x-icon name="chevron-right" class="h-3.5 w-3.5" x-show="!step.final" />
                        <x-icon name="check" class="h-3.5 w-3.5" x-show="step.final" x-cloak />
                    </button>
                </div>
            </div>

            <p class="sr-only" aria-live="polite" x-text="announcement">Langkah {{ $tourIndex + 1 }} dari {{ $tourTotal }}: {{ $tourStep['title'] }}</p>
        </section>

        <section
            x-ref="tutorialComplete"
            class="tutorial-card tutorial-card-centered tutorial-complete"
            x-show="finished"
            x-cloak
            tabindex="-1"
            aria-live="polite"
        >
            <span class="tutorial-complete-icon">
                <x-icon name="check" class="h-6 w-6" />
            </span>
            <h2 class="tutorial-title text-center">Siap dipakai!</h2>
            <p class="tutorial-body text-center">Tur ini bisa diulang kapan saja dengan mengetuk nama Anda.</p>
        </section>
    </div>

    <div class="tutorial-scroll-space" aria-hidden="true"></div>

    <script>
        window.tutorialTour = function (config) {
            return {
                open: true,
                steps: config.steps || [],
                index: config.initialIndex || 0,
                step: (config.steps || [])[config.initialIndex || 0] || (config.steps || [])[0],
                replay: Boolean(config.replay),
                busy: false,
                finished: false,
                missingTarget: false,
                hasSpotlight: false,
                cardStyle: {},
                spotlightStyle: {},
                announcement: '',
                error: '',
                timers: [],
                resizeObserver: null,
                scrollAttempts: 0,
                lastViewportWidth: null,
                bodyOverflow: '',
                bound: false,

                init() {
                    this.index = Math.max(0, this.steps.findIndex((step) => step.id === this.step.id));
                    this.announce(`Langkah ${this.index + 1} dari ${this.steps.length}: ${this.step.title}`);
                    document.documentElement.classList.add('tutorial-open');
                    this.lockBody();
                    this.bindGlobalListeners();

                    this.$nextTick(() => {
                        this.prepareStep();
                        this.focusCard();
                    });
                },

                destroy() {
                    this.clearTimers();
                    this.unlockBody();
                    document.documentElement.classList.remove('tutorial-open');
                    document.documentElement.classList.remove('tutorial-settings-open');
                    window.removeEventListener('resize', this.onViewportChange);
                    window.removeEventListener('scroll', this.onViewportChange, true);

                    if (this.resizeObserver) {
                        this.resizeObserver.disconnect();
                    }
                },

                get progressPercent() {
                    if (!this.steps.length) {
                        return 0;
                    }

                    return Math.round(((this.index + 1) / this.steps.length) * 100);
                },

                announce(message) {
                    this.announcement = '';
                    this.$nextTick(() => {
                        this.announcement = message;
                    });
                },

                lockBody() {
                    this.bodyOverflow = document.body.style.overflow;
                    document.body.style.overflow = 'hidden';
                },

                unlockBody() {
                    document.body.style.overflow = this.bodyOverflow || '';
                },

                bindGlobalListeners() {
                    if (this.bound) {
                        return;
                    }

                    this.bound = true;
                    this.lastViewportWidth = window.innerWidth;
                    this.onViewportChange = () => {
                        if (window.innerWidth !== this.lastViewportWidth) {
                            const crossedBreakpoint = (this.lastViewportWidth < 1024) !== (window.innerWidth < 1024);
                            this.lastViewportWidth = window.innerWidth;
                            this.scrollAttempts = 0;

                            if (crossedBreakpoint) {
                                this.prepareStep();
                                return;
                            }
                        }

                        this.schedulePosition();
                    };
                    window.addEventListener('resize', this.onViewportChange);
                    window.addEventListener('scroll', this.onViewportChange, true);

                    if ('ResizeObserver' in window) {
                        this.resizeObserver = new ResizeObserver(() => this.schedulePosition());
                        this.resizeObserver.observe(document.body);
                    }
                },

                schedulePosition() {
                    this.queuePosition(0, 120, 360);
                },

                queuePosition(...delays) {
                    delays.forEach((delay) => {
                        const timer = window.setTimeout(() => {
                            this.positionCard();
                        }, delay);

                        this.timers.push(timer);
                    });
                },

                clearTimers() {
                    this.timers.forEach((timer) => window.clearTimeout(timer));
                    this.timers = [];
                },

                prepareStep() {
                    this.clearTimers();
                    this.error = '';
                    this.missingTarget = false;
                    this.hasSpotlight = false;
                    this.spotlightStyle = {};
                    this.cardStyle = {};
                    this.scrollAttempts = 0;
                    this.resetChrome();

                    const mobile = window.innerWidth < 1024;

                    if (this.step.settings) {
                        this.dispatch('tour-open-settings');
                    } else if (this.step.drawer && mobile) {
                        this.dispatch('tour-open-drawer');
                    }

                    this.queuePosition(0, 80, 240, 520, 820);
                    this.$nextTick(() => this.focusCard());
                },

                resetChrome() {
                    document.documentElement.classList.remove('tutorial-settings-open');
                    this.dispatch('tour-close-drawer');
                    this.dispatch('tour-close-settings');
                },

                syncSettingsOffset() {
                    const mobile = this.isMobile();
                    const active = mobile && Boolean(this.step?.settings) && !this.finished;

                    document.documentElement.classList.toggle('tutorial-settings-open', active);

                    if (mobile) {
                        const card = this.$refs.tutorialCard;

                        if (card) {
                            document.documentElement.style.setProperty('--tutorial-card-height', `${card.offsetHeight}px`);
                        }
                    }
                },

                dispatch(name) {
                    window.dispatchEvent(new CustomEvent(name));
                },

                isMobile() {
                    return window.innerWidth < 1024;
                },

                findTarget() {
                    const selector = this.isMobile() && this.step.target_mobile
                        ? this.step.target_mobile
                        : this.step.target;

                    if (!selector) {
                        return null;
                    }

                    return Array.from(document.querySelectorAll(selector)).find((element) => {
                        const style = window.getComputedStyle(element);

                        return element.getClientRects().length > 0
                            && style.visibility !== 'hidden'
                            && style.display !== 'none';
                    }) || null;
                },

                isFixedTarget(element) {
                    return Boolean(element.closest(
                        '.bottom-nav, .app-sidebar, .app-sidebar-mobile, .app-topbar, .notif-panel, .app-help, .settings-sheet-panel'
                    ));
                },

                ensureTargetVisible(target, mobile) {
                    if (this.scrollAttempts >= 5) {
                        return;
                    }

                    const card = this.$refs.tutorialCard;
                    const cardTop = mobile && card ? card.getBoundingClientRect().top : window.innerHeight;
                    const safeTop = 72;
                    const safeBottom = Math.max(safeTop + 120, cardTop - 16);
                    const safeHeight = safeBottom - safeTop;
                    const rect = target.getBoundingClientRect();
                    const fullyVisible = rect.top >= safeTop - 1 && rect.bottom <= safeBottom + 1;

                    if (fullyVisible) {
                        return;
                    }

                    const tall = rect.height > safeHeight;
                    const desiredTop = tall ? safeTop : safeTop + (safeHeight - rect.height) / 2;
                    const delta = rect.top - desiredTop;

                    if (Math.abs(delta) < 2) {
                        return;
                    }

                    const before = window.scrollY;
                    this.scrollAttempts += 1;
                    window.scrollBy({ top: delta, behavior: 'auto' });

                    if (Math.abs(window.scrollY - before) < 2) {
                        return;
                    }

                    this.queuePosition(120, 360, 720);
                },

                positionCard() {
                    if (!this.open || this.finished) {
                        document.documentElement.classList.remove('tutorial-settings-open');
                        document.documentElement.classList.remove('tutorial-open');
                        return;
                    }

                    this.syncSettingsOffset();

                    const mobile = this.isMobile();
                    const target = this.findTarget();

                    if (!target) {
                        this.hasSpotlight = false;
                        this.spotlightStyle = {};
                        this.cardStyle = {};
                        this.missingTarget = !this.step.final;
                        return;
                    }

                    this.missingTarget = false;

                    if (!this.isFixedTarget(target)) {
                        this.ensureTargetVisible(target, mobile);
                    }

                    const rect = target.getBoundingClientRect();
                    const padding = 8;

                    this.spotlightStyle = {
                        top: `${Math.max(0, rect.top - padding)}px`,
                        left: `${Math.max(0, rect.left - padding)}px`,
                        width: `${Math.max(0, rect.width + padding * 2)}px`,
                        height: `${Math.max(0, rect.height + padding * 2)}px`,
                    };
                    this.hasSpotlight = rect.width > 0 && rect.height > 0;

                    if (mobile) {
                        this.cardStyle = {};
                        return;
                    }

                    const card = this.$refs.tutorialCard;
                    const cardWidth = 360;
                    const cardHeight = card ? card.offsetHeight : 260;
                    const gap = 16;
                    const edge = 16;
                    const viewportWidth = window.innerWidth;
                    const viewportHeight = window.innerHeight;
                    const placement = this.step.placement || 'bottom';

                    let left;
                    let top;

                    if (placement === 'right') {
                        left = rect.right + padding + gap;
                        top = rect.top + rect.height / 2 - cardHeight / 2;

                        if (left + cardWidth > viewportWidth - edge) {
                            left = rect.left - padding - gap - cardWidth;
                        }
                    } else if (placement === 'left') {
                        left = rect.left - padding - gap - cardWidth;
                        top = rect.top + rect.height / 2 - cardHeight / 2;

                        if (left < edge) {
                            left = rect.right + padding + gap;
                        }
                    } else if (placement === 'top') {
                        top = rect.top - padding - gap - cardHeight;
                        left = rect.left + rect.width / 2 - cardWidth / 2;

                        if (top < edge) {
                            top = rect.bottom + padding + gap;
                        }
                    } else {
                        top = rect.bottom + padding + gap;
                        left = rect.left + rect.width / 2 - cardWidth / 2;

                        if (top + cardHeight > viewportHeight - edge) {
                            top = rect.top - padding - gap - cardHeight;
                        }
                    }

                    left = Math.max(edge, Math.min(left, viewportWidth - cardWidth - edge));
                    top = Math.max(edge, Math.min(top, viewportHeight - cardHeight - edge));

                    const overlapsTarget = (candidateLeft, candidateTop) => {
                        return candidateLeft < rect.right + padding
                            && candidateLeft + cardWidth > rect.left - padding
                            && candidateTop < rect.bottom + padding
                            && candidateTop + cardHeight > rect.top - padding;
                    };

                    if ((placement === 'right' || placement === 'left') && overlapsTarget(left, top)) {
                        const centeredLeft = rect.left + rect.width / 2 - cardWidth / 2;
                        const belowTop = rect.bottom + padding + gap;
                        const aboveTop = rect.top - padding - gap - cardHeight;

                        if (belowTop + cardHeight <= viewportHeight - edge) {
                            left = centeredLeft;
                            top = belowTop;
                        } else if (aboveTop >= edge) {
                            left = centeredLeft;
                            top = aboveTop;
                        }

                        left = Math.max(edge, Math.min(left, viewportWidth - cardWidth - edge));
                        top = Math.max(edge, Math.min(top, viewportHeight - cardHeight - edge));
                    }

                    if (rect.height > viewportHeight * 0.65 && overlapsTarget(left, top)) {
                        const sideTop = rect.top + rect.height / 2 - cardHeight / 2;
                        const candidates = [
                            { left: rect.right + padding + gap, top: sideTop },
                            { left: rect.left - padding - gap - cardWidth, top: sideTop },
                        ];

                        for (const candidate of candidates) {
                            const candidateLeft = Math.max(edge, Math.min(candidate.left, viewportWidth - cardWidth - edge));
                            const candidateTop = Math.max(edge, Math.min(candidate.top, viewportHeight - cardHeight - edge));

                            if (!overlapsTarget(candidateLeft, candidateTop)) {
                                left = candidateLeft;
                                top = candidateTop;
                                break;
                            }
                        }
                    }

                    this.cardStyle = {
                        top: `${top}px`,
                        left: `${left}px`,
                        width: `${cardWidth}px`,
                        transform: 'none',
                    };
                },

                focusCard() {
                    if (this.finished) {
                        return;
                    }

                    const card = this.$refs.tutorialCard;

                    if (!card) {
                        return;
                    }

                    const nextButton = Array.from(card.querySelectorAll('button')).find((button) => {
                        return button.getAttribute('@click') === 'next()' || button.textContent.includes('Lanjut') || button.textContent.includes('Selesai');
                    });

                    (nextButton || card.querySelector('button:not([disabled])') || card)?.focus?.();
                },

                handleKey(event) {
                    if (!this.open || this.finished) {
                        return;
                    }

                    if (event.key === 'ArrowRight') {
                        event.preventDefault();
                        this.next();
                    } else if (event.key === 'ArrowLeft') {
                        event.preventDefault();
                        this.back();
                    } else if (event.key === 'Escape') {
                        event.preventDefault();
                        event.stopPropagation();

                        if (this.replay) {
                            this.exitReplay();
                        } else {
                            this.skip();
                        }
                    } else if (event.key === 'Enter') {
                        const tag = (event.target.tagName || '').toLowerCase();

                        if (['button', 'a', 'input', 'select', 'textarea'].includes(tag) || event.target.isContentEditable) {
                            return;
                        }

                        event.preventDefault();
                        this.next();
                    }
                },

                trapFocus(event) {
                    const container = this.finished ? this.$refs.tutorialComplete : this.$refs.tutorialCard;

                    if (!container) {
                        return;
                    }

                    const items = Array.from(container.querySelectorAll(
                        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                    )).filter((element) => element.getClientRects().length > 0);

                    if (items.length === 0) {
                        event.preventDefault();
                        return;
                    }

                    const first = items[0];
                    const last = items[items.length - 1];
                    const active = document.activeElement;

                    if (event.shiftKey && (active === first || !container.contains(active))) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && (active === last || !container.contains(active))) {
                        event.preventDefault();
                        first.focus();
                    }
                },

                next() {
                    if (this.busy || this.finished) {
                        return;
                    }

                    if (this.step.final) {
                        this.complete();
                        return;
                    }

                    this.advance('next');
                },

                back() {
                    if (this.busy || this.finished || this.index === 0) {
                        return;
                    }

                    this.advance('back');
                },

                async advance(direction) {
                    this.busy = true;
                    this.error = '';

                    try {
                        const response = await fetch(config.progressUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            },
                            body: JSON.stringify({
                                step: this.step.id,
                                direction: direction,
                            }),
                        });
                        const payload = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            throw new Error(payload.message || payload.errors?.step?.[0] || 'Langkah tutorial tidak dapat disimpan.');
                        }

                        if (!payload.step) {
                            await this.complete();
                            return;
                        }

                        const nextIndex = this.steps.findIndex((step) => step.id === payload.step.id);

                        if (nextIndex < 0) {
                            throw new Error('Langkah tutorial tidak ditemukan.');
                        }

                        if (payload.url && this.shouldNavigate(payload.url)) {
                            window.location.assign(payload.url);
                            return;
                        }

                        this.index = nextIndex;
                        this.step = this.steps[nextIndex];
                        this.announce(`Langkah ${this.index + 1} dari ${this.steps.length}: ${this.step.title}`);
                        this.$nextTick(() => {
                            this.prepareStep();
                        });
                    } catch (error) {
                        this.error = error.message || 'Koneksi terputus. Coba lagi.';
                    } finally {
                        this.busy = false;
                    }
                },

                shouldNavigate(url) {
                    try {
                        const target = new URL(url, window.location.origin);

                        return target.pathname !== window.location.pathname
                            || target.search !== window.location.search;
                    } catch (error) {
                        return false;
                    }
                },

                async skip() {
                    await this.complete();

                    if (this.finished) {
                        this.clearTimers();
                        this.open = false;
                        this.unlockBody();
                    }
                },

                async complete() {
                    if (this.busy) {
                        return;
                    }

                    this.busy = true;
                    this.error = '';

                    try {
                        const response = await fetch(config.completeUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            },
                            body: JSON.stringify({ step: this.step.id }),
                        });
                        const payload = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            throw new Error(payload.message || payload.errors?.step?.[0] || 'Tutorial belum dapat diselesaikan.');
                        }

                        this.finished = true;
                        this.hasSpotlight = false;
                        this.spotlightStyle = {};
                        this.cardStyle = {};
                        document.documentElement.classList.remove('tutorial-open');
                        document.documentElement.classList.remove('tutorial-settings-open');
                        this.resetChrome();
                        this.announce('Tutorial selesai');
                        this.$nextTick(() => {
                            this.$refs.tutorialComplete?.focus?.();
                        });

                        const timer = window.setTimeout(() => {
                            this.open = false;
                            this.unlockBody();
                        }, 2600);

                        this.timers.push(timer);
                    } catch (error) {
                        this.error = error.message || 'Koneksi terputus. Coba lagi.';
                    } finally {
                        this.busy = false;
                    }
                },

                exitReplay() {
                    this.clearTimers();
                    document.documentElement.classList.remove('tutorial-open');
                    this.resetChrome();

                    if (this.$refs.exitForm) {
                        this.$refs.exitForm.requestSubmit();
                        return;
                    }

                    this.open = false;
                    this.unlockBody();
                },
            };
        };
    </script>
@endif
