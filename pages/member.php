<?php
$currentPage = 'member';
$pageTitle = t('member.title') . ' — ' . t('brand.short');
$pageNoindex = true;
header('Cache-Control: no-store, private');
$m = member_user();
$self = base_url('handlers/member.php');
$pending = $m ? null : ($_SESSION['member_email'] ?? null);
$choices = $m ? [] : ($_SESSION['member_choices'] ?? []);
if ($m) {
    $posts = member_posts($m);
    $all = member_registrations($m);
    $mine = array_filter($all, static fn (array $r): bool => $r['state'] !== 'cancelled' && !event_is_past($r));
    $past = array_filter($all, static fn (array $r): bool => $r['state'] === 'confirmed' && event_is_past($r));
    $open = array_filter(
        db()->query("SELECT * FROM events WHERE status = 'published' AND registration = 'open' ORDER BY event_date IS NULL, event_date LIMIT 20")->fetchAll(),
        static fn (array $ev): bool => event_is_open($ev) && !in_array($ev['id'], array_column($mine, 'id'), true)
    );
    $requests = member_formation_requests($m);
    $donations = member_donations($m);
    $stmt = db()->prepare("SELECT 1 FROM newsletter_subscribers WHERE email = ? AND status = 'active'");
    $stmt->execute([$m['email']]);
    $subscribed = (bool) $stmt->fetchColumn();
}
$button = static function (string $do, string $label, string $class = 'btn btn-soft btn-sm', array $fields = []) use ($self): string {
    $html = '<form method="post" action="' . e($self) . '">' . csrf_field() . '<input type="hidden" name="do" value="' . $do . '">';
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . $name . '" value="' . e((string) $value) . '">';
    }
    return $html . '<button class="' . $class . '" type="submit">' . e($label) . '</button></form>';
};
require __DIR__ . '/../includes/header.php';
?>

<?php if (!$m): ?>
<section class="page-hero">
  <div class="container">
    <h1><?= e(t('member.title')) ?></h1>
    <p class="lead"><?= e(t($choices ? 'member.choose' : ($pending ? 'member.code_lead' : 'member.lead'))) ?></p>
    <div class="member-login">
      <?php if ($choices): ?>
        <?php foreach ($choices as $id => $name): ?><?= $button('choose', $name, 'btn btn-cta w-100 mb-2', ['id' => $id]) ?><?php endforeach; ?>
      <?php elseif ($pending): ?>
      <form method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?><input type="hidden" name="do" value="verify">
        <label class="form-label" for="mb-code"><?= e(t('member.code')) ?></label>
        <input id="mb-code" name="code" class="form-control form-control-lg mb-3" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus>
        <button class="btn btn-cta w-100" type="submit"><?= e(t('member.sign_in')) ?></button>
      </form>
      <div class="d-flex flex-wrap gap-2 mt-3"><?= $button('code', t('member.resend'), 'btn btn-soft btn-sm', ['email' => $pending]) ?><?= $button('restart', t('member.other_email')) ?></div>
      <p class="mt-3 mb-0"><small><?= e(t('member.code_help')) ?></small></p>
      <?php else: ?>
      <form method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?><input type="hidden" name="do" value="code">
        <label class="form-label" for="mb-email"><?= e(t('member.email')) ?></label>
        <input id="mb-email" type="email" name="email" class="form-control form-control-lg mb-3" required maxlength="190" autocomplete="email">
        <button class="btn btn-cta w-100" type="submit"><?= e(t('member.get_code')) ?></button>
      </form>
      <p class="mt-3 mb-0"><a href="<?= e(page_url('join')) ?>"><?= e(t('member.not_member')) ?></a></p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php else: ?>

<section class="page-hero">
  <div class="container member-top">
    <div>
      <h1><?= e(str_replace(':name', $m['first_name'], t('member.hello'))) ?></h1>
      <p class="lead"><?= e(t('member.welcome')) ?></p>
      <nav class="member-nav" aria-label="<?= e(t('member.title')) ?>">
        <a href="#annonces"><?= e(t('member.posts')) ?></a><a href="#evenements"><?= e(t('member.events')) ?></a><a href="#formations"><?= e(t('member.trainings')) ?></a><a href="#profil"><?= e(t('member.profile')) ?></a>
      </nav>
    </div>
    <div class="member-card">
      <img src="<?= e(asset('img/logo-rje.png')) ?>" alt="<?= e(t('brand.name')) ?>" height="36">
      <strong class="member-card-name"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></strong>
      <span><?= e(implode(' · ', array_filter([$m['role_title'], $m['pole']]))) ?></span>
      <span class="member-card-foot"><b><?= e($m['number']) ?></b><span><?= e(t('member.since')) ?> <?= date('m/Y', (int) strtotime($m['joined_at'])) ?></span></span>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container member-space">
    <section id="annonces">
      <h2><?= e(t('member.posts')) ?></h2>
      <?php if (!$posts): ?><p class="text-muted"><?= e(t('member.no_posts')) ?></p><?php endif; ?>
      <?php foreach ($posts as $i => $post): ?>
      <details class="member-item"<?= $i === 0 ? ' open' : '' ?>>
        <summary><strong><?= e(localized($post, 'title')) ?></strong> <small><?= date('d/m/Y', (int) strtotime((string) $post['published_at'])) ?><?= $post['pole'] ? ' · ' . e($post['pole']) : '' ?></small></summary>
        <div class="prose cb-prose"><?= cms_rich(localized($post, 'body')) ?></div>
        <?php if ($post['file']): ?><p class="mb-0"><a class="btn btn-soft btn-sm" href="<?= e(base_url('handlers/member_file.php?id=' . (int) $post['id'])) ?>"><?= e(t('member.download')) ?> : <?= e((string) $post['file_name']) ?></a></p><?php endif; ?>
      </details>
      <?php endforeach; ?>
    </section>

    <section id="evenements">
      <h2><?= e(t('member.events')) ?></h2>
      <?php if (!$mine && !$open && !$past): ?><p class="text-muted"><?= e(t('events.empty')) ?></p><?php endif; ?>
      <?php foreach ($mine as $r): ?>
      <div class="member-item member-row"><div><strong><a href="<?= e(page_url('event', ['id' => $r['id']])) ?>"><?= e(localized($r, 'title')) ?></a></strong><small><?= e(implode(' · ', array_filter([event_when($r), (string) $r['location']]))) ?></small><small><b><?= e(t('events.state_' . $r['state'])) ?></b></small></div><?= $button('cancel', t('events.cancel'), 'btn btn-soft btn-sm', ['id' => $r['registration_id']]) ?></div>
      <?php endforeach; ?>
      <?php foreach ($open as $ev): $full = event_places_left($ev) === 0; ?>
      <div class="member-item member-row"><div><strong><a href="<?= e(page_url('event', ['id' => $ev['id']])) ?>"><?= e(localized($ev, 'title')) ?></a></strong><small><?= e(implode(' · ', array_filter([event_when($ev), (string) $ev['location']]))) ?></small></div><?= $button('register', t($full ? 'events.join_waiting' : 'events.register'), 'btn btn-cta btn-sm', ['id' => $ev['id']]) ?></div>
      <?php endforeach; ?>
      <?php if ($past): ?>
      <details class="member-item"><summary><strong><?= e(t('member.history')) ?></strong> <small><?= count($past) ?></small></summary>
        <ul class="mb-0"><?php foreach ($past as $r): ?><li><?= e(localized($r, 'title')) ?>, <?= e(event_when($r)) ?><?= $r['attended'] ? ' (' . e(t('member.attended')) . ')' : '' ?></li><?php endforeach; ?></ul>
      </details>
      <?php endif; ?>
    </section>

    <section id="formations">
      <h2><?= e(t('member.trainings')) ?></h2>
      <?php foreach ($requests as $r): ?>
      <div class="member-item member-row"><div><strong><?= e((string) $r['formation_title']) ?></strong><small><?= date('d/m/Y', (int) strtotime($r['created_at'])) ?></small></div><span class="meta-pill"><?= e(t('member.request_' . $r['status'])) ?></span></div>
      <?php endforeach; ?>
      <p><a href="<?= e(page_url('formations')) ?>"><?= e(t('member.see_trainings')) ?></a></p>
    </section>

    <?php if ($donations): ?>
    <section id="dons">
      <h2><?= e(t('donate.my_donations')) ?></h2>
      <?php foreach ($donations as $r): ?>
      <div class="member-item member-row"><div><strong><?= e(donation_money($r['amount'], $r['currency'])) ?></strong><small><?= date('d/m/Y', (int) strtotime($r['received_at'] ?? $r['created_at'])) ?> · <?= e($r['method']) ?></small><small><?= e(t('donate.state_' . $r['status'])) ?></small></div><?php if ($r['status'] === 'received'): ?><a class="btn btn-soft btn-sm" href="<?= e(page_url('receipt', ['t' => $r['token']])) ?>"><?= e(t('donate.see_receipt')) ?></a><?php endif; ?></div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section id="profil">
      <h2><?= e(t('member.profile')) ?></h2>
      <div class="member-item">
        <form method="post" action="<?= e($self) ?>">
          <?= csrf_field() ?><input type="hidden" name="do" value="profile">
          <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="mb-phone"><?= e(t('member.phone')) ?></label><input id="mb-phone" type="tel" name="phone" class="form-control" maxlength="40" autocomplete="tel" value="<?= e((string) $m['phone']) ?>"></div>
            <div class="col-sm-6"><label class="form-label" for="mb-commune"><?= e(t('member.commune')) ?></label><input id="mb-commune" name="commune" class="form-control" maxlength="120" value="<?= e((string) $m['commune']) ?>"></div>
            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="mb-news" name="newsletter" value="1"<?= $subscribed ? ' checked' : '' ?>><label class="form-check-label" for="mb-news"><?= e(t('member.newsletter')) ?></label></div></div>
          </div>
          <button class="btn btn-cta btn-sm mt-3" type="submit"><?= e(t('member.save')) ?></button>
        </form>
        <p class="mt-3 mb-0"><small><?= e(str_replace(':email', (string) $m['email'], t('member.fixed'))) ?> <a href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a></small></p>
      </div>
      <div class="d-flex flex-wrap gap-2"><?= $button('export', t('member.export')) ?><?= $button('logout_all', t('member.logout_all')) ?><?= $button('logout', t('member.logout')) ?></div>
    </section>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
