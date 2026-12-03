<?php
require __DIR__ . '/../src/Dataset.php';
use NesraVomigarbi\EinbuergerungstestDeutschland\Dataset;
assert(count(Dataset::questions()) === 460) || exit(1);
assert(count(Dataset::questions('Bayern')) === 10) || exit(1);
assert(count(Dataset::questions('bundesweit')) === 300) || exit(1);
assert(count(Dataset::bundeslaender()) === 16) || exit(1);
assert(Dataset::question('DE-ALLG-001')['teil'] === 'I') || exit(1);
foreach (Dataset::TABLES as $t) { if (!Dataset::table($t)) exit(1); }
echo "ok\n";
