<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }
        .report {
            width: 100%;
            margin: 20px auto;
        }
        .report h1 {
            text-align: center;
        }
        .report table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .report table, .report th, .report td {
            border: 1px solid #000;
        }
        .report th, .report td {
            padding: 8px;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="report">
        <h1><?= ucfirst($reportType) ?> Report</h1>
        <table>
            <thead>
                <tr>
                    <?php foreach (array_keys($data[0]) as $header): ?>
                        <th><?= ucfirst($header) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <?php foreach ($row as $cell): ?>
                            <td><?= htmlspecialchars($cell) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>