// ========================================================
// SyncUP Compact — 4-Module Core SPA Engine
// ========================================================

let currentUser = null;
let currentPath = 'dashboard';

function isSystemAdmin() {
    return Boolean(currentUser && (currentUser.Is_System_Admin || String(currentUser.Student_ID || '').toLowerCase() === 'admin'));
}

const routes = [
    { path: 'dashboard', name: 'Dashboard', icon: 'layout-dashboard', file: '/pages/dashboard.html' },
    { path: 'courses_students', name: 'Courses & Students', icon: 'graduation-cap', file: '/pages/courses_students.html' },
    { path: 'groups', name: 'Study Groups', icon: 'users-2', file: '/pages/groups.html' },
    { path: 'membership_resources', name: 'Membership & Resources', icon: 'folder-git-2', file: '/pages/membership_resources.html' },
    { path: 'sessions', name: 'Study Sessions', icon: 'calendar-clock', file: '/pages/sessions.html' }
];

function escapeHtml(val) {
    if (val === null || val === undefined) return '';
    return String(val)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

async function openRegisterScreenClean() {
    await apiCall('/api/auth/logout.php');
    currentUser = null;
    showLoginScreen();
    toggleAuthForm(true);
}

document.addEventListener('DOMContentLoaded', async () => {
    initTheme();
    lucide.createIcons();

    if (window.location.hash === '#register') {
        await openRegisterScreenClean();
        return;
    }

    const session = await apiCall('/api/auth/session.php');
    if (session.success) {
        currentUser = session.user;
        showDashboard();
    } else {
        showLoginScreen();
        toggleAuthForm(false);
    }
});

window.addEventListener('hashchange', async () => {
    if (window.location.hash === '#register') {
        await openRegisterScreenClean();
    }
});

// ==================== AUTH ====================
function showLoginScreen() {
    document.getElementById('login-screen').classList.remove('hidden');
    document.getElementById('dashboard-shell').classList.add('hidden');

    const loginForm = document.getElementById('login-form');
    loginForm.onsubmit = async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('login-error');
        const btn = document.getElementById('login-btn');
        errBox.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Signing in...';

        const fd = new FormData();
        fd.append('student_id', document.getElementById('login-id').value.trim());
        fd.append('password', document.getElementById('login-pass').value);

        const data = await apiCall('/api/auth/login.php', { method: 'POST', body: fd });
        btn.disabled = false;
        btn.textContent = 'Sign In';

        if (data.success) {
            currentUser = data.user;
            showDashboard();
        } else {
            errBox.textContent = data.message || 'Login failed';
            errBox.classList.remove('hidden');
        }
    };

    const regForm = document.getElementById('register-form');
    regForm.onsubmit = async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('register-error');
        const btn = document.getElementById('register-btn');
        errBox.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Creating Account...';

        const fd = new FormData();
        fd.append('student_id', document.getElementById('reg-id').value.trim());
        fd.append('fname', document.getElementById('reg-fname').value.trim());
        fd.append('lname', document.getElementById('reg-lname').value.trim());
        fd.append('email', document.getElementById('reg-email').value.trim());
        fd.append('phone', document.getElementById('reg-phone').value.trim());
        fd.append('password', document.getElementById('reg-pass').value);

        const data = await apiCall('/api/auth/register.php', { method: 'POST', body: fd });
        btn.disabled = false;
        btn.textContent = 'Create Account';

        if (data.success) {
            currentUser = data.user;
            showToast('Welcome to SyncUP!', 'success');
            showDashboard();
        } else {
            errBox.textContent = data.message || 'Registration failed';
            errBox.classList.remove('hidden');
        }
    };
}

function toggleAuthForm(showRegister) {
    const loginBox = document.getElementById('login-form-container');
    const regBox = document.getElementById('register-form-container');
    if (showRegister) {
        loginBox.classList.add('hidden');
        regBox.classList.remove('hidden');
    } else {
        regBox.classList.add('hidden');
        loginBox.classList.remove('hidden');
    }
}

async function handleLogout() {
    await apiCall('/api/auth/logout.php');
    currentUser = null;
    window.location.hash = '';
    showLoginScreen();
    toggleAuthForm(false);
}

// ==================== DASHBOARD SHELL ====================
function showDashboard() {
    document.getElementById('login-screen').classList.add('hidden');
    document.getElementById('dashboard-shell').classList.remove('hidden');

    updateUserUI();
    renderSidebar();
    setupUserMenu();
    setupProfileForm();

    const hash = window.location.hash.replace('#', '');
    if (hash && routes.some(r => r.path === hash)) {
        currentPath = hash;
    } else {
        currentPath = 'dashboard';
    }
    loadPage(currentPath);
}

function updateUserUI() {
    if (!currentUser) return;
    const sysAdmin = isSystemAdmin();
    const initials = ((currentUser.FName?.[0] || '') + (currentUser.LName?.[0] || '')).toUpperCase() || 'ST';
    const avatarEl = document.getElementById('user-avatar');
    avatarEl.textContent = initials;
    avatarEl.classList.toggle('bg-amber-600', sysAdmin);
    avatarEl.classList.toggle('bg-blue-600', !sysAdmin);
    document.getElementById('user-display-name').textContent = currentUser.Full_Name;
    document.getElementById('dropdown-name').textContent = currentUser.Full_Name;
    document.getElementById('dropdown-email').textContent = currentUser.Email;
    document.getElementById('dropdown-id').textContent = 'ID: ' + currentUser.Student_ID;
    const headerBadge = document.getElementById('user-admin-badge');
    const dropdownBadge = document.getElementById('dropdown-admin-badge');
    if (headerBadge) headerBadge.classList.toggle('hidden', !sysAdmin);
    if (dropdownBadge) dropdownBadge.classList.toggle('hidden', !sysAdmin);
}

function setupUserMenu() {
    const btn = document.getElementById('user-menu-btn');
    const dropdown = document.getElementById('user-dropdown');
    btn.onclick = (e) => {
        e.stopPropagation();
        dropdown.classList.toggle('hidden');
    };
    document.addEventListener('click', () => dropdown.classList.add('hidden'));
    dropdown.onclick = (e) => e.stopPropagation();
}

function openProfileEditor() {
    document.getElementById('user-dropdown').classList.add('hidden');
    document.getElementById('profile-id').value = currentUser.Student_ID;
    document.getElementById('profile-fname').value = currentUser.FName || '';
    document.getElementById('profile-lname').value = currentUser.LName || '';
    document.getElementById('profile-email').value = currentUser.Email || '';
    document.getElementById('profile-phone').value = currentUser.Phone || '';
    document.getElementById('profile-password').value = '';
    document.getElementById('profile-modal').classList.remove('hidden');
    lucide.createIcons();
}

function setupProfileForm() {
    const form = document.getElementById('profile-form');
    form.onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('fname', document.getElementById('profile-fname').value.trim());
        fd.append('lname', document.getElementById('profile-lname').value.trim());
        fd.append('email', document.getElementById('profile-email').value.trim());
        fd.append('phone', document.getElementById('profile-phone').value.trim());
        const pw = document.getElementById('profile-password').value;
        if (pw) fd.append('new_password', pw);

        const data = await apiCall('/api/auth/update_profile.php', { method: 'POST', body: fd });
        if (data.success) {
            currentUser = data.user;
            updateUserUI();
            document.getElementById('profile-modal').classList.add('hidden');
            showToast('Profile updated', 'success');
        } else {
            showToast(data.message || 'Update failed', 'error');
        }
    };
}

// ==================== THEME ====================
function initTheme() {
    const btn = document.getElementById('theme-toggle');
    const darkIcon = document.getElementById('theme-icon-dark');
    const lightIcon = document.getElementById('theme-icon-light');

    if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
        lightIcon.classList.remove('hidden');
    } else {
        document.documentElement.classList.remove('dark');
        darkIcon.classList.remove('hidden');
    }

    btn.addEventListener('click', () => {
        darkIcon.classList.toggle('hidden');
        lightIcon.classList.toggle('hidden');
        if (document.documentElement.classList.contains('dark')) {
            document.documentElement.classList.remove('dark');
            localStorage.theme = 'light';
        } else {
            document.documentElement.classList.add('dark');
            localStorage.theme = 'dark';
        }
    });
}

// ==================== ROUTING ====================
function renderSidebar() {
    const nav = document.getElementById('sidebar-nav');
    nav.innerHTML = routes.map(route => `
        <a href="#${route.path}"
           onclick="event.preventDefault(); loadPage('${route.path}')"
           class="nav-link flex items-center justify-between px-3.5 py-2.5 text-sm font-medium rounded-lg transition-colors ${currentPath === route.path ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/60'}"
           data-path="${route.path}">
            <span class="flex items-center">
                <i data-lucide="${route.icon}" class="w-4 h-4 mr-3 flex-shrink-0"></i>
                <span>${route.name}</span>
            </span>
        </a>
    `).join('');
    lucide.createIcons();
}

async function loadPage(path) {
    currentPath = path;
    window.location.hash = path;
    const route = routes.find(r => r.path === path) || routes[0];
    document.getElementById('page-title').innerText = route.name;

    document.querySelectorAll('.nav-link').forEach(link => {
        const active = link.getAttribute('data-path') === path;
        link.className = `nav-link flex items-center justify-between px-3.5 py-2.5 text-sm font-medium rounded-lg transition-colors ${active ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/60'}`;
    });

    const loader = document.getElementById('loader');
    const view = document.getElementById('app-view');
    loader.classList.remove('hidden');

    try {
        const response = await fetch(route.file);
        if (!response.ok) throw new Error('Page not found');
        view.innerHTML = await response.text();
        lucide.createIcons();

        const scripts = view.querySelectorAll('script');
        scripts.forEach(script => {
            const newScript = document.createElement('script');
            newScript.textContent = script.textContent;
            document.body.appendChild(newScript);
            document.body.removeChild(newScript);
        });
    } catch (err) {
        view.innerHTML = `<div class="p-4 text-red-600 bg-red-50 dark:bg-red-900/20 rounded-xl border border-red-200 dark:border-red-800">Failed to load page: ${escapeHtml(err.message)}</div>`;
    } finally {
        loader.classList.add('hidden');
    }
}

// ==================== API & UI HELPERS ====================
async function apiCall(endpoint, options = {}) {
    try {
        const response = await fetch(endpoint, options);
        return await response.json();
    } catch (err) {
        return { success: false, message: 'Network error or invalid JSON response' };
    }
}

async function handleFormSubmit(event, endpoint, onSuccess) {
    event.preventDefault();
    const form = event.target;
    const fd = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = 'Saving...';
    submitBtn.disabled = true;

    const data = await apiCall(endpoint, { method: 'POST', body: fd });
    submitBtn.innerHTML = originalText;
    submitBtn.disabled = false;

    if (data.success) {
        showToast(data.message || 'Saved successfully', 'success');
        form.reset();
        if (onSuccess) onSuccess(data);
    } else {
        showToast(data.message || 'Operation failed', 'error');
    }
}

function formatSessionDateTime(dateStr, timeStr) {
    if (!dateStr) return '—';
    const parts = String(dateStr).split('-').map(Number);
    let formattedDate = escapeHtml(dateStr);
    if (parts.length === 3 && !parts.some(Number.isNaN)) {
        const dt = new Date(parts[0], parts[1] - 1, parts[2]);
        formattedDate = dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }
    if (!timeStr) return formattedDate;
    const tParts = String(timeStr).split(':').map(Number);
    if (tParts.length >= 2 && !Number.isNaN(tParts[0]) && !Number.isNaN(tParts[1])) {
        const hours24 = tParts[0];
        const mins = String(tParts[1]).padStart(2, '0');
        const period = hours24 >= 12 ? 'PM' : 'AM';
        const hours12 = hours24 % 12 || 12;
        return `${formattedDate} • ${hours12}:${mins} ${period}`;
    }
    return `${formattedDate} • ${escapeHtml(String(timeStr).slice(0, 5))}`;
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    const styles = type === 'success'
        ? 'bg-emerald-50 dark:bg-emerald-900/30 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300'
        : 'bg-red-50 dark:bg-red-900/30 border-red-200 dark:border-red-800 text-red-800 dark:text-red-300';
    const icon = type === 'success' ? 'check-circle' : 'alert-circle';

    toast.className = `flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg border text-sm max-w-sm ${styles}`;
    toast.innerHTML = `
        <i data-lucide="${icon}" class="w-4 h-4 flex-shrink-0"></i>
        <span class="flex-1">${escapeHtml(message)}</span>
        <button onclick="this.parentElement.remove()" class="opacity-60 hover:opacity-100"><i data-lucide="x" class="w-4 h-4"></i></button>
    `;
    container.appendChild(toast);
    lucide.createIcons({ root: toast });
    setTimeout(() => toast.remove(), 3500);
}

function customConfirm(message) {
    return new Promise((resolve) => {
        const id = 'confirm-modal-' + Date.now();
        document.body.insertAdjacentHTML('beforeend', `
            <div id="${id}" class="fixed inset-0 bg-gray-900/75 flex items-center justify-center z-[130] p-4">
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl w-full max-w-sm p-6 text-center">
                    <i data-lucide="alert-triangle" class="w-10 h-10 text-amber-500 mx-auto mb-3"></i>
                    <p class="text-sm font-medium text-gray-800 dark:text-gray-100 mb-5">${escapeHtml(message)}</p>
                    <div class="flex justify-center gap-3">
                        <button id="${id}-no" class="px-4 py-2 text-sm font-medium bg-gray-100 dark:bg-gray-700 rounded-lg">Cancel</button>
                        <button id="${id}-yes" class="px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Confirm</button>
                    </div>
                </div>
            </div>
        `);
        lucide.createIcons();
        document.getElementById(`${id}-no`).onclick = () => { document.getElementById(id).remove(); resolve(false); };
        document.getElementById(`${id}-yes`).onclick = () => { document.getElementById(id).remove(); resolve(true); };
    });
}
