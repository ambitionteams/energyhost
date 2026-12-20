<?php
/** Reusable page sections. */

/**
 * Hero with a person photo on a lime blob + floating chips.
 * $o: eyebrow, title, lead, cta_label, cta_href, sub, points[], img, alt, flip(bool), chips[[text, icon, pos(css), lime(bool)]]
 */
function hero(array $o): void { ?>
<section class="section-tight"><div class="wrap"><div class="panel hero">
  <div class="hero-copy">
    <p class="eyebrow"><?= e($o['eyebrow']) ?></p>
    <h1><?= $o['title'] ?></h1>
    <p class="lead"><?= e($o['lead']) ?></p>
    <div class="hero-ctas">
      <a class="btn btn-lime btn-arrow" href="<?= e($o['cta_href']) ?>"><?= e($o['cta_label']) ?><span class="dot"><?= icon('arrow', '#fff', 18) ?></span></a>
      <?php if (!empty($o['cta2_label'])): ?><a class="btn btn-outline" href="<?= e($o['cta2_href']) ?>"><?= e($o['cta2_label']) ?></a><?php endif; ?>
      <?php if (!empty($o['sub'])): ?><span class="muted" style="font-size:14px"><?= e($o['sub']) ?></span><?php endif; ?>
    </div>
    <?php if (!empty($o['points'])): ?>
    <div class="hero-points">
      <?php foreach ($o['points'] as $pt): ?><span><?= icon('check', '#2E7D5B') ?><?= e($pt) ?></span><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="hero-visual<?= !empty($o['flip']) ? ' flip' : '' ?>">
    <div class="blob" aria-hidden="true"></div>
    <img src="<?= e($o['img']) ?>" alt="<?= e($o['alt']) ?>" width="1400" height="933" fetchpriority="high" style="object-position:<?= e($o['pos'] ?? 'center') ?>">
    <?php foreach ($o['chips'] ?? [] as $c): ?>
      <div class="chip" style="<?= e($c[2]) ?>"><i class="<?= !empty($c[3]) ? 'lime' : '' ?>"><?= icon($c[1], !empty($c[3]) ? '#0F1A16' : '#1F5C43', 16) ?></i><?= e($c[0]) ?></div>
    <?php endforeach; ?>
  </div>
</div></div></section>
<?php }

function section_head(string $eyebrow, string $title, string $lead = ''): void { ?>
  <div class="center">
    <p class="eyebrow"><?= e($eyebrow) ?></p>
    <h2 class="h-section"><?= e($title) ?></h2>
    <?php if ($lead): ?><p class="lead" style="max-width:680px;margin:0 auto 32px"><?= e($lead) ?></p><?php endif; ?>
  </div>
<?php }

/** $items: [[question, answer], ...] — also emits FAQPage JSON-LD for SEO. */
function faq(string $title, array $items): void { ?>
<section class="section"><div class="wrap faq">
  <h2 class="h-section center" style="margin-bottom:24px"><?= e($title) ?></h2>
  <div class="box">
    <?php foreach ($items as $i => $qa): ?>
      <details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($qa[0]) ?></summary><p><?= e($qa[1]) ?></p></details>
    <?php endforeach; ?>
  </div>
</div>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($qa) => ['@type' => 'Question', 'name' => $qa[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]]], $items)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</section>
<?php }

/** $steps: [[title, text], ...] */
function steps(string $eyebrow, string $title, array $steps): void { ?>
<section class="section"><div class="wrap">
  <?php section_head($eyebrow, $title); ?>
  <div class="grid grid-3" style="margin-top:24px">
    <?php foreach ($steps as $i => $s): ?>
      <div class="card"><span class="step-no"><?= $i + 1 ?></span><h3><?= e($s[0]) ?></h3><p><?= e($s[1]) ?></p></div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php }

/** Dark panel with icon tiles. $tiles: [[icon, title, text], ...] */
function dark_tiles(string $eyebrow, string $title, string $lead, array $tiles): void { ?>
<section class="section"><div class="wrap"><div class="panel-dark">
  <p class="eyebrow eyebrow-dark"><?= e($eyebrow) ?></p>
  <h2 class="h-section" style="max-width:760px"><?= e($title) ?></h2>
  <p class="lead" style="max-width:680px;margin-bottom:36px"><?= e($lead) ?></p>
  <div class="tiles">
    <?php foreach ($tiles as $t): ?>
      <div class="tile"><span class="ic"><?= icon($t[0]) ?></span><b><?= e($t[1]) ?></b><p><?= e($t[2]) ?></p></div>
    <?php endforeach; ?>
  </div>
</div></div></section>
<?php }

/** White feature cards. $cards: [[icon, title, text], ...] */
function feature_cards(string $eyebrow, string $title, array $cards): void { ?>
<section class="section"><div class="wrap">
  <?php section_head($eyebrow, $title); ?>
  <div class="grid grid-3" style="margin-top:24px">
    <?php foreach ($cards as $c): ?>
      <div class="card"><span class="icon-box"><?= icon($c[0], '#0F1A16', 24) ?></span><h3><?= e($c[1]) ?></h3><p><?= e($c[2]) ?></p></div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php }

function forest_band(string $kicker, string $title, string $text, string $label, string $href): void { ?>
<section class="section"><div class="wrap"><div class="panel-forest band" style="padding:44px 48px">
  <div>
    <p class="kicker"><?= e($kicker) ?></p>
    <h2 style="margin:12px 0 10px"><?= e($title) ?></h2>
    <p style="color:var(--muted-dark);font-size:17px;line-height:1.55"><?= e($text) ?></p>
  </div>
  <a class="btn btn-lime btn-arrow" href="<?= e($href) ?>"><?= e($label) ?><span class="dot"><?= icon('arrow', '#fff', 16) ?></span></a>
</div></div></section>
<?php }

/** Comparison table. $cols = plan keys; $rows = [label => [v1, v2, v3]]; $hl = index of highlighted column */
function compare_table(string $title, array $cols, array $rows, int $hl, string $note): void { ?>
<section class="section"><div class="wrap">
  <h2 class="h-section center" style="margin-bottom:24px"><?= e($title) ?></h2>
  <div class="table-wrap"><table class="compare">
    <thead><tr><th scope="col">Feature</th>
      <?php foreach ($cols as $i => $k): ?><th scope="col"<?= $i === $hl ? ' class="hl"' : '' ?>><?= e(plan($k)['name']) ?></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
      <?php foreach ($rows as $label => $vals): ?>
        <tr><th scope="row"><?= e($label) ?></th><?php foreach ($vals as $i => $v): ?><td<?= $i === $hl ? ' class="hl"' : '' ?>><?= e($v) ?></td><?php endforeach; ?></tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fineprint center"><?= e($note) ?></p>
</div></section>
<?php }
