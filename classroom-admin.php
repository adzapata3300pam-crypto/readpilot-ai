<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';
require_teacher();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Classroom Access — ReadPilot</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<script>
(function () {
  try {
    if (localStorage.getItem('readpilot-theme') === 'dark') {
      document.documentElement.setAttribute('data-theme', 'dark');
    }
  } catch (error) {}
  try {
    if (localStorage.getItem('readpilot-sidebar') === 'collapsed') {
      document.documentElement.setAttribute('data-sidebar', 'collapsed');
    }
  } catch (error) {}
})();
</script>
<style>
  .classroom-shell{width:100%;max-width:none;margin:0;padding:32px clamp(18px,4vw,48px) 56px;}
  .classroom-topbar{align-items:center;}
  .classroom-subtitle{margin:5px 0 0;color:var(--muted);font-size:14px;font-weight:600;line-height:1.55;}
  .classroom-panel{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:24px 26px;box-shadow:var(--shadow);margin:0 0 22px;}
  .classroom-panel h2{display:flex;align-items:center;gap:9px;font-family:'Poppins',sans-serif;font-size:16px;color:var(--ink);margin:0 0 8px;}
  .classroom-panel h2 .bx{font-size:20px;color:var(--green-dark);}
  .classroom-panel p{color:var(--muted);font-size:13px;line-height:1.55;margin:0 0 16px;}
  .classroom-controls{display:flex;align-items:center;gap:12px;flex-wrap:wrap;}
  .classroom-controls select{min-width:220px;min-height:44px;padding:9px 12px;border:1px solid var(--border);border-radius:12px;background:var(--card);color:var(--ink);font:700 14px Nunito,sans-serif;}
  .action-button{min-height:44px;padding:10px 16px;border:0;border-radius:12px;background:var(--green);color:#fff;font:800 13px Nunito,sans-serif;cursor:pointer;box-shadow:0 4px 12px rgba(111,191,90,.18);transition:transform .12s steps(2),box-shadow .12s steps(2),background .15s ease;}
  .action-button:hover:not(:disabled){transform:translate(-2px,-2px);box-shadow:3px 3px 0 var(--green-dark);}
  .action-button.secondary{background:var(--green-light);color:var(--green-dark);box-shadow:none;}
  .action-button:disabled{opacity:.55;cursor:wait;}
  .classroom-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);gap:22px;align-items:start;}
  .classroom-grid .classroom-panel{height:100%;}
  .student-list{display:grid;gap:10px;margin-top:18px;}
  .student-row{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:13px;background:var(--bg);border:1px solid var(--border);border-radius:12px;}
  .student-name{font-weight:900;color:var(--ink);}
  .student-status{display:block;font-size:11px;font-weight:800;color:var(--muted);margin-top:3px;}
  .pin-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
  .pin-result{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:8px;}
  .pin-value{padding:5px 9px;border-radius:8px;background:var(--green-light);color:var(--green-dark);font:900 19px monospace;letter-spacing:3px;user-select:all;}
  .pin-batch-results{margin-top:16px;padding:15px;border:1px solid var(--green);border-radius:12px;background:var(--green-light);}
  .pin-batch-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
  .pin-batch-head strong{color:var(--green-dark);font-family:'Poppins',sans-serif;font-size:14px;}
  .pin-batch-results p{margin:6px 0 12px;}
  .pin-batch-list{display:grid;gap:7px;max-height:300px;overflow:auto;}
  .pin-batch-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 11px;border:1px solid var(--border);border-radius:9px;background:var(--card);}
  .pin-batch-row span:first-child{color:var(--ink);font-size:12px;font-weight:800;}
  .pin-batch-value{color:var(--green-dark);font:900 16px monospace;letter-spacing:2px;user-select:all;}
  .pin-confirm-dialog{width:min(440px,calc(100% - 32px));max-width:440px;padding:24px;border:1px solid var(--border);border-radius:20px;background:var(--card);color:var(--ink);box-shadow:var(--shadow);}
  .pin-confirm-dialog::backdrop{background:rgba(0,0,0,.56);backdrop-filter:blur(2px);}
  .pin-confirm-head{display:flex;align-items:flex-start;gap:13px;}
  .pin-confirm-icon{width:46px;height:46px;flex:0 0 46px;display:flex;align-items:center;justify-content:center;border-radius:14px;background:var(--orange-light);color:var(--orange);}
  .pin-confirm-icon .bx{font-size:23px;}
  .pin-confirm-kicker{display:block;margin:1px 0 3px;color:var(--muted);font-size:10px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;}
  .pin-confirm-dialog h2{margin:0;font:700 17px 'Poppins',sans-serif;color:var(--ink);}
  .pin-confirm-message{margin:15px 0 0;color:var(--ink);font-size:13px;font-weight:700;line-height:1.55;}
  .pin-confirm-warning{margin-top:12px;padding:11px 12px;border:1px solid var(--orange);border-radius:11px;background:var(--orange-light);color:var(--ink);font-size:12px;font-weight:800;line-height:1.5;}
  .pin-confirm-note{margin:11px 0 0;color:var(--muted);font-size:12px;font-weight:700;line-height:1.5;}
  .pin-confirm-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:20px;}
  .pin-confirm-actions .action-button{min-width:112px;}
  .classroom-subheading{margin:22px 0 7px;color:var(--ink);font:700 14px Poppins,sans-serif;}
  .classroom-steps{margin:0 0 18px;padding-left:22px;color:var(--ink);font-size:13px;font-weight:700;line-height:1.8;}
  .classroom-warning{margin:0 0 18px;padding:13px;border:1px solid var(--orange);border-radius:12px;background:var(--orange-light);color:var(--ink);font-size:13px;line-height:1.55;}
  .class-code-card{display:none;margin-top:18px;padding:18px;border:1px solid var(--green);border-radius:14px;background:var(--green-light);}
  .class-code-card.visible{display:block;}
  .class-code{font-family:monospace;font-size:28px;font-weight:900;letter-spacing:5px;color:var(--green-dark);}
  .join-link{display:block;word-break:break-all;margin:8px 0 14px;color:var(--ink);font-size:13px;}
  .notice{font-size:12px;font-weight:800;color:var(--muted);}
  .empty{color:var(--muted);font-weight:700;padding:16px 0;}
  .error{color:var(--red);font-weight:800;margin-top:12px;}
  .sidebar .pixel-plane{z-index:0;}
  .sidebar nav,.sidebar .logo-row,.sidebar .teacher-card{position:relative;z-index:2;}
  @media(max-width:1050px){.classroom-grid{grid-template-columns:1fr;}}
  @media(max-width:760px){.classroom-shell{padding:24px 18px 40px}.classroom-panel{padding:20px}.classroom-topbar{align-items:flex-start;}}
  @media(max-width:520px){.student-row{align-items:flex-start;flex-direction:column}.classroom-panel{padding:17px}.classroom-controls select{width:100%;}}
</style>
</head>
<body>
<aside class="sidebar">
  <div class="pixel-plane" style="--y:14%;--dur:13s;--delay:0s" aria-hidden="true">
    <svg viewBox="0 0 13 9" xmlns="http://www.w3.org/2000/svg">
      <rect x="0" y="0" width="2" height="1" fill="#cbe98f"/><rect x="0" y="1" width="4" height="1" fill="#cbe98f"/>
      <rect x="0" y="2" width="6" height="1" fill="#cbe98f"/><rect x="0" y="3" width="9" height="1" fill="#cbe98f"/>
      <rect x="0" y="4" width="13" height="1" fill="#b1db65"/><rect x="0" y="5" width="9" height="1" fill="#7fae55"/>
      <rect x="0" y="6" width="6" height="1" fill="#7fae55"/><rect x="0" y="7" width="4" height="1" fill="#7fae55"/>
      <rect x="0" y="8" width="2" height="1" fill="#7fae55"/>
    </svg>
  </div>
  <div class="pixel-plane" style="--y:74%;--dur:17s;--delay:6s" aria-hidden="true">
    <svg viewBox="0 0 13 9" xmlns="http://www.w3.org/2000/svg">
      <rect x="0" y="0" width="2" height="1" fill="#cbe98f"/><rect x="0" y="1" width="4" height="1" fill="#cbe98f"/>
      <rect x="0" y="2" width="6" height="1" fill="#cbe98f"/><rect x="0" y="3" width="9" height="1" fill="#cbe98f"/>
      <rect x="0" y="4" width="13" height="1" fill="#b1db65"/><rect x="0" y="5" width="9" height="1" fill="#7fae55"/>
      <rect x="0" y="6" width="6" height="1" fill="#7fae55"/><rect x="0" y="7" width="4" height="1" fill="#7fae55"/>
      <rect x="0" y="8" width="2" height="1" fill="#7fae55"/>
    </svg>
  </div>
  <div>
    <div class="logo-row">
      <div class="logo-left">
        <div class="logo-icon"><i class="bx bxs-paper-plane"></i></div>
        <div class="logo-text"><span class="brand">ReadPilot</span><span class="tagline">Guide. Read. Grow.</span></div>
      </div>
      <button class="hamburger" id="sidebarToggle" type="button" aria-label="Toggle navigation"><span class="bar"></span></button>
    </div>
    <nav aria-label="Main navigation">
      <a class="nav-item" href="index.php"><i class="bx bxs-dashboard"></i><span class="label">Dashboard</span></a>
      <a class="nav-item" href="students.php"><i class="bx bx-group"></i><span class="label">Sections</span></a>
      <a class="nav-item" href="sessions.php"><i class="bx bx-calendar"></i><span class="label">Sessions</span></a>
      <a class="nav-item" href="reports.php"><i class="bx bx-file"></i><span class="label">Reports</span></a>
      <a class="nav-item" href="struggle-map.php"><i class="bx bx-target-lock"></i><span class="label">Struggle Map</span></a>
      <a class="nav-item" href="recommendations.php"><i class="bx bx-bulb"></i><span class="label">Recommendations</span></a>
      <a class="nav-item" href="resources.php"><i class="bx bx-book-open"></i><span class="label">Resources</span></a>
      <a class="nav-item" href="recordings.php"><i class="bx bx-cloud-upload"></i><span class="label">Cloud Recordings</span></a>
      <a class="nav-item" href="settings.php"><i class="bx bx-cog"></i><span class="label">Settings</span></a>
    </nav>
  </div>
  <div class="teacher-card">
    <div class="teacher-row">
      <div class="teacher-row-info">
        <div class="avatar"><?php include __DIR__ . '/profile-avatar.php'; ?></div>
        <div>
          <div class="teacher-name"><?= htmlspecialchars((string) current_user()['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
          <div class="teacher-role">Classroom Teacher</div>
        </div>
      </div>
      <a class="teacher-logout-btn" href="logout.php" title="Sign out" aria-label="Sign out"><i class="bx bx-log-out"></i></a>
    </div>
  </div>
</aside>

<main class="main classroom-shell">
  <div class="topbar classroom-topbar">
    <div class="title-block">
      <h1>Student classroom access</h1>
      <p class="classroom-subtitle">Students join with the class code, their name, and an individual PIN.</p>
    </div>
    <a class="btn-secondary" href="students.php" style="text-decoration:none;display:inline-flex;align-items:center;gap:7px;">
      <i class="bx bx-arrow-back"></i> Back to Sections
    </a>
  </div>

  <section class="classroom-panel">
    <h2><i class="bx bx-door-open"></i> Open a classroom</h2>
    <p>The class code works for eight hours and only admits students in the selected section. Generate individual student PINs in the panel below, either one at a time or for all active students in the section. Closing the code stops new joins; opening a new code closes the previous one for the section.</p>
    <div class="classroom-controls">
      <label for="sectionSelect">Section</label>
      <select id="sectionSelect" aria-label="Choose a section"></select>
      <button class="action-button" type="button" id="openClassroomBtn" disabled>Open classroom</button>
      <a class="action-button secondary" id="assignReadingLink" href="resources.php" style="display:inline-flex;align-items:center;gap:8px;text-decoration:none;">
        <i class="bx bx-book-open"></i> Choose a reading for this section
      </a>
    </div>
    <div id="classCodeCard" class="class-code-card" aria-live="polite">
      <div class="notice">Share this code with the class. Each student must also enter their own PIN after choosing their name.</div>
      <div class="class-code" id="classCodeValue"></div>
      <a class="join-link" id="joinLink" href="student-join.php"></a>
      <div class="classroom-controls">
        <button class="action-button secondary" type="button" id="copyJoinBtn">Copy join link</button>
        <button class="action-button secondary" type="button" id="copyCodeBtn">Copy class code</button>
        <button class="action-button secondary" type="button" id="closeClassroomBtn">Stop new joins</button>
      </div>
      <div class="notice" style="margin-top:12px">This code stays available in this browser tab until it expires. Opening a fresh code closes the earlier one.</div>
    </div>
    <div class="error" id="classroomError" role="alert"></div>
  </section>

  <div class="classroom-grid">
    <section class="classroom-panel">
      <h2><i class="bx bx-pulse"></i> Live section activity</h2>
      <p>When a student starts an assigned reading, their name and current title appear here. This list refreshes every 15 seconds; completed readings stay marked for 24 hours.</p>
      <div class="student-list" id="activityList"><div class="empty">Loading activity…</div></div>
      <div class="error" id="activityError" role="status"></div>
    </section>

    <section class="classroom-panel">
      <h2><i class="bx bx-key"></i> Student PINs</h2>
      <p>Use Generate PIN beside one student, or generate individual PINs for everyone active in this section at once. A PIN is shown to the teacher once when generated; ReadPilot does not automatically send it to the student. PINs are stored as hashes, so an existing PIN cannot be displayed again. If one is already on file, Generate PIN asks before replacing it. Share each displayed PIN privately.</p>
      <div class="classroom-warning">Generating a new PIN immediately replaces the old one. Students need the class code, their name, and their current PIN to join.</div>
      <div class="classroom-controls">
        <button class="action-button" type="button" id="generateSectionPinsBtn" disabled>Generate PINs for all active students in this section</button>
      </div>
      <div class="student-list" id="pinList" aria-live="polite"><div class="empty">Loading students…</div></div>
      <div class="pin-batch-results" id="pinBatchResults" hidden aria-live="polite">
        <div class="pin-batch-head">
          <strong id="pinBatchTitle">New student PINs</strong>
          <button class="action-button secondary" type="button" id="copyPinBatchBtn">Copy all PINs</button>
        </div>
        <p>These PINs are shown once. Copy or share them privately now; they disappear when you change sections or leave this page.</p>
        <div class="pin-batch-list" id="pinBatchList"></div>
      </div>

      <h3 class="classroom-subheading">How students join and read</h3>
      <p>Once the classroom is open and each student has a PIN, they can join and read on their own devices.</p>
      <ol class="classroom-steps">
        <li>Share the class code or classroom link above, and each student's PIN privately.</li>
        <li>Students enter the code, choose their name, and enter their PIN.</li>
        <li>Choose a reading for this section, select a book, then confirm the preselected class roster.</li>
      </ol>
      <div class="classroom-warning">Share the class code only with this class and keep each PIN private. Choosing the wrong name can affect that student's reading records.</div>
    </section>
  </div>
</main>
<dialog class="pin-confirm-dialog" id="pinConfirmDialog" aria-labelledby="pinConfirmTitle" aria-describedby="pinConfirmMessage pinConfirmWarning pinConfirmNote">
  <div class="pin-confirm-head">
    <div class="pin-confirm-icon" aria-hidden="true"><i class="bx bx-key"></i></div>
    <div>
      <span class="pin-confirm-kicker">Student access</span>
      <h2 id="pinConfirmTitle">Confirm PIN generation</h2>
    </div>
  </div>
  <p class="pin-confirm-message" id="pinConfirmMessage"></p>
  <div class="pin-confirm-warning" id="pinConfirmWarning"></div>
  <p class="pin-confirm-note" id="pinConfirmNote">New PINs are shown once. Copy and share them privately.</p>
  <div class="pin-confirm-actions">
    <button class="action-button secondary" type="button" id="pinConfirmCancel" autofocus>Cancel</button>
    <button class="action-button" type="button" id="pinConfirmAccept">Generate PINs</button>
  </div>
</dialog>
<script>
  const sectionSelect = document.getElementById('sectionSelect');
  const classroomError = document.getElementById('classroomError');
  const activityList = document.getElementById('activityList');
  const activityError = document.getElementById('activityError');
  const pinList = document.getElementById('pinList');
  const generateSectionPinsBtn = document.getElementById('generateSectionPinsBtn');
  const pinBatchResults = document.getElementById('pinBatchResults');
  const pinBatchTitle = document.getElementById('pinBatchTitle');
  const pinBatchList = document.getElementById('pinBatchList');
  const copyPinBatchBtn = document.getElementById('copyPinBatchBtn');
  const pinConfirmDialog = document.getElementById('pinConfirmDialog');
  const pinConfirmTitle = document.getElementById('pinConfirmTitle');
  const pinConfirmMessage = document.getElementById('pinConfirmMessage');
  const pinConfirmWarning = document.getElementById('pinConfirmWarning');
  const pinConfirmNote = document.getElementById('pinConfirmNote');
  const pinConfirmAccept = document.getElementById('pinConfirmAccept');
  const classCodeCard = document.getElementById('classCodeCard');
  const assignReadingLink = document.getElementById('assignReadingLink');
  let classCodeExpiresAt = 0;
  let csrfToken = '';
  let activeClassrooms = [];
  let students = [];
  let generatedPinRows = [];
  let generatingSectionPins = false;
  const requestedSectionId = new URLSearchParams(window.location.search).get('section_id') || '';
  const teacherId = <?php echo (int) current_user()['id']; ?>;
  const publicAppUrl = <?php echo json_encode(APP_URL, JSON_UNESCAPED_SLASHES); ?>;
  const CLASS_CODE_STORAGE_PREFIX = 'readpilot-classroom-code-teacher-' + teacherId + '-section:';

  function saveClassroomCode(sectionId, code, expiresAt) {
    try {
      sessionStorage.setItem(CLASS_CODE_STORAGE_PREFIX + sectionId, JSON.stringify({code, expiresAt}));
      return true;
    } catch (error) {
      classroomError.textContent = 'The code is active, but this tab could not save it for when you return. Copy it before leaving.';
      return false;
    }
  }

  function restoreClassroomCode(sectionId) {
    const key = CLASS_CODE_STORAGE_PREFIX + sectionId;
    try {
      const saved = JSON.parse(sessionStorage.getItem(key) || 'null');
      if (
        saved &&
        /^[A-Z0-9]{6}$/.test(saved.code) &&
        Number.isFinite(Number(saved.expiresAt)) &&
        Date.now() < Number(saved.expiresAt)
      ) {
        return saved.code;
      }
      if (saved) sessionStorage.removeItem(key);
    } catch (error) {
      classroomError.textContent = 'The saved classroom code could not be restored in this tab.';
    }
    return '';
  }

  function removeStoredClassroomCode(sectionId) {
    try {
      sessionStorage.removeItem(CLASS_CODE_STORAGE_PREFIX + sectionId);
    } catch (error) {
      classroomError.textContent = 'The classroom code was closed, but this tab could not clear its saved copy.';
    }
  }

  function updateAssignReadingLink() {
    const url = new URL('resources.php', window.location.href);
    const selectedSection = sectionSelect.options[sectionSelect.selectedIndex];
    if (sectionSelect.value && selectedSection) {
      url.searchParams.set('assign_section', selectedSection.textContent);
      url.searchParams.set('assign_section_id', sectionSelect.value);
      url.searchParams.set('start_section_assignment', '1');
    }
    assignReadingLink.href = url.toString();
  }

  async function parseApiResponse(response, fallbackMessage) {
    let result;
    try {
      result = await response.json();
    } catch (error) {
      throw new Error(fallbackMessage + ' The server returned an invalid response.');
    }
    if (!response.ok) throw new Error(result.error || fallbackMessage);
    return result;
  }

  function showActiveClassroom() {
    const active = activeClassrooms.find(item => Number(item.section_id) === Number(sectionSelect.value));
    const codeValue = document.getElementById('classCodeValue');
    const joinLink = document.getElementById('joinLink');
    const copyJoin = document.getElementById('copyJoinBtn');
    const copyCode = document.getElementById('copyCodeBtn');
    const closeButton = document.getElementById('closeClassroomBtn');

    if (!active) {
      removeStoredClassroomCode(sectionSelect.value);
      classCodeCard.classList.remove('visible');
      classCodeCard.removeAttribute('data-classroom-id');
      codeValue.textContent = '';
      classCodeExpiresAt = 0;
      joinLink.removeAttribute('href');
      joinLink.textContent = '';
      copyJoin.disabled = true;
      copyCode.disabled = true;
      closeButton.hidden = true;
      return;
    }

    classCodeCard.classList.add('visible');
    classCodeCard.dataset.classroomId = active.id;
    classCodeExpiresAt = new Date(String(active.expires_at).replace(' ', 'T')).getTime();
    const savedCode = restoreClassroomCode(active.section_id);
    if (savedCode && Date.now() < classCodeExpiresAt) {
      const joinBase = publicAppUrl ? (publicAppUrl + '/') : window.location.href;
      const joinUrl = new URL('student-join.php?teacher=' + encodeURIComponent(teacherId) + '&class=' + encodeURIComponent(savedCode), joinBase).toString();
      codeValue.textContent = savedCode;
      joinLink.href = joinUrl;
      joinLink.textContent = joinUrl;
      copyJoin.disabled = false;
      copyCode.disabled = false;
    } else {
      codeValue.textContent = 'Code active';
      joinLink.removeAttribute('href');
      joinLink.textContent = 'The active code is not available in this tab. Open a fresh code if you need to share one.';
      copyJoin.disabled = true;
      copyCode.disabled = true;
    }
    closeButton.hidden = false;
  }

  async function apiRequest(data) {
    const response = await fetch('classroom-api.php', {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:new URLSearchParams({...data, csrf_token:csrfToken})
    });
    return parseApiResponse(response, 'Unable to update classroom access.');
  }

  function clearPinBatchResults() {
    generatedPinRows = [];
    pinBatchList.replaceChildren();
    pinBatchResults.hidden = true;
    copyPinBatchBtn.textContent = 'Copy all PINs';
  }

  function confirmPinAction(title, message, warning, note, confirmLabel) {
    pinConfirmTitle.textContent = title;
    pinConfirmMessage.textContent = message;
    pinConfirmWarning.textContent = warning;
    pinConfirmNote.textContent = note;
    pinConfirmAccept.textContent = confirmLabel;
    pinConfirmDialog.returnValue = '';
    return new Promise(resolve => {
      pinConfirmDialog.addEventListener('close', () => {
        resolve(pinConfirmDialog.returnValue === 'confirm');
      }, {once:true});
      pinConfirmDialog.showModal();
    });
  }

  document.getElementById('pinConfirmCancel').addEventListener('click', () => {
    pinConfirmDialog.close('cancel');
  });
  pinConfirmAccept.addEventListener('click', () => {
    pinConfirmDialog.close('confirm');
  });

  function renderPinList() {
    pinList.replaceChildren();
    if (!sectionSelect.value) {
      generateSectionPinsBtn.disabled = true;
      const empty = document.createElement('div');
      empty.className = 'empty';
      empty.textContent = 'Create a section and add students to manage PINs.';
      pinList.appendChild(empty);
      return;
    }

    const sectionStudents = students.filter(student =>
      Number(student.section_id) === Number(sectionSelect.value)
    );
    const activeStudents = sectionStudents.filter(student => student.status !== 'inactive');
    generateSectionPinsBtn.disabled = generatingSectionPins || activeStudents.length === 0;
    if (!sectionStudents.length) {
      const empty = document.createElement('div');
      empty.className = 'empty';
      empty.textContent = 'There are no students in this section yet.';
      pinList.appendChild(empty);
      return;
    }

    sectionStudents.forEach(student => {
      const row = document.createElement('div');
      row.className = 'student-row';
      const info = document.createElement('div');
      const name = document.createElement('div');
      name.className = 'student-name';
      name.textContent = student.name;
      const status = document.createElement('span');
      status.className = 'student-status';
      status.textContent = student.status === 'inactive'
        ? 'Inactive'
        : (Number(student.has_pin) ? 'PIN on file' : 'No PIN yet');
      info.append(name, status);

      const actions = document.createElement('div');
      actions.className = 'pin-actions';
      const pinButton = document.createElement('button');
      pinButton.type = 'button';
      pinButton.className = 'action-button secondary';
      pinButton.textContent = 'Generate PIN';
      pinButton.disabled = generatingSectionPins || student.status === 'inactive';
      pinButton.addEventListener('click', async () => {
        if (Number(student.has_pin)
          && !(await confirmPinAction(
            'Replace this student PIN?',
            'Generate a new PIN for ' + student.name + '?',
            'Their current PIN will stop working.',
            'The new PIN is shown once. Copy and share it privately.',
            'Replace PIN'
          ))) {
          return;
        }

        pinButton.disabled = true;
        classroomError.textContent = '';
        try {
          const result = await apiRequest({action:'generate_pin', student_id:student.id});
          const pin = String(result.pin || '');
          if (!/^\d{6}$/.test(pin)) {
            throw new Error('The server did not return a valid PIN. Please try again.');
          }

          clearPinBatchResults();
          student.has_pin = 1;
          status.textContent = 'New PIN generated. Copy and share it privately.';
          pinButton.textContent = 'Generate PIN';
          const previousResult = actions.querySelector('.pin-result');
          if (previousResult) previousResult.remove();
          const pinResult = document.createElement('div');
          pinResult.className = 'pin-result';
          const pinValue = document.createElement('span');
          pinValue.className = 'pin-value';
          pinValue.textContent = pin;
          pinValue.setAttribute('aria-label', 'New six-digit PIN');
          const copyButton = document.createElement('button');
          copyButton.type = 'button';
          copyButton.className = 'action-button secondary';
          copyButton.textContent = 'Copy PIN';
          copyButton.addEventListener('click', async () => {
            try {
              await navigator.clipboard.writeText(pin);
              copyButton.textContent = 'Copied';
            } catch (error) {
              classroomError.textContent = 'Unable to copy the PIN. Select the displayed PIN and copy it manually.';
            }
          });
          pinResult.append(pinValue, copyButton);
          actions.appendChild(pinResult);
        } catch (error) {
          classroomError.textContent = error.message || 'Unable to generate a PIN.';
        } finally {
          pinButton.disabled = generatingSectionPins || student.status === 'inactive';
        }
      });
      actions.appendChild(pinButton);
      row.append(info, actions);
      pinList.appendChild(row);
    });
  }

  generateSectionPinsBtn.addEventListener('click', async () => {
    const sectionId = sectionSelect.value;
    const selectedSection = sectionSelect.options[sectionSelect.selectedIndex];
    const sectionStudents = students.filter(student =>
      Number(student.section_id) === Number(sectionId) && student.status !== 'inactive'
    );
    if (!sectionId || !sectionStudents.length) {
      classroomError.textContent = 'There are no active students in this section to generate PINs for.';
      return;
    }

    const existingPinCount = sectionStudents.filter(student => Number(student.has_pin)).length;
    const warning = existingPinCount
      ? 'This will replace ' + existingPinCount + ' existing PIN'
        + (existingPinCount === 1 ? '' : 's') + '. The old PINs will stop working.'
      : 'No existing PINs will be replaced.';
    if (!await confirmPinAction(
      'Generate PINs for this section?',
      'Generate a new individual PIN for all ' + sectionStudents.length
        + ' active students in ' + selectedSection.textContent + '?',
      warning,
      'The new PIN list will be shown once. Copy and share it privately.',
      'Generate PINs'
    )) return;

    const currentPinButtons = Array.from(pinList.querySelectorAll('button'));
    const previousDisabledStates = currentPinButtons.map(button => button.disabled);
    currentPinButtons.forEach(button => {
      button.disabled = true;
    });
    sectionSelect.disabled = true;
    generateSectionPinsBtn.disabled = true;
    generatingSectionPins = true;
    classroomError.textContent = '';
    let succeeded = false;

    try {
      const result = await apiRequest({action:'generate_section_pins', section_id:sectionId});
      if (!Array.isArray(result.students) || result.students.length !== sectionStudents.length) {
        throw new Error('The server returned an incomplete PIN list. Please reload and check the students before sharing PINs.');
      }

      const returnedIds = new Set();
      const newPinRows = result.students.map(student => {
        const studentId = Number(student.student_id);
        const name = String(student.name || '');
        const pin = String(student.pin || '');
        if (!/^\d{6}$/.test(pin) || returnedIds.has(studentId)) {
          throw new Error('The server returned an invalid PIN list. Please reload and check the students before sharing PINs.');
        }
        returnedIds.add(studentId);
        return {student_id:studentId, name, pin};
      });

      const activeStudentIds = new Set(sectionStudents.map(student => Number(student.id)));
      if (returnedIds.size !== activeStudentIds.size
        || Array.from(activeStudentIds).some(studentId => !returnedIds.has(studentId))) {
        throw new Error('The PIN list did not match this section roster. Please reload and check the students before sharing PINs.');
      }

      students.forEach(student => {
        if (returnedIds.has(Number(student.id))) student.has_pin = 1;
      });
      clearPinBatchResults();
      generatedPinRows = newPinRows;
      pinBatchTitle.textContent = 'Generated PINs for ' + generatedPinRows.length
        + ' students in ' + selectedSection.textContent;
      generatedPinRows.forEach(student => {
        const row = document.createElement('div');
        row.className = 'pin-batch-row';
        const name = document.createElement('span');
        name.textContent = student.name;
        const pin = document.createElement('span');
        pin.className = 'pin-batch-value';
        pin.textContent = student.pin;
        row.append(name, pin);
        pinBatchList.appendChild(row);
      });
      pinBatchResults.hidden = false;
      classroomError.textContent = '';
      succeeded = true;
      pinBatchResults.scrollIntoView({behavior:'smooth', block:'nearest'});
    } catch (error) {
      generatedPinRows = [];
      classroomError.textContent = error.message || 'Unable to generate PINs for this section.';
    } finally {
      generatingSectionPins = false;
      sectionSelect.disabled = false;
      if (succeeded) {
        renderPinList();
      } else {
        currentPinButtons.forEach((button, index) => {
          button.disabled = previousDisabledStates[index];
        });
        const activeStudentCount = students.filter(student =>
          Number(student.section_id) === Number(sectionId) && student.status !== 'inactive'
        ).length;
        generateSectionPinsBtn.disabled = activeStudentCount === 0;
      }
    }
  });

  copyPinBatchBtn.addEventListener('click', async () => {
    if (!generatedPinRows.length) return;
    const text = ['Student\tPIN'].concat(
      generatedPinRows.map(student => student.name + '\t' + student.pin)
    ).join('\r\n');
    try {
      await navigator.clipboard.writeText(text);
      copyPinBatchBtn.textContent = 'Copied';
      classroomError.textContent = '';
    } catch (error) {
      classroomError.textContent = 'Unable to copy the PIN list. Select the displayed names and PINs, then copy them manually.';
    }
  });

  async function loadClassroomData() {
    const response = await fetch('classroom-api.php');
    const result = await parseApiResponse(response, 'Unable to load classroom data.');
    csrfToken = result.csrf_token;
    activeClassrooms = result.active_classrooms || [];
    students = result.students || [];
    clearPinBatchResults();
    sectionSelect.replaceChildren();
    (result.sections || []).forEach(section => {
      const option = document.createElement('option');
      option.value = section.id;
      option.textContent = section.name;
      sectionSelect.appendChild(option);
    });
    if (sectionSelect.options.length === 0) {
      const option = document.createElement('option');
      option.value = '';
      option.textContent = 'Create a section first';
      option.disabled = true;
      option.selected = true;
      sectionSelect.appendChild(option);
    } else if (requestedSectionId && Array.from(sectionSelect.options).some(option => option.value === requestedSectionId)) {
      sectionSelect.value = requestedSectionId;
    }
    document.getElementById('openClassroomBtn').disabled = !(result.sections || []).length;
    classroomError.textContent = '';
    updateAssignReadingLink();
    showActiveClassroom();
    renderPinList();
    loadActivity();
  }

  async function loadActivity() {
    const sectionId = sectionSelect.value;
    if (!sectionId) {
      activityList.innerHTML = '<div class="empty">Create a section and add students to see activity.</div>';
      return;
    }
    try {
      const response = await fetch('classroom-api.php?view=activity&section_id=' + encodeURIComponent(sectionId));
      const result = await parseApiResponse(response, 'Unable to load activity.');
      if (sectionId !== sectionSelect.value) return;
      activityError.textContent = '';
      activityList.replaceChildren();
      if (!result.activity || !result.activity.length) {
        const empty = document.createElement('div');
        empty.className = 'empty';
        empty.textContent = 'There are no active students in this section yet.';
        activityList.appendChild(empty);
        return;
      }
      result.activity.forEach(item => {
        const row = document.createElement('div');
        row.className = 'student-row';
        const info = document.createElement('div');
        const name = document.createElement('div');
        name.className = 'student-name';
        name.textContent = item.name;
        const status = document.createElement('span');
        status.className = 'student-status';
        const label = item.activity_status === 'reading'
          ? 'Reading now'
          : item.activity_status === 'completed'
            ? 'Finished recently'
            : 'No current reading';
        status.textContent = item.book ? label + ' · ' + item.book : label;
        info.append(name, status);
        const indicator = document.createElement('span');
        indicator.className = 'student-status';
        indicator.textContent = item.activity_status === 'reading' ? '● Live' : '';
        row.append(info, indicator);
        activityList.appendChild(row);
      });
    } catch (error) {
      activityError.textContent = error.message || 'Unable to load activity.';
    }
  }

  document.getElementById('openClassroomBtn').addEventListener('click', async () => {
    const button = document.getElementById('openClassroomBtn');
    button.disabled = true;
    classroomError.textContent = '';
    try {
      const result = await apiRequest({action:'open_classroom', section_id:sectionSelect.value});
      const joinUrl = new URL(result.join_url, window.location.href).toString();
      document.getElementById('classCodeValue').textContent = result.code;
      classCodeExpiresAt = Date.now() + Number(result.expires_in_hours) * 60 * 60 * 1000;
      saveClassroomCode(sectionSelect.value, result.code, classCodeExpiresAt);
      document.getElementById('joinLink').href = joinUrl;
      document.getElementById('joinLink').textContent = joinUrl;
      classCodeCard.classList.add('visible');
      classCodeCard.dataset.classroomId = result.classroom_id;
      document.getElementById('copyJoinBtn').disabled = false;
      document.getElementById('copyCodeBtn').disabled = false;
      document.getElementById('closeClassroomBtn').hidden = false;
      activeClassrooms = activeClassrooms.filter(item => Number(item.section_id) !== Number(sectionSelect.value));
      activeClassrooms.push({id:result.classroom_id, section_id:Number(sectionSelect.value)});
    } catch (error) {
      classroomError.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });

  document.getElementById('closeClassroomBtn').addEventListener('click', async () => {
    const button = document.getElementById('closeClassroomBtn');
    const classroomId = classCodeCard.dataset.classroomId;
    if (!classroomId) return;
    button.disabled = true;
    classroomError.textContent = '';
    try {
      await apiRequest({action:'close_classroom', classroom_id:classroomId});
      const activeClassroom = activeClassrooms.find(item => Number(item.id) === Number(classroomId));
      if (activeClassroom) removeStoredClassroomCode(activeClassroom.section_id);
      activeClassrooms = activeClassrooms.filter(item => Number(item.id) !== Number(classroomId));
      classCodeCard.classList.remove('visible');
      classCodeCard.removeAttribute('data-classroom-id');
      document.getElementById('classCodeValue').textContent = '';
      document.getElementById('joinLink').removeAttribute('href');
      document.getElementById('joinLink').textContent = '';
      document.getElementById('copyJoinBtn').disabled = true;
      document.getElementById('copyCodeBtn').disabled = true;
      classCodeExpiresAt = 0;
    } catch (error) {
      classroomError.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });

  document.getElementById('copyJoinBtn').addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(document.getElementById('joinLink').href);
    } catch (error) {
      classroomError.textContent = 'Unable to copy the link. Select and copy it manually.';
    }
  });
  document.getElementById('copyCodeBtn').addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(document.getElementById('classCodeValue').textContent);
    } catch (error) {
      classroomError.textContent = 'Unable to copy the code. Select and copy it manually.';
    }
  });
  sectionSelect.addEventListener('change', () => {
    clearPinBatchResults();
    updateAssignReadingLink();
    showActiveClassroom();
    renderPinList();
    loadActivity();
  });

  loadClassroomData().catch(error => {
    classroomError.textContent = error.message || 'Unable to load classroom data.';
  });
  window.setInterval(loadActivity, 15000);

  document.getElementById('sidebarToggle').addEventListener('click', () => {
    const isCollapsed = document.documentElement.getAttribute('data-sidebar') === 'collapsed';
    if (isCollapsed) document.documentElement.removeAttribute('data-sidebar');
    else document.documentElement.setAttribute('data-sidebar', 'collapsed');
    try { localStorage.setItem('readpilot-sidebar', isCollapsed ? 'expanded' : 'collapsed'); } catch (error) {}
  });
</script>
<script src="shared-ui.js"></script>
</body>
</html>
