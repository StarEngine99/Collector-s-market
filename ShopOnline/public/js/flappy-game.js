// Điều khiển mini game Flappy Bird và chỉ hiển thị điểm do máy chủ ghi nhận.

(() => {
    const root = document.getElementById('flappyGame');
    if (!root) return;

    const toggle = root.querySelector('.flappy-game-toggle');
    const panel = root.querySelector('.flappy-game-panel');
    const close = root.querySelector('.flappy-game-close');
    const canvas = root.querySelector('.flappy-game-canvas');
    const context = canvas.getContext('2d');
    const message = root.querySelector('.flappy-game-message');
    const startButton = root.querySelector('.flappy-game-start');
    const finishButton = root.querySelector('.flappy-game-finish');
    const loginLink = root.querySelector('.flappy-game-login');
    const gatesLabel = root.querySelector('[data-gates]');
    const percentLabel = root.querySelector('[data-percent]');
    const api = {
        status: root.dataset.statusUrl,
        start: root.dataset.startUrl,
        pass: root.dataset.passUrl,
        finish: root.dataset.finishUrl,
    };

    const width = 360;
    const height = 320;
    const birdX = 88;
    const birdRadius = 12;
    const pipeWidth = 54;
    const gapSize = 126;
    const pipeSpeed = 145;
    const gravity = 920;
    const flapVelocity = -340;

    let gameState = 'idle';
    let birdY = height * 0.45;
    let birdVelocity = 0;
    let pipes = [];
    let lastFrameTime = 0;
    let lastPipeTime = 0;
    let scoreQueue = Promise.resolve();
    let scoreError = false;
    let displayedGates = 0;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    async function request(url, method = 'GET') {
        const headers = { Accept: 'application/json' };
        const options = { method, headers, credentials: 'same-origin' };
        if (method !== 'GET') {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = csrfToken;
            options.body = '{}';
        }

        const response = await fetch(url, options);
        const payload = await response.json();
        if (!response.ok) {
            throw new Error(payload.message || 'Không thể kết nối với máy chủ.');
        }
        return payload;
    }

    function showPanel(open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) close.focus();
    }

    function updateScore(gates, percent) {
        displayedGates = gates;
        gatesLabel.textContent = String(gates);
        percentLabel.textContent = `${Number(percent).toLocaleString('vi-VN')}%`;
    }

    function setFinished(result) {
        gameState = 'finished';
        startButton.hidden = true;
        finishButton.hidden = true;
        canvas.classList.add('is-finished');
        updateScore(result.gates_passed || 0, result.discount_percent || 0);

        if (result.reward) {
            const percent = Number(result.reward.discount_percent).toLocaleString('vi-VN');
            message.innerHTML = `Bạn nhận được phiếu giảm <strong>${percent}%</strong>: <code></code>`;
            message.querySelector('code').textContent = result.reward.code;
            const copyButton = document.createElement('button');
            copyButton.type = 'button';
            copyButton.className = 'btn btn-sm btn-outline-secondary flappy-copy-code';
            copyButton.textContent = 'Sao chép mã';
            copyButton.addEventListener('click', async () => {
                await navigator.clipboard.writeText(result.reward.code);
                copyButton.textContent = 'Đã sao chép';
            });
            message.appendChild(document.createElement('br'));
            message.appendChild(copyButton);
            message.append(' Phiếu đã lưu vào ví và hết hạn cuối ngày.');
        } else {
            message.textContent = 'Lượt chơi đã kết thúc. Bạn cần vượt ít nhất một cặp cột để nhận phiếu.';
        }
        drawScene();
    }

    function showAttemptState(result) {
        if (result.state === 'available') {
            message.textContent = 'Sẵn sàng chưa? Nhấn Bắt đầu, rồi nhấn Space, chạm hoặc bấm vào game để bay.';
            startButton.hidden = false;
            startButton.disabled = false;
            finishButton.hidden = true;
            canvas.classList.remove('is-finished');
            gameState = 'idle';
            return;
        }

        if (result.state === 'playing') {
            updateScore(result.gates_passed || 0, result.discount_percent || 0);
            message.textContent = 'Lượt này đã bắt đầu. Bạn có thể chốt điểm đã được máy chủ ghi nhận; không thể bắt đầu lượt mới.';
            startButton.hidden = true;
            finishButton.hidden = false;
            gameState = 'interrupted';
            return;
        }

        setFinished(result);
    }

    async function loadStatus() {
        if (!api.status) {
            message.textContent = 'Đăng nhập để chơi và lưu phiếu giảm giá vào tài khoản.';
            startButton.hidden = true;
            loginLink.hidden = false;
            return;
        }

        try {
            showAttemptState(await request(api.status));
        } catch (error) {
            message.textContent = error.message;
            startButton.disabled = true;
        }
    }

    function drawScene() {
        const gradient = context.createLinearGradient(0, 0, 0, height);
        gradient.addColorStop(0, '#95dcff');
        gradient.addColorStop(1, '#e8f8ff');
        context.fillStyle = gradient;
        context.fillRect(0, 0, width, height);

        context.fillStyle = 'rgba(255,255,255,.8)';
        context.beginPath();
        context.ellipse(70, 56, 32, 12, 0, 0, Math.PI * 2);
        context.ellipse(92, 54, 22, 16, 0, 0, Math.PI * 2);
        context.ellipse(246, 94, 30, 11, 0, 0, Math.PI * 2);
        context.ellipse(266, 91, 20, 15, 0, 0, Math.PI * 2);
        context.fill();

        pipes.forEach((pipe) => {
            const bottomY = pipe.top + gapSize;
            context.fillStyle = '#22a35a';
            context.fillRect(pipe.x, 0, pipeWidth, pipe.top);
            context.fillRect(pipe.x - 4, pipe.top - 18, pipeWidth + 8, 18);
            context.fillRect(pipe.x, bottomY, pipeWidth, height - bottomY);
            context.fillRect(pipe.x - 4, bottomY, pipeWidth + 8, 18);
        });

        context.fillStyle = '#f6c344';
        context.beginPath();
        context.arc(birdX, birdY, birdRadius, 0, Math.PI * 2);
        context.fill();
        context.strokeStyle = '#d89419';
        context.lineWidth = 2;
        context.stroke();
        context.fillStyle = '#1f2937';
        context.beginPath();
        context.arc(birdX + 4, birdY - 3, 2, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = '#f07836';
        context.beginPath();
        context.moveTo(birdX + 10, birdY);
        context.lineTo(birdX + 18, birdY + 3);
        context.lineTo(birdX + 10, birdY + 6);
        context.fill();

        context.fillStyle = '#d6a64a';
        context.fillRect(0, height - 14, width, 14);
        context.fillStyle = '#89c34a';
        context.fillRect(0, height - 18, width, 5);
    }

    function spawnPipe() {
        const margin = 34;
        const top = margin + Math.random() * (height - gapSize - margin * 2);
        pipes.push({ x: width + 10, top, passed: false });
    }

    function flap() {
        if (gameState === 'playing') birdVelocity = flapVelocity;
    }

    function registerGate() {
        scoreQueue = scoreQueue.then(async () => {
            if (scoreError) return;
            const result = await request(api.pass, 'POST');
            if (result.state !== 'playing') {
                setFinished(result);
                return;
            }
            updateScore(result.gates_passed, result.discount_percent);
        }).catch((error) => {
            scoreError = true;
            message.textContent = `${error.message} Lượt sẽ chốt theo điểm máy chủ đã lưu.`;
        });
    }

    async function endGame() {
        if (gameState !== 'playing') return;
        gameState = 'ending';
        finishButton.hidden = true;
        await scoreQueue;
        try {
            setFinished(await request(api.finish, 'POST'));
        } catch (error) {
            gameState = 'interrupted';
            finishButton.hidden = false;
            message.textContent = `${error.message} Hãy thử chốt lại lượt để nhận phiếu đã ghi nhận.`;
        }
    }

    function collides(pipe) {
        const overlapsX = birdX + birdRadius > pipe.x && birdX - birdRadius < pipe.x + pipeWidth;
        if (!overlapsX) return false;
        return birdY - birdRadius < pipe.top || birdY + birdRadius > pipe.top + gapSize;
    }

    function frame(timestamp) {
        if (gameState !== 'playing') return;
        const delta = Math.min((timestamp - (lastFrameTime || timestamp)) / 1000, 0.04);
        lastFrameTime = timestamp;
        birdVelocity += gravity * delta;
        birdY += birdVelocity * delta;

        if (timestamp - lastPipeTime > 1700) {
            spawnPipe();
            lastPipeTime = timestamp;
        }

        pipes.forEach((pipe) => {
            pipe.x -= pipeSpeed * delta;
            if (!pipe.passed && pipe.x + pipeWidth < birdX) {
                pipe.passed = true;
                registerGate();
            }
        });
        pipes = pipes.filter((pipe) => pipe.x + pipeWidth > -10);
        drawScene();

        const hitPipe = pipes.some(collides);
        if (hitPipe || birdY - birdRadius < 0 || birdY + birdRadius > height - 18) {
            void endGame();
            return;
        }
        requestAnimationFrame(frame);
    }

    async function startGame() {
        startButton.disabled = true;
        message.textContent = 'Đang bắt đầu lượt chơi...';
        try {
            const result = await request(api.start, 'POST');
            if (result.state !== 'playing' || !result.started_now) {
                showAttemptState(result);
                return;
            }
            updateScore(result.gates_passed || 0, result.discount_percent || 0);
            pipes = [];
            birdY = height * 0.45;
            birdVelocity = 0;
            lastFrameTime = 0;
            lastPipeTime = 0;
            scoreQueue = Promise.resolve();
            scoreError = false;
            gameState = 'playing';
            startButton.hidden = true;
            message.textContent = 'Bay nào! Nhấn Space, chạm hoặc bấm vào game.';
            requestAnimationFrame(frame);
        } catch (error) {
            message.textContent = error.message;
            startButton.disabled = false;
        }
    }

    toggle.addEventListener('click', () => showPanel(panel.hidden));
    close.addEventListener('click', () => showPanel(false));
    startButton.addEventListener('click', startGame);
    finishButton.addEventListener('click', async () => {
        finishButton.disabled = true;
        try {
            setFinished(await request(api.finish, 'POST'));
        } catch (error) {
            message.textContent = error.message;
            finishButton.disabled = false;
        }
    });
    canvas.addEventListener('pointerdown', flap);
    document.addEventListener('keydown', (event) => {
        if (panel.hidden || event.code !== 'Space') return;
        event.preventDefault();
        flap();
    });

    const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = width * pixelRatio;
    canvas.height = height * pixelRatio;
    context.scale(pixelRatio, pixelRatio);
    drawScene();
    void loadStatus();
})();
