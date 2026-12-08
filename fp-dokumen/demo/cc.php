<?php
/**
 * FP EPL: cyclomatic complexity (McCabe, decision points + 1) per method,
 * counted with PHP's tokenizer.
 *
 * Usage: php cc.php <file.php> [method]   (reads stdin when file is "-")
 * Counted: if, elseif, for, foreach, while, case, catch, ?:, ??, &&, ||, and, or.
 */

$file = $argv[1] ?? '';
$only = $argv[2] ?? null;
$code = $file === '-' ? stream_get_contents(STDIN) : @file_get_contents($file);
if ($code === false || $code === '') {
    fwrite(STDERR, "Usage: php cc.php <file.php|-> [method]\n");
    exit(1);
}

$decision = [T_IF, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE, T_CASE, T_CATCH, T_BOOLEAN_AND, T_BOOLEAN_OR, T_LOGICAL_AND, T_LOGICAL_OR, T_COALESCE];
$tokens = token_get_all($code);
$methods = [];
$n = count($tokens);
for ($i = 0; $i < $n; $i++) {
    if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) {
        continue;
    }
    // Method name.
    $j = $i + 1;
    while ($j < $n && !(is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) && $tokens[$j] !== '(') {
        $j++;
    }
    if ($tokens[$j] === '(') {
        continue; // closure
    }
    $name = $tokens[$j][1];
    $start_line = $tokens[$i][2];
    // Body.
    while ($j < $n && $tokens[$j] !== '{' && $tokens[$j] !== ';') {
        $j++;
    }
    if ($tokens[$j] === ';') {
        continue; // abstract
    }
    $depth = 0;
    $cc = 1;
    $end_line = $start_line;
    for (; $j < $n; $j++) {
        $t = $tokens[$j];
        if ($t === '{' || (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES]))) {
            $depth++;
        } elseif ($t === '}') {
            $depth--;
            if ($depth === 0) {
                break;
            }
        } elseif ($t === '?') {
            $cc++;
        } elseif (is_array($t)) {
            if (in_array($t[0], $decision, true)) {
                $cc++;
            }
            $end_line = $t[2] + substr_count($t[1], "\n");
        }
    }
    $i = $j;
    $methods[$name] = ['cc' => $cc, 'lines' => $end_line - $start_line + 1];
}

if ($only) {
    if (!isset($methods[$only])) {
        fwrite(STDERR, "Method $only not found.\n");
        exit(1);
    }
    printf("%d %d\n", $methods[$only]['cc'], $methods[$only]['lines']);
    exit(0);
}
uasort($methods, function ($a, $b) { return $b['cc'] <=> $a['cc']; });
foreach ($methods as $name => $m) {
    printf("%-40s CC %4d  %5d baris\n", $name, $m['cc'], $m['lines']);
}
