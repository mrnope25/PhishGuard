/* Step-by-step registration wizard */
(function () {
  'use strict';
  const form = document.getElementById('regForm');
  if (!form) return;
  const V = window.PGV;
  const $ = id => document.getElementById(id);
  const val = n => { const el = form.elements[n]; return el ? (el.type === 'password' ? el.value : el.value.trim()) : ''; };

  const TOTAL = form.querySelectorAll('.step').length;
  const FIELDS = {
    1: ['id_number', 'first_name', 'middle_name', 'family_name', 'name_ext', 'name_ext_other', 'birthdate'],
    2: ['purok', 'barangay', 'city', 'province', 'country', 'zip'],
    3: ['email', 'username', 'password', 'password2'],
    4: ['phone', 'account_type', 'scam_channel', 'purpose'],
    5: ['q1', 'a1', 'q2', 'a2', 'q3', 'a3'],
    6: ['captcha', 'consent']
  };
  const stepOf = n => { for (const s in FIELDS) if (FIELDS[s].includes(n)) return +s; return 0; };
  let cur = 1;
  const touched = new Set();
  const taken = {};            // field -> {value, msg} from the live availability check

  /* ------------------------------------------------ errors under each field */
  function errEl(n) { return form.querySelector('.err[data-err="' + n + '"]'); }
  function setErr(n, msg) {
    const e = errEl(n); if (e) e.textContent = msg || '';
    const el = form.elements[n];
    if (el && el.type !== 'checkbox' && !el.readOnly) { el.classList.toggle('invalid', !!msg); el.classList.toggle('valid', !msg && el.value !== ''); }
  }

  /* ------------------------------------------------ one rule per field */
  function check(n) {
    const v = val(n);
    let m = null;
    switch (n) {
      case 'id_number': m = V.idNumber(v); break;
      case 'first_name': m = V.name(v, 'First Name'); break;
      case 'middle_name': m = V.name(v, 'Middle Name', false); break;
      case 'family_name': m = V.name(v, 'Family Name'); break;
      case 'name_ext': { const r = V.nameExt(v, val('name_ext_other')); m = r.field === 'name_ext' ? r.err : null; break; }
      case 'name_ext_other': { const r = V.nameExt(val('name_ext'), v); m = r.field === 'name_ext_other' ? r.err : null; break; }
      case 'birthdate': m = V.birthdate(v).err; break;
      case 'purok': m = V.street(v); break;
      case 'barangay': m = V.place(v, 'Barangay'); break;
      case 'city': m = V.place(v, 'Municipality/City'); break;
      case 'province': m = V.place(v, 'Province'); break;
      case 'country': m = V.place(v, 'Country'); break;
      case 'zip': m = V.zip(v); break;
      case 'email': m = V.email(v.toLowerCase()); break;
      case 'username': m = V.username(v); break;
      case 'password': m = V.password(v, val('username')); break;
      case 'password2': m = v === '' ? 'Please re-enter your password.' : (v !== val('password') ? 'Passwords do not match.' : null); break;
      case 'phone': m = V.phone(v); break;
      case 'account_type': case 'scam_channel': {
        const ok = [...form.elements[n].options].some(o => o.value && o.value === v);
        m = v === '' ? 'Please choose a ' + (n === 'account_type' ? 'Preferred Scan Type' : 'Scam Channel') + '.' : (ok ? null : 'Please choose a valid option from the list.');
        break;
      }
      case 'purpose': m = V.purpose(v); break;
      case 'q1': case 'q2': case 'q3': {
        if (v === '') { m = 'Please choose a security question.'; break; }
        const others = ['q1', 'q2', 'q3'].filter(x => x !== n && x < n).map(val);
        if (others.includes(v)) m = 'Choose three different questions.';
        break;
      }
      case 'a1': case 'a2': case 'a3': m = V.answer(v); break;
      case 'captcha': m = v === '' ? 'Please type the characters shown in the image.' : null; break;
      case 'consent': m = form.elements.consent.checked ? null : 'You must agree to the Privacy Notice to register.'; break;
    }
    if (!m && taken[n] && taken[n].value === (n === 'email' ? v.toLowerCase() : v)) m = taken[n].msg;
    return m;
  }

  function validateField(n) { const m = check(n); setErr(n, m); return !m; }
  function validateStep(s) {
    let firstBad = null;
    FIELDS[s].forEach(n => { if (!validateField(n) && !firstBad) firstBad = n; });
    const ind = document.querySelector('.stepper li[data-ind="' + s + '"]');
    if (ind) ind.classList.toggle('bad', !!firstBad);
    if (firstBad) { const el = form.elements[firstBad]; if (el && el.focus) el.focus({ preventScroll: false }); }
    return !firstBad;
  }

  /* ------------------------------------------------ live availability (ID, email, username) */
  async function remote(n) {
    const v = n === 'email' ? val(n).toLowerCase() : val(n);
    if (check(n) && !(taken[n] && taken[n].value === v)) return;        // format error already shown
    if (taken[n] && taken[n].value === v) return;
    const r = await window.PG.post(form.dataset.check, { field: n, value: v });
    if (!r.ok) return;
    taken[n] = { value: v, msg: r.available ? null : r.msg };
    if (val(n) === v || (n === 'email' && val(n).toLowerCase() === v)) validateField(n);
    if (n === 'username') hint(r.available ? 'ok' : 'bad', r.available ? '✓ Username is available.' : r.msg);
  }
  function hint(state, text) { const h = $('usernameHint'); h.dataset.state = state; h.textContent = text; }
  let uTimer;
  form.elements.username.addEventListener('input', () => {
    clearTimeout(uTimer);
    const v = val('username');
    delete taken.username;
    if (v === '') { hint('', ''); return; }
    const m = V.username(v);
    if (m) { hint('bad', m); return; }
    hint('', 'Checking availability…');
    uTimer = setTimeout(() => remote('username'), 400);
  });

  /* ------------------------------------------------ input helpers */
  form.elements.id_number.addEventListener('input', e => {
    const d = e.target.value.replace(/\D/g, '').slice(0, 8);
    e.target.value = d.length > 4 ? d.slice(0, 4) + '-' + d.slice(4) : d;
  });
  form.elements.phone.addEventListener('input', e => {
    const d = e.target.value.replace(/\D/g, '').slice(0, 11);
    e.target.value = [d.slice(0, 4), d.slice(4, 7), d.slice(7, 11)].filter(Boolean).join('-');
  });
  form.elements.zip.addEventListener('input', e => { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4); });
  form.elements.birthdate.addEventListener('input', () => {
    const r = V.birthdate(val('birthdate'));
    form.elements.age.value = r.age === null ? '' : r.age;
  });
  form.elements.name_ext.addEventListener('change', e => {
    const other = form.elements.name_ext_other;
    other.hidden = e.target.value !== 'Other';
    if (other.hidden) { other.value = ''; setErr('name_ext_other', ''); }
  });
  form.elements.purpose.addEventListener('input', e => { $('purposeCount').textContent = e.target.value.length + ' / 200'; });
  ['q1', 'q2', 'q3'].forEach(n => form.elements[n].addEventListener('change', () => {
    const chosen = ['q1', 'q2', 'q3'].map(val);
    ['q1', 'q2', 'q3'].forEach(k => [...form.elements[k].options].forEach(o => { o.disabled = !!o.value && o.value !== val(k) && chosen.includes(o.value); }));
  }));

  // validate on blur, and re-validate while typing once a field has been touched
  Object.values(FIELDS).flat().forEach(n => {
    const el = form.elements[n]; if (!el) return;
    el.addEventListener('blur', () => {
      touched.add(n);
      if (el.value === '' && n !== 'consent' && !(errEl(n) && errEl(n).textContent) && !['middle_name', 'name_ext', 'name_ext_other'].includes(n) && !el.dataset.dirty) return;
      validateField(n);
      if (['id_number', 'email'].includes(n)) remote(n);
    });
    el.addEventListener('input', () => { el.dataset.dirty = '1'; if (touched.has(n) || (errEl(n) && errEl(n).textContent)) validateField(n); if (n === 'password') touched.has('password2') && validateField('password2'); });
    el.addEventListener('change', () => { if (el.tagName === 'SELECT' || el.type === 'checkbox') { touched.add(n); validateField(n); } });
  });

  /* ------------------------------------------------ wizard navigation */
  const btnBack = $('btnBack'), btnNext = $('btnNext'), btnSubmit = $('btnSubmit');
  function show(n, dir) {
    const old = form.querySelector('.step.active');
    if (old) old.classList.remove('active', 'in-left', 'in-right');
    const next = form.querySelector('.step[data-step="' + n + '"]');
    next.classList.add('active', dir === 'back' ? 'in-left' : 'in-right');
    cur = n;
    $('stepNow').textContent = n;
    $('stepName').textContent = next.dataset.title;
    $('progressBar').style.width = (n / TOTAL * 100) + '%';
    document.querySelectorAll('.stepper li').forEach(li => {
      const i = +li.dataset.ind;
      li.classList.toggle('done', i < n);
      li.classList.toggle('current', i === n);
    });
    btnBack.hidden = n === 1;
    btnNext.hidden = n === TOTAL;
    btnSubmit.hidden = n !== TOTAL;
    if (n === TOTAL) window.PG.refreshCaptcha();
    const main = document.querySelector('main'); if (main) main.scrollTo({ top: 0 });
    const first = next.querySelector('input:not([readonly]):not([hidden]), select, textarea'); if (first && !matchMedia('(max-width:640px)').matches) first.focus({ preventScroll: true });
  }

  async function next() {
    btnNext.disabled = true;
    const pending = FIELDS[cur].filter(n => ['id_number', 'email', 'username'].includes(n)).map(n => remote(n));
    await Promise.all(pending);
    btnNext.disabled = false;
    if (validateStep(cur)) show(cur + 1, 'next');
  }
  btnNext.addEventListener('click', next);
  btnBack.addEventListener('click', () => { if (cur > 1) show(cur - 1, 'back'); });
  document.querySelectorAll('.stepper li').forEach(li => li.addEventListener('click', () => {
    const t = +li.dataset.ind;                                   // allow going back to an earlier step freely
    if (t < cur) show(t, 'back');
  }));
  form.addEventListener('keydown', e => {
    if (e.key !== 'Enter' || e.target.tagName === 'TEXTAREA') return;
    e.preventDefault();
    if (cur < TOTAL) next(); else form.requestSubmit();
  });

  /* ------------------------------------------------ submit */
  const alertBox = $('formAlert');
  form.addEventListener('submit', async e => {
    e.preventDefault();
    alertBox.hidden = true;
    for (let s = 1; s <= TOTAL; s++) {                            // everything must be valid, jump to the first bad step
      if (!validateStep(s)) { if (s !== cur) show(s, s < cur ? 'back' : 'next'); return; }
    }
    btnSubmit.disabled = true; btnSubmit.textContent = 'Creating account…';
    const r = await window.PG.post(form.dataset.submit, new FormData(form));
    btnSubmit.disabled = false; btnSubmit.textContent = 'Create account';
    if (r.ok && r.redirect) { window.location.href = r.redirect; return; }
    window.PG.refreshCaptcha();                                  // the CAPTCHA answer is used up after every attempt
    if (r.errors) {
      let low = TOTAL + 1;
      Object.keys(r.errors).forEach(n => {
        setErr(n, r.errors[n]);
        const s = stepOf(n); if (s) { low = Math.min(low, s); const li = document.querySelector('.stepper li[data-ind="' + s + '"]'); if (li) li.classList.add('bad'); }
      });
      if (low <= TOTAL && low !== cur) show(low, low < cur ? 'back' : 'next');
    } else {
      alertBox.textContent = r.error || 'Something went wrong. Please try again.';
      alertBox.hidden = false;
    }
  });

  show(1, 'next');
})();
