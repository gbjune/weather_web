<?php
ini_set('display_errors', 'On');
error_reporting(E_ALL | E_STRICT);

include 'weather.php';

$weatherapi = new WeatherAPI;

if (isset($_POST["jsontempdata"])) {
    
    $data = json_decode($_POST["jsontempdata"], true);
    $i = 0;

    if (array_key_exists("uptime", $data)) {
      $dateTime = new DateTime();
      $timestamp = $dateTime->getTimeStamp();
      $post_time = $timestamp - $data["uptime"];
    }

    foreach ($data["data"] as $value) {
      if (array_key_exists("uptime", $value)) {
	$datatime = $post_time + $value["uptime"];
	} else {
	  $datatime = $value["timestamp"];
	}


      if (array_key_exists("humidity", $value)) {
	 $weatherapi->addDataRowH($value["location"], $value["temperature"], $datatime, $value["humidity"]);
	} else {
	  $weatherapi->addDataRow($value["location"], $value["temperature"], $datatime);
	}
	$i++;
    }
    if ((array_key_exists("uptime", $data)) && (array_key_exists("id", $data))) {
      $weatherapi->updateTimestamp($data["id"], $data["uptime"]);
    }

    if ($i > 0) {
      $weatherapi->sendResponseHeader("text/plain");
      echo "OK: " . $i . " rows inserted";
    } else {
      $weatherapi->sendErrorHeader();
      echo "No data inserted. something went wrong";
    }
}
else {
  $weatherapi->sendErrorHeader();
  echo "Error - unknown";
}

?>
