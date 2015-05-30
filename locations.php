<?php
include 'weather.php';

$weather = new WeatherAPI();

$weather->sendResponseHeader("text/plain");

$locations = $weather->getLocations();
echo '{ "data" : [';
$j = 0;
$i = count($locations) - 1;
foreach ($locations as $location) {
  echo '{ "location" : "' . $location . '" }';
  if ($j < $i) {
    echo ",\n";
  }
  $j++;
}
echo "] } "; 
?>