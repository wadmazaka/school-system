<?php
// includes/header.php — الشريط العلوي. يتوقع $user؛ و$academicYear اختياري (يظهر في الشاشة الرئيسية)
?>
<header class="topbar">
    <svg class="cap" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 2.5 9 2.5 12 0v-5"/><path d="M22 10v5"/></svg>
    <div class="titles">
        <strong>وزارة التربية والتعليم – ولاية الخرطوم – المرحلة الثانوية</strong>
        <span>نظام المعلومات الجغرافية للتعليم الثانوي</span>
    </div>
    <?php if (isset($academicYear)): ?>
    <span class="year">العام الدراسي: <bdi><?= $academicYear ?></bdi></span>
    <?php endif; ?>
    <div class="who">
        <?php if (isset($academicYear)): ?>
        <span class="avatar" aria-hidden="true"><?= htmlspecialchars(mb_substr($user['full_name'], 0, 1)) ?></span>
        <?php endif; ?>
        <span><bdi><?= htmlspecialchars($user['full_name']) ?></bdi> · <?= ROLES[$user['role']] ?></span>
    </div>
    <form id="logoutForm" action="<?= ROOT ?>logout.php" method="POST"><button type="submit" class="exit">خروج</button></form>
</header>
