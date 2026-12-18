import './bootstrap';
import Alpine from 'alpinejs';

const DEFAULT_PHARMA_PAIRS = [
    {
        id: 1,
        product: 'Doxinate 24',
        logoFile: 'doxinate-24.png',
        usp: 'Instant release & action in NVP',
    },
    {
        id: 2,
        product: 'Elferri XT',
        logoFile: 'elferri-xt.png',
        usp: 'Armed with liposomal technology – lesser side effects & better absorption',
    },
    {
        id: 3,
        product: 'Lactoflow',
        logoFile: 'lactoflow.png',
        usp: 'Instant milk sufficiency',
    },
    {
        id: 4,
        product: 'Femarelle',
        logoFile: 'femarelle.png',
        usp: 'The only PhytoSERM brand with patented DT56a',
    },
    {
        id: 5,
        product: 'Clofert Max',
        logoFile: 'clofert-max.png',
        usp: 'Combipack maximizing male fertility',
    },
    {
        id: 6,
        product: 'Zynometol M',
        logoFile: 'zynometol-m.png',
        usp: 'A Powerful Pair for Utmost Care in PMOS',
    },
];

const configuredPairs = window.PHARMA_GAME_CONFIG?.pairs;
const PHARMA_PAIRS = Array.isArray(configuredPairs) && configuredPairs.length >= 3
    ? configuredPairs
    : DEFAULT_PHARMA_PAIRS;

const PAIR_PALETTE = [
    {
        badge: 'bg-[#a3238e] text-white',
        card: 'border-[#a3238e]/60 border-b-[#a3238e] bg-gradient-to-r from-[#a3238e]/10 via-[#a3238e]/5 to-white opacity-90',
        dot: 'border-[#a3238e] bg-[#a3238e]',
        stroke: '#a3238e',
    },
    {
        badge: 'bg-[#18a896] text-white',
        card: 'border-[#18a896]/60 border-b-[#18a896] bg-gradient-to-r from-[#18a896]/10 via-[#18a896]/5 to-white opacity-90',
        dot: 'border-[#18a896] bg-[#18a896]',
        stroke: '#18a896',
    },
    {
        badge: 'bg-[#02437a] text-white',
        card: 'border-[#02437a]/60 border-b-[#02437a] bg-gradient-to-r from-[#02437a]/10 via-[#02437a]/5 to-white opacity-90',
        dot: 'border-[#02437a] bg-[#02437a]',
        stroke: '#02437a',
    },
    {
        badge: 'bg-[#a3238e] text-white',
        card: 'border-[#a3238e]/55 border-b-[#781668] bg-gradient-to-r from-[#a3238e]/12 via-[#02437a]/5 to-white opacity-90',
        dot: 'border-[#a3238e] bg-[#a3238e]',
        stroke: '#a3238e',
    },
    {
        badge: 'bg-[#18a896] text-white',
        card: 'border-[#18a896]/55 border-b-[#0e7568] bg-gradient-to-r from-[#18a896]/12 via-[#02437a]/5 to-white opacity-90',
        dot: 'border-[#18a896] bg-[#18a896]',
        stroke: '#18a896',
    },
    {
        badge: 'bg-[#02437a] text-white',
        card: 'border-[#02437a]/55 border-b-[#012d52] bg-gradient-to-r from-[#02437a]/12 via-[#18a896]/5 to-white opacity-90',
        dot: 'border-[#02437a] bg-[#02437a]',
        stroke: '#02437a',
    },
];

const DRAG_THRESHOLD_PX = 7;

function shuffleArray(items) {
    const copy = [...items];
    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
}

function emptyDragState() {
    return {
        tracking: false,
        active: false,
        pointerId: null,
        type: null,
        id: null,
        label: '',
        logoUrl: '',
        startX: 0,
        startY: 0,
        x: 0,
        y: 0,
        overType: null,
        overId: null,
        suppressClick: false,
    };
}

let sharedAudioCtx = null;

function playGameSound(kind, streak = 1) {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;

        if (!sharedAudioCtx) {
            sharedAudioCtx = new AudioCtx();
        }
        if (sharedAudioCtx.state === 'suspended') {
            sharedAudioCtx.resume().catch(() => {});
        }

        const scheduleSound = () => {
            const now = sharedAudioCtx.currentTime;

            const beep = (freq, startOffset, duration, type = 'sine', gainVal = 0.08) => {
                const osc = sharedAudioCtx.createOscillator();
                const gain = sharedAudioCtx.createGain();
                osc.type = type;
                osc.frequency.setValueAtTime(freq, now + startOffset);
                gain.gain.setValueAtTime(0.001, now + startOffset);
                gain.gain.exponentialRampToValueAtTime(gainVal, now + startOffset + 0.012);
                gain.gain.exponentialRampToValueAtTime(0.001, now + startOffset + duration);
                osc.connect(gain);
                gain.connect(sharedAudioCtx.destination);
                osc.start(now + startOffset);
                osc.stop(now + startOffset + duration + 0.02);
            };

            if (kind === 'start') {
                beep(440, 0, 0.08, 'triangle', 0.06);
                beep(587.33, 0.06, 0.1, 'triangle', 0.07);
                beep(880, 0.12, 0.14, 'triangle', 0.07);
            } else if (kind === 'select') {
                beep(540, 0, 0.055, 'triangle', 0.05);
            } else if (kind === 'match') {
                const pitchBoost = Math.min(streak - 1, 5) * 48;
                beep(523.25 + pitchBoost, 0, 0.1, 'triangle', 0.08);
                beep(659.25 + pitchBoost, 0.065, 0.13, 'triangle', 0.09);
            } else if (kind === 'error') {
                beep(210, 0, 0.11, 'sawtooth', 0.045);
                beep(172, 0.085, 0.13, 'sawtooth', 0.04);
            } else if (kind === 'win') {
                beep(523.25, 0, 0.11, 'triangle', 0.08);
                beep(659.25, 0.085, 0.11, 'triangle', 0.08);
                beep(783.99, 0.17, 0.11, 'triangle', 0.08);
                beep(1046.5, 0.255, 0.28, 'triangle', 0.1);
            }
        };

        if (sharedAudioCtx.state === 'suspended') {
            sharedAudioCtx.resume().then(scheduleSound).catch(() => {});
        } else {
            scheduleSound();
        }
    } catch {
        // Ignore audio errors if blocked by browser policy
    }
}

Alpine.data('pharmaMatchGame', () => ({
    pairs: PHARMA_PAIRS,
    products: [],
    usps: [],
    started: false,
    soundEnabled: true,
    isFullscreen: false,
    canFullscreen: false,
    showHowToPlay: false,
    showCompletionModal: false,
    _completionTimer: null,
    demoPhase: 'idle',
    demoLine: { d: '', x1: 0, y1: 0, x2: 0, y2: 0 },
    demoDragLine: { d: '', x1: 0, y1: 0, x2: 0, y2: 0 },
    demoCursor: { x: 0, y: 0 },
    _demoRafId: null,
    _howToPlayTimers: [],
    selectedProductId: null,
    selectedUspId: null,
    matchedIds: [],
    justMatchedId: null,
    scoreDelta: null,
    scoreDeltaPositive: true,
    wrongPair: { productId: null, uspId: null },
    pointerDrag: emptyDragState(),
    score: 0,
    attempts: 0,
    streak: 0,
    bestStreak: 0,
    elapsedSeconds: 0,
    _startTimeMs: null,
    timerId: null,
    connectors: [],
    liveDragLine: null,
    _dragRafId: null,
    _pendingPointer: null,
    _feedbackTimer: null,
    _scoreBurstTimer: null,
    _justMatchedTimer: null,
    _wrongPairTimer: null,
    _suppressClickTimer: null,
    feedback: {
        type: 'neutral',
        message: 'Tip: Drag and Drop or tap to connect',
    },

    init() {
        this.canFullscreen = Boolean(
            document.fullscreenEnabled ||
                document.webkitFullscreenEnabled ||
                document.msFullscreenEnabled,
        );
        this.resetGame();
        this._onFullscreenChange = () => {
            this.isFullscreen = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
            this.$nextTick(() => this.updateConnectors());
        };
        document.addEventListener('fullscreenchange', this._onFullscreenChange);
        document.addEventListener('webkitfullscreenchange', this._onFullscreenChange);
    },

    destroy() {
        this.stopTimer();
        this.clearHowToPlayTimers();
        this.clearAllActionTimers();
        if (this._dragRafId !== null) {
            cancelAnimationFrame(this._dragRafId);
            this._dragRafId = null;
        }
        if (this._onFullscreenChange) {
            document.removeEventListener('fullscreenchange', this._onFullscreenChange);
            document.removeEventListener('webkitfullscreenchange', this._onFullscreenChange);
        }
    },

    clearAllActionTimers() {
        this.clearFeedbackTimer();
        ['_scoreBurstTimer', '_justMatchedTimer', '_wrongPairTimer', '_suppressClickTimer'].forEach((key) => {
            if (this[key] !== null) {
                clearTimeout(this[key]);
                this[key] = null;
            }
        });
    },

    clearFeedbackTimer() {
        if (this._feedbackTimer !== null) {
            clearTimeout(this._feedbackTimer);
            this._feedbackTimer = null;
        }
    },

    clearHowToPlayTimers() {
        this._howToPlayTimers.forEach((id) => clearTimeout(id));
        this._howToPlayTimers = [];
        if (this._demoRafId !== null) {
            cancelAnimationFrame(this._demoRafId);
            this._demoRafId = null;
        }
    },

    openHowToPlay() {
        this.clearHowToPlayTimers();
        this.showHowToPlay = true;
        this.demoPhase = 'idle';
        this.demoDragLine = { d: '', x1: 0, y1: 0, x2: 0, y2: 0 };
        this.triggerSound('select');
        this.$nextTick(() => this.updateDemoLine());

        this._howToPlayTimers.push(
            setTimeout(() => {
                this.updateDemoLine();
            }, 280),
            setTimeout(() => {
                this.demoPhase = 'grabbing';
            }, 350),
            setTimeout(() => {
                this.demoPhase = 'dragging';
                this.animateDemoDrag(1350);
            }, 950),
            setTimeout(() => {
                this.demoPhase = 'matched';
                this.triggerSound('match', 1);
                this.$nextTick(() => this.updateDemoLine());
            }, 2450),
            setTimeout(() => {
                this.closeHowToPlay();
            }, 4600),
        );
    },

    animateDemoDrag(durationMs) {
        if (this._demoRafId !== null) {
            cancelAnimationFrame(this._demoRafId);
            this._demoRafId = null;
        }
        this.updateDemoLine();
        const startTime = performance.now();

        const step = (now) => {
            if (!this.showHowToPlay || this.demoPhase !== 'dragging') {
                this._demoRafId = null;
                return;
            }
            const raw = Math.min(1, (now - startTime) / durationMs);
            const eased = raw < 0.5
                ? 4 * raw * raw * raw
                : 1 - Math.pow(-2 * raw + 2, 3) / 2;

            const { x1, y1, x2, y2 } = this.demoLine;
            const curX = x1 + (x2 - x1) * eased;
            const curY = y1 + (y2 - y1) * eased;
            const dx = Math.max(10, (curX - x1) * 0.45);

            this.demoDragLine = {
                d: `M ${x1} ${y1} C ${x1 + dx} ${y1}, ${curX - dx} ${curY}, ${curX} ${curY}`,
                x1,
                y1,
                x2: curX,
                y2: curY,
            };
            this.demoCursor = { x: curX, y: curY };

            if (raw < 1) {
                this._demoRafId = requestAnimationFrame(step);
            } else {
                this._demoRafId = null;
            }
        };

        this._demoRafId = requestAnimationFrame(step);
    },

    updateDemoLine() {
        const stage = this.$refs.demoStage;
        const source = this.$refs.demoSource;
        const target = this.$refs.demoTarget;
        if (!stage || !source || !target || !this.showHowToPlay) return;

        const stageRect = stage.getBoundingClientRect();
        const sourceRect = source.getBoundingClientRect();
        const targetRect = target.getBoundingClientRect();

        if (stageRect.width === 0 || sourceRect.width === 0 || targetRect.width === 0) return;

        const x1 = sourceRect.right - stageRect.left;
        const y1 = sourceRect.top + sourceRect.height / 2 - stageRect.top;
        const x2 = targetRect.left - stageRect.left;
        const y2 = targetRect.top + targetRect.height / 2 - stageRect.top;
        const dx = (x2 - x1) * 0.45;

        this.demoLine = {
            d: `M ${x1} ${y1} C ${x1 + dx} ${y1}, ${x2 - dx} ${y2}, ${x2} ${y2}`,
            x1,
            y1,
            x2,
            y2,
        };
        if (this.demoPhase === 'idle' || this.demoPhase === 'grabbing') {
            this.demoCursor = { x: x1, y: y1 };
        }
    },

    closeHowToPlay() {
        this.clearHowToPlayTimers();
        this.showHowToPlay = false;
        this.demoPhase = 'idle';
    },

    toggleFullscreen() {
        try {
            if (document.fullscreenElement || document.webkitFullscreenElement) {
                if (document.exitFullscreen) {
                    Promise.resolve(document.exitFullscreen()).catch(() => {});
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                }
            } else {
                const el = document.documentElement;
                if (el.requestFullscreen) {
                    Promise.resolve(el.requestFullscreen()).catch(() => {});
                } else if (el.webkitRequestFullscreen) {
                    el.webkitRequestFullscreen();
                } else if (el.msRequestFullscreen) {
                    el.msRequestFullscreen();
                }
            }
        } catch {
            // Ignore if browser/device restricts fullscreen
        }
    },

    toggleSound() {
        this.soundEnabled = !this.soundEnabled;
        if (this.soundEnabled) {
            playGameSound('select');
        }
    },

    triggerSound(kind, streak = 1) {
        if (this.soundEnabled) {
            playGameSound(kind, streak);
        }
    },

    startGame() {
        this.closeHowToPlay();
        this.started = true;
        this.startTimer();
        this.triggerSound('start');
        this.feedback = {
            type: 'info',
            message: 'Drag and Drop or tap to connect.',
        };
    },

    resetGame(autoStart = false) {
        this.stopTimer();
        this.clearAllActionTimers();
        if (this._completionTimer !== null) {
            clearTimeout(this._completionTimer);
            this._completionTimer = null;
        }
        this.showCompletionModal = false;
        if (this._dragRafId !== null) {
            cancelAnimationFrame(this._dragRafId);
            this._dragRafId = null;
        }
        this._pendingPointer = null;
        this.started = autoStart;
        this.products = shuffleArray(this.pairs);
        let shuffledUsps = shuffleArray(this.pairs);

        if (shuffledUsps.every((item, idx) => item.id === this.products[idx].id)) {
            shuffledUsps = shuffleArray(this.pairs);
        }

        this.usps = shuffledUsps;
        this.selectedProductId = null;
        this.selectedUspId = null;
        this.matchedIds = [];
        this.justMatchedId = null;
        this.scoreDelta = null;
        this.wrongPair = { productId: null, uspId: null };
        this.pointerDrag = emptyDragState();
        this.liveDragLine = null;
        this.score = 0;
        this.attempts = 0;
        this.streak = 0;
        this.bestStreak = 0;
        this.elapsedSeconds = 0;
        this._startTimeMs = null;
        this.connectors = [];

        if (autoStart) {
            this.startTimer();
            this.triggerSound('start');
            this.feedback = {
                type: 'info',
                message: 'Drag and Drop or tap to connect.',
            };
        } else {
            this.feedback = {
                type: 'neutral',
                message: 'Press Start Challenge to begin!',
            };
        }
    },

    showScoreBurst(amount, positive) {
        if (this._scoreBurstTimer !== null) {
            clearTimeout(this._scoreBurstTimer);
            this._scoreBurstTimer = null;
        }
        this.scoreDelta = null;
        this.$nextTick(() => {
            this.scoreDeltaPositive = positive;
            this.scoreDelta = positive ? `+${amount}` : `${amount}`;
            this._scoreBurstTimer = setTimeout(() => {
                this.scoreDelta = null;
                this._scoreBurstTimer = null;
            }, 900);
        });
    },

    get matchedCount() {
        return this.matchedIds.length;
    },

    get totalPairs() {
        return this.pairs.length;
    },

    get progressPercent() {
        return Math.round((this.matchedCount / this.totalPairs) * 100);
    },

    get isComplete() {
        return this.matchedCount === this.totalPairs;
    },

    get accuracyPercent() {
        if (this.attempts === 0) return 100;
        return Math.max(0, Math.min(100, Math.round((this.matchedCount / this.attempts) * 100)));
    },

    get formattedTime() {
        const mins = Math.floor(this.elapsedSeconds / 60);
        const secs = this.elapsedSeconds % 60;
        return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
    },

    get rankInfo() {
        const acc = this.accuracyPercent;
        if (acc === 100) {
            return { grade: 'S', title: 'Pharma Master!', badge: 'from-[#a3238e] to-[#02437a]' };
        }
        if (acc >= 85) {
            return { grade: 'A', title: 'Clinical Pro!', badge: 'from-[#18a896] to-[#02437a]' };
        }
        if (acc >= 65) {
            return { grade: 'B', title: 'Sharp Clinician!', badge: 'from-[#02437a] to-[#18a896]' };
        }
        return { grade: 'C', title: 'Challenge Complete!', badge: 'from-[#02437a] to-[#a3238e]' };
    },

    startTimer() {
        if (this.timerId !== null) return;
        this._startTimeMs = Date.now() - this.elapsedSeconds * 1000;
        this.timerId = setInterval(() => {
            if (this._startTimeMs !== null) {
                this.elapsedSeconds = Math.max(0, Math.floor((Date.now() - this._startTimeMs) / 1000));
            }
        }, 250);
    },

    stopTimer() {
        if (this._startTimeMs !== null) {
            this.elapsedSeconds = Math.max(0, Math.floor((Date.now() - this._startTimeMs) / 1000));
        }
        if (this.timerId !== null) {
            clearInterval(this.timerId);
            this.timerId = null;
        }
    },

    isMatched(id) {
        return this.matchedIds.includes(id);
    },

    getPairIndex(id) {
        return this.matchedIds.indexOf(id);
    },

    getPairBadgeClass(id) {
        const idx = this.getPairIndex(id);
        if (idx === -1) return '';
        return PAIR_PALETTE[idx % PAIR_PALETTE.length].badge;
    },

    getPairCardClass(id) {
        const idx = this.getPairIndex(id);
        if (idx === -1) return '';
        return PAIR_PALETTE[idx % PAIR_PALETTE.length].card;
    },

    getPairDotClass(id) {
        const idx = this.getPairIndex(id);
        if (idx === -1) return '';
        return PAIR_PALETTE[idx % PAIR_PALETTE.length].dot;
    },

    getMatchedProductName(id) {
        const item = this.pairs.find((p) => p.id === id);
        return item ? item.product : '';
    },

    getBrandLogoUrl(itemOrFile) {
        if (!itemOrFile) return '';
        if (typeof itemOrFile === 'object') {
            if (itemOrFile.logoUrl) return itemOrFile.logoUrl;
            itemOrFile = itemOrFile.logoFile;
        }
        if (!itemOrFile) return '';
        const base = (window.PHARMA_GAME_CONFIG?.brandsBaseUrl || '/images/brands').replace(/\/+$/, '');
        return `${base}/${itemOrFile}`;
    },

    isWrongProduct(id) {
        return this.wrongPair.productId === id;
    },

    isWrongUsp(id) {
        return this.wrongPair.uspId === id;
    },

    isDraggingCard(type, id) {
        return this.pointerDrag.active && this.pointerDrag.type === type && this.pointerDrag.id === id;
    },

    isDropTarget(type, id) {
        return this.pointerDrag.active && this.pointerDrag.overType === type && this.pointerDrag.overId === id;
    },

    selectProduct(id) {
        if (this.pointerDrag.suppressClick) return;
        if (this.isMatched(id) || this.wrongPair.productId !== null) return;

        if (!this.started) {
            this.started = true;
            this.startTimer();
        }

        if (this.selectedProductId === id) {
            this.selectedProductId = null;
            return;
        }

        this.selectedProductId = id;
        this.clearFeedbackTimer();
        this.triggerSound('select');

        if (this.selectedUspId !== null) {
            this.evaluateMatch(id, this.selectedUspId);
        } else {
            const item = this.pairs.find((p) => p.id === id);
            this.feedback = {
                type: 'info',
                message: `Selected "${item.product}" — tap its USP.`,
            };
        }
    },

    selectUsp(id) {
        if (this.pointerDrag.suppressClick) return;
        if (this.isMatched(id) || this.wrongPair.uspId !== null) return;
        if (this.selectedProductId === null) return;

        this.clearFeedbackTimer();
        this.evaluateMatch(this.selectedProductId, id);
    },

    onPointerDown(type, item, event) {
        if (type === 'usp') return;
        if (this.isMatched(item.id) || this.wrongPair.productId !== null) return;
        if (event.pointerType === 'mouse' && event.button !== 0) return;

        this.pointerDrag = {
            tracking: true,
            active: false,
            pointerId: event.pointerId,
            type,
            id: item.id,
            label: type === 'product' ? item.product : item.usp,
            logoUrl: type === 'product' ? this.getBrandLogoUrl(item) : '',
            startX: event.clientX,
            startY: event.clientY,
            x: event.clientX,
            y: event.clientY,
            overType: null,
            overId: null,
            suppressClick: false,
        };
    },

    onPointerMove(event) {
        if (!this.pointerDrag.tracking || event.pointerId !== this.pointerDrag.pointerId) return;

        const dx = event.clientX - this.pointerDrag.startX;
        const dy = event.clientY - this.pointerDrag.startY;

        if (!this.pointerDrag.active) {
            if (Math.hypot(dx, dy) < DRAG_THRESHOLD_PX) return;

            this.pointerDrag.active = true;
            this.pointerDrag.suppressClick = true;
            this.selectedProductId = null;
            this.selectedUspId = null;
            this.triggerSound('select');

            if (!this.started) {
                this.started = true;
                this.startTimer();
            }
        }

        this._pendingPointer = { x: event.clientX, y: event.clientY };
        if (this._dragRafId === null) {
            this._dragRafId = requestAnimationFrame(() => {
                this._dragRafId = null;
                if (!this.pointerDrag.active || !this._pendingPointer) return;

                const { x, y } = this._pendingPointer;
                this.pointerDrag.x = x;
                this.pointerDrag.y = y;
                this.updateDropTarget(x, y);
                this.updateLiveDragLine(x, y);
            });
        }
    },

    updateDropTarget(clientX, clientY) {
        const hit = document.elementFromPoint(clientX, clientY);
        const target = hit ? hit.closest('[data-drop-type][data-drop-id]') : null;

        if (!target) {
            this.pointerDrag.overType = null;
            this.pointerDrag.overId = null;
            return;
        }

        const targetType = target.getAttribute('data-drop-type');
        const targetId = Number(target.getAttribute('data-drop-id'));

        if (targetType !== this.pointerDrag.type && !this.isMatched(targetId)) {
            this.pointerDrag.overType = targetType;
            this.pointerDrag.overId = targetId;
        } else {
            this.pointerDrag.overType = null;
            this.pointerDrag.overId = null;
        }
    },

    updateLiveDragLine(clientX, clientY) {
        const board = this.$refs.board;
        if (!board || !this.pointerDrag.active) {
            this.liveDragLine = null;
            return;
        }

        const isDesktop = window.innerWidth >= 1024;
        const boardRect = board.getBoundingClientRect();
        const isProductSource = this.pointerDrag.type === 'product';
        const sourceSelector = isProductSource
            ? `[data-product-id="${this.pointerDrag.id}"]`
            : `[data-usp-id="${this.pointerDrag.id}"]`;
        const sourceEl = board.querySelector(sourceSelector);
        if (!sourceEl) {
            this.liveDragLine = null;
            return;
        }

        const sourceRect = sourceEl.getBoundingClientRect();
        const x1 = isDesktop
            ? (isProductSource ? sourceRect.right : sourceRect.left) - boardRect.left
            : sourceRect.left + sourceRect.width / 2 - boardRect.left;
        const y1 = isDesktop
            ? sourceRect.top + sourceRect.height / 2 - boardRect.top
            : (isProductSource ? sourceRect.bottom : sourceRect.top) - boardRect.top;

        let x2 = clientX - boardRect.left;
        let y2 = clientY - boardRect.top;

        // Magnetically snap beam endpoint to hovered valid drop target
        if (this.pointerDrag.overType && this.pointerDrag.overId !== null) {
            const targetSelector =
                this.pointerDrag.overType === 'product'
                    ? `[data-product-id="${this.pointerDrag.overId}"]`
                    : `[data-usp-id="${this.pointerDrag.overId}"]`;
            const targetEl = board.querySelector(targetSelector);
            if (targetEl) {
                const targetRect = targetEl.getBoundingClientRect();
                if (isDesktop) {
                    x2 = (this.pointerDrag.overType === 'product' ? targetRect.right : targetRect.left) - boardRect.left;
                    y2 = targetRect.top + targetRect.height / 2 - boardRect.top;
                } else {
                    x2 = targetRect.left + targetRect.width / 2 - boardRect.left;
                    y2 = (this.pointerDrag.overType === 'product' ? targetRect.bottom : targetRect.top) - boardRect.top;
                }
            }
        }

        let d;
        if (isDesktop) {
            const dx = Math.max(Math.abs(x2 - x1) * 0.45, 48);
            const cx1 = isProductSource ? x1 + dx : x1 - dx;
            const cx2 = isProductSource ? x2 - dx : x2 + dx;
            d = `M ${x1} ${y1} C ${cx1} ${y1}, ${cx2} ${y2}, ${x2} ${y2}`;
        } else {
            const dy = Math.max(Math.abs(y2 - y1) * 0.45, 36);
            const cy1 = isProductSource ? y1 + dy : y1 - dy;
            const cy2 = isProductSource ? y2 - dy : y2 + dy;
            d = `M ${x1} ${y1} C ${x1} ${cy1}, ${x2} ${cy2}, ${x2} ${y2}`;
        }

        this.liveDragLine = {
            d,
            x1,
            y1,
            x2,
            y2,
            stroke: isProductSource ? '#a3238e' : '#18a896',
        };
    },

    onPointerUp(event) {
        if (!this.pointerDrag.tracking || event.pointerId !== this.pointerDrag.pointerId) return;

        if (this._dragRafId !== null) {
            cancelAnimationFrame(this._dragRafId);
            this._dragRafId = null;
        }
        this._pendingPointer = null;

        const wasActive = this.pointerDrag.active;
        const sourceType = this.pointerDrag.type;
        const sourceId = this.pointerDrag.id;

        if (wasActive) {
            this.updateDropTarget(event.clientX, event.clientY);
        }

        const targetType = this.pointerDrag.overType;
        const targetId = this.pointerDrag.overId;

        this.pointerDrag = emptyDragState();
        this.liveDragLine = null;

        if (wasActive) {
            this.pointerDrag.suppressClick = true;
            if (this._suppressClickTimer !== null) {
                clearTimeout(this._suppressClickTimer);
            }
            this._suppressClickTimer = setTimeout(() => {
                this.pointerDrag.suppressClick = false;
                this._suppressClickTimer = null;
            }, 150);

            if (targetType && targetId && targetType !== sourceType && !this.isMatched(targetId)) {
                const productId = sourceType === 'product' ? sourceId : targetId;
                const uspId = sourceType === 'usp' ? sourceId : targetId;
                this.evaluateMatch(productId, uspId);
            }
        }
    },

    onPointerCancel(event) {
        if (!this.pointerDrag.tracking || event.pointerId !== this.pointerDrag.pointerId) return;
        if (this._dragRafId !== null) {
            cancelAnimationFrame(this._dragRafId);
            this._dragRafId = null;
        }
        this._pendingPointer = null;
        this.pointerDrag = emptyDragState();
        this.liveDragLine = null;
    },

    evaluateMatch(productId, uspId) {
        if (this.isComplete || this.isMatched(productId) || this.isMatched(uspId) || this.wrongPair.productId !== null) {
            return;
        }
        this.started = true;
        this.startTimer();
        this.attempts += 1;
        this.selectedProductId = null;
        this.selectedUspId = null;
        this.clearFeedbackTimer();

        if (productId === uspId) {
            this.matchedIds.push(productId);
            this.streak += 1;
            this.bestStreak = Math.max(this.bestStreak, this.streak);
            const bonus = this.streak > 1 ? (this.streak - 1) * 20 : 0;
            const gained = 100 + bonus;
            this.score += gained;
            this.justMatchedId = productId;
            this.showScoreBurst(gained, true);

            const matchedPair = this.pairs.find((p) => p.id === productId);
            this.feedback = {
                type: 'success',
                message:
                    bonus > 0
                        ? `COMBO ${this.streak}x! ${matchedPair.product} matched (+${gained} pts)`
                        : `Matched ${matchedPair.product}! +100 pts`,
            };

            if (this._justMatchedTimer !== null) {
                clearTimeout(this._justMatchedTimer);
            }
            this._justMatchedTimer = setTimeout(() => {
                if (this.justMatchedId === productId) {
                    this.justMatchedId = null;
                }
                this._justMatchedTimer = null;
            }, 400);

            this.$nextTick(() => this.updateConnectors());

            if (this.isComplete) {
                this.stopTimer();
                this.triggerSound('match', this.streak);
                this.submitGameResult();
                if (this._completionTimer !== null) {
                    clearTimeout(this._completionTimer);
                }
                this._completionTimer = setTimeout(() => {
                    this.showCompletionModal = true;
                    this.triggerSound('win');
                    this._completionTimer = null;
                }, 500);
            } else {
                this.triggerSound('match', this.streak);
            }
        } else {
            this.streak = 0;
            const prevScore = this.score;
            const penalty = Math.min(prevScore, 10);
            this.score = prevScore - penalty;
            if (penalty > 0) {
                this.showScoreBurst(-penalty, false);
            }
            this.wrongPair = { productId, uspId };
            this.triggerSound('error');
            this.feedback = {
                type: 'error',
                message: 'Oops! Not a match — try another USP.',
            };

            this._feedbackTimer = setTimeout(() => {
                if (this.feedback.type === 'error') {
                    this.feedback = {
                        type: 'neutral',
                        message: 'Tip: Drag and Drop or tap to connect',
                    };
                }
                this._feedbackTimer = null;
            }, 2500);

            if (this._wrongPairTimer !== null) {
                clearTimeout(this._wrongPairTimer);
            }
            this._wrongPairTimer = setTimeout(() => {
                this.wrongPair = { productId: null, uspId: null };
                this._wrongPairTimer = null;
            }, 420);
        }
    },

    submitGameResult() {
        const submitUrl = window.PHARMA_GAME_CONFIG?.submitUrl;
        if (!submitUrl) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        fetch(submitUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                score: this.score,
                attempts: this.attempts,
                time_taken_seconds: this.elapsedSeconds,
            }),
        }).catch(() => {
            // Keep completion UX smooth even if network fails
        });
    },

    updateConnectors() {
        if (this.showHowToPlay) {
            this.updateDemoLine();
        }
        const board = this.$refs.board;
        if (!board || !this.started) return;

        const isDesktop = window.innerWidth >= 1024;
        const boardRect = board.getBoundingClientRect();
        const lines = [];

        this.matchedIds.forEach((id, idx) => {
            const prodEl = board.querySelector(`[data-product-id="${id}"]`);
            const uspEl = board.querySelector(`[data-usp-id="${id}"]`);
            if (!prodEl || !uspEl) return;

            const prodRect = prodEl.getBoundingClientRect();
            const uspRect = uspEl.getBoundingClientRect();

            if (isDesktop) {
                const x1 = prodRect.right - boardRect.left;
                const y1 = prodRect.top + prodRect.height / 2 - boardRect.top;
                const x2 = uspRect.left - boardRect.left;
                const y2 = uspRect.top + uspRect.height / 2 - boardRect.top;

                if (x2 > x1 + 8) {
                    const dx = (x2 - x1) * 0.45;
                    const d = `M ${x1} ${y1} C ${x1 + dx} ${y1}, ${x2 - dx} ${y2}, ${x2} ${y2}`;
                    lines.push({
                        id,
                        d,
                        x1,
                        y1,
                        x2,
                        y2,
                        stroke: PAIR_PALETTE[idx % PAIR_PALETTE.length].stroke,
                    });
                }
            } else {
                const x1 = prodRect.left + prodRect.width / 2 - boardRect.left;
                const y1 = prodRect.bottom - boardRect.top;
                const x2 = uspRect.left + uspRect.width / 2 - boardRect.left;
                const y2 = uspRect.top - boardRect.top;

                if (y2 > y1 + 4) {
                    const dy = Math.max((y2 - y1) * 0.45, 32);
                    const d = `M ${x1} ${y1} C ${x1} ${y1 + dy}, ${x2} ${y2 - dy}, ${x2} ${y2}`;
                    lines.push({
                        id,
                        d,
                        x1,
                        y1,
                        x2,
                        y2,
                        stroke: PAIR_PALETTE[idx % PAIR_PALETTE.length].stroke,
                    });
                }
            }
        });

        this.connectors = lines;
    },
}));

window.Alpine = Alpine;
Alpine.start();