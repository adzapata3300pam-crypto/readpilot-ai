<?php
require_once __DIR__ . '/auth-guard.php';
require_reader();
$studentMode = current_student() !== null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ReadPilot — Reading Session</title>
<script src="theme-init.js"></script>
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
  
  :root{
    --stage-bg-1: #202225;
    --stage-bg-2: #191b1e;
    --stage-card: #24272a;
    --accent: #8fd67c;
    --accent-strong: #6fbf5a;
    --ink: #f3faf5;
    --muted: #b2b6bb;
    --line: rgba(255,255,255,0.14);
    --stage-glow-1: rgba(255,255,255,0.035);
    --stage-glow-2: rgba(255,255,255,0.025);
    --red: #ea5d5d;
    --chip-bg: rgba(255,255,255,0.07);
    --chip-bg-hover: rgba(255,255,255,0.14);
    --dot-bg: rgba(255,255,255,0.22);
    --on-accent: #0c2016;
    --footer-bg: linear-gradient(90deg, #303338, #25282b);
    --footer-ink: #f1f2f3;
    --footer-track: rgba(255,255,255,0.18);
    --footer-fill: #b2b6bb;
    --footer-button-border: rgba(255,255,255,0.28);
    --footer-button-bg: rgba(255,255,255,0.10);
    --footer-button-hover: rgba(255,255,255,0.18);
  }
  :root.light-theme{
    --stage-bg-1: #f2f9ee;
    --stage-bg-2: #e3f1dd;
    --stage-card: #ffffff;
    --accent: #2f7a24;
    --accent-strong: #256019;
    --ink: #16281c;
    --muted: #5c7266;
    --line: rgba(22,40,29,0.12);
    --stage-glow-1: rgba(143,214,124,0.10);
    --stage-glow-2: rgba(79,163,184,0.10);
    --red: #c94336;
    --chip-bg: rgba(22,40,29,0.05);
    --chip-bg-hover: rgba(22,40,29,0.10);
    --dot-bg: rgba(22,40,29,0.18);
    --on-accent: #ffffff;
    --footer-bg: linear-gradient(90deg, #cbe98f, #b1db65);
    --footer-ink: #16281d;
    --footer-track: rgba(22,40,29,0.18);
    --footer-fill: #16281d;
    --footer-button-border: rgba(22,40,29,0.3);
    --footer-button-bg: rgba(255,255,255,0.35);
    --footer-button-hover: rgba(255,255,255,0.6);
  }
  *{box-sizing:border-box;}
  :focus-visible{outline:3px solid var(--accent);outline-offset:3px;}
  html,body{
    margin:0;min-height:100%;
    font-family:'Nunito', sans-serif;
    background:
      radial-gradient(1200px 600px at 15% -10%, var(--stage-glow-1), transparent 60%),
      radial-gradient(900px 500px at 100% 110%, var(--stage-glow-2), transparent 60%),
      linear-gradient(160deg, var(--stage-bg-1) 0%, var(--stage-bg-2) 100%);
    color:var(--ink);
    overflow-x:hidden;
    overflow-y:auto;
    transition:background .3s ease, color .3s ease;
  }
  .page{display:flex;flex-direction:column;min-height:100vh;min-height:100dvh;}

  /* ---------- Top bar ---------- */
  .topbar{
    display:flex;align-items:center;justify-content:space-between;
    padding:16px 28px;
    border-bottom:2px solid var(--accent-strong);
    flex-shrink:0;
  }
  .brand{display:flex;align-items:center;gap:10px;}
  .brand .bx{font-size:22px;color:var(--accent);}
  .brand-text{font-family:'Poppins',sans-serif;font-weight:700;font-size:17px;color:var(--ink);}
  .top-right{display:flex;align-items:center;gap:12px;}
  .timer-pill{
    display:flex;align-items:center;gap:7px;
    background:var(--chip-bg);border:1px solid var(--line);
    padding:8px 14px;border-radius:20px;font-size:12.5px;font-weight:800;color:var(--ink);
  }
  .timer-dot{width:7px;height:7px;border-radius:50%;background:var(--accent);animation:pulseDot 1.6s ease-in-out infinite;}
  @keyframes pulseDot{0%,100%{opacity:1;}50%{opacity:.35;}}

  .theme-toggle{
    display:flex;align-items:center;justify-content:center;
    width:44px;height:44px;border-radius:50%;
    background:var(--chip-bg);border:1px solid var(--line);color:var(--ink);
    cursor:pointer;font-family:inherit;flex-shrink:0;
    transition:background .15s ease, transform .25s ease;
  }
  .theme-toggle:hover{background:var(--chip-bg-hover);transform:rotate(18deg);}
  .theme-toggle .bx{font-size:18px;}

  .exit-btn{
    display:flex;align-items:center;gap:6px;
    background:var(--chip-bg);border:1px solid var(--line);color:var(--ink);
    min-height:44px;padding:8px 16px;border-radius:20px;font-size:12.5px;font-weight:800;
    cursor:pointer;text-decoration:none;font-family:inherit;
  }
  .exit-btn:hover{background:var(--chip-bg-hover);}
  .exit-btn .bx{font-size:14px;}

  .struggle-chip{
    position:relative;
    display:flex;align-items:center;gap:6px;
    background:var(--chip-bg);border:1px solid var(--line);color:var(--ink);
    min-height:44px;padding:8px 16px;border-radius:20px;font-size:12.5px;font-weight:800;
    cursor:pointer;font-family:inherit;
  }
  .struggle-chip:hover{background:var(--chip-bg-hover);}
  .struggle-chip .bx{font-size:14px;color:#ffb877;}
  .struggle-badge{
    display:none;align-items:center;justify-content:center;
    min-width:16px;height:16px;padding:0 4px;border-radius:9px;
    background:var(--red);color:#fff;font-size:10px;font-weight:800;
  }

  /* ---------- Stage ---------- */
  .stage{
    flex-grow:1;display:grid;grid-template-rows:auto minmax(0,1fr) auto auto 50px auto;
    justify-items:center;align-items:center;
    padding:20px 24px;gap:26px;min-height:0;
  }
  .meta-label{
    font-size:12px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:var(--muted);
    display:flex;align-items:center;gap:8px;
  }
  .meta-dot{width:4px;height:4px;border-radius:50%;background:var(--muted);}

  .stage-head{display:flex;align-items:center;justify-content:center;gap:16px;flex-wrap:wrap;}
  .mode-hint{flex:0 0 100%;margin:0;color:var(--muted);font-size:11.5px;font-weight:700;text-align:center;line-height:1.45;}
  .mode-toggle{
    display:flex;background:var(--chip-bg);border:1px solid var(--line);
    border-radius:20px;padding:3px;gap:2px;
  }
  .mode-btn{
    border:none;background:transparent;color:var(--muted);
    font-family:'Poppins',sans-serif;font-weight:700;font-size:11.5px;
    min-height:44px;padding:7px 15px;border-radius:16px;cursor:pointer;
    transition:background .15s ease,color .15s ease;
  }
  .mode-btn:hover:not(.active){color:var(--ink);}
  .mode-btn.active{background:var(--accent-strong);color:var(--on-accent);}
  .mode-btn:disabled{opacity:.5;cursor:not-allowed;}

  .sentence-wrap{
    position:relative;
    max-width:900px;width:100%;
    height:100%;min-height:0;align-content:center;overflow:hidden;
    display:flex;flex-wrap:wrap;justify-content:center;
    /* Row-gap reserves room for the pointer + trail line beneath the active
       word, so wrapped text on the next row never overlaps them — the
       max() keeps that room even at the smallest font size, and lets it
       grow with larger font sizes. Column-gap stays fixed and small. */
    gap: max(58px, calc(var(--read-size, 34px) * 1.5)) 0.42em;
    padding-bottom:44px;
  }
  .word{
    font-family:'Poppins',sans-serif;
    font-weight:700;
    font-size:var(--read-size, 34px);
    line-height:1.5;
    color:var(--ink);
    cursor:pointer;
    padding:2px 3px;
    border-radius:8px;
    transition:color .15s ease, background .15s ease, transform .15s ease;
  }
  .word:hover{color:var(--accent);}
  .word.active{color:var(--accent);transform:translateY(-1px);}
  .word.struggled{color:#c94336 !important;background:rgba(234,93,93,0.18) !important;box-shadow:0 2px 0 rgba(201,67,54,0.35);}
  .word.active.struggled{color:#c94336 !important;background:rgba(234,93,93,0.18) !important;}
  .word.correct-flash{background:rgba(143,214,124,0.3);animation:correctFlash .6s ease;}
  @keyframes correctFlash{
    0%{background:rgba(143,214,124,0.45);}
    100%{background:transparent;}
  }

  .word-pointer{
    position:absolute;
    top:0;left:0;
    width:26px;height:26px;
    display:flex;align-items:center;justify-content:center;
    color:var(--accent-strong);
    /* Sits a comfortable distance under the active word rather than
       hugging it, so it never crowds text wrapping onto the next line. */
    transform:translate(-50%, 14px) rotate(90deg);
    transition:left .28s cubic-bezier(.3,.9,.3,1.15), top .28s cubic-bezier(.3,.9,.3,1.15), opacity .2s ease;
    opacity:0;
    pointer-events:none;
    filter:drop-shadow(0 2px 5px rgba(0,0,0,0.35));
    z-index:2;
  }
  .word-pointer.show{opacity:1;}
  .word-pointer .bx{font-size:20px;}
  .word-pointer.bob{animation:pointerBob 1.4s ease-in-out infinite;}
  @keyframes pointerBob{0%,100%{margin-top:0;}50%{margin-top:4px;}}

  /* The contrail: a thin line that grows behind the plane as it moves
     across the current row, from wherever that row started up to the
     plane's current position. It resets (shrinks back down) whenever the
     plane lands on a new row, so it always reads as "ground covered on
     this line so far" rather than a path across the whole story. */
  .word-trail{
    position:absolute;
    top:0;left:0;
    height:3px;width:0;
    border-radius:3px;
    background:linear-gradient(90deg, transparent, rgba(111,191,90,0.55) 35%, var(--accent) 100%);
    transform:translateY(-50%);
    opacity:0;
    transition:width .28s cubic-bezier(.3,.9,.3,1.15), left .28s cubic-bezier(.3,.9,.3,1.15), top .28s cubic-bezier(.3,.9,.3,1.15), opacity .2s ease;
    pointer-events:none;
    z-index:1;
  }
  .word-trail.show{opacity:0.9;}

  /* ---------- Per-line word progress bar + "currently reading" word ----------
     Sits directly under the sentence, and mirrors the story-wide progress
     bar in the bottom bar but tracks just the current line/sentence: it
     fills from the first word to the last word of *this* sentence, and
     resets each time a new line loads. The label to its left echoes back
     whichever word is currently active (cleaned of punctuation) so it
     doubles as a "here's the word to say" cue for Manual/voice mode. */
  .word-progress-wrap{
    width:100%;
    max-width:640px;
  }
  .word-progress-track{
    height:6px;
    background:var(--line);
    border-radius:99px;
    overflow:hidden;
  }
  .word-progress-fill{
    height:100%;
    width:0%;
    background:var(--accent);
    border-radius:99px;
    transition:width .25s ease;
  }
  .current-word-row{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:14px;
    width:100%;
    max-width:640px;
    height:28px;
  }
  .current-word-label{
    font-family:'Poppins',sans-serif;
    font-weight:800;
    font-size:22px;
    color:var(--accent);
    letter-spacing:.02em;
    height:28px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
  }
  .current-word-hint{
    font-size:11.5px;
    font-weight:700;
    color:var(--muted);
    white-space:nowrap;
  }

  .divider{width:100%;max-width:640px;height:2px;background:var(--line);border-radius:2px;}

  .hint{
    display:flex;align-items:center;gap:8px;
    font-size:12.5px;font-weight:700;color:var(--muted);
  }
  .hint .bx{font-size:15px;color:var(--accent);}

  /* Fixed-height, aligned grid of dots. No matter how many lines the story has,
     it stays two rows tall and scrolls vertically instead of growing. */
  .dots-row{
    display:flex;
    flex-wrap:wrap;
    gap:8px;
    justify-content:center;
    align-content:flex-start;
    width:100%;max-width:640px;
    height:50px;max-height:50px;
    padding:6px 10px;
    overflow-y:auto;overflow-x:hidden;
    scrollbar-width:thin;
    scrollbar-color:var(--muted) transparent;
  }
  .dots-row::-webkit-scrollbar{width:6px;}
  .dots-row::-webkit-scrollbar-track{background:transparent;}
  .dots-row::-webkit-scrollbar-thumb{background:var(--dot-bg);border-radius:6px;}
  .dots-row::-webkit-scrollbar-thumb:hover{background:var(--muted);}
  .dot{
    width:9px;height:9px;border-radius:50%;background:var(--dot-bg);
    cursor:pointer;transition:background .15s ease, transform .15s ease;
  }
  .dot:hover{transform:scale(1.3);}
  .dot.done{background:var(--muted);}
  .dot.active{background:var(--accent);transform:scale(1.35);}

  /* ---------- Controls row ---------- */
  .controls-row{display:flex;align-items:center;justify-content:center;gap:26px;}
  .nav-btn{
    width:52px;height:52px;border-radius:50%;
    background:var(--chip-bg);border:1.5px solid var(--line);color:var(--ink);
    display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;
  }
  .nav-btn .bx{font-size:20px;}
  .nav-btn:hover{background:var(--chip-bg-hover);}
  .nav-btn:disabled{opacity:.35;cursor:not-allowed;}
  .nav-btn:disabled:hover{background:var(--chip-bg);}

  .mic-wrap{display:flex;flex-direction:column;align-items:center;gap:9px;}
  .mic-btn{
    width:74px;height:74px;border-radius:50%;
    background:var(--accent-strong);
    border:none;color:var(--on-accent);
    display:flex;align-items:center;justify-content:center;
    cursor:pointer;box-shadow:0 8px 22px rgba(111,191,90,0.4);
    position:relative;flex-shrink:0;
    transition:transform .15s ease, box-shadow .15s ease, background .15s ease;
  }
  .mic-btn .bx{font-size:30px;}
  .mic-btn:hover{transform:translateY(-2px);box-shadow:0 12px 26px rgba(111,191,90,0.5);}
  .mic-btn:active{transform:translateY(0);}
  .mic-btn.recording{background:var(--red);box-shadow:0 8px 22px rgba(234,93,93,0.45);}
  .mic-ring{
    position:absolute;inset:-8px;border-radius:50%;
    border:2.5px solid var(--red);
    opacity:0;
  }
  .mic-btn.recording .mic-ring{opacity:1;animation:micPulse 1.4s ease-out infinite;}
  @keyframes micPulse{
    0%{transform:scale(.9);opacity:.8;}
    100%{transform:scale(1.5);opacity:0;}
  }
  .mic-label{font-size:12.5px;font-weight:800;color:var(--ink);min-height:17px;}
  .mic-sub{font-size:11px;font-weight:700;color:var(--muted);min-height:14px;}
  .speech-language{display:none;align-items:center;gap:8px;font-size:11px;font-weight:800;color:var(--muted);}
  .mic-wrap.manual-mode .speech-language{display:none;}
  .speech-language select{min-height:40px;padding:6px 10px;border:1px solid var(--line);border-radius:9px;background:var(--stage-card);color:var(--ink);font:700 11px 'Nunito',sans-serif;}
  .listen-status{font-size:11px;font-weight:800;color:var(--accent);height:28px;line-height:14px;overflow:hidden;text-align:center;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;}
  .autoplay-btn{background:var(--accent-strong);border-color:var(--accent-strong);color:var(--on-accent);}
  .autoplay-btn:hover{background:#7fce6b;}
  .autoplay-btn.playing{background:var(--red);border-color:var(--red);color:#fff;}
  .rec-chip{
    display:none;align-items:center;gap:6px;
    background:var(--chip-bg);border:1px solid var(--line);
    color:var(--ink);font-size:11.5px;font-weight:800;
    min-height:44px;padding:6px 12px;border-radius:20px;cursor:pointer;
  }
  .rec-chip.show{display:flex;}
  .rec-chip:hover{background:var(--chip-bg-hover);}
  .rec-chip .bx{font-size:13px;}

  /* ---------- Bottom bar ---------- */
  .bottombar{
    flex-shrink:0;
    display:flex;align-items:center;justify-content:space-between;gap:16px;
    padding:14px 26px;
    background:var(--footer-bg);
    color:var(--footer-ink);
  }
  .line-count{font-size:12.5px;font-weight:800;white-space:nowrap;}
  .progress-track{
    position:relative;
    flex-grow:1;height:8px;border-radius:6px;background:var(--footer-track);overflow:hidden;
  }
  .progress-fill{height:100%;background:var(--footer-fill);border-radius:6px;width:0%;transition:width .3s ease;}
  .pct{font-size:12.5px;font-weight:800;white-space:nowrap;}
  .font-controls{display:flex;align-items:center;gap:6px;flex-shrink:0;}
  .font-btn{
    width:44px;height:44px;border-radius:12px;border:1.5px solid var(--footer-button-border);
    background:var(--footer-button-bg);color:var(--footer-ink);font-family:'Poppins',sans-serif;
    font-weight:800;font-size:12px;cursor:pointer;
    display:flex;align-items:center;justify-content:center;
  }
  .font-btn:hover{background:var(--footer-button-hover);}

  @media (max-width: 900px), (max-height: 760px){
    .topbar{padding:10px 14px;flex-wrap:wrap;gap:8px;}
    .top-right{gap:8px;flex-wrap:wrap;}
    .stage{padding:14px 14px 18px;gap:14px;}
    .sentence-wrap{padding:16px 14px;}
    .controls-row{gap:16px;}
    .mic-btn{width:64px;height:64px;}
    .mic-btn .bx{font-size:26px;}
    .nav-btn{width:46px;height:46px;}
    .bottombar{padding:10px 14px;flex-wrap:wrap;gap:10px;}
    .progress-track{min-width:120px;}
  }
  @media (max-width: 520px){
    .brand-text{font-size:15px;}
    .timer-pill{padding:6px 10px;font-size:11.5px;}
    .exit-btn{padding:6px 12px;font-size:11.5px;min-height:40px;}
    .theme-toggle{width:40px;height:40px;}
  }

  /* ---------- Toast (local copy, same look as the rest of the site) ---------- */
  .toast{
    position:fixed;bottom:88px;right:24px;background:var(--stage-card);color:var(--ink);
    padding:13px 20px;border-radius:12px;font-size:13px;font-weight:700;
    box-shadow:0 10px 30px rgba(0,0,0,0.35);z-index:200;
    display:flex;align-items:center;gap:10px;
    opacity:0;transform:translateY(10px);pointer-events:none;
    transition:opacity .25s ease, transform .25s ease;
  }
  .toast.show{opacity:1;transform:translateY(0);}
  .toast .bx{color:var(--accent);font-size:16px;}

  .struggle-panel{
    position:fixed;top:0;right:0;height:100vh;width:320px;max-width:90vw;
    background:var(--stage-card);border-left:1px solid var(--line);
    box-shadow:-14px 0 40px rgba(0,0,0,0.35);
    display:flex;flex-direction:column;
    transform:translateX(100%);transition:transform .25s ease, background .3s ease;
    z-index:300;
  }
  .struggle-panel.show{transform:translateX(0);}
  .struggle-panel-head{
    display:flex;align-items:center;justify-content:space-between;
    padding:18px 20px;border-bottom:1px solid var(--line);
    font-family:'Poppins',sans-serif;font-weight:700;font-size:15px;
    color:var(--ink);
  }
  .struggle-panel-head button{
    background:var(--chip-bg);border:none;color:var(--ink);
    width:44px;height:44px;border-radius:50%;cursor:pointer;
    display:flex;align-items:center;justify-content:center;
  }
  .struggle-panel-head button:hover{background:var(--chip-bg-hover);}
  .struggle-list{flex-grow:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:8px;}
  .struggle-item{
    background:var(--chip-bg);border:1px solid var(--line);border-radius:12px;
    padding:11px 14px;
  }
  .struggle-word{font-family:'Poppins',sans-serif;font-weight:800;font-size:14.5px;color:#ffb877;display:block;}
  .struggle-meta{font-size:11px;font-weight:700;color:var(--muted);}
  .struggle-empty{font-size:12.5px;font-weight:700;color:var(--muted);text-align:center;padding:30px 10px;}
  .struggle-panel-foot{padding:14px 16px;border-top:1px solid var(--line);}
  .clear-struggle-btn{
    width:100%;min-height:48px;background:rgba(234,93,93,0.12);border:1px solid rgba(234,93,93,0.4);
    color:#ffb2b2;font-family:inherit;font-weight:800;font-size:12px;
    padding:10px;border-radius:12px;cursor:pointer;
  }
  .clear-struggle-btn:hover{background:rgba(234,93,93,0.2);}

  audio{display:none;}

  @media (max-width:640px){
    .word{font-size:calc(var(--read-size, 34px) * 0.72);}
    .topbar{padding:14px 18px;}
    .stage{padding:16px;gap:18px;}
    .bottombar{padding:12px 16px;flex-wrap:wrap;}
  }
  @media (prefers-reduced-motion: reduce){
    *,*::before,*::after{
      scroll-behavior:auto !important;
      animation-duration:0.01ms !important;
      animation-iteration-count:1 !important;
      transition-duration:0.01ms !important;
    }
  }
</style>
</head>
<body class="<?= $studentMode ? 'student-reader' : '' ?>">
  <div class="page">
    <div class="topbar">
      <div class="brand">
        <i class='bx bxs-paper-plane'></i>
        <span class="brand-text">ReadPilot</span>
      </div>
      <div class="top-right">
        <div class="timer-pill"><span class="timer-dot"></span><span id="sessionTimer">0:00</span></div>
        <button class="theme-toggle" id="themeToggle" aria-label="Switch to light mode">
          <i class='bx bx-sun' id="themeIcon"></i>
        </button>
        <button class="struggle-chip" id="struggleBtn">
          <i class='bx bx-flag'></i> Struggle Map
          <span class="struggle-badge" id="struggleBadge">0</span>
        </button>
        <a class="exit-btn" href="<?= $studentMode ? 'student-home.php' : 'resources.php' ?>">
          <i class='bx bx-x'></i> Exit
        </a>
      </div>
    </div>

    <div class="stage">
      <div class="stage-head">
        <div class="meta-label" id="metaLabel">Loading story<span class="meta-dot"></span>...</div>
        <div class="mode-toggle" id="modeToggle" role="group" aria-label="Reading mode" aria-describedby="modeHint">
          <button class="mode-btn active" data-mode="automatic" type="button" aria-pressed="true">Automatic</button>
          <button class="mode-btn" data-mode="manual" type="button" aria-pressed="false">Manual</button>
        </div>
        <p class="mode-hint" id="modeHint" role="status" aria-live="polite"></p>
      </div>

      <div class="sentence-wrap" id="sentenceWrap">
        <div class="word-trail" id="wordTrail"></div>
        <div class="word-pointer" id="wordPointer"><i class='bx bxs-paper-plane'></i></div>
      </div>

      <div class="word-progress-wrap">
        <div class="word-progress-track"><div class="word-progress-fill" id="wordProgressFill"></div></div>
      </div>

      <div class="current-word-row">
        <div class="current-word-label" id="currentWordLabel"></div>
        <div class="current-word-hint">Tap a word or use the arrows</div>
      </div>

      <div class="dots-row" id="dotsRow"></div>

      <div class="controls-row">
        <button class="nav-btn" id="prevLineBtn" aria-label="Previous line"><i class='bx bx-chevron-left'></i></button>

        <div class="mic-wrap">
          <button class="mic-btn" id="micBtn" aria-label="Start reading">
            <span class="mic-ring"></span>
            <i class='bx bx-microphone' id="micIcon"></i>
          </button>
          <div class="mic-label" id="micLabel">Start reading</div>
          <div class="mic-sub" id="micSub">Tap to start</div>
          <label class="speech-language" for="speechLanguage">
            <span>Voice recognition</span>
            <select id="speechLanguage">
              <option value="en-US">English (US)</option>
              <option value="en-PH">English (Philippines)</option>
              <option value="en-GB">English (UK)</option>
              <option value="en-AU">English (Australia)</option>
              <option value="en-CA">English (Canada)</option>
              <option value="en-IN">English (India)</option>
              <option value="en-ZA">English (South Africa)</option>
            </select>
          </label>
          <button class="rec-chip" id="acceptWordBtn" type="button">I said it correctly</button>
          <button class="rec-chip" id="markTrickyBtn" type="button">Mark as tricky</button>
          <div class="listen-status" id="listenStatus" aria-live="polite"></div>
        </div>

        <button class="nav-btn" id="nextLineBtn" aria-label="Next line"><i class='bx bx-chevron-right'></i></button>
      </div>
    </div>

    <div class="bottombar">
      <div class="line-count" id="lineCount">Line 1 / 1</div>
      <div class="progress-track"><div class="progress-fill" id="progressFill"></div></div>
      <div class="pct" id="pct">0%</div>
      <div class="font-controls">
        <button class="font-btn" id="fontMinus">A-</button>
        <button class="font-btn" id="fontPlus">A+</button>
      </div>
    </div>
  </div>

  <div class="toast" id="toast"><i class='bx bxs-info-circle'></i><span id="toastMsg">Done</span></div>

  <div class="struggle-panel" id="strugglePanel">
    <div class="struggle-panel-head">
      <span>Struggle Map</span>
      <button id="closeStrugglePanel" aria-label="Close"><i class='bx bx-x'></i></button>
    </div>
    <div class="struggle-list" id="struggleList"></div>
    <div class="struggle-panel-foot">
      <button class="clear-struggle-btn" id="clearStruggleMap">Clear struggle map</button>
    </div>
  </div>

  <script>
    const IS_STUDENT_READER = <?= $studentMode ? 'true' : 'false' ?>;
    const READER_CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;

    /* =====================================================================
       Load the story handed off from resources.php (sessionStorage).
       Falls back to a short demo story so this page still works if opened
       directly, e.g. while testing.
    ===================================================================== */
    const DEMO_SESSION = {
      title: "The Lion and the Mouse",
      author: "Aesop (retold)",
      level: "Grade 3",
      genre: "Fable",
      color: "#3f7d4a",
      lines: [
        "A lion was asleep in the forest one quiet afternoon.",
        "A tiny mouse scurried across his paw and woke him up.",
        "The lion opened one eye and let out an angry roar.",
        "He grabbed the mouse in his big paw, ready to eat him.",
        "\u201CPlease let me go,\u201D squeaked the mouse. \u201COne day I might help you too.\u201D",
        "The lion laughed at the idea, but he let the little mouse go free.",
        "A few days later, the lion got tangled in a hunter's net.",
        "He roared and roared, but the ropes only pulled tighter.",
        "The tiny mouse heard him and came running as fast as he could.",
        "With his sharp little teeth, the mouse chewed through the ropes and set the lion free.",
        "\u201CYou laughed when I said I could help you,\u201D said the mouse with a smile.",
        "\u201CNow you know that even the smallest friend can make the biggest difference.\u201D"
      ]
    };

    let session = DEMO_SESSION;
    try {
      const raw = sessionStorage.getItem('readpilot-reading-session');
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && Array.isArray(parsed.lines) && parsed.lines.length) session = parsed;
      }
    } catch (e) {
      /* sessionStorage unavailable (e.g. private browsing) — use demo story */
    }

    document.getElementById('metaLabel').textContent = [
      session.genre ? session.genre.toUpperCase() : '',
      session.level ? session.level.toUpperCase() : 'GRADE 3',
      session.difficulty ? session.difficulty.toUpperCase() + ' READING' : ''
    ].filter(Boolean).join(' \u00B7 ');
    document.title = 'ReadPilot — ' + session.title;

    /* =====================================================================
       Toast helper
    ===================================================================== */
    let toastTimer;
    function showToast(message){
      const toast = document.getElementById('toast');
      document.getElementById('toastMsg').textContent = message;
      toast.classList.add('show');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
    }

    /* =====================================================================
       Light / dark mode toggle. Preference is remembered per-device (same
       pattern the struggle map already uses), and the icon shown is always
       the mode a click will switch TO — a sun invites you into light mode,
       a moon invites you back into dark mode.
    ===================================================================== */
    const THEME_KEY = 'readpilot-theme';
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    let currentTheme = 'dark';
    try { currentTheme = localStorage.getItem(THEME_KEY) || 'dark'; } catch (e) { /* storage unavailable */ }

    function applyTheme(theme){
      document.documentElement.classList.toggle('light-theme', theme === 'light');
      themeIcon.className = theme === 'light' ? 'bx bx-moon' : 'bx bx-sun';
      themeToggle.setAttribute('aria-label', theme === 'light' ? 'Switch to dark mode' : 'Switch to light mode');
      try { localStorage.setItem(THEME_KEY, theme); } catch (e) { /* storage unavailable */ }
    }
    applyTheme(currentTheme);
    themeToggle.addEventListener('click', () => {
      currentTheme = currentTheme === 'light' ? 'dark' : 'light';
      applyTheme(currentTheme);
    });

    /* =====================================================================
       Session timer
    ===================================================================== */
    let seconds = 0;
    setInterval(() => {
      seconds++;
      const m = Math.floor(seconds / 60);
      const s = seconds % 60;
      document.getElementById('sessionTimer').textContent = m + ':' + String(s).padStart(2, '0');
    }, 1000);

    /* =====================================================================
       Prepare the story text: uploaded .txt / .pdf files often arrive as
       huge paragraphs with stray spaces before punctuation ("art ." or
       "three - unit"). Clean that up, then split everything into short,
       readable lines (sentence by sentence, and long sentences into
       chunks of at most MAX_WORDS words, preferring comma breaks).
    ===================================================================== */
    const MAX_WORDS = 14; // longest line shown at once (about two rows on screen)
    const ABBR = /^(mr|mrs|ms|dr|prof|sr|jr|st|vs|etc|no|fig|e\.g|i\.e)\.$/i;

    function cleanText(s){
      return String(s)
        .replace(/\s+/g, ' ')
        .replace(/(^|\s)[\u2022\u00B7\u25AA\u25AB\u25CF\u25E6\u2043\u2219](?=\s)/g, '$1')
        .replace(/(^|\s)\.(?=\s+[A-Za-z])/g, '$1')
        .replace(/\s+([.,;:!?)\]\u201D\u2019])/g, '$1')   // "art ." -> "art."
        .replace(/([(\[\u201C\u2018])\s+/g, '$1')          // "( word" -> "(word"
        .replace(/(\w)\s+[-\u2013]\s+(\w)/g, '$1-$2')      // "three - unit" -> "three-unit"
        .replace(/ {2,}/g, ' ')
        .trim();
    }

    function splitSentences(text){
      const out = [];
      let cur = [];
      text.split(' ').forEach(tok => {
        cur.push(tok);
        const endsSentence = /[.!?]["\u201D\u2019']?$/.test(tok) && !ABBR.test(tok) && !/^[A-Z]\.$/.test(tok);
        if (endsSentence){ out.push(cur.join(' ')); cur = []; }
      });
      if (cur.length) out.push(cur.join(' '));
      return out;
    }

    function chunkSentence(sentence){
      const words = sentence.split(' ');
      if (words.length <= MAX_WORDS) return [sentence];
      const parts = Math.ceil(words.length / MAX_WORDS);
      const target = words.length / parts;
      const chunks = [];
      let start = 0;
      for (let k = 1; k < parts; k++){
        const ideal = Math.round(k * target);
        let cut = ideal;
        // prefer breaking right after a comma/semicolon/colon near the ideal spot
        for (let d = 0; d <= 3; d++){
          if (ideal + d < words.length && /[,;:]$/.test(words[ideal + d - 1])){ cut = ideal + d; break; }
          if (ideal - d > start && /[,;:]$/.test(words[ideal - d - 1])){ cut = ideal - d; break; }
        }
        if (cut <= start || cut >= words.length) continue;
        chunks.push(words.slice(start, cut).join(' '));
        start = cut;
      }
      chunks.push(words.slice(start).join(' '));
      return chunks;
    }

    function prepareLines(raw){
      const out = [];
      raw.forEach(l => {
        const c = cleanText(l);
        if (!c) return;
        splitSentences(c).forEach(s => chunkSentence(s).forEach(p => out.push(p)));
      });
      return out.length ? out : raw;
    }

    /* =====================================================================
       Follow-along reader: one line/sentence at a time, split into tappable
       words with a little paper-plane pointer that glides beneath whichever
       word is currently active — the "follow along" guide.
    ===================================================================== */
    const lines = prepareLines(session.lines);
    if (IS_STUDENT_READER && session.id){
      const activityData = action => new URLSearchParams({
        action: action,
        resource_id: session.id,
        csrf_token: READER_CSRF_TOKEN
      });
      window.setInterval(() => {
        fetch('student-portal-api.php', {
          method:'POST',
          headers:{'Content-Type':'application/x-www-form-urlencoded'},
          body:activityData('heartbeat')
        }).then(response => {
          if (!response.ok) console.error('Reading activity heartbeat failed with HTTP ' + response.status);
        }).catch(error => console.error('Reading activity heartbeat failed:', error));
      }, 15000);

      document.querySelector('.exit-btn').addEventListener('click', () => {
        window.__rpNavigating = true;
        const body = activityData('leave_reading');
        if (navigator.sendBeacon) {
          navigator.sendBeacon('student-portal-api.php', body);
        } else {
          fetch('student-portal-api.php', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:body,
            keepalive:true
          }).catch(error => console.error('Unable to update reading activity:', error));
        }
      });
    }
    let lineIndex = 0;
    let wordIndex = 0;

    // Word-level progress bookkeeping — the progress bar fills by total
    // words read across the whole story, not just by which line you're on,
    // so it moves smoothly as you go rather than jumping only at line
    // breaks. wordCounts[i] = how many words are in line i; lineStartWord[i]
    // = how many words come before line i starts (its offset into the
    // whole story) — used both for the fill % and for the tick marks.
    const wordCounts = lines.map(l => l.trim().split(/\s+/).filter(Boolean).length);
    const totalWords = wordCounts.reduce((a, b) => a + b, 0) || 1;
    const lineStartWord = [];
    wordCounts.reduce((acc, count, i) => { lineStartWord[i] = acc; return acc + count; }, 0);

    // 'automatic' = the progress moves on its own so the student can follow along.
    // 'manual' = progress follows recognized speech; words not verified in time are flagged as difficult.
    let mode = 'automatic';
    let everUsedManual = false; // drives whether the end-of-story report shows an accuracy stat
    let sessionStruggles = []; // tricky words logged during THIS reading (reset on "Read Again")
    let wordTelemetry = new Map(); // key: "lineIndex:wordIndex" -> { word, displayWord, line, attempts, mistakes, phonics, markedTricky, solved }
    let interimMatchedPerResult = new Map(); // resultIndex -> number of leading words already matched in interim
    let settledInterimMistake = new Map(); // resultIndex -> last unmatched interim word already logged
    let autoPlaying = false;
    let autoTimer = null;
    let recognition = null;
    let listening = false;
    let stuckTimer = null;
    let finishing = false; // guards against finishStory() running twice
    const STUCK_MS = 5000;

    const sentenceWrap = document.getElementById('sentenceWrap');
    const wordPointer = document.getElementById('wordPointer');
    const wordTrail = document.getElementById('wordTrail');
    const dotsRow = document.getElementById('dotsRow');
    const lineCountEl = document.getElementById('lineCount');
    const progressFillEl = document.getElementById('progressFill');
    const pctEl = document.getElementById('pct');
    const prevLineBtn = document.getElementById('prevLineBtn');
    const nextLineBtn = document.getElementById('nextLineBtn');
    const wordProgressFillEl = document.getElementById('wordProgressFill');
    const currentWordLabelEl = document.getElementById('currentWordLabel');

    function buildDots(){
      dotsRow.innerHTML = '';
      lines.forEach((_, i) => {
        const d = document.createElement('div');
        d.className = 'dot';
        d.addEventListener('click', () => { stopAutoplay(); goToLine(i); });
        dotsRow.appendChild(d);
      });
    }

    function renderLine(){
      // Rebuild the word spans for the current line
      sentenceWrap.querySelectorAll('.word').forEach(w => w.remove());
      const words = lines[lineIndex].split(/\s+/);
      words.forEach((w, i) => {
        const span = document.createElement('span');
        span.className = 'word';
        span.textContent = w;
        span.dataset.idx = i;
        span.addEventListener('click', () => { stopAutoplay(); setWord(i); });
        sentenceWrap.appendChild(span);
      });
      wordIndex = 0;
      updateWordHighlight();
      updateProgressUI();
    }

    function updateWordHighlight(){
      const words = sentenceWrap.querySelectorAll('.word');
      words.forEach(w => w.classList.remove('active'));
      const active = words[wordIndex];
      if (!active) return;
      active.classList.add('active');
      positionPointer(active);
      updateLineWordProgress(active, words.length);
    }

    // Fills the thin bar under the sentence based on how far through THIS
    // line/sentence the reader currently is (word 1 of N ... word N of N),
    // resetting to 0% whenever a new line loads. The label to its left
    // always mirrors the word currently highlighted, punctuation stripped,
    // so it reads clearly as "the word to say right now."
    function updateLineWordProgress(activeEl, wordCount){
      if (!wordProgressFillEl || !currentWordLabelEl) return;
      const pct = wordCount > 1 ? Math.round((wordIndex / (wordCount - 1)) * 100) : 100;
      wordProgressFillEl.style.width = pct + '%';
      currentWordLabelEl.textContent = activeEl
        ? activeEl.textContent.replace(/[\u201C\u201D\u2018\u2019".,!?;:\-\u2014()]/g, '')
        : '';
    }

    function positionPointer(activeEl){
      // Position the little paper-plane pointer beneath the active word,
      // relative to the sentence container, with enough clearance that it
      // never sits on top of text wrapping onto the next line (the row-gap
      // on .sentence-wrap reserves that same space). Recomputed on every
      // word change / line change / font-size change / resize so it still
      // lines up if the text wraps differently.
      const wrapRect = sentenceWrap.getBoundingClientRect();
      const wordRect = activeEl.getBoundingClientRect();
      const left = (wordRect.left - wrapRect.left) + wordRect.width / 2;
      const top = (wordRect.top - wrapRect.top) + wordRect.height + 6;
      wordPointer.style.left = left + 'px';
      wordPointer.style.top = top + 'px';
      wordPointer.classList.add('show', 'bob');

      // Trail: a thin contrail that grows behind the plane as it crosses
      // the current visual row, from wherever that row starts up to the
      // plane's position. It's keyed off which words currently share the
      // active word's top offset (its row), so it naturally resets when
      // the plane lands on a new row — a new line, or a wrap partway
      // through a long sentence.
      const rowWords = Array.from(sentenceWrap.querySelectorAll('.word'))
        .filter(w => Math.abs(w.getBoundingClientRect().top - wordRect.top) < 4);
      const rowStart = rowWords.reduce(
        (min, w) => Math.min(min, w.getBoundingClientRect().left),
        wordRect.left
      );
      const trailLeft = rowStart - wrapRect.left;
      const trailWidth = Math.max(0, left - trailLeft);
      // Center the trail vertically on the plane icon itself: the pointer
      // box's own transform (translate(-50%, 14px)) puts its center at
      // top+14 plus half its 26px height.
      const trailTop = top + 14 + 13;
      wordTrail.style.left = trailLeft + 'px';
      wordTrail.style.top = trailTop + 'px';
      wordTrail.style.width = trailWidth + 'px';
      wordTrail.classList.add('show');
    }

    function setWord(i){
      const words = sentenceWrap.querySelectorAll('.word');
      if (i < 0){
        if (lineIndex > 0){ goToLine(lineIndex - 1, true); }
        return;
      }
      if (i >= words.length){
        if (lineIndex < lines.length - 1){
          goToLine(lineIndex + 1);
        } else {
          finishStory();
        }
        return;
      }
      wordIndex = i;
      updateWordHighlight();
      updateProgressUI();
      if (mode === 'manual' && listening) resetStuckTimer();
    }

    function finishStory(){
      if (finishing) return;
      finishing = true;
      stopAutoplay();
      if (listening) stopListening();
      progressFillEl.style.width = '100%';
      pctEl.textContent = '100%';
      if (wordProgressFillEl) wordProgressFillEl.style.width = '100%';
      showToast('🎉 Great job — you finished the story!');
      // Hand off performance data to the results page. A short delay lets
      // the "finished" toast register before the page navigates away.
      setTimeout(goToResults, 900);
    }

    // Bundles this reading's performance into sessionStorage, then saves the
    // session and sends the student to results.php, which renders a frozen, blurred replay of this stage
    // behind the results card — so it still visually reads as "the reading
    // page," just paused and out of focus.
    function classifyPhonics(word){
      const w = normalizeWord(word);
      if (!w) return ['Sight / Short Word'];
      const tags = [];
      if (/(str|spr|scr|spl|bl|br|cl|cr|dr|fl|fr|gl|gr|pl|pr|sc|sk|sl|sm|sn|sp|st|sw|tr|tw)/.test(w)) tags.push('Consonant Blends');
      if (/(sh|ch|th|wh|ph|ck|ng|qu)/.test(w)) tags.push('Digraphs');
      if (/(igh|ea|ee|ai|ay|oa|ow|ou|oi|oy|au|aw|oo|ie|ei)/.test(w)) tags.push('Vowel Teams');
      if (/(ar|er|ir|or|ur)/.test(w)) tags.push('R-Controlled Vowels');
      if (w.length >= 4 && /[aeiou][bcdfghjklmnpqrstvwxyz]e$/.test(w)) tags.push('Silent-E (CVCe)');
      const vowelGroups = w.match(/[aeiouy]+/g) || [];
      if (vowelGroups.length >= 2 && w.length >= 7) tags.push('Multisyllabic');
      if (!tags.length) tags.push('Short Vowels / CVC');
      return tags;
    }

    function getWordTelemetryEntry(lIdx, wIdx, rawText){
      const key = lIdx + ':' + wIdx;
      let entry = wordTelemetry.get(key);
      if (!entry){
        const clean = normalizeWord(rawText);
        entry = {
          word: clean || String(rawText || '').trim(),
          displayWord: String(rawText || '').trim(),
          line: lIdx + 1,
          attempts: 0,
          mistakes: [],
          phonics: classifyPhonics(clean),
          markedTricky: false,
          solved: false
        };
        wordTelemetry.set(key, entry);
      }
      return entry;
    }

    function buildReadingDetails(){
      const wordEntries = Array.from(wordTelemetry.values());
      const struggledWords = wordEntries.filter(e => e.attempts > 1 || e.mistakes.length > 0 || e.markedTricky);
      const totalAttempts = wordEntries.reduce((sum, e) => sum + Math.max(1, e.attempts), 0);
      const firstTryCorrect = Math.max(0, totalWords - struggledWords.length);
      const phonicsSummary = {};
      for (const entry of wordEntries){
        const struggled = entry.attempts > 1 || entry.mistakes.length > 0 || entry.markedTricky;
        for (const tag of entry.phonics){
          if (!phonicsSummary[tag]) phonicsSummary[tag] = { total: 0, struggled: 0 };
          phonicsSummary[tag].total += 1;
          if (struggled) phonicsSummary[tag].struggled += 1;
        }
      }
      return {
        totalWords: totalWords,
        firstTryCorrect: firstTryCorrect,
        totalAttempts: totalAttempts,
        retriedCount: struggledWords.length,
        words: struggledWords.map(e => ({
          word: e.displayWord || e.word,
          line: e.line,
          attempts: Math.max(1, e.attempts),
          mistakes: e.mistakes,
          phonics: e.phonics,
          markedTricky: e.markedTricky
        })),
        phonicsSummary: phonicsSummary
      };
    }

    function goToResults(){
      const minutes = seconds / 60;
      const wpm = minutes > 0 ? Math.round(totalWords / minutes) : totalWords;
      const readingDetails = buildReadingDetails();
      const struggledSet = new Set([
        ...sessionStruggles.map(w => w.word),
        ...readingDetails.words.map(w => normalizeWord(w.word)).filter(Boolean)
      ]);
      const trickyCount = struggledSet.size;
      const accuracy = totalWords > 0
        ? Math.max(0, Math.min(100, Math.round(((totalWords - trickyCount) / totalWords) * 100)))
        : 100;
      const uniqueTricky = [...struggledSet];

      const results = {
        title: session.title,
        author: session.author || '',
        level: session.level || '',
        genre: session.genre || '',
        lines: lines,
        finishedLine: lines[lines.length - 1],
        lineCount: lines.length,
        seconds: seconds,
        totalWords: totalWords,
        wpm: wpm,
        everUsedManual: everUsedManual,
        accuracy: accuracy,
        trickyWords: uniqueTricky,
        readingDetails: readingDetails
      };

      try { sessionStorage.setItem('readpilot-results', JSON.stringify(results)); } catch (e) { /* storage unavailable */ }
      saveSessionAndLeave(wpm, accuracy, uniqueTricky, readingDetails);
    }

  
   // ===================== START: paste this block =====================

    let savedSessionId = null;
    const IS_ANDROID = /Android/i.test(navigator.userAgent || '')
      || ((navigator.maxTouchPoints || 0) > 1 && /Linux/i.test(navigator.platform || ''))
      || Boolean(navigator.userAgentData && navigator.userAgentData.platform === 'Android');
    let mediaRecorder = null;
    let audioChunks = [];
    let audioStream = null;
    let audioMimeType = 'audio/webm';

    async function startAudioRecording(){
      if (IS_ANDROID && mode === 'manual') return; // Android blocks simultaneous getUserMedia + SpeechRecognition
      if (!session.studentId || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder) return;
      if (mediaRecorder && mediaRecorder.state === 'recording') return;
      try {
        audioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
        const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
        const supported = candidates.find(t => MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(t)) || '';
        mediaRecorder = supported ? new MediaRecorder(audioStream, { mimeType: supported }) : new MediaRecorder(audioStream);
        audioMimeType = mediaRecorder.mimeType || supported || 'audio/webm';
        mediaRecorder.ondataavailable = (ev) => {
          if (ev.data && ev.data.size > 0) audioChunks.push(ev.data);
        };
        mediaRecorder.start(1000);
      } catch (err) {
        // Mic permission denied or unavailable; reading still proceeds
      }
    }

    function stopAndCollectAudioBlob(){
      return new Promise((resolve) => {
        if (!mediaRecorder || mediaRecorder.state === 'inactive'){
          if (audioStream){
            audioStream.getTracks().forEach(t => t.stop());
            audioStream = null;
          }
          resolve(audioChunks.length ? new Blob(audioChunks, { type: audioMimeType }) : null);
          return;
        }
        mediaRecorder.onstop = () => {
          if (audioStream){
            audioStream.getTracks().forEach(t => t.stop());
            audioStream = null;
          }
          resolve(audioChunks.length ? new Blob(audioChunks, { type: audioMimeType }) : null);
        };
        try { mediaRecorder.stop(); } catch (e) { resolve(null); }
      });
    }

    function showSessionSaveProblem(message, retry){
      let box = document.getElementById('sessionSaveProblem');
      if (!box){
        box = document.createElement('div');
        box.id = 'sessionSaveProblem';
        box.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;z-index:500;padding:20px';
        document.body.appendChild(box);
      }
      box.innerHTML = '';
      const card = document.createElement('div');
      card.style.cssText = 'background:var(--stage-card);color:var(--ink);border:1px solid var(--line);border-radius:16px;padding:24px;max-width:420px;font-family:Nunito,sans-serif';
      const h = document.createElement('div');
      h.style.cssText = 'font-family:Poppins,sans-serif;font-weight:700;font-size:16px;margin-bottom:8px';
      h.textContent = 'Reading session could not be saved';
      const p = document.createElement('div');
      p.style.cssText = 'font-size:13px;color:var(--muted);margin-bottom:16px';
      p.textContent = message + ' Keep this page open and try again.';
      const row = document.createElement('div');
      row.style.cssText = 'display:flex;gap:10px;justify-content:flex-end';
      const skip = document.createElement('button');
      skip.className = 'rec-chip show'; skip.textContent = 'Continue without saving';
      skip.onclick = () => { window.__rpNavigating = true; window.location.href = 'results.php'; };
      const again = document.createElement('button');
      again.className = 'rec-chip show'; again.textContent = 'Try again';
      again.onclick = () => { box.remove(); retry(); };
      row.append(skip, again); card.append(h, p, row); box.appendChild(card);
    }

    async function saveSessionAndLeave(wpm, accuracy, uniqueTricky, readingDetails){
      const retry = () => saveSessionAndLeave(wpm, accuracy, uniqueTricky, readingDetails);
      try {
        if (!session.studentId){
          window.__rpNavigating = true;
          window.location.href = 'results.php';   // demo/test story with nothing to save
          return;
        }
        if (savedSessionId === null){
          const saveUrl = IS_STUDENT_READER ? 'student-portal-api.php' : 'student-api.php';
          const saveData = {
            action: 'record_session',
            wpm: wpm,
            accuracy: accuracy,
            duration_seconds: Math.round(seconds),
            tricky_words: uniqueTricky.join(', '),
            reading_details: JSON.stringify(readingDetails || {}),
            csrf_token: READER_CSRF_TOKEN
          };
          if (IS_STUDENT_READER){
            saveData.resource_id = session.id;
          } else {
            saveData.student_id = session.studentId;
            saveData.book = session.title;
          }
          const res = await fetch(saveUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams(saveData)
          });
          const data = await res.json().catch(() => ({}));
          if (!res.ok || !data.ok || !data.session_id) throw new Error(data.error || 'Could not save the reading session.');
          savedSessionId = data.session_id;
          try {
            session.sessionId = savedSessionId;
            sessionStorage.setItem('readpilot-reading-session', JSON.stringify(session));
          } catch(e) {}
          if (!IS_STUDENT_READER){
            fetch('ai-api.php', {
              method: 'POST',
              headers: {'Content-Type': 'application/x-www-form-urlencoded'},
              body: new URLSearchParams({ action: 'evaluate_session', session_id: savedSessionId })
            }).catch(() => {});
          }
        }
        const audioBlob = await stopAndCollectAudioBlob();
        if (audioBlob && audioBlob.size > 0 && savedSessionId){
          showToast('Uploading reading recording to cloud…');
          const fd = new FormData();
          fd.append('session_id', String(savedSessionId));
          fd.append('duration_seconds', String(Math.round(seconds)));
          fd.append('csrf_token', READER_CSRF_TOKEN);
          const ext = audioMimeType.includes('mp4') ? 'm4a' : audioMimeType.includes('ogg') ? 'ogg' : 'webm';
          fd.append('audio', audioBlob, 'reading-' + savedSessionId + '.' + ext);
          await fetch('recording-api.php?view=upload', { method: 'POST', body: fd }).catch(() => {});
        }
        window.__rpNavigating = true;
        window.location.href = 'results.php' + (savedSessionId ? '?session_id=' + encodeURIComponent(savedSessionId) : '');
      } catch (e) {
        showSessionSaveProblem(e.message || 'Something went wrong.', retry);
      }
    }

    function goToLine(i, landOnLastWord){
      if (i < 0 || i >= lines.length) return;
      lineIndex = i;
      renderLine();
      if (landOnLastWord){
        const words = sentenceWrap.querySelectorAll('.word');
        wordIndex = words.length - 1;
        updateWordHighlight();
        updateProgressUI();
      }
      if (mode === 'manual' && listening) resetStuckTimer();
    }

    function updateProgressUI(){
      lineCountEl.textContent = `Line ${lineIndex + 1} / ${lines.length}`;
      // Word-level fill: how many words have been reached across the whole
      // story so far, not just which line we're on — this is what makes
      // the bar move smoothly within a long line instead of only jumping
      // when a new line starts.
      const wordsDone = lineStartWord[lineIndex] + wordIndex;
      const pct = Math.round((wordsDone / totalWords) * 100);
      progressFillEl.style.width = pct + '%';
      pctEl.textContent = pct + '%';
      const dots = dotsRow.querySelectorAll('.dot');
      dots.forEach((d, i) => {
        d.classList.toggle('active', i === lineIndex);
        d.classList.toggle('done', i < lineIndex);
      });
      // Keep the current dot visible inside the scrollable dots box
      // (scrolls only that box, never the whole page).
      const activeDot = dots[lineIndex];
      if (activeDot){
        const top = activeDot.offsetTop;
        const bottom = top + activeDot.offsetHeight;
        if (top < dotsRow.scrollTop + 4) dotsRow.scrollTop = Math.max(0, top - 8);
        else if (bottom > dotsRow.scrollTop + dotsRow.clientHeight - 4) dotsRow.scrollTop = bottom - dotsRow.clientHeight + 8;
      }
      prevLineBtn.disabled = lineIndex === 0;
      nextLineBtn.disabled = lineIndex === lines.length - 1;
    }

    prevLineBtn.addEventListener('click', () => { stopAutoplay(); goToLine(lineIndex - 1); });
    nextLineBtn.addEventListener('click', () => {
      stopAutoplay();
      if (lineIndex === lines.length - 1){
        finishStory();
        return;
      }
      goToLine(lineIndex + 1);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight'){ e.preventDefault(); stopAutoplay(); setWord(wordIndex + 1); }
      else if (e.key === 'ArrowLeft'){ e.preventDefault(); stopAutoplay(); setWord(wordIndex - 1); }
    });

    window.addEventListener('resize', () => {
      const words = sentenceWrap.querySelectorAll('.word');
      if (words[wordIndex]) positionPointer(words[wordIndex]);
    });

    buildDots();
    renderLine();

    /* =====================================================================
       Font size controls (bottom bar A- / A+)
    ===================================================================== */
    let fontSize = 34;
    function applyFontSize(){
      document.documentElement.style.setProperty('--read-size', fontSize + 'px');
      // Re-run on next frame so layout has updated before repositioning the pointer
      requestAnimationFrame(() => {
        const words = sentenceWrap.querySelectorAll('.word');
        if (words[wordIndex]) positionPointer(words[wordIndex]);
      });
    }
    document.getElementById('fontMinus').addEventListener('click', () => {
      fontSize = Math.max(22, fontSize - 4);
      applyFontSize();
    });
    document.getElementById('fontPlus').addEventListener('click', () => {
      fontSize = Math.min(50, fontSize + 4);
      applyFontSize();
    });

    /* ---------- Reading controls ---------- */
    const micBtn = document.getElementById('micBtn');
    const micIcon = document.getElementById('micIcon');
    const micLabel = document.getElementById('micLabel');
    const micSub = document.getElementById('micSub');
    const speechLanguageEl = document.getElementById('speechLanguage');
    const micWrap = document.querySelector('.mic-wrap');
    const acceptWordBtn = document.getElementById('acceptWordBtn');
    const markTrickyBtn = document.getElementById('markTrickyBtn');
    const SPEECH_LANGUAGE_KEY = 'readpilot-speech-language';
    const speechLanguages = Array.from(speechLanguageEl.options, option => option.value);
    let recognitionRestartTimer = null;
    let interimSettleTimer = null;
    let listeningSilentFallback = false;

    let savedSpeechLanguage = '';
    try { savedSpeechLanguage = localStorage.getItem(SPEECH_LANGUAGE_KEY) || ''; } catch (e) {}
    const browserSpeechLanguage = (navigator.language || '').toLowerCase();
    const defaultSpeechLanguage = speechLanguages.find(language => language.toLowerCase() === browserSpeechLanguage);
    speechLanguageEl.value = speechLanguages.indexOf(savedSpeechLanguage) !== -1
      ? savedSpeechLanguage
      : (defaultSpeechLanguage || 'en-US');
    speechLanguageEl.addEventListener('change', () => {
      try { localStorage.setItem(SPEECH_LANGUAGE_KEY, speechLanguageEl.value); } catch (e) {}
    });

    function setMicIdle(){
      micBtn.classList.remove('recording');
      micIcon.className = 'bx bx-microphone';
      micLabel.textContent = 'Start reading';
      micSub.textContent = 'Tap to begin';
      micBtn.setAttribute('aria-label', 'Start reading');
    }

    micBtn.addEventListener('click', () => {
      if (mode === 'manual'){
        if (listening) stopListening();
        else startListening();
        return;
      }
      if (autoPlaying){
        stopAutoplay();
        micIcon.className = 'bx bx-play';
        micLabel.textContent = 'Start reading';
        micSub.textContent = 'Tap to continue';
        micBtn.setAttribute('aria-label', 'Start reading');
      } else {
        startAutoplay();
        micIcon.className = 'bx bx-pause';
        micLabel.textContent = 'Pause reading';
        micSub.textContent = 'Tap to pause';
        micBtn.setAttribute('aria-label', 'Pause reading');
      }
    });

    acceptWordBtn.addEventListener('click', () => {
      const targetEl = sentenceWrap.querySelectorAll('.word')[wordIndex];
      if (!targetEl) return;
      everUsedManual = true;
      acceptWordBtn.classList.remove('show');
      markTrickyBtn.classList.remove('show');
      targetEl.classList.add('correct-flash');
      setTimeout(() => targetEl.classList.remove('correct-flash'), 600);
      setWord(wordIndex + 1);
    });

    markTrickyBtn.addEventListener('click', flagStuckWord);

    setMicIdle();
    applyFontSize();

    /* =====================================================================
       Reading mode: Automatic vs Manual
       - Automatic advances the highlighted word (and line) on its own,
         at a pace based on word length, so the student
         can follow along with their eyes.
       - Manual: the mic listens for the student's voice using the Web
         Speech API. Clear matches advance automatically. Unclear speech
         or silence never marks a word wrong; the student chooses whether
         to confirm it or mark it for review.
    ===================================================================== */
    const modeToggle = document.getElementById('modeToggle');
    const listenStatusEl = document.getElementById('listenStatus');
    const modeHintEl = document.getElementById('modeHint');
    const manualModeButton = modeToggle.querySelector('.mode-btn[data-mode="manual"]');
    const manualModeSupported = Boolean(window.SpeechRecognition || window.webkitSpeechRecognition);
    manualModeButton.disabled = !manualModeSupported;
    manualModeButton.title = manualModeSupported
      ? 'Use live speech recognition while reading aloud. ReadPilot does not save audio.'
      : 'Manual mode needs speech recognition, available in Chrome or Edge.';

    const HINTS = {
      automatic: 'Automatic advances the highlight for you; use arrows or tap a word to control it.',
      manual: 'Read aloud while browser speech recognition follows each word. ReadPilot saves progress, not audio.'
    };

    function setMode(newMode){
      if (newMode === 'manual' && !manualModeSupported) {
        showToast('Manual mode needs speech recognition, available in Chrome or Edge.');
        return;
      }
      mode = newMode;
      stopAutoplay();
      if (listening) stopListening();

      micWrap.classList.toggle('manual-mode', mode === 'manual');
      document.querySelectorAll('.mode-btn').forEach(b => {
        const isActive = b.dataset.mode === mode;
        b.classList.toggle('active', isActive);
        b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
      modeHintEl.textContent = HINTS[mode] + (manualModeSupported
        ? ''
        : ' Manual mode is unavailable in this browser; try Chrome or Edge.');
      listenStatusEl.textContent = '';

      if (mode === 'manual'){
        micLabel.textContent = IS_STUDENT_READER ? 'Start reading' : 'Start listening';
        micSub.textContent = 'Tap to start listening';
        micBtn.setAttribute('aria-label', IS_STUDENT_READER ? 'Start reading' : 'Start listening');
      } else {
        setMicIdle();
      }
    }

    modeToggle.addEventListener('click', (e) => {
      const btn = e.target.closest('.mode-btn');
      if (btn) setMode(btn.dataset.mode);
    });

    /* ---------- Automatic follow-along (with optional live voice detection) ---------- */
    function startAutoplay(){
      if (mode !== 'automatic') return;
      autoPlaying = true;
      startAudioRecording();
      scheduleAutoAdvance();
      if (!IS_ANDROID && manualModeSupported && !listening){
        startListening({ silentFallback: true });
      }
    }
    function stopAutoplay(){
      autoPlaying = false;
      if (autoTimer){ clearTimeout(autoTimer); autoTimer = null; }
      if (listening && mode === 'automatic'){
        stopListening({ keepButtonUi: true });
      }
    }
    function scheduleAutoAdvance(){
      if (!autoPlaying) return;
      if (autoTimer){ clearTimeout(autoTimer); autoTimer = null; }
      const words = sentenceWrap.querySelectorAll('.word');
      const current = words[wordIndex];
      const wordLen = current ? current.textContent.length : 5;
      // Roughly pace by word length so short words don't linger and long words aren't rushed
      const delay = Math.min(5000, Math.max(3000, wordLen * 180 + 2500));
      autoTimer = setTimeout(() => {
        if (!autoPlaying) return;
        const isLastWordOfBook = (wordIndex + 1 >= sentenceWrap.querySelectorAll('.word').length) && (lineIndex === lines.length - 1);
        if (isLastWordOfBook){
          stopAutoplay();
          finishStory();
          return;
        }
        setWord(wordIndex + 1);
        scheduleAutoAdvance();
      }, delay);
    }
    /* ---------- Pronunciation matching & live speech recognition ---------- */
    function normalizeWord(w){
      return (w || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9']/g, '');
    }
    const HOMOPHONE_GROUPS = [
      ['to', 'too', 'two', '2', 'tu', 't'],
      ['for', 'four', '4', 'fore'],
      ['one', 'won', '1'],
      ['ate', 'eight', '8'],
      ['three', '3'],
      ['five', '5'],
      ['six', '6'],
      ['seven', '7'],
      ['nine', '9'],
      ['ten', '10'],
      ['be', 'bee', 'b'],
      ['see', 'sea', 'c'],
      ['or', 'ore', 'oar', 'are', 'r', 'our', 'hour', 'er', 'aw'],
      ['you', 'u', 'ewe'],
      ['eye', 'i'],
      ['oh', 'o'],
      ['why', 'y'],
      ['a', 'uh', 'eh', 'ah', 'hey'],
      ['the', 'thee', 'da', 'de', 'duh', 'they'],
      ['in', 'inn', 'en', 'n', 'an'],
      ['on', 'awn', 'own'],
      ['of', 'off', 'ov', 'uh'],
      ['is', 'iz', 'his', 's', 'z', 'yes', 'as'],
      ['it', 'eat', 'et'],
      ['at', 'add', 'et', 'hat'],
      ['up', 'app', 'op'],
      ['us', 'as'],
      ['if', 'ef'],
      ['and', 'end', 'an', 'n'],
      ['just', 'jest', 'jess', 'jus'],
      ['do', 'due', 'dew'],
      ['no', 'know'],
      ['so', 'sew', 'sow'],
      ['by', 'buy', 'bye'],
      ['hi', 'high'],
      ['here', 'hear'],
      ['there', 'their', 'theyre'],
      ['where', 'wear'],
      ['red', 'read'],
      ['blue', 'blew'],
      ['new', 'knew'],
      ['sun', 'son'],
      ['way', 'weigh'],
      ['wait', 'weight'],
      ['right', 'write'],
      ['night', 'knight'],
      ['wood', 'would'],
      ['made', 'maid'],
      ['tail', 'tale'],
      ['sail', 'sale'],
      ['pair', 'pear', 'pare'],
      ['hair', 'hare'],
      ['bear', 'bare'],
      ['dear', 'deer'],
      ['peace', 'piece'],
      ['weak', 'week'],
      ['meat', 'meet'],
      ['flower', 'flour'],
      ['hole', 'whole'],
      ['cent', 'sent', 'scent'],
      ['road', 'rode'],
      ['brake', 'break'],
      ['plain', 'plane'],
      ['rain', 'reign'],
      ['ant', 'aunt'],
      ['toe', 'tow'],
      ['row', 'roe'],
      ['threw', 'through'],
      ['ms', 'miss', 'miz'],
      ['mrs', 'missus', 'misses', 'missis'],
      ['mr', 'mister'],
      ['dr', 'doctor'],
      ['st', 'saint', 'street'],
      ['jr', 'junior'],
      ['sr', 'senior'],
      ['mt', 'mount', 'mountain'],
      ['ave', 'avenue'],
      ['rd', 'road']
    ];
    const CONTRACTION_EXPANSIONS = {
      "dont": "donot",
      "cant": "cannot",
      "wont": "willnot",
      "its": "itis",
      "hes": "heis",
      "shes": "sheis",
      "thats": "thatis",
      "whats": "whatis",
      "theres": "thereis",
      "heres": "hereis",
      "lets": "letus",
      "im": "iam",
      "youre": "youare",
      "were": "weare",
      "theyre": "theyare",
      "ive": "ihave",
      "weve": "wehave",
      "theyve": "theyhave",
      "youve": "youhave",
      "ill": "iwill",
      "well": "wewill",
      "theyll": "theywill",
      "youll": "youwill",
      "didnt": "didnot",
      "doesnt": "doesnot",
      "isnt": "isnot",
      "arent": "arenot",
      "wasnt": "wasnot",
      "werent": "werenot",
      "couldnt": "couldnot",
      "wouldnt": "wouldnot",
      "shouldnt": "shouldnot"
    };
    const HOMOPHONE_MAP = new Map();
    HOMOPHONE_GROUPS.forEach((group, idx) => {
      group.forEach(w => HOMOPHONE_MAP.set(w, idx));
    });
    function editDistance(a, b){
      const previous = Array.from({length: b.length + 1}, (_, i) => i);
      for (let i = 1; i <= a.length; i++){
        let diagonal = previous[0];
        previous[0] = i;
        for (let j = 1; j <= b.length; j++){
          const above = previous[j];
          previous[j] = Math.min(previous[j] + 1, previous[j - 1] + 1, diagonal + (a[i - 1] === b[j - 1] ? 0 : 1));
          diagonal = above;
        }
      }
      return previous[b.length];
    }
    function consonantSignature(word){
      return word.replace(/[aeiou]/g, '').replace(/(.)\1+/g, '$1');
    }
    function accentKey(word){
      return word
        .replace(/th/g, 't')
        .replace(/[vw]/g, 'w')
        .replace(/[rl]/g, 'r')
        .replace(/ph/g, 'f')
        .replace(/ck/g, 'k');
    }
    function phoneticKey(word){
      return accentKey(word)
        .replace(/([a-z])\1+/g, '$1')
        .replace(/c(?=[eiy])/g, 's')
        .replace(/c/g, 'k')
        .replace(/qu/g, 'kw')
        .replace(/x/g, 'ks')
        .replace(/z/g, 's')
        .replace(/[aou]/g, 'a')
        .replace(/[ei]/g, 'e');
    }
    function soundsLikeMatch(spoken, target){
      if (!spoken || !target) return false;
      const s = spoken.replace(/'/g, '');
      const t = target.replace(/'/g, '');
      if (s === t) return true;
      const h1 = HOMOPHONE_MAP.get(s);
      if (h1 !== undefined && h1 === HOMOPHONE_MAP.get(t)) return true;
      if (CONTRACTION_EXPANSIONS[t] === s || CONTRACTION_EXPANSIONS[s] === t) return true;
      if (accentKey(s) === accentKey(t)) return true;
      if (phoneticKey(s) === phoneticKey(t)) return true;
      // Handle -ed past tense / voiceless stop endings (e.g. "topped" <-> "tap", "hopped" <-> "hop")
      const sStem = s.length >= 5 && s.endsWith('ed') ? s.slice(0, -2).replace(/(.)\1$/, '$1') : '';
      const tStem = t.length >= 5 && t.endsWith('ed') ? t.slice(0, -2).replace(/(.)\1$/, '$1') : '';
      if (sStem && sStem.length >= 3 && phoneticKey(sStem) === phoneticKey(t)) return true;
      if (tStem && tStem.length >= 3 && phoneticKey(s) === phoneticKey(tStem)) return true;
      const shorter = Math.min(s.length, t.length);
      const longer = Math.max(s.length, t.length);
      if (shorter === 2 && longer <= 3 && editDistance(s, t) <= 1 && (s[0] === t[0] || s[s.length - 1] === t[t.length - 1])) return true;
      if (shorter >= 3 && shorter / longer >= 0.75 && editDistance(s, t) <= 1) return true;
      if (shorter >= 4 && shorter / longer >= 0.8 && editDistance(s, t) <= 1) return true;
      if (s.length >= 6 && t.length >= 6 && editDistance(s, t) <= 2 && shorter / longer >= 0.75) return true;
      return shorter >= 3 && longer >= 4 && longer - shorter <= 1 && consonantSignature(s) === consonantSignature(t);
    }

    function matchSpokenAt(altWordsList, idx, targetRaw){
      const targetNorm = normalizeWord(targetRaw);
      if (!targetNorm) return { matched: false, consumed: 0 };

      // 1-word match across all recognizer alternatives
      if (altWordsList.some(words => words[idx] && soundsLikeMatch(words[idx], targetNorm))){
        return { matched: true, consumed: 1 };
      }

      // 2-word match: contractions ("don't" -> "do not"), possessives ("Cortiz's" -> "cortez is"),
      // or compound/hyphenated words ("classroom" -> "class room")
      for (const words of altWordsList){
        if (!words[idx] || !words[idx + 1]) continue;
        const combined = words[idx] + words[idx + 1];
        if (soundsLikeMatch(combined, targetNorm)){
          return { matched: true, consumed: 2 };
        }
        if (targetNorm.endsWith("'s") || targetNorm.endsWith("s")){
          const baseTarget = targetNorm.replace(/'s$/, '').replace(/s$/, '');
          if (baseTarget.length >= 2 && soundsLikeMatch(words[idx], baseTarget) && /^(s|is|es|us)$/.test(words[idx + 1])){
            return { matched: true, consumed: 2 };
          }
        }
      }

      return { matched: false, consumed: 0 };
    }

    async function startListening(opts = {}){
      const silentFallback = Boolean(opts && opts.silentFallback);
      listeningSilentFallback = silentFallback;
      const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
      if (!SpeechRec){
        if (!silentFallback) showToast("This browser can't listen for pronunciation — try Chrome or Edge, or switch to Automatic mode.");
        return;
      }
      try {
        recognition = new SpeechRec();
      } catch (err) {
        if (!silentFallback) showToast("This browser can't listen for pronunciation here.");
        return;
      }
      recognition.lang = speechLanguageEl.value;
      // On Desktop/iOS, continuous=false with fast restart emits single isolated words immediately.
      // On Android Chrome, continuous=true with maxAlternatives=1 avoids constant restart aborts.
      recognition.continuous = IS_ANDROID ? true : false;
      recognition.interimResults = true;
      recognition.maxAlternatives = IS_ANDROID ? 1 : 5;
      interimMatchedPerResult.clear();
      settledInterimMistake.clear();

      const activeRecognition = recognition;
      activeRecognition.onstart = () => {
        if (listening && recognition === activeRecognition && !listenStatusEl.textContent){
          listenStatusEl.textContent = 'Microphone active — read the highlighted word aloud…';
        }
      };
      activeRecognition.onsoundstart = () => {
        if (listening && recognition === activeRecognition){
          listenStatusEl.textContent = 'Listening to your voice…';
        }
      };
      activeRecognition.onspeechstart = () => {
        if (listening && recognition === activeRecognition){
          listenStatusEl.textContent = 'Hearing your voice…';
        }
      };
      activeRecognition.onnomatch = () => {
        if (listening && recognition === activeRecognition){
          listenStatusEl.textContent = 'Didn’t catch that word — try saying it clearly again.';
        }
      };
      activeRecognition.onresult = handleRecognitionResult;
      activeRecognition.onerror = (e) => {
        if (e.error === 'no-speech'){
          listenStatusEl.textContent = 'I haven’t heard a word yet. Try again; silence is not marked incorrect.';
          return;
        }
        if (e.error === 'aborted') return;
        if (e.error === 'not-allowed' || e.error === 'service-not-allowed' || e.error === 'audio-capture'){
          if (!listeningSilentFallback){
            showToast(e.error === 'audio-capture'
              ? 'No microphone input was detected. Check that the microphone is connected and working.'
              : 'Microphone access was blocked. Please allow it to listen.');
          }
          stopListening({ keepButtonUi: listeningSilentFallback });
          return;
        }
        if (e.error === 'language-not-supported' && speechLanguageEl.value !== 'en-US'){
          speechLanguageEl.value = 'en-US';
          if (listening && recognition === activeRecognition){
            startListening({ silentFallback: listeningSilentFallback });
          }
          return;
        }
        if (e.error === 'network' || e.error === 'language-not-supported'){
          if (!listeningSilentFallback){
            showToast('Speech recognition is unavailable for this voice option. Choose another option or try again.');
          }
          stopListening({ keepButtonUi: listeningSilentFallback });
        }
      };
      activeRecognition.onend = () => {
        // Some browsers stop recognition periodically on their own; restart
        // seamlessly as long as the student is still in listening mode.
        clearTimeout(interimSettleTimer);
        interimSettleTimer = null;
        interimMatchedPerResult.clear();
        settledInterimMistake.clear();
        if (listening && recognition === activeRecognition){
          clearTimeout(recognitionRestartTimer);
          recognitionRestartTimer = setTimeout(() => {
            if (!listening || recognition !== activeRecognition) return;
            startListening({ silentFallback: listeningSilentFallback });
          }, 20);
        }
      };

      listening = true;
      startAudioRecording();
      try {
        activeRecognition.start();
      } catch (err) {
        listening = false;
        recognition = null;
        if (!silentFallback) showToast("Couldn't start listening. Please try again.");
        return;
      }

      if (!silentFallback){
        micBtn.classList.add('recording');
        micIcon.className = 'bx bx-stop';
        micLabel.textContent = 'Listening\u2026';
        micSub.textContent = 'Tap to stop';
        micBtn.setAttribute('aria-label', 'Stop listening');
      }
      resetStuckTimer();
    }

    function stopListening(opts = {}){
      const keepButtonUi = Boolean(opts && opts.keepButtonUi);
      listening = false;
      listeningSilentFallback = false;
      clearStuckTimer();
      clearTimeout(recognitionRestartTimer);
      recognitionRestartTimer = null;
      clearTimeout(interimSettleTimer);
      interimSettleTimer = null;
      acceptWordBtn.classList.remove('show');
      markTrickyBtn.classList.remove('show');
      if (recognition){
        recognition.onend = null;
        try { recognition.stop(); } catch (e) { /* already stopped */ }
        recognition = null;
      }
      if (!keepButtonUi){
        micBtn.classList.remove('recording');
        micIcon.className = 'bx bx-microphone';
        micLabel.textContent = IS_STUDENT_READER ? 'Start reading' : 'Start listening';
        micSub.textContent = 'Tap to start listening';
        micBtn.setAttribute('aria-label', IS_STUDENT_READER ? 'Start reading' : 'Start listening');
      }
      listenStatusEl.textContent = '';
    }

    function recordWordMistake(spokenWord, targetEl){
      const targetRaw = targetEl.textContent;
      const entry = getWordTelemetryEntry(lineIndex, wordIndex, targetRaw);
      entry.attempts += 1;
      if (spokenWord && entry.mistakes[entry.mistakes.length - 1] !== spokenWord){
        entry.mistakes.push(spokenWord);
      }
      listenStatusEl.textContent = 'Heard "' + spokenWord + '" — try "' + targetRaw + '" again (Attempt ' + entry.attempts + ')';
      acceptWordBtn.classList.add('show');
      markTrickyBtn.classList.add('show');
      resetStuckTimer();
    }

    function advanceMatchedWord(targetEl){
      const entry = getWordTelemetryEntry(lineIndex, wordIndex, targetEl.textContent);
      if (!entry.solved){
        entry.attempts += 1;
        entry.solved = true;
      }
      acceptWordBtn.classList.remove('show');
      markTrickyBtn.classList.remove('show');
      targetEl.classList.add('correct-flash');
      setTimeout(() => targetEl.classList.remove('correct-flash'), 600);
      resetStuckTimer();
      setWord(wordIndex + 1);
      if (autoPlaying) scheduleAutoAdvance();
    }

    const FUNCTION_WORDS = new Set([
      'a','an','the','to','in','on','at','of','or','is','it','as','by',
      'do','go','if','my','no','so','up','us','we','he','me','be'
    ]);

    function tryAdvanceSwallowedFunctionWord(altWordsList, idx){
      const words = sentenceWrap.querySelectorAll('.word');
      const targetEl = words[wordIndex];
      const nextTargetEl = words[wordIndex + 1];
      if (!targetEl || !nextTargetEl) return { matched: false, consumed: 0 };
      const curNorm = normalizeWord(targetEl.textContent);
      const nextNorm = normalizeWord(nextTargetEl.textContent);
      if (!FUNCTION_WORDS.has(curNorm) || nextNorm.length < 3) return { matched: false, consumed: 0 };
      const nextRes = matchSpokenAt(altWordsList, idx, nextTargetEl.textContent);
      if (!nextRes.matched) return { matched: false, consumed: 0 };
      advanceMatchedWord(targetEl);
      advanceMatchedWord(nextTargetEl);
      return { matched: true, consumed: nextRes.consumed };
    }

    function handleRecognitionResult(event){
      clearTimeout(interimSettleTimer);
      interimSettleTimer = null;

      for (let i = event.resultIndex; i < event.results.length; i++){
        const result = event.results[i];
        const altWordsList = [];
        for (let a = 0; a < result.length; a++){
          const words = String(result[a].transcript || '').trim().split(/\s+/).map(normalizeWord).filter(Boolean);
          if (words.length) altWordsList.push(words);
        }
        if (!altWordsList.length) continue;

        const primaryWords = altWordsList[0];
        let alreadyMatched = interimMatchedPerResult.get(i) || 0;
        if (alreadyMatched > primaryWords.length){
          alreadyMatched = 0;
        }
        everUsedManual = true;

        if (!result.isFinal){
          listenStatusEl.textContent = 'Hearing: "' + primaryWords.join(' ') + '"';
          let matchedCount = alreadyMatched;
          let unmatchedWord = '';
          let unmatchedIdx = -1;
          for (let idx = alreadyMatched; idx < primaryWords.length; ){
            const targetEl = sentenceWrap.querySelectorAll('.word')[wordIndex];
            if (!targetEl) break;
            const res = matchSpokenAt(altWordsList, idx, targetEl.textContent);
            if (!res.matched){
              const fnRes = tryAdvanceSwallowedFunctionWord(altWordsList, idx);
              if (fnRes.matched){
                idx += fnRes.consumed;
                matchedCount = idx;
                continue;
              }
              // Scan forward in the current utterance so if the right word was heard
              // after a filler/false start, we always progress.
              let foundLaterIdx = -1;
              let foundConsumed = 0;
              for (let k = idx + 1; k < primaryWords.length; k++){
                const laterRes = matchSpokenAt(altWordsList, k, targetEl.textContent);
                if (laterRes.matched){
                  foundLaterIdx = k;
                  foundConsumed = laterRes.consumed;
                  break;
                }
              }
              if (foundLaterIdx !== -1){
                recordWordMistake(primaryWords[idx], targetEl);
                advanceMatchedWord(targetEl);
                idx = foundLaterIdx + foundConsumed;
                matchedCount = idx;
                continue;
              }
              unmatchedWord = primaryWords[idx];
              unmatchedIdx = idx;
              break;
            }
            advanceMatchedWord(targetEl);
            idx += res.consumed;
            matchedCount = idx;
          }
          interimMatchedPerResult.set(i, matchedCount);

          // If a beginner reads one word slowly and pauses, give feedback after 900ms
          // WITHOUT advancing interimMatchedPerResult so if the browser revises or
          // the student repeats the word, it is still matched immediately.
          if (unmatchedWord){
            const settleResultIdx = i;
            const settleWordIdx = unmatchedIdx;
            const settleSpoken = unmatchedWord;
            interimSettleTimer = setTimeout(() => {
              if (!listening) return;
              const targetEl = sentenceWrap.querySelectorAll('.word')[wordIndex];
              if (!targetEl) return;
              if ((interimMatchedPerResult.get(settleResultIdx) || 0) <= settleWordIdx &&
                  settledInterimMistake.get(settleResultIdx) !== settleWordIdx + ':' + settleSpoken){
                settledInterimMistake.set(settleResultIdx, settleWordIdx + ':' + settleSpoken);
                recordWordMistake(settleSpoken, targetEl);
              }
            }, 900);
          }
          continue;
        }

        // Final result: process any words not yet matched during interim
        interimMatchedPerResult.delete(i);
        const alreadySettledKey = settledInterimMistake.get(i) || '';
        settledInterimMistake.delete(i);
        const remaining = primaryWords.slice(alreadyMatched);
        if (!remaining.length) continue;
        listenStatusEl.textContent = 'Heard: "' + primaryWords.join(' ') + '"';

        for (let idx = alreadyMatched; idx < primaryWords.length; ){
          const spokenWord = primaryWords[idx];
          const targetEl = sentenceWrap.querySelectorAll('.word')[wordIndex];
          if (!targetEl) break;
          const res = matchSpokenAt(altWordsList, idx, targetEl.textContent);

          if (!res.matched){
            const fnRes = tryAdvanceSwallowedFunctionWord(altWordsList, idx);
            if (fnRes.matched){
              idx += fnRes.consumed;
              continue;
            }
            if (alreadySettledKey !== idx + ':' + spokenWord){
              recordWordMistake(spokenWord, targetEl);
            }
            idx += 1;
            continue;
          }
          advanceMatchedWord(targetEl);
          idx += res.consumed;
        }
      }
    }

    function resetStuckTimer(){
      clearStuckTimer();
      stuckTimer = setTimeout(promptRetry, STUCK_MS);
    }
    function clearStuckTimer(){
      if (stuckTimer){ clearTimeout(stuckTimer); stuckTimer = null; }
    }
    function promptRetry(){
      if (!listening) return;
      listenStatusEl.textContent = 'Still listening. Try again, confirm you said it correctly, or mark it for review.';
      acceptWordBtn.classList.add('show');
      markTrickyBtn.classList.add('show');
      resetStuckTimer();
    }

    function flagStuckWord(){
      const targetEl = sentenceWrap.querySelectorAll('.word')[wordIndex];
      if (!targetEl) return;
      everUsedManual = true;
      targetEl.classList.add('struggled');
      const cleanWord = normalizeWord(targetEl.textContent);
      const entry = getWordTelemetryEntry(lineIndex, wordIndex, targetEl.textContent);
      entry.attempts = Math.max(1, entry.attempts);
      entry.markedTricky = true;
      addStruggleWord(targetEl.textContent);
      sessionStruggles.push({ word: cleanWord, line: lineIndex + 1 });
      acceptWordBtn.classList.remove('show');
      markTrickyBtn.classList.remove('show');
      showToast('Marked "' + cleanWord + '" for review');
      setWord(wordIndex + 1);
    }

    /* ---------- Struggle map (persists across sessions on this device) ---------- */
    const STRUGGLE_KEY = IS_STUDENT_READER
      ? 'readpilot-struggle-map-student-' + (session.studentId || 'unknown')
      : 'readpilot-struggle-map';

    function loadStruggleMap(){
      try {
        const raw = localStorage.getItem(STRUGGLE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed : [];
      } catch (e) {
        return [];
      }
    }
    function addStruggleWord(word){
      const map = loadStruggleMap();
      map.push({
        word: word.replace(/[^a-zA-Z']/g, ''),
        story: session.title || 'Untitled story',
        line: lineIndex + 1,
        at: new Date().toISOString()
      });
      try { localStorage.setItem(STRUGGLE_KEY, JSON.stringify(map)); } catch (e) { /* storage unavailable */ }
      updateStruggleBadge();
    }
    function updateStruggleBadge(){
      const count = loadStruggleMap().length;
      const badge = document.getElementById('struggleBadge');
      badge.textContent = count > 99 ? '99+' : String(count);
      badge.style.display = count > 0 ? 'flex' : 'none';
    }
    function escapeHtml(s){
      return String(s).replace(/[&<>"']/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));
    }
    function renderStruggleList(){
      const list = document.getElementById('struggleList');
      const map = loadStruggleMap();
      if (!map.length){
        list.innerHTML = '<div class="struggle-empty">No tricky words yet \u2014 keep reading in Manual mode and they\u2019ll show up here.</div>';
        return;
      }
      list.innerHTML = map.slice().reverse().map(item => `
        <div class="struggle-item">
          <span class="struggle-word">${escapeHtml(item.word)}</span>
          <span class="struggle-meta">${escapeHtml(item.story)} \u00B7 Line ${item.line}</span>
        </div>
      `).join('');
    }

    const strugglePanel = document.getElementById('strugglePanel');
    document.getElementById('struggleBtn').addEventListener('click', () => {
      renderStruggleList();
      strugglePanel.classList.add('show');
    });
    document.getElementById('closeStrugglePanel').addEventListener('click', () => {
      strugglePanel.classList.remove('show');
    });
    document.getElementById('clearStruggleMap').addEventListener('click', () => {
      try { localStorage.removeItem(STRUGGLE_KEY); } catch (e) { /* storage unavailable */ }
      renderStruggleList();
      updateStruggleBadge();
      showToast('Struggle map cleared');
    });

    updateStruggleBadge();
    setMode('automatic');

    if (IS_STUDENT_READER){
      let __rpBeaconSent = false;
      function sendStudentLogoutBeacon() {
        if (__rpBeaconSent || window.__rpNavigating) return;
        __rpBeaconSent = true;
        try {
          fetch('student-logout.php?beacon=1', { method: 'POST', keepalive: true, credentials: 'same-origin' }).catch(() => {});
        } catch (e) {}
        if (navigator.sendBeacon) {
          navigator.sendBeacon('student-logout.php?beacon=1');
        }
      }
      document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (link && link.origin === window.location.origin) window.__rpNavigating = true;
      });
      window.addEventListener('pagehide', (e) => {
        if (!e.persisted) sendStudentLogoutBeacon();
      });
      window.addEventListener('beforeunload', sendStudentLogoutBeacon);
    }
  </script>
  <script src="shared-ui.js"></script>
</body>
</html>