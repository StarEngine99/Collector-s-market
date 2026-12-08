(() => {
    const experience = document.getElementById('wishExperience');
    if (!experience) return;

    const spinBalance = document.getElementById('wishSpinBalance');
    const pointBalance = document.getElementById('wishPointBalance');
    const pityRemaining = document.getElementById('wishPityRemaining');
    const pityMessage = document.getElementById('wishPityMessage');
    const resultGrid = document.getElementById('wishResultGrid');
    const historyGrid = document.getElementById('wishHistoryGrid');
    const resultSummary = document.getElementById('wishResultSummary');
    const animation = document.getElementById('wishAnimation');
    const animationRank = document.getElementById('wishAnimationRank');
    const animationPrize = document.getElementById('wishAnimationPrize');
    const animationPrizeImage = document.getElementById('wishAnimationPrizeImage');
    const animationPrizeIcon = document.getElementById('wishAnimationPrizeIcon');
    const animationPrizeStars = document.getElementById('wishAnimationPrizeStars');
    const animationPrizeTitle = document.getElementById('wishAnimationPrizeTitle');
    const animationPrizeCaption = document.getElementById('wishAnimationPrizeCaption');
    const skipButton = document.getElementById('wishSkipAnimation');
    const soundToggle = document.getElementById('wishSoundToggle');
    const drawButtons = [...document.querySelectorAll('[data-wish-draw]')];
    const pityThreshold = Number(experience.dataset.pityThreshold);
    const pointsPerSpin = Number(experience.dataset.pointsPerSpin);
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let soundEnabled = localStorage.getItem('collectorWishSound') !== 'off';
    let audioContext = null;
    let finishAnimation = null;
    let rankTimer = null;
    let prizeTimer = null;
    let drawing = false;

    const rarityOrder = { common: 0, rare: 1, special: 2 };
    const rarityLabels = { common: 'Thường', rare: 'Hiếm', special: 'Đặc biệt' };
    const rarityRanks = {
        common: '★★★ · THƯỜNG',
        rare: '★★★★ · HIẾM',
        special: '★★★★★ · ĐẶC BIỆT',
    };

    const updateSoundButton = () => {
        soundToggle.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
        soundToggle.innerHTML = soundEnabled
            ? '<i class="bi bi-volume-up-fill me-1"></i><span>Âm thanh: bật</span>'
            : '<i class="bi bi-volume-mute-fill me-1"></i><span>Âm thanh: tắt</span>';
    };

    const getAudioContext = () => {
        if (!soundEnabled || !window.AudioContext) return null;
        if (!audioContext) audioContext = new window.AudioContext();
        if (audioContext.state === 'suspended') void audioContext.resume();
        return audioContext;
    };

    const tone = (frequency, duration, type = 'sine', gainValue = 0.045, endFrequency = null, delay = 0) => {
        const context = getAudioContext();
        if (!context) return;

        const start = context.currentTime + delay;
        const oscillator = context.createOscillator();
        const gain = context.createGain();
        oscillator.type = type;
        oscillator.frequency.setValueAtTime(frequency, start);
        if (endFrequency !== null) {
            oscillator.frequency.exponentialRampToValueAtTime(Math.max(1, endFrequency), start + duration);
        }
        gain.gain.setValueAtTime(gainValue, start);
        gain.gain.exponentialRampToValueAtTime(0.001, start + duration);
        oscillator.connect(gain);
        gain.connect(context.destination);
        oscillator.start(start);
        oscillator.stop(start + duration);
    };

    const playSound = (name, rarity = 'common') => {
        if (!soundEnabled) return;
        if (name === 'meteor') {
            tone(880, .55, 'sawtooth', .035, 130);
        } else if (name === 'burst') {
            tone(220, .5, 'sine', .07, 880);
            tone(440, .65, 'triangle', .025, 1320, .04);
        } else if (name === 'flip') {
            tone(350, .11, 'triangle', .025, 720);
        } else if (rarity === 'special') {
            tone(660, .5, 'sine', .055);
            tone(990, .65, 'sine', .04, null, .13);
            tone(1320, .8, 'triangle', .025, null, .26);
        } else if (rarity === 'rare') {
            tone(520, .35, 'triangle', .045);
            tone(780, .45, 'sine', .03, null, .1);
        } else {
            tone(320, .28, 'sine', .025);
        }
    };

    const updateDrawAvailability = () => {
        const spins = Number(experience.dataset.spinCount);
        const points = Number(experience.dataset.pointBalance);

        drawButtons.forEach((button) => {
            const count = Number(button.dataset.wishDraw);
            const missing = Math.max(0, count - spins);
            const cost = missing * pointsPerSpin;
            const exchangeMissing = missing > 0;
            const label = button.querySelector('[data-wish-draw-label]');

            button.dataset.wishExchangeMissing = exchangeMissing ? 'true' : 'false';
            button.disabled = points < cost;
            if (label) {
                label.textContent = exchangeMissing
                    ? `Đổi ${new Intl.NumberFormat('vi-VN').format(cost)} điểm & quay ${count}`
                    : `Quay ${count}`;
            }
        });
    };

    const updateBalance = (spins, points) => {
        const spinValue = Math.max(0, Number(spins));
        const pointsValue = Math.max(0, Number(points));
        spinBalance.textContent = new Intl.NumberFormat('vi-VN').format(spinValue);
        pointBalance.textContent = new Intl.NumberFormat('vi-VN').format(pointsValue);
        experience.dataset.spinCount = spinValue;
        experience.dataset.pointBalance = pointsValue;
        updateDrawAvailability();
    };

    const updatePity = (remaining) => {
        const value = Math.max(0, Number(remaining));
        const used = Math.max(0, pityThreshold - value);
        const percent = Math.min(100, Math.floor((used / Math.max(1, pityThreshold)) * 100));
        pityRemaining.textContent = new Intl.NumberFormat('vi-VN').format(value);
        pityMessage.textContent = `Còn ${new Intl.NumberFormat('vi-VN').format(value)} lượt nữa chắc chắn trúng Đặc biệt.`;
        experience.dataset.pityRemaining = value;
        const progress = document.querySelector('.wish-pity-meter .progress');
        const bar = progress?.querySelector('.progress-bar');
        if (progress && bar) {
            progress.setAttribute('aria-valuenow', String(percent));
            bar.style.width = `${percent}%`;
        }
    };

    const showAnimation = (rarity, reward) => new Promise((resolve) => {
        if (!animation || reducedMotion) {
            resolve(true);
            return;
        }
        let finished = false;
        let skipped = false;
        const finish = (wasSkipped = false) => {
            if (finished) return;
            finished = true;
            skipped = wasSkipped;
            window.clearTimeout(timer);
            window.clearTimeout(rankTimer);
            window.clearTimeout(prizeTimer);
            rankTimer = null;
            prizeTimer = null;
            animation.classList.remove('is-active', 'wish-flare-special', 'wish-flare-rare', 'wish-flare-common');
            animationRank.classList.remove('is-visible');
            animationPrize.classList.remove('is-visible');
            animationRank.textContent = '';
            animationPrizeTitle.textContent = '';
            animationPrizeCaption.textContent = '';
            animationPrizeStars.textContent = '';
            animationPrizeImage.hidden = true;
            animationPrizeImage.removeAttribute('src');
            animationPrizeIcon.hidden = false;
            animationPrize.setAttribute('aria-hidden', 'true');
            animation.setAttribute('aria-hidden', 'true');
            finishAnimation = null;
            resolve(skipped);
        };
        const timer = window.setTimeout(() => finish(), 2500);
        finishAnimation = () => finish(true);
        animationRank.classList.remove('is-visible');
        animationPrize.classList.remove('is-visible');
        animation.classList.add('is-active', `wish-flare-${rarity}`);
        animation.setAttribute('aria-hidden', 'false');
        animationRank.textContent = rarityRanks[rarity] || rarityRanks.common;
        rankTimer = window.setTimeout(() => animationRank.classList.add('is-visible'), 700);
        if (reward) {
            animationPrize.setAttribute('aria-hidden', 'false');
            animationPrizeTitle.textContent = reward.title;
            animationPrizeCaption.textContent = reward.caption || '';
            animationPrizeStars.textContent = rarityRanks[reward.rarity] || rarityRanks.common;
            animationPrizeIcon.innerHTML = reward.rarity === 'rare'
                ? '<i class="bi bi-ticket-perforated"></i>'
                : '<i class="bi bi-stars"></i>';
            if (reward.image_url) {
                animationPrizeImage.src = reward.image_url;
                animationPrizeImage.alt = reward.title;
                animationPrizeImage.hidden = false;
                animationPrizeIcon.hidden = true;
            } else {
                animationPrizeImage.hidden = true;
                animationPrizeIcon.hidden = false;
            }
            prizeTimer = window.setTimeout(() => animationPrize.classList.add('is-visible'), 1150);
        }
        playSound('meteor');
        window.setTimeout(() => playSound('burst'), 650);
    });

    const cardElement = (html) => {
        const template = document.createElement('template');
        template.innerHTML = html.trim();
        return template.content.firstElementChild;
    };

    const wait = (milliseconds) => new Promise((resolve) => window.setTimeout(resolve, milliseconds));

    const revealRewards = async (rewards, skipped) => {
        resultGrid.replaceChildren();
        const timestamp = new Intl.DateTimeFormat('vi-VN', { dateStyle: 'short', timeStyle: 'short' }).format(new Date());
        for (const reward of rewards) {
            const card = cardElement(reward.card_html);
            if (!card) continue;
            if (!skipped) card.classList.add('wish-card-reveal');
            resultGrid.append(card);
            if (historyGrid) {
                const historyCard = card.cloneNode(true);
                const caption = historyCard.querySelector('.wish-reward-card__caption');
                if (caption) caption.textContent = `Ngày quay: ${timestamp} · Lượt bảo hiểm: ${reward.pity_step}`;
                const emptyMessage = historyGrid.querySelector('.text-muted.text-center');
                if (emptyMessage) emptyMessage.remove();
                historyGrid.prepend(historyCard);
                while (historyGrid.children.length > 10) historyGrid.lastElementChild.remove();
            }
            if (!skipped) {
                playSound('flip');
                await wait(140);
                playSound('reveal', reward.rarity);
                await wait(270);
            }
        }
        const counts = rewards.reduce((total, reward) => {
            total[reward.rarity] = (total[reward.rarity] || 0) + 1;
            return total;
        }, {});
        resultSummary.textContent = Object.entries(counts)
            .map(([rarity, count]) => `${rarityLabels[rarity]}: ${count}`)
            .join(' · ');
    };

    soundToggle.addEventListener('click', () => {
        soundEnabled = !soundEnabled;
        localStorage.setItem('collectorWishSound', soundEnabled ? 'on' : 'off');
        updateSoundButton();
    });
    skipButton?.addEventListener('click', () => finishAnimation?.());

    drawButtons.forEach((button) => {
        button.addEventListener('click', async () => {
            if (drawing) return;
            const count = Number(button.dataset.wishDraw);
            if (!Number.isInteger(count) || ![1, 10].includes(count)) return;
            drawing = true;
            drawButtons.forEach((item) => {
                item.disabled = true;
            });

            try {
                getAudioContext();
                const response = await fetch(experience.dataset.drawUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        spin_count: count,
                        exchange_missing: button.dataset.wishExchangeMissing === 'true',
                    }),
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Không thể thực hiện lượt quay.');

                updateBalance(payload.spins_remaining, payload.points_remaining);
                updatePity(payload.pity_remaining);
                const featuredReward = payload.results.reduce((best, reward) => (
                    !best || rarityOrder[reward.rarity] > rarityOrder[best.rarity] ? reward : best
                ), null);
                const skipped = await showAnimation(payload.highest_rarity, featuredReward);
                resultSummary.classList.remove('text-danger');
                await revealRewards(payload.results, skipped);
            } catch (error) {
                resultSummary.textContent = error.message || 'Đã xảy ra lỗi khi quay.';
                resultSummary.classList.add('text-danger');
            } finally {
                drawing = false;
                updateDrawAvailability();
            }
        });
    });

    updateSoundButton();
    updateDrawAvailability();
})();
