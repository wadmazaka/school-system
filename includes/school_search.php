<dialog id="searchDialog" class="picker sheet" aria-label="بحث عن مدرسة">
    <div class="picker-head">
        <h2><?= $searchTitle ?></h2>
        <button type="button" class="b" id="searchClose">إغلاق</button>
    </div>
    <input type="search" id="searchInput" placeholder="اسم المدرسة أو المحلية أو الوحدة" aria-label="اسم المدرسة أو المحلية أو الوحدة">
    <div id="searchResults" aria-live="polite"></div>
</dialog>
