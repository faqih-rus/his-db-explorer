<?php
namespace App\Datasource;

/** Kontrak sumber data. Implementasi: Mock (4A) & MysqliReadOnly (4B). */
interface DataSource
{
    public function listDatabases(): array;                 // ['db1', ...] (sudah whitelist)
    public function listTables(string $db): array;          // ['t1', ...] (blocked disembunyikan)
    public function getColumns(string $db, string $table): array; // [['name','type','key'], ...]
    public function getIndexes(string $db, string $table): array; // [['name','cols','unique','type'], ...]
    /** @param array<int,array{col:string,op:string,val:mixed}> $conds */
    public function browse(string $db, string $table, array $conds, int $limit): array; // rows assoc
    /** SELECT hanya kolom $columns (sudah lolos policy). Blocked tidak pernah ikut SELECT.
     *  @param string[] $columns @param array<int,array{col:string,op:string,val:mixed}> $conds */
    public function browseColumns(string $db, string $table, array $columns, array $conds, int $limit): array;
    public function isBigTable(string $db, string $table): bool;
}
