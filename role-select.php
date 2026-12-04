<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';

if (current_student()) {
    header('Location: student-home.php');
    exit;
}

$user = current_user();
if ($user) {
    redirect_for_role((string) $user['role']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Welcome to ReadPilot</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800;900&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<script src="theme-init.js"></script>
<style>
  body{display:grid;place-items:center;min-height:100vh;padding:28px 18px;}
  .role-page{width:min(100%,900px);margin:auto;}
  .role-brand{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:38px;color:var(--green-dark);font:800 21px Poppins,sans-serif;}
  .role-brand-mark{display:grid;width:44px;height:44px;place-items:center;border-radius:14px;background:var(--green-light);font-size:23px;}
  .role-content{padding:clamp(24px,6vw,48px);border:1px solid var(--border);border-radius:28px;background:var(--card);box-shadow:var(--shadow);text-align:center;}
  .role-eyebrow{margin:0 0 8px;color:var(--green-dark);font-size:13px;font-weight:900;letter-spacing:1px;text-transform:uppercase;}
  h1{margin:0;color:var(--ink);font:700 clamp(26px,5vw,38px)/1.2 Poppins,sans-serif;}
  .role-intro{margin:12px auto 30px;color:var(--muted);font-size:16px;font-weight:700;line-height:1.55;}
  .role-options{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;text-align:left;}
  .role-card{display:flex;min-height:230px;flex-direction:column;align-items:flex-start;padding:24px;border:2px solid var(--border);border-radius:22px;background:var(--bg);color:var(--ink);text-decoration:none;}
  .role-card:hover{transform:translateY(-3px);border-color:var(--green-dark);box-shadow:0 8px 22px rgba(30,60,40,.1);}
  .role-icon{display:grid;width:54px;height:54px;place-items:center;margin-bottom:16px;border-radius:17px;background:var(--green-light);font-size:28px;}
  .role-card.teacher .role-icon{background:var(--purple-light);}
  .role-card.admin .role-icon{background:rgba(76,99,210,0.16);}
  .role-title{font:700 19px Poppins,sans-serif;}
  .role-description{margin:7px 0 20px;color:var(--muted);font-size:14px;font-weight:700;line-height:1.5;}
  .role-action{margin-top:auto;color:var(--green-dark);font-size:14px;font-weight:900;}
  @media(max-width:760px){.role-brand{margin-bottom:22px;}.role-options{grid-template-columns:1fr;}.role-card{min-height:180px;}}
</style>
</head>
<body>
  <main class="role-page">
    <div class="role-brand"><span class="role-brand-mark" aria-hidden="true">✈</span>ReadPilot</div>
    <section class="role-content" aria-labelledby="roleHeading">
      <p class="role-eyebrow">Welcome to ReadPilot</p>
      <h1 id="roleHeading">How will you use ReadPilot?</h1>
      <p class="role-intro">Choose the option that fits you to continue.</p>
      <div class="role-options">
        <a class="role-card student" href="student-join.php">
          <span class="role-icon" aria-hidden="true">📚</span>
          <span class="role-title">I’m a student</span>
          <span class="role-description">Enter your class access code to join your classroom.</span>
          <span class="role-action">Continue as a student →</span>
        </a>
        <a class="role-card teacher" href="login.php">
          <span class="role-icon" aria-hidden="true">🧑‍🏫</span>
          <span class="role-title">I’m a teacher</span>
          <span class="role-description">Sign in to manage your classroom and students.</span>
          <span class="role-action">Go to teacher sign in →</span>
        </a>
        <a class="role-card admin" href="login.php?role=admin">
          <span class="role-icon" aria-hidden="true">🛡️</span>
          <span class="role-title">I’m an admin</span>
          <span class="role-description">Sign in to manage teacher accounts, audit logs, and school settings.</span>
          <span class="role-action">Go to admin sign in →</span>
        </a>
      </div>
    </section>
  </main>
</body>
</html>
