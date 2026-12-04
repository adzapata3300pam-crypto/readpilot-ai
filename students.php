<?php require_once __DIR__ . '/auth-guard.php'; require_teacher(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ReadPilot — Sections</title>
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<script>
(function () {
  try {
    var savedTheme = localStorage.getItem('readpilot-theme');
    if (savedTheme === 'dark') {
      document.documentElement.setAttribute('data-theme', 'dark');
    }
  } catch (e) {
    /* localStorage unavailable (e.g. private browsing) — default to light */
  }
 
  try {
    var savedSidebar = localStorage.getItem('readpilot-sidebar');
    if (savedSidebar === 'collapsed') {
      document.documentElement.setAttribute('data-sidebar', 'collapsed');
    }
  } catch (e) {
    /* localStorage unavailable — default to expanded */
  }
})();
</script>
<style>
  /* Editable student name in the profile pop-up */
  .name-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
  .name-row h2{margin:0;}
  .name-edit-btn{
    display:inline-flex;align-items:center;gap:5px;border:1px solid var(--border);background:var(--bg);color:var(--green-dark);
    border-radius:20px;padding:4px 11px;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;
  }
  .name-edit-btn .bx{font-size:14px;}
  .name-edit-btn:hover{background:var(--green-light);}
  .name-edit-form{display:flex;align-items:center;gap:6px;flex-wrap:wrap;width:100%;}
  .name-edit-form input{
    flex:1 1 180px;min-width:0;border:1.5px solid var(--green);border-radius:10px;padding:8px 11px;
    font-family:inherit;font-size:15px;font-weight:700;color:var(--ink);background:var(--card);outline:none;
  }
  .name-edit-form button{
    border:none;border-radius:10px;padding:8px 12px;font-family:inherit;font-size:12.5px;font-weight:800;cursor:pointer;
    display:inline-flex;align-items:center;gap:4px;
  }
  .name-edit-form .name-save{background:var(--green);color:#fff;}
  .name-edit-form .name-save:disabled{opacity:.6;cursor:wait;}
  .name-edit-form .name-cancel{background:var(--bg);color:var(--muted);}
  .student-section-move{display:flex;align-items:flex-end;gap:9px;margin:0 0 16px;}
  .student-section-move .form-row{flex:1;margin:0;}
  .student-section-move .btn-secondary{white-space:nowrap;}
  .student-delete-action{margin-top:5px;}
  .section-title-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap;}
  .section-back-btn{display:inline-flex;align-items:center;gap:4px;padding:3px 4px;border:0;border-radius:4px;background:transparent;color:var(--muted);box-shadow:none;font-size:12px;font-weight:700;}
  .section-back-btn:hover{background:transparent;color:var(--green-dark);transform:none;}
  .section-back-btn .bx{font-size:15px;}
  #sectionSelect + .cs-trigger{display:none;}

  /* Keep the decorative sidebar planes from covering the nav links */
  .pixel-plane{pointer-events:none;z-index:0;}
  .sidebar nav, .sidebar .logo-row, .sidebar .teacher-card{position:relative;z-index:1;}

  /* Error toast */
  .toast.error{background:#8f2d2d;}
  .toast.error i{color:#ffd4d4;}
  .import-divider{display:flex;align-items:center;gap:12px;margin:20px 0;color:var(--muted);font-size:12px;font-weight:800;}
  .import-divider:before,.import-divider:after{content:"";height:1px;flex:1;background:var(--border);}
  .spreadsheet-import{padding-top:2px;}
  .spreadsheet-import h3{margin:0 0 5px;color:var(--ink);font:700 15px Poppins,sans-serif;}
  .spreadsheet-import .import-help{margin:0 0 14px;color:var(--muted);font-size:12px;line-height:1.55;}
  .import-template{display:inline-flex;align-items:center;gap:5px;margin:0 0 14px;color:var(--green-dark);font-size:12px;font-weight:800;}
  .import-status{margin-top:12px;color:var(--red);font-size:12px;font-weight:800;line-height:1.5;}
  .spreadsheet-import .btn-primary:disabled{opacity:.65;cursor:wait;}
  .bulk-delete-modal{max-width:620px;}
  .bulk-delete-help{margin:0 0 14px;color:var(--muted);font-size:13px;line-height:1.5;}
  .bulk-delete-list{display:grid;gap:7px;max-height:42vh;overflow-y:auto;margin:8px 0;padding-right:4px;}
  .bulk-delete-row{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--border);border-radius:10px;background:var(--bg);cursor:pointer;}
  .bulk-delete-row input,.bulk-delete-select-all input{width:18px;height:18px;accent-color:var(--green);flex:0 0 auto;}
  .bulk-delete-row span{display:grid;gap:2px;min-width:0;}
  .bulk-delete-row small{color:var(--muted);font-size:11px;}
  .bulk-delete-row.is-protected{opacity:.7;cursor:not-allowed;}
  .bulk-delete-select-all{display:flex;align-items:center;gap:8px;margin:12px 0;font-size:13px;font-weight:800;}
  .bulk-delete-count{color:var(--muted);font-size:12px;font-weight:800;}
  .bulk-delete-status{min-height:18px;margin-top:8px;color:var(--red);font-size:12px;font-weight:800;line-height:1.45;}
</style>
</head>
<body>

  <!-- ================= SIDEBAR ================= -->
  <aside class="sidebar">
    <div class="pixel-plane" style="--y:14%; --dur:13s; --delay:0s;" aria-hidden="true">
      <svg viewBox="0 0 13 9" xmlns="http://www.w3.org/2000/svg">
        <rect x="0" y="0" width="2"  height="1" fill="#cbe98f"/>
        <rect x="0" y="1" width="4"  height="1" fill="#cbe98f"/>
        <rect x="0" y="2" width="6"  height="1" fill="#cbe98f"/>
        <rect x="0" y="3" width="9"  height="1" fill="#cbe98f"/>
        <rect x="0" y="4" width="13" height="1" fill="#b1db65"/>
        <rect x="0" y="5" width="9"  height="1" fill="#7fae55"/>
        <rect x="0" y="6" width="6"  height="1" fill="#7fae55"/>
        <rect x="0" y="7" width="4"  height="1" fill="#7fae55"/>
        <rect x="0" y="8" width="2"  height="1" fill="#7fae55"/>
      </svg>
    </div>
    <div class="pixel-plane" style="--y:74%; --dur:17s; --delay:6s;" aria-hidden="true">
      <svg viewBox="0 0 13 9" xmlns="http://www.w3.org/2000/svg">
        <rect x="0" y="0" width="2"  height="1" fill="#cbe98f"/>
        <rect x="0" y="1" width="4"  height="1" fill="#cbe98f"/>
        <rect x="0" y="2" width="6"  height="1" fill="#cbe98f"/>
        <rect x="0" y="3" width="9"  height="1" fill="#cbe98f"/>
        <rect x="0" y="4" width="13" height="1" fill="#b1db65"/>
        <rect x="0" y="5" width="9"  height="1" fill="#7fae55"/>
        <rect x="0" y="6" width="6"  height="1" fill="#7fae55"/>
        <rect x="0" y="7" width="4"  height="1" fill="#7fae55"/>
        <rect x="0" y="8" width="2"  height="1" fill="#7fae55"/>
      </svg>
    </div>

    <div>
      <div class="logo-row">
        <div class="logo-left">
          <div class="logo-icon">
            <i class='bx bxs-paper-plane'></i>
          </div>
          <div class="logo-text">
            <span class="brand">ReadPilot</span>
            <span class="tagline">Guide. Read. Grow.</span>
          </div>
        </div>
        <button class="hamburger" id="sidebarToggle" aria-label="Toggle navigation">
          <span class="bar"></span>
        </button>
      </div>

            <nav>
        <a class="nav-item" href="index.php"><i class="bx bxs-dashboard"></i><span class="label">Dashboard</span></a>
        <a class="nav-item active" href="students.php"><i class="bx bx-group"></i><span class="label">Sections</span></a>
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
            <div class="teacher-name"><?= htmlspecialchars(current_user()['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="teacher-role">Grade 3 Teacher</div>
          </div>
        </div>
        <a class="teacher-logout-btn" href="logout.php" title="Log out" aria-label="Log out"><i class='bx bx-log-out'></i></a>
      </div>
    </div>
  </aside>

  <!-- ================= MAIN ================= -->
  <main class="main">
    <div class="topbar">
      <div class="title-block">
        <div class="section-title-row">
          <button class="btn-secondary section-back-btn" id="backToSectionsTitleBtn" type="button" aria-label="Back to sections" style="display:none;"><i class='bx bx-arrow-back'></i>Back</button>
          <h1 id="sectionsPageTitle">Sections</h1>
        </div>
        <div class="greet" id="greetLine">Choose a section to manage its students and reading records.</div>
      </div>
      <div class="topbar-actions">
        <div class="search">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="text" id="searchInput" placeholder="Search by name or book...">
        </div>
        <button class="btn-new" id="addStudentBtn" disabled>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
          <span id="addActionLabel">Add Student</span>
        </button>
        <a class="btn-new" href="classroom-admin.php" style="text-decoration:none;display:inline-flex;align-items:center;gap:7px;">
          <i class='bx bx-id-card'></i> Create Student Access
        </a>
      </div>
    </div>

    <div class="controls" id="sectionControls" style="display:none;">
      <div class="tabs" id="filterTabs">
        <div class="tab active" data-filter="all">All</div>
        <div class="tab" data-filter="ontrack">On Track</div>
        <div class="tab" data-filter="support">Needs Support</div>
        <div class="tab" data-filter="new">New</div>
      </div>
      <div id="sectionToolbarActions" style="display:none;align-items:center;gap:14px;">
        <span class="results-count" id="resultsCount"></span>
        <select class="sort-select" id="sectionSelect" aria-label="Filter by section"></select>
        <button class="btn-secondary section-edit-btn" id="editSectionsBtn" type="button" title="Edit section names" aria-label="Edit section names"><i class='bx bx-edit-alt'></i></button>
        <button class="btn-secondary section-edit-btn" id="addSectionBtn" type="button" title="Add a section" aria-label="Add a section"><i class='bx bx-plus'></i></button>
      </div>
    </div>

    <div class="students-grid" id="studentsGrid">
      <div class="empty-state"><i class='bx bx-loader-alt bx-spin'></i><b>Loading your sections…</b></div>
    </div>

    <div class="tip">
      <div class="tip-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M1 12h2M21 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"/></svg>
      </div>
      <div>
        <div class="tip-title">Tip of the day</div>
        <div class="tip-text">Tap any student card to log a session, leave a note, or check their reading history.</div>
      </div>
      <div class="tip-close" id="tipClose">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </div>
    </div>
  </main>

  <!-- ================= EDIT SECTIONS MODAL ================= -->
  <div class="overlay" id="sectionsOverlay">
    <div class="modal">
      <button class="modal-close" id="sectionsCloseBtn" type="button" aria-label="Close section editor">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
      <div class="modal-head">
        <div class="modal-avatar" style="background:var(--teal);"><i class='bx bx-list-ul'></i></div>
        <div>
          <h2>Edit Sections</h2>
          <div class="sub">Rename the three sections for your class</div>
        </div>
      </div>
      <form id="sectionsForm">
        <div class="form-row">
          <label for="sectionName0">Section 1</label>
          <input type="text" id="sectionName0" required>
        </div>
        <div class="form-row">
          <label for="sectionName1">Section 2</label>
          <input type="text" id="sectionName1" required>
        </div>
        <div class="form-row">
          <label for="sectionName2">Section 3</label>
          <input type="text" id="sectionName2" required>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn-secondary" id="sectionsCancelBtn">Cancel</button>
          <button type="submit" class="btn-primary"><i class='bx bx-check'></i>Save Sections</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= STUDENT DETAIL MODAL ================= -->
  <div class="overlay" id="detailOverlay">
    <div class="modal" id="detailModal"></div>
  </div>

  <!-- ================= BULK DELETE STUDENTS MODAL ================= -->
  <div class="overlay" id="bulkDeleteOverlay">
    <div class="modal bulk-delete-modal">
      <button class="modal-close" id="bulkDeleteCloseBtn" type="button" aria-label="Close delete students dialog">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
      <div class="modal-head">
        <div class="modal-avatar" style="background:var(--red);"><i class='bx bx-trash'></i></div>
        <div>
          <h2>Select Students to Delete</h2>
          <div class="sub">Choose one or more students from your roster</div>
        </div>
      </div>
      <p class="bulk-delete-help">Students with reading, quiz, resource, activity, or access records are protected and cannot be permanently deleted.</p>
      <div class="form-row">
        <label for="bulkDeleteSearch">Find students</label>
        <input type="search" id="bulkDeleteSearch" placeholder="Search by student or section">
      </div>
      <label class="bulk-delete-select-all"><input type="checkbox" id="bulkDeleteSelectAll">Select all deletable students shown</label>
      <div class="bulk-delete-list" id="bulkDeleteList"></div>
      <div class="bulk-delete-count" id="bulkDeleteCount">0 selected</div>
      <div class="bulk-delete-status" id="bulkDeleteStatus" role="alert" aria-live="polite"></div>
      <div class="modal-actions">
        <button type="button" class="btn-secondary" id="bulkDeleteCancelBtn">Cancel</button>
        <button type="button" class="btn-primary" id="bulkDeleteSubmitBtn" disabled><i class='bx bx-trash'></i>Delete selected</button>
      </div>
    </div>
  </div>

  <!-- ================= ADD STUDENT MODAL ================= -->
  <div class="overlay" id="addOverlay">
    <div class="modal">
      <button class="modal-close" id="addCloseBtn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
      <div class="modal-head">
        <div class="modal-avatar" style="background:var(--green);">
          <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="7" r="4"/><path d="M17 11a4 4 0 1 0-3.2-6.4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="M15 15c3.5 0 6 2 6 6"/></svg>
        </div>
        <div>
          <h2>Add a Student</h2>
          <div class="sub">They'll show up on your dashboard right away</div>
        </div>
      </div>
      <form id="addForm">
        <div class="form-row">
          <label for="newName">Full name</label>
          <input type="text" id="newName" placeholder="Enter the student's full name" required>
        </div>
        <div class="form-row">
          <label for="newSection">Section</label>
          <select class="sort-select" id="newSection" required></select>
        </div>
        <div class="form-row">
          <label for="newBook">Currently reading (optional)</label>
          <select class="sort-select" id="newBook">
            <option value="">No book assigned</option>
          </select>
        </div>
        <div class="form-row">
          <label>Avatar color</label>
          <div class="swatches" id="colorSwatches"></div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn-secondary" id="addCancelBtn">Cancel</button>
          <button type="submit" class="btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Add Student
          </button>
        </div>
      </form>
      <div class="import-divider"><span>Or add several students</span></div>
      <form id="studentImportForm" class="spreadsheet-import" enctype="multipart/form-data">
        <h3>Import from a spreadsheet</h3>
        <p class="import-help">Upload an Excel workbook (.xlsx) or CSV. ReadPilot reads the first worksheet, recognizes common student-name headings, combines separate first and last name columns, and can try to find names when the heading is missing. It can read side-by-side lists such as Boys/Girls and skip their row numbers and headings. A <b>Section</b> column is optional; blank sections use the default below.</p>
        <a class="import-template" id="downloadStudentTemplate" href="#"><i class='bx bx-download'></i>Download a blank template</a>
        <div class="form-row">
          <label for="importDefaultSection">Default section for blank rows</label>
          <select class="sort-select" id="importDefaultSection" name="default_section_id" required></select>
        </div>
        <div class="form-row">
          <label for="studentSpreadsheet">Excel or CSV file</label>
          <input type="file" id="studentSpreadsheet" name="student_file" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required>
        </div>
        <div class="import-status" id="studentImportStatus" role="alert" aria-live="polite"></div>
        <div class="modal-actions">
          <button type="button" class="btn-secondary" id="importCancelBtn">Cancel</button>
          <button type="submit" class="btn-primary" id="importSubmitBtn"><i class='bx bx-upload'></i>Import Students</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= ADD SECTION MODAL ================= -->
  <div class="overlay" id="sectionAddOverlay">
    <div class="modal section-add-modal">
      <button class="modal-close" id="sectionAddCloseBtn" type="button" aria-label="Close add section dialog">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
      <div class="modal-head">
        <div class="modal-avatar" style="background:var(--teal);"><i class='bx bx-layer-plus'></i></div>
        <div>
          <h2>Add a Section</h2>
          <div class="sub">Create a new class group for your students</div>
        </div>
      </div>
      <form id="sectionAddForm">
        <div class="form-row">
          <label for="newSectionName">Section name</label>
          <input type="text" id="newSectionName" maxlength="80" placeholder="e.g. Section D" autocomplete="off" required>
          <div class="field-hint"><span>Choose a name your students will recognize.</span><span id="sectionNameCount">0/80</span></div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn-secondary" id="sectionAddCancelBtn">Cancel</button>
          <button type="submit" class="btn-primary" id="sectionAddSubmitBtn"><i class='bx bx-plus'></i>Add Section</button>
        </div>
      </form>
    </div>
  </div>

  <div class="toast" id="toast"><i class='bx bx-check-circle'></i><span id="toastMsg"></span></div>

  <script>
    // ============================================================
    // Data
    // ============================================================
    const COLORS = [
      {name:'green', hex:'#6fbf5a'},
      {name:'purple', hex:'#8b6bd1'},
      {name:'orange', hex:'#f2a13a'},
      {name:'red', hex:'#ea5d5d'},
      {name:'teal', hex:'#4fa3b8'},
      {name:'tan', hex:'#c9924d'},
    ];

    // Every "currently reading" book below is pulled straight from the
    // Resources library (resources.php's LIBRARY array) so a student's
    // book is always something that's actually assignable/clickable
    // there — no titles invented just for this page.
    const LIBRARY_TITLES = [
      "The Lion and the Mouse",
      "Journey to the Stars",
      "The Three Little Pigs",
      "A Rainy Day Surprise",
      "How Butterflies Are Born",
      "The Kind Knight",
      "Our Solar System",
      "The Grumpy Garden Gnome"
    ];

    let sectionNames = [];
    let sectionIds = {};
    let students = [];
    let libraryResources = [];
    let activeFilter = 'all';
    let searchTerm = '';
    let sectionFilter = 'all';
    let selectedColor = COLORS[0].hex;
    let bulkDeleteSearchTerm = '';
    let bulkDeleteSelectedIds = new Set();

    // ============================================================
    // Helpers
    // ============================================================
    function initials(name){
      return name.split(' ').filter(Boolean).map(p=>p[0]).slice(0,2).join('').toUpperCase();
    }
    function escapeHtml(value){
      return String(value).replace(/[&<>"']/g, character=>({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[character]));
    }
    function statusLabel(s){
      if(s.status==='support') return 'Needs Support';
      if(s.status==='new') return 'New';
      if(s.status==='inactive') return 'Deactivated';
      return 'On Track';
    }
    function ringColor(accuracy){
      if(accuracy>=90) return 'var(--green-dark)';
      if(accuracy>=80) return 'var(--orange)';
      return 'var(--red)';
    }
    function showToast(msg, isError){
      const t = document.getElementById('toast');
      document.getElementById('toastMsg').textContent = msg;
      t.classList.toggle('error', !!isError);
      const icon = t.querySelector('i');
      if(icon) icon.className = isError ? 'bx bx-error-circle' : 'bx bx-check-circle';
      t.classList.add('show');
      clearTimeout(window.__toastTimer);
      window.__toastTimer = setTimeout(()=>t.classList.remove('show'), isError ? 5000 : 2800);
    }
    function showError(error){
      showToast(error && error.message ? error.message : 'Something went wrong', true);
    }

    function saveStudents(){
      // Roster mutations are persisted through student-api.php.
    }

    // Reads a response as text first so a PHP warning/fatal (HTML) produces a
    // readable error instead of "Unexpected token '<' ... is not valid JSON".
    async function parseJson(response){
      const text = await response.text();
      try {
        return JSON.parse(text);
      } catch (e) {
        console.error('student-api.php returned non-JSON (HTTP ' + response.status + '):', text);
        throw new Error('The server sent an unexpected response (HTTP ' + response.status + '). Check the PHP error log.');
      }
    }

    async function databaseRequest(data){
      const response = await fetch('student-api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams(data)
      });
      const result = await parseJson(response);
      if (!response.ok) throw new Error(result.error || 'Unable to save student data');
      return result;
    }

    function getBulkDeleteVisibleStudents(){
      const query = bulkDeleteSearchTerm.trim().toLowerCase();
      return students.filter(student=>!query
        || String(student.name || '').toLowerCase().includes(query)
        || String(student.section || '').toLowerCase().includes(query));
    }

    function renderBulkDeleteList(){
      const list = document.getElementById('bulkDeleteList');
      const visibleStudents = getBulkDeleteVisibleStudents();
      const deletableStudents = visibleStudents.filter(student=>student.canDelete);
      if(!visibleStudents.length){
        list.innerHTML = '<div class="no-log">No students match your search.</div>';
      }else{
        list.innerHTML = visibleStudents.map(student=>{
          const studentId = Number(student.id);
          const isDeletable = !!student.canDelete;
          return `<label class="bulk-delete-row ${isDeletable?'':'is-protected'}">
            <input type="checkbox" class="bulk-delete-student" data-student-id="${studentId}" ${bulkDeleteSelectedIds.has(studentId)?'checked':''} ${isDeletable?'':'disabled'}>
            <span><b>${escapeHtml(student.name)}</b><small>${escapeHtml(student.section)}${isDeletable?'':' · Records must be preserved'}</small></span>
          </label>`;
        }).join('');
      }

      list.querySelectorAll('.bulk-delete-student').forEach(checkbox=>{
        checkbox.addEventListener('change', ()=>{
          const studentId = Number(checkbox.dataset.studentId);
          if(checkbox.checked) bulkDeleteSelectedIds.add(studentId);
          else bulkDeleteSelectedIds.delete(studentId);
          renderBulkDeleteList();
        });
      });

      const allSelected = deletableStudents.length > 0
        && deletableStudents.every(student=>bulkDeleteSelectedIds.has(Number(student.id)));
      const selectedVisibleCount = deletableStudents.filter(student=>bulkDeleteSelectedIds.has(Number(student.id))).length;
      const selectAll = document.getElementById('bulkDeleteSelectAll');
      selectAll.checked = allSelected;
      selectAll.indeterminate = selectedVisibleCount > 0 && !allSelected;
      selectAll.disabled = deletableStudents.length === 0;
      const selectedCount = bulkDeleteSelectedIds.size;
      document.getElementById('bulkDeleteCount').textContent = `${selectedCount} selected`;
      document.getElementById('bulkDeleteSubmitBtn').disabled = selectedCount === 0;
      document.getElementById('bulkDeleteSubmitBtn').innerHTML = `<i class='bx bx-trash'></i>Delete selected${selectedCount ? ` (${selectedCount})` : ''}`;
    }

    function openBulkDeleteModal(){
      bulkDeleteSearchTerm = '';
      bulkDeleteSelectedIds.clear();
      document.getElementById('bulkDeleteSearch').value = '';
      document.getElementById('bulkDeleteStatus').textContent = '';
      document.getElementById('bulkDeleteOverlay').classList.add('open');
      renderBulkDeleteList();
    }

    function closeBulkDeleteModal(){
      document.getElementById('bulkDeleteOverlay').classList.remove('open');
      bulkDeleteSelectedIds.clear();
    }

    async function loadDatabaseRoster(){
      document.getElementById('addStudentBtn').disabled = true;
      const response = await fetch('student-api.php');
      const result = await parseJson(response);
      if (!response.ok) throw new Error(result.error || 'Unable to load students');
      if (!Array.isArray(result.sections) || !Array.isArray(result.students)) throw new Error('Student data is incomplete');
      sectionIds = {};
      result.sections.forEach(section => { sectionIds[section.name] = section.id; });
      sectionNames = result.sections.map(section => section.name);
      students = result.students;
      libraryResources = Array.isArray(result.resources) ? result.resources : [];
      const currentStudentIds = new Set(students.map(student=>Number(student.id)));
      bulkDeleteSelectedIds = new Set([...bulkDeleteSelectedIds].filter(id=>currentStudentIds.has(id)));
      document.getElementById('addStudentBtn').disabled = sectionNames.length === 0;
      const bulkBtn = document.getElementById('selectStudentsToDeleteBtn');
      if (bulkBtn) bulkBtn.disabled = students.length === 0;
      renderSectionOptions();
      renderAll();
    }

    function reloadRoster(){
      return loadDatabaseRoster().catch(error=>{ showError(error); showLoadError(error.message); });
    }

    function showLoadError(msg){
      document.getElementById('resultsCount').textContent = '';
      document.getElementById('filterTabs').style.display = 'none';
      document.getElementById('sectionSelect').style.display = 'none';
      document.getElementById('studentsGrid').innerHTML = `
        <div class="empty-state">
          <i class='bx bx-error-circle' style="color:var(--red)"></i>
          <b>Couldn't load your sections</b>
          ${escapeHtml(msg)}<br><br>
          <button class="btn-primary" type="button" id="retryLoadBtn" style="margin:0 auto;">Try again</button>
        </div>`;
      document.getElementById('retryLoadBtn').addEventListener('click', ()=>{
        document.getElementById('studentsGrid').innerHTML = `<div class="empty-state"><i class='bx bx-loader-alt bx-spin'></i><b>Loading your sections…</b></div>`;
        reloadRoster();
      });
    }

    function renderSectionOptions(){
      const sectionSelect = document.getElementById('sectionSelect');
      const newSection = document.getElementById('newSection');
      const importDefaultSection = document.getElementById('importDefaultSection');
      sectionSelect.innerHTML = '';
      newSection.innerHTML = '';
      importDefaultSection.innerHTML = '';

      const allOption = document.createElement('option');
      allOption.value = 'all';
      allOption.textContent = 'All Sections';
      sectionSelect.appendChild(allOption);

      const placeholder = document.createElement('option');
      placeholder.value = '';
      placeholder.textContent = 'Choose a section';
      newSection.appendChild(placeholder);

      const importPlaceholder = document.createElement('option');
      importPlaceholder.value = '';
      importPlaceholder.textContent = 'Choose a section';
      importDefaultSection.appendChild(importPlaceholder);

      sectionNames.forEach(name=>{
        const filterOption = document.createElement('option');
        filterOption.value = name;
        filterOption.textContent = name;
        sectionSelect.appendChild(filterOption);

        const newStudentOption = document.createElement('option');
        newStudentOption.value = sectionIds[name] || '';
        newStudentOption.textContent = name;
        newSection.appendChild(newStudentOption);

        const importOption = document.createElement('option');
        importOption.value = sectionIds[name] || '';
        importOption.textContent = name;
        importDefaultSection.appendChild(importOption);
      });
      const preferredSectionId = sectionFilter !== 'all' ? sectionIds[sectionFilter] : '';
      newSection.value = preferredSectionId || '';
      importDefaultSection.value = preferredSectionId || '';
      sectionSelect.value = sectionFilter;
      sectionSelect.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function openSectionsModal(){
      sectionNames.forEach((name,index)=>{
        const input = document.getElementById('sectionName'+index);
        if(input) input.value = name;
      });
      document.getElementById('sectionsOverlay').classList.add('open');
    }
    function closeSectionsModal(){
      document.getElementById('sectionsOverlay').classList.remove('open');
    }

    // ============================================================
    // Grid rendering
    // ============================================================
    function setStatusFilter(filter){
      activeFilter = filter;
      document.querySelectorAll('#filterTabs .tab').forEach(tab=>tab.classList.toggle('active', tab.dataset.filter === filter));
    }

    function getFilteredSorted(){
      let list = students.filter(s=>{
        if(activeFilter!=='all' && s.status!==activeFilter) return false;
        if(sectionFilter!=='all' && s.section!==sectionFilter) return false;
        if(searchTerm){
          const q = searchTerm.toLowerCase();
          if(!s.name.toLowerCase().includes(q) && !(s.book || '').toLowerCase().includes(q)) return false;
        }
        return true;
      });
      list.sort((a,b)=>a.name.localeCompare(b.name));
      return list;
    }

    function renderGrid(){
      const grid = document.getElementById('studentsGrid');
      const viewingSection = sectionNames.includes(sectionFilter);
      const viewingSectionsOverview = sectionFilter === 'all' && !searchTerm;
      const viewingAllSections = sectionFilter === 'all';
      document.getElementById('sectionControls').style.display = viewingSectionsOverview ? 'none' : 'flex';
      document.getElementById('sectionToolbarActions').style.display = viewingAllSections ? 'none' : 'flex';
      const bulkBtn = document.getElementById('selectStudentsToDeleteBtn');
      if (bulkBtn) bulkBtn.style.display = 'none';
      document.getElementById('resultsCount').style.display = viewingSection ? 'none' : '';
      document.getElementById('addActionLabel').textContent = viewingAllSections ? 'Add Section' : 'Add Student';
      document.getElementById('addStudentBtn').disabled = !viewingAllSections && sectionNames.length === 0;
      document.getElementById('sectionsPageTitle').textContent =
        viewingSection ? sectionFilter : 'Sections';
      const sectionStudentCount = viewingSection
        ? students.filter(student=>student.section === sectionFilter).length
        : 0;
      document.getElementById('greetLine').textContent = viewingSection
        ? `${sectionStudentCount} ${sectionStudentCount === 1 ? 'student' : 'students'}`
        : 'Choose a section to manage its students and reading records.';
      document.getElementById('backToSectionsTitleBtn').style.display = viewingSection ? 'inline-flex' : 'none';
      document.querySelector('#filterTabs .tab[data-filter="all"]').style.display = viewingSection ? 'none' : '';
      if(viewingSectionsOverview){
        document.getElementById('filterTabs').style.display = 'none';
        document.getElementById('sectionSelect').style.display = 'none';
        document.getElementById('sectionSelect').dataset.sectionOverview = 'true';

        if(sectionNames.length === 0){
          grid.innerHTML = `
            <div class="empty-state">
              <i class='bx bx-layer-plus'></i>
              <b>No sections yet</b>
              Click Add Section above to create your first section.
            </div>`;
          document.getElementById('resultsCount').textContent = '0 sections';
          return;
        }

        grid.innerHTML = sectionNames.map(name=>{
          const members = students.filter(student=>student.section === name);
          const active = members.filter(student=>student.status !== 'inactive').length;
          const support = members.filter(student=>student.status === 'support').length;
          const activePercent = members.length ? Math.round((active / members.length) * 100) : 0;
          return `<div class="section-card" data-section="${escapeHtml(name)}">
            <div class="section-card-icon"><i class='bx bx-group'></i></div>
            <h2>${escapeHtml(name)}</h2>
            <p class="section-card-count">${members.length} ${members.length === 1 ? 'student' : 'students'}</p>
            <div class="section-card-stats"><div class="section-card-stat"><strong>${active}</strong><span>Active</span></div><div class="section-card-stat"><strong>${support}</strong><span>Support</span></div></div>
            <div class="section-card-progress"><span style="width:${activePercent}%"></span></div>
            <div class="section-card-foot"><span>${support ? support + ' need support' : 'All on track'}</span><span>Open section <i class='bx bx-right-arrow-alt'></i></span></div>
          </div>`;
        }).join('');
        document.getElementById('resultsCount').textContent = sectionNames.length + (sectionNames.length === 1 ? ' section' : ' sections');
        grid.querySelectorAll('.section-card').forEach(card=>card.addEventListener('click', ()=>{
          sectionFilter = card.dataset.section;
          setStatusFilter('all');
          document.getElementById('sectionSelect').value = sectionFilter;
          history.pushState({section: sectionFilter}, '', '#section=' + encodeURIComponent(sectionFilter));
          renderGrid();
        }));
        return;
      }
      document.getElementById('filterTabs').style.display = 'flex';
      document.getElementById('sectionSelect').style.display = 'none';
      delete document.getElementById('sectionSelect').dataset.sectionOverview;
      const list = getFilteredSorted();
      document.getElementById('resultsCount').textContent = list.length + (list.length===1 ? ' student' : ' students');

      if(list.length===0){
        grid.innerHTML = `
          <div class="empty-state">
            <i class='bx bx-search-alt bx'></i>
            <b>No students match</b>
            Try a different search term or filter.
          </div>`;
        return;
      }

      grid.innerHTML = list.map(s=>`
        <div class="student-card" data-id="${s.id}">
          <div class="sc-top">
            <div class="sc-id">
              <div class="sc-avatar" style="background:${s.color}">${initials(s.name)}</div>
              <div>
                <div class="sc-name">${escapeHtml(s.name)}</div>
                <div class="sc-grade">${escapeHtml(s.section)}</div>
              </div>
            </div>
            <div class="sc-status ${s.status}">${statusLabel(s)}</div>
          </div>
          <div class="sc-book">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2Z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7Z"/></svg>
            <span class="b">${s.book ? escapeHtml(s.book) : 'No book assigned'}</span>
          </div>
          <div class="sc-stats">
            <div class="sc-stat">
              <div class="v">${s.sessions>0 ? s.wpm : '—'}</div>
              <div class="l">WPM</div>
            </div>
            <div class="sc-stat">
              <div class="v">${s.booksCompleted}</div>
              <div class="l">Books</div>
            </div>
            <div class="sc-stat">
              <div class="v">${s.sessions}</div>
              <div class="l">Sessions</div>
            </div>
            <div class="acc-ring" style="--pct:${s.sessions>0?s.accuracy:0}; --ring-color:${ringColor(s.accuracy)};">
              <div class="acc-ring-inner">${s.sessions>0 ? s.accuracy+'%' : '—'}</div>
            </div>
          </div>
          <div class="sc-foot">
            <div class="sc-last">${s.sessions>0 ? escapeHtml(s.lastActive || '') : 'No sessions yet'}</div>
            <div class="sc-view">
              View Profile
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
            </div>
          </div>
        </div>
      `).join('');

      grid.querySelectorAll('.student-card').forEach(card=>{
        card.addEventListener('click', ()=>openDetail(Number(card.dataset.id)));
      });
    }

    function renderAll(){
      renderGrid();
    }

    // ============================================================
    // Detail modal
    // ============================================================
    function renderDetail(s){
      const modal = document.getElementById('detailModal');
      modal.innerHTML = `
        <button class="modal-close" id="detailCloseBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
        <div class="modal-head">
          <div class="modal-avatar" style="background:${s.color}">${initials(s.name)}</div>
          <div>
            <div class="name-row" id="nameRow">
              <h2 id="detailName">${escapeHtml(s.name)}</h2>
              <button type="button" class="name-edit-btn" id="editNameBtn" aria-label="Edit student name"><i class='bx bx-edit-alt'></i> Edit name</button>
            </div>
            <div class="sub">${escapeHtml(s.section)} • <span class="sc-status ${s.status}" style="padding:3px 8px;">${statusLabel(s)}</span></div>
          </div>
        </div>

        <div class="modal-stats">
          <div class="m-stat"><div class="v">${s.sessions>0 ? s.wpm : '—'}</div><div class="l">Avg WPM</div></div>
          <div class="m-stat"><div class="v">${s.sessions>0 ? s.accuracy+'%' : '—'}</div><div class="l">Accuracy</div></div>
          <div class="m-stat"><div class="v">${s.sessions}</div><div class="l">Sessions</div></div>
          <div class="m-stat"><div class="v">${s.booksCompleted}</div><div class="l">Books Read</div></div>
        </div>

        <div class="student-section-move">
          <div class="form-row">
            <label for="detailStudentSection">Section</label>
            <select class="sort-select" id="detailStudentSection">
              ${sectionNames.map(name=>`<option value="${sectionIds[name]}" ${name===s.section?'selected':''}>${escapeHtml(name)}</option>`).join('')}
            </select>
          </div>
          <button type="button" class="btn-secondary" id="moveStudentBtn">Move</button>
        </div>

        <div class="sc-book" style="margin-bottom:8px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2Z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7Z"/></svg>
          <span class="b">Currently reading:</span>
          <select class="sort-select" id="detailBookSelect" style="flex:1;min-width:160px;">
            ${buildBookOptionsHtml(s.book || '')}
          </select>
          <button type="button" class="btn-secondary" id="saveBookBtn">Set</button>
        </div>

        <div class="modal-section-title">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/></svg>
          Recent Sessions
        </div>
        <div id="logList">
          ${!s.log || s.log.length===0
            ? `<div class="no-log">No completed reading sessions yet. Sessions appear here after the learner finishes a reading.</div>`
            : s.log.slice(0,5).map(l=>`
              <div class="log-row">
                <div>
                  <div class="log-book">${escapeHtml(l.book)}</div>
                  <div class="log-date">${escapeHtml(l.date)}</div>
                </div>
                <div class="log-wpm">${l.wpm} WPM • ${l.accuracy}%</div>
              </div>`).join('')
          }
        </div>

        <div class="modal-section-title">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
          Teacher Notes
        </div>
        <textarea class="notes" id="notesArea" placeholder="Add a private note about this student...">${escapeHtml(s.notes || '')}</textarea>

        <div class="modal-actions">
          <button class="btn-secondary" id="saveNoteBtn">Save Note</button>
        </div>
        <button class="btn-danger-text" id="removeBtn">Deactivate Student</button>
      `;

      document.getElementById('detailCloseBtn').addEventListener('click', closeDetail);
      document.getElementById('saveBookBtn').addEventListener('click', async event=>{
        const btn = event.currentTarget;
        const chosenBook = document.getElementById('detailBookSelect').value;
        btn.disabled = true;
        try {
          await databaseRequest({action:'update_student_book', id:s.id, book:chosenBook});
          s.book = chosenBook;
          showToast(chosenBook ? `Currently reading set to "${chosenBook}"` : 'Currently reading cleared');
        } catch (error) {
          showError(error);
        } finally {
          btn.disabled = false;
        }
      });
      document.getElementById('saveNoteBtn').addEventListener('click', ()=>{
        s.notes = document.getElementById('notesArea').value;
        databaseRequest({action:'save_note', id:s.id, notes:s.notes})
          .then(()=>showToast(`Note saved for ${s.name}`)).catch(showError);
      });
      document.getElementById('removeBtn').addEventListener('click', ()=>deactivateStudent(s.id));
      document.getElementById('moveStudentBtn').addEventListener('click', async event=>{
        const button = event.currentTarget;
        const sectionSelect = document.getElementById('detailStudentSection');
        const sectionId = Number(sectionSelect.value);
        const sectionName = sectionSelect.options[sectionSelect.selectedIndex].textContent;
        if(!Number.isInteger(sectionId) || sectionId < 1){
          showToast('Choose an available section', true);
          return;
        }
        if(sectionId === Number(sectionIds[s.section])){
          showToast(`${s.name} is already in ${s.section}`);
          return;
        }
        button.disabled = true;
        try{
          await databaseRequest({action:'save_student', id:s.id, name:s.name, section_id:sectionId, color:s.color, book:s.book || ''});
          await loadDatabaseRoster();
          closeDetail();
          showToast(`${s.name} was moved to ${sectionName}`);
        }catch(error){
          button.disabled = false;
          showError(error);
        }
      });
      document.getElementById('editNameBtn').addEventListener('click', ()=>startNameEdit(s));
    }

    // ------------------------------------------------------------
    // Edit a student's name (saved through student-api.php,
    // action "update_student")
    // ------------------------------------------------------------
    function startNameEdit(s){
      const row = document.getElementById('nameRow');
      row.innerHTML = `
        <form class="name-edit-form" id="nameEditForm">
          <input type="text" id="nameEditInput" maxlength="120" value="${escapeHtml(s.name)}" aria-label="Student full name" required>
          <button type="submit" class="name-save" id="nameSaveBtn"><i class='bx bx-check'></i> Save</button>
          <button type="button" class="name-cancel" id="nameCancelBtn">Cancel</button>
        </form>`;
      const input = document.getElementById('nameEditInput');
      input.focus();
      input.select();

      const cancel = ()=>{
        const notes = document.getElementById('notesArea');
        if(notes) s.notes = notes.value;   // keep any unsaved note text
        renderDetail(s);
      };
      document.getElementById('nameCancelBtn').addEventListener('click', cancel);
      input.addEventListener('keydown', e=>{
        if(e.key==='Escape'){ e.stopPropagation(); cancel(); }   // don't close the whole pop-up
      });

      document.getElementById('nameEditForm').addEventListener('submit', e=>{
        e.preventDefault();
        const newName = input.value.replace(/\s+/g,' ').trim();
        if(!newName){ showToast('Please enter a name', true); return; }
        if(newName === s.name){ cancel(); return; }
        // The server rejects duplicate names across the teacher's whole roster, so check the same way here.
        const clash = students.some(x=>x.id!==s.id && x.name.toLowerCase()===newName.toLowerCase());
        if(clash){ showToast(`A student named ${newName} already exists`, true); return; }

        const saveBtn = document.getElementById('nameSaveBtn');
        saveBtn.disabled = true;
        databaseRequest({action:'update_student', id:s.id, name:newName})
          .then(result=>{
            const notes = document.getElementById('notesArea');
            if(notes) s.notes = notes.value;
            s.name = result && result.name ? result.name : newName;   // use the name exactly as the server saved it
            renderDetail(s);
            renderAll();
            showToast('Name updated to ' + s.name);
          })
          .catch(error=>{ saveBtn.disabled = false; showError(error); });
      });
    }

    function openDetail(id){
      const s = students.find(x=>x.id===id);
      if(!s) return;
      renderDetail(s);
      document.getElementById('detailOverlay').classList.add('open');
    }
    function closeDetail(){
      document.getElementById('detailOverlay').classList.remove('open');
    }
    document.getElementById('detailOverlay').addEventListener('click', e=>{
      if(e.target.id==='detailOverlay') closeDetail();
    });

    function deactivateStudent(id){
      const s = students.find(x=>x.id===id);
      if(!s) return;
      const reason = prompt(`Why are you deactivating ${s.name}? This record and all history will be preserved.`);
      if (reason === null || !reason.trim()) {
        showToast('A reason is required', true);
        return;
      }
      databaseRequest({action:'deactivate_student', id:id, reason:reason.trim()})
        .then(()=>loadDatabaseRoster())
        .then(()=>{ closeDetail(); showToast(`${s.name} was deactivated and preserved`); })
        .catch(showError);
    }

    function deleteStudent(id){
      const student = students.find(item=>item.id===id);
      if(!student) return;
      if(!window.confirm(`Permanently delete ${student.name}? This is only allowed if the student has no reading, quiz, resource, or access records. Use Deactivate Student to preserve records.`)) return;
      databaseRequest({action:'delete_student', id:id})
        .then(()=>loadDatabaseRoster())
        .then(()=>{ closeDetail(); showToast(`${student.name} was deleted`); })
        .catch(showError);
    }

    async function deleteSelectedStudents(){
      const studentIds = Array.from(bulkDeleteSelectedIds);
      if(!studentIds.length) return;
      if(!window.confirm(`Permanently delete ${studentIds.length} selected ${studentIds.length===1?'student':'students'}? Students with records are protected.`)) return;

      const submitButton = document.getElementById('bulkDeleteSubmitBtn');
      const status = document.getElementById('bulkDeleteStatus');
      submitButton.disabled = true;
      status.textContent = '';
      try{
        const result = await databaseRequest({
          action:'delete_students',
          student_ids:JSON.stringify(studentIds)
        });
        await loadDatabaseRoster();
        closeBulkDeleteModal();
        showToast(`${result.deleted} ${result.deleted===1?'student was':'students were'} deleted`);
      }catch(error){
        status.textContent = error.message || 'Unable to delete the selected students.';
      }finally{
        if(document.getElementById('bulkDeleteOverlay').classList.contains('open')){
          renderBulkDeleteList();
        }
      }
    }

    // ============================================================
    // Add student modal
    // ============================================================
    function renderSwatches(){
      const wrap = document.getElementById('colorSwatches');
      wrap.innerHTML = COLORS.map(c=>`
        <div class="swatch ${c.hex===selectedColor?'selected':''}" style="background:${c.hex}" data-hex="${c.hex}"></div>
      `).join('');
      wrap.querySelectorAll('.swatch').forEach(sw=>{
        sw.addEventListener('click', ()=>{
          selectedColor = sw.dataset.hex;
          renderSwatches();
        });
      });
    }

    // Populates the "Currently reading" dropdown in the Add Student modal
    // from the same LIBRARY_TITLES list used to validate every student's
    // book above, so a newly added student can only be set to read
    // something that actually exists in the Resources library.
    function getBookOptionsList(){
      if (libraryResources.length){
        return libraryResources.slice().sort((a, b) => {
          const la = parseInt(String(a.lexile || '450'), 10) || 450;
          const lb = parseInt(String(b.lexile || '450'), 10) || 450;
          const aBeg = la >= 350 && la <= 475 ? 0 : 1;
          const bBeg = lb >= 350 && lb <= 475 ? 0 : 1;
          return aBeg - bBeg || la - lb || String(a.title).localeCompare(String(b.title));
        });
      }
      return LIBRARY_TITLES.map(t => ({ title: t, level: 'Grade 3', lexile: '' }));
    }

    function buildBookOptionsHtml(selectedTitle){
      const items = getBookOptionsList();
      const opts = ['<option value="">Not set</option>'];
      items.forEach(item => {
        const lex = parseInt(String(item.lexile || ''), 10);
        const tag = !isNaN(lex) && lex <= 350
          ? 'Foundational'
          : (!isNaN(lex) && lex <= 475 ? 'Beginner Pre-Reading' : (item.level || ''));
        const label = tag ? `${item.title} (${tag}${item.lexile ? ' · ' + item.lexile : ''})` : item.title;
        const sel = item.title === selectedTitle ? ' selected' : '';
        opts.push(`<option value="${escapeHtml(item.title)}"${sel}>${escapeHtml(label)}</option>`);
      });
      return opts.join('');
    }

    function buildNewBookSelect(){
      const sel = document.getElementById('newBook');
      const items = getBookOptionsList();
      const beginnerDefault = items.find(item => {
        const lex = parseInt(String(item.lexile || ''), 10);
        return !isNaN(lex) && lex >= 350 && lex <= 475;
      }) || items[0];
      sel.innerHTML = buildBookOptionsHtml(beginnerDefault ? beginnerDefault.title : '');
    }

    function openAddModal(){
      document.getElementById('addForm').reset();
      document.getElementById('studentImportForm').reset();
      document.getElementById('studentImportStatus').textContent = '';
      selectedColor = COLORS[0].hex;
      renderSwatches();
      buildNewBookSelect();
      document.getElementById('addOverlay').classList.add('open');
    }
    function closeAddModal(){
      document.getElementById('addOverlay').classList.remove('open');
    }
    document.getElementById('addStudentBtn').addEventListener('click', ()=>{
      if(sectionFilter === 'all') openAddSectionModal();
      else openAddModal();
    });
    document.getElementById('addCloseBtn').addEventListener('click', closeAddModal);
    document.getElementById('addCancelBtn').addEventListener('click', closeAddModal);
    document.getElementById('importCancelBtn').addEventListener('click', closeAddModal);
    const bulkBtnEl = document.getElementById('selectStudentsToDeleteBtn');
    if (bulkBtnEl) bulkBtnEl.addEventListener('click', openBulkDeleteModal);
    document.getElementById('bulkDeleteCloseBtn').addEventListener('click', closeBulkDeleteModal);
    document.getElementById('bulkDeleteCancelBtn').addEventListener('click', closeBulkDeleteModal);
    document.getElementById('bulkDeleteOverlay').addEventListener('click', event=>{
      if(event.target.id === 'bulkDeleteOverlay') closeBulkDeleteModal();
    });
    document.getElementById('bulkDeleteSearch').addEventListener('input', event=>{
      bulkDeleteSearchTerm = event.target.value;
      renderBulkDeleteList();
    });
    document.getElementById('bulkDeleteSelectAll').addEventListener('change', event=>{
      const visibleDeletableStudents = getBulkDeleteVisibleStudents().filter(student=>student.canDelete);
      visibleDeletableStudents.forEach(student=>{
        const studentId = Number(student.id);
        if(event.target.checked) bulkDeleteSelectedIds.add(studentId);
        else bulkDeleteSelectedIds.delete(studentId);
      });
      renderBulkDeleteList();
    });
    document.getElementById('bulkDeleteSubmitBtn').addEventListener('click', deleteSelectedStudents);
    document.getElementById('addOverlay').addEventListener('click', e=>{
      if(e.target.id==='addOverlay') closeAddModal();
    });

    document.getElementById('addForm').addEventListener('submit', e=>{
      e.preventDefault();
      const name = document.getElementById('newName').value.trim();
      if(!name) return;
      const sectionId = Number(document.getElementById('newSection').value);
      if(!Number.isInteger(sectionId) || sectionId < 1){
        showToast('Choose an available section', true);
        return;
      }
      const book = document.getElementById('newBook').value;

      databaseRequest({action:'save_student', name:name, section_id:sectionId, color:selectedColor, book:book})
        .then(()=>loadDatabaseRoster())
        .then(()=>{ closeAddModal(); showToast(`${name} was added to your class`); })
        .catch(showError);
    });

    document.getElementById('downloadStudentTemplate').addEventListener('click', event=>{
      event.preventDefault();
      const template = new Blob(['\uFEFFStudent Name,Section\r\n'], {type:'text/csv;charset=utf-8'});
      const url = URL.createObjectURL(template);
      const download = document.createElement('a');
      download.href = url;
      download.download = 'readpilot-student-import-template.csv';
      document.body.appendChild(download);
      download.click();
      download.remove();
      setTimeout(()=>URL.revokeObjectURL(url), 1000);
    });

    document.getElementById('studentImportForm').addEventListener('submit', async event=>{
      event.preventDefault();
      const form = event.currentTarget;
      const submitButton = document.getElementById('importSubmitBtn');
      const status = document.getElementById('studentImportStatus');
      const fileInput = document.getElementById('studentSpreadsheet');
      if (!fileInput.files.length) {
        status.textContent = 'Choose an Excel or CSV file first.';
        return;
      }

      const defaultSectionId = document.getElementById('importDefaultSection').value;
      if (!defaultSectionId) {
        status.textContent = 'Choose the section for these students before importing.';
        return;
      }

      status.textContent = '';
      submitButton.disabled = true;
      submitButton.textContent = 'Importing students…';
      try {
        const data = new FormData(form);
        data.append('action', 'import_students');
        const response = await fetch('student-api.php', {method:'POST', body:data});
        const result = await parseJson(response);
        if (!response.ok) throw new Error(result.error || 'Unable to import students');
        await loadDatabaseRoster();
        closeAddModal();
        showToast(result.imported + (result.imported === 1 ? ' student added successfully' : ' students added successfully'));
      } catch (error) {
        status.textContent = error.message || 'Unable to import students. Please try again.';
      } finally {
        submitButton.disabled = false;
        submitButton.innerHTML = "<i class='bx bx-upload'></i>Import Students";
      }
    });

    // ============================================================
    // Controls: search, filter tabs, sort
    // ============================================================
    document.getElementById('searchInput').addEventListener('input', e=>{
      searchTerm = e.target.value;
      renderGrid();
    });

    document.getElementById('filterTabs').addEventListener('click', e=>{
      const tab = e.target.closest('.tab');
      if(!tab) return;
      setStatusFilter(tab.dataset.filter);
      renderGrid();
    });

    document.getElementById('sectionSelect').addEventListener('change', e=>{
      sectionFilter = e.target.value;
      setStatusFilter('all');
      renderGrid();
    });
    document.getElementById('backToSectionsTitleBtn').addEventListener('click', ()=>{
      sectionFilter = 'all';
      setStatusFilter('all');
      document.getElementById('sectionSelect').value = 'all';
      history.pushState({section: null}, '', window.location.pathname);
      renderGrid();
    });

    window.addEventListener('popstate', event=>{
      sectionFilter = event.state && event.state.section ? event.state.section : 'all';
      setStatusFilter('all');
      document.getElementById('sectionSelect').value = sectionFilter;
      renderGrid();
    });
    document.getElementById('editSectionsBtn').addEventListener('click', openSectionsModal);
    function openAddSectionModal(){
      document.getElementById('sectionAddForm').reset();
      document.getElementById('sectionNameCount').textContent = '0/80';
      document.getElementById('sectionAddSubmitBtn').disabled = false;
      document.getElementById('sectionAddOverlay').classList.add('open');
      document.getElementById('newSectionName').focus();
    }
    function closeAddSectionModal(){
      document.getElementById('sectionAddOverlay').classList.remove('open');
    }
    document.getElementById('addSectionBtn').addEventListener('click', openAddSectionModal);
    document.getElementById('sectionAddCloseBtn').addEventListener('click', closeAddSectionModal);
    document.getElementById('sectionAddCancelBtn').addEventListener('click', closeAddSectionModal);
    document.getElementById('sectionAddOverlay').addEventListener('click', e=>{
      if(e.target.id==='sectionAddOverlay') closeAddSectionModal();
    });
    document.getElementById('newSectionName').addEventListener('input', e=>{
      document.getElementById('sectionNameCount').textContent = `${e.target.value.length}/80`;
    });
    document.getElementById('sectionAddForm').addEventListener('submit', e=>{
      e.preventDefault();
      const name = document.getElementById('newSectionName').value.trim();
      if(!name) return;
      const submitButton = document.getElementById('sectionAddSubmitBtn');
      submitButton.disabled = true;
      databaseRequest({action:'add_section', name:name})
        .then(()=>loadDatabaseRoster())
        .then(()=>{ closeAddSectionModal(); showToast(`${name} was added`); })
        .catch(showError)
        .finally(()=>{ submitButton.disabled = false; });
    });
    document.getElementById('sectionsCloseBtn').addEventListener('click', closeSectionsModal);
    document.getElementById('sectionsCancelBtn').addEventListener('click', closeSectionsModal);
    document.getElementById('sectionsOverlay').addEventListener('click', e=>{
      if(e.target.id==='sectionsOverlay') closeSectionsModal();
    });
    document.getElementById('sectionsForm').addEventListener('submit', e=>{
      e.preventDefault();
      const updatedNames = [0,1,2].map(index=>document.getElementById('sectionName'+index).value.trim());
      if(updatedNames.some(name=>!name) || new Set(updatedNames.map(name=>name.toLowerCase())).size!==updatedNames.length){
        showToast('Section names must be unique', true);
        return;
      }
      if(sectionNames.length !== 3){
        showToast('Renaming currently supports exactly three sections', true);
        return;
      }

      // Save first, then reload from the server, so the page never shows
      // names that failed to save.
      databaseRequest({action:'update_sections', names:JSON.stringify(updatedNames)})
        .then(()=>{
          if(sectionFilter!=='all'){
            const selectedIndex = sectionNames.indexOf(sectionFilter);
            if(selectedIndex!==-1) sectionFilter = updatedNames[selectedIndex];
          }
          return loadDatabaseRoster();
        })
        .then(()=>{ closeSectionsModal(); showToast('Section names updated'); })
        .catch(showError);
    });

    // ============================================================
    // Sidebar toggle, bell, tip banner
    // ============================================================
    // Uses data-sidebar="collapsed" on <html> (saved to localStorage) instead
    // of a plain class, so the preload script in <head> can restore this
    // state on every page load — that's what keeps the sidebar collapsed
    // as you navigate, instead of resetting to expanded on each new page.
    document.getElementById('sidebarToggle').addEventListener('click', function(){
      var isCollapsed = document.documentElement.getAttribute('data-sidebar') === 'collapsed';
      try {
        if (isCollapsed){
          document.documentElement.removeAttribute('data-sidebar');
          localStorage.setItem('readpilot-sidebar', 'expanded');
        } else {
          document.documentElement.setAttribute('data-sidebar', 'collapsed');
          localStorage.setItem('readpilot-sidebar', 'collapsed');
        }
      } catch (e) {
        /* localStorage unavailable — toggle still works for this page */
      }
    });


    document.getElementById('tipClose').addEventListener('click', function(){
      this.closest('.tip').style.display = 'none';
    });

    // Keyboard: Escape closes modals
    document.addEventListener('keydown', e=>{
      if(e.key==='Escape'){ closeDetail(); closeAddModal(); closeSectionsModal(); closeAddSectionModal(); }
    });

    // ============================================================
    // Init
    // ============================================================
    history.replaceState({section: null}, '', window.location.pathname);
    reloadRoster();
  </script>
  <script src="shared-ui.js"></script>
</body>
</html>