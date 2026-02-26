<?php

// shared helpers

// Converts characters like <, >, ", ', & into their safe HTML equivalents so user data can never break the page
// layout or inject malicious HTML. For example <script>alert('xss')</script> becomes &lt;script&gt; which the browser displays as plain text 
// instead of executing.
function h(?string $v): string {
    return htmlspecialchars($v ?? '', ENT_QUOTES);
}

function labelFor(string $col): string {
    return ucwords(str_replace('_', ' ', $col));
}

function flash(): string {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if (!$f) return '';
    $color = $f['type'] === 'success' ? '#2a7a2a' : '#a00';
    return "<p style='color:{$color};margin-bottom:12px'>" . h($f['message']) . "</p>";
}

function layout(string $title, string $action, string $body): void {
    $nav = ['list' => 'Browse', 'stats' => 'Stats', 'create' => '+ New'];
    $links = '';
    foreach ($nav as $a => $label) {
        $active = $action === $a ? 'font-weight:bold;text-decoration:underline' : '';
        $links .= "<a href='?action={$a}' style='color:#ccc;margin-right:16px;{$active}'>{$label}</a>";
    }
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>{$title}</title>
        <style>
            body { font-family: monospace; font-size: 13px; background: #f4f4f4; color: #222; margin: 0; }
            header { background: #222; color: #fff; padding: 10px 24px; display: flex; gap: 24px; align-items: center; }
            header strong { margin-right: 16px; }
            main { padding: 24px; max-width: 1200px; margin: 0 auto; }
            table { width: 100%; border-collapse: collapse; background: #fff; }
            th { background: #333; color: #fff; padding: 7px 9px; text-align: left; font-size: 12px; white-space: nowrap; }
            td { padding: 6px 9px; border-bottom: 1px solid #ddd; }
            tr:hover td { background: #f9f9f9; }
            a { color: #0055cc; }
            input, select { font-family: monospace; font-size: 13px; padding: 5px 7px; border: 1px solid #bbb; width: 100%; box-sizing: border-box; }
            button, .btn { font-family: monospace; font-size: 13px; padding: 5px 12px;
                           border: 1px solid #bbb; background: #fff; cursor: pointer; text-decoration: none; color: #222; display: inline-block; }
            .btn-primary { background: #222; color: #fff; border-color: #222; }
            .btn-danger  { background: #900; color: #fff; border-color: #900; }
            .row { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 16px; }
            .col { display: flex; flex-direction: column; gap: 3px; min-width: 120px; }
            .col label { font-size: 11px; font-weight: bold; text-transform: uppercase; }
            .col input, .col select { width: auto; }
            .stat { background:#fff; border:1px solid #ddd; padding:14px 18px; display:inline-block; min-width:140px; margin:0 8px 8px 0; vertical-align:top; }
            .stat small { display:block; font-size:11px; text-transform:uppercase; color:#888; }
            .stat big { font-size:26px; font-weight:bold; }
            .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 24px; max-width: 700px; }
            .form-field { margin-bottom: 12px; }
            .form-field label { display: block; font-size: 11px; font-weight: bold; text-transform: uppercase; margin-bottom: 3px; }
            .null-val { color: #bbb; }
        </style>
    </head>
    <body>
    <header>
        <strong>Small PHP Data Browser</strong>
        {$links}
    </header>
    <main>
    HTML;
    echo flash();
    echo $body;
    echo "</main></body></html>";
}

// views

function view_list(
    array $records, int $total, int $page, int $totalPages,
    array $filters, array $distinct,
    array $allCols, array $textCols
): void {
    // filter bar — one dropdown per text column
    $filterBar = "<form method='get'><input type='hidden' name='action' value='list'><div class='row'>";
    foreach ($textCols as $col) {
        $opts = "<option value=''>All</option>";
        foreach ($distinct[$col] ?? [] as $v) {
            $sel   = ($filters[$col] ?? '') === $v ? 'selected' : '';
            $opts .= "<option value='" . h($v) . "' {$sel}>" . h($v) . "</option>";
        }
        $filterBar .= "<div class='col'><label>" . labelFor($col) . "</label>
                       <select name='{$col}'>{$opts}</select></div>";
    }
    $filterBar .= "<div class='col'><label>&nbsp;</label><button type='submit' class='btn btn-primary'>Filter</button></div>
                   <div class='col'><label>&nbsp;</label><a href='?action=list' class='btn'>Clear</a></div>
                   </div></form>";

    // table header — one <th> per column plus actions
    $ths = "<th>ID</th>";
    foreach ($allCols as $col) {
        $ths .= "<th>" . labelFor($col) . "</th>";
    }
    $ths .= "<th>Actions</th>";

    // table rows — loop columns per record
    $rows = '';
    foreach ($records as $r) {
        $tds = "<td>{$r['id']}</td>";
        foreach ($allCols as $col) {
            $val  = $r[$col] ?? null;
            $disp = $val !== null ? h((string)$val) : "<span class='null-val'>—</span>";
            $tds .= "<td>{$disp}</td>";
        }
        $tds .= "<td style='white-space:nowrap'>
            <a href='?action=view&id={$r['id']}'>View</a> ·
            <a href='?action=edit&id={$r['id']}'>Edit</a> ·
            <form method='post' style='display:inline' onsubmit=\"return confirm('Delete?')\">
                <input type='hidden' name='action' value='delete'>
                <input type='hidden' name='id' value='{$r['id']}'>
                <button type='submit' style='background:none;border:none;color:#900;cursor:pointer;font-family:monospace;padding:0'>Del</button>
            </form>
        </td>";
        $rows .= "<tr>{$tds}</tr>";
    }

    // pagination
    $qs   = http_build_query(array_filter($filters));
    $prev = $page > 1        ? "<a href='?action=list&{$qs}&page=" . ($page-1) . "' class='btn'>← Prev</a>" : '';
    $next = $page < $totalPages ? "<a href='?action=list&{$qs}&page=" . ($page+1) . "' class='btn'>Next →</a>" : '';

    $body = "
        {$filterBar}
        <div class='row' style='margin-bottom:10px'>
            <span>" . number_format($total) . " records — page {$page} of {$totalPages}</span>
            <a href='?action=export_list&" . http_build_query($filters) . "' class='btn'>Export JSON</a>
        </div>
        <div style='overflow-x:auto'>
        <table>
            <thead><tr>{$ths}</tr></thead>
            <tbody>{$rows}</tbody>
        </table>
        </div>
        <div class='row' style='margin-top:12px'>{$prev} <span>Page {$page} / {$totalPages}</span> {$next}</div>
    ";

    layout('Browse', 'list', $body);
}

function view_stats(
    array $overall, array $grouped, ?string $groupBy,
    array $textCols, array $numCols
): void {
    // overall stat boxes — total + one per numeric column
    $boxes = "<div style='margin-bottom:20px'>
        <div class='stat'><small>Total Records</small><big>" . number_format($overall['total']) . "</big></div>";
    foreach ($numCols as $col) {
        $boxes .= "<div class='stat'><small>Avg " . labelFor($col) . "</small>
                   <big>" . ($overall[$col] ?? '—') . "</big></div>";
    }
    $boxes .= "</div>";

    // group picker
    $opts = '';
    foreach ($textCols as $col) {
        $sel   = $groupBy === $col ? 'selected' : '';
        $opts .= "<option value='{$col}' {$sel}>" . labelFor($col) . "</option>";
    }
    $picker = "<form method='get' style='margin-bottom:16px'>
        <input type='hidden' name='action' value='stats'>
        <div class='row'>
            <div class='col'><label>Group by</label><select name='group_by'>{$opts}</select></div>
            <div class='col'><label>&nbsp;</label><button type='submit' class='btn btn-primary'>Apply</button></div>
        </div>
    </form>";

    // grouped table — dynamic columns
    $ths = "<th>" . labelFor($groupBy ?? '') . "</th><th>Count</th>";
    foreach ($numCols as $col) {
        $ths .= "<th>Avg " . labelFor($col) . "</th>";
    }

    $rows = '';
    foreach ($grouped as $r) {
        $tds = "<td>" . h($r['label']) . "</td><td>" . number_format($r['total']) . "</td>";
        foreach ($numCols as $col) {
            $tds .= "<td>" . ($r[$col] ?? '—') . "</td>";
        }
        $rows .= "<tr>{$tds}</tr>";
    }

    $body = "
        {$boxes}
        {$picker}
        <div class='row' style='margin-bottom:10px'>
            <h3>Breakdown by " . labelFor($groupBy ?? '') . "</h3>
            <a href='?action=export_stats&group_by={$groupBy}' class='btn'>Export JSON</a>
        </div>
        <div style='overflow-x:auto'>
        <table>
            <thead><tr>{$ths}</tr></thead>
            <tbody>{$rows}</tbody>
        </table>
        </div>
    ";

    layout('Stats', 'stats', $body);
}

function view_detail(array $record, array $allCols): void {
    $rows = '';
    foreach ($allCols as $col) {
        $val  = $record[$col] ?? null;
        $disp = $val !== null ? h((string)$val) : "<span class='null-val'>—</span>";
        $rows .= "<tr>
            <td style='width:200px;color:#666;white-space:nowrap'>" . labelFor($col) . "</td>
            <td>{$disp}</td>
        </tr>";
    }

    $id   = $record['id'];
    $body = "
        <h3 style='margin-bottom:14px'>Record #{$id}</h3>
        <table style='max-width:600px;background:#fff'>
            <tr><td style='width:200px;color:#666'>ID</td><td>{$id}</td></tr>
            {$rows}
        </table>
        <div class='row' style='margin-top:14px'>
            <a href='?action=edit&id={$id}' class='btn btn-primary'>Edit</a>
            <form method='post' style='display:inline' onsubmit=\"return confirm('Delete this record?')\">
                <input type='hidden' name='action' value='delete'>
                <input type='hidden' name='id' value='{$id}'>
                <button type='submit' class='btn btn-danger'>Delete</button>
            </form>
            <a href='?action=list' class='btn'>← Back</a>
        </div>
    ";

    layout("Record #{$id}", '', $body);
}

function view_form(
    ?array $record, bool $isEdit,
    array $allCols, array $numCols,
    $repo
): void {
    $id     = $record['id'] ?? null;
    $title  = $isEdit ? "Edit Record #{$id}" : 'New Record';
    $action = $isEdit ? 'update' : 'store';
    $idField = $isEdit ? "<input type='hidden' name='id' value='{$id}'>" : '';

    $fields = '';
    foreach ($allCols as $col) {
        $val   = h((string)($record[$col] ?? ''));
        $label = labelFor($col);

        if (in_array($col, $numCols, true)) {
            // numeric — free text input
            $input = "<input type='number' step='any' name='{$col}' value='{$val}'>";
        } else {
            // text — dropdown of known distinct values with free-text fallback
            $distinct = $repo->distinctValues($col);
            if (!empty($distinct)) {
                $opts = "<option value=''>— select —</option>";
                foreach ($distinct as $v) {
                    $sel   = ($record[$col] ?? '') === $v ? 'selected' : '';
                    $opts .= "<option value='" . h($v) . "' {$sel}>" . h($v) . "</option>";
                }
                $input = "<select name='{$col}'>{$opts}</select>";
            } else {
                $input = "<input type='text' name='{$col}' value='{$val}'>";
            }
        }

        $fields .= "<div class='form-field'><label>{$label}</label>{$input}</div>";
    }

    $cancelHref = $isEdit ? "?action=view&id={$id}" : "?action=list";

    $body = "
        <h3 style='margin-bottom:14px'>{$title}</h3>
        <form method='post'>
            <input type='hidden' name='action' value='{$action}'>
            {$idField}
            <div class='form-grid'>{$fields}</div>
            <div class='row' style='margin-top:6px'>
                <button type='submit' class='btn btn-primary'>" . ($isEdit ? 'Save Changes' : 'Create') . "</button>
                " . (!$isEdit ? "<a href='?action=upload' class='btn'>Import CSV</a>" : '') . "
                <a href='{$cancelHref}' class='btn'>Cancel</a>
            </div>
        </form>
    ";

    layout($title, $isEdit ? '' : 'create', $body);
}

function view_upload(bool $isInitialized, array $currentCols): void {
    $schemaInfo = '';
    if ($isInitialized) {
        $cols = implode(', ', $currentCols);
        $schemaInfo = "
            <p style='margin-bottom:12px'>
                <strong>Current schema:</strong> {$cols}
            </p>
            <p style='margin-bottom:16px;color:#666'>
                Appending requires your CSV to have exactly these columns in any order.
                Replacing will wipe all existing data and rebuild the table from the new CSV.
            </p>
        ";
    }

    $replaceCheckbox = $isInitialized
        ? "<div style='margin-bottom:16px'>
               <label>
                   <input type='checkbox' name='replace' value='1'
                          onchange=\"document.getElementById('warn').style.display=this.checked?'block':'none'\">
                   Replace everything (wipe existing data)
               </label>
               <div id='warn' style='display:none;margin-top:8px;padding:8px;background:#fff3f3;border:1px solid #f00;color:#900;font-size:12px'>
                   This will permanently delete all existing records and import the new CSV from scratch.
               </div>
           </div>"
        : "<input type='hidden' name='replace' value='1'>";

    $body = "
        <h3 style='margin-bottom:14px'>
            " . ($isInitialized ? 'Upload CSV' : 'Getting Started — Upload a CSV to initialize the database') . "
        </h3>
        {$schemaInfo}
        <form method='post' enctype='multipart/form-data' style='max-width:500px'>
            <input type='hidden' name='action' value='upload'>
            <div class='form-field'>
                <label>CSV File</label>
                <input type='file' name='csv' accept='.csv' required>
                <div style='margin-top:4px;font-size:11px;color:#888'>
                    First row must be column headers. All subsequent rows are treated as data.
                </div>
            </div>
            {$replaceCheckbox}
            <div class='row' style='margin-top:12px'>
                <button type='submit' class='btn btn-primary'>Upload</button>
                " . ($isInitialized ? "<a href='?action=list' class='btn'>Cancel</a>" : '') . "
            </div>
        </form>
    ";

    layout('Upload CSV', 'upload', $body);
}
