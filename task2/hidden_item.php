<?php
/**
 * Task 2: Hidden Item
 * Logic: Navigate from X going Up, then Right, then Down.
 */

$gridStr = <<<EOD
########
#......#
#.###..#
#...#.##
#X#....#
########
EOD;

$lines = explode("\n", str_replace("\r", "", trim($gridStr)));
$grid = [];
$startX = -1;
$startY = -1;

// 1. Memetakan grid ke array dan mencari koordinat X
foreach ($lines as $y => $line) {
    $row = str_split($line);
    $grid[] = $row;
    $xPos = array_search('X', $row);
    if ($xPos !== false) {
        $startX = $xPos;
        $startY = $y;
    }
}

echo "Starting position: (x: $startX, y: $startY)\n\n";

$height = count($grid);
$width = count($grid[0]);

$probableLocations = [];

// Syarat: Langkah harus lebih dari 0 (minimal 1 langkah)
// A. Bergerak ke UTARA (Up) A step(s)
$upPositions = [];
$currY = $startY - 1;
while ($currY >= 0 && $grid[$currY][$startX] === '.') {
    $upPositions[] = ['x' => $startX, 'y' => $currY];
    $currY--; // Terus melangkah ke atas
}

// B. Dari setiap titik Utara, bergerak ke TIMUR (Right) B step(s)
$rightPositions = [];
foreach ($upPositions as $pos) {
    $currX = $pos['x'] + 1;
    while ($currX < $width && $grid[$pos['y']][$currX] === '.') {
        $rightPositions[] = ['x' => $currX, 'y' => $pos['y']];
        $currX++; // Terus melangkah ke kanan
    }
}

// C. Dari setiap titik Timur, bergerak ke SELATAN (Down) C step(s)
foreach ($rightPositions as $pos) {
    $currY = $pos['y'] + 1;
    while ($currY < $height && $grid[$currY][$pos['x']] === '.') {
        $probableLocations[] = ['x' => $pos['x'], 'y' => $currY];
        $currY++; // Terus melangkah ke bawah
    }
}

// Menghilangkan duplikat jika ada jalur yang berujung pada titik yang sama
$uniqueLocations = [];
foreach ($probableLocations as $loc) {
    $key = $loc['x'] . ',' . $loc['y'];
    $uniqueLocations[$key] = $loc;
}

echo "Probable Item Coordinate Points (x, y):\n";
if (empty($uniqueLocations)) {
    echo "No valid locations found based on the rules.\n";
} else {
    foreach ($uniqueLocations as $loc) {
        echo "- (" . $loc['x'] . ", " . $loc['y'] . ")\n";
    }
}

// Bonus Point: Menandai kemungkinan lokasi dengan simbol '$'
foreach ($uniqueLocations as $loc) {
    $grid[$loc['y']][$loc['x']] = '$';
}

echo "\nGrid with Probable Locations marked as '$':\n";
foreach ($grid as $row) {
    echo implode("", $row) . "\n";
}
