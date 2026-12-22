<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('media');
$adminTitle = 'Médias';
$adminActive = 'media';
require __DIR__ . '/_layout_top.php';
?>
<div data-media-page></div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
