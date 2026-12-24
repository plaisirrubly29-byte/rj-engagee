<?php
/**
 * Blocs de contenu : description des champs (formulaires de l'admin) et rendu public.
 * Pour ajouter un bloc : une entrée dans cms_block_types() et un cas dans cms_block_body().
 */

declare(strict_types=1);

function cms_block_types(): array
{
    static $types = null;
    if ($types !== null) {
        return $types;
    }
    $kicker = cms_field('kicker', 'Surtitre', 'text', true);
    $title = cms_field('title', 'Titre', 'text', true);
    $image = cms_field('image', 'Image', 'image');
    $btn = static fn (string $n = '', string $l = 'Bouton'): array => [
        cms_field("btn{$n}_label", "$l — texte", 'text', true),
        cms_field("btn{$n}_link", "$l — lien", 'link'),
    ];
    $bg = cms_field('bg', 'Fond', 'select', false, ['options' => ['' => 'Fond du site', 'white' => 'Blanc', 'soft' => 'Teinte douce', 'dark' => 'Couleur principale']]);

    $types = [
        'banner' => ['label' => 'Bannière', 'icon' => 'image', 'help' => 'Grand titre avec image de fond', 'fields' => [
            $kicker, $title, cms_field('text', 'Texte', 'textarea', true), $image, ...$btn(), ...$btn('2', 'Second bouton'),
        ]],
        'text' => ['label' => 'Texte', 'icon' => 'text', 'help' => 'Paragraphes, listes, liens', 'fields' => [
            $kicker, $title, cms_field('content', 'Contenu', 'rich', true),
            cms_field('align', 'Alignement', 'select', false, ['options' => ['left' => 'À gauche', 'center' => 'Centré']]), $bg,
        ]],
        'image_text' => ['label' => 'Image et texte', 'icon' => 'columns', 'help' => 'Deux colonnes', 'fields' => [
            $image, cms_field('side', 'Position de l’image', 'select', false, ['options' => ['left' => 'À gauche', 'right' => 'À droite']]),
            $kicker, $title, cms_field('content', 'Contenu', 'rich', true), ...$btn(), $bg,
        ]],
        'cards' => ['label' => 'Cartes', 'icon' => 'grid', 'help' => 'Services, atouts, partenaires', 'fields' => [
            $kicker, $title, cms_field('lead', 'Introduction', 'textarea', true),
            cms_field('columns', 'Colonnes sur ordinateur', 'select', false, ['options' => ['3' => '3', '2' => '2', '4' => '4']]),
            cms_field('items', 'Cartes', 'repeater', false, ['item' => 'Carte', 'fields' => [
                $image, $title, cms_field('text', 'Texte', 'textarea', true), ...$btn('', 'Lien'),
            ]]), $bg,
        ]],
        'stats' => ['label' => 'Chiffres clés', 'icon' => 'chart', 'help' => 'Nombres mis en avant', 'fields' => [
            $title, cms_field('items', 'Chiffres', 'repeater', false, ['item' => 'Chiffre', 'fields' => [
                cms_field('value', 'Valeur', 'text'), cms_field('label', 'Libellé', 'text', true),
            ]]), $bg,
        ]],
        'gallery' => ['label' => 'Galerie', 'icon' => 'gallery', 'help' => 'Photos d’activités', 'fields' => [
            $title, cms_field('items', 'Photos', 'repeater', false, ['item' => 'Photo', 'fields' => [
                $image, cms_field('caption', 'Légende', 'text', true),
            ]]), $bg,
        ]],
        'latest' => ['label' => 'Derniers contenus', 'icon' => 'news', 'help' => 'Actualités, formations ou projets, mis à jour seuls', 'fields' => [
            $kicker, $title,
            cms_field('source', 'Contenus affichés', 'select', false, ['options' => ['news' => 'Actualités', 'events' => 'Événements à venir', 'formations' => 'Formations', 'projects' => 'Projets']]),
            cms_field('count', 'Nombre', 'select', false, ['options' => ['3' => '3', '6' => '6', '9' => '9']]), $bg,
        ]],
        'faq' => ['label' => 'Questions fréquentes', 'icon' => 'help', 'help' => 'Questions qui se déplient', 'fields' => [
            $title, cms_field('items', 'Questions', 'repeater', false, ['item' => 'Question', 'fields' => [
                cms_field('q', 'Question', 'text', true), cms_field('a', 'Réponse', 'textarea', true),
            ]]), $bg,
        ]],
        'quote' => ['label' => 'Témoignage', 'icon' => 'quote', 'help' => 'Citation avec portrait', 'fields' => [
            cms_field('text', 'Citation', 'textarea', true), cms_field('author', 'Auteur', 'text'),
            cms_field('role', 'Fonction', 'text', true), $image, $bg,
        ]],
        'video' => ['label' => 'Vidéo', 'icon' => 'video', 'help' => 'YouTube ou Vimeo', 'fields' => [
            $title, cms_field('url', 'Adresse YouTube ou Vimeo', 'link'), cms_field('caption', 'Légende', 'text', true), $bg,
        ]],
        'cta' => ['label' => 'Appel à l’action', 'icon' => 'flag', 'help' => 'Bandeau avec bouton', 'fields' => [
            $title, cms_field('text', 'Texte', 'text', true), ...$btn(),
        ]],
    ];
    return $types;
}

/** Contenu de départ d'un bloc ajouté : visible tout de suite, prêt à être remplacé. */
function cms_block_defaults(string $type): array
{
    $tr = static fn (string $fr, string $ht, string $en): array => ['fr' => $fr, 'ht' => $ht, 'en' => $en];
    $title = $tr('Votre titre', 'Tit ou', 'Your title');
    $text = $tr('Écrivez votre texte ici.', 'Ekri tèks ou isit la.', 'Write your text here.');
    $data = match ($type) {
        'banner', 'cta' => ['title' => $title, 'text' => $text, 'btn_label' => $tr('Devenir membre', 'Vin manm', 'Become a member'), 'btn_link' => 'page:join'],
        'text', 'image_text' => ['title' => $title, 'content' => array_map(static fn (string $s): string => "<p>$s</p>", $text)],
        'cards' => ['title' => $title, 'items' => array_fill(0, 3, ['title' => $title, 'text' => $text])],
        'stats' => ['items' => array_fill(0, 3, ['value' => '0', 'label' => $tr('À compléter', 'Pou konplete', 'To complete')])],
        'latest' => ['title' => $tr('À la une', 'An premye paj', 'Highlights')],
        'faq' => ['title' => $tr('Questions fréquentes', 'Kesyon yo poze souvan', 'Frequently asked questions'), 'items' => [['q' => $tr('Votre question ?', 'Kesyon ou?', 'Your question?'), 'a' => $text]]],
        'quote' => ['text' => $text],
        default => ['title' => $title],
    };
    return cms_clean(cms_block_types()[$type]['fields'], $data);
}

/** Lecture des champs d'un bloc, avec repli français et marqueurs d'édition. */
final class CmsBlock
{
    public function __construct(public readonly int $id, public readonly array $data, private readonly string $path = '')
    {
    }

    /** Texte échappé, éditable directement dans l'éditeur visuel. */
    public function text(string $name): string
    {
        $value = $this->raw($name);
        return $value === '' ? '' : nl2br(e(cms_mark('#' . $this->id . ':' . $this->path . $name, $value)), false);
    }

    public function raw(string $name): string
    {
        $value = $this->data[$name] ?? '';
        if (is_array($value)) {
            $value = ($value[current_lang()] ?? '') ?: ($value['fr'] ?? '');
        }
        return (string) $value;
    }

    /** @return self[] */
    public function items(string $name = 'items'): array
    {
        $out = [];
        foreach ((array) ($this->data[$name] ?? []) as $i => $item) {
            $out[] = new self($this->id, $item, $this->path . "$name.$i.");
        }
        return $out;
    }

    public function image(string $class = '', string $name = 'image', string $alt = ''): string
    {
        $src = $this->raw($name);
        return $src === '' ? '' : '<img class="' . e($class) . '" src="' . e(media_url($src)) . '" alt="' . e($alt) . '" loading="lazy">';
    }

    public function button(string $class, string $n = ''): string
    {
        $link = $this->raw("btn{$n}_link");
        if ($this->raw("btn{$n}_label") === '' || $link === '') {
            return '';
        }
        return '<a class="' . e($class) . '" href="' . e($link === 'page:join' ? join_href() : cms_href($link)) . '"' . (cms_is_external($link) ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . ($link === 'page:join' && member_welcome() ? e(t('member.title')) : $this->text("btn{$n}_label")) . '</a>';
    }

    public function head(bool $center = false): string
    {
        $html = '';
        foreach (['kicker' => '<p class="section-kicker">%s</p>', 'title' => '<h2 class="section-title">%s</h2>', 'lead' => '<p class="section-lead">%s</p>'] as $name => $tpl) {
            $html .= $this->raw($name) !== '' ? sprintf($tpl, $this->text($name)) : '';
        }
        return $html === '' ? '' : '<div class="section-head' . ($center ? ' cb-center' : '') . '">' . $html . '</div>';
    }
}

function cms_block_render(array $row): string
{
    $type = $row['ref'];
    if (!isset(cms_block_types()[$type])) {
        return '';
    }
    $block = new CmsBlock((int) $row['id'], json_decode((string) $row['data'], true) ?: []);
    $body = cms_block_body($type, $block);
    if ($body === '') {
        if (!cms_edit_mode()) {
            return '';
        }
        $body = '<div class="cb-empty">' . e(cms_block_types()[$type]['label']) . ' : bloc vide, cliquez sur « Modifier » pour le remplir.</div>';
    }
    $bg = $block->raw('bg');
    $class = $type === 'cta' ? 'cta-band' : ($type === 'banner' ? 'cb-banner' . ($block->raw('image') !== '' ? ' cb-banner--image' : '') : 'section' . ($bg !== '' ? ' cb-bg-' . $bg : ''));
    return '<section class="cb cb-type-' . e($type) . ' ' . e($class) . '">' . $body . '</section>';
}

function cms_block_body(string $type, CmsBlock $b): string
{
    $wrap = static fn (string $html, string $class = ''): string => $html === '' ? '' : '<div class="container ' . $class . '">' . $html . '</div>';
    switch ($type) {
        case 'banner':
            $actions = $b->button('btn btn-cta btn-lg') . $b->button('btn btn-soft btn-lg', '2');
            return $b->image('cb-banner-bg') . $wrap(
                ($b->raw('kicker') !== '' ? '<p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span>' . $b->text('kicker') . '</p>' : '')
                . '<h1>' . $b->text('title') . '</h1>'
                . ($b->raw('text') !== '' ? '<p class="lead">' . $b->text('text') . '</p>' : '')
                . ($actions !== '' ? '<div class="cb-actions">' . $actions . '</div>' : '')
            );
        case 'text':
            $center = $b->raw('align') === 'center';
            $content = $b->raw('content');
            return $wrap($b->head($center) . ($content !== '' ? '<div class="prose cb-prose">' . cms_rich($content) . '</div>' : ''), 'narrow' . ($center ? ' cb-center' : ''));
        case 'image_text':
            $copy = $b->head() . '<div class="prose cb-prose">' . cms_rich($b->raw('content')) . '</div>' . $b->button('btn btn-cta mt-3');
            return $wrap('<div class="cb-split' . ($b->raw('side') === 'right' ? ' cb-split--right' : '') . '"><div class="cb-split-media">'
                . ($b->image() ?: '<div class="cb-placeholder" aria-hidden="true"></div>') . '</div><div>' . $copy . '</div></div>');
        case 'cards':
            $html = '';
            foreach ($b->items() as $item) {
                $html .= '<article class="cb-card">' . $item->image('cb-card-img')
                    . ($item->raw('title') !== '' ? '<h3>' . $item->text('title') . '</h3>' : '')
                    . ($item->raw('text') !== '' ? '<p>' . $item->text('text') . '</p>' : '')
                    . $item->button('text-link') . '</article>';
            }
            return $wrap($b->head() . ($html !== '' ? '<div class="cb-grid cb-grid--' . (int) $b->raw('columns') . '">' . $html . '</div>' : ''));
        case 'stats':
            $html = '';
            foreach ($b->items() as $item) {
                $html .= '<div><strong>' . $item->text('value') . '</strong><span>' . $item->text('label') . '</span></div>';
            }
            return $wrap($b->head(true) . ($html !== '' ? '<div class="cb-stats">' . $html . '</div>' : ''));
        case 'gallery':
            $html = '';
            foreach ($b->items() as $item) {
                if ($item->raw('image') !== '') {
                    $caption = $item->raw('caption');
                    $html .= '<figure><a href="' . e(media_url($item->raw('image'))) . '" target="_blank" rel="noopener">' . $item->image('', 'image', $caption) . '</a>'
                        . ($caption !== '' ? '<figcaption>' . $item->text('caption') . '</figcaption>' : '') . '</figure>';
                }
            }
            return $wrap($b->head() . ($html !== '' ? '<div class="cb-gallery">' . $html . '</div>' : ''));
        case 'latest':
            return $wrap($b->head() . cms_latest_cards($b->raw('source') ?: 'news', (int) $b->raw('count') ?: 3));
        case 'faq':
            $html = '';
            foreach ($b->items() as $item) {
                if ($item->raw('q') !== '') {
                    $html .= '<details' . (cms_edit_mode() ? ' open' : '') . '><summary>' . $item->text('q') . '</summary><p>' . $item->text('a') . '</p></details>';
                }
            }
            return $wrap($b->head() . ($html !== '' ? '<div class="cb-faq">' . $html . '</div>' : ''), 'narrow');
        case 'quote':
            return $b->raw('text') === '' ? '' : $wrap('<figure class="cb-quote">' . $b->image() . '<blockquote>' . $b->text('text') . '</blockquote>'
                . '<figcaption><strong>' . $b->text('author') . '</strong> ' . $b->text('role') . '</figcaption></figure>', 'narrow');
        case 'video':
            $embed = cms_video_embed($b->raw('url'));
            $frame = $embed === '' ? '' : '<div class="cb-video"><iframe src="' . e($embed) . '" title="' . e($b->raw('title') ?: 'Vidéo') . '" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
            return $wrap($b->head(true) . $frame . ($b->raw('caption') !== '' ? '<p class="cb-caption">' . $b->text('caption') . '</p>' : ''), 'narrow');
        case 'cta':
            return $wrap('<div><h2>' . $b->text('title') . '</h2><p>' . $b->text('text') . '</p></div>' . $b->button('btn btn-cta btn-lg'), 'cta-inner');
    }
    return '';
}

function cms_video_embed(string $url): string
{
    if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1];
    }
    return preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m) ? 'https://player.vimeo.com/video/' . $m[1] : '';
}

function cms_latest_cards(string $source, int $count): string
{
    $sql = [
        'news' => "SELECT * FROM news WHERE status = 'published' ORDER BY published_at DESC, id DESC",
        'formations' => "SELECT * FROM formations WHERE status = 'published' ORDER BY start_date IS NULL, start_date",
        'events' => "SELECT * FROM events WHERE status = 'published' AND (event_date IS NULL OR COALESCE(end_date, event_date) >= '" . date('Y-m-d') . "') ORDER BY event_date IS NULL, event_date",
        'projects' => "SELECT * FROM projects WHERE status = 'published' ORDER BY FIELD(status_label,'now','next','done'), id DESC",
    ][$source] ?? null;
    if ($sql === null) {
        return '';
    }
    $html = '';
    foreach (db()->query($sql . ' LIMIT ' . $count)->fetchAll() as $row) {
        if ($source === 'news') {
            $html .= news_card($row, 'h3');
            continue;
        }
        $href = match ($source) {
            'formations' => page_url('formation', ['id' => $row['id']]),
            'events' => page_url('event', ['id' => $row['id']]),
            default => page_url('projects'),
        };
        $cover = trim((string) ($row['cover_image'] ?? ''));
        $html .= '<article class="cb-card">' . ($cover !== '' ? '<img class="cb-card-img" src="' . e(media_url($cover)) . '" alt="" loading="lazy">' : '')
            . '<h3><a href="' . e($href) . '">' . e(localized($row, 'title')) . '</a></h3><p>' . e(localized($row, CMS_CONTENT[$source]['summary'])) . '</p></article>';
    }
    return $html !== '' ? '<div class="' . ($source === 'news' ? 'nw-grid' : 'cb-grid cb-grid--3') . '">' . $html . '</div>' : '<p class="text-muted">' . e(t($source . '.empty')) . '</p>';
}
