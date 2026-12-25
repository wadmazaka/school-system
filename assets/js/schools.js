// assets/js/schools.js — صفحة إدخال بيانات المدارس
(() => {
    const $ = id => document.getElementById(id);
    const form = $('schoolForm');
    const id   = form.dataset.id;   // فارغ = سجل جديد
    let editing = !id;
    let dirty   = false;

    function say(type, text) {
        const el = $('message');
        el.className = `message ${type}`;
        el.textContent = text;
        el.hidden = !text;
        if (text) el.scrollIntoView({ block: 'nearest' });
    }

    // رسالة العملية السابقة (بعد الانتقال إلى سجل محفوظ أو الحذف)
    const flash = sessionStorage.getItem('schoolMessage');
    if (flash) { say('ok', flash); sessionStorage.removeItem('schoolMessage'); }

    function go(url, message) {
        dirty = false;
        sessionStorage.setItem('schoolMessage', message);
        location.href = url;
    }

    // تنبيه قبل فقدان بيانات لم تُحفظ
    const touch = () => { dirty = true; };
    form.addEventListener('input', touch);
    window.addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });

    chainSelects([...form.querySelectorAll('[data-parent]')]);

    // ── الحفظ والتعديل والحذف ──
    async function send(body) {
        const res  = await fetch(form.getAttribute('action'), { method: 'POST', body });
        const json = await res.json();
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
            go(`schools.php?id=${saved.id}`, id ? 'تم حفظ التعديل' : 'تمت إضافة المدرسة');
        } catch (err) {
            say('bad', err.message);
            $('saveBtn').disabled = false;
        }
    });

    $('editBtn').addEventListener('click', () => {
        if (!id) { say('bad', 'افتح مدرسة أولًا من زر «بحث» أو «السابق»'); return; }
        editing = true;
        say('', '');
        form.querySelectorAll('fieldset').forEach(f => f.disabled = false);
        $('saveBtn').disabled = false;
        $('school_name').focus();
    });

    $('deleteBtn').addEventListener('click', async () => {
        if (!id) { say('bad', 'افتح مدرسة أولًا من زر «بحث» أو «السابق»'); return; }
        if (!confirm('هل تريد حذف هذه المدرسة؟ لا يمكن التراجع عن الحذف.')) return;
        const body = new FormData();
        body.append('op', 'delete');
        body.append('id', id);
        try {
            await send(body);
            go('schools.php', 'تم حذف المدرسة');
        } catch (err) {
            say('bad', err.message);
        }
    });

    // ── الخريطة ──
    const map = L.map('schoolMap', { zoomControl: false });
    L.control.zoom({ position: 'bottomleft', zoomInTitle: 'تكبير', zoomOutTitle: 'تصغير' }).addTo(map);
    const help = $('mapHelp'), helpText = help.textContent;
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
    }).on('tileerror', () => help.textContent = 'تعذّر تحميل الخريطة. تحقق من الاتصال بالإنترنت، أو أدخل الإحداثيات يدويًا.')
      .on('tileload',  () => help.textContent = helpText).addTo(map);
    map.attributionControl.setPrefix(false);
    map.setView([15.55, 32.53], 10);

    const pin = L.marker([0, 0], { interactive: false, keyboard: false, icon: L.divIcon({
        className: 'school-pin', iconSize: [28, 36], iconAnchor: [14, 34],
        html: '<svg width="28" height="36" viewBox="0 0 28 36" aria-hidden="true"><path d="M14 34C7 25 4 19.5 4 14a10 10 0 0 1 20 0c0 5.5-3 11-10 20z" fill="#b82118" stroke="#fff" stroke-width="1.5"/><circle cx="14" cy="14" r="4.5" fill="#fff"/></svg><span>موقع المدرسة</span>',
    }) });

    const digits = v => v.trim().replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace('٫', '.');
    function showPin(zoom) {
        const x = digits($('lng').value), y = digits($('lat').value);
        if (x === '' || y === '' || !(Math.abs(x) <= 180) || !(Math.abs(y) <= 90)) { pin.remove(); return; }
        pin.setLatLng([+y, +x]).addTo(map);
        if (zoom) map.setView([+y, +x], Math.max(map.getZoom(), zoom));
    }
    function setPoint(latlng, zoom) {
        $('lng').value = latlng.lng.toFixed(6);
        $('lat').value = latlng.lat.toFixed(6);
        touch();
        showPin(zoom);
    }
    map.on('click', e => { if (editing) setPoint(e.latlng.wrap()); });
    ['lng', 'lat'].forEach(f => $(f).addEventListener('change', () => showPin(15)));
    showPin(15);

    $('gpsBtn').addEventListener('click', () => {
        if (!window.isSecureContext || !navigator.geolocation) {
            say('bad', 'تحديد الموقع عبر GPS يحتاج إلى فتح النظام عبر https أو localhost');
            return;
        }
        const btn = $('gpsBtn'), text = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'جارٍ تحديد الموقع…';
        const done = () => { btn.disabled = false; btn.textContent = text; };
        navigator.geolocation.getCurrentPosition(pos => {
            done();
            setPoint(L.latLng(pos.coords.latitude, pos.coords.longitude), 16);
            say('ok', `تم التقاط الموقع بدقة ${Math.round(pos.coords.accuracy)} متر تقريبًا`);
        }, err => {
            done();
            say('bad', err.code === 1 ? 'لم يُسمح للمتصفح بالوصول إلى الموقع' : 'تعذّر تحديد الموقع، حاول مرة أخرى');
        }, { enableHighAccuracy: true, timeout: 20000 });
    });

    // ── البحث ──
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
        box.replaceChildren(...rows.map(r => {
            const a = document.createElement('a'), small = document.createElement('small');
            a.className = 'tile';
            a.href = `schools.php?id=${r.id}`;
            a.append(r.name);
            small.textContent = `${r.locality} · ${r.unit}`;
            a.append(small);
            return a;
        }));
        if (!rows.length) box.textContent = error || 'لا توجد نتائج مطابقة';
        else if (rows.length === 50) box.append('يُعرض أول 50 نتيجة، اكتب المزيد لتضييق البحث');
    }
    $('searchBtn').addEventListener('click', () => { $('searchDialog').showModal(); $('searchInput').focus(); search(); });
    $('searchClose').addEventListener('click', () => $('searchDialog').close());
    $('searchInput').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 250); });
})();
