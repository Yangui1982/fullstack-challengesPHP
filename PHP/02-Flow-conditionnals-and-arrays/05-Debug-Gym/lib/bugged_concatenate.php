<?php

declare(strict_types=1);

function bugged_concatenate(array $array): string
{
    $concatenated_string = "";

    foreach ($array as $element) {
        $concatenated_string = $concatenated_string + $element;
    }

    return strtoupper($concatenated_string);
}

function build_1984_title(): string
{
    return bugged_concatenate(1, "9", 84, " ", "George Orwell");
}
