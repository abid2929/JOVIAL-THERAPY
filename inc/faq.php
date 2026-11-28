<?php $s = jv_settings(); ?>
<div class="faq">
  <details><summary>How do I order?</summary><p>Fill in the order form with your name, phone and address and tap "Confirm order". You can also order on WhatsApp or call <?= h($s['phone']) ?>.</p></details>
  <details><summary>How much is the delivery charge?</summary><p>Inside Dhaka <?= tk($s['ship_dhaka']) ?> and outside Dhaka <?= tk($s['ship_outside']) ?>. One delivery charge for the whole order.</p></details>
  <details><summary>Do I need to pay in advance?</summary><p>No. It is Cash on Delivery. You pay when you receive the parcel.</p></details>
  <details><summary>How soon will I see results?</summary><p>Everyone's hair is different. Use the products regularly for a few weeks as shown in "How to use". Results can vary from person to person.</p></details>
  <details><summary>Is it safe for all hair types?</summary><p>The products are made with natural ingredients. If you have sensitive skin or allergies, try a small amount on your skin first (patch test). For a medical hair or scalp problem, please see a doctor.</p></details>
</div>
