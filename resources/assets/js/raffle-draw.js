/**
 * Aba "Sortear": animação do sorteio ao vivo, tela cheia e confete.
 * O ganhador é sempre definido no servidor (POST data-draw-url); a roleta
 * só gira números/compradores pagos enquanto aguarda e depois para no resultado.
 */

'use strict';

(function () {
  const stage = document.querySelector('[data-draw-stage]');
  if (!stage) return;

  const $ = sel => stage.querySelector(sel);
  const numberEl = $('[data-draw-number]');
  const nameEl = $('[data-draw-name]');
  const labelEl = $('[data-draw-label]');
  const drawBtn = $('[data-draw-start]');
  const replayBtn = $('[data-draw-replay]');
  const doneBtn = $('[data-draw-done]');
  const fsBtn = stage.querySelector('[data-draw-fullscreen]');
  const canvas = $('[data-draw-confetti]');

  const digits = parseInt(stage.dataset.digits || '3', 10);
  const reel = JSON.parse(stage.dataset.reel || '[]');
  let result = stage.dataset.result ? JSON.parse(stage.dataset.result) : null;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const sleep = ms => new Promise(r => setTimeout(r, ms));

  // ---------- Exibição ----------
  function renderNumber(value) {
    const str = String(value).padStart(digits, '0');
    if (numberEl.children.length !== str.length) {
      numberEl.innerHTML = '';
      for (let i = 0; i < str.length; i++) {
        const d = document.createElement('span');
        d.className = 'draw-digit';
        numberEl.appendChild(d);
      }
    }
    [...str].forEach((ch, i) => (numberEl.children[i].textContent = ch));
  }

  function randomEntry() {
    if (reel.length) return reel[Math.floor(Math.random() * reel.length)];
    const max = Math.pow(10, digits);
    return { n: String(Math.floor(Math.random() * max)), name: '' };
  }

  function showEntry(entry) {
    renderNumber(entry.n);
    nameEl.textContent = entry.name || '\u00a0';
  }

  function setState(state) {
    stage.classList.remove('is-idle', 'is-spinning', 'is-revealed');
    stage.classList.add('is-' + state);
  }

  // ---------- Roleta ----------
  let spinning = false;

  async function spinUntil(promise) {
    spinning = true;
    setState('spinning');
    labelEl.textContent = 'Sorteando...';
    let settled = null;
    promise.then(v => (settled = { v }), e => (settled = { e }));

    const minSpin = reducedMotion ? 600 : 3500;
    const start = performance.now();
    // Giro rápido até o servidor responder e o tempo mínimo passar.
    while (!settled || performance.now() - start < minSpin) {
      showEntry(randomEntry());
      await sleep(reducedMotion ? 150 : 65);
    }
    if (settled.e) {
      spinning = false;
      throw settled.e;
    }
    // Desacelera antes de parar no resultado.
    if (!reducedMotion) {
      for (let delay = 80; delay < 520; delay *= 1.18) {
        showEntry(randomEntry());
        await sleep(delay);
      }
    }
    spinning = false;
    return settled.v;
  }

  function reveal(res) {
    showEntry({ n: res.number, name: res.winner || 'Ganhador' });
    labelEl.textContent = '🎉 Ganhador(a)! 🎉';
    setState('revealed');
    confetti();
  }

  async function run(fetcher) {
    if (spinning) return;
    drawBtn && (drawBtn.disabled = true);
    replayBtn && (replayBtn.disabled = true);
    try {
      const res = await spinUntil(fetcher());
      result = res;
      reveal(res);
      drawBtn?.classList.add('d-none');
      replayBtn?.classList.remove('d-none');
      doneBtn?.classList.remove('d-none');
    } catch (e) {
      setState('idle');
      labelEl.textContent = 'Não foi possível sortear';
      nameEl.textContent = '\u00a0';
      notify('error', e.message || 'Erro ao realizar o sorteio.');
      drawBtn && (drawBtn.disabled = false);
    } finally {
      replayBtn && (replayBtn.disabled = false);
    }
  }

  async function requestDraw() {
    const res = await fetch(stage.dataset.drawUrl, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        'X-Requested-With': 'XMLHttpRequest'
      }
    });
    const body = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(body.message || 'Erro ao realizar o sorteio.');
    return body;
  }

  function notify(icon, text) {
    if (typeof Swal !== 'undefined') {
      Swal.fire({ icon, text, target: fullscreenElement() || 'body', customClass: { confirmButton: 'btn btn-primary' }, buttonsStyling: false });
    } else {
      window.alert(text);
    }
  }

  drawBtn?.addEventListener('click', async () => {
    const msg = 'Realizar o sorteio agora?';
    const text = 'Um único ganhador será sorteado entre os números vendidos. O resultado é definitivo.';
    let ok;
    if (typeof Swal !== 'undefined') {
      ok = (
        await Swal.fire({
          title: msg,
          text,
          icon: 'warning',
          target: fullscreenElement() || 'body',
          showCancelButton: true,
          confirmButtonText: 'Sortear',
          cancelButtonText: 'Cancelar',
          customClass: { confirmButton: 'btn btn-success me-3', cancelButton: 'btn btn-label-secondary' },
          buttonsStyling: false
        })
      ).isConfirmed;
    } else {
      ok = window.confirm(msg + '\n' + text);
    }
    if (ok) run(requestDraw);
  });

  replayBtn?.addEventListener('click', () => result && run(() => Promise.resolve(result)));

  // ---------- Tela cheia ----------
  const fullscreenElement = () => document.fullscreenElement || document.webkitFullscreenElement;
  const nativeFs = !!(stage.requestFullscreen || stage.webkitRequestFullscreen);

  function enterFs() {
    if (nativeFs) {
      (stage.requestFullscreen || stage.webkitRequestFullscreen).call(stage)?.catch?.(() => pseudoFs(true));
    } else {
      pseudoFs(true); // iPhone: sem Fullscreen API para elementos
    }
  }

  function exitFs() {
    if (fullscreenElement()) (document.exitFullscreen || document.webkitExitFullscreen).call(document);
    pseudoFs(false);
  }

  function pseudoFs(on) {
    stage.classList.toggle('is-pseudo-fullscreen', on);
    document.body.classList.toggle('overflow-hidden', on);
    syncFsButton();
  }

  function isFs() {
    return fullscreenElement() === stage || stage.classList.contains('is-pseudo-fullscreen');
  }

  function syncFsButton() {
    const on = isFs();
    stage.classList.toggle('is-fullscreen', on);
    fsBtn.innerHTML = on ? '<i class="ti ti-minimize"></i><span class="d-none d-sm-inline ms-1">Sair</span>' : '<i class="ti ti-maximize"></i><span class="d-none d-sm-inline ms-1">Tela cheia</span>';
    resizeCanvas();
  }

  fsBtn?.addEventListener('click', () => (isFs() ? exitFs() : enterFs()));
  document.addEventListener('fullscreenchange', syncFsButton);
  document.addEventListener('webkitfullscreenchange', syncFsButton);
  document.addEventListener('keydown', e => e.key === 'Escape' && stage.classList.contains('is-pseudo-fullscreen') && pseudoFs(false));

  // ---------- Confete ----------
  const ctx = canvas.getContext('2d');
  let pieces = [];
  let animating = false;

  function resizeCanvas() {
    const r = stage.getBoundingClientRect();
    const dpr = window.devicePixelRatio || 1;
    canvas.width = r.width * dpr;
    canvas.height = r.height * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }
  window.addEventListener('resize', resizeCanvas);

  function confetti() {
    if (reducedMotion) return;
    resizeCanvas();
    const { width, height } = stage.getBoundingClientRect();
    const colors = ['#7367f0', '#28c76f', '#ff9f43', '#ea5455', '#00bad1', '#ffd54f', '#ffffff'];
    const count = Math.min(260, Math.round(width / 4));
    for (let i = 0; i < count; i++) {
      pieces.push({
        x: width / 2 + (Math.random() - 0.5) * width * 0.3,
        y: height * 0.45,
        vx: (Math.random() - 0.5) * 16,
        vy: -Math.random() * 15 - 5,
        size: 5 + Math.random() * 7,
        rot: Math.random() * Math.PI,
        vr: (Math.random() - 0.5) * 0.3,
        color: colors[i % colors.length],
        life: 0
      });
    }
    if (!animating) requestAnimationFrame(tick);
  }

  function tick() {
    animating = true;
    const { width, height } = stage.getBoundingClientRect();
    ctx.clearRect(0, 0, width, height);
    pieces = pieces.filter(p => p.y < height + 20 && p.life < 400);
    for (const p of pieces) {
      p.life++;
      p.vy += 0.35;
      p.vx *= 0.99;
      p.x += p.vx;
      p.y += p.vy;
      p.rot += p.vr;
      ctx.save();
      ctx.translate(p.x, p.y);
      ctx.rotate(p.rot);
      ctx.fillStyle = p.color;
      ctx.fillRect(-p.size / 2, -p.size / 4, p.size, p.size / 2);
      ctx.restore();
    }
    if (pieces.length) requestAnimationFrame(tick);
    else animating = false;
  }

  // ---------- Estado inicial ----------
  if (result) {
    showEntry({ n: result.number, name: result.winner });
    labelEl.textContent = 'Ganhador(a)';
    setState('revealed');
  } else {
    renderNumber('0'.repeat(digits));
    setState('idle');
  }
  syncFsButton();
})();
