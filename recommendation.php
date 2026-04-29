<?php
// recommendation.php
// Handles POST requests from the dashboard (creates recommendation) and GET requests (shows latest or specific recommendation)
include 'conection.php';
include 'sessioncontroller.php';

$message = '';
$recommendation = '';
$rec_row = null;

// Collect POST values from farmersdashboard.php form submission (if POST)
$soil_condition = $_POST['soil_condition'] ?? null;
$temperature    = $_POST['temperature'] ?? null;
$rainfall       = $_POST['rainfall'] ?? null;
$crop           = $_POST['crop'] ?? null;



// Recommendation generation based on farmlogic.php rules (inputs normalized)
function generate_recommendation($crop, $rainfall, $soil_condition, $temperature) {
  $crop_norm = trim((string)$crop);
  $soil = ucfirst(strtolower(trim((string)$soil_condition)));
  $temp = ucfirst(strtolower(trim((string)$temperature)));
  // Normalize rainfall: treat only clear affirmative/high/moderate values as "rain present".
  // Do NOT treat low as automatic 'yes' — low rainfall will be treated as no.
  $rf = strtolower(trim((string)$rainfall));
  $rain_yes = in_array($rf, ['yes','y','high','moderate']);
  $rain_low = in_array($rf, ['low','none']); // Explicitly track low rainfall for potential irrigation suggestions
  $rec = "No recommendation available for the selected conditions.";

        /*
        if  */
  // MAIZE
  if (strcasecmp($crop_norm, 'Maize') === 0) {
    if ($rain_low && $soil === 'Dry' && $temp === 'Hot') {
      $rec = "Maize can grow but need to increase irrigation immediately because maize requires moisture during hot conditions.";
    } elseif ($rain_yes && $soil === 'Wet' && ($temp === 'Hot' || $temp === 'Warm')) {
      $rec = "Ensure proper drainage to prevent waterlogging of maize roots but suitable conditions for growth.";
    } elseif ($rain_low && $soil === 'Dry' && ($temp === 'Cool' || $temp === 'Cold')){
      $rec = "Poor conditions.Delay planting or protect seedlings because maize prefers warm temperatures.";
    } elseif ($rain_low && $soil === 'Moist' && ($temp === 'Cool' || $temp === 'Cold')) {
      $rec = "Maize may grow but cool temperatures may slow growth and reduce yields.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cold') {
      $rec = "Poor conditions. Monitor for root rot and fungal diseases in maize due to wet and cold conditions.";
    } elseif ($rain_low && $soil === 'Moist' && $temp === 'Hot') {
      $rec = "Maintain irrigation to keep soil moist by mulching for optimal maize growth in hot conditions but good conditions for growth.";
    } elseif ($rain_yes && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Ideal for maize farming with good yield potential.";
    } elseif ($rain_low && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Good conditions for maize growth but may require irrigation to maintain soil moisture.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Warm') {
      $rec = "Maize can grow but irrigation is required.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cool') {
      $rec = "Maize may grow but cool temperatures may slow growth.";
    } elseif ($rain_yes && $soil === 'Moist' && $temp === 'Cool') {
      $rec = "Maize may grow but cool temperatures may slow growth.";
    }
  }

  // BEANS
  elseif (strcasecmp($crop_norm, 'Beans') === 0) {
    if ($rain_low && $soil === 'Dry' && $temp === 'Hot') {
      $rec = "Increase irrigation because beans are sensitive to drought.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Hot') {
      $rec = "Improve field drainage to prevent fungal diseases in beans.";
    } elseif ($rain_low && $soil === 'Dry' && ($temp === 'Cold' || $temp === 'Cool')) {
      $rec = "Delay planting because beans grow better in warm temperatures.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cold') {
      $rec = "Monitor for root rot in beans due to wet and cold conditions.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cool') {
      $rec = "Beans may grow but excess water may  cause root diseases and waterlogging.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Hot') {
      $rec = "Maintain irrigation to keep soil moist for optimal bean growth in hot conditions.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Cool') {
      $rec = "Ideal for bean farming with good yield potential.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Cold') {
      $rec = "Beans may grow but cold temperatures may slow growth and reduce yields.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Warm') {
      $rec = "Beans can grow but may require irrigation to prevent drought stress.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Warm') {
      $rec = "Suitable for bean growth but monitor drainage to prevent waterlogging.";
    } elseif ($rain_yes && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Perfect conditions for bean growth.";
    }
  }

  // RICE
  elseif (strcasecmp($crop_norm, 'Rice') === 0) {
    if ($rain_yes && $soil === 'Wet' && ($temp === 'Hot' || $temp === 'Warm')) {
      $rec = "Optimal conditions for rice growth. Maintain water levels";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Hot') {
      $rec = "Increase irrigation to maintain adequate water levels in the paddy field.";
    } elseif ($rain_yes && $soil === 'Wet' && ($temp === 'Cold' || $temp === 'Cool')) {
      $rec = "Cold temperatures may slow growth despite adequate water.";
    } elseif ($rain_low && $soil === 'Dry' && ($temp === 'Cold' || $temp === 'Cool')) {
      $rec = "Delay planting because rice grows better in warm temperatures.";
    } elseif ((!$rain_yes || $rain_yes) && $soil === 'Moist' && $temp === 'Hot') {
      $rec = "Maintain adequate irrigation to make soil wet for optimal rice growth in hot conditions.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && ($temp === 'Cold' || $temp === 'Cool')) {
      $rec = "Rice may grow but cold temperatures may slow growth and reduce yields.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Warm') {
      $rec = "Rice can grow but may require irrigation to prevent drought stress.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Good conditions for rice growth but maintain shallow flooding for better yields.";
    }
  }

  // WHEAT
  elseif (strcasecmp($crop_norm, 'Wheat') === 0) {
    if ($rain_low && $soil === 'Dry' && $temp === 'Hot') {
      $rec = "Apply moderate irrigation to support wheat growth to prevent drought stress.";
    } elseif ($rain_low && $soil ==='Dry' && $temp === 'Cool') {
      $rec = "Wheat can grow but may require irrigation to prevent drought stress and monitor for cold stress.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cold') {
      $rec = "Ensure proper drainage because wheat does not tolerate excessive moisture and risk of fungal diseases.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Cold') {
      $rec = "Conditions are suitable for wheat growth. Continue monitoring the crop due to cold temperatures.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Hot') {
      $rec = "Not suitable for wheat growth.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Hot') {
      $rec = "Maintain irrigation to keep soil moist for optimal wheat growth in hot conditions.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Cold') {
      $rec = "Wheat may grow but cold temperatures may slow growth and reduce yields.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Dry' && $temp === 'Warm') {
      $rec = "Wheat can grow but may require irrigation to prevent drought stress.";
    } elseif ($rain_yes && $soil === 'Moist' && $temp === 'Cool') {
      $rec = "Good conditions for wheat growth and production.";
    } elseif (!$rain_yes && $soil === 'Moist' && $temp === 'Cool') {
      $rec = "Ideal conditions for wheat growth but may require irrigation to prevent drought stress.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Warm') {
      $rec = "Monitor and reduce drainage to prevent waterlogging and fungal diseases.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Good conditions for wheat growth.";
    }
  }

  // POTATO
  elseif (strcasecmp($crop_norm, 'Potato') === 0) {
    if ($rain_low && $soil === 'Dry' && $temp === 'Hot') {
      $rec = "Poor conditions for potato growth, delay planting.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cold') {
      $rec = "Improve drainage to prevent potato tuber rot and monitor frost risks but growth will be slow.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Cold') {
      $rec = "Potato may grow at a slower rate but monitor frost risks and irrigation needs.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Hot') {
      $rec = "Not ideal for potato growth. Ensure proper drainage and consider shade management.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Hot') {
      $rec = "Maintain irrigation to keep soil moist for optimal potato growth in hot conditions and consider shading.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Cold') {
      $rec = "Potatoes may grow but cold temperatures may slow growth and reduce yields and monitor frost risks.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Warm') {
      $rec = "Potatoes can grow but may require irrigation.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Warm') {
      $rec = "Suitable for potato growth but monitor drainage to prevent waterlogging.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Good conditions for potato growth and maintain soil moisture.";
    } elseif ((!$rain_yes || $rain_yes) && $soil === 'Moist' && $temp === 'Cool') {
      $rec = "Perfect conditions for potato growth.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Cool') {
      $rec = "Potatoes can grow but may require irrigation to prevent drought stress.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cool') {
      $rec = "Suitable for potato growth but monitor drainage to prevent waterlogging.";
    }
  }

  // SOYBEANS
  elseif (strcasecmp($crop_norm, 'Soybeans') === 0 || strcasecmp($crop_norm, 'Soybean') === 0) {
    if (($rain_yes || !$rain_yes) && $soil === 'Dry' && $temp === 'Hot') {
      $rec = "Increase irrigation especially during flowering stage.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Hot') {
      $rec = "Monitor drainage to prevent root rot and fungal diseases in soybeans.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Cold') {
      $rec = "Poor conditions. The conditions will delay germination.Delay planting until warmer temperatures occur.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cold') {
      $rec = "Monitor for fungal diseases in soybeans due to wet and cold conditions.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Hot') {
      $rec = "Good moisture but high temperatures may stress the crop. Monitor soil moisture closely.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Cold') {
      $rec = "Soybeans may grow but cold temperatures may slow growth and reduce yields.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Warm') {
      $rec = "Soybeans can grow but may require irrigation to prevent drought stress.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Warm') {
      $rec = "Suitable for soybean growth but monitor drainage to prevent waterlogging.";
    } elseif ($rain_yes && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Good conditions for soybean growth but monitor  drainage if necessary.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cool') {
      $rec = "Soybeans may grow but cool temperatures may slow growth and increase disease risk when in excess.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Cool') {
      $rec = "Soybeans can grow but at a slower rate and may require irrigation.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Cool') {
      $rec = "Soybeans may grow but cool temperatures may slow growth and reduce yields.";
    }
  }

  // TEA
  elseif (strcasecmp($crop_norm, 'Tea') === 0) {
    if ($rain_yes && $soil === 'Wet' && $temp === 'Cold') {
      $rec = "Tea may grow but cold temperatures may slow growth and increase disease risk.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Hot') {
      $rec = "Poor conditions for tea growth.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Hot') {
      $rec = "Ensure proper drainage because of root diseases and shade management for tea plants to prevent heat stress.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Cold') {
      $rec = "Poor conditions since cold and dry soil limits growth. Irrigation and warmer conditions needed";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cool') {
      $rec = "Suitable for tea growth but monitor drainage to prevent waterlogging.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Cool') {
      $rec = "Tea can grow but may require irrigation to prevent drought stress.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Warm') {
      $rec = "Good conditions for tea growth.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Warm') {
      $rec = "Tea can grow but may require irrigation to prevent drought stress.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Cool') {
      $rec = "Perfect conditions for tea farming.";
    }  elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Cold') {
      $rec = "Tea may grow but cold temperatures may slow growth and maintain moisture while monitoring crop performance.";
    } elseif (($rain_yes || !$rain_yes) && $soil === 'Moist' && $temp === 'Hot') {
      $rec = "Maintain irrigation to keep soil moist for optimal tea growth in hot conditions and consider shade management.";
    } elseif ($rain_yes && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Optimal conditions for tea growth";
    } elseif ($rain_low && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Good conditions for tea growth.";
    }
  }

  // BANANA
  elseif (strcasecmp($crop_norm, 'Banana') === 0 || strcasecmp($crop_norm, 'Bananas') === 0) {
    if ($rain_low && $soil === 'Dry' && $temp === 'Hot') {
      $rec = "Critical drought stress. Increase irrigation and apply mulching to retain soil moisture for bananas.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Hot') {
      $rec = "Ensure proper drainage to prevent banana root damage.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Cold') {
      $rec = "Very poor conditions. Cold and dry soil limits banana growth.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cold') {
      $rec = "Monitor for fungal diseases in bananas due to wet and cold conditions.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Warm') {
      $rec = "Bananas can grow but may require irrigation to prevent drought stress.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Warm') {
      $rec = "Suitable for banana growth but ensure drainage to prevent waterlogging.";
    } elseif ($rain_yes && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Good conditions for banana growth.";
    } elseif ($rain_low && $soil === 'Moist' && $temp === 'Warm') {
      $rec = "Favourable conditions for banana growth.";
    } elseif ($rain_yes && $soil === 'Wet' && $temp === 'Cool') {
      $rec = "Bananas may grow but cool temperatures may slow growth and increase disease risk when in excess.";
    } elseif ($rain_low && $soil === 'Dry' && $temp === 'Cool') {
      $rec = "Poor conditions for banana growth. Low temperatures and dry soil limit banana growth.";
    } elseif ($rain_yes && $soil === 'Moist' && ($temp === 'Cool' || $temp === 'Cold')) {
      $rec = "Banana can grow but will be slow due to their sensitivity to low temperatures.";
    } elseif ($rain_low && $soil === 'Moist' && $temp === 'Hot') {
      $rec = "Good conditions but may require irrigation to maintain soil moisture in hot conditions.";
    } elseif ($rain_yes && $soil === 'Moist' && $temp === 'Hot') {
      $rec = "Excellent conditions for banana farming.";
    }
  }

  // If rainfall is low and soil isn't wet and moist, explicitly add an irrigation suggestion
  if (($rain_low || $rain_yes) && stripos($rec, 'irrig') === false && $soil !== 'Wet') {
    $rec = trim($rec) . ' Low rainfall recorded — consider applying irrigation.';
  }
  
  return $rec;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Handle creation (dashboard posts here)
  $soil_condition = $_POST['soil_condition'] ?? '';
  $temperature = $_POST['temperature'] ?? '';
  $rainfall = $_POST['rainfall'] ?? '';
  $crop = $_POST['crop'] ?? '';
  // crop_age removed — we no longer require or store crop age
  $user_id = $_SESSION['user_id'] ?? 0;

  if (!$soil_condition || !$temperature || !$rainfall || !$crop) {
    $message = 'Please fill in all fields.';
  } else {
    // Build recommendation using farmlogic-based generator
    $recommendation = generate_recommendation($crop, $rainfall, $soil_condition, $temperature);
    // crop_age guidance removed — keep recommendations focused on crop, soil and weather

    // Save
    $stmt = $conn->prepare("INSERT INTO farmer_dashboard_data (user_id, crop, soil_condition, temperature, rainfall, recommendation, entry_date) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    if ($stmt) {
      $uid = intval($user_id);
      $stmt->bind_param('isssss', $uid, $crop, $soil_condition, $temperature, $rainfall, $recommendation);
      if ($stmt->execute()) {
        $insert_id = $conn->insert_id;
        $stmt->close();
        // Redirect to GET view for consistent display
        header('Location: recommendation.php?fdd_id=' . intval($insert_id)); //X
        exit();
      } else {
        $message = 'Failed to save recommendation: ' . $stmt->error;
        $stmt->close();
      }
    } else {
      $message = 'Database error: ' . $conn->error;
    }
  }
}

// If GET, show a specific recommendation (by id) or the latest for the user (or global latest)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  $fdd_id = isset($_GET['fdd_id']) ? intval($_GET['fdd_id']) : null; //x
  if ($fdd_id) {
  $stmt = $conn->prepare("SELECT fdd_id, entry_date, user_id, crop, soil_condition, temperature, rainfall, recommendation FROM farmer_dashboard_data WHERE fdd_id = ? LIMIT 1");
    if ($stmt) {
      $stmt->bind_param('i', $fdd_id);
      $stmt->execute();
      $result = $stmt->get_result();
      if ($result && $result->num_rows > 0) $rec_row = $result->fetch_assoc();
      $stmt->close();
    }
  } else {
    $user_id = $_SESSION['user_id'] ?? null;
    if ($user_id) {
  $stmt = $conn->prepare("SELECT fdd_id, entry_date, user_id, crop, soil_condition, temperature, rainfall, recommendation FROM farmer_dashboard_data WHERE user_id = ? ORDER BY entry_date DESC LIMIT 1");
      if ($stmt) {
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) $rec_row = $result->fetch_assoc();
        $stmt->close();
      }
    }
    if (!$rec_row) {
  $result = $conn->query("SELECT fdd_id, entry_date, user_id, crop, soil_condition, temperature, rainfall, recommendation FROM farmer_dashboard_data ORDER BY entry_date DESC LIMIT 1");
      if ($result && $result->num_rows > 0) $rec_row = $result->fetch_assoc();
    }
  }
}

// Support JSON API: if caller asks for JSON (format=json or Accept header or X-Requested-With), return JSON
$want_json = false;
if (isset($_GET['format']) && $_GET['format'] === 'json') {
  $want_json = true;
}
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
if (!$want_json && stripos($accept, 'application/json') !== false) {
  $want_json = true;
}
$xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
if (!$want_json && strtolower($xhr) === 'xmlhttprequest') {
  $want_json = true;
}

if ($want_json) {
  header('Content-Type: application/json; charset=utf-8');
  if ($rec_row) {
    echo json_encode(['ok' => true, 'data' => $rec_row]);
  } elseif ($recommendation) {
    // POST-case where recommendation built but not saved
    echo json_encode(['ok' => true, 'data' => ['recommendation' => $recommendation]]);
  } else {
    echo json_encode(['ok' => false, 'message' => 'No recommendation found.']);
  }
  $conn->close();
  exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recommendation - Farmtin</title>
  <link rel="stylesheet" href="design.css">
</head>

<body class="recommendation-page">
<?php include 'menu.php'; ?>
<div class="container">
  <h2 style="text-align:center; margin-bottom: 18px;">Recommendation</h2>
  <?php if ($message): ?>
    <div style="margin-bottom:12px; color: <?= strpos($message, 'failed') !== false || strpos($message, 'failed') !== false ? 'red' : 'green' ?>;">
      <?= htmlspecialchars($message) ?>
    </div>
  <?php endif; ?>

  <div class="recommendation" style="white-space:pre-wrap;">
    <?php if ($rec_row): ?>
  <div style="margin-bottom:8px; color:#666; font-size:0.95em;">Date: <?= htmlspecialchars($rec_row['entry_date']) ?> &nbsp;|&nbsp; Crop: <?= htmlspecialchars($rec_row['crop']) ?></div>
      <ul style="margin-bottom:10px; color:#333;">
        <li>Soil: <?= htmlspecialchars($rec_row['soil_condition']) ?></li>
        <li>Temperature: <?= htmlspecialchars($rec_row['temperature']) ?></li>
        <li>Rainfall: <?= htmlspecialchars($rec_row['rainfall']) ?></li>
      </ul>
      <div style="background:#f1f8e9; padding:12px; border-radius:8px; color:#1b5e20;"><?= nl2br(htmlspecialchars($rec_row['recommendation'])) ?></div>
    <?php elseif ($recommendation): ?>
      <?= htmlspecialchars($recommendation) ?>
    <?php else: ?>
      <span style="color:#666;">No recommendation available.</span>
    <?php endif; ?>
  </div>

  <div style="margin-top:18px;">
    <a href="farmersdashboard.php"><button>Back to Dashboard</button></a>
    <a href="history.php" style="margin-left:12px;"><button>View History</button></a>
  </div>
</div>
</body>
</html>
