<?php declare(strict_types = 1);

use Medoo\Medoo;

$format = static function($result): string {
  return sprintf("%.02f", $result);
};

$formatTemp = static function($result): string {
  $f = (float)$result * 9 / 5 + 32;
  return sprintf("%.02f°C (%.02f°F)", $result, $f);
};

$db = new Medoo([
  'type' => 'mysql',
  'host' => 'localhost',
  'database' => 'weather',
  'username' => 'weather',
  'password' => 'weather',
]);

$sensorNamesResults = $db->query("SELECT * FROM sensor_names")->fetchAll(PDO::FETCH_ASSOC);
$sensorTypesResults = $db->query("SELECT * FROM sensor_types")->fetchAll(PDO::FETCH_ASSOC);

$sensorNames = [];
foreach($sensorNamesResults as $sensorNamesResult) {
  $sensorNames[$sensorNamesResult['id']] = $sensorNamesResult['display'];
}

$sensorTypeNames = [];
$sensorIsTemperature = [];
foreach($sensorTypesResults as $sensorTypesResult) {
  $sensorTypeNames[$sensorTypesResult['id']] = $sensorTypesResult['display'];
  $sensorIsTemperature[$sensorTypesResult['id']] = strtolower($sensorTypesResult['name']) === 'temp';
}

$todayResults = $db->query("SELECT * FROM daily WHERE date = CURDATE()")->fetchAll(PDO::FETCH_ASSOC);
$yesterdayResults = $db->query("SELECT * FROM daily WHERE date = CURDATE() - INTERVAL 1 DAY")->fetchAll(PDO::FETCH_ASSOC);

$today = [];
$yesterday = [];

foreach($todayResults as $result) {
  $today[$result['sensor_name_id']][$result['sensor_type_id']] = ['high' => $result['high'], 'low' => $result['low']];
}

foreach($yesterdayResults as $result) {
  $yesterday[$result['sensor_name_id']][$result['sensor_type_id']] = ['high' => $result['high'], 'low' => $result['low']];
}

$currentReadings = [];
foreach($today as $sensorNameId => $sensorTypes) {
  foreach($sensorTypes as $sensorTypeId => $sensorData) {
    $currentReadings[$sensorNameId][$sensorTypeId] = $db->query("SELECT reading, timestamp FROM readings WHERE sensor_name_id=$sensorNameId AND sensor_type_id=$sensorTypeId AND DATE(`timestamp`) = CURDATE() ORDER BY `timestamp` DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
  }
}

$now = date('Y-m-d H:i:s');

$formatted = '';
foreach($currentReadings as $sensorNameId => $sensorTypes) {
  $formatted .= "<tr><td class='location' colspan='7'>$sensorNames[$sensorNameId]</td></tr>";

  foreach($sensorTypes as $sensorTypeId => $result) {
    $f = $sensorIsTemperature[$sensorTypeId] ? $formatTemp : $format;

    $formatted .= "<tr>
        <td>$sensorTypeNames[$sensorTypeId]</td>
        <td>{$f($result['reading'])}</td>
      ";

    if(array_key_exists($sensorNameId, $today) && array_key_exists($sensorTypeId, $today[$sensorNameId])) {
      $formatted .= "
          <td class='high'>{$f($today[$sensorNameId][$sensorTypeId]['high'])}</td>
          <td class='low'>{$f($today[$sensorNameId][$sensorTypeId]['low'])}</td>
        ";
    } else {
      $formatted .= "
          <td class='high'>{$f("Pending")}</td>
          <td class='low'>{$f("Pending")}</td>
        ";
    }

    if(array_key_exists($sensorNameId, $yesterday) && array_key_exists($sensorTypeId, $yesterday[$sensorNameId])) {
      $formatted .= "
          <td class='high'>{$f($yesterday[$sensorNameId][$sensorTypeId]['high'])}</td>
          <td class='low'>{$f($yesterday[$sensorNameId][$sensorTypeId]['low'])}</td>
        ";
    } else {
      $formatted .= "
          <td class='high'>{$f("Pending")}</td>
          <td class='low'>{$f("Pending")}</td>
        ";
    }

    $formatted .= "<td class='timestamp'>{$result['timestamp']}</td></tr>";
  }
}

?>

<!DOCTYPE html>

<html lang="en">
  <head>
    <title>Weather</title>
    <meta http-equiv="refresh" content="30">
    <style>
      body {
        font-family: Arial, Helvetica, sans-serif;
      }

      .location {
        padding: 0.3em;
        text-align: center;
        background-color: #dddddd;
        font-weight: bold;
      }

      td {
        padding-left: 0.5em;
        padding-right: 0.5em;
      }

      thead td {
        border-bottom: 1px solid black;
        font-weight: bold;
      }

      tr:nth-child(even) {
        background-color: #f2f2f2;
      }

      td:not(:first-child,:last-child) {
        text-align: right;
      }

      thead td.high {
        background-color: #f09090;
      }

      thead td.low {
        background-color: #9090f0;
      }

      tbody td.high {
        background-color: #ffe0e0;
      }

      tbody tr:nth-child(even) td.high {
        background-color: #ffd0d0;
      }

      tbody td.low {
        background-color: #e0e0ff;
      }

      tbody tr:nth-child(even) td.low {
        background-color: #d0d0ff;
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
          <td>Current</td>
          <td class="high">Today's High</td>
          <td class="low">Today's Low</td>
          <td class="high">Yesterday's High</td>
          <td class="low">Yesterday's Low</td>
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
