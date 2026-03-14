<?php
require_once 'config/db.php';
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
// Generate math captcha
$num1 = rand(1, 9);
$num2 = rand(1, 9);
$_SESSION['captcha_answer'] = $num1 + $num2;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SoftLife – Create Account</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Nunito:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/signup.css">
</head>
<body class="theme-default" id="bodyEl">

<div class="bg-orbs">
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>
  <div class="orb orb-3"></div>
</div>

<div class="signup-wrapper">

  <!-- Left Panel -->
  <div class="left-panel" id="leftPanel">
    <div class="brand">
      <div class="brand-icon">🌱</div>
      <h1 class="brand-name">SoftLife</h1>
      <p class="brand-tagline">Your Personal Growth Journey Starts Here</p>
    </div>
    <div class="features">
      <div class="feature-item">
        <span class="f-icon">📊</span>
        <span>Track daily habits &amp; goals</span>
      </div>
      <div class="feature-item">
        <span class="f-icon">😊</span>
        <span>Monitor your mood &amp; wellbeing</span>
      </div>
      <div class="feature-item">
        <span class="f-icon">📈</span>
        <span>Visualize your progress</span>
      </div>
      <div class="feature-item">
        <span class="f-icon">📓</span>
        <span>Keep a personal journal</span>
      </div>
    </div>
    <div class="left-footer">Already have an account? <a href="index.php">Sign In</a></div>
  </div>

  <!-- Right Panel (Form) -->
  <div class="right-panel">
    <div class="form-card" id="formCard">
      <div class="form-header">
        <h2>Create Account</h2>
        <p>Join SoftLife and grow every day</p>
      </div>

      <!-- Gender Toggle -->
      <div class="gender-toggle">
        <label class="gender-label">Choose Your Theme</label>
        <div class="gender-buttons">
          <button type="button" class="g-btn male-btn" id="maleBtn" onclick="setGender('male')">
            <span class="g-icon">♂</span> Male
          </button>
          <button type="button" class="g-btn female-btn" id="femaleBtn" onclick="setGender('female')">
            <span class="g-icon">♀</span> Female
          </button>
        </div>
      </div>

      <div id="alertBox" class="alert-box" style="display:none;"></div>

      <form id="signupForm" action="api/signup.php" method="POST" novalidate>
        <input type="hidden" name="gender" id="genderInput" value="">

        <div class="form-row">
          <div class="input-group">
            <label for="username">Username</label>
            <div class="input-wrap">
              <span class="input-icon">👤</span>
              <input type="text" id="username" name="username" placeholder="Your name" required autocomplete="off">
            </div>
          </div>
        </div>

        <div class="form-row">
          <div class="input-group">
            <label for="email">Email Address</label>
            <div class="input-wrap">
              <span class="input-icon">✉️</span>
              <input type="email" id="email" name="email" placeholder="you@email.com" required autocomplete="off">
            </div>
          </div>
        </div>

        <div class="form-row two-col">
          <div class="input-group">
            <label for="password">Password</label>
            <div class="input-wrap">
              <span class="input-icon">🔒</span>
              <input type="password" id="password" name="password" placeholder="Min. 6 chars" required>
              <button type="button" class="toggle-pw" onclick="togglePw('password','eyeIcon1')" id="eyeIcon1">👁</button>
            </div>
          </div>
          <div class="input-group">
            <label for="confirm_password">Confirm Password</label>
            <div class="input-wrap">
              <span class="input-icon">🔒</span>
              <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat password" required>
              <button type="button" class="toggle-pw" onclick="togglePw('confirm_password','eyeIcon2')" id="eyeIcon2">👁</button>
            </div>
          </div>
        </div>

        <div class="form-row">
          <div class="input-group">
            <label for="dob">Date of Birth</label>
            <div class="input-wrap">
              <span class="input-icon">🎂</span>
              <input type="date" id="dob" name="dob">
            </div>
          </div>
        </div>

        <!-- Captcha -->
        <div class="form-row">
          <div class="captcha-box">
            <label class="captcha-label">🤖 Verify You're Human</label>
            <div class="captcha-inner">
              <div class="captcha-question">
                What is <strong><?= $num1 ?> + <?= $num2 ?></strong> = ?
              </div>
              <div class="input-wrap captcha-input-wrap">
                <span class="input-icon">🔢</span>
                <input type="number" id="captcha" name="captcha" placeholder="Answer" required autocomplete="off">
              </div>
            </div>
          </div>
        </div>

        <div class="form-row">
          <label class="checkbox-wrap">
            <input type="checkbox" id="terms" required>
            <span class="checkmark"></span>
            <span>I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
          </label>
        </div>

        <button type="submit" class="submit-btn" id="submitBtn">
          <span class="btn-text">Create My Account</span>
          <span class="btn-icon">🚀</span>
        </button>

        <div class="login-link">
          Already have an account? <a href="index.php">Sign In</a>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="js/signup.js"></script>
</body>
</html>
