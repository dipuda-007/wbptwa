<?php
$path = __DIR__ . '/application.php';
$content = file_get_contents($path);
$in_php = false;
$depth = 0;
$lines = explode("\n", $content);
foreach ($lines as $num => $line) {
    if (strpos($line, '<?php') !== false) $in_php = true;
    if ($in_php) {
        for ($i=0; $i<strlen($line); $i++) {
            $ch = $line[$i];
            if ($ch === '{') $depth++;
            if ($ch === '}') $depth--;
        }
    }
    if (strpos($line, '?>') !== false) $in_php = false;
    printf("%4d %3d %s\n", $num+1, $depth, trim($line));
}
