<?php require_once __DIR__ . '/seo.php'; ?>
<div class="faq">
<?php foreach (jv_faqs() as $q): ?>
  <details><summary><?= h($q[0]) ?></summary><p><?= h($q[1]) ?></p></details>
<?php endforeach; ?>
</div>
