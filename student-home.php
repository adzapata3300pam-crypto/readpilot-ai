<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';
require_student();
$student = current_student();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Readings — ReadPilot</title>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<style>
  body{display:block;min-height:100vh;background:var(--bg);}
  .student-shell{max-width:1080px;margin:0 auto;padding:32px 22px 56px;}
  .student-top{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:28px;}
  .student-brand{font-family:Poppins,sans-serif;font-weight:800;font-size:20px;color:var(--green-dark);}
  .student-top a{color:var(--muted);font-weight:800;text-decoration:none;}
  .student-welcome h1{font-family:Poppins,sans-serif;font-size:clamp(25px,4vw,36px);margin:0 0 6px;color:var(--ink);}
  .student-welcome p{margin:0;color:var(--muted);font-weight:700;}
  .reading-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px;margin-top:28px;}
  .reading-card{background:var(--card);border:1px solid var(--border);border-radius:18px;padding:22px;box-shadow:var(--shadow);display:flex;flex-direction:column;min-height:230px;}
  .reading-card .book-icon{width:46px;height:46px;border-radius:14px;background:var(--green-light);color:var(--green-dark);display:grid;place-items:center;font-size:24px;margin-bottom:15px;}
  .reading-card h2{font-family:Poppins,sans-serif;font-size:18px;margin:0 0 5px;color:var(--ink);}
  .reading-card .book-meta{font-size:12px;font-weight:800;color:var(--muted);}
  .reading-card p{font-size:13px;line-height:1.55;color:var(--muted);margin:12px 0 18px;}
  .reading-card button{margin-top:auto;min-height:46px;border:0;border-radius:11px;background:var(--green);color:#fff;font:800 14px Nunito,sans-serif;cursor:pointer;}
  .reading-card button:disabled{opacity:.6;cursor:wait;}
  .student-message{margin-top:24px;padding:22px;background:var(--card);border:1px solid var(--border);border-radius:16px;color:var(--muted);font-weight:700;}
  .student-error{color:#a52e2e;}
  .level-pill{display:inline-flex;align-items:center;gap:6px;margin-top:10px;padding:6px 12px;border-radius:99px;background:var(--green-light);color:var(--green-dark);font-size:12.5px;font-weight:800;}
  .rec-badge{display:inline-flex;align-items:center;gap:4px;margin-bottom:8px;padding:3px 9px;border-radius:99px;background:var(--green-light);color:var(--green-dark);font-size:11px;font-weight:800;width:fit-content;}
</style>
</head>
<body>
<main class="student-shell">
  <header class="student-top">
    <div class="student-brand">✈ ReadPilot</div>
    <a href="student-logout.php">Sign out</a>
  </header>
  <section class="student-welcome">
    <h1 id="welcomeTitle">Your readings</h1>
    <p id="sectionLabel">Loading your classroom…</p>
    <div id="levelBadgeWrap" hidden><span class="level-pill" id="levelBadge"></span></div>
    <div style="margin-top:12px;">
      <a href="practice.php" style="display:inline-flex;align-items:center;gap:7px;padding:9px 15px;border-radius:12px;background:#3f7d4a;color:#fff;font-weight:800;font-size:13px;text-decoration:none;"><i class='bx bxs-volume-full'></i> Phonics &amp; Sound Cue Practice</a>
    </div>
  </section>
  <section class="reading-grid" id="readingGrid" aria-live="polite"></section>
  <div class="student-message" id="studentMessage" role="status">Loading your assigned readings…</div>
</main>
<script src="student-stories.js"></script>
<script>
  const readingGrid = document.getElementById('readingGrid');
  const studentMessage = document.getElementById('studentMessage');
  let csrfToken = '';

  function linesFor(resource) {
    if (typeof resource.content === 'string' && resource.content.trim()) {
      const text = resource.content.replace(/\s+/g, ' ').trim();
      return (text.match(/[^.!?]+[.!?]+(?:["'’”)]*)|[^.!?]+$/g) || [text])
        .map(line => line.trim()).filter(Boolean);
    }
    if (Array.isArray(resource.story) && resource.story.length) {
      return resource.story.map(line => String(line).trim()).filter(Boolean);
    }
    const stockStory = window.READPILOT_STORIES[String(resource.id)];
    if (Array.isArray(stockStory) && stockStory.length) return stockStory;
    return [resource.description || resource.title];
  }

  function showMessage(message, isError) {
    studentMessage.textContent = message;
    studentMessage.classList.toggle('student-error', !!isError);
    studentMessage.hidden = false;
  }

  async function startReading(resource, button) {
    button.disabled = true;
    try {
      const response = await fetch('student-portal-api.php?resource_id=' + encodeURIComponent(resource.id));
      const result = await response.json();
      if (!response.ok || !result.resource) {
        throw new Error(result.error || 'Unable to open this reading.');
      }
      const reading = result.resource;
      const lines = linesFor(reading);
      if (!lines.length) {
        throw new Error('This reading does not have any text yet. Ask your teacher for help.');
      }
      const activityResponse = await fetch('student-portal-api.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:new URLSearchParams({
          action:'start_reading',
          resource_id:reading.id,
          csrf_token:csrfToken
        })
      });
      const activityResult = await activityResponse.json();
      if (!activityResponse.ok || !activityResult.ok) {
        throw new Error(activityResult.error || 'Unable to start this reading.');
      }
      sessionStorage.removeItem('readpilot-results');
      sessionStorage.setItem('readpilot-reading-session', JSON.stringify({
        id: reading.id,
        title: reading.title,
        author: reading.author || '',
        level: reading.level || '',
        genre: reading.genre || '',
        lines: lines,
        studentId: window.READPILOT_STUDENT.id,
        studentName: window.READPILOT_STUDENT.name
      }));
      window.__rpNavigating = true;
      window.location.href = 'reading.php';
    } catch (error) {
      button.disabled = false;
      showMessage(error.message || 'This device could not start the reading. Please try again.', true);
    }
  }

  function buildResourceCard(resource) {
    const card = document.createElement('article');
    card.className = 'reading-card';
    const icon = document.createElement('div');
    icon.className = 'book-icon';
    icon.innerHTML = '<i class="bx bx-book-open" aria-hidden="true"></i>';
    const title = document.createElement('h2');
    title.textContent = resource.title;
    const meta = document.createElement('div');
    meta.className = 'book-meta';
    meta.textContent = [resource.author, resource.tier_label || resource.level, resource.genre].filter(Boolean).join(' · ');
    const description = document.createElement('p');
    description.textContent = resource.description || 'A reading assigned to you.';
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = 'Start reading';
    button.addEventListener('click', () => startReading(resource, button));
    if (resource.is_recommended) {
      const badge = document.createElement('div');
      badge.className = 'rec-badge';
      badge.textContent = 'AI Recommended for Your Level';
      card.append(icon, badge, title, meta, description, button);
    } else {
      card.append(icon, title, meta, description, button);
    }
    return card;
  }

  function renderResources(resources) {
    readingGrid.replaceChildren();
    if (!resources.length) {
      showMessage('You do not have any readings assigned yet. Ask your teacher for a Beginner reading to get started.');
      return;
    }
    studentMessage.hidden = true;

    const recommended = resources.find((r) => Boolean(r.is_recommended));
    const others = resources.filter((r) => !recommended || r.id !== recommended.id);

    if (recommended) {
      const recHeading = document.createElement('h2');
      recHeading.style.cssText = 'grid-column:1/-1;margin:0 0 2px;font-size:15px;font-weight:800;color:#3f7d4a;';
      recHeading.textContent = 'Recommended Reading';
      readingGrid.appendChild(recHeading);
      readingGrid.appendChild(buildResourceCard(recommended));

      if (others.length) {
        const otherHeading = document.createElement('h2');
        otherHeading.style.cssText = 'grid-column:1/-1;margin:14px 0 2px;font-size:15px;font-weight:800;color:#5a6c61;';
        otherHeading.textContent = 'Other Assigned Readings';
        readingGrid.appendChild(otherHeading);
      }
    }

    others.forEach((resource) => {
      readingGrid.appendChild(buildResourceCard(resource));
    });
  }

  async function loadReadings() {
    try {
      const response = await fetch('student-portal-api.php');
      const result = await response.json();
      if (!response.ok) {
        if (response.status === 401) {
          window.__rpNavigating = true;
          window.location.href = 'student-join.php';
          return;
        }
        throw new Error(result.error || 'Unable to load your readings.');
      }
      csrfToken = result.csrf_token;
      window.READPILOT_STUDENT = result.student;
      document.getElementById('welcomeTitle').textContent = 'Hi, ' + result.student.name + '!';
      document.getElementById('sectionLabel').textContent = result.student.section + ' · Your assigned readings';
      if (result.student.proficiency && result.student.proficiency.label) {
        document.getElementById('levelBadge').textContent = 'Your reading level: ' + result.student.proficiency.label;
        document.getElementById('levelBadgeWrap').hidden = false;
      }
      renderResources(Array.isArray(result.resources) ? result.resources : []);
    } catch (error) {
      showMessage(error.message || 'Unable to load your readings. Please refresh the page.', true);
    }
  }

  loadReadings();
  setInterval(() => {
    fetch('student-portal-api.php?ping=1').catch(() => {});
  }, 15000);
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
</script>
</body>
</html>
