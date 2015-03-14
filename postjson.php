<?php
ini_set('display_errors', 'On');
error_reporting(E_ALL | E_STRICT);

include 'weather.php';

$weatherapi = new WeatherAPI;

if (isset($_POST["jsontempdata"])) {
    
    $data = json_decode($_POST["jsontempdata"], true);
    $i = 0;
    foreach ($data["data"] as $value) {
      $weatherapi->addDataRow($value["location"], $value["temperature"], $value["timestamp"]);
      $i++;
    }
    if ($i > 0) {
      $weatherapi->sendResponseHeader("text/plain");
      echo "OK: " . $i . " rows inserted";
    } else {
      $weatherapi->sendErrorHeader();
      echo "No data inserted. something went wrong";
      print_r($data["data"]);
    }
}
else {
  $weatherapi->sendErrorHeader();
  echo "Error";
}

?>