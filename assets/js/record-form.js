// assets/js/record-form.js — سلوك مشترك لنماذج السجلات (المدارس، المعلمون)
// السجل المفتوح يكون مقفلًا حتى الضغط على «تعديل». يتوقع: #message و#saveBtn و#editBtn و#deleteBtn

function recordForm(form, text) {
    const $    = id => document.getElementById(id);
    const url  = form.getAttribute('action');
    const id   = form.dataset.id;   // فارغ = سجل جديد
    let editing = !id;
    let dirty   = false;

    function say(type, message) {
        const el = $('message');
        el.className = `message ${type}`;
        el.textContent = message;
        el.hidden = !message;
        if (message) el.scrollIntoView({ block: 'nearest' });
    }

    // رسالة العملية السابقة، بعد الانتقال إلى صفحة أخرى
    const flash = sessionStorage.getItem('recordMessage');
    if (flash) { say('ok', flash); sessionStorage.removeItem('recordMessage'); }

    function go(target, message) {
        dirty = false;
        sessionStorage.setItem('recordMessage', message);
        location.href = target;
    }

    // تنبيه قبل فقدان بيانات لم تُحفظ
    const touch = () => { dirty = true; };
    form.addEventListener('input', touch);
    window.addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });

    async function send(fields) {
        let body = fields;
        if (!(fields instanceof FormData)) {
            body = new FormData();
            Object.entries(fields).forEach(([k, v]) => body.append(k, v));
        }
        const json = await (await fetch(url, { method: 'POST', body })).json();
        if (!json.success) throw new Error(json.message);
        return json;
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (!editing || $('saveBtn').disabled) return;
        if (!form.checkValidity()) { form.reportValidity(); return; }
        say('', '');
        $('saveBtn').disabled = true;
        try {
            const saved = await send(new FormData(form));
            go(`${url}?id=${saved.id}`, id ? 'تم حفظ التعديل' : text.added);
        } catch (err) {
            say('bad', err.message);
            $('saveBtn').disabled = false;
        }
    });

    $('editBtn').addEventListener('click', () => {
        if (!id) { say('bad', text.openFirst); return; }
        editing = true;
        say('', '');
        form.querySelectorAll('fieldset').forEach(f => f.disabled = false);
        $('saveBtn').disabled = false;
        $(text.focus).focus();
    });

    $('deleteBtn').addEventListener('click', async () => {
        if (!id) { say('bad', text.openFirst); return; }
        if (!confirm(text.confirmDelete)) return;
        try {
            await send({ op: 'delete', id });
            go(form.dataset.back ?? url, text.deleted);
        } catch (err) {
            say('bad', err.message);
        }
    });

    return { id, say, touch, send, go, isEditing: () => editing, isDirty: () => dirty };
}

/**
 * نافذة البحث عن مدرسة (includes/school_search.php).
 * makeItem(school) تُرجع عنصر <a> أو <button> لكل نتيجة؛ canOpen اختيارية لمنع الفتح.
 */
function schoolSearch(opener, makeItem, canOpen = () => true) {
    const $ = id => document.getElementById(id);
    let ticket = 0, timer;

    async function search() {
        const mine = ++ticket;
        const box  = $('searchResults');
        const qs   = new URLSearchParams({ action: 'search_schools', q: $('searchInput').value.trim() });
        let rows = [], error = '';
        try {
            const json = await (await fetch(`${AJAX_URL}?${qs}`)).json();
            if (json.success) rows = json.data; else error = json.message;
        } catch { error = 'تعذّر البحث، حاول مرة أخرى'; }
        if (mine !== ticket) return;
        box.replaceChildren(...rows.map(school => {
            const item = makeItem(school), small = document.createElement('small');
            item.className = 'tile';
            small.textContent = `${school.locality} · ${school.unit}`;
            item.append(school.name, small);
            return item;
        }));
        if (!rows.length) box.textContent = error || 'لا توجد نتائج مطابقة';
        else if (rows.length === 50) box.append('يُعرض أول 50 نتيجة، اكتب المزيد لتضييق البحث');
    }

    opener.addEventListener('click', () => {
        if (!canOpen()) return;
        $('searchDialog').showModal();
        $('searchInput').focus();
        search();
    });
    $('searchClose').addEventListener('click', () => $('searchDialog').close());
    $('searchInput').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 250); });
}
