<?php

function h($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}


function validate_review($rating, $comment) {
    if ($rating < 1 || $rating > 5) return 'Rating harus 1 sampai 5.';
    if (mb_strlen($comment) < 3 || mb_strlen($comment) > 1000) return 'Komentar harus 3 sampai 1000 karakter.';
    return '';
}