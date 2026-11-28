/* Know Your Place Parking - frontend logic */
(() => {
  'use strict';

  const API = 'api/';  // the PHP files live in the api/ folder
  const REFRESH_MS = 5000;
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  // ---------- session storage ----------
  const session = {
    get user() {
      try { return JSON.parse(localStorage.getItem('kypp_user')); } catch { return null; }
    },
    save(user) {
      localStorage.setItem('kypp_user', JSON.stringify(user));
    },
    clear() {
      localStorage.removeItem('kypp_user');
    },
  };

  // ---------- API helper ----------
  async function api(path, { method = 'GET', body } = {}) {
    const headers = { 'Content-Type': 'application/json' };
    let res;
    try {
      res = await fetch(API + path, { method, headers, body: body ? JSON.stringify(body) : undefined });
    } catch {
      throw new Error('Cannot reach the server. Check that the backend is running.');
    }
    let data = {};
    try { data = await res.json(); } catch { /* empty body */ }
    if (!res.ok) {
      const err = new Error(data.error || 'Something went wrong. Try again.');
      err.status = res.status;
      throw err;
    }
    return data;
  }

  function setMessage(el, text, kind) {
    el.textContent = text || '';
    el.classList.toggle('error', kind === 'error');
    el.classList.toggle('ok', kind === 'ok');
  }

  // ---------- router ----------
  const views = $$('.view');
  let refreshTimer = null;

  function show(name) {
    clearInterval(refreshTimer);
    refreshTimer = null;
    views.forEach((v) => { v.hidden = v.dataset.view !== name; });
    window.scrollTo(0, 0);
  }

  function go(hash) { location.hash = hash; }

  function route() {
    const [page, arg] = location.hash.replace(/^#\/?/, '').split('/');
    const user = session.user;
    const loggedIn = Boolean(user);

    switch (page) {
      case 'login':
        return showLogin(arg === 'admin' ? 'admin' : 'user');
      case 'search':
        if (!loggedIn) return go('#/');
        return showSearch();
      case 'establishment':
        if (!loggedIn) return go('#/');
        return showEstablishment(Number(arg));
      case 'admin':
        if (!loggedIn || user.role !== 'admin') return go('#/');
        return showAdmin();
      default:
        return showLanding();
    }
  }

  // ---------- landing ----------
  function showLanding() {
    show('landing');
  }

  // ---------- login / sign up ----------
  const loginForm = $('#login-form');
  const loginTitle = $('#login-title');
  const loginMessage = $('#login-message');
  const loginSubmit = $('#login-submit');
  const loginToggle = $('#login-toggle');
  const adminFields = $('#signup-admin-fields');
  let loginRole = 'user';
  let signupMode = false;

  function renderLoginMode() {
    loginTitle.textContent = signupMode ? 'SIGN UP' : 'LOG IN';
    loginSubmit.textContent = signupMode ? 'CREATE ACCOUNT' : 'LOG IN';
    loginToggle.textContent = signupMode ? 'LOG IN' : 'SIGN UP';
    adminFields.hidden = !(signupMode && loginRole === 'admin');
    $('#login-password').autocomplete = signupMode ? 'new-password' : 'current-password';
    setMessage(loginMessage, '');
  }

  function showLogin(role) {
    if (session.user) {
      return go(session.user.role === 'admin' ? '#/admin' : '#/search');
    }
    loginRole = role;
    signupMode = false;
    loginForm.reset();
    renderLoginMode();
    show('login');
    $('#login-name').focus();
  }

  loginToggle.addEventListener('click', () => {
    signupMode = !signupMode;
    renderLoginMode();
  });

  loginForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const name = $('#login-name').value.trim();
    const password = $('#login-password').value;
    if (!name || !password) return setMessage(loginMessage, 'Enter your name and password.', 'error');

    const body = { name, password, role: loginRole };
    if (signupMode && loginRole === 'admin') {
      body.establishmentName = $('#signup-establishment').value.trim();
      const spaces = $('#signup-spaces').value;
      body.totalSpaces = spaces === '' ? null : Number(spaces);
    }

    loginSubmit.disabled = true;
    try {
      const data = await api(signupMode ? 'signup.php' : 'login.php', { method: 'POST', body });
      session.save(data.user);
      go(data.user.role === 'admin' ? '#/admin' : '#/search');
    } catch (err) {
      setMessage(loginMessage, err.message, 'error');
    } finally {
      loginSubmit.disabled = false;
    }
  });

  // ---------- log out ----------
  $$('.js-logout').forEach((btn) => btn.addEventListener('click', async () => {
    try { await api('logout.php', { method: 'POST' }); } catch { /* ignore */ }
    session.clear();
    go('#/');
  }));

  function handleAuthError(err) {
    if (err.status === 401) {
      session.clear();
      go('#/');
      return true;
    }
    return false;
  }

  // ---------- search ----------
  const searchInput = $('#search-input');
  const searchResults = $('#search-results');
  const searchMessage = $('#search-message');
  let searchTimer = null;
  let searchSeq = 0;

  function showSearch() {
    show('search');
    searchInput.value = '';
    runSearch();
    searchInput.focus();
  }

  async function runSearch() {
    const seq = ++searchSeq;
    try {
      const data = await api('establishments.php?q=' + encodeURIComponent(searchInput.value.trim()));
      if (seq !== searchSeq) return;
      renderResults(data.establishments);
    } catch (err) {
      if (!handleAuthError(err)) setMessage(searchMessage, err.message, 'error');
    }
  }

  function renderResults(list) {
    searchResults.replaceChildren();
    setMessage(searchMessage, list.length ? '' : 'No establishment found. Try another name.');
    list.forEach((est) => {
      const li = document.createElement('li');
      const a = document.createElement('a');
      a.href = '#/establishment/' + est.id;
      const name = document.createElement('span');
      name.textContent = est.name;
      const open = document.createElement('span');
      open.className = 'open';
      open.textContent = est.available + ' open';
      a.append(name, open);
      li.append(a);
      searchResults.append(li);
    });
  }

  searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(runSearch, 200);
  });
  $('#search-form').addEventListener('submit', (event) => {
    event.preventDefault();
    const first = $('a', searchResults);
    if (first) first.click();
  });

  // Voice search (Chrome, Edge, Safari)
  const mic = $('#mic-btn');
  const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (Recognition) {
    mic.hidden = false;
    mic.addEventListener('click', () => {
      const rec = new Recognition();
      rec.lang = 'en-US';
      rec.interimResults = false;
      mic.classList.add('listening');
      rec.onresult = (e) => {
        searchInput.value = e.results[0][0].transcript.replace(/[.!?]+$/, '');
        runSearch();
      };
      rec.onerror = () => setMessage(searchMessage, 'Voice search did not work. Type the name instead.', 'error');
      rec.onend = () => mic.classList.remove('listening');
      rec.start();
    });
  }

  // ---------- establishment (user view) ----------
  async function showEstablishment(id) {
    if (!Number.isInteger(id) || id < 1) return go('#/search');
    show('establishment');
    const message = $('#est-message');
    setMessage(message, '');

    async function load() {
      try {
        const { establishment } = await api('establishments.php?id=' + id);
        $('#est-name').textContent = establishment.name;
        $('#est-available').textContent = establishment.available;
        $('#est-occupied').textContent = establishment.occupied;
        $('#est-updated').textContent = 'Last updated ' + new Date(establishment.updatedAt).toLocaleString();
        setMessage(message, '');
      } catch (err) {
        if (handleAuthError(err)) return;
        if (err.status === 404) return go('#/search');
        setMessage(message, err.message, 'error');
      }
    }
    await load();
    refreshTimer = setInterval(load, REFRESH_MS);
  }

  // ---------- company admin ----------
  const adminState = { id: null, available: 0, occupied: 0 };
  const adminMessage = $('#admin-message');

  function renderAdminCounts() {
    $('#admin-available').textContent = adminState.available;
    $('#admin-occupied').textContent = adminState.occupied;
  }

  async function showAdmin() {
    show('admin');
    setMessage(adminMessage, '');
    const id = session.user.establishmentId;
    if (!id) return setMessage(adminMessage, 'This account has no establishment yet.', 'error');
    try {
      const { establishment } = await api('establishments.php?id=' + id);
      adminState.id = establishment.id;
      adminState.available = establishment.available;
      adminState.occupied = establishment.occupied;
      $('#admin-name').textContent = establishment.name;
      renderAdminCounts();
    } catch (err) {
      if (!handleAuthError(err)) setMessage(adminMessage, err.message, 'error');
    }
  }

  $$('.step').forEach((btn) => btn.addEventListener('click', () => {
    const field = btn.dataset.field;
    adminState[field] = Math.max(0, adminState[field] + Number(btn.dataset.delta));
    renderAdminCounts();
    setMessage(adminMessage, 'Changes not saved yet.');
  }));

  $('#admin-save').addEventListener('click', async (event) => {
    const btn = event.currentTarget;
    btn.disabled = true;
    try {
      const { establishment } = await api('update.php', {
        method: 'POST',
        body: { id: adminState.id, available: adminState.available, occupied: adminState.occupied },
      });
      adminState.available = establishment.available;
      adminState.occupied = establishment.occupied;
      renderAdminCounts();
      setMessage(adminMessage, 'Update saved. Users now see these numbers.', 'ok');
    } catch (err) {
      if (!handleAuthError(err)) setMessage(adminMessage, err.message, 'error');
    } finally {
      btn.disabled = false;
    }
  });

  // ---------- start ----------
  window.addEventListener('hashchange', route);
  route();
})();
