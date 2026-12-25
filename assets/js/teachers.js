// assets/js/teachers.js — صفحة إدخال بيانات المعلمين
(() => {
    const $    = id => document.getElementById(id);
    const form = $('teacherForm');
    const record = recordForm(form, {
        focus: 'teacher_name',
        openFirst: 'افتح معلمًا أولًا: اختر المدرسة ثم اضغط على اسمه في الجدول',
        added: 'تمت إضافة المعلم',
        confirmDelete: 'هل تريد حذف هذا المعلم؟ لا يمكن التراجع عن الحذف.',
        deleted: 'تم حذف المعلم',
    });

    const work = [$('work_locality'), $('work_unit'), $('school_id')];
    chainSelects(work);
    chainSelects([...form.querySelectorAll('#home [data-parent]')]);

    // ── معلمو المدرسة المختارة ──
    let ticket = 0;
    async function refreshPanel() {
        const mine = ++ticket;
        try {
            const res  = await fetch(`teachers.php?panel=${$('school_id').value || 0}`);
            const html = await res.text();
            if (mine !== ticket) return;
            if (res.redirected) { location.reload(); return; } // انتهت الجلسة
            $('panel').innerHTML = html;
        } catch { /* تبقى القائمة السابقة عند انقطاع الاتصال */ }
    }
    work.forEach(sel => sel.addEventListener('change', refreshPanel));

    $('panel').addEventListener('click', e => {
        const link = e.target.closest('tr')?.querySelector('a');
        if (link && !e.target.closest('a')) link.click();
    });

    // ── النقل إلى مدرسة أخرى ──
    schoolSearch($('transferBtn'), school => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.addEventListener('click', async () => {
            if (!confirm(`هل تريد نقل المعلم إلى «${school.name}»؟`)) return;
            $('searchDialog').close();
            try {
                await record.send({ op: 'transfer', id: record.id, school_id: school.id });
                record.go(`teachers.php?id=${record.id}`, `تم نقل المعلم إلى ${school.name}`);
            } catch (err) {
                record.say('bad', err.message);
            }
        });
        return btn;
    }, () => {
        if (!record.id) { record.say('bad', 'افتح معلمًا أولًا: اختر المدرسة ثم اضغط على اسمه في الجدول'); return false; }
        if (record.isDirty()) { record.say('bad', 'احفظ التعديلات أولًا ثم انقل المعلم'); return false; }
        return true;
    });
})();
