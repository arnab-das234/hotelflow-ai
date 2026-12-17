<?php
// Dev-only probe: prove the local PHP build can talk to the local PostgreSQL via PDO.
// Usage: source scripts/dev/env.sh && set -a && . .tooling/pg-connection.env && set +a && php scripts/dev/db-probe.php
$g = static fn (string $k) => getenv($k) ?: '';
$dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $g('PGHOST'), $g('PGPORT'), $g('PGDATABASE'));
$pdo = new PDO($dsn, $g('PGUSER'), '');
$row = $pdo->query('select version(), current_user, current_database()')->fetch(PDO::FETCH_NUM);
echo "PDO pgsql OK\n  server:  {$row[0]}\n  user:    {$row[1]}\n  database: {$row[2]}\n";
