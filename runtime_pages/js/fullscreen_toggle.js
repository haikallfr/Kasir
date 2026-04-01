// public/js/fullscreen_toggle.js — SHELL + IFRAME (toggle selalu terlihat, spinner auto-hide)
(function () {
  const BTN_ID   = 'fullscreen-toggle-btn';
  const SHELL_ID = 'fs-shell';
  const FRAME_ID = 'fs-frame';
  const SPIN_ID  = 'fs-loading';
  const FS_KEY   = 'shellFS';

  const doc = document;
  const win = window;

  // Jika halaman ini sudah di dalam iframe, jangan aktifkan shell
  if (win.self !== win.top) {
    const existingBtn = doc.getElementById(BTN_ID);
    if (existingBtn) existingBtn.style.display = 'none';
    return;
  }

  // -------- Fullscreen helpers (cross-browser) --------
  const fsEnabled = () =>
    doc.fullscreenEnabled || doc.webkitFullscreenEnabled || doc.msFullscreenEnabled;

  const fsElement = () =>
    doc.fullscreenElement || doc.webkitFullscreenElement || doc.msFullscreenElement;

  const requestFSEl = (el) => {
    if (el.requestFullscreen) return el.requestFullscreen();
    if (el.webkitRequestFullscreen) return el.webkitRequestFullscreen();
    if (el.msRequestFullscreen) return el.msRequestFullscreen();
    return Promise.reject(new Error('Fullscreen not supported'));
  };

  const exitFS = () => {
    if (doc.exitFullscreen) return doc.exitFullscreen();
    if (doc.webkitExitFullscreen) return doc.webkitExitFullscreen();
    if (doc.msExitFullscreen) return doc.msExitFullscreen();
    return Promise.resolve();
  };

  const onFSChange = (fn) => {
    doc.addEventListener('fullscreenchange', fn);
    doc.addEventListener('webkitfullscreenchange', fn);
    doc.addEventListener('MSFullscreenChange', fn);
  };

  // -------- Styles --------
  function injectStylesOnce() {
    if (doc.getElementById('fs-shell-style')) return;
    const style = doc.createElement('style');
    style.id = 'fs-shell-style';
    style.textContent = `
      #${SHELL_ID}{
        position:fixed; inset:0; z-index:2147483646;
        background:#000; display:none; opacity:0; transition:opacity .15s ease;
      }
      #${SHELL_ID}.show{ display:block; }
      #${SHELL_ID}.ready{ opacity:1; }

      #${FRAME_ID}{
        border:0; width:100%; height:100%; display:block; background:#000;
      }

      /* Spinner kecil untuk nutup transisi awal */
      #${SPIN_ID}{
        position:absolute; inset:0; display:flex; align-items:center; justify-content:center;
        pointer-events:none; color:#fff;
        font:600 14px/1 system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
        opacity:1; transition:opacity .15s ease;
      }
      #${SPIN_ID}.hide{ opacity:0; }
      #${SPIN_ID} .dot{
        width:8px; height:8px; margin:0 4px; border-radius:9999px;
        background:#fff; opacity:.35; animation: fs-bounce 1s infinite;
      }
      #${SPIN_ID} .dot:nth-child(2){ animation-delay:.15s }
      #${SPIN_ID} .dot:nth-child(3){ animation-delay:.3s }
      @keyframes fs-bounce{
        0%,80%,100%{ transform:scale(0.6); opacity:.35 }
        40%{ transform:scale(1); opacity:1 }
      }

      /* Tombol selalu di atas shell/iframe */
      #${BTN_ID}{
        position:fixed; top:12px; right:12px; z-index:2147483647;
        display:inline-flex; align-items:center; justify-content:center;
        width:46px; height:46px; border:none; border-radius:10px;
        background:rgba(0,0,0,.6); color:#fff; cursor:pointer; backdrop-filter:blur(4px);
        transition:transform .15s ease, opacity .15s ease;
        opacity:1; transform:translateY(0);
      }
      #${BTN_ID}[hidden]{ display:none !important }
      #${BTN_ID} .icon{ font-size:18px; line-height:1 }
    `;
    doc.head.appendChild(style);
  }

  // -------- Elements --------
  function ensureShell() {
    let shell = doc.getElementById(SHELL_ID);
    let frame = doc.getElementById(FRAME_ID);
    let spin  = doc.getElementById(SPIN_ID);

    if (!shell) {
      shell = doc.createElement('div');
      shell.id = SHELL_ID;

      // spinner overlay
      spin = doc.createElement('div');
      spin.id = SPIN_ID;
      spin.innerHTML = `<div class="dot"></div><div class="dot"></div><div class="dot"></div>`;

      frame = doc.createElement('iframe');
      frame.id = FRAME_ID;
      frame.setAttribute('referrerpolicy', 'no-referrer-when-downgrade');

      shell.appendChild(frame);
      shell.appendChild(spin);
      doc.body.appendChild(shell);
    }
    return { shell, frame, spin };
  }

  function getButton() {
    let btn = doc.getElementById(BTN_ID);
    if (btn) return btn;

    // Inject tombol minimal jika belum ada
    btn = doc.createElement('button');
    btn.id = BTN_ID;
    btn.type = 'button';
    btn.setAttribute('aria-label', 'Toggle fullscreen');
    btn.setAttribute('title', 'Toggle fullscreen');
    btn.setAttribute('aria-pressed', 'false');
    btn.innerHTML = `<span class="icon" aria-hidden="true">⛶</span>`;
    doc.body.appendChild(btn);
    return btn;
  }

  function setIcon(btn, isFS) {
    if (!btn) return;
    btn.setAttribute('aria-pressed', isFS ? 'true' : 'false');
    const i = btn.querySelector('i'); // Font Awesome?
    if (i) {
      i.classList.toggle('fa-expand', !isFS);
      i.classList.toggle('fa-compress', !!isFS);
      // Alternatif nama ikon FA6 (aktifkan kalau dipakai)
      i.classList.toggle('fa-up-right-and-down-left-from-center', !isFS);
      i.classList.toggle('fa-down-left-and-up-right-to-center', !!isFS);
    } else {
      const span = btn.querySelector('.icon');
      if (span) span.textContent = isFS ? '✕' : '⛶';
    }
  }

  // -------- Enter / Exit --------
  async function enterShellFS(btn, shell, frame, spin) {
    try {
      // Tampilkan shell + spinner, tapi tahan opacity konten sampai siap
      shell.classList.add('show');
      shell.classList.remove('ready');
      spin.style.display = 'flex';
      spin.classList.remove('hide');

      // Muat halaman saat ini ke dalam iframe
      frame.src = win.location.href;

      // Minta fullscreen pada shell (bukan document)
      await requestFSEl(shell);
      localStorage.setItem(FS_KEY, '1');

      // Sembunyikan spinner saat iframe siap (atau fallback 700ms), lalu fade-in konten
      const hideSpinner = () => {
        spin.classList.add('hide');
        setTimeout(() => {
          spin.style.display = 'none';
          shell.classList.add('ready');
        }, 160); // sinkron dengan transition:opacity
      };

      const onLoaded = () => { frame.removeEventListener('load', onLoaded); hideSpinner(); };
      frame.addEventListener('load', onLoaded);

      setTimeout(() => {
        if (spin.style.display !== 'none') hideSpinner();
      }, 700);

    } catch (e) {
      shell.classList.remove('show', 'ready');
      if (spin) { spin.style.display = 'none'; spin.classList.add('hide'); }
    } finally {
      // Tombol selalu terlihat
      setIcon(btn, !!fsElement());
      btn.style.opacity = '1';
      btn.style.transform = 'translateY(0)';
      btn.style.pointerEvents = 'auto';
    }
  }

  async function exitShellFS(btn, shell, frame) {
    localStorage.removeItem(FS_KEY);
    try { await exitFS(); } catch (_) {}
    // Arahkan ke URL terakhir di dalam iframe (jika same-origin)
    try {
      const innerUrl = frame?.contentWindow?.location?.href;
      if (innerUrl && typeof innerUrl === 'string') win.location.href = innerUrl;
    } catch (_) { /* beda origin: biarkan halaman tetap */ }
    shell.classList.remove('show', 'ready');
    setIcon(btn, !!fsElement());
  }

  // -------- Setup --------
  function setup() {
    if (!fsEnabled()) return;

    injectStylesOnce();
    const { shell, frame, spin } = ensureShell();
    const btn = getButton();

    // Klik toggle: ON / OFF
    btn.addEventListener('click', () => {
      if (fsElement()) exitShellFS(btn, shell, frame);
      else enterShellFS(btn, shell, frame, spin);
    });

    // Sinkronkan UI saat FS berubah (ESC, dsb.)
    onFSChange(() => {
      const inFS = !!fsElement();
      if (!inFS) {
        localStorage.removeItem(FS_KEY);
        shell.classList.remove('show', 'ready');
        if (spin) { spin.style.display = 'none'; spin.classList.add('hide'); }
      }
      setIcon(btn, inFS);
      // Pastikan tombol tetap terlihat
      btn.style.opacity = '1';
      btn.style.transform = 'translateY(0)';
      btn.style.pointerEvents = 'auto';
    });

    // Auto-restore jika reload ketika flag aktif (DINONAKTIFKAN KARENA BUG)
    /*
    if (localStorage.getItem(FS_KEY) === '1' && !fsElement()) {
      enterShellFS(btn, shell, frame, spin).catch(() => {});
    }
    */

    // Ikon awal
    setIcon(btn, !!fsElement());
  }

  if (doc.readyState === 'loading') {
    doc.addEventListener('DOMContentLoaded', setup, { once: true });
  } else {
    setup();
  }
})();
