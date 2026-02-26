<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Repository.php';
require_once __DIR__ . '/../views/app.php';
require_once __DIR__ . '/../db/seed.php';

session_start();

$repo = new Repository(Database::connect());
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$textCols = $repo->getTextColumns();
$numCols = $repo->getNumericColumns();
$allCols = $repo->getColumns();

// mutations (POST)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($action) {
        case 'upload':
            if (!empty($_FILES['csv']['tmp_name'])) {
                $tmpPath = $_FILES['csv']['tmp_name'];
                $replace = !empty($_POST['replace']);
                if ($replace) {
                    $count = seed(Database::connect(), $tmpPath);
                    // reload repo so schema reflects new table
                    $repo = new Repository(Database::connect());
                    $_SESSION['flash'] = ['type' => 'success', 'message' => "Replaced. $count records imported."];
                    header("Location: ?action=list"); exit;
                } else {
                    $result = appendSeed(Database::connect(), $tmpPath, $repo->getColumnTypes());
                    if ($result['success']) {
                        $_SESSION['flash'] = ['type' => 'success', 'message' => "{$result['count']} records appended."];
                        header("Location: ?action=list"); exit;
                    } else {
                        $_SESSION['flash'] = ['type' => 'error', 'message' => "Schema mismatch — {$result['error']}"];
                        header("Location: ?action=upload"); exit;
                    }
                }
            }
            $_SESSION['flash'] = ['type' => 'error', 'message' => "No file received."];
            header("Location: ?action=upload"); exit;

        case 'store':
            $id = $repo->create($_POST);
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Record #$id created."];
            header("Location: ?action=view&id=$id"); exit;

        case 'update':
            $id = (int) $_POST['id'];
            error_log("UPDATE id=$id POST=" . json_encode($_POST));
            $repo->update($id, $_POST);
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Record #$id updated."];
            header("Location: ?action=view&id=$id"); exit;

        case 'delete':
            $id = (int) $_POST['id'];
            $repo->delete($id);
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Record #$id deleted."];
            header("Location: ?action=list"); exit;
    }
}

// reads (GET)

// Will have you upload CSV is DB is not init
if (!$repo->isInitialized() && $action !== 'upload') {
    header("Location: ?action=upload");
    exit;
}

switch ($action) {
    case 'upload':
        view_upload($repo->isInitialized(), $repo->getColumns());
        break;

    case 'export_list':
        $filters = array_filter(array_intersect_key($_GET, array_flip($textCols)));
        $records = $repo->findAll($filters, 1, PHP_INT_MAX);
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="export-list.json"');
        echo json_encode([
            'exported_at' => date('c'),
            'filters'     => $filters ?: null,
            'total'       => count($records),
            'records'     => $records,
        ], JSON_PRETTY_PRINT);
        exit;

    case 'export_stats':
        $groupBy = in_array($_GET['group_by'] ?? '', $textCols)
            ? $_GET['group_by']
            : ($textCols[0] ?? null);
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="export-stats.json"');
        echo json_encode([
            'exported_at' => date('c'),
            'group_by'    => $groupBy,
            'overall'     => $repo->overallStats(),
            'breakdown'   => $groupBy ? $repo->statsByGroup($groupBy) : [],
        ], JSON_PRETTY_PRINT);
        exit;

    case 'list':
    default:
        // only allow filtering on known text columns
        $filters = array_filter(array_intersect_key($_GET, array_flip($textCols)));
        $perPage = 25;
        $total = $repo->count($filters);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $distinct = array_combine(
            $textCols,
            array_map(fn($c) => $repo->distinctValues($c), $textCols)
        );
        view_list(
            $repo->findAll($filters, $page, $perPage),
            $total, $page, $pages,
            $filters, $distinct,
            $allCols, $textCols
        );
        break;

    case 'stats':
        $groupBy = in_array($_GET['group_by'] ?? '', $textCols)
            ? $_GET['group_by']
            : ($textCols[0] ?? null);
        view_stats(
            $repo->overallStats(),
            $groupBy ? $repo->statsByGroup($groupBy) : [],
            $groupBy,
            $textCols,
            $numCols
        );
        break;

    case 'view':
        $record = $repo->find((int) ($_GET['id'] ?? 0));
        if (!$record) { header("Location: ?action=list"); exit; }
        view_detail($record, $allCols);
        break;

    case 'create':
        view_form(null, false, $allCols, $numCols, $repo);
        break;

    case 'edit':
        $record = $repo->find((int) ($_GET['id'] ?? 0));
        if (!$record) { header("Location: ?action=list"); exit; }
        view_form($record, true, $allCols, $numCols, $repo);
        break;
}
