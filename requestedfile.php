<?php

function redirect($url)
{
    if (!headers_sent())
    {
        header('Location: '.$url);
        exit;
    }
    else
    {
        echo '<script type="text/javascript">';
        echo 'window.location.href="'.$url.'";';
        echo '</script>';
        echo '<noscript>';
        echo '<meta http-equiv="refresh" content="0;url='.$url.'" />';
        echo '</noscript>'; exit;
    }
}

function truncate_str($str, $maxlen=17) {
    if ( strlen($str) <= $maxlen ) return $str;

    $newstr = substr($str, 0, $maxlen);
    if ( substr($newstr,-1,1) != ' ' ) $newstr = substr($newstr, 0, strrpos($newstr, " "));

    return $newstr."..";
}


function trim_slogan($string) {

    $trimmed_slogan = substr($string, 0, 17)."..";

    return $trimmed_slogan;
}
?>



