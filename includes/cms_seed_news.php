<?php
/**
 * Enrichit une seule fois les deux premières actualités (voir cms_migrate).
 * Un article déjà modifié par l'équipe n'est pas touché ; l'ancienne version reste dans l'Historique.
 */

declare(strict_types=1);

function cms_seed_news(): void
{
    $media = db()->prepare('INSERT IGNORE INTO cms_media (path, name, mime, size, width, height) VALUES (?, ?, ?, ?, ?, ?)');
    foreach (['site-couverture' => 'Site du RJE sur ordinateur et téléphone', 'site-telephone' => 'Adhésion et espace membre sur téléphone', 'site-mission' => 'Page À propos du site', 'feuille-de-route' => 'Feuille de route : cinq étapes'] as $name => $label) {
        $file = dirname(__DIR__) . "/uploads/actu-$name.jpg";
        if (is_file($file)) {
            [$width, $height] = getimagesize($file) ?: [null, null];
            $media->execute(["uploads/actu-$name.jpg", $label, 'image/jpeg', filesize($file), $width, $height]);
        }
    }
    $photos = static fn (string $a, string $b): string => '<p><img src="uploads/actu-site-mission.jpg" alt="' . $a . '"><img src="uploads/actu-site-telephone.jpg" alt="' . $b . '"></p>';
    $articles = [
        'lancement-site' => [
            'old' => 'Le Réseau Jeunesse Engagée met en ligne sa première vitrine institutionnelle trilingue. Les contenus restent soumis à validation de la Direction.',
            'cover' => 'uploads/actu-site-couverture.jpg',
            'excerpt' => [
                'fr' => 'Mission, formations, projets, adhésion : tout le RJE est maintenant au même endroit, en français, en kreyòl et en anglais.',
                'ht' => 'Misyon, fòmasyon, pwojè, adezyon: tout RJE nan yon sèl kote kounye a, an franse, an kreyòl ak an angle.',
                'en' => 'Mission, trainings, projects, membership: everything about RJE is now in one place, in French, Kreyòl and English.',
            ],
            'content' => [
                'fr' => '<p>Le Réseau Jeunesse Engagée a maintenant son site officiel. Jeunes, familles et partenaires peuvent y découvrir le réseau, suivre ses activités et nous écrire, depuis un téléphone ou un ordinateur.</p>'
                    . '<h2>Ce que vous pouvez y faire</h2><ul><li>Découvrir notre mission, nos valeurs et <a href="page:charter">notre Charte</a>.</li><li>Consulter les <a href="page:formations">formations</a> et demander à participer.</li><li>Suivre nos <a href="page:projects">projets</a> et nos actualités.</li><li>Faire une <a href="page:join">demande d’adhésion</a> en ligne.</li><li>Nous proposer un <a href="page:partnerships">partenariat</a> ou nous <a href="page:contact">écrire</a>.</li></ul>'
                    . '<h2>Le site en images</h2>' . $photos('La page À propos du site du RJE sur ordinateur', 'La demande d’adhésion et l’espace membre sur téléphone')
                    . '<h2>Trois langues, un seul réseau</h2><p>Chaque page existe en français, en kreyòl et en anglais. Le bouton de langue se trouve en haut de l’écran.</p>'
                    . '<h2>Un espace pour les membres</h2><p>Les membres du RJE ont aussi <a href="page:member">leur espace</a>. Ils s’y connectent avec leur courriel, sans mot de passe, pour retrouver leurs annonces, leurs événements et leurs informations.</p>'
                    . '<h2>Et maintenant ?</h2><p>Ce site va évoluer avec le réseau. Certains contenus sont encore en cours de validation par la Direction. Une remarque ou une idée ? <a href="page:contact">Dites-le-nous</a>.</p>',
                'ht' => '<p>Réseau Jeunesse Engagée gen sit ofisyèl li kounye a. Jèn yo, fanmi yo ak patnè yo ka dekouvri rezo a, swiv aktivite li yo epi ekri nou, sou telefòn oswa sou òdinatè.</p>'
                    . '<h2>Sa ou ka fè sou sit la</h2><ul><li>Dekouvri misyon nou, valè nou yo ak <a href="page:charter">Chat nou an</a>.</li><li>Gade <a href="page:formations">fòmasyon yo</a> epi mande pou patisipe.</li><li>Swiv <a href="page:projects">pwojè nou yo</a> ak nouvèl nou yo.</li><li>Fè yon <a href="page:join">demann adezyon</a> sou entènèt.</li><li>Pwopoze nou yon <a href="page:partnerships">patenarya</a> oswa <a href="page:contact">ekri nou</a>.</li></ul>'
                    . '<h2>Sit la an imaj</h2>' . $photos('Paj Sou nou sou sit RJE a, sou òdinatè', 'Demann adezyon ak espas manm sou telefòn')
                    . '<h2>Twa lang, yon sèl rezo</h2><p>Chak paj egziste an franse, an kreyòl ak an angle. Bouton lang lan anlè ekran an.</p>'
                    . '<h2>Yon espas pou manm yo</h2><p>Manm RJE yo gen <a href="page:member">espas pa yo</a> tou. Yo konekte ak imèl yo, san modpas, pou yo jwenn anons yo, evènman yo ak enfòmasyon yo.</p>'
                    . '<h2>E kounye a?</h2><p>Sit sa a ap grandi ansanm ak rezo a. Direksyon an ap valide kèk kontni toujou. Ou gen yon remak oswa yon lide? <a href="page:contact">Di nou sa</a>.</p>',
                'en' => '<p>Réseau Jeunesse Engagée now has its official website. Young people, families and partners can discover the network, follow its activities and write to us, from a phone or a computer.</p>'
                    . '<h2>What you can do there</h2><ul><li>Discover our mission, our values and <a href="page:charter">our Charter</a>.</li><li>Browse the <a href="page:formations">trainings</a> and ask to take part.</li><li>Follow our <a href="page:projects">projects</a> and our news.</li><li>Send a <a href="page:join">membership application</a> online.</li><li>Suggest a <a href="page:partnerships">partnership</a> or <a href="page:contact">write to us</a>.</li></ul>'
                    . '<h2>The website in pictures</h2>' . $photos('The About page of the RJE website on a computer', 'The membership application and member area on a phone')
                    . '<h2>Three languages, one network</h2><p>Every page exists in French, Kreyòl and English. The language button is at the top of the screen.</p>'
                    . '<h2>A space for members</h2><p>RJE members also have <a href="page:member">their own area</a>. They sign in with their email, without a password, to find their announcements, events and information.</p>'
                    . '<h2>What comes next?</h2><p>This website will grow with the network. Some content is still being validated by the Direction. A comment or an idea? <a href="page:contact">Tell us</a>.</p>',
            ],
        ],
        'feuille-de-route' => [
            'old' => 'Le plan technologique propose un diagnostic, des fondations, une gestion interne progressive, puis des services adaptés aux besoins du réseau.',
            'cover' => 'uploads/actu-feuille-de-route.jpg',
            'excerpt' => [
                'fr' => 'Cinq étapes pour donner au RJE des outils numériques simples, sûrs et utiles à ses membres.',
                'ht' => 'Senk etap pou bay RJE zouti nimerik ki senp, ki an sekirite e ki itil manm li yo.',
                'en' => 'Five steps to give RJE digital tools that are simple, safe and useful to its members.',
            ],
            'content' => [
                'fr' => '<p>Comment le numérique peut-il aider le RJE à mieux former, mieux organiser et mieux rassembler ? C’est la question à laquelle répond la feuille de route proposée sur 12 mois par le Responsable IT du réseau.</p>'
                    . '<h2>Les cinq étapes proposées</h2><ol><li><strong>Mois 1, comprendre.</strong> Écouter les responsables et faire le point sur les besoins.</li><li><strong>Mois 2 et 3, poser les bases.</strong> Un site officiel, des adresses professionnelles et des comptes protégés.</li><li><strong>Mois 4 à 6, organiser.</strong> L’adhésion en ligne, le registre des membres et la gestion des activités.</li><li><strong>Mois 7 à 9, améliorer.</strong> Des outils plus simples et des indicateurs pour suivre les progrès.</li><li><strong>Mois 10 à 12, faire le bilan.</strong> Évaluer les usages avant de décider d’une application ou d’une plateforme de formation.</li></ol>'
                    . '<h2>Nos principes</h2><ul><li>Partir des besoins des personnes, pas de la technologie.</li><li>Penser d’abord au téléphone et aux connexions limitées.</li><li>Demander seulement les données personnelles nécessaires, et les protéger.</li><li>Choisir des solutions simples, adaptées aux moyens du réseau.</li></ul>'
                    . '<blockquote>S’engager, apprendre, innover, agir : le numérique est un moyen au service de cette devise.</blockquote>'
                    . '<h2>Une proposition ouverte</h2><p>Cette feuille de route est une proposition. La Direction valide les choix importants, le budget et les échéances. Vous avez des compétences à partager ou une idée ? <a href="page:join">Rejoignez le RJE</a> ou <a href="page:contact">écrivez-nous</a>.</p>',
                'ht' => '<p>Kijan teknoloji ka ede RJE fòme pi byen, òganize pi byen e rasanble pi byen? Se kesyon sa a fèy wout 12 mwa Responsab IT rezo a pwopoze a reponn.</p>'
                    . '<h2>Senk etap yo</h2><ol><li><strong>Mwa 1, konprann.</strong> Koute responsab yo epi fè pwen sou bezwen yo.</li><li><strong>Mwa 2 ak 3, mete baz yo.</strong> Yon sit ofisyèl, adrès pwofesyonèl ak kont ki pwoteje.</li><li><strong>Mwa 4 a 6, òganize.</strong> Adezyon sou entènèt, rejis manm yo ak jesyon aktivite yo.</li><li><strong>Mwa 7 a 9, amelyore.</strong> Zouti ki pi senp ak endikatè pou swiv pwogrè yo.</li><li><strong>Mwa 10 a 12, fè bilan.</strong> Gade kijan moun yo sèvi ak zouti yo anvan nou deside sou yon aplikasyon oswa yon platfòm fòmasyon.</li></ol>'
                    . '<h2>Prensip nou yo</h2><ul><li>Kòmanse ak bezwen moun yo, pa ak teknoloji a.</li><li>Panse ak telefòn anvan, epi ak koneksyon ki fèb.</li><li>Mande sèlman done pèsonèl ki nesesè, epi pwoteje yo.</li><li>Chwazi solisyon senp, ki koresponn ak mwayen rezo a.</li></ul>'
                    . '<blockquote>Angaje, aprann, inove, aji: teknoloji se yon mwayen pou sèvi deviz sa a.</blockquote>'
                    . '<h2>Yon pwopozisyon ouvè</h2><p>Fèy wout sa a se yon pwopozisyon. Se Direksyon an ki valide gwo chwa yo, bidjè a ak dat yo. Ou gen konpetans pou pataje oswa yon lide? <a href="page:join">Vin jwenn RJE</a> oswa <a href="page:contact">ekri nou</a>.</p>',
                'en' => '<p>How can digital tools help RJE train better, organise better and bring people together? That is the question behind the 12-month roadmap proposed by the network’s IT lead.</p>'
                    . '<h2>The five proposed steps</h2><ol><li><strong>Month 1, understand.</strong> Listen to those in charge and take stock of the needs.</li><li><strong>Months 2 and 3, lay the foundations.</strong> An official website, professional addresses and protected accounts.</li><li><strong>Months 4 to 6, organise.</strong> Online membership, the member register and activity management.</li><li><strong>Months 7 to 9, improve.</strong> Simpler tools and indicators to follow progress.</li><li><strong>Months 10 to 12, review.</strong> Look at how the tools are used before deciding on an app or a training platform.</li></ol>'
                    . '<h2>Our principles</h2><ul><li>Start from people’s needs, not from technology.</li><li>Think of phones and limited connections first.</li><li>Ask only for the personal data we need, and protect it.</li><li>Choose simple solutions that fit the network’s means.</li></ul>'
                    . '<blockquote>Engage, learn, innovate, act: digital tools are a means to serve this motto.</blockquote>'
                    . '<h2>An open proposal</h2><p>This roadmap is a proposal. The Direction approves the major choices, the budget and the schedule. Do you have skills to share or an idea? <a href="page:join">Join RJE</a> or <a href="page:contact">write to us</a>.</p>',
            ],
        ],
    ];
    foreach ($articles as $slug => $a) {
        $stmt = db()->prepare('SELECT * FROM news WHERE slug = ?');
        $stmt->execute([$slug]);
        $n = $stmt->fetch();
        if (!$n || !empty($n['cover_image']) || trim(strip_tags(html_entity_decode((string) $n['content_fr'], ENT_QUOTES, 'UTF-8'))) !== $a['old']) {
            continue;
        }
        cms_revision('content', 'news:' . $n['id'], 'Avant mise en page : ' . $n['title_fr']);
        db()->prepare('UPDATE news SET cover_image = ?, excerpt_fr = ?, excerpt_ht = ?, excerpt_en = ?, content_fr = ?, content_ht = ?, content_en = ? WHERE id = ?')
            ->execute([$a['cover'], ...array_values($a['excerpt']), ...array_values($a['content']), $n['id']]);
    }
}
