<?php

ini_set('display_errors', 1);

require_once '../../phplot.php';
include './weather.php';

$api = new WeatherAPI;

$plot = new PHPlot(800,800);

$location = "";
$location2 = "";
$include2 = False;

if (isset($_GET["begin"])) {
  $beginTime = $_GET["begin"];
}

if (isset($_GET["end"])) {
  $endTime = $_GET["end"];
}

if (isset($_GET["location"])) {
  $location = $_GET["location"];
}

if (isset($_GET["location2"])) {
  $location2 = $_GET["location2"];
  $include2 = True;
}

$data1 = $api->readDataTimeRange($location, $beginTime, $endTime);

$minimum = 2;
$maximum = 20;

foreach ($data1 as $value) {
  $minimum = min($value[2], $minimum);
  $maximum = max($value[2], $maximum);
}

if ($include2 == True) {
  $data2 = $api->readDataTimeRange($location2, $beginTime, $endTime);

  foreach ($data2 as $value) {
    $minimum = min($value[2], $minimum);
    $maximum = max($value[2], $maximum);
  }


  $values = $api->mergeArrays($data1, $data2);
  $legendData = array($location, $location2);
  $plotColors = array("red", "blue");
} else {
  $values = $data1;
  $legendData = array($location);
  $plotColors = array("red");
}

$minimum = round($minimum - 2);
$maximum = round($maximum + 2);

$plot->SetPlotAreaWorld($beginTime, $minimum, $endTime, $maximum);
$plot->SetImageBorderType('plain');
$plot->SetPlotType('lines');
$plot->SetDataType('data-data');

$plot->SetDataValues($values);
$plot->SetLegend($legendData);

$plot->SetDataColors($plotColors);

$text = "Temperature plot: " . $_GET["dayformat"];
$plot->SetTitle($text);

$plot->SetDrawXGrid(True);

$plot->TuneYAutoTicks(10, 'decimal', True);
$plot->SetNumXTicks(24);
$plot->DrawGraph();

?>
