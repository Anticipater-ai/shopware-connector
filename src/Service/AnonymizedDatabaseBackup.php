<?php declare(strict_types=1);

namespace Anticipater\AiMaintenance\Service;

use Doctrine\DBAL\Connection;
use RuntimeException;

class AnonymizedDatabaseBackup
{
    private const MASKED_COLUMN_PATTERN = '/(?:email|mail|first_name|firstname|last_name|lastname|name|street|zipcode|city|phone|mobile|password|hash|token|secret|iban|bic|vat|tax|birthday|birthdate|customer_number|order_number)/i';
    private const KEEP_COLUMN_PATTERN = '/^(?:id|version_id|parent_id|product_id|created_at|updated_at|active|position|quantity|price|amount|currency_id|language_id|sales_channel_id)$/i';

    public function __construct(private readonly Connection $connection)
    {
    }

    public function create(string $targetDirectory): string
    {
        if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0770, true) && !is_dir($targetDirectory)) {
            throw new RuntimeException(sprintf('Backup directory "%s" could not be created.', $targetDirectory));
        }

        $backupPath = $targetDirectory . '/database-anonymized.jsonl';
        $handle = fopen($backupPath, 'wb');

        if ($handle === false) {
            throw new RuntimeException(sprintf('Backup file "%s" could not be opened.', $backupPath));
        }

        fwrite($handle, json_encode([
            'type' => 'anticipater-shopware-anonymized-database-backup',
            'createdAt' => gmdate(DATE_ATOM),
        ], JSON_THROW_ON_ERROR) . PHP_EOL);

        foreach ($this->connection->createSchemaManager()->listTableNames() as $tableName) {
            $quotedTable = $this->connection->quoteIdentifier($tableName);
            $result = $this->connection->executeQuery(sprintf('SELECT * FROM %s', $quotedTable));

            while (($row = $result->fetchAssociative()) !== false) {
                fwrite($handle, json_encode([
                    'table' => $tableName,
                    'row' => $this->anonymizeRow($tableName, $row),
                ], JSON_THROW_ON_ERROR) . PHP_EOL);
            }
        }

        fclose($handle);

        return $backupPath;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function anonymizeRow(string $tableName, array $row): array
    {
        $anonymized = [];

        foreach ($row as $column => $value) {
            $anonymized[$column] = $this->anonymizeValue($tableName, (string) $column, $value);
        }

        return $anonymized;
    }

    private function anonymizeValue(string $tableName, string $column, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (preg_match(self::KEEP_COLUMN_PATTERN, $column) === 1) {
            return $value;
        }

        if (preg_match(self::MASKED_COLUMN_PATTERN, $column) !== 1) {
            return $value;
        }

        $fingerprint = substr(hash('sha256', $tableName . ':' . $column . ':' . (string) $value), 0, 16);

        if (str_contains(strtolower($column), 'email') || str_contains(strtolower($column), 'mail')) {
            return sprintf('anon-%s@example.invalid', $fingerprint);
        }

        if (is_numeric($value)) {
            return crc32($fingerprint);
        }

        return sprintf('anon-%s', $fingerprint);
    }
}
