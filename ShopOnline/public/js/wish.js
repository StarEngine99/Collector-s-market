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
    const scene = document.getElementById('wishScene');
    const fallVideo = document.getElementById('wishFallVideo');
    const dynVideo = document.getElementById('wishDynVideo');
    const revealStage = document.getElementById('wishRevealStage');
    const revealBadge = document.getElementById('wishRevealBadge');
    const revealTitle = document.getElementById('wishRevealTitle');
    const revealStars = document.getElementById('wishRevealStars');
    const revealCaption = document.getElementById('wishRevealCaption');
    const revealImage = document.getElementById('wishRevealImage');
    const revealIcon = document.getElementById('wishRevealIcon');
    const revealCounter = document.getElementById('wishRevealCounter');
    const revealHint = document.getElementById('wishRevealHint');
    const skipButton = document.getElementById('wishSkipAnimation');
    const soundToggle = document.getElementById('wishSoundToggle');
    const drawButtons = [...document.querySelectorAll('[data-wish-draw]')];
    const pityThreshold = Number(experience.dataset.pityThreshold);
    const pointsPerSpin = Number(experience.dataset.pointsPerSpin);
    const mediaBase = (experience.dataset.mediaBase || '/media/wish').replace(/\/+$/, '');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let soundEnabled = localStorage.getItem('collectorWishSound') !== 'off';
    let audioContext = null;
    let cancelAnimation = null;
    let drawing = false;

    const rarityLabels = { common: 'Thường', rare: 'Hiếm', special: 'Đặc biệt' };
    const rarityStars = { common: 3, rare: 4, special: 5 };
    const rarityBadges = {
        common: '★★★ · THƯỜNG',
        rare: '★★★★ · HIẾM',
        special: '★★★★★ · ĐẶC BIỆT',
    };

    const soundPaths = {
        fall: `${mediaBase}/sound/soundfall.mp3`,
        3: `${mediaBase}/sound/3star.mp3`,
        4: `${mediaBase}/sound/4star.mp3`,
        5: `${mediaBase}/sound/5star.mp3`,
    };
    const audioClips = Object.fromEntries(
        Object.entries(soundPaths).map(([key, src]) => {
            const audio = new Audio(src);
            audio.preload = 'auto';
            return [key, audio];
        })
    );

    const stopAudioClips = () => {
        Object.values(audioClips).forEach((audio) => {
            try {
                audio.pause();
                audio.currentTime = 0;
            } catch {
                // Ignore media reset errors.
            }
        });
    };

    const playAudioClip = (key) => {
        if (!soundEnabled) return;
        const clip = audioClips[key];
        if (!clip) return;
        stopAudioClips();
        try {
            clip.currentTime = 0;
            const playPromise = clip.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(() => {});
            }
        } catch {
            // Ignore autoplay restriction errors.
        }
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

    const tone = (frequency, duration, type = 'sine', gainValue = 0.04, endFrequency = null, delay = 0) => {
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

    const playCardTone = (name, rarity = 'common') => {
        if (!soundEnabled) return;
        if (name === 'flip') {
            tone(350, .1, 'triangle', .022, 720);
        } else if (rarity === 'special') {
            tone(660, .45, 'sine', .05);
            tone(990, .55, 'sine', .035, null, .12);
        } else if (rarity === 'rare') {
            tone(520, .3, 'triangle', .04);
            tone(780, .38, 'sine', .025, null, .09);
        } else {
            tone(320, .24, 'sine', .02);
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

    const resetVideoElement = (video) => {
        if (!video) return;
        video.classList.remove('is-visible');
        try {
            video.pause();
            video.removeAttribute('src');
            video.load();
        } catch {
            // Ignore video cleanup errors.
        }
    };

    const playVideoClip = (video, src, fallbackMs, signal, interruptRef) => new Promise((resolve) => {
        if (!video || signal.aborted) {
            resolve();
            return;
        }

        let settled = false;
        let timeoutId = null;

        const done = () => {
            if (settled) return;
            settled = true;
            if (timeoutId !== null) window.clearTimeout(timeoutId);
            video.removeEventListener('ended', done);
            video.removeEventListener('error', done);
            signal.removeEventListener('abort', done);
            if (interruptRef) interruptRef.current = null;
            resolve();
        };

        if (interruptRef) {
            interruptRef.current = done;
        }

        video.addEventListener('ended', done);
        video.addEventListener('error', done);
        signal.addEventListener('abort', done, { once: true });
        timeoutId = window.setTimeout(done, fallbackMs);

        video.src = src;
        video.currentTime = 0;
        video.classList.add('is-visible');

        const playPromise = video.play();
        if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(() => done());
        }
    });

    const waitSkippable = (ms, signal, interruptRef) => new Promise((resolve) => {
        if (signal.aborted) {
            resolve();
            return;
        }
        let settled = false;
        const done = () => {
            if (settled) return;
            settled = true;
            window.clearTimeout(timer);
            signal.removeEventListener('abort', done);
            if (interruptRef) interruptRef.current = null;
            resolve();
        };
        if (interruptRef) interruptRef.current = done;
        const timer = window.setTimeout(done, ms);
        signal.addEventListener('abort', done, { once: true });
    });

    const populateRevealReward = (reward) => {
        const starCount = rarityStars[reward.rarity] || 3;
        animation.classList.remove('wish-flare-special', 'wish-flare-rare', 'wish-flare-common');
        animation.classList.add(`wish-flare-${reward.rarity || 'common'}`);

        revealBadge.textContent = rarityBadges[reward.rarity] || rarityBadges.common;
        revealTitle.textContent = reward.title || '';
        revealCaption.textContent = reward.caption || '';

        revealStars.replaceChildren();
        revealStars.setAttribute('aria-label', `${starCount} sao`);
        for (let i = 0; i < starCount; i++) {
            const starImg = document.createElement('img');
            starImg.src = `${mediaBase}/ui/star.png`;
            starImg.alt = '';
            starImg.className = 'wish-scene__star-img';
            revealStars.append(starImg);
        }

        revealIcon.innerHTML = reward.rarity === 'rare'
            ? '<i class="bi bi-ticket-perforated"></i>'
            : '<i class="bi bi-stars"></i>';

        if (reward.image_url) {
            revealImage.src = reward.image_url;
            revealImage.alt = reward.title || '';
            revealImage.hidden = false;
            revealIcon.hidden = true;
        } else {
            revealImage.hidden = true;
            revealImage.removeAttribute('src');
            revealIcon.hidden = false;
        }
    };

    const showAnimation = (highestRarity, rewards, spinCount) => new Promise((resolve) => {
        if (!animation || !scene || reducedMotion || !rewards.length) {
            resolve(true);
            return;
        }

        const controller = new AbortController();
        const { signal } = controller;
        const stepInterrupt = { current: null };
        let phase = 'fall';
        let finished = false;

        const cleanup = (wasSkipped) => {
            if (finished) return;
            finished = true;
            controller.abort();
            stopAudioClips();
            resetVideoElement(fallVideo);
            resetVideoElement(dynVideo);
            animation.classList.remove('is-active', 'wish-flare-special', 'wish-flare-rare', 'wish-flare-common');
            animation.setAttribute('aria-hidden', 'true');
            revealStage.classList.remove('is-silhouette', 'is-revealed');
            revealStage.setAttribute('aria-hidden', 'true');
            revealCounter.hidden = true;
            revealHint.hidden = true;
            scene.removeEventListener('click', handleSceneClick);
            document.removeEventListener('keydown', handleKeyDown);
            cancelAnimation = null;
            resolve(wasSkipped);
        };

        const handleSceneClick = (event) => {
            if (event.target.closest('#wishSkipAnimation')) return;
            if (phase === 'fall') {
                return;
            }
            if (typeof stepInterrupt.current === 'function') {
                stepInterrupt.current();
            }
        };

        const handleKeyDown = (event) => {
            if (event.key === 'Escape') {
                cleanup(true);
            } else if ((event.key === ' ' || event.key === 'Enter') && phase === 'reveal') {
                event.preventDefault();
                if (typeof stepInterrupt.current === 'function') {
                    stepInterrupt.current();
                }
            }
        };

        cancelAnimation = () => cleanup(true);
        scene.addEventListener('click', handleSceneClick);
        document.addEventListener('keydown', handleKeyDown);

        const runSequence = async () => {
            const topStar = rarityStars[highestRarity] || 3;
            const isMulti = spinCount > 1 && topStar >= 4;
            const fallSrc = `${mediaBase}/fall/${topStar}-${isMulti ? 'multi' : 'single'}.mp4`;

            animation.classList.remove('wish-flare-special', 'wish-flare-rare', 'wish-flare-common');
            animation.classList.add(`wish-flare-${highestRarity || 'common'}`, 'is-active');
            animation.setAttribute('aria-hidden', 'false');
            revealStage.classList.remove('is-silhouette', 'is-revealed');
            revealStage.setAttribute('aria-hidden', 'true');
            revealCounter.hidden = true;
            revealHint.hidden = true;

            phase = 'fall';
            playAudioClip('fall');
            await playVideoClip(fallVideo, fallSrc, 7200, signal, null);
            resetVideoElement(fallVideo);
            if (signal.aborted) return;

            phase = 'reveal';
            const total = rewards.length;
            const autoHoldMs = { 3: 1700, 4: 2200, 5: 2700 };

            for (let i = 0; i < total; i++) {
                if (signal.aborted) return;
                const reward = rewards[i];
                const star = rarityStars[reward.rarity] || 3;

                populateRevealReward(reward);
                revealStage.setAttribute('aria-hidden', 'false');
                revealHint.hidden = true;

                if (total > 1) {
                    revealCounter.textContent = `${i + 1} / ${total}`;
                    revealCounter.hidden = false;
                } else {
                    revealCounter.hidden = true;
                }

                playAudioClip(String(star));

                // Phase A: Silhouette zoom-in + dyn first effect
                revealStage.classList.remove('is-revealed');
                revealStage.classList.add('is-silhouette');
                await playVideoClip(dynVideo, `${mediaBase}/dyn/${star}-first.mp4`, 1600, signal, stepInterrupt);
                if (signal.aborted) return;

                // Phase B: Color flash + metadata slide-in + dyn second effect
                revealStage.classList.remove('is-silhouette');
                revealStage.classList.add('is-revealed');
                await playVideoClip(dynVideo, `${mediaBase}/dyn/${star}-second.mp4`, 1300, signal, stepInterrupt);
                resetVideoElement(dynVideo);
                if (signal.aborted) return;

                // Phase C: Settled on Genshin static sky, click or auto-advance to next
                revealHint.textContent = i === total - 1
                    ? 'Nhấp vào màn hình để hoàn tất'
                    : 'Nhấp vào màn hình để xem tiếp';
                revealHint.hidden = false;
                await waitSkippable(autoHoldMs[star] || 1800, signal, stepInterrupt);
            }

            if (!signal.aborted) {
                cleanup(false);
            }
        };

        void runSequence();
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
                playCardTone('flip');
                await wait(110);
                playCardTone('reveal', reward.rarity);
                await wait(180);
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
        if (!soundEnabled) stopAudioClips();
        updateSoundButton();
    });

    skipButton?.addEventListener('click', (event) => {
        event.stopPropagation();
        cancelAnimation?.();
    });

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
                const skipped = await showAnimation(payload.highest_rarity, payload.results, count);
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
