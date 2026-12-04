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
<title>ReadPilot — Phonics &amp; Reading Assistance</title>
<script src="theme-init.js"></script>
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#1c1f24;
    --card:#242830;
    --card-soft:#2b303a;
    --ink:#f3faf5;
    --muted:#aeb6c2;
    --accent:#8fd67c;
    --accent-strong:#6fbf5a;
    --orange:#ffb877;
    --blue:#72b8ff;
    --red:#ea5d5d;
    --border:rgba(255,255,255,0.12);
    --radius:18px;
  }
  html.light-theme, html:not([data-theme="dark"]){
    --bg:#f4f7f2;
    --card:#ffffff;
    --card-soft:#f8faf6;
    --ink:#1b2a22;
    --muted:#67776d;
    --accent:#4f9e46;
    --accent-strong:#3f7d4a;
    --orange:#d97b24;
    --blue:#2c7be5;
    --red:#d64545;
    --border:#e4ebe0;
  }
  *{box-sizing:border-box;margin:0;padding:0;}
  body{
    font-family:'Nunito',sans-serif;
    background:var(--bg);
    color:var(--ink);
    min-height:100vh;
    padding:20px 16px 48px;
  }
  .shell{max-width:1040px;margin:0 auto;}
  .topbar{
    display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;
    margin-bottom:20px;
  }
  .brand{display:flex;align-items:center;gap:10px;font-family:'Poppins',sans-serif;font-weight:800;font-size:20px;color:var(--ink);}
  .brand i{color:var(--accent);}
  .top-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
  .btn-pill{
    display:inline-flex;align-items:center;gap:6px;padding:9px 15px;border-radius:999px;
    border:1.5px solid var(--border);background:var(--card);color:var(--ink);
    font-family:inherit;font-size:13px;font-weight:800;text-decoration:none;cursor:pointer;
    transition:transform .12s ease,border-color .15s ease;
  }
  .btn-pill:hover{transform:translateY(-1px);border-color:var(--accent);}
  .btn-pill.primary{background:var(--accent-strong);border-color:var(--accent-strong);color:#fff;}

  .hero{
    background:var(--card);border:1.5px solid var(--border);border-radius:var(--radius);
    padding:22px 24px;margin-bottom:20px;
    display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;
  }
  .hero h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:800;margin-bottom:4px;}
  .hero p{font-size:14px;color:var(--muted);font-weight:600;max-width:650px;line-height:1.5;}
  .hero-score{
    background:var(--card-soft);border:1.5px solid var(--border);border-radius:14px;
    padding:10px 16px;text-align:center;min-width:130px;
  }
  .hero-score .num{font-family:'Poppins',sans-serif;font-size:22px;font-weight:800;color:var(--accent);}
  .hero-score .lbl{font-size:11px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;}

  .tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;}
  .tab-btn{
    padding:10px 16px;border-radius:12px;border:1.5px solid var(--border);
    background:var(--card);color:var(--muted);font-family:inherit;font-size:13.5px;font-weight:800;
    cursor:pointer;display:inline-flex;align-items:center;gap:7px;
  }
  .tab-btn.active{background:var(--accent-strong);border-color:var(--accent-strong);color:#fff;}

  .filter-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;}
  .chip{
    padding:6px 13px;border-radius:999px;border:1.5px solid var(--border);background:var(--card);
    color:var(--muted);font-family:inherit;font-size:12px;font-weight:800;cursor:pointer;
  }
  .chip.active{border-color:var(--accent);color:var(--accent);}

  .cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(265px,1fr));gap:14px;}
  .cue-card{
    background:var(--card);border:1.5px solid var(--border);border-radius:16px;
    padding:18px;display:flex;flex-direction:column;gap:10px;position:relative;
    transition:border-color .15s ease,transform .12s ease;
  }
  .cue-card.mastered{border-color:var(--accent);}
  .cue-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;}
  .cue-grapheme{
    font-family:'Poppins',sans-serif;font-size:28px;font-weight:800;color:var(--accent);line-height:1.1;
  }
  .cue-tag{
    font-size:10.5px;font-weight:800;padding:3px 9px;border-radius:999px;
    background:var(--card-soft);color:var(--muted);border:1px solid var(--border);
  }
  .cue-sound{font-size:13px;font-weight:700;color:var(--orange);}
  .cue-blend{
    background:var(--card-soft);border-radius:10px;padding:9px 12px;
    font-size:14px;font-weight:800;color:var(--ink);letter-spacing:.3px;
  }
  .cue-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:auto;}
  .cue-btn{
    flex:1;min-width:80px;padding:8px 10px;border-radius:10px;border:1.5px solid var(--border);
    background:var(--card-soft);color:var(--ink);font-family:inherit;font-size:12px;font-weight:800;
    cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:5px;
  }
  .cue-btn:hover{border-color:var(--accent);}
  .cue-btn.mic.listening{background:rgba(234,93,93,0.18);border-color:var(--red);color:var(--red);}
  .cue-btn.done{background:rgba(111,191,90,0.18);border-color:var(--accent);color:var(--accent);}
  .cue-feedback{font-size:12px;font-weight:700;min-height:16px;color:var(--muted);}

  .echo-card{
    background:var(--card);border:1.5px solid var(--border);border-radius:16px;
    padding:20px;margin-bottom:14px;
  }
  .echo-sentence{font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;line-height:1.65;margin:10px 0 14px;}
  .echo-word{display:inline-block;padding:1px 4px;border-radius:7px;transition:background .12s ease,color .12s ease;}
  .echo-word.active{background:rgba(143,214,124,0.28);color:var(--accent);}
  .panel{display:none;}
  .panel.active{display:block;}
  .empty-note{
    background:var(--card);border:1.5px dashed var(--border);border-radius:16px;
    padding:28px 20px;text-align:center;color:var(--muted);font-weight:700;font-size:14px;
  }
</style>
</head>
<body>
<div class="shell">
  <header class="topbar">
    <div class="brand"><i class='bx bxs-volume-full'></i> ReadPilot · Reading Assistance</div>
    <div class="top-actions">
      <a class="btn-pill" href="<?= $studentMode ? 'student-home.php' : 'resources.php' ?>"><i class='bx bx-arrow-back'></i> <?= $studentMode ? 'My Readings' : 'Resources' ?></a>
    </div>
  </header>

  <section class="hero">
    <div>
      <h1>Phonics &amp; Sound Cue Practice</h1>
      <p>Tap any card to hear the sound cue, blend the letters slowly, and practice saying the word aloud before your next reading session.</p>
    </div>
    <div class="hero-score">
      <div class="num" id="masteredCount">0</div>
      <div class="lbl">Words Mastered</div>
    </div>
  </section>

  <div class="tabs" role="tablist">
    <button class="tab-btn active" data-tab="phonics"><i class='bx bx-grid-alt'></i> Phonics Cue Cards</button>
    <button class="tab-btn" data-tab="tricky"><i class='bx bx-flag'></i> My Tricky Words</button>
    <button class="tab-btn" data-tab="echo"><i class='bx bx-broadcast'></i> Echo Fluency</button>
  </div>

  <section class="panel active" id="panel-phonics">
    <div class="filter-row" id="phonicsFilters">
      <button class="chip active" data-group="all">All Sounds</button>
      <button class="chip" data-group="short">Short Vowels</button>
      <button class="chip" data-group="digraph">Digraphs (sh, ch, th, wh)</button>
      <button class="chip" data-group="blend">Blends (bl, cr, st, tr)</button>
      <button class="chip" data-group="long">Long Vowels &amp; Magic E</button>
    </div>
    <div class="cards-grid" id="phonicsGrid"></div>
  </section>

  <section class="panel" id="panel-tricky">
    <div id="trickyIntro" style="font-size:13.5px;color:var(--muted);font-weight:700;margin-bottom:14px;">
      Loading your recent tricky words…
    </div>
    <div class="cards-grid" id="trickyGrid"></div>
  </section>

  <section class="panel" id="panel-echo">
    <div id="echoList"></div>
  </section>
</div>

<script>
(function(){
  'use strict';

  const PHONICS_CARDS = [
    { id:'short-a', group:'short', tag:'Short Vowel', grapheme:'a', cue:'Say /a/ as in apple', parts:'c · a · t', word:'cat', spokenCue:'aah, aah, like cat', spokenBlend:'kuh, aah, tuh, cat' },
    { id:'short-e', group:'short', tag:'Short Vowel', grapheme:'e', cue:'Say /e/ as in egg', parts:'b · e · d', word:'bed', spokenCue:'ehh, ehh, like bed', spokenBlend:'buh, ehh, duh, bed' },
    { id:'short-i', group:'short', tag:'Short Vowel', grapheme:'i', cue:'Say /i/ as in igloo', parts:'p · i · g', word:'pig', spokenCue:'ihh, ihh, like pig', spokenBlend:'puh, ihh, guh, pig' },
    { id:'short-o', group:'short', tag:'Short Vowel', grapheme:'o', cue:'Say /o/ as in octopus', parts:'b · o · x', word:'box', spokenCue:'aww, aww, like box', spokenBlend:'buh, aww, ks, box' },
    { id:'short-u', group:'short', tag:'Short Vowel', grapheme:'u', cue:'Say /u/ as in umbrella', parts:'s · u · n', word:'sun', spokenCue:'uhh, uhh, like sun', spokenBlend:'sss, uhh, nnn, sun' },
    { id:'dig-sh', group:'digraph', tag:'Digraph', grapheme:'sh', cue:'Quiet sound: "shhh"', parts:'sh · i · p', word:'ship', synth:'sh', spokenCue:'ship', spokenBlend:'ihh, puh, ship' },
    { id:'dig-ch', group:'digraph', tag:'Digraph', grapheme:'ch', cue:'Train sound: "ch-ch"', parts:'ch · i · p', word:'chip', synth:'ch', spokenCue:'chip', spokenBlend:'ihh, puh, chip' },
    { id:'dig-th', group:'digraph', tag:'Digraph', grapheme:'th', cue:'Tongue gently between teeth', parts:'th · i · n', word:'thin', synth:'th', spokenCue:'thin', spokenBlend:'ihh, nnn, thin' },
    { id:'dig-wh', group:'digraph', tag:'Digraph', grapheme:'wh', cue:'Soft breathy /w/ sound', parts:'wh · e · n', word:'when', synth:'wh', spokenCue:'when', spokenBlend:'ehh, nnn, when' },
    { id:'bl-st', group:'blend', tag:'Blend', grapheme:'st', cue:'Slide /s/ into /t/', parts:'st · o · p', word:'stop', spokenCue:'stuh, stuh, like stop', spokenBlend:'stuh, aww, puh, stop' },
    { id:'bl-tr', group:'blend', tag:'Blend', grapheme:'tr', cue:'Slide /t/ into /r/', parts:'tr · ee', word:'tree', spokenCue:'truh, truh, like tree', spokenBlend:'truh, eee, tree' },
    { id:'bl-bl', group:'blend', tag:'Blend', grapheme:'bl', cue:'Slide /b/ into /l/', parts:'bl · u · e', word:'blue', spokenCue:'bluh, bluh, like blue', spokenBlend:'bluh, ooo, blue' },
    { id:'bl-cr', group:'blend', tag:'Blend', grapheme:'cr', cue:'Slide /c/ into /r/', parts:'cr · a · b', word:'crab', spokenCue:'kruh, kruh, like crab', spokenBlend:'kruh, aah, buh, crab' },
    { id:'long-ae', group:'long', tag:'Magic E', grapheme:'a_e', cue:'Silent e makes A say its name', parts:'c · a · k · e', word:'cake', spokenCue:'ay, ay, like cake', spokenBlend:'kuh, ay, kuh, cake' },
    { id:'long-ie', group:'long', tag:'Magic E', grapheme:'i_e', cue:'Silent e makes I say its name', parts:'b · i · k · e', word:'bike', spokenCue:'eye, eye, like bike', spokenBlend:'buh, eye, kuh, bike' },
    { id:'long-ee', group:'long', tag:'Vowel Team', grapheme:'ee', cue:'Two e’s say long /ē/', parts:'s · ee · d', word:'seed', spokenCue:'eee, eee, like seed', spokenBlend:'sss, eee, duh, seed' }
  ];

  const ECHO_SENTENCES = [
    { level:'Beginner · Short Vowels', text:'Sam has a red bag and a black cat.' },
    { level:'Beginner · Fluency Pacing', text:'We walk to the garden and stop to look.' },
    { level:'Grade 2–3 · Blends & Digraphs', text:'The thin ship sailed past the green tree.' },
    { level:'Grade 3 · Expression', text:'Even the smallest friend can make the biggest difference.' }
  ];

  const mastered = new Set();
  function updateMasteredCount(){
    document.getElementById('masteredCount').textContent = String(mastered.size);
  }

  let audioCtx = null;
  function getAudioCtx(){
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return null;
    if (!audioCtx) audioCtx = new Ctx();
    if (audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
    return audioCtx;
  }

  function playNoiseBurst(ctx, startOffset, duration, filterType, freq, q, peakGain){
    const sampleRate = ctx.sampleRate;
    const len = Math.max(1, Math.floor(sampleRate * duration));
    const buffer = ctx.createBuffer(1, len, sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < len; i++) data[i] = Math.random() * 2 - 1;

    const src = ctx.createBufferSource();
    src.buffer = buffer;

    const filter = ctx.createBiquadFilter();
    filter.type = filterType;
    filter.frequency.value = freq;
    filter.Q.value = q;

    const gain = ctx.createGain();
    const t0 = ctx.currentTime + startOffset;
    gain.gain.setValueAtTime(0.001, t0);
    gain.gain.linearRampToValueAtTime(peakGain, t0 + Math.min(0.05, duration * 0.25));
    gain.gain.exponentialRampToValueAtTime(0.001, t0 + duration);

    src.connect(filter);
    filter.connect(gain);
    gain.connect(ctx.destination);
    src.start(t0);
    src.stop(t0 + duration + 0.02);
  }

  function playPhonemeSynth(type, onDone){
    const ctx = getAudioCtx();
    if (!ctx) { if (onDone) onDone(); return; }
    let totalMs = 550;
    if (type === 'sh') {
      playNoiseBurst(ctx, 0, 0.58, 'bandpass', 2200, 1.4, 0.35);
      totalMs = 620;
    } else if (type === 'ch') {
      playNoiseBurst(ctx, 0, 0.13, 'bandpass', 2800, 1.8, 0.42);
      playNoiseBurst(ctx, 0.22, 0.13, 'bandpass', 2800, 1.8, 0.42);
      totalMs = 450;
    } else if (type === 'th') {
      playNoiseBurst(ctx, 0, 0.45, 'bandpass', 4200, 1.2, 0.28);
      totalMs = 520;
    } else if (type === 'wh') {
      playNoiseBurst(ctx, 0, 0.38, 'lowpass', 850, 1.0, 0.35);
      totalMs = 450;
    }
    if (onDone) setTimeout(onDone, totalMs);
  }

  function speakText(text, rate){
    if (!('speechSynthesis' in window)) return;
    try {
      window.speechSynthesis.cancel();
      const u = new SpeechSynthesisUtterance(text);
      u.lang = 'en-US';
      u.rate = rate || 0.85;
      window.speechSynthesis.speak(u);
    } catch (e) {}
  }

  const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
  function listenForWord(targetWord, btn, feedbackEl, cardEl){
    if (!SpeechRec) {
      feedbackEl.textContent = 'Voice check unavailable on this browser — listen and repeat aloud!';
      speakText(targetWord, 0.8);
      return;
    }
    const rec = new SpeechRec();
    rec.lang = 'en-US';
    rec.interimResults = false;
    rec.maxAlternatives = 3;
    btn.classList.add('listening');
    feedbackEl.textContent = 'Listening… say "' + targetWord + '"';
    rec.onresult = (ev) => {
      const alts = [];
      for (let i = 0; i < ev.results[0].length; i++) {
        alts.push(String(ev.results[0][i].transcript || '').toLowerCase());
      }
      const cleanTarget = targetWord.toLowerCase().replace(/[^a-z]/g, '');
      const matched = alts.some(t => t.replace(/[^a-z\s]/g, '').split(/\s+/).includes(cleanTarget));
      if (matched) {
        mastered.add(cleanTarget);
        updateMasteredCount();
        cardEl.classList.add('mastered');
        btn.classList.remove('listening');
        btn.classList.add('done');
        btn.innerHTML = "<i class='bx bx-check'></i> Got it!";
        feedbackEl.style.color = 'var(--accent)';
        feedbackEl.textContent = 'Awesome! You read "' + targetWord + '" clearly.';
      } else {
        btn.classList.remove('listening');
        feedbackEl.style.color = 'var(--orange)';
        feedbackEl.textContent = 'Heard: "' + (alts[0] || '...') + '" — tap Blend Word and try again!';
      }
    };
    rec.onerror = () => {
      btn.classList.remove('listening');
      feedbackEl.textContent = 'Could not hear clearly. Try again or tap Blend Word.';
    };
    rec.onend = () => {
      btn.classList.remove('listening');
    };
    try { rec.start(); } catch (e) { btn.classList.remove('listening'); }
  }

  let activeGroup = 'all';
  function renderPhonics(){
    const grid = document.getElementById('phonicsGrid');
    const items = PHONICS_CARDS.filter(c => activeGroup === 'all' || c.group === activeGroup);
    grid.innerHTML = '';
    items.forEach(card => {
      const el = document.createElement('div');
      el.className = 'cue-card' + (mastered.has(card.word) ? ' mastered' : '');
      el.innerHTML = `
        <div class="cue-top">
          <div class="cue-grapheme">${card.grapheme}</div>
          <span class="cue-tag">${card.tag}</span>
        </div>
        <div class="cue-sound">${card.cue}</div>
        <div class="cue-blend">${card.parts} → <strong>${card.word}</strong></div>
        <div class="cue-actions">
          <button type="button" class="cue-btn sound-btn"><i class='bx bx-volume-full'></i> Sound</button>
          <button type="button" class="cue-btn blend-btn"><i class='bx bx-play'></i> Blend</button>
          <button type="button" class="cue-btn mic say-btn"><i class='bx bx-microphone'></i> Say It</button>
        </div>
        <div class="cue-feedback"></div>
      `;
      const fb = el.querySelector('.cue-feedback');
      el.querySelector('.sound-btn').addEventListener('click', () => {
        fb.style.color = 'var(--muted)';
        fb.textContent = 'Playing sound cue: ' + card.cue;
        if (card.synth) {
          if ('speechSynthesis' in window) try { window.speechSynthesis.cancel(); } catch (e) {}
          playPhonemeSynth(card.synth, () => speakText(card.spokenCue, 0.82));
        } else {
          speakText(card.spokenCue, 0.78);
        }
      });
      el.querySelector('.blend-btn').addEventListener('click', () => {
        fb.style.color = 'var(--muted)';
        fb.textContent = 'Blending: ' + card.parts + ' → ' + card.word;
        if (card.synth) {
          if ('speechSynthesis' in window) try { window.speechSynthesis.cancel(); } catch (e) {}
          playPhonemeSynth(card.synth, () => speakText(card.spokenBlend, 0.74));
        } else {
          speakText(card.spokenBlend, 0.72);
        }
      });
      const sayBtn = el.querySelector('.say-btn');
      sayBtn.addEventListener('click', () => listenForWord(card.word, sayBtn, fb, el));
      grid.appendChild(el);
    });
  }

  document.getElementById('phonicsFilters').addEventListener('click', (e) => {
    const chip = e.target.closest('.chip');
    if (!chip) return;
    document.querySelectorAll('#phonicsFilters .chip').forEach(c => c.classList.remove('active'));
    chip.classList.add('active');
    activeGroup = chip.dataset.group || 'all';
    renderPhonics();
  });

  function renderTrickyCards(words, subtitle){
    document.getElementById('trickyIntro').textContent = subtitle;
    const grid = document.getElementById('trickyGrid');
    grid.innerHTML = '';
    if (!words.length) {
      grid.innerHTML = '<div class="empty-note">No tricky words logged yet — great job! Use the Phonics Cue Cards tab to keep building speed.</div>';
      return;
    }
    words.forEach(item => {
      const word = typeof item === 'string' ? item : item.word;
      const letters = word.split('').join(' · ');
      const el = document.createElement('div');
      el.className = 'cue-card' + (mastered.has(word.toLowerCase()) ? ' mastered' : '');
      el.innerHTML = `
        <div class="cue-top">
          <div class="cue-grapheme" style="font-size:24px;">${word}</div>
          <span class="cue-tag">Tricky Word</span>
        </div>
        <div class="cue-blend">${letters}</div>
        <div class="cue-actions">
          <button type="button" class="cue-btn hear-btn"><i class='bx bx-volume-full'></i> Hear</button>
          <button type="button" class="cue-btn spell-btn"><i class='bx bx-slow-motion'></i> Slow</button>
          <button type="button" class="cue-btn mic say-btn"><i class='bx bx-microphone'></i> Say It</button>
        </div>
        <div class="cue-feedback"></div>
      `;
      const fb = el.querySelector('.cue-feedback');
      el.querySelector('.hear-btn').addEventListener('click', () => speakText(word, 0.85));
      el.querySelector('.spell-btn').addEventListener('click', () => speakText(word.split('').join(', ') + ', ' + word, 0.7));
      const sayBtn = el.querySelector('.say-btn');
      sayBtn.addEventListener('click', () => listenForWord(word, sayBtn, fb, el));
      grid.appendChild(el);
    });
  }

  function loadTrickyWords(){
    // 1. Check sessionStorage from just-finished reading first
    let localWords = [];
    try {
      const res = JSON.parse(sessionStorage.getItem('readpilot-results') || 'null');
      if (res && Array.isArray(res.trickyWords)) localWords = res.trickyWords;
    } catch (e) {}

    fetch('student-portal-api.php?view=practice')
      .then(r => r.ok ? r.json() : null)
      .then(data => {
        if (data && Array.isArray(data.tricky_words) && data.tricky_words.length) {
          renderTrickyCards(data.tricky_words, 'Personalized from your recent reading sessions:');
        } else if (localWords.length) {
          renderTrickyCards(localWords, 'From the story you just finished:');
        } else {
          renderTrickyCards(['friend', 'through', 'because', 'together', 'quiet', 'bright'], 'Starter practice words (complete a reading session to personalize this list):');
        }
      })
      .catch(() => {
        if (localWords.length) {
          renderTrickyCards(localWords, 'From the story you just finished:');
        } else {
          renderTrickyCards(['friend', 'through', 'because', 'together', 'quiet', 'bright'], 'Starter practice words:');
        }
      });
  }

  let slowRunId = 0;
  let slowTimer = null;
  function stopSlowSpeech(){
    slowRunId += 1;
    if (slowTimer) { clearTimeout(slowTimer); slowTimer = null; }
    document.querySelectorAll('.echo-word.active').forEach(w => w.classList.remove('active'));
    if ('speechSynthesis' in window) {
      try { window.speechSynthesis.cancel(); } catch (e) {}
    }
  }

  function speakSlowlyWordByWord(sentenceEl){
    stopSlowSpeech();
    const runId = slowRunId;
    const wordEls = Array.from(sentenceEl.querySelectorAll('.echo-word'));
    if (!wordEls.length) return;
    let idx = 0;

    function step(){
      if (runId !== slowRunId) return;
      wordEls.forEach(w => w.classList.remove('active'));
      if (idx >= wordEls.length) return;
      const el = wordEls[idx];
      el.classList.add('active');
      const cleanWord = el.textContent.replace(/[^a-zA-Z0-9'-]/g, '') || el.textContent;
      if ('speechSynthesis' in window) {
        const u = new SpeechSynthesisUtterance(cleanWord);
        u.lang = 'en-US';
        u.rate = 0.55;
        let advanced = false;
        const next = () => {
          if (advanced || runId !== slowRunId) return;
          advanced = true;
          idx += 1;
          slowTimer = setTimeout(step, 450);
        };
        u.onend = next;
        u.onerror = next;
        try {
          window.speechSynthesis.speak(u);
          // Fallback timer in case a browser never fires onend
          slowTimer = setTimeout(next, 2200);
        } catch (e) {
          next();
        }
      } else {
        idx += 1;
        slowTimer = setTimeout(step, 700);
      }
    }
    step();
  }

  function renderEcho(){
    const list = document.getElementById('echoList');
    list.innerHTML = '';
    ECHO_SENTENCES.forEach(item => {
      const el = document.createElement('div');
      el.className = 'echo-card';
      const wordsHtml = item.text.split(/\s+/).map(w => `<span class="echo-word">${w}</span>`).join(' ');
      el.innerHTML = `
        <span class="cue-tag">${item.level}</span>
        <div class="echo-sentence">${wordsHtml}</div>
        <div class="cue-actions">
          <button type="button" class="cue-btn listen-btn" style="flex:0 1 auto;padding:10px 16px;"><i class='bx bx-volume-full'></i> Listen First (Model)</button>
          <button type="button" class="cue-btn slow-btn" style="flex:0 1 auto;padding:10px 16px;"><i class='bx bx-play'></i> Read Slowly</button>
        </div>
      `;
      const sentenceEl = el.querySelector('.echo-sentence');
      el.querySelector('.listen-btn').addEventListener('click', () => {
        stopSlowSpeech();
        speakText(item.text, 0.9);
      });
      el.querySelector('.slow-btn').addEventListener('click', () => speakSlowlyWordByWord(sentenceEl));
      list.appendChild(el);
    });
  }

  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById('panel-' + btn.dataset.tab).classList.add('active');
    });
  });

  renderPhonics();
  loadTrickyWords();
  renderEcho();
})();
</script>
</body>
</html>
