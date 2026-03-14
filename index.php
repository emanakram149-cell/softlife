<?php
require_once 'config/db.php';
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SoftLife – Sign In</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Nunito:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --primary:#7c6ff7;--primary-light:#a89eff;--bg:#f4f2ff;
  --card:#fff;--text:#2d2d2d;--muted:#888;--border:#e2deff;
  --shadow:0 20px 60px rgba(124,111,247,0.15);
  --btn:linear-gradient(135deg,#7c6ff7,#a89eff);
}
html,body{height:100%;font-family:'Nunito',sans-serif;background:var(--bg);color:var(--text)}
.bg{position:fixed;inset:0;z-index:0;overflow:hidden}
.orb{position:absolute;border-radius:50%;filter:blur(80px)}
.o1{width:500px;height:500px;top:-150px;left:-100px;background:rgba(124,111,247,0.22)}
.o2{width:400px;height:400px;bottom:-100px;right:-50px;background:rgba(168,158,255,0.18)}
.page{position:relative;z-index:1;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.card{width:100%;max-width:440px;background:var(--card);border-radius:24px;padding:48px 44px;box-shadow:var(--shadow);border:1px solid var(--border);animation:up .6s ease both}
@keyframes up{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:translateY(0)}}
.brand{text-align:center;margin-bottom:32px}
.brand-icon{font-size:2.8rem;display:block;margin-bottom:8px}
.brand-name{font-family:'Playfair Display',serif;font-size:2rem;color:var(--primary);font-weight:700}
.brand-sub{color:var(--muted);font-size:.9rem;margin-top:4px}
.alert{padding:12px 16px;border-radius:10px;margin-bottom:18px;font-size:.9rem;font-weight:500;display:none}
.alert.error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
.alert.success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
label{display:block;font-size:.78rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px}
.iw{position:relative;margin-bottom:18px}
.iw input{width:100%;padding:13px 14px 13px 44px;border:2px solid var(--border);border-radius:12px;font-family:'Nunito',sans-serif;font-size:.95rem;background:var(--bg);color:var(--text);outline:none;transition:border-color .25s,box-shadow .25s}
.iw input:focus{border-color:var(--primary);box-shadow:0 0 0 4px rgba(124,111,247,.1);background:#fff}
.iw .ico{position:absolute;left:13px;top:50%;transform:translateY(-50%);font-size:1rem;pointer-events:none}
.iw .eye{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;opacity:.6;font-size:1rem}
.iw .eye:hover{opacity:1}
.btn{width:100%;padding:15px;background:var(--btn);color:#fff;border:none;border-radius:14px;font-family:'Nunito',sans-serif;font-size:1rem;font-weight:700;cursor:pointer;transition:all .3s;display:flex;align-items:center;justify-content:center;gap:10px;margin-top:4px}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,0,0,.18)}
.links{margin-top:20px;text-align:center;font-size:.9rem;color:var(--muted)}
.links a{color:var(--primary);font-weight:700;text-decoration:none}
.divider{text-align:center;color:var(--muted);font-size:.85rem;margin:18px 0;position:relative}
.divider::before,.divider::after{content:'';position:absolute;top:50%;width:42%;height:1px;background:var(--border)}
.divider::before{left:0}.divider::after{right:0}
</style>
</head>
<body>
<div class="bg"><div class="orb o1"></div><div class="orb o2"></div></div>
<div class="page">
  <div class="card">
    <div class="brand">
      <span class="brand-icon">🌱</span>
      <div class="brand-name">SoftLife</div>
      <div class="brand-sub">Welcome back! Sign in to continue</div>
    </div>
    <div class="alert" id="alert"></div>
    <form id="loginForm" novalidate>
      <label for="email">Email Address</label>
      <div class="iw">
        <span class="ico">✉️</span>
        <input type="email" id="email" name="email" placeholder="you@email.com" required autocomplete="off">
      </div>
      <label for="password">Password</label>
      <div class="iw">
        <span class="ico">🔒</span>
        <input type="password" id="password" name="password" placeholder="Your password" required>
        <button type="button" class="eye" onclick="togglePw()">👁</button>
      </div>
      <button type="submit" class="btn" id="loginBtn">
        <span id="btnText">Sign In</span>
        <span>→</span>
      </button>
    </form>
    <div class="divider">or</div>
    <div class="links">
      Don't have an account? <a href="signup.php">Create one</a>
    </div>
  </div>
</div>
<script>
function togglePw(){
  const f=document.getElementById('password');
  f.type=f.type==='password'?'text':'password';
}
function showAlert(msg,type){
  const a=document.getElementById('alert');
  a.textContent=msg;a.className='alert '+type;a.style.display='block';
}
document.getElementById('loginForm').addEventListener('submit',async function(e){
  e.preventDefault();
  const email=document.getElementById('email').value.trim();
  const pass=document.getElementById('password').value;
  if(!email||!pass){showAlert('❌ Please fill in all fields.','error');return;}
  const btn=document.getElementById('loginBtn');
  document.getElementById('btnText').textContent='Signing in...';
  btn.disabled=true;
  try{
    const fd=new FormData();
    fd.append('email',email);fd.append('password',pass);
    const res=await fetch('api/login.php',{method:'POST',body:fd});
    const data=await res.json();
    if(data.success){
      showAlert('✅ Welcome back! Redirecting...','success');
      setTimeout(()=>{window.location.href='dashboard.php';},1200);
    }else{
      showAlert('❌ '+(data.message||'Invalid credentials.'),'error');
      document.getElementById('btnText').textContent='Sign In';
      btn.disabled=false;
    }
  }catch(err){
    showAlert('❌ Network error. Please try again.','error');
    document.getElementById('btnText').textContent='Sign In';
    btn.disabled=false;
  }
});
</script>
</body>
</html>
