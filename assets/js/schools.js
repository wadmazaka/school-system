// assets/js/schools.js — صفحة إدخال بيانات المدارس
(() => {
    const $ = id => document.getElementById(id);
    const { say, touch, isEditing } = recordForm($('schoolForm'), {
        focus: 'school_name',
        openFirst: 'افتح مدرسة أولًا من زر «بحث» أو «السابق»',
        added: 'تمت إضافة المدرسة',
        confirmDelete: 'هل تريد حذف هذه المدرسة؟ لا يمكن التراجع عن الحذف.',
        deleted: 'تم حذف المدرسة',
    });

    chainSelects([...document.querySelectorAll('#schoolForm [data-parent]')]);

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
    map.on('click', e => { if (isEditing()) setPoint(e.latlng.wrap()); });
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

    schoolSearch($('searchBtn'), school => {
        const a = document.createElement('a');
        a.href = `schools.php?id=${school.id}`;
        return a;
    });
})();
