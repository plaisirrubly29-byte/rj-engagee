<?php
require_once __DIR__ . '/../includes/icons.php';
$currentPage = 'member';
$pageTitle = t('member.title') . ' — ' . t('brand.short');
$pageNoindex = true;
header('Cache-Control: no-store, private');
$m = member_user();
$self = base_url('handlers/member.php');
$pending = $m ? null : ($_SESSION['member_email'] ?? null);
$choices = $m ? [] : ($_SESSION['member_choices'] ?? []);
$footerSlim = (bool) $m;
$tabs = [
    'home' => ['home', t('member.dash')], 'posts' => ['bell', t('member.posts')], 'events' => ['calendar', t('nav.events')],
    'trainings' => ['book', t('nav.formations')], 'donations' => ['heart', t('donate.my_donations')], 'profile' => ['user', t('member.profile')],
];
$view = isset($tabs[$_GET['v'] ?? '']) ? $_GET['v'] : 'home';
$to = static fn (string $v, array $more = []): string => page_url('member', ($v === 'home' ? [] : ['v' => $v]) + $more);
if ($m) {
    $posts = member_posts($m);
    $new = array_filter($posts, static fn (array $post): bool => member_post_is_new($m, $post));
    if ($view === 'posts' && $new) {
        db()->prepare('UPDATE members SET posts_seen_at = NOW() WHERE id = ?')->execute([$m['id']]);
    }
    $all = member_registrations($m);
    $mine = array_reverse(array_filter($all, static fn (array $r): bool => $r['state'] !== 'cancelled' && !event_is_past($r))); // le plus proche d'abord
    $past = array_filter($all, static fn (array $r): bool => $r['state'] === 'confirmed' && event_is_past($r));
    $open = array_filter(
        db()->query("SELECT * FROM events WHERE status = 'published' AND registration = 'open' ORDER BY event_date IS NULL, event_date LIMIT 20")->fetchAll(),
        static fn (array $ev): bool => event_is_open($ev) && !in_array($ev['id'], array_column($mine, 'id'), true)
    );
    $requests = member_formation_requests($m);
    $donations = member_donations($m);
    if (!$donations) {
        unset($tabs['donations']);
        $view = $view === 'donations' ? 'home' : $view;
    }
    $stmt = db()->prepare("SELECT 1 FROM newsletter_subscribers WHERE email = ? AND status = 'active'");
    $stmt->execute([$m['email']]);
    $subscribed = (bool) $stmt->fetchColumn();
    $role = implode(' · ', array_filter([$m['role_title'], $m['pole']]));
    $initials = mb_strtoupper(mb_substr($m['first_name'], 0, 1) . mb_substr($m['last_name'], 0, 1));
}
$button = static function (string $do, string $label, string $class = 'btn btn-soft btn-sm', array $fields = []) use ($self): string {
    $html = '<form method="post" action="' . e($self) . '">' . csrf_field() . '<input type="hidden" name="do" value="' . $do . '">';
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . $name . '" value="' . e((string) $value) . '">';
    }
    return $html . '<button class="' . $class . '" type="submit">' . e($label) . '</button></form>';
};
$place = static fn (array $ev): string => implode(' · ', array_filter([(string) $ev['start_time'], (string) $ev['location']]));
$dateBox = static function (array $ev): string {
    $ts = $ev['event_date'] ? (int) strtotime($ev['event_date']) : 0;
    return '<span class="mb-date">' . ($ts ? '<b>' . date('j', $ts) . '</b><span>' . e(NEWS_MONTHS[current_lang()][(int) date('n', $ts) - 1]) . '</span>' : icon('calendar', 24)) . '</span>';
};
/** Ligne d'un événement : inscrit (bouton Annuler) ou ouvert (bouton S'inscrire). */
$eventRow = static function (array $ev) use ($button, $place, $dateBox): string {
    $registered = isset($ev['registration_id']);
    return '<div class="mb-row">' . $dateBox($ev) . '<div class="mb-row-main"><a href="' . e(page_url('event', ['id' => $ev['id']])) . '">' . e(localized($ev, 'title')) . '</a>'
        . ($place($ev) !== '' ? '<small>' . e($place($ev)) . '</small>' : '')
        . ($registered ? '<span class="mb-tag mb-tag--' . ($ev['state'] === 'confirmed' ? 'ok' : 'wait') . '">' . e(t('events.state_' . $ev['state'])) . '</span>' : '') . '</div>'
        . ($registered ? $button('cancel', t('events.cancel'), 'btn btn-soft btn-sm', ['id' => $ev['registration_id']])
            : $button('register', t(event_places_left($ev) === 0 ? 'events.join_waiting' : 'events.register'), 'btn btn-cta btn-sm', ['id' => $ev['id']])) . '</div>';
};
$panelHead = static fn (string $title, string $href = ''): string => '<div class="mb-panel-head"><h2>' . e($title) . '</h2>' . ($href !== '' ? '<a href="' . e($href) . '">' . e(t('member.see_all')) . '</a>' : '') . '</div>';
require __DIR__ . '/../includes/header.php';
?>

<?php if (!$m): ?>
<section class="container mb-login">
  <div>
    <h1><?= e(t('member.title')) ?></h1>
    <p class="lead"><?= e(t($choices ? 'member.choose' : ($pending ? 'member.code_lead' : 'member.lead'))) ?></p>
    <ul class="mb-feats">
      <?php foreach (['posts' => 'bell', 'events' => 'calendar', 'safe' => 'shield'] as $key => $ic): ?><li><span class="mb-ico"><?= icon($ic, 22) ?></span><?= e(t('member.feat_' . $key)) ?></li><?php endforeach; ?>
    </ul>
  </div>
    <div class="member-login">
      <?php if ($choices): ?>
        <?php foreach ($choices as $id => $name): ?><?= $button('choose', $name, 'btn btn-cta w-100 mb-2', ['id' => $id]) ?><?php endforeach; ?>
      <?php elseif ($pending): ?>
      <form method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?><input type="hidden" name="do" value="verify">
        <label class="form-label" for="mb-code"><?= e(t('member.code')) ?></label>
        <input id="mb-code" name="code" class="form-control form-control-lg mb-3 mb-code" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus>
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
</section>
<?php else: ?>
<div class="container mb-shell">
  <aside class="mb-aside">
    <div class="mb-side"><span class="mb-avatar" aria-hidden="true"><?= e($initials) ?></span><div><strong><?= e($m['first_name'] . ' ' . $m['last_name']) ?></strong><small><?= e($m['number']) ?></small></div></div>
    <nav class="mb-nav" aria-label="<?= e(t('member.title')) ?>">
      <?php foreach ($tabs as $v => [$ic, $label]): ?>
      <a href="<?= e($to($v)) ?>"<?= $v === $view ? ' aria-current="page"' : '' ?><?= $v === 'donations' ? ' class="mb-wide"' : '' ?>><?= icon($ic, 22) ?><span><?= e($v === 'home' ? t('nav.home') : $label) ?></span><?php if ($v === 'posts' && $new && $view !== 'posts'): ?><span class="mb-badge"><?= count($new) ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <form method="post" action="<?= e($self) ?>"><?= csrf_field() ?><input type="hidden" name="do" value="logout"><button class="mb-out" type="submit"><?= icon('logout', 22) ?><?= e(t('member.logout')) ?></button></form>
  </aside>

  <div class="mb-main">
    <header class="mb-head">
      <div>
        <h1><?= e($view === 'home' ? str_replace(':name', $m['first_name'], t('member.hello')) : $tabs[$view][1]) ?></h1>
        <?php if ($view === 'home'): ?><p><?= e($role !== '' ? $role : t('member.welcome')) ?></p><?php endif; ?>
      </div>
      <a class="mb-avatar text-decoration-none" href="<?= e($to('profile')) ?>" aria-label="<?= e($initials) ?> — <?= e(t('member.profile')) ?>"><?= e($initials) ?></a>
    </header>

    <?php if ($view === 'home'): $next = $mine[0] ?? null; ?>
    <div class="mb-tiles">
      <?php foreach ([['posts', 'bell', count($new), 'member.new_posts'], ['events', 'calendar', count($mine), 'member.upcoming'], ['events', 'flag', count($past), 'member.history'], ['trainings', 'book', count($requests), 'member.trainings']] as [$v, $ic, $count, $label]): ?>
      <a class="mb-tile" href="<?= e($to($v)) ?>"><span class="mb-ico"><?= icon($ic, 22) ?></span><strong><?= $count ?></strong><span><?= e(t($label)) ?></span></a>
      <?php endforeach; ?>
    </div>
    <div class="mb-cols">
      <div>
        <section class="mb-panel mb-next">
          <h2><?= e(t('member.next_event')) ?></h2>
          <?php if ($next): ?>
          <a class="mb-next-title" href="<?= e(page_url('event', ['id' => $next['id']])) ?>"><?= e(localized($next, 'title')) ?></a>
          <p class="mb-next-meta">
            <?php if ($next['event_date']): ?><span><?= icon('calendar', 18) ?><?= e(implode(', ', array_filter([news_date($next['event_date']), (string) $next['start_time']]))) ?></span><?php endif; ?>
            <?php if ($next['location']): ?><span><?= icon('pin', 18) ?><?= e((string) $next['location']) ?></span><?php endif; ?>
          </p>
          <div class="mb-next-foot">
            <?php if ($soon = member_countdown($next['event_date'])): ?><span class="mb-tag mb-tag--new"><?= e($soon) ?></span><?php endif; ?>
            <span><?= e(t('events.state_' . $next['state'])) ?></span>
          </div>
          <?php else: ?>
          <p class="mb-next-title"><?= e(t('member.no_next')) ?></p>
          <?php if ($open): ?><a class="btn btn-soft btn-sm" href="<?= e($to('events')) ?>"><?= e(t('member.see_events')) ?></a><?php endif; ?>
          <?php endif; ?>
        </section>

        <section class="mb-panel">
          <?= $panelHead(t('member.latest_posts'), $posts ? $to('posts') : '') ?>
          <?php if (!$posts): ?><p class="mb-empty"><?= e(t('member.no_posts')) ?></p><?php endif; ?>
          <?php foreach (array_slice($posts, 0, 3) as $post): ?>
          <div class="mb-row"><span class="mb-ico"><?= icon($post['file'] ? 'download' : 'bell', 22) ?></span><div class="mb-row-main"><a href="<?= e($to('posts', ['a' => $post['id']])) ?>"><?= e(localized($post, 'title')) ?></a><small><?= e(news_date($post['published_at'])) ?></small></div><?php if (member_post_is_new($m, $post)): ?><span class="mb-tag mb-tag--new"><?= e(t('member.new')) ?></span><?php endif; ?></div>
          <?php endforeach; ?>
        </section>

        <?php if ($open): ?>
        <section class="mb-panel">
          <?= $panelHead(t('member.open_events'), $to('events')) ?>
          <?php foreach (array_slice($open, 0, 3) as $ev) { echo $eventRow($ev); } ?>
        </section>
        <?php endif; ?>
      </div>
      <div>
    <?php endif; ?>

    <?php if ($view === 'profile'): ?><div class="mb-cols"><div>
      <section class="mb-panel">
        <form method="post" action="<?= e($self) ?>">
          <?= csrf_field() ?><input type="hidden" name="do" value="profile">
          <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="mb-phone"><?= e(t('member.phone')) ?></label><input id="mb-phone" type="tel" name="phone" class="form-control form-control-lg" maxlength="40" autocomplete="tel" value="<?= e((string) $m['phone']) ?>"></div>
            <div class="col-sm-6"><label class="form-label" for="mb-commune"><?= e(t('member.commune')) ?></label><input id="mb-commune" name="commune" class="form-control form-control-lg" maxlength="120" value="<?= e((string) $m['commune']) ?>"></div>
            <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="mb-news" name="newsletter" value="1"<?= $subscribed ? ' checked' : '' ?>><label class="form-check-label" for="mb-news"><?= e(t('member.newsletter')) ?></label></div></div>
          </div>
          <button class="btn btn-cta mt-3" type="submit"><?= e(t('member.save')) ?></button>
        </form>
        <p class="mb-empty mt-4"><?= e(str_replace(':email', (string) $m['email'], t('member.fixed'))) ?></p>
      </section>
      <section class="mb-panel">
        <?= $panelHead(t('member.account')) ?>
        <div class="mb-actions"><?php if ($donations): ?><a class="btn btn-soft btn-sm d-lg-none" href="<?= e($to('donations')) ?>"><?= e(t('donate.my_donations')) ?></a><?php endif; ?><?= $button('export', t('member.export')) ?><?= $button('logout_all', t('member.logout_all')) ?><?= $button('logout', t('member.logout')) ?></div>
      </section></div><div>
    <?php endif; ?>

    <?php if (in_array($view, ['home', 'profile'], true)): ?>
        <div class="member-card" role="group" aria-label="<?= e(t('member.card')) ?>">
          <img src="<?= e(asset('img/logo-rje.png')) ?>" alt="<?= e(t('brand.name')) ?>">
          <strong class="member-card-name"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></strong>
          <span><?= e($role) ?></span>
          <span class="member-card-foot"><b><?= e($m['number']) ?></b><span><?= e(t('member.since')) ?> <?= date('m/Y', (int) strtotime($m['joined_at'])) ?></span></span>
        </div>
        <?php if ($view === 'home' && (!$m['phone'] || !$m['commune'])): ?>
        <section class="mb-panel mb-todo"><div><h2><?= e(t('member.complete_title')) ?></h2><p><?= e(t('member.complete_text')) ?></p></div><a class="btn btn-cta btn-sm" href="<?= e($to('profile')) ?>"><?= e(t('member.complete_btn')) ?></a></section>
        <?php endif; ?>
        <a class="mb-tile" href="<?= e(page_url('contact')) ?>"><span class="mb-ico"><?= icon('mail', 22) ?></span><span class="mt-2"><?= e(t('member.question')) ?></span></a>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($view === 'posts'): $opened = (int) ($_GET['a'] ?? $posts[0]['id'] ?? 0); ?>
    <section class="mb-panel">
      <?php if (!$posts): ?><p class="mb-empty"><?= e(t('member.no_posts')) ?></p><?php endif; ?>
      <?php foreach ($posts as $post): ?>
      <details class="mb-post"<?= (int) $post['id'] === $opened ? ' open' : '' ?>>
        <summary><span><strong><?= e(localized($post, 'title')) ?></strong><small><?= e(implode(' · ', array_filter([news_date($post['published_at']), (string) $post['pole']]))) ?></small></span><?php if (member_post_is_new($m, $post)): ?><span class="mb-tag mb-tag--new"><?= e(t('member.new')) ?></span><?php endif; ?><?= icon('chevron', 20) ?></summary>
        <div class="prose cb-prose"><?= cms_rich(localized($post, 'body')) ?></div>
        <?php if ($post['file']): ?><a class="btn btn-soft btn-sm" href="<?= e(base_url('handlers/member_file.php?id=' . (int) $post['id'])) ?>"><?= icon('download', 18) ?><span><?= e(t('member.download')) ?> : <?= e((string) $post['file_name']) ?></span></a><?php endif; ?>
      </details>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ($view === 'events'): ?>
    <section class="mb-panel">
      <?= $panelHead(t('member.my_events')) ?>
      <?php if (!$mine): ?><p class="mb-empty"><?= e(t('member.no_next')) ?></p><?php endif; ?>
      <?php foreach ($mine as $r) { echo $eventRow($r); } ?>
    </section>
    <section class="mb-panel">
      <?= $panelHead(t('member.open_events')) ?>
      <?php if (!$open): ?><p class="mb-empty"><?= e(t('member.no_open')) ?></p><?php endif; ?>
      <?php foreach ($open as $ev) { echo $eventRow($ev); } ?>
    </section>
    <?php if ($past): ?>
    <section class="mb-panel">
      <?= $panelHead(t('member.history')) ?>
      <?php foreach ($past as $r): ?><div class="mb-row"><?= $dateBox($r) ?><div class="mb-row-main"><?php if ($r['status'] === 'published'): ?><a href="<?= e(page_url('event', ['id' => $r['id']])) ?>"><?= e(localized($r, 'title')) ?></a><?php else: ?><strong><?= e(localized($r, 'title')) ?></strong><?php endif; ?><small><?= e(event_when($r, true)) ?></small></div><?php if ($r['attended']): ?><span class="mb-tag mb-tag--ok"><?= e(t('member.attended')) ?></span><?php endif; ?></div><?php endforeach; ?>
    </section>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($view === 'trainings'): ?>
    <section class="mb-panel">
      <?= $panelHead(t('member.trainings')) ?>
      <?php if (!$requests): ?><p class="mb-empty"><?= e(t('member.no_requests')) ?></p><?php endif; ?>
      <?php foreach ($requests as $r): ?>
      <div class="mb-row"><span class="mb-ico"><?= icon('book', 22) ?></span><div class="mb-row-main"><strong><?= e((string) $r['formation_title']) ?></strong><small><?= e(news_date($r['created_at'])) ?></small></div><span class="mb-tag<?= $r['status'] === 'answered' ? ' mb-tag--ok' : ($r['status'] === 'archived' ? '' : ' mb-tag--wait') ?>"><?= e(t('member.request_' . $r['status'])) ?></span></div>
      <?php endforeach; ?>
      <a class="btn btn-cta btn-sm mt-3" href="<?= e(page_url('formations')) ?>"><?= e(t('member.see_trainings')) ?></a>
    </section>
    <?php endif; ?>

    <?php if ($view === 'donations'): ?>
    <section class="mb-panel">
      <?php foreach ($donations as $r): ?>
      <div class="mb-row"><span class="mb-ico"><?= icon('heart', 22) ?></span><div class="mb-row-main"><strong><?= e(donation_money($r['amount'], $r['currency'])) ?></strong><small><?= e(news_date($r['received_at'] ?? $r['created_at'])) ?> · <?= e($r['method']) ?></small><span class="mb-tag<?= $r['status'] === 'received' ? ' mb-tag--ok' : ($r['status'] === 'declared' ? ' mb-tag--wait' : '') ?>"><?= e(t('donate.state_' . $r['status'])) ?></span></div><?php if ($r['status'] === 'received'): ?><a class="btn btn-soft btn-sm" href="<?= e(page_url('receipt', ['t' => $r['token']])) ?>"><?= e(t('donate.see_receipt')) ?></a><?php endif; ?></div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
