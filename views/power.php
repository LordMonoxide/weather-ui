<?php declare(strict_types = 1);

use Medoo\Medoo;
use Weather\Ui\Sensor;

$rateMap = [
  "ON_PEAK" => "On Peak",
  "MID_PEAK" => "Mid Peak",
  "OFF_PEAK" => "Off Peak",
];

$db = new Medoo([
  'type' => 'mysql',
  'host' => 'localhost',
  'database' => 'power',
  'username' => 'power',
  'password' => 'power',
]);

$todayResults = $db->query(
<<<SQL
  SELECT
    names.sensor_name, rates.rate_tier, summaries.daily_kwh, summaries.daily_cost, summaries.latest_kw, summaries.last_recorded_at
  FROM sensor_names names
  JOIN daily_summaries summaries
    ON names.sensor_id = summaries.sensor_id
  JOIN rate_history rates
    ON summaries.rate_id = rates.rate_id
  LEFT JOIN sensor_order ord
    ON names.sensor_id = ord.sensor_id
  WHERE
    DAY(summaries.last_recorded_at) = DAY(NOW())
  ORDER BY
    ord.`order` IS NULL,
    ord.`order`,
    names.sensor_name,
    rates.rate_tier;
SQL
)->fetchAll(PDO::FETCH_ASSOC);

$today = [];

foreach($todayResults as $result) {
  $result['is_current'] = false;
  $today[$result['sensor_name']][] = $result;
}

// Find the newest results
foreach($today as $name => &$results) {
  $maxDate = new DateTime("1970-01-01");
  $maxIndex = -1;

  foreach($results as $index => $result) {
    $resultDate = new DateTime($result['last_recorded_at']);
    if($resultDate > $maxDate) {
      $maxDate = $resultDate;
      $maxIndex = $index;
    }
  }

  $results[$maxIndex]['is_current'] = true;
}

$now = date('Y-m-d H:i:s');

$formatted = '';
foreach($today as $sensorName => $rates) {
  foreach($rates as $index => $sensorData) {
    $formatted .= "<tr>";

    if($index === 0) {
      $ratesCount = count($rates);
      $formatted .= "
        <td rowspan='$ratesCount' class='name'>{$sensorData['sensor_name']}</td>
      ";

      for($i = 0; $i < $ratesCount; $i++) {
        if($rates[$i]['is_current']) {
          $watts = $rates[$i]['latest_kw'] * 1000;

          if($watts >= 0) {
            $watts = sprintf("%.2f", $watts);
          } else {
            $watts = sprintf("-%.2f", abs($watts));
          }

          $formatted .= "
            <td rowspan='$ratesCount' class='current right'>{$watts}W</td>
          ";
        }
      }
    }

    if(empty($sensorData['rate_tier'])) {
      throw new RuntimeException($sensorName . ": " . var_export($sensorData, true));
    }

    $rateClass = strtolower($sensorData['rate_tier']);
    $kwh = $sensorData['daily_kwh'] * 1000;

    $cost = $sensorData['daily_cost'];

    if(str_starts_with($cost, '-')) {
      $cost = '-$' . substr($cost, 1);
    } else {
      $cost = '$' . $cost;
    }

    $formatted .= "
      <td class='$rateClass'>{$rateMap[$sensorData['rate_tier']]}</td>
      <td class='right'>{$kwh}Wh</td>
      <td class='right'>$cost</td>
    ";

    $formatted .= "<td class='timestamp'>{$sensorData['last_recorded_at']}</td></tr>";
  }
}

?>

<!DOCTYPE html>

<html lang="en">
  <head>
    <title>Power</title>
    <meta http-equiv="refresh" content="30">
    <style>
      body {
        font-family: Arial, Helvetica, sans-serif;
      }

      td {
        padding-left: 0.5em;
        padding-right: 0.5em;
      }

      thead td {
        border-bottom: 1px solid black;
        font-weight: bold;
      }

      tr:nth-child(even),
      td.name,
      td.current {
        background-color: #f2f2f2;
      }

      td.on_peak {
        background-color: #ffd0d0;
      }

      td.mid_peak {
        background-color: #fff9ce;
      }

      td.off_peak {
        background-color: #d8ffe3;
      }

      td.right {
        text-align: right;
      }

      .last-refresh {
        color: grey;
      }
    </style>
  </head>
  <body>
    <table>
      <thead>
        <tr>
          <td>Sensor</td>
          <td>Current kW</td>
          <td>Rate Tier</td>
          <td>Total kWh</td>
          <td>Total Cost</td>
          <td>Updated</td>
        </tr>
      </thead>
      <tbody>
        <?= $formatted ?>
      </tbody>
    </table>
    <p class="last-refresh">Last refresh: <?= $now ?></p>
  </body>
</html>
