<?php
echo "ЧЕГО СКАЗАТЬ-ТО ХОТЕЛ, МИЛОК?!\n";
$count = 0;
while (($line = fgets(STDIN)) !== false) {
    $a = trim($line);
    // Пока должно быть отдельной фразой, а не три раза в одной строке
    if (preg_match('/^пока\s*!$/iu', $a)) {
        $count++;
    } else {
        $count = 0;
    }
    if ($count == 3) {
        echo "ДО СВИДАНИЯ, МИЛЫЙ!\n";
        break;
    }
    if (str_ends_with($a, '!')) {
        echo "НЕТ, НИ РАЗУ С " . random_int(1930, 1950) . " ГОДА!\n";
    } else {
        echo "АСЬ?! ГОВОРИ ГРОМЧЕ, ВНУЧЕК!\n";
    }
}
