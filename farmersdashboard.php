<?php
include 'sessioncontroller.php';
include 'conection.php';

/*
// Fetch crop options from crop_conditions table (used to populate the form)
$crop_options = [];
$crop_result = $conn->query("SELECT DISTINCT crop FROM crop_conditions ORDER BY crop ASC");
if ($crop_result) {
  while ($row = $crop_result->fetch_assoc()) {
    $crop_options[] = $row['crop'];
  }
}
*/

$message = '';
$recommendation = '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Farmer Dashboard - Farm System</title>
  <link rel="stylesheet" href="design.css">
  <style>
    body {
      margin: 0;
    }
    .container {
      max-width: 900px;
      margin: 0 auto;
      padding: 2%;
    }
    .page-heading {
      font-size: 1.8em;
      text-align: center;
      margin-bottom: 18px;
      color: #2e7d32;
      width: 100%;
    }
    .dashboard-main {
      display: flex;
      gap: 40px;
      justify-content: center;
      align-items: flex-start;
      margin-top: 20px;
      backdrop-filter: blur(3px);
      -webkit-backdrop-filter: blur(3px);
    }
    .dashboard-form-section {
      flex: 1;
      max-width: 100%;
      background: rgba(255, 255, 255, 0.14);
      border-radius: 16px;
      box-shadow: 0 4px 16px rgba(46,125,50,0.10);
      padding: 36px 30px;
      backdrop-filter: blur(3px);
      -webkit-backdrop-filter: blur(3px);
    }
    .dashboard-form label {
      margin-top: 18px;
      font-size: 1em;
    }
    .dashboard-form input, .dashboard-form select {
      margin-bottom: 18px;
      font-size: 1em;
      padding: 10px 8px;
    }
    .dashboard-form button {
      width: 100%;
      font-size: 1em;
      padding: 14px 0;
      margin-top: 18px;
    }
    .message, .error {
      font-size: 1em;
    }
    @media (max-width: 1200px) {
      .dashboard-main {
        flex-direction: column;
        gap: 0;
      }
      .dashboard-form-section {
        max-width: 100%;
        margin-bottom: 32px;
        padding: 28px 16px;
      }
    }
  </style>
</head>

<body class="farmersdashboard-page">
<?php include 'menu.php';?>

<div class="container">
  <h2 class="page-heading">Farmer Dashboard</h2>
  <div class="dashboard-main">
    <div class="dashboard-form-section">
      <?php if ($message): ?>
        <div class="<?= strpos($message, 'success') !== false ? 'message' : 'error' ?>">
          <?= htmlspecialchars($message) ?>
        </div>
      <?php endif; ?>
      <form class="dashboard-form" action="recommendation.php" method="POST">
        <label for="soil_condition">Soil Condition</label>
        <select name="soil_condition" id="soil_condition" required>
            <option value="">Select</option>
            <option value="dry">Dry</option>
            <option value="moist">Moist</option>
            <option value="wet">Wet</option>
        </select><br>

        <label for="temperature">What is today's temperature?</label>
        <select name="temperature" id="temperature" required>
          <option value="">Select</option>
          <option value="hot">Hot</option>
          <option value="warm">Warm</option>
          <option value="cool">Cool</option>
          <option value="cold">Cold</option>
        </select><br>

        <label for="rainfall">Recent Rainfall</label>
        <select name="rainfall" id="rainfall" required>
          <option value="">Select</option>
          <option value="high">High</option>
          <option value="moderate">Moderate</option>
          <option value="low">Low</option>
          <option value="none">None</option>
        </select><br>

        <label for="crop">Crop</label>
        <select name="crop" id="crop" required>
          <option value="">Select Crop</option>
          <option value="Maize">Maize</option>
          <option value="Beans">Beans</option>
          <option value="Rice">Rice</option>
          <option value="Wheat">Wheat</option>
          <option value="Potato">Potato</option>
          <option value="Soybean">Soybean</option>
          <option value="Tea">Tea</option>
          <option value="Banana">Banana</option>
        </select><br>

        <button class="button" type="submit">Get Recommendation</button>
      </form>
    </div>
  </div>
</div>

<!--<script src="farmersdashboard.js"></script>-->
</body>
</html>
