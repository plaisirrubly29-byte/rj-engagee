<?php
/** Présentation des actualités : même carte partout, avec une image même sans photo. */

declare(strict_types=1);

const NEWS_PER_PAGE = 13; // une à la une, puis quatre rangées de trois
const NEWS_MONTHS = [
    'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
    'ht' => ['janvye', 'fevriye', 'mas', 'avril', 'me', 'jen', 'jiyè', 'out', 'septanm', 'oktòb', 'novanm', 'desanm'],
    'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
];

/** « 23 décembre 2026 », dans la langue du visiteur. */
function news_date(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    if (!$ts) {
        return '';
    }
    $month = NEWS_MONTHS[current_lang()][(int) date('n', $ts) - 1];
    return current_lang() === 'en' ? $month . date(' j, Y', $ts) : date('j', $ts) . ' ' . $month . date(' Y', $ts);
}

function news_minutes(array $n): int
{
    $text = strip_tags((string) ($n['content_' . current_lang()] ?: $n['content_fr']));
    return max(1, (int) round(count(preg_split('/\s+/u', trim($text)) ?: []) / 200));
}

/** Date et temps de lecture. */
function news_meta(array $n): string
{
    $date = news_date($n['published_at']);
    return '<p class="nw-meta">' . ($date !== '' ? '<time datetime="' . e(substr((string) $n['published_at'], 0, 10)) . '">' . e($date) . '</time>' : '')
        . '<span>' . e(str_replace(':n', (string) news_minutes($n), t('news.minutes'))) . '</span></p>';
}

/** Photo de couverture, ou visuel aux couleurs du RJE s'il n'y en a pas. */
function news_cover(array $n, bool $lazy = true): string
{
    return !empty($n['cover_image'])
        ? '<img src="' . e(media_url((string) $n['cover_image'])) . '" alt=""' . ($lazy ? ' loading="lazy"' : ' fetchpriority="high"') . '>'
        : '<span class="nw-brand"><img src="' . e(asset('img/logo-rje.png')) . '" alt=""></span>';
}

function news_card(array $n, string $heading = 'h2', bool $feature = false): string
{
    $href = e(page_url('article', ['id' => $n['id']]));
    return '<article class="nw-card' . ($feature ? ' nw-card--feature' : '') . '"><div class="nw-cover">' . news_cover($n, !$feature) . '</div><div class="nw-body">'
        . ($feature ? '<span class="news-feature-label">' . e(t('home.news_featured')) . '</span>' : '') . news_meta($n)
        . "<$heading><a href=\"$href\">" . e(localized($n, 'title')) . "</a></$heading><p>" . e(localized($n, 'excerpt')) . '</p>'
        . '<span class="nw-more" aria-hidden="true">' . e(t('common.read_more')) . ' →</span></div></article>';
}

/** Reportages de presse (liste « RJE dans les médias »). */
function press_items(array $items, string $tag = 'h3'): string
{
    ob_start();
    foreach ($items as $item) {
        $links = [];
        foreach ([1, 2, 3] as $n) {
            if (($item["m$n"] ?? '') !== '') {
                $links[] = [$item["m$n"], cms_is_external($item["u$n"] ?? '') ? $item["u$n"] : ''];
            }
        }
        $photo = (string) ($item['photo'] ?? '');
        ?>
    <article class="hx-press-item<?= $photo === '' ? ' is-text' : '' ?>">
      <?php if ($photo !== ''): ?><div class="hx-press-photo" data-cms-list="home.press"><img src="<?= e(media_url($photo)) ?>" alt="" loading="lazy"></div><?php endif; ?>
      <div>
        <<?= $tag ?>><?= e($item['t'] ?? '') ?></<?= $tag ?>>
        <p class="hx-press-text"><?= e($item['d'] ?? '') ?></p>
        <?php if (array_filter(array_column($links, 1))): ?><p class="hx-press-label"><?= e(t('home.press_links')) ?></p><?php endif; ?>
        <?php if ($links): ?>
        <ul class="hx-press-links" data-cms-list="home.press">
          <?php foreach ($links as [$media, $url]): ?>
          <li><?php if ($url !== ''): ?><a class="btn btn-cta" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e(t('home.press_read', ['media' => $media])) ?></a><?php else: ?><span><?= e($media) ?></span><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </article>
        <?php
    }
    return (string) ob_get_clean();
}
