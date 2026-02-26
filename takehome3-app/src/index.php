<?php

$assets = require __DIR__ . '/assets.php';

$filters = [
    'department' => $_GET['department'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
];

$assets = get_assets($pdo, $filters);

$departments = $pdo
    ->query('SELECT DISTINCT department FROM assets ORDER BY department')
    ->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html>

<head>
    <title>Assets</title>
</head>

<body>
    <h1>Asset List</h1>

    <form method="get" action="">

        <label>
            Department:
            <select name="department">
                <option value="">ALL</option>
                <?php foreach ($departments as $dep): ?>
                    <option value="<?= htmlspecialchars($dep) ?>"
                        <?php
                        // Keep the dropdown showing previous selection after submit 
                        echo $filters['department'] === $dep ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dep) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            From:
            <input type="date" name="date_from"
                    value="<?= htmlspecialchars($filters['date_from']) ?>">
        </label>
        <label>
            From:
            <input type="date" name="date_to"
                    value="<?= htmlspecialchars($filters['date_to']) ?>">
        </label>

        <button type="submit">Filter</button>
        <a href="?">Reset</a>
    </form>

    <table border="1" cellpadding="5">
        <tr>
            <th>Name</th>
            <th>Department</th>
            <th>Status</th>
            <th>Created</th>
        </tr>

        <?php foreach ($assets as $asset): ?>
            <tr>
                <td><?= htmlspecialchars($asset['name']) ?></td>
                <td><?= htmlspecialchars($asset['department']) ?></td>
                <td><?= htmlspecialchars($asset['status']) ?></td>
                <td><?= $asset['created_at'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>

</html>