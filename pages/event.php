<?php
$currentPage = 'events';
$ev = null;
try {
    $stmt = db()->prepare("SELECT * FROM events WHERE id = ? AND status = 'published'");
    $stmt->execute([(int) ($_GET['id'] ?? 0)]);
    $ev = $stmt->fetch();
} catch (Throwable $e) {}

if (!$ev) {
    flash('warning', t('events.missing'));
    redirect('index.php?page=events');
}

$pageTitle = localized($ev, 'title') . ' — ' . t('brand.short');
$pageDescription = meta_text(localized($ev, 'summary') ?: localized($ev, 'content'));
$pageImage = $ev['cover_image'] ? media_url((string) $ev['cover_image']) : '';
$open = event_is_open($ev);
$left = $open ? event_places_left($ev) : null;
if ($ev['event_date'] && $ev['location']) { // date et lieu exigés par Google
    $pageSchema = array_filter([
        '@type' => 'Event',
        'name' => localized($ev, 'title'),
        'description' => $pageDescription,
        'startDate' => $ev['event_date'] . ($ev['start_time'] ? 'T' . substr((string) $ev['start_time'], 0, 5) : ''),
        'endDate' => $ev['end_date'] ?: null,
        'location' => ['@type' => 'Place', 'name' => $ev['location'], 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $ev['location'], 'addressCountry' => 'HT']],
        'image' => share_url($pageImage !== '' ? $pageImage : asset('img/partage-rje.jpg')),
        'url' => share_url(page_url('event', ['id' => $ev['id'], 'lang' => current_lang()])),
        'organizer' => schema_organization(),
    ]);
}
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><a href="<?= e(page_url('events')) ?>"><?= e(t('nav.events')) ?></a></p>
    <h1><?= e(localized($ev, 'title')) ?></h1>
    <p class="lead"><?= e(localized($ev, 'summary')) ?></p>
    <?php if (only_french($ev)): ?><p class="only-fr"><?= e(t('common.only_french')) ?></p><?php endif; ?>
    <div class="meta-row">
      <?php if ($when = event_when($ev, true)): ?><span class="meta-pill"><?= e($when) ?></span><?php endif; ?>
      <?php if ($ev['location']): ?><span class="meta-pill"><?= e($ev['location']) ?></span><?php endif; ?>
    </div>
  </div>
</section>

<section data-cms-section="content" class="section">
  <div class="container<?= $open ? '' : ' narrow' ?>">
    <div class="<?= $open ? 'event-layout' : '' ?>">
      <div>
        <?php if ($ev['cover_image']): ?><img class="article-cover" src="<?= e(media_url((string) $ev['cover_image'])) ?>" alt=""><?php endif; ?>
        <div class="prose cb-prose"><?= cms_rich(localized($ev, 'content')) ?></div>
        <?php if (!$open): ?><p class="mt-4"><strong><?= e(t(event_is_past($ev) ? 'events.is_past' : 'events.closed')) ?></strong></p><?php endif; ?>
      </div>
      <?php if ($open): ?>
      <aside id="inscription" class="fd-form-card">
        <div class="fd-form-head">
          <h2><?= e(t('events.register')) ?></h2>
          <p><?= e($left === null ? t('events.form_lead') : ($left === 0 ? t('events.full') : str_replace(':n', (string) $left, t('events.places_left')))) ?></p>
        </div>
        <form class="needs-validation fd-form" method="post" action="<?= e(base_url('handlers/event_register.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
          <div class="honeypot" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="fd-form-grid">
            <div class="fd-field fd-field--full"><label class="form-label" for="ev-name"><?= e(t('formations.fields.name')) ?> *</label><input id="ev-name" name="full_name" class="form-control" required maxlength="160" autocomplete="name"></div>
            <div class="fd-field fd-field--full"><label class="form-label" for="ev-email"><?= e(t('formations.fields.email')) ?> *</label><input id="ev-email" type="email" name="email" class="form-control" required maxlength="190" autocomplete="email"></div>
            <div class="fd-field fd-field--full"><label class="form-label" for="ev-phone"><?= e(t('formations.fields.phone')) ?></label><input id="ev-phone" type="tel" name="phone" class="form-control" maxlength="40" autocomplete="tel"></div>
          </div>
          <button type="submit" class="btn btn-cta btn-lg w-100"><?= e(t($left === 0 ? 'events.join_waiting' : 'events.register')) ?></button>
          <p class="fd-form-note"><?= e(t('events.note')) ?> <a href="<?= e(page_url('privacy')) ?>"><?= e(t('nav.privacy')) ?></a></p>
        </form>
      </aside>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
