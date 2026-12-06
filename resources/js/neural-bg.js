/**
 * Interactive Artificial Neural Network (JST) Canvas Background
 * Reacts dynamically to page scroll (parallax depth, activation sweep, synaptic surge)
 * and pointer proximity. Shared across all pages via layouts/app.blade.php.
 */
export function initNeuralBackground() {
    const canvas = document.getElementById('neural-bg-canvas');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    const progressBar = document.getElementById('neural-scroll-progress');
    const statusReadout = document.getElementById('neural-scroll-readout');

    let width = (canvas.width = window.innerWidth);
    let height = (canvas.height = window.innerHeight);
    let dpr = Math.min(window.devicePixelRatio || 1, 2);

    const resize = () => {
        width = window.innerWidth;
        height = window.innerHeight;
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        canvas.style.width = `${width}px`;
        canvas.style.height = `${height}px`;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };
    resize();

    // Scroll & pointer state
    let scrollY = window.scrollY || 0;
    let targetScrollY = scrollY;
    let scrollVelocity = 0;
    let scrollEnergy = 0; // 0..1 smoothed surge factor when scrolling
    let scrollProgress = 0; // 0..1 page progress

    const pointer = { x: -9999, y: -9999, active: false };

    const updateScrollMetrics = () => {
        const nextY = window.scrollY || 0;
        const delta = Math.abs(nextY - targetScrollY);
        targetScrollY = nextY;
        scrollVelocity = Math.min(delta, 80);
        scrollEnergy = Math.min(1, scrollEnergy + scrollVelocity * 0.018);

        const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        scrollProgress = Math.min(1, Math.max(0, targetScrollY / maxScroll));

        if (progressBar) {
            progressBar.style.transform = `scaleX(${scrollProgress})`;
        }
        if (statusReadout) {
            const layerIdx = Math.min(50, Math.max(1, Math.round(1 + scrollProgress * 49)));
            statusReadout.textContent = `ResNet-${layerIdx} • Sync ${Math.round(scrollProgress * 100)}%`;
        }
    };

    window.addEventListener('scroll', updateScrollMetrics, { passive: true });
    window.addEventListener('resize', () => {
        resize();
        initNodes();
    });

    window.addEventListener('mousemove', (e) => {
        pointer.x = e.clientX;
        pointer.y = e.clientY;
        pointer.active = true;
    }, { passive: true });

    window.addEventListener('mouseleave', () => {
        pointer.active = false;
    });

    // Build Neural Nodes (Neurons) & Synaptic Pulses
    let nodes = [];
    let pulses = [];

    const initNodes = () => {
        const area = width * height;
        const count = Math.min(95, Math.max(42, Math.floor(area / 18500)));
        nodes = [];

        for (let i = 0; i < count; i++) {
            const depth = 0.35 + Math.random() * 0.9; // 3D parallax depth
            const layerGroup = i % 5; // 5 conceptual neural stages
            nodes.push({
                id: i,
                baseX: Math.random() * width,
                baseY: Math.random() * (height * 1.35),
                x: 0,
                y: 0,
                vx: (Math.random() - 0.5) * 0.28 * depth,
                vy: (Math.random() - 0.5) * 0.24 * depth,
                depth,
                layerGroup,
                radius: (1.5 + Math.random() * 2.2) * (0.7 + depth * 0.4),
                activation: Math.random() * 0.5,
                phase: Math.random() * Math.PI * 2,
                hueOffset: Math.random() > 0.35 ? '56, 189, 248' : '96, 165, 250', // sky-400 / blue-400
            });
        }
    };

    initNodes();
    updateScrollMetrics();

    const spawnPulse = (fromNode, toNode, boost = false) => {
        if (pulses.length > 55) return;
        pulses.push({
            from: fromNode,
            to: toNode,
            t: 0,
            speed: (0.012 + Math.random() * 0.016) * (boost ? 1.85 : 1),
            color: boost ? '125, 211, 252' : '56, 189, 248',
        });
    };

    let time = 0;

    const render = () => {
        time += 0.016;

        // Smoothly interpolate scrollY & decay scrollEnergy
        scrollY += (targetScrollY - scrollY) * 0.12;
        scrollEnergy *= 0.94;
        if (scrollEnergy < 0.002) scrollEnergy = 0;

        ctx.clearRect(0, 0, width, height);

        // Subtle neural wavefront band driven by scrollProgress
        const waveCenterX = width * (0.15 + scrollProgress * 0.7);
        const waveCenterY = height * (0.2 + Math.sin(scrollProgress * Math.PI) * 0.6);

        const spanHeight = height * 1.35;
        const maxLinkDist = (width < 640 ? 125 : 165) + scrollEnergy * 35;

        // 1. Update neuron screen positions with scroll parallax & wave activation
        for (let i = 0; i < nodes.length; i++) {
            const n = nodes[i];
            n.baseX += n.vx * (1 + scrollEnergy * 2.2);
            n.baseY += n.vy * (1 + scrollEnergy * 2.2);

            // Horizontal wrap
            if (n.baseX < -40) n.baseX = width + 40;
            if (n.baseX > width + 40) n.baseX = -40;
            if (n.baseY < -40) n.baseY += spanHeight;
            if (n.baseY > spanHeight) n.baseY -= spanHeight;

            // Scroll parallax: deeper/closer nodes shift at distinct speeds + subtle horizontal twist
            const parallaxY = (n.baseY - scrollY * 0.28 * n.depth) % spanHeight;
            const wrappedY = parallaxY < -50 ? parallaxY + spanHeight : parallaxY;
            const scrollSwayX = Math.sin(scrollY * 0.0022 + n.layerGroup) * (12 * n.depth);

            n.x = n.baseX + scrollSwayX;
            n.y = wrappedY;

            // Wavefront + ambient oscillation activation
            const distToWave = Math.hypot(n.x - waveCenterX, n.y - waveCenterY);
            const waveBoost = Math.max(0, 1 - distToWave / 320) * (0.35 + scrollEnergy * 0.65);
            const ambientPulse = 0.25 + 0.2 * Math.sin(time * 1.8 + n.phase);

            // Pointer proximity excitation
            let pointerBoost = 0;
            if (pointer.active) {
                const pd = Math.hypot(n.x - pointer.x, n.y - pointer.y);
                if (pd < 180) {
                    pointerBoost = (1 - pd / 180) * 0.75;
                }
            }

            const targetAct = Math.min(1, ambientPulse + waveBoost + pointerBoost + scrollEnergy * 0.35);
            n.activation += (targetAct - n.activation) * 0.1;
        }

        // 2. Draw Synaptic Connections (Axons) & Trigger Forward-Pass Pulses
        ctx.lineWidth = 1;
        for (let i = 0; i < nodes.length; i++) {
            const a = nodes[i];
            if (a.y < -40 || a.y > height + 40) continue;

            for (let j = i + 1; j < nodes.length; j++) {
                const b = nodes[j];
                if (b.y < -40 || b.y > height + 40) continue;

                const dx = b.x - a.x;
                const dy = b.y - a.y;
                const distSq = dx * dx + dy * dy;

                if (distSq < maxLinkDist * maxLinkDist) {
                    const dist = Math.sqrt(distSq);
                    const proximity = 1 - dist / maxLinkDist;
                    const energy = (a.activation + b.activation) * 0.5;
                    const alpha = proximity * (0.09 + energy * 0.26 + scrollEnergy * 0.18);

                    ctx.strokeStyle = `rgba(56, 189, 248, ${alpha.toFixed(3)})`;
                    ctx.beginPath();
                    ctx.moveTo(a.x, a.y);
                    ctx.lineTo(b.x, b.y);
                    ctx.stroke();

                    // Spawn synaptic signals randomly, much more frequently while scrolling!
                    const triggerChance = 0.00035 + scrollEnergy * 0.0045;
                    if (Math.random() < triggerChance && proximity > 0.35) {
                        spawnPulse(a, b, scrollEnergy > 0.18);
                    }
                }
            }

            // Connect to pointer if close
            if (pointer.active) {
                const pdx = pointer.x - a.x;
                const pdy = pointer.y - a.y;
                const pDist = Math.hypot(pdx, pdy);
                if (pDist < 155) {
                    const pAlpha = (1 - pDist / 155) * 0.32;
                    ctx.strokeStyle = `rgba(125, 211, 252, ${pAlpha.toFixed(3)})`;
                    ctx.beginPath();
                    ctx.moveTo(a.x, a.y);
                    ctx.lineTo(pointer.x, pointer.y);
                    ctx.stroke();
                }
            }
        }

        // 3. Update & Draw Traveling Synaptic Pulses (Action Potentials)
        for (let i = pulses.length - 1; i >= 0; i--) {
            const p = pulses[i];
            p.t += p.speed * (1 + scrollEnergy * 1.9);

            if (p.t >= 1) {
                p.to.activation = Math.min(1, p.to.activation + 0.45);
                pulses.splice(i, 1);
                continue;
            }

            const px = p.from.x + (p.to.x - p.from.x) * p.t;
            const py = p.from.y + (p.to.y - p.from.y) * p.t;

            // Outer glow
            const grad = ctx.createRadialGradient(px, py, 0, px, py, 8);
            grad.addColorStop(0, `rgba(${p.color}, 0.95)`);
            grad.addColorStop(0.5, `rgba(${p.color}, 0.35)`);
            grad.addColorStop(1, `rgba(${p.color}, 0)`);

            ctx.fillStyle = grad;
            ctx.beginPath();
            ctx.arc(px, py, 8, 0, Math.PI * 2);
            ctx.fill();

            // Crisp core
            ctx.fillStyle = '#e0f2fe';
            ctx.beginPath();
            ctx.arc(px, py, 1.9, 0, Math.PI * 2);
            ctx.fill();
        }

        // 4. Draw Neurons (Soma + Activation Halo)
        for (let i = 0; i < nodes.length; i++) {
            const n = nodes[i];
            if (n.y < -30 || n.y > height + 30) continue;

            const haloRadius = n.radius * (2.4 + n.activation * 2.2 + scrollEnergy * 1.2);
            const haloGrad = ctx.createRadialGradient(n.x, n.y, 0, n.x, n.y, haloRadius);
            haloGrad.addColorStop(0, `rgba(${n.hueOffset}, ${(0.28 + n.activation * 0.42).toFixed(2)})`);
            haloGrad.addColorStop(1, `rgba(${n.hueOffset}, 0)`);

            ctx.fillStyle = haloGrad;
            ctx.beginPath();
            ctx.arc(n.x, n.y, haloRadius, 0, Math.PI * 2);
            ctx.fill();

            // Core neuron soma
            ctx.fillStyle = n.activation > 0.62 ? '#e0f2fe' : `rgba(${n.hueOffset}, ${(0.55 + n.activation * 0.4).toFixed(2)})`;
            ctx.beginPath();
            ctx.arc(n.x, n.y, n.radius, 0, Math.PI * 2);
            ctx.fill();
        }

        requestAnimationFrame(render);
    };

    requestAnimationFrame(render);
}
