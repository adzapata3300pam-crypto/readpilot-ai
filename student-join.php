<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';
if (current_student()) {
    header('Location: student-home.php');
    exit;
}

$classCode = strtoupper(trim((string) ($_GET['class'] ?? '')));
if (!preg_match('/^[A-Z0-9]{6}$/', $classCode)) {
    $classCode = '';
}
$teacherParam = filter_var($_GET['teacher'] ?? null, FILTER_VALIDATE_INT);
$teacherIdParam = ($teacherParam && $teacherParam > 0) ? (int) $teacherParam : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Join your ReadPilot classroom</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@700;800;900&display=swap">
<link rel="stylesheet" href="style.css">
<style>
  :root{--kid-ink:#1c3d2b;--kid-green:#2f7a3d;--kid-edge:#215a2c;--kid-line:#cfe0c8;}
  html[data-theme="dark"]{--kid-ink:#f1f2f3;--kid-line:#555b61;}
  [hidden]{display:none !important;}
  body{display:block;min-height:100vh;padding:24px 16px 48px;font-size:18px;
    background:
      radial-gradient(circle at 8% 10%,rgba(242,161,58,.22),transparent 26%),
      radial-gradient(circle at 94% 18%,rgba(79,163,184,.22),transparent 28%),
      radial-gradient(circle at 85% 95%,rgba(139,107,209,.18),transparent 30%),
      radial-gradient(circle at 5% 90%,rgba(111,191,90,.26),transparent 32%),
      var(--bg);}
  button{font-family:Fredoka,Nunito,sans-serif;}
  .join-card{width:min(100%,620px);margin:0 auto;padding:clamp(20px,5vw,40px);border:3px solid var(--kid-line);border-radius:32px;background:var(--card);box-shadow:0 10px 0 rgba(47,122,61,.12),0 24px 60px rgba(30,60,40,.12);text-align:center;}
  .top-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
  .join-brand{display:flex;align-items:center;gap:10px;color:var(--green-dark);font:700 22px Fredoka,sans-serif;}
  .join-brand-mark{display:grid;width:46px;height:46px;place-items:center;border-radius:16px;background:var(--green-light);}
  .join-brand-mark svg{width:28px;height:28px;}
  .listen{display:flex;align-items:center;gap:8px;min-height:48px;padding:8px 16px;border:2px solid var(--teal);border-radius:99px;background:var(--teal-light);color:var(--ink);font-size:16px;font-weight:600;cursor:pointer;}
  /* progress path */
  .steps{display:flex;justify-content:center;margin:24px 0 20px;padding:0;list-style:none;}
  .steps li{position:relative;flex:1;max-width:140px;display:flex;flex-direction:column;align-items:center;gap:6px;color:var(--muted);font:600 15px Fredoka,sans-serif;}
  .steps li + li::before{content:"";position:absolute;top:22px;right:calc(50% + 30px);width:calc(100% - 60px);border-top:4px dotted var(--kid-line);}
  .steps .dot{display:grid;width:48px;height:48px;place-items:center;border:3px solid var(--kid-line);border-radius:50%;background:var(--card);font-size:22px;}
  .steps li[aria-current="step"]{color:var(--kid-ink);}
  .steps li[aria-current="step"] .dot{border-color:var(--orange);background:var(--orange-light);color:var(--ink);transform:scale(1.12);}
  .steps li.done .dot{border-color:var(--kid-green);background:var(--kid-green);color:#fff;}

  .big-picture{font-size:64px;line-height:1;margin-bottom:6px;animation:bob 2.6s ease-in-out infinite;}
  @keyframes bob{50%{transform:translateY(-7px) rotate(-3deg);}}
  h1{margin:0 0 6px;color:var(--kid-ink);font:700 clamp(28px,7vw,38px)/1.15 Fredoka,sans-serif;}
  h1:focus{outline:none;}
  .help{margin:0 auto 20px;max-width:420px;color:var(--ink);font-size:19px;font-weight:700;line-height:1.5;}

  /* 6 boxes with one real input on top, so typing and pasting work normally */
  .boxes{position:relative;display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:clamp(5px,1.8vw,10px);max-width:440px;margin:0 auto;}
  .boxes span{display:grid;height:clamp(58px,14vw,74px);place-items:center;border:3px solid var(--kid-line);border-radius:16px;background:var(--bg);color:var(--kid-ink);font:700 clamp(26px,7vw,36px) Fredoka,sans-serif;}
  .boxes span.filled{border-color:var(--kid-green);background:var(--green-light);}
  .boxes input{position:absolute;inset:0;width:100%;height:100%;opacity:0;font-size:16px;cursor:text;}
  .boxes input:focus + .cells{outline:none;}
  .cells{display:contents;}
  .boxes:focus-within span.active{border-color:var(--orange);box-shadow:0 0 0 4px var(--orange-light);}

  .message{min-height:28px;margin:16px 0 0;color:var(--kid-ink);font-size:18px;font-weight:800;line-height:1.45;}
  .message:empty{margin:0;min-height:0;}
  .message.warn{padding:12px 14px;border:2px dashed var(--orange);border-radius:16px;background:var(--orange-light);color:var(--ink);}

  .student-choices{display:grid;grid-template-columns:repeat(auto-fill,minmax(145px,1fr));gap:12px;padding:6px;}
  .student-choice{display:flex;flex-direction:column;align-items:center;gap:8px;padding:16px 10px;border:3px solid var(--kid-line);border-radius:20px;background:var(--card);color:var(--kid-ink);font-size:19px;font-weight:600;overflow-wrap:anywhere;cursor:pointer;box-shadow:0 5px 0 var(--kid-line);}
  .student-choice:hover{border-color:var(--kid-green);transform:translateY(-2px);}
  .student-choice[aria-pressed="true"]{border-color:var(--kid-green);background:var(--green-light);}
  .face{display:grid;width:58px;height:58px;place-items:center;border-radius:50%;font-size:32px;}
  .pin-pad{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;max-width:320px;margin:14px auto 0;}
  .pin-pad button{min-height:48px;border:2px solid var(--kid-line);border-radius:13px;background:var(--card);color:var(--kid-ink);font:700 20px Fredoka,sans-serif;cursor:pointer;box-shadow:0 3px 0 var(--kid-line);}
  .pin-pad button:active{transform:translateY(3px);box-shadow:none;}

  .big-button:active:not(:disabled),.student-choice:active{transform:translateY(4px);box-shadow:none;}

  .big-button{width:100%;min-height:68px;margin-top:22px;border:0;border-radius:22px;background:var(--kid-green);color:#fff;font-size:24px;font-weight:600;cursor:pointer;box-shadow:0 6px 0 var(--kid-edge);}
  .big-button:disabled{background:var(--kid-line);color:var(--kid-ink);box-shadow:none;cursor:not-allowed;}
  .back{min-height:48px;margin-top:18px;padding:8px 20px;border:2px solid var(--kid-line);border-radius:99px;background:transparent;color:var(--kid-ink);font-size:17px;font-weight:600;cursor:pointer;}
  .join-footer{margin-top:26px;color:var(--muted);font-size:14px;font-weight:700;text-align:center;}
  .join-footer a{color:var(--green-dark);font-weight:900;}
  .sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;}
  @media(max-width:420px){body{padding:10px 8px 32px;}.join-card{padding:18px 14px;border-radius:24px;}.student-choices{grid-template-columns:repeat(2,1fr);}.steps li{font-size:13px;}}
</style>
</head>
<body>
  <main class="join-card">
    <div class="top-row">
      <div class="join-brand">
        <span class="join-brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M22 2 2 10.5l7 2.5 2.5 8z"/></svg></span>
        ReadPilot
      </div>
      <button type="button" class="listen" id="listenButton" hidden><span aria-hidden="true">🔊</span> Read to me</button>
    </div>

    <ol class="steps" aria-label="Steps to join your class">
      <li data-dot="1" aria-current="step"><span class="dot">1</span>Code</li>
      <li data-dot="2"><span class="dot">2</span>Name</li>
      <li data-dot="3"><span class="dot">3</span>PIN</li>
    </ol>

    <form id="joinForm" novalidate>
      <!-- Step 1: class code -->
      <section data-step="1">
        <div class="big-picture" aria-hidden="true">📚</div>
        <h1 tabindex="-1">Ready to read?</h1>
        <p class="help" id="classCodeHint">Type your <strong>class code</strong>. Next, choose your name and enter your PIN.</p>
        <label class="sr-only" for="classCode">Class code, 6 letters or numbers</label>
        <div class="boxes">
          <input id="classCode" name="class_code" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="classCodeHint" value="<?= htmlspecialchars($classCode, ENT_QUOTES, 'UTF-8') ?>">
          <div class="cells" id="codeCells" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
        </div>
        <p class="message" id="codeMessage" role="status"></p>
        <button type="button" class="big-button" id="codeButton" disabled>Next ➜</button>
      </section>

      <!-- Step 2: name -->
      <section data-step="2" hidden>
        <h1 tabindex="-1">Who are you?</h1>
        <p class="help">Tap <strong>your name</strong>, then enter your PIN.</p>
        <div class="student-choices" id="studentChoices" role="group" aria-label="Names in your class"></div>
        <p class="message" id="rosterMessage" role="status"></p>
        <button type="button" class="back" data-back="1">⬅ Go back</button>
      </section>

      <section data-step="3" hidden>
        <h1 tabindex="-1" id="selectedStudentTitle">Enter your PIN</h1>
        <p class="help" id="pinHint">Enter the <strong>six-digit PIN</strong> your teacher gave you.</p>
        <label class="sr-only" for="studentPin">Six-digit student PIN</label>
        <div class="boxes">
          <input id="studentPin" name="pin" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" aria-describedby="pinHint" aria-label="Six-digit student PIN">
          <div class="cells" id="pinCells" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
        </div>
        <div class="pin-pad" id="pinPad" aria-label="PIN keypad">
          <button type="button" data-key="1" aria-label="1">1</button>
          <button type="button" data-key="2" aria-label="2">2</button>
          <button type="button" data-key="3" aria-label="3">3</button>
          <button type="button" data-key="4" aria-label="4">4</button>
          <button type="button" data-key="5" aria-label="5">5</button>
          <button type="button" data-key="6" aria-label="6">6</button>
          <button type="button" data-key="7" aria-label="7">7</button>
          <button type="button" data-key="8" aria-label="8">8</button>
          <button type="button" data-key="9" aria-label="9">9</button>
          <button type="button" data-key="clear">Clear</button>
          <button type="button" data-key="0" aria-label="0">0</button>
          <button type="button" data-key="backspace" aria-label="Delete last digit">⌫</button>
        </div>
        <p class="message" id="joinError" role="alert"></p>
        <button type="submit" class="big-button" id="joinButton" disabled>Join and start reading</button>
        <button type="button" class="back" data-back="2">⬅ Go back</button>
      </section>

      <input id="studentId" name="student_id" type="hidden">
    </form>
  </main>
  <div class="join-footer">Are you a teacher? <a href="login.php">Sign in</a></div>
<script>
  const $ = id => document.getElementById(id);
  const joinForm = $('joinForm'), classCodeInput = $('classCode');
  const codeButton = $('codeButton'), codeMessage = $('codeMessage'), joinButton = $('joinButton');
  const joinError = $('joinError'), studentChoices = $('studentChoices'), studentIdInput = $('studentId');
  const pinInput = $('studentPin'), rosterMessage = $('rosterMessage');
  const faces = ['🦊','🐼','🐸','🦁','🐨','🐰','🐯','🐵','🐧','🦉','🐢','🐙'];
  const faceColors = ['--orange-light','--teal-light','--green-light','--purple-light','--red-light','--tan-light'];
  let rosterRequestId = 0;
  let students = [];
  let currentStep = 1;
  let joining = false;

  function say(element, text, isWarning) {
    element.textContent = text;
    element.classList.toggle('warn', Boolean(isWarning));
  }

  function showStep(step, moveFocus = true) {
    currentStep = step;
    document.querySelectorAll('[data-step]').forEach(s => s.hidden = Number(s.dataset.step) !== step);
    document.querySelectorAll('[data-dot]').forEach(li => {
      const n = Number(li.dataset.dot);
      li.classList.toggle('done', n < step);
      li.querySelector('.dot').textContent = n < step ? '✓' : n;
      if (n === step) li.setAttribute('aria-current', 'step');
      else li.removeAttribute('aria-current');
    });
    if (window.speechSynthesis) speechSynthesis.cancel();
    if (moveFocus) document.querySelector('[data-step="' + step + '"] h1').focus();
  }

  function paintBoxes(cellsId, value, hide) {
    $(cellsId).querySelectorAll('span').forEach((cell, i) => {
      cell.textContent = value[i] ? (hide ? '★' : value[i]) : '';
      cell.classList.toggle('filled', Boolean(value[i]));
      cell.classList.toggle('active', i === Math.min(value.length, 5));
    });
  }

  function clearStudentSelection() {
    studentIdInput.value = '';
    pinInput.value = '';
    paintBoxes('pinCells', '', true);
    studentChoices.querySelectorAll('.student-choice').forEach(choice => {
      choice.setAttribute('aria-pressed', 'false');
    });
    say(joinError, '');
    joinButton.disabled = true;
  }

  function updatePinDisplay() {
    pinInput.value = pinInput.value.replace(/\D/g, '').slice(0, 6);
    paintBoxes('pinCells', pinInput.value, true);
    joinButton.disabled = joining || !studentIdInput.value || pinInput.value.length !== 6;
  }

  function selectStudent(student, button) {
    clearStudentSelection();
    studentIdInput.value = student.id;
    $('selectedStudentTitle').textContent = 'Hi, ' + student.name + '!';
    studentChoices.querySelectorAll('.student-choice').forEach(choice => {
      choice.setAttribute('aria-pressed', choice === button ? 'true' : 'false');
    });
    showStep(3);
    pinInput.focus();
  }

  function showStudents() {
    studentChoices.replaceChildren();
    students.forEach((student, i) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'student-choice';
      button.setAttribute('aria-pressed', 'false');
      const face = document.createElement('span');
      face.className = 'face';
      face.setAttribute('aria-hidden', 'true');
      face.textContent = faces[i % faces.length];
      face.style.background = 'var(' + faceColors[i % faceColors.length] + ')';
      const name = document.createElement('span');
      name.textContent = student.name;
      button.append(face, name);
      button.addEventListener('click', () => selectStudent(student, button));
      studentChoices.appendChild(button);
    });
  }

  async function loadRoster() {
    const requestId = ++rosterRequestId;
    const classCode = classCodeInput.value;
    students = [];
    clearStudentSelection();
    studentChoices.replaceChildren();
    codeButton.disabled = true;
    codeButton.textContent = 'Next ➜';
    if (classCode.length !== 6) return;

    say(codeMessage, '🔎 Looking for your class…');
    try {
      const teacherQuery = <?php echo $teacherIdParam > 0 ? ("'&teacher=" . $teacherIdParam . "'") : "''"; ?>;
      const response = await fetch('student-access-api.php?view=roster&class_code=' + encodeURIComponent(classCode) + teacherQuery);
      const result = await response.json().catch(() => null);
      if (requestId !== rosterRequestId) return;
      if (!response.ok || !result || !result.ok) throw new Error((result && result.error) || '');
      if (!result.students.length) {
        say(codeMessage, 'No students with PINs are ready to join yet. Please ask your teacher for help.', true);
        return;
      }
      students = result.students;
      showStudents();
      say(codeMessage, '');
      say(rosterMessage, '');
      showStep(2);
      // Lets the child come back to step 1 and move forward again
      codeButton.disabled = false;
    } catch (error) {
      if (requestId !== rosterRequestId) return;
      // fetch() itself throws a TypeError when there is no connection
      const text = error instanceof TypeError ? '' : error.message;
      say(codeMessage, text || 'Oops! We can’t find your class right now. Check your code or ask your teacher.', true);
      codeButton.textContent = 'Try again 🔁';
      codeButton.disabled = false;
    }
  }

  classCodeInput.addEventListener('input', () => {
    const typed = classCodeInput.value.toUpperCase().replace(/[\s-]/g, '');
    const normalized = typed.replace(/[^A-Z0-9]/g, '').slice(0, 6);
    classCodeInput.value = normalized;
    paintBoxes('codeCells', normalized, false);
    say(codeMessage, '', false);
    loadRoster();
  });

  codeButton.addEventListener('click', () => {
    if (students.length) showStep(2);
    else loadRoster();
  });

  document.querySelectorAll('[data-back]').forEach(button => {
    button.addEventListener('click', () => {
      const targetStep = Number(button.dataset.back);
      if (targetStep === 1) clearStudentSelection();
      else {
        pinInput.value = '';
        updatePinDisplay();
        say(joinError, '');
      }
      showStep(targetStep);
    });
  });

  pinInput.addEventListener('input', () => {
    updatePinDisplay();
    say(joinError, '');
  });
  $('pinPad').addEventListener('click', event => {
    const button = event.target.closest('button[data-key]');
    if (!button || joining) return;
    const key = button.dataset.key;
    if (key === 'clear') pinInput.value = '';
    else if (key === 'backspace') pinInput.value = pinInput.value.slice(0, -1);
    else if (/^\d$/.test(key) && pinInput.value.length < 6) pinInput.value += key;
    updatePinDisplay();
    say(joinError, '');
  });

  joinForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (joining || currentStep !== 3 || !studentIdInput.value || pinInput.value.length !== 6) return;
    const formData = new FormData(joinForm);
    formData.append('csrf_token', <?= json_encode(csrf_token()) ?>);
    <?php if ($teacherIdParam > 0): ?>
    formData.append('teacher_id', <?= json_encode((string) $teacherIdParam) ?>);
    <?php endif; ?>
    joining = true;
    say(joinError, '');
    joinButton.disabled = true;
    joinButton.textContent = 'Opening your books… 📖';
    document.querySelectorAll('[data-back]').forEach(b => b.disabled = true);
    try {
      const response = await fetch('student-access-api.php', {method:'POST', body:formData});
      const result = await response.json().catch(() => null);
      if (!response.ok || !result || !result.ok) throw new Error((result && result.error) || '');
      window.location.href = 'student-home.php';
    } catch (error) {
      joining = false;
      const text = error instanceof TypeError ? '' : error.message;
      say(joinError, text || 'Oops! That did not work. Check your class code, name, or PIN and try again.', true);
      joinButton.textContent = 'Join and start reading';
      updatePinDisplay();
      document.querySelectorAll('[data-back]').forEach(b => b.disabled = false);
    }
  });

  if (window.speechSynthesis) {
    $('listenButton').hidden = false;
    $('listenButton').addEventListener('click', () => {
      const section = document.querySelector('[data-step="' + currentStep + '"]');
      const text = section.querySelector('h1').textContent + ' ' + section.querySelector('.help').textContent;
      const speech = new SpeechSynthesisUtterance(text);
      speech.lang = 'en-US';
      speech.rate = 0.85;
      speechSynthesis.cancel();
      speechSynthesis.speak(speech);
    });
  }

  paintBoxes('codeCells', classCodeInput.value, false);
  if (classCodeInput.value.length === 6) loadRoster();
</script>
</body>
</html>