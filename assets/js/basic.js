// assets/js/basic.js — صفحة إدخال البيانات الأساسية
(() => {
    const $ = id => document.getElementById(id);
    const form    = $('recordForm');
    const parents = [...form.querySelectorAll('[data-parent]')];
    const CHILD_ACTION = { state: 'get_localities', locality: 'get_units', unit: 'get_neighborhoods', neighborhood: 'get_blocks' };

    let mode = 'new';      // new | view | edit
    let current = null;    // السجل المحدد من الجدول
    let loading = 0;       // يُلغي التحميلات القديمة عند تغيير الاختيار بسرعة

    // ── الرسائل ──
    function say(type, text) {
        const el = $('message');
        el.className = `message ${type}`;
        el.textContent = text;
        el.hidden = !text;
    }

    // ── القوائم المتسلسلة ──
    const placeholder = sel => sel.options[0].textContent;

    function clearFrom(index) {
        parents.slice(index).forEach(sel => resetSelect(sel.id, placeholder(sel)));
    }

    /** يحمّل القائمة التالية لـ index بحسب قيمته الحالية */
    async function loadNext(index) {
        const sel = parents[index], next = parents[index + 1];
        if (!next) return;
        const text = next.dataset.placeholder ??= placeholder(next);
        clearFrom(index + 1);
        if (sel.value) await loadSelect(next.id, CHILD_ACTION[sel.dataset.parent], { [`${sel.dataset.parent}_id`]: sel.value }, text);
    }

    parents.forEach((sel, i) => sel.addEventListener('change', () => { loading++; loadNext(i); }));

    async function setParents(values) {
        const ticket = ++loading;
        for (let i = 0; i < parents.length; i++) {
            parents[i].value = values[parents[i].dataset.parent];
            await loadNext(i);
            if (ticket !== loading) return false;
        }
        return true;
    }

    // ── حالة النموذج ──
    function setMode(next) {
        mode = next;
        $('stateBadge').textContent = { new: 'سجل جديد', view: 'عرض سجل', edit: 'تعديل سجل' }[mode];
        $('fields').disabled  = mode === 'view';
        $('saveBtn').disabled = mode === 'view';
        document.querySelectorAll('#records tr.selected').forEach(tr => tr.classList.remove('selected'));
        if (current) rowOf(current.id)?.classList.add('selected');
    }

    const rowOf = id => [...document.querySelectorAll('#records tr[data-record]')].find(tr => JSON.parse(tr.dataset.record).id == id);

    function startNew() {
        current = null;
        $('recordId').value = '';
        $('recordNo').value = form.dataset.next;
        $('name').value = $('lng').value = $('lat').value = '';
        setMode('new');
    }

    async function openRecord(record, nextMode) {
        current = record;
        say('', '');
        $('recordId').value = record.id;
        $('recordNo').value = record.no;
        $('name').value = record.name;
        $('lng').value  = record.lng;
        $('lat').value  = record.lat;
        setMode(nextMode);
        $('saveBtn').disabled = true; // حتى يكتمل تحميل القوائم
        if (await setParents(record.parents) && current === record) {
            $('saveBtn').disabled = mode === 'view';
            if (mode === 'edit') $('name').focus();
        }
    }

    // ── الجدول ──
    $('records').addEventListener('click', e => {
        const tr = e.target.closest('tr[data-record]');
        if (tr) openRecord(JSON.parse(tr.dataset.record), e.target.closest('.link') ? 'edit' : 'view');
    });

    let refreshTicket = 0;
    async function refresh() {
        const ticket = ++refreshTicket;
        const qs  = new URLSearchParams({ level: form.dataset.level, q: $('filter').value.trim() });
        const res = await fetch(`basic.php?${qs}`);
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        if (ticket !== refreshTicket) return;
        const fresh = doc.getElementById('records');
        if (!fresh) { location.reload(); return; } // انتهت الجلسة
        $('records').innerHTML = fresh.innerHTML;
        form.dataset.next = doc.getElementById('recordForm').dataset.next;
        if (current) rowOf(current.id)?.classList.add('selected');
    }

    let timer;
    $('filter').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(refresh, 250); });

    // ── الأزرار ──
    async function send(body) {
        const res  = await fetch(form.getAttribute('action'), { method: 'POST', body });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        return json;
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (mode === 'view' || $('saveBtn').disabled) return;
        if (!form.checkValidity()) { form.reportValidity(); return; }
        const edited = mode === 'edit';
        say('', '');
        $('saveBtn').disabled = true;
        try {
            await send(new FormData(form));
            await refresh();
            startNew(); // تبقى الولاية/المحلية… مختارة لتسريع إدخال السجل التالي
            say('ok', edited ? 'تم حفظ التعديل' : 'تمت إضافة السجل');
            $('name').focus();
        } catch (err) {
            say('bad', err.message);
        } finally {
            $('saveBtn').disabled = mode === 'view';
        }
    });

    $('newBtn').addEventListener('click', () => { say('', ''); startNew(); $('name').focus(); });

    $('editBtn').addEventListener('click', () => {
        if (!current) return say('bad', 'اختر سجلًا من الجدول أولًا');
        setMode('edit');
        $('name').focus();
    });

    $('deleteBtn').addEventListener('click', async () => {
        if (!current) return say('bad', 'اختر سجلًا من الجدول أولًا');
        if (!confirm(`هل تريد حذف «${current.name}»؟ لا يمكن التراجع عن الحذف.`)) return;
        say('', '');
        const body = new FormData();
        body.append('op', 'delete');
        body.append('id', current.id);
        try {
            await send(body);
            startNew();
            await refresh();
            $('recordNo').value = form.dataset.next;
            say('ok', 'تم حذف السجل');
        } catch (err) {
            say('bad', err.message);
        }
    });

    // ── الخريطة ──
    const KHARTOUM = [15.55, 32.53];
    let map, marker, point;

    function setPoint(latlng) {
        point = latlng;
        marker ? marker.setLatLng(latlng) : marker = L.marker(latlng).addTo(map);
        $('mapPoint').textContent = `X ${latlng.lng.toFixed(6)}  Y ${latlng.lat.toFixed(6)}`;
        $('mapOk').disabled = false;
    }

    $('openMap').addEventListener('click', () => {
        $('mapDialog').showModal();
        if (!map) {
            map = L.map('map');
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
            }).on('tileerror', () => $('mapError').hidden = false)
              .on('tileload',  () => $('mapError').hidden = true).addTo(map);
            map.on('click', e => setPoint(e.latlng.wrap()));
        }
        map.invalidateSize();
        const lat = parseFloat($('lat').value), lng = parseFloat($('lng').value);
        if (Math.abs(lat) <= 90 && Math.abs(lng) <= 180) {
            map.setView([lat, lng], 15);
            setPoint(L.latLng(lat, lng));
        } else {
            marker?.remove();
            marker = point = null;
            $('mapPoint').textContent = '';
            $('mapOk').disabled = true;
            map.setView(KHARTOUM, 10);
        }
    });
    $('mapOk').addEventListener('click', () => {
        $('lng').value = point.lng.toFixed(6);
        $('lat').value = point.lat.toFixed(6);
        $('mapDialog').close();
    });
    $('mapCancel').addEventListener('click', () => $('mapDialog').close());

    // ── البداية ──
    startNew();
    if (parents.length && parents[0].value) loadNext(0);
})();
