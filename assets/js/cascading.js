// assets/js/cascading.js
// ====================================================
// مكتبة القوائم المتسلسلة المشتركة بين جميع الصفحات
// ====================================================

const AJAX_URL = '../includes/ajax.php'; // عدّل المسار حسب موقع الصفحة

/**
 * تحميل خيارات في <select> عبر AJAX
 * @param {string} selectId   - id الـ select المراد ملؤه
 * @param {string} action     - اسم الـ action في ajax.php
 * @param {object} params     - باراميترات GET إضافية
 * @param {string} placeholder - نص الخيار الأول
 */
async function loadSelect(selectId, action, params = {}, placeholder = '-- اختر --') {
    const sel = document.getElementById(selectId);
    if (!sel) return;

    // يُهمَل أي رد متأخر إذا تغيّر الاختيار أثناء التحميل
    const request = sel.loadRequest = {};
    sel.disabled = true;
    sel.innerHTML = `<option value="">جارٍ التحميل…</option>`;

    const qs = new URLSearchParams({ action, ...params }).toString();
    try {
        const res  = await fetch(`${AJAX_URL}?${qs}`);
        const json = await res.json();
        if (sel.loadRequest !== request) return;
        if (!json.success) throw new Error(json.message);

        sel.innerHTML = `<option value="">${placeholder}</option>`;
        json.data.forEach(row => {
            const [idKey, nameKey] = Object.keys(row);
            const opt = document.createElement('option');
            opt.value       = row[idKey];
            opt.textContent = row[nameKey];
            sel.appendChild(opt);
        });
    } catch (e) {
        if (sel.loadRequest !== request) return;
        sel.innerHTML = `<option value="">— خطأ في التحميل —</option>`;
        console.error(e);
    } finally {
        if (sel.loadRequest === request) sel.disabled = false;
    }
}

/** إعادة تعيين select وتعطيله */
function resetSelect(selectId, placeholder = '-- اختر أولاً --') {
    const sel = document.getElementById(selectId);
    if (!sel) return;
    sel.loadRequest = null;
    sel.innerHTML = `<option value="">${placeholder}</option>`;
    sel.disabled = true;
}

/**
 * ربط سلسلة القوائم الجغرافية الكاملة
 * الأعمدة المتوقعة: state_id → locality_id → unit_id → neighborhood_id → block_id
 * كل id اختياري — أرسل فقط ما هو موجود في الصفحة
 */
function bindLocationCascade(opts = {}) {
    const {
        stateId        = 'state_id',
        localityId     = 'locality_id',
        unitId         = 'unit_id',
        neighborhoodId = 'neighborhood_id',
        blockId        = 'block_id',
        schoolId       = null,
    } = opts;

    const $ = id => document.getElementById(id);

    // الولاية → المحلية
    if ($(stateId) && $(localityId)) {
        $(stateId).addEventListener('change', () => {
            const v = $(stateId).value;
            resetSelect(localityId, '-- اختر المحلية --');
            resetSelect(unitId,     '-- اختر الوحدة --');
            if ($(neighborhoodId)) resetSelect(neighborhoodId, '-- اختر الحي --');
            if ($(blockId))        resetSelect(blockId,        '-- اختر المربع --');
            if (v) loadSelect(localityId, 'get_localities', { state_id: v }, '-- اختر المحلية --');
        });
    }

    // المحلية → الوحدة
    if ($(localityId) && $(unitId)) {
        $(localityId).addEventListener('change', () => {
            const v = $(localityId).value;
            resetSelect(unitId, '-- اختر الوحدة --');
            if ($(neighborhoodId)) resetSelect(neighborhoodId, '-- اختر الحي --');
            if ($(blockId))        resetSelect(blockId,        '-- اختر المربع --');
            if (v) loadSelect(unitId, 'get_units', { locality_id: v }, '-- اختر الوحدة --');
        });
    }

    // الوحدة → الحي
    if ($(unitId) && $(neighborhoodId)) {
        $(unitId).addEventListener('change', () => {
            const v = $(unitId).value;
            if ($(neighborhoodId)) resetSelect(neighborhoodId, '-- اختر الحي --');
            if ($(blockId))        resetSelect(blockId,        '-- اختر المربع --');
            if (schoolId && $(schoolId)) loadSelect(schoolId, 'get_schools', { unit_id: v }, '-- اختر المدرسة --');
            if (v) loadSelect(neighborhoodId, 'get_neighborhoods', { unit_id: v }, '-- اختر الحي --');
        });
    }

    // الحي → المربع
    if ($(neighborhoodId) && $(blockId)) {
        $(neighborhoodId).addEventListener('change', () => {
            const v = $(neighborhoodId).value;
            resetSelect(blockId, '-- اختر المربع --');
            if (v) loadSelect(blockId, 'get_blocks', { neighborhood_id: v }, '-- اختر المربع --');
        });
    }
}

const CHAIN_ACTIONS = {
    state: 'get_localities', locality: 'get_units', unit: 'get_neighborhoods',
    neighborhood: 'get_blocks', block: 'get_streets',
};

/**
 * يربط قوائم متتالية تحمل data-parent (state ثم locality …): اختيار قائمة يحمّل التي تليها.
 * data-load يغيّر ما يُحمَّل بعد القائمة، مثل get_schools بعد الوحدة.
 * تُرجع دالة loadNext(index) لتحميل القائمة التالية يدويًا.
 */
function chainSelects(selects) {
    const hints = selects.map(sel => sel.options[0].textContent);

    async function loadNext(index) {
        const sel = selects[index];
        selects.slice(index + 1).forEach((s, i) => resetSelect(s.id, hints[index + 1 + i]));
        if (sel.value && selects[index + 1]) {
            const level = sel.dataset.parent;
            await loadSelect(selects[index + 1].id, sel.dataset.load ?? CHAIN_ACTIONS[level], { [`${level}_id`]: sel.value }, hints[index + 1]);
        }
    }
    selects.forEach((sel, i) => sel.addEventListener('change', () => loadNext(i)));
    return loadNext;
}

/** عرض رسالة نجاح/خطأ */
function showAlert(elId, type, msg) {
    const el = document.getElementById(elId);
    if (!el) return;
    el.className = `alert alert-${type} show`;
    el.textContent = type === 'success' ? `✔ ${msg}` : `✖ ${msg}`;
    setTimeout(() => el.className = 'alert', 4000);
}

/** إرسال نموذج عبر fetch وعرض النتيجة */
async function submitForm(formId, alertId, successMsg = 'تم الحفظ بنجاح') {
    const form = document.getElementById(formId);
    if (!form.checkValidity()) { form.reportValidity(); return; }

    const btn = form.querySelector('[type="submit"]');
    const orig = btn.textContent;
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner"></span> جارٍ الحفظ…`;

    try {
        const res  = await fetch(form.action, { method: 'POST', body: new FormData(form) });
        const json = await res.json();
        if (!json.success) throw new Error(json.message || 'حدث خطأ');
        showAlert(alertId, 'success', successMsg);
        form.reset();
        // إعادة تعطيل القوائم المتسلسلة بعد الإعادة
        form.querySelectorAll('select').forEach(s => {
            if (s.id !== 'state_id' && s.id !== 'school_id') s.disabled = true;
        });
    } catch (e) {
        showAlert(alertId, 'danger', e.message);
    } finally {
        btn.disabled = false;
        btn.textContent = orig;
    }
}
