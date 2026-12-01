<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// Prueba de instalación: se ejecuta explícitamente en una base aislada terminada en _test.
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$db = DB::connection();
if (! $app->environment('testing') || ! str_ends_with($db->getDatabaseName(), '_test')) {
    fwrite(STDERR, "Solo se permite APP_ENV=testing y una base con sufijo _test.\n");
    exit(1);
}
function digestTables($db, ?array $columns = null): array
{
    if ($columns === null) {
        $columns = [];
        foreach ($db->select("SELECT table_name,column_name FROM information_schema.columns WHERE table_schema='public' AND table_name IN (SELECT tablename FROM pg_tables WHERE schemaname='public') ORDER BY table_name,ordinal_position") as $column) {
            $columns[$column->table_name][] = $column->column_name;
        }
    }
    $hashes = [];
    foreach ($columns as $table => $fields) {
        $select = implode(',', array_map(fn ($field) => '"'.$field.'"', $fields));
        $rows = array_map(fn ($row) => json_encode($row, JSON_UNESCAPED_UNICODE), $db->select('SELECT '.$select.' FROM "'.$table.'"'));
        sort($rows);
        $hashes[$table] = ['rows' => count($rows), 'hash' => hash('sha256', implode("\n", $rows))];
    }

    return [$columns, $hashes];
}
[$columns, $before] = digestTables($db);
if (Artisan::call('app:database-upgrade', ['--yes' => true]) !== 0) {
    fwrite(STDERR, "Falló la primera actualización.\n");
    exit(1);
}
[, $after] = digestTables($db, $columns);
if ($before !== $after) {
    fwrite(STDERR, "Cambió el contenido de columnas existentes.\n");
    exit(1);
}
[, $first] = digestTables($db);
if (Artisan::call('app:database-upgrade', ['--yes' => true]) !== 0) {
    exit(1);
}
[, $second] = digestTables($db);
if ($first !== $second) {
    fwrite(STDERR, "La repetición modificó registros.\n");
    exit(1);
}
echo 'INCREMENTAL_OK: columnas y registros originales conservados en '.count($before).' tablas; segunda ejecución idéntica.'.PHP_EOL;
