<?php
// TEMPORARY — delete this file after debugging.
header('Content-Type: text/plain');

$logoDir = __DIR__ . '/../assets/images/';
echo "Resolved logoDir: " . $logoDir . "\n";
echo "realpath(logoDir): " . realpath($logoDir) . "\n\n";

echo "All files in that directory:\n";
foreach (glob($logoDir . '*') as $f) {
   echo " - " . basename($f) . "\n";
}

echo "\nglob *varendra*logo*.png match:\n";
var_dump(glob($logoDir . '*varendra*logo*.png'));

echo "\nglob *varendra*logo*.jpg match:\n";
var_dump(glob($logoDir . '*varendra*logo*.jpg'));

echo "\nglob *varendra*logo*.jpeg match:\n";
var_dump(glob($logoDir . '*varendra*logo*.jpeg'));