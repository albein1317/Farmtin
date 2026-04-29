<?php
include 'conection.php';
include 'sessioncontroller.php';

// Query: number of users per crop
$sql = "SELECT crop, COUNT(DISTINCT user_id) AS user_count
        FROM farmer_dashboard_data
        GROUP BY crop";
$result = $conn->query($sql);

// Prepare arrays for Chart.js
$crops = [];
$user_counts = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $crops[] = $row['crop'];
        $user_counts[] = $row['user_count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Reports - Farmtin</title>
  <link rel="stylesheet" href="design.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .report-container {
      max-width: 900px;
      margin: 0 auto;
      padding: 20px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 24px;
    }
    table th, table td {
      border: 1px solid #ccc;
      padding: 8px;
      text-align: center;
    }
    table th {
      background: #f1f1f1;
    }
    .print-btn {
      margin-top: 20px;
      padding: 10px 18px;
      font-size: 1.1em;
      background: #2e7d32;
      color: #fff;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }
    .print-btn:hover {
      background: #1b5e20;
    }
  </style>
</head>
<body class="admin-reports-page">
<?php include 'menu.php'; ?>

<div class="report-container">
  <h2 style="text-align:center; margin-bottom: 18px;">User–Crop Report</h2>

  <!-- Report Table -->
  <table>
    <tr>
      <th>Crop</th>
      <th>Number of Users</th>
    </tr>
    <?php foreach ($crops as $i => $crop): ?>
      <tr>
        <td><?= htmlspecialchars($crop) ?></td>
        <td><?= htmlspecialchars($user_counts[$i]) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <!-- Graph -->
  <canvas id="cropChart" width="400" height="200"></canvas>

  <script>
    const ctx = document.getElementById('cropChart').getContext('2d');
    const cropChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($crops) ?>,
        datasets: [{
          label: 'Number of Users',
          data: <?= json_encode($user_counts) ?>,
          backgroundColor: 'rgba(46, 125, 50, 0.6)',
          borderColor: 'rgba(46, 125, 50, 1)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false },
          title: { display: true, text: 'Users vs Crops' }
        },
        scales: {
          y: { beginAtZero: true }
        }
      }
    });
  </script>

  <!-- Print Button -->
  <button class="print-btn" onclick="window.print()">Print Report</button>
</div>
</body>
</html>