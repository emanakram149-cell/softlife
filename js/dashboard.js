// ============================================
// SoftLife – Dashboard JavaScript
// ============================================

document.addEventListener('DOMContentLoaded', function () {
    // ---- Sidebar Navigation ----
    const navItems = document.querySelectorAll('.nav-item');
    const sections = document.querySelectorAll('.section');
    const topbarTitle = document.getElementById('topbarTitle');
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.getElementById('menuBtn');
    const sidebarClose = document.getElementById('sidebarClose');

    const sectionTitles = {
        overview: 'Dashboard',
        habits: 'Habits Tracker',
        mood: 'Mood Log',
        activities: 'Activities',
        goals: 'Goals',
        notes: 'Journal',
        analytics: 'Progress Analytics',
        profile: 'My Profile'
    };

    navItems.forEach(item => {
        item.addEventListener('click', function (e) {
            e.preventDefault();
            const target = this.dataset.section;
            navItems.forEach(n => n.classList.remove('active'));
            sections.forEach(s => s.classList.remove('active'));
            this.classList.add('active');
            const sec = document.getElementById(target);
            if (sec) sec.classList.add('active');
            topbarTitle.textContent = sectionTitles[target] || 'Dashboard';
            // On mobile, close sidebar
            if (window.innerWidth <= 900) sidebar.classList.remove('open');
            // Render charts when analytics section is opened
            if (target === 'analytics') renderCharts();
        });
    });

    menuBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
    sidebarClose.addEventListener('click', () => sidebar.classList.remove('open'));

    // ---- Charts ----
    let chartsRendered = false;
    function renderCharts() {
        if (chartsRendered) return;
        chartsRendered = true;

        const isPrimary = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim();
        const gender = document.body.dataset.gender;
        const color = gender === 'female' ? '#e91e8c' : '#2ecc71';
        const colorLight = gender === 'female' ? 'rgba(233,30,140,0.15)' : 'rgba(46,204,113,0.15)';

        const fontOpts = { family: 'Nunito', size: 12 };

        // Habit Chart
        const hCtx = document.getElementById('habitChart').getContext('2d');
        new Chart(hCtx, {
            type: 'bar',
            data: {
                labels: chartDays,
                datasets: [{
                    label: 'Habit Completion %',
                    data: habitData,
                    backgroundColor: colorLight,
                    borderColor: color,
                    borderWidth: 2,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%', font: fontOpts }, grid: { color: 'rgba(0,0,0,0.05)' } },
                    x: { ticks: { font: fontOpts }, grid: { display: false } }
                }
            }
        });

        // Mood Chart
        const mCtx = document.getElementById('moodChart').getContext('2d');
        new Chart(mCtx, {
            type: 'line',
            data: {
                labels: chartDays,
                datasets: [{
                    label: 'Mood Score',
                    data: moodData,
                    borderColor: color,
                    backgroundColor: colorLight,
                    borderWidth: 2.5,
                    pointBackgroundColor: color,
                    pointRadius: 5,
                    fill: true,
                    tension: 0.4,
                    spanGaps: true
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, max: 5, ticks: { stepSize: 1, font: fontOpts }, grid: { color: 'rgba(0,0,0,0.05)' } },
                    x: { ticks: { font: fontOpts }, grid: { display: false } }
                }
            }
        });

        // Activity Chart
        const aCtx = document.getElementById('activityChart').getContext('2d');
        new Chart(aCtx, {
            type: 'bar',
            data: {
                labels: chartDays,
                datasets: [{
                    label: 'Activity Minutes',
                    data: actData,
                    backgroundColor: colorLight,
                    borderColor: color,
                    borderWidth: 2,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: v => v + ' min', font: fontOpts }, grid: { color: 'rgba(0,0,0,0.05)' } },
                    x: { ticks: { font: fontOpts }, grid: { display: false } }
                }
            }
        });
    }

    // ---- Modals ----
    window.openModal = (id) => {
        const m = document.getElementById(id);
        if (m) m.classList.add('open');
    };
    window.closeModal = (id) => {
        const m = document.getElementById(id);
        if (m) m.classList.remove('open');
    };
    // Close modal on overlay click
    document.querySelectorAll('.modal-overlay').forEach(o => {
        o.addEventListener('click', function (e) {
            if (e.target === this) this.classList.remove('open');
        });
    });

    // ---- Habits ----
    window.addHabit = async function () {
        const name = document.getElementById('habitName').value.trim();
        if (!name) { alert('Please enter a habit name.'); return; }
        const fd = new FormData();
        fd.append('action', 'add');
        fd.append('habit_name', name);
        const data = await apiPost('api/habits.php', fd);
        if (data.success) {
            closeModal('addHabitModal');
            document.getElementById('habitName').value = '';
            addHabitToUI(data.id, name);
        } else { alert(data.message || 'Error adding habit.'); }
    };

    function addHabitToUI(id, name) {
        const list = document.getElementById('habitsList');
        const empty = list.querySelector('.empty-state');
        if (empty) empty.remove();
        const div = document.createElement('div');
        div.className = 'habit-item';
        div.id = 'habit-' + id;
        div.innerHTML = `<button class="habit-check" onclick="toggleHabit(${id},1)">⬜</button>
                         <span class="habit-name">${escapeHtml(name)}</span>
                         <button class="del-btn" onclick="deleteHabit(${id})">🗑</button>`;
        list.appendChild(div);
    }

    window.toggleHabit = async function (id, completed) {
        const fd = new FormData();
        fd.append('action', 'toggle');
        fd.append('id', id);
        fd.append('completed', completed);
        const data = await apiPost('api/habits.php', fd);
        if (data.success) {
            const item = document.getElementById('habit-' + id);
            const btn = item.querySelector('.habit-check');
            if (completed == 1) {
                item.classList.add('done');
                btn.textContent = '✅';
                btn.setAttribute('onclick', `toggleHabit(${id},0)`);
            } else {
                item.classList.remove('done');
                btn.textContent = '⬜';
                btn.setAttribute('onclick', `toggleHabit(${id},1)`);
            }
        }
    };

    window.deleteHabit = async function (id) {
        if (!confirm('Delete this habit?')) return;
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', id);
        const data = await apiPost('api/habits.php', fd);
        if (data.success) document.getElementById('habit-' + id)?.remove();
    };

    // ---- Mood ----
    window.logMood = async function (mood) {
        const fd = new FormData();
        fd.append('mood', mood);
        fd.append('note', document.getElementById('moodNote').value);
        const data = await apiPost('api/mood.php', fd);
        if (data.success) {
            document.querySelectorAll('.mood-opt').forEach(b => b.classList.remove('selected'));
            document.querySelector(`[onclick="logMood('${mood}')"]`)?.classList.add('selected');
        }
    };

    window.saveMoodNote = async function () {
        const sel = document.querySelector('.mood-opt.selected');
        if (!sel) { alert('Please select a mood first.'); return; }
        const mood = sel.title;
        const fd = new FormData();
        fd.append('mood', mood);
        fd.append('note', document.getElementById('moodNote').value);
        const data = await apiPost('api/mood.php', fd);
        if (data.success) showToast('Mood note saved! 😊');
    };

    // ---- Activities ----
    window.addActivity = async function () {
        const name = document.getElementById('activityName').value.trim();
        const dur = parseInt(document.getElementById('activityDuration').value) || 0;
        if (!name) { alert('Please enter an activity name.'); return; }
        const fd = new FormData();
        fd.append('action', 'add');
        fd.append('activity_name', name);
        fd.append('duration', dur);
        const data = await apiPost('api/activities.php', fd);
        if (data.success) {
            closeModal('addActivityModal');
            document.getElementById('activityName').value = '';
            document.getElementById('activityDuration').value = '';
            addActivityToUI(data.id, name, dur);
        } else { alert(data.message || 'Error.'); }
    };

    function addActivityToUI(id, name, dur) {
        const list = document.getElementById('activitiesList');
        const empty = list.querySelector('.empty-state');
        if (empty) empty.remove();
        const div = document.createElement('div');
        div.className = 'activity-item';
        div.id = 'act-' + id;
        div.innerHTML = `<span class="act-icon">🏃</span>
                         <span class="act-name">${escapeHtml(name)}</span>
                         <span class="act-dur">${dur} min</span>
                         <button class="del-btn" onclick="deleteActivity(${id})">🗑</button>`;
        list.appendChild(div);
    }

    window.deleteActivity = async function (id) {
        if (!confirm('Delete this activity?')) return;
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', id);
        const data = await apiPost('api/activities.php', fd);
        if (data.success) document.getElementById('act-' + id)?.remove();
    };

    // ---- Goals ----
    window.addGoal = async function () {
        const title = document.getElementById('goalTitle').value.trim();
        const desc = document.getElementById('goalDesc').value.trim();
        const due = document.getElementById('goalDue').value;
        if (!title) { alert('Please enter a goal title.'); return; }
        const fd = new FormData();
        fd.append('action', 'add');
        fd.append('goal_title', title);
        fd.append('goal_desc', desc);
        fd.append('due_date', due);
        const data = await apiPost('api/goals.php', fd);
        if (data.success) {
            closeModal('addGoalModal');
            document.getElementById('goalTitle').value = '';
            document.getElementById('goalDesc').value = '';
            document.getElementById('goalDue').value = '';
            location.reload();
        } else { alert(data.message || 'Error.'); }
    };

    window.updateGoalProgress = async function (id, progress) {
        const label = document.querySelector(`#goal-${id} .goal-progress-label`);
        if (label) label.textContent = `Progress: ${progress}%`;
        const fill = document.querySelector(`#goal-${id} .progress-fill`);
        if (fill) fill.style.width = progress + '%';
        const fd = new FormData();
        fd.append('action', 'update_progress');
        fd.append('id', id);
        fd.append('progress', progress);
        await apiPost('api/goals.php', fd);
    };

    window.completeGoal = async function (id) {
        if (!confirm('Mark this goal as completed?')) return;
        const fd = new FormData();
        fd.append('action', 'complete');
        fd.append('id', id);
        const data = await apiPost('api/goals.php', fd);
        if (data.success) document.getElementById('goal-' + id)?.remove();
    };

    window.deleteGoal = async function (id) {
        if (!confirm('Delete this goal?')) return;
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', id);
        const data = await apiPost('api/goals.php', fd);
        if (data.success) document.getElementById('goal-' + id)?.remove();
    };

    // ---- Notes ----
    window.addNote = async function () {
        const title = document.getElementById('noteTitle').value.trim();
        const content = document.getElementById('noteContent').value.trim();
        if (!title || !content) { alert('Please fill in title and content.'); return; }
        const fd = new FormData();
        fd.append('action', 'add');
        fd.append('title', title);
        fd.append('content', content);
        const data = await apiPost('api/notes.php', fd);
        if (data.success) {
            closeModal('addNoteModal');
            location.reload();
        } else { alert(data.message || 'Error.'); }
    };

    window.deleteNote = async function (id) {
        if (!confirm('Delete this journal entry?')) return;
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', id);
        const data = await apiPost('api/notes.php', fd);
        if (data.success) document.getElementById('note-' + id)?.remove();
    };

    // ---- Profile ----
    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const newPw = document.getElementById('pNewPw').value;
            const confirmPw = document.getElementById('pConfirmPw').value;
            if (newPw && newPw !== confirmPw) {
                showProfileAlert('❌ Passwords do not match.', 'error');
                return;
            }
            if (newPw && newPw.length < 6) {
                showProfileAlert('❌ Password must be at least 6 characters.', 'error');
                return;
            }
            const fd = new FormData(profileForm);
            const data = await apiPost('api/update_profile.php', fd);
            if (data.success) {
                showProfileAlert('✅ Profile updated successfully!', 'success');
                // Update displayed name
                if (data.username) {
                    document.querySelectorAll('.u-name, .profile-name-display').forEach(el => el.textContent = data.username);
                    document.querySelector('.profile-avatar').textContent = data.username.charAt(0).toUpperCase();
                }
            } else {
                showProfileAlert('❌ ' + (data.message || 'Update failed.'), 'error');
            }
        });
    }

    function showProfileAlert(msg, type) {
        const box = document.getElementById('profileAlert');
        box.textContent = msg;
        box.className = 'alert-box ' + type;
        box.style.display = 'block';
        setTimeout(() => { box.style.display = 'none'; }, 4000);
    }

    // ---- Helpers ----
    async function apiPost(url, formData) {
        try {
            const res = await fetch(url, { method: 'POST', body: formData });
            return await res.json();
        } catch (err) {
            return { success: false, message: 'Network error.' };
        }
    }

    function escapeHtml(str) {
        return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    function showToast(msg) {
        const t = document.createElement('div');
        t.textContent = msg;
        t.style.cssText = 'position:fixed;bottom:24px;right:24px;background:var(--primary);color:#fff;padding:12px 20px;border-radius:12px;font-weight:700;font-size:.9rem;z-index:9999;box-shadow:0 8px 24px rgba(0,0,0,.15);animation:slideUp .3s ease';
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 3000);
    }
});
