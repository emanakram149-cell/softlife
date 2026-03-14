<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$userId   = $_SESSION['user_id'];
$username = $_SESSION['username'];
$gender   = $_SESSION['gender'] ?? 'male';
$themeClass = ($gender === 'female') ? 'theme-female' : 'theme-male';
$today    = date('Y-m-d');
$db       = getDB();

// Load user profile
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Today's habits
$stmt = $db->prepare('SELECT * FROM habits WHERE user_id = ? AND habit_date = ? ORDER BY id DESC');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$habits = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Today's mood
$stmt = $db->prepare('SELECT * FROM moods WHERE user_id = ? AND mood_date = ? ORDER BY id DESC LIMIT 1');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$todayMood = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Today's activities
$stmt = $db->prepare('SELECT * FROM activities WHERE user_id = ? AND activity_date = ? ORDER BY id DESC');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Goals
$stmt = $db->prepare('SELECT * FROM goals WHERE user_id = ? AND status != "completed" ORDER BY id DESC LIMIT 5');
$stmt->bind_param('i', $userId);
$stmt->execute();
$goals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Notes
$stmt = $db->prepare('SELECT * FROM notes WHERE user_id = ? ORDER BY id DESC LIMIT 5');
$stmt->bind_param('i', $userId);
$stmt->execute();
$notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ---- Analytics Data ----
// Last 7 days habit completion
$stmt = $db->prepare('SELECT habit_date, COUNT(*) as total, SUM(completed) as done FROM habits WHERE user_id = ? AND habit_date >= DATE_SUB(?, INTERVAL 7 DAY) GROUP BY habit_date ORDER BY habit_date ASC');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$habitAnalytics = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Last 7 days moods
$stmt = $db->prepare('SELECT mood_date, mood FROM moods WHERE user_id = ? AND mood_date >= DATE_SUB(?, INTERVAL 7 DAY) ORDER BY mood_date ASC');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$moodAnalytics = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Last 7 days activities (sum duration)
$stmt = $db->prepare('SELECT activity_date, SUM(duration) as total_mins FROM activities WHERE user_id = ? AND activity_date >= DATE_SUB(?, INTERVAL 7 DAY) GROUP BY activity_date ORDER BY activity_date ASC');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$activityAnalytics = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$db->close();

// Build chart JSON
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $days[] = date('M d', strtotime("-$i days", strtotime($today)));
}

$habitRates = [];
foreach ($days as $i => $day) {
    $dateKey = date('Y-m-d', strtotime("-" . (6 - $i) . " days", strtotime($today)));
    $found = false;
    foreach ($habitAnalytics as $h) {
        if ($h['habit_date'] === $dateKey) {
            $rate = ($h['total'] > 0) ? round(($h['done'] / $h['total']) * 100) : 0;
            $habitRates[] = $rate;
            $found = true; break;
        }
    }
    if (!$found) $habitRates[] = 0;
}

$moodMap = ['😄' => 5, '🙂' => 4, '😐' => 3, '😕' => 2, '😞' => 1, 'Amazing' => 5, 'Happy' => 4, 'Neutral' => 3, 'Sad' => 2, 'Terrible' => 1];
$moodScores = [];
foreach ($days as $i => $day) {
    $dateKey = date('Y-m-d', strtotime("-" . (6 - $i) . " days", strtotime($today)));
    $found = false;
    foreach ($moodAnalytics as $m) {
        if ($m['mood_date'] === $dateKey) {
            $moodScores[] = $moodMap[$m['mood']] ?? 3;
            $found = true; break;
        }
    }
    if (!$found) $moodScores[] = null;
}

$activityMins = [];
foreach ($days as $i => $day) {
    $dateKey = date('Y-m-d', strtotime("-" . (6 - $i) . " days", strtotime($today)));
    $found = false;
    foreach ($activityAnalytics as $a) {
        if ($a['activity_date'] === $dateKey) {
            $activityMins[] = intval($a['total_mins']);
            $found = true; break;
        }
    }
    if (!$found) $activityMins[] = 0;
}
?>
<!DOCTYPE html>
<html lang="en" class="<?= $themeClass ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SoftLife – Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Nunito:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<link rel="stylesheet" href="css/dashboard.css">
</head>
<body data-gender="<?= htmlspecialchars($gender) ?>">

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="logo">🌱 <span>SoftLife</span></div>
    <button class="sidebar-close" id="sidebarClose">✕</button>
  </div>
  <nav class="nav">
    <a href="#overview"  class="nav-item active" data-section="overview"> <span class="n-ico">🏠</span> <span>Dashboard</span> </a>
    <a href="#habits"    class="nav-item"         data-section="habits">   <span class="n-ico">✅</span> <span>Habits</span>   </a>
    <a href="#mood"      class="nav-item"         data-section="mood">     <span class="n-ico">😊</span> <span>Mood Log</span> </a>
    <a href="#activities"class="nav-item"         data-section="activities"><span class="n-ico">🏃</span> <span>Activities</span></a>
    <a href="#goals"     class="nav-item"         data-section="goals">    <span class="n-ico">🎯</span> <span>Goals</span>    </a>
    <a href="#notes"     class="nav-item"         data-section="notes">    <span class="n-ico">📓</span> <span>Journal</span>  </a>
    <a href="#analytics" class="nav-item"         data-section="analytics"><span class="n-ico">📊</span> <span>Analytics</span></a>
    <a href="#profile"   class="nav-item"         data-section="profile">  <span class="n-ico">👤</span> <span>Profile</span>  </a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
      <div>
        <div class="u-name"><?= htmlspecialchars($username) ?></div>
        <div class="u-email"><?= htmlspecialchars($user['email']) ?></div>
      </div>
    </div>
    <a href="api/logout.php" class="logout-btn">🚪 Sign Out</a>
  </div>
</aside>

<!-- Main Content -->
<div class="main-wrap">
  <!-- Top Bar -->
  <header class="topbar">
    <button class="menu-btn" id="menuBtn">☰</button>
    <div class="topbar-title" id="topbarTitle">Dashboard</div>
    <div class="topbar-right">
      <span class="date-badge">📅 <?= date('D, M d Y') ?></span>
      <span class="greeting">Hi, <?= htmlspecialchars($username) ?> 👋</span>
    </div>
  </header>

  <div class="content-area">

  <!-- ===== OVERVIEW ===== -->
  <section id="overview" class="section active">
    <h2 class="section-title">Good <?= (date('H') < 12) ? 'Morning' : ((date('H') < 18) ? 'Afternoon' : 'Evening') ?>, <?= htmlspecialchars($username) ?>! 🌟</h2>
    <div class="stat-cards">
      <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-info">
          <div class="stat-value"><?= count(array_filter($habits, fn($h) => $h['completed'])) ?>/<?= count($habits) ?></div>
          <div class="stat-label">Habits Today</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">😊</div>
        <div class="stat-info">
          <div class="stat-value"><?= $todayMood ? htmlspecialchars($todayMood['mood']) : 'Not set' ?></div>
          <div class="stat-label">Today's Mood</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">🏃</div>
        <div class="stat-info">
          <div class="stat-value"><?= array_sum(array_column($activities, 'duration')) ?> min</div>
          <div class="stat-label">Activity Today</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">🎯</div>
        <div class="stat-info">
          <div class="stat-value"><?= count($goals) ?></div>
          <div class="stat-label">Active Goals</div>
        </div>
      </div>
    </div>

    <div class="overview-grid">
      <div class="card">
        <div class="card-header"><h3>📝 Recent Journal</h3></div>
        <?php if (empty($notes)): ?>
          <div class="empty-state">No journal entries yet. Start writing! ✍️</div>
        <?php else: foreach (array_slice($notes, 0, 3) as $n): ?>
          <div class="list-item">
            <strong><?= htmlspecialchars($n['title']) ?></strong>
            <span class="item-date"><?= $n['note_date'] ?></span>
            <p class="item-preview"><?= htmlspecialchars(substr($n['content'], 0, 80)) ?>...</p>
          </div>
        <?php endforeach; endif; ?>
      </div>
      <div class="card">
        <div class="card-header"><h3>🎯 Active Goals</h3></div>
        <?php if (empty($goals)): ?>
          <div class="empty-state">No active goals. Set one! 💪</div>
        <?php else: foreach (array_slice($goals, 0, 3) as $g): ?>
          <div class="list-item">
            <div class="goal-row">
              <strong><?= htmlspecialchars($g['goal_title']) ?></strong>
              <span class="goal-pct"><?= $g['progress'] ?>%</span>
            </div>
            <div class="progress-bar"><div class="progress-fill" style="width:<?= $g['progress'] ?>%"></div></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </section>

  <!-- ===== HABITS ===== -->
  <section id="habits" class="section">
    <div class="section-header">
      <h2 class="section-title">✅ Daily Habits</h2>
      <button class="add-btn" onclick="openModal('addHabitModal')">+ Add Habit</button>
    </div>
    <div class="card">
      <div id="habitsList">
        <?php if (empty($habits)): ?>
          <div class="empty-state">No habits tracked today. Add your first habit! 🌱</div>
        <?php else: foreach ($habits as $h): ?>
          <div class="habit-item <?= $h['completed'] ? 'done' : '' ?>" id="habit-<?= $h['id'] ?>">
            <button class="habit-check" onclick="toggleHabit(<?= $h['id'] ?>,<?= $h['completed'] ? 0 : 1 ?>)">
              <?= $h['completed'] ? '✅' : '⬜' ?>
            </button>
            <span class="habit-name"><?= htmlspecialchars($h['habit_name']) ?></span>
            <button class="del-btn" onclick="deleteHabit(<?= $h['id'] ?>)">🗑</button>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </section>

  <!-- ===== MOOD ===== -->
  <section id="mood" class="section">
    <div class="section-header">
      <h2 class="section-title">😊 Mood Log</h2>
    </div>
    <div class="card mood-card">
      <h3>How are you feeling today?</h3>
      <div class="mood-picker">
        <?php $moods = ['Amazing' => '😄', 'Happy' => '🙂', 'Neutral' => '😐', 'Sad' => '😕', 'Terrible' => '😞']; ?>
        <?php foreach ($moods as $label => $emoji): ?>
          <button class="mood-opt <?= ($todayMood && $todayMood['mood'] === $label) ? 'selected' : '' ?>"
                  onclick="logMood('<?= $label ?>')" title="<?= $label ?>">
            <span><?= $emoji ?></span>
            <small><?= $label ?></small>
          </button>
        <?php endforeach; ?>
      </div>
      <div class="mood-note-wrap">
        <label>Add a note (optional)</label>
        <textarea id="moodNote" placeholder="How was your day?..." rows="3"><?= $todayMood ? htmlspecialchars($todayMood['note']) : '' ?></textarea>
        <button class="save-btn" onclick="saveMoodNote()">Save Note</button>
      </div>
    </div>
  </section>

  <!-- ===== ACTIVITIES ===== -->
  <section id="activities" class="section">
    <div class="section-header">
      <h2 class="section-title">🏃 Activities</h2>
      <button class="add-btn" onclick="openModal('addActivityModal')">+ Log Activity</button>
    </div>
    <div class="card">
      <div id="activitiesList">
        <?php if (empty($activities)): ?>
          <div class="empty-state">No activities logged today. Stay active! 💪</div>
        <?php else: foreach ($activities as $a): ?>
          <div class="activity-item">
            <span class="act-icon">🏃</span>
            <span class="act-name"><?= htmlspecialchars($a['activity_name']) ?></span>
            <span class="act-dur"><?= $a['duration'] ?> min</span>
            <button class="del-btn" onclick="deleteActivity(<?= $a['id'] ?>)">🗑</button>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </section>

  <!-- ===== GOALS ===== -->
  <section id="goals" class="section">
    <div class="section-header">
      <h2 class="section-title">🎯 Goals</h2>
      <button class="add-btn" onclick="openModal('addGoalModal')">+ Add Goal</button>
    </div>
    <div id="goalsList" class="goals-grid">
      <?php if (empty($goals)): ?>
        <div class="empty-state">No active goals. Start your journey! 🚀</div>
      <?php else: foreach ($goals as $g): ?>
        <div class="goal-card" id="goal-<?= $g['id'] ?>">
          <div class="goal-title"><?= htmlspecialchars($g['goal_title']) ?></div>
          <?php if ($g['goal_desc']): ?>
            <div class="goal-desc"><?= htmlspecialchars($g['goal_desc']) ?></div>
          <?php endif; ?>
          <div class="goal-meta">
            <?php if ($g['due_date']): ?>
              <span>📅 <?= $g['due_date'] ?></span>
            <?php endif; ?>
            <span class="goal-status"><?= ucfirst($g['status']) ?></span>
          </div>
          <div class="goal-progress-label">Progress: <?= $g['progress'] ?>%</div>
          <div class="progress-bar">
            <div class="progress-fill" style="width:<?= $g['progress'] ?>%"></div>
          </div>
          <div class="goal-actions">
            <input type="range" min="0" max="100" value="<?= $g['progress'] ?>" class="prog-slider" onchange="updateGoalProgress(<?= $g['id'] ?>, this.value)">
            <button class="done-btn" onclick="completeGoal(<?= $g['id'] ?>)">✅ Done</button>
            <button class="del-btn" onclick="deleteGoal(<?= $g['id'] ?>)">🗑</button>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </section>

  <!-- ===== JOURNAL ===== -->
  <section id="notes" class="section">
    <div class="section-header">
      <h2 class="section-title">📓 Journal</h2>
      <button class="add-btn" onclick="openModal('addNoteModal')">+ New Entry</button>
    </div>
    <div id="notesList" class="notes-grid">
      <?php if (empty($notes)): ?>
        <div class="empty-state">No journal entries yet. Start writing your story! ✍️</div>
      <?php else: foreach ($notes as $n): ?>
        <div class="note-card" id="note-<?= $n['id'] ?>">
          <div class="note-date"><?= $n['note_date'] ?></div>
          <div class="note-title"><?= htmlspecialchars($n['title']) ?></div>
          <div class="note-content"><?= nl2br(htmlspecialchars(substr($n['content'], 0, 150))) ?>...</div>
          <button class="del-btn note-del" onclick="deleteNote(<?= $n['id'] ?>)">🗑 Delete</button>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </section>

  <!-- ===== ANALYTICS ===== -->
  <section id="analytics" class="section">
    <h2 class="section-title">📊 Progress Analytics</h2>
    <p class="section-desc">Your personal growth data from the last 7 days</p>

    <div class="analytics-overview">
      <div class="analy-stat">
        <div class="analy-val"><?= round(array_sum($habitRates) / max(count(array_filter($habitRates)), 1)) ?>%</div>
        <div class="analy-lbl">Avg Habit Rate</div>
      </div>
      <div class="analy-stat">
        <div class="analy-val"><?= array_sum(array_filter($moodScores)) > 0 ? round(array_sum(array_filter($moodScores)) / count(array_filter($moodScores, fn($v) => $v !== null)), 1) : '-' ?>/5</div>
        <div class="analy-lbl">Avg Mood Score</div>
      </div>
      <div class="analy-stat">
        <div class="analy-val"><?= array_sum($activityMins) ?> min</div>
        <div class="analy-lbl">Total Activity</div>
      </div>
    </div>

    <div class="charts-grid">
      <!-- Habit Chart -->
      <div class="chart-card">
        <div class="chart-header">
          <h3>✅ Habit Completion Rate</h3>
          <span class="chart-sub">% of habits completed per day</span>
        </div>
        <div class="chart-wrap">
          <canvas id="habitChart"></canvas>
        </div>
      </div>

      <!-- Mood Chart -->
      <div class="chart-card">
        <div class="chart-header">
          <h3>😊 Mood Trend</h3>
          <span class="chart-sub">Daily mood score (1=Terrible → 5=Amazing)</span>
        </div>
        <div class="chart-wrap">
          <canvas id="moodChart"></canvas>
        </div>
      </div>

      <!-- Activity Chart -->
      <div class="chart-card full-width">
        <div class="chart-header">
          <h3>🏃 Activity Minutes</h3>
          <span class="chart-sub">Total activity minutes per day</span>
        </div>
        <div class="chart-wrap">
          <canvas id="activityChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Progress Bars Section -->
    <div class="card progress-section">
      <h3>🎯 Goals Progress Overview</h3>
      <div id="analyticsGoals">
        <?php if (empty($goals)): ?>
          <div class="empty-state">No active goals to show progress.</div>
        <?php else: foreach ($goals as $g): ?>
          <div class="prog-item">
            <div class="prog-label">
              <span><?= htmlspecialchars($g['goal_title']) ?></span>
              <span class="prog-pct"><?= $g['progress'] ?>%</span>
            </div>
            <div class="progress-bar large">
              <div class="progress-fill animated" style="width:<?= $g['progress'] ?>%" data-width="<?= $g['progress'] ?>"></div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </section>

  <!-- ===== PROFILE ===== -->
  <section id="profile" class="section">
    <h2 class="section-title">👤 My Profile</h2>
    <div id="profileAlert" class="alert-box" style="display:none;"></div>
    <div class="profile-grid">
      <!-- Profile Card -->
      <div class="card profile-info-card">
        <div class="profile-avatar-wrap">
          <div class="profile-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
          <div class="profile-name-display"><?= htmlspecialchars($username) ?></div>
          <div class="profile-email-display"><?= htmlspecialchars($user['email']) ?></div>
          <div class="profile-gender-badge <?= $gender ?>">
            <?= $gender === 'female' ? '♀ Female' : '♂ Male' ?>
          </div>
          <div class="member-since">Member since <?= date('M Y', strtotime($user['created_at'])) ?></div>
        </div>
      </div>

      <!-- Edit Form -->
      <div class="card profile-edit-card">
        <h3>✏️ Edit Profile</h3>
        <form id="profileForm" novalidate>
          <div class="form-row">
            <label>Username</label>
            <div class="iw">
              <span class="ico">👤</span>
              <input type="text" name="username" id="pUsername" value="<?= htmlspecialchars($user['username']) ?>" required>
            </div>
          </div>
          <div class="form-row">
            <label>Email Address</label>
            <div class="iw">
              <span class="ico">✉️</span>
              <input type="email" name="email" id="pEmail" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>
          </div>
          <div class="form-row">
            <label>Date of Birth</label>
            <div class="iw">
              <span class="ico">🎂</span>
              <input type="date" name="dob" id="pDob" value="<?= $user['dob'] ?? '' ?>">
            </div>
          </div>
          <div class="form-row">
            <label>About Me</label>
            <textarea name="bio" id="pBio" rows="3" placeholder="Tell us about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
          </div>
          <hr class="divider">
          <h4>🔒 Change Password</h4>
          <p class="hint">Leave blank to keep current password</p>
          <div class="form-row">
            <label>New Password</label>
            <div class="iw">
              <span class="ico">🔒</span>
              <input type="password" name="new_password" id="pNewPw" placeholder="New password (min. 6 chars)">
            </div>
          </div>
          <div class="form-row">
            <label>Confirm New Password</label>
            <div class="iw">
              <span class="ico">🔒</span>
              <input type="password" name="confirm_password" id="pConfirmPw" placeholder="Repeat new password">
            </div>
          </div>
          <button type="submit" class="save-profile-btn">💾 Save Changes</button>
        </form>
      </div>
    </div>
  </section>

  </div><!-- end content-area -->
</div><!-- end main-wrap -->

<!-- ===== MODALS ===== -->
<!-- Add Habit Modal -->
<div class="modal-overlay" id="addHabitModal">
  <div class="modal">
    <div class="modal-header"><h3>+ Add New Habit</h3><button onclick="closeModal('addHabitModal')">✕</button></div>
    <div class="modal-body">
      <label>Habit Name</label>
      <input type="text" id="habitName" placeholder="e.g., Drink 8 glasses of water" class="modal-input">
    </div>
    <div class="modal-footer">
      <button onclick="closeModal('addHabitModal')" class="modal-cancel">Cancel</button>
      <button onclick="addHabit()" class="modal-save">Add Habit</button>
    </div>
  </div>
</div>

<!-- Add Activity Modal -->
<div class="modal-overlay" id="addActivityModal">
  <div class="modal">
    <div class="modal-header"><h3>+ Log Activity</h3><button onclick="closeModal('addActivityModal')">✕</button></div>
    <div class="modal-body">
      <label>Activity Name</label>
      <input type="text" id="activityName" placeholder="e.g., Morning run" class="modal-input">
      <label style="margin-top:14px;">Duration (minutes)</label>
      <input type="number" id="activityDuration" placeholder="e.g., 30" class="modal-input" min="1">
    </div>
    <div class="modal-footer">
      <button onclick="closeModal('addActivityModal')" class="modal-cancel">Cancel</button>
      <button onclick="addActivity()" class="modal-save">Log Activity</button>
    </div>
  </div>
</div>

<!-- Add Goal Modal -->
<div class="modal-overlay" id="addGoalModal">
  <div class="modal">
    <div class="modal-header"><h3>+ Add New Goal</h3><button onclick="closeModal('addGoalModal')">✕</button></div>
    <div class="modal-body">
      <label>Goal Title</label>
      <input type="text" id="goalTitle" placeholder="e.g., Read 12 books this year" class="modal-input">
      <label style="margin-top:14px;">Description (optional)</label>
      <textarea id="goalDesc" placeholder="Describe your goal..." class="modal-textarea" rows="3"></textarea>
      <label style="margin-top:14px;">Due Date (optional)</label>
      <input type="date" id="goalDue" class="modal-input">
    </div>
    <div class="modal-footer">
      <button onclick="closeModal('addGoalModal')" class="modal-cancel">Cancel</button>
      <button onclick="addGoal()" class="modal-save">Save Goal</button>
    </div>
  </div>
</div>

<!-- Add Note Modal -->
<div class="modal-overlay" id="addNoteModal">
  <div class="modal modal-wide">
    <div class="modal-header"><h3>✍️ New Journal Entry</h3><button onclick="closeModal('addNoteModal')">✕</button></div>
    <div class="modal-body">
      <label>Title</label>
      <input type="text" id="noteTitle" placeholder="Entry title..." class="modal-input">
      <label style="margin-top:14px;">Content</label>
      <textarea id="noteContent" placeholder="Write your thoughts..." class="modal-textarea" rows="6"></textarea>
    </div>
    <div class="modal-footer">
      <button onclick="closeModal('addNoteModal')" class="modal-cancel">Cancel</button>
      <button onclick="addNote()" class="modal-save">Save Entry</button>
    </div>
  </div>
</div>

<script>
// Chart Data
const chartDays  = <?= json_encode($days) ?>;
const habitData  = <?= json_encode($habitRates) ?>;
const moodData   = <?= json_encode($moodScores) ?>;
const actData    = <?= json_encode($activityMins) ?>;
</script>
<script src="js/dashboard.js"></script>
</body>
</html>
