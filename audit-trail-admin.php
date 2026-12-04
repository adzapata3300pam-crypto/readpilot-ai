<?php require_once __DIR__ . '/auth-guard.php'; require_admin(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ReadPilot Admin — Audit Log</title>
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin-style.css">
<script>
(function () {
  try { var t = localStorage.getItem('readpilot-admin-theme'); if (t === 'dark') document.documentElement.setAttribute('data-theme', 'dark'); } catch (e) {}
  try { var s = localStorage.getItem('readpilot-admin-sidebar'); if (s === 'collapsed') document.documentElement.setAttribute('data-sidebar', 'collapsed'); } catch (e) {}
})();
</script>
<style>
.modal-overlay{position:fixed;inset:0;background:rgba(12,15,30,0.5);display:none;align-items:center;justify-content:center;z-index:999;padding:20px;}
.modal-overlay.show{display:flex;}
.modal-box{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);padding:26px 26px 22px;max-width:360px;width:100%;}
.modal-box .m-title{font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;color:var(--ink);margin-bottom:8px;display:flex;align-items:center;gap:9px;}
.modal-box .m-title .bx{font-size:19px;color:var(--green-dark);}
.modal-box .m-desc{font-size:12.5px;color:var(--muted);font-weight:600;line-height:1.5;margin-bottom:20px;}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;}
.btn-solid{background:var(--green);color:#fff;border:none;border-radius:11px;padding:11px 20px;font-size:13.5px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;box-shadow:0 4px 10px rgba(76,99,210,0.3);transition:transform .12s steps(2), box-shadow .12s steps(2);}
.btn-solid:hover{transform:translate(-2px,-2px);box-shadow:3px 3px 0 var(--green-dark), 0 4px 10px rgba(76,99,210,0.3);}
.btn-outline{background:var(--card);border:1.5px solid var(--border);color:var(--ink);border-radius:11px;padding:10px 18px;font-size:13.5px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;transition:transform .12s steps(2), box-shadow .12s steps(2), border-color .15s ease;}
.btn-outline:hover{transform:translate(-2px,-2px);border-color:var(--green-dark);box-shadow:2px 2px 0 var(--green-dark);}
.audit-group{border-bottom:1px solid var(--border);}
.audit-group:last-of-type{border-bottom:none;}
.audit-group-header{display:flex;align-items:center;gap:14px;padding:15px 8px;cursor:pointer;border-radius:12px;transition:background .14s ease;}
.audit-group-header:hover{background:var(--bg);}
.audit-avatar{width:38px;height:38px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;color:#fff;flex-shrink:0;}
.audit-group-info{flex:1;min-width:0;}
.audit-group-title{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:14px;font-weight:800;color:var(--ink);}
.audit-role-pill{font-size:10.5px;font-weight:800;padding:2px 9px;border-radius:20px;background:var(--bg);color:var(--muted);text-transform:capitalize;}
.audit-role-pill.admin{background:rgba(139,107,209,0.14);color:#8b6bd1;}
.audit-role-pill.teacher{background:rgba(63,149,172,0.14);color:#3f95ac;}
.audit-count-pill{font-size:11px;font-weight:800;padding:2px 9px;border-radius:20px;background:rgba(76,99,210,0.12);color:var(--green);}
.audit-group-preview{font-size:12.5px;color:var(--muted);font-weight:600;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.audit-group-right{display:flex;align-items:center;gap:12px;flex-shrink:0;}
.audit-chevron{width:28px;height:28px;border-radius:8px;border:1.5px solid var(--border);display:flex;align-items:center;justify-content:center;color:var(--muted);transition:transform .18s ease, border-color .15s ease, color .15s ease;}
.audit-group.open .audit-chevron{transform:rotate(180deg);border-color:var(--green);color:var(--green);}
.audit-group-list{display:none;padding:2px 6px 14px 58px;}
.audit-group.open .audit-group-list{display:block;}
.audit-subrow{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding:10px 12px;border-radius:10px;border-left:3px solid var(--green);margin-bottom:6px;background:var(--bg);}
.audit-subrow:last-child{margin-bottom:0;}
.audit-subrow-body{flex:1;min-width:0;}
.audit-subrow-text{font-size:13px;color:var(--ink);font-weight:600;line-height:1.45;}
.audit-subrow-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:4px;}
.audit-empty{padding:28px 12px;text-align:center;color:var(--muted);font-size:13.5px;font-weight:600;}
@media (max-width:640px){
  .audit-group-header{flex-wrap:wrap;}
  .audit-group-right{width:100%;justify-content:space-between;padding-left:52px;}
  .audit-group-list{padding-left:12px;}
  .audit-subrow{flex-direction:column;gap:4px;}
}
</style>
</head>
<body>

  <aside class="sidebar">
    <div class="pixel-plane" style="--y:14%; --dur:13s; --delay:0s;" aria-hidden="true">
      <svg viewBox="0 0 13 9" xmlns="http://www.w3.org/2000/svg">
        <rect x="0" y="0" width="2" height="1" fill="#c3cdf5"/>
        <rect x="0" y="1" width="4" height="1" fill="#c3cdf5"/>
        <rect x="0" y="2" width="6" height="1" fill="#c3cdf5"/>
        <rect x="0" y="3" width="9" height="1" fill="#a6b3ef"/>
        <rect x="0" y="4" width="13" height="1" fill="#8497e9"/>
        <rect x="0" y="5" width="9" height="1" fill="#5f74d6"/>
        <rect x="0" y="6" width="6" height="1" fill="#5f74d6"/>
        <rect x="0" y="7" width="4" height="1" fill="#5f74d6"/>
        <rect x="0" y="8" width="2" height="1" fill="#5f74d6"/>
      </svg>
    </div>
    <div class="pixel-plane" style="--y:74%; --dur:17s; --delay:6s;" aria-hidden="true">
      <svg viewBox="0 0 13 9" xmlns="http://www.w3.org/2000/svg">
        <rect x="0" y="0" width="2" height="1" fill="#c3cdf5"/>
        <rect x="0" y="1" width="4" height="1" fill="#c3cdf5"/>
        <rect x="0" y="2" width="6" height="1" fill="#c3cdf5"/>
        <rect x="0" y="3" width="9" height="1" fill="#a6b3ef"/>
        <rect x="0" y="4" width="13" height="1" fill="#8497e9"/>
        <rect x="0" y="5" width="9" height="1" fill="#5f74d6"/>
        <rect x="0" y="6" width="6" height="1" fill="#5f74d6"/>
        <rect x="0" y="7" width="4" height="1" fill="#5f74d6"/>
        <rect x="0" y="8" width="2" height="1" fill="#5f74d6"/>
      </svg>
    </div>
    <div>
      <div class="logo-row">
        <div class="logo-left">
          <div class="logo-icon"><i class='bx bxs-shield-alt-2'></i></div>
          <div class="logo-text"><span class="brand">ReadPilot</span><span class="tagline">Admin Console</span></div>
        </div>
        <button class="hamburger" id="sidebarToggle" aria-label="Toggle navigation"><span class="bar"></span></button>
      </div>
      <nav>
        <a class="nav-item" href="admin.php"><i class="bx bxs-dashboard"></i><span class="label">Dashboard</span></a>
        <a class="nav-item" href="users-admin.php"><i class="bx bx-user-circle"></i><span class="label">User Management</span></a>
        <a class="nav-item" href="gradesec-admin.php"><i class="bx bx-layer"></i><span class="label">Student Records</span></a>
        <a class="nav-item" href="teacher-activity-admin.php"><i class="bx bx-pulse"></i><span class="label">Teacher Activity</span></a>
        <a class="nav-item active" href="audit-trail-admin.php"><i class="bx bx-history"></i><span class="label">Audit Log</span></a>
        <a class="nav-item" href="settings-admin.php"><i class="bx bx-cog"></i><span class="label">Settings</span></a>
      </nav>
    </div>
    <div class="teacher-card">
      <div class="teacher-row">
        <div class="teacher-row-info">
          <div class="avatar"><?php include __DIR__ . '/profile-avatar.php'; ?></div>
          <div><div class="teacher-name"><?= htmlspecialchars(current_user()['full_name'], ENT_QUOTES, 'UTF-8') ?></div><div class="teacher-role">System Administrator</div></div>
        </div>
        <button class="teacher-logout-btn" id="sidebarLogoutBtn" title="Log out" aria-label="Log out"><i class='bx bx-log-out'></i></button>
      </div>
    </div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div class="title-block">
        <h1>Audit Log</h1>
        <div class="greet">Every account and roster change, in order.</div>
      </div>
      <div class="topbar-actions">
        <div class="search">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
          Search the activity log...
        </div>
        <div class="date-pill">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
          <?= date('M j, Y') ?>
        </div>
      </div>
    </div>

    <div id="auditPage" data-audit-grouped="true">
      <div class="controls">
        <div class="tabs">
          <div class="tab active" data-filter="all">All Events</div>
          <div class="tab" data-filter="teacher">Teacher Actions</div>
          <div class="tab" data-filter="user">User Management</div>
          <div class="tab" data-filter="roster">Roster &amp; Classroom</div>
          <div class="tab" data-filter="login">Login Activity</div>
        </div>
        <div class="controls-right">
          <span class="results-count" id="auditResultsCount"></span>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <div class="panel-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>
            Activity
          </div>
        </div>

        <div id="auditGroupsContainer">
          <div class="audit-empty">Loading activity log...</div>
        </div>

        <div class="panel-footer" style="display:none;">
          <button class="load-more">
            Load More
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
          </button>
        </div>
      </div>
    </div>
  </main>

  <div class="modal-overlay" id="logoutModal">
    <div class="modal-box">
      <div class="m-title"><i class='bx bx-log-out'></i>Log out of Admin Console?</div>
      <div class="m-desc">You'll need to sign back in with your email and password to access the dashboard, user accounts, and audit log.</div>
      <div class="modal-actions">
        <button class="btn-outline" id="logoutCancelBtn">Cancel</button>
        <button class="btn-solid" id="logoutConfirmBtn"><i class='bx bx-check'></i>Log out</button>
      </div>
    </div>
  </div>

  <div id="toast" class="toast"><i class='bx bx-check-circle'></i><span id="toastMsg"></span></div>

  <script>
    document.getElementById('sidebarToggle').addEventListener('click', function(){
      var isCollapsed = document.documentElement.getAttribute('data-sidebar') === 'collapsed';
      if (isCollapsed){ document.documentElement.removeAttribute('data-sidebar'); localStorage.setItem('readpilot-admin-sidebar', 'expanded'); }
      else { document.documentElement.setAttribute('data-sidebar', 'collapsed'); localStorage.setItem('readpilot-admin-sidebar', 'collapsed'); }
    });
  </script>
  <script src="admin-shared-ui.js"></script>
  <script>
    (function(){
      var allItems = [];
      var activeFilter = 'all';
      var VISIBLE_STEP = 10;
      var visibleGroups = VISIBLE_STEP;
      var container = document.getElementById('auditGroupsContainer');
      var countEl = document.getElementById('auditResultsCount');
      var footer = document.querySelector('#auditPage .panel-footer');
      var loadMoreBtn = document.querySelector('#auditPage .load-more');
      var tabs = Array.prototype.slice.call(document.querySelectorAll('#auditPage .tabs .tab'));
      var avatarColors = ['#4c63d2', '#8b6bd1', '#dd9636', '#3f95ac', '#d1495b'];

      function categorize(item) {
        var act = String(item.action || '').toLowerCase();
        var role = String(item.actor_role || '').toLowerCase();
        if (act.indexOf('login') !== -1 || act.indexOf('logout') !== -1) return 'login';
        if (act.indexOf('student') !== -1 || act.indexOf('section') !== -1 || act.indexOf('classroom') !== -1) return 'roster';
        if (role === 'teacher' || act.indexOf('resource') !== -1 || act.indexOf('recommendation') !== -1 || act.indexOf('recording') !== -1) return 'teacher';
        return 'user';
      }

      function formatTime(raw) {
        var str = String(raw || '');
        var parsedDate = new Date(str.replace(' ', 'T') + (str.indexOf('T') !== -1 ? '' : 'Z'));
        return isNaN(parsedDate.getTime()) ? str : parsedDate.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'medium' });
      }

      function initials(name) {
        return String(name || 'S').split(' ').filter(Boolean).map(function(p){ return p[0]; }).slice(0, 2).join('').toUpperCase() || 'S';
      }

      function colorFor(name) {
        var sum = 0;
        var s = String(name || '');
        for (var i = 0; i < s.length; i++) sum += s.charCodeAt(i);
        return avatarColors[sum % avatarColors.length];
      }

      function render() {
        var filtered = allItems.filter(function(item) {
          return activeFilter === 'all' || item._type === activeFilter;
        });

        var groupsMap = new Map();
        filtered.forEach(function(item) {
          var actor = String(item.actor || 'System');
          var role = String(item.actor_role || '').toLowerCase();
          var email = String(item.actor_email || '');
          var key = (email || actor) + '|' + role;
          if (!groupsMap.has(key)) {
            groupsMap.set(key, { actor: actor, role: role, email: email, items: [] });
          }
          groupsMap.get(key).items.push(item);
        });

        var groups = Array.from(groupsMap.values());
        container.innerHTML = '';

        if (groups.length === 0) {
          container.innerHTML = '<div class="audit-empty">No audit events match this filter.</div>';
          if (countEl) countEl.textContent = '0 events';
          if (footer) footer.style.display = 'none';
          return;
        }

        var shownGroups = groups.slice(0, visibleGroups);
        shownGroups.forEach(function(group) {
          var wrap = document.createElement('div');
          wrap.className = 'audit-group';

          var latest = group.items[0];
          var header = document.createElement('div');
          header.className = 'audit-group-header';
          header.setAttribute('role', 'button');
          header.setAttribute('tabindex', '0');
          header.setAttribute('aria-expanded', 'false');

          var avatar = document.createElement('div');
          avatar.className = 'audit-avatar';
          avatar.style.background = colorFor(group.actor);
          avatar.textContent = initials(group.actor);

          var info = document.createElement('div');
          info.className = 'audit-group-info';

          var title = document.createElement('div');
          title.className = 'audit-group-title';
          var nameSpan = document.createElement('span');
          nameSpan.textContent = group.actor;
          title.appendChild(nameSpan);

          if (group.role) {
            var rolePill = document.createElement('span');
            rolePill.className = 'audit-role-pill ' + group.role;
            rolePill.textContent = group.role;
            title.appendChild(rolePill);
          }

          var countPill = document.createElement('span');
          countPill.className = 'audit-count-pill';
          countPill.textContent = group.items.length + (group.items.length === 1 ? ' action' : ' actions');
          title.appendChild(countPill);

          var preview = document.createElement('div');
          preview.className = 'audit-group-preview';
          preview.textContent = 'Latest: ' + latest.action + ' — ' + latest.details;

          info.appendChild(title);
          info.appendChild(preview);

          var right = document.createElement('div');
          right.className = 'audit-group-right';
          var timeEl = document.createElement('div');
          timeEl.className = 'audit-time';
          timeEl.textContent = formatTime(latest.created_at);
          var chev = document.createElement('div');
          chev.className = 'audit-chevron';
          chev.innerHTML = '<i class="bx bx-chevron-down"></i>';
          right.appendChild(timeEl);
          right.appendChild(chev);

          header.appendChild(avatar);
          header.appendChild(info);
          header.appendChild(right);

          var list = document.createElement('div');
          list.className = 'audit-group-list';
          group.items.forEach(function(item) {
            var sub = document.createElement('div');
            sub.className = 'audit-subrow';

            var subBody = document.createElement('div');
            subBody.className = 'audit-subrow-body';
            var subText = document.createElement('div');
            subText.className = 'audit-subrow-text';
            subText.textContent = item.details || item.action;
            var subMeta = document.createElement('div');
            subMeta.className = 'audit-subrow-meta';
            var tag = document.createElement('span');
            tag.className = 'audit-tag';
            tag.textContent = item.action;
            subMeta.appendChild(tag);
            subBody.appendChild(subText);
            subBody.appendChild(subMeta);

            var subTime = document.createElement('div');
            subTime.className = 'audit-time';
            subTime.textContent = formatTime(item.created_at);

            sub.appendChild(subBody);
            sub.appendChild(subTime);
            list.appendChild(sub);
          });

          function toggleGroup() {
            var isOpen = wrap.classList.toggle('open');
            header.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
          }
          header.addEventListener('click', toggleGroup);
          header.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleGroup(); }
          });

          wrap.appendChild(header);
          wrap.appendChild(list);
          container.appendChild(wrap);
        });

        if (countEl) {
          countEl.textContent = groups.length + (groups.length === 1 ? ' user' : ' users') + ' · ' + filtered.length + (filtered.length === 1 ? ' event' : ' events');
        }
        if (footer) {
          footer.style.display = visibleGroups >= groups.length ? 'none' : '';
        }
      }

      tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
          tabs.forEach(function(t) { t.classList.remove('active'); });
          tab.classList.add('active');
          activeFilter = tab.dataset.filter || 'all';
          visibleGroups = VISIBLE_STEP;
          render();
        });
      });

      if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function() {
          visibleGroups += VISIBLE_STEP;
          render();
        });
      }

      fetch('admin-api.php?view=audit')
        .then(function(response){ return response.json(); })
        .then(function(result){
          if (!Array.isArray(result.audit)) {
            container.innerHTML = '<div class="audit-empty">Unable to load audit log.</div>';
            return;
          }
          allItems = result.audit.map(function(item) {
            item._type = categorize(item);
            return item;
          });
          render();
        })
        .catch(function(){
          container.innerHTML = '<div class="audit-empty">Unable to load audit log.</div>';
        });
    })();
  </script>
</body>
</html>