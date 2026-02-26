<?php

function seed(PDO $db, string $csvPath): int {
    $csv = fopen($csvPath, 'r');
    if (!$csv) {
        throw new RuntimeException("Cannot open CSV: $csvPath");
    }

    // Read headers 
    $rawHeaders = fgetcsv($csv);
    $headers = array_map(fn($h) => normalizeColumnName($h), $rawHeaders);

    // figure out data types by using first 50 rows of CSV file
    $sampleRows = [];
    while (count($sampleRows) < 50 && ($row = fgetcsv($csv)) !== false) {
        $sampleRows[] = $row;
    }
    $types = sniffTypes($headers, $sampleRows);

    // Build and execute CREATE TABLE
    $columnDefs = ['id INTEGER PRIMARY KEY AUTOINCREMENT'];
    foreach ($headers as $i => $col) {
        $columnDefs[] = "$col {$types[$i]}";
    }
    $db->exec('DROP TABLE IF EXISTS data');
    $db->exec('CREATE TABLE data (' . implode(', ', $columnDefs) . ')');

    // Build prepared INSERT from headers 
    $colList = implode(', ', $headers);
    $placeholders = implode(', ', array_fill(0, count($headers), '?'));
    $stmt = $db->prepare("INSERT INTO data ($colList) VALUES ($placeholders)");

    // Insert sample rows already read, then stream the rest 
    $count = 0;
    $db->beginTransaction();

    $insertRow = function(array $row) use ($stmt, $types, &$count) {
        $values = [];
        foreach ($row as $i => $val) {
            if (!isset($types[$i])) continue;
            $values[] = coerce($val, $types[$i]);
        }
        $stmt->execute($values);
        $count++;
    };

    foreach ($sampleRows as $row) $insertRow($row);
    while (($row = fgetcsv($csv)) !== false) $insertRow($row);

    $db->commit();
    fclose($csv);

    return $count;
}

// Helper functions

/**
 * Normalize a CSV header into a safe SQL column name.
 * "Race/Ethnicity" → "race_ethnicity"
 */
function normalizeColumnName(string $header): string {
    $name = strtolower(trim($header));
    $name = preg_replace('/[^a-z0-9]+/', '_', $name);
    return trim($name, '_');
}

/**
 * Sniff column types by sampling rows.
 * If every non-empty value in a column parses as numeric → REAL, else TEXT.
 */
function sniffTypes(array $headers, array $rows): array {
    $types = array_fill(0, count($headers), 'REAL'); // assume numeric, disprove below

    foreach ($headers as $i => $_) {
        foreach ($rows as $row) {
            $val = trim($row[$i] ?? '');
            if ($val === '') continue;
            if (!is_numeric($val)) {
                $types[$i] = 'TEXT';
                break; // one non-numeric value is enough to decide
            }
        }
    }

    return $types;
}

/**
 * Coerce a CSV string value to the appropriate PHP type for PDO binding.
 */
function coerce(string $val, string $type): mixed {
    $val = trim($val);
    if ($val === '') return null;
    return $type === 'REAL' ? (float) $val : $val;
}

// Append
function appendSeed(PDO $db, string $csvPath, array $existingTypes): array {
    $csv = fopen($csvPath, 'r');
    if (!$csv) {
        throw new RuntimeException("Cannot open CSV: $csvPath");
    }

    $rawHeaders = fgetcsv($csv);
    $headers    = array_map(fn($h) => normalizeColumnName($h), $rawHeaders);

    // 'Strict match' pattern for incoming headers
    $incoming = array_combine($headers, array_fill(0, count($headers), null));
    $missing  = array_diff_key($existingTypes, $incoming);
    $extra    = array_diff_key($incoming, $existingTypes);

    if (!empty($missing) || !empty($extra)) {
        fclose($csv);
        $errors = [];
        if (!empty($missing)) {
            $errors[] = "Missing columns: " . implode(', ', array_keys($missing));
        }
        if (!empty($extra)) {
            $errors[] = "Unexpected columns: " . implode(', ', array_keys($extra));
        }
        return ['success' => false, 'error' => implode(' | ', $errors)];
    }

    //Headers match -> insert rows using existing types
    $types = array_values($existingTypes);
    $colList = implode(', ', $headers);
    $placeholders = implode(', ', array_fill(0, count($headers), '?'));
    $stmt = $db->prepare("INSERT INTO data ($colList) VALUES ($placeholders)");

    $count = 0;
    $db->beginTransaction();
    while (($row = fgetcsv($csv)) !== false ) {
        $values = [];
        foreach ($row as $i => $val) {
            if (!isset($types[$i])) continue;
            $values[] = coerce($val, $types[$i]);
        }
        $stmt->execute($values);
        $count++;
    }
    $db->commit();
    fclose($csv);

    return ['success' => true, 'count' => $count];
}
