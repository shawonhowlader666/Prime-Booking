<?php
$c = file_get_contents('scratch/pb_source/pb_live_search.html');
$pos = strpos($c, 'window.params =');
if ($pos !== false) {
    echo substr($c, $pos, 2000);
}
