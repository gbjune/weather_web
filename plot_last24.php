<?php

ini_set('display_errors', 1);

require_once '../../phplot.php';
include './weather.php';

$api = new WeatherAPI;

$plot = new PHPlot(1000,1000);

$location = "";
$location2 = "";
$include2 = False;

if (isset($_GET["location"])) {
  $location = $_GET["location"];
}

if (isset($_GET["location2"])) {
  $location2 = $_GET["location2"];
  $include2 = True;
}


$datetime = new DateTime();
$timestampNow = $datetime->getTimeStamp();
$timestamp24hAgo = $timestampNow - 24 * 60 * 60;

$data1 = $api->readDataTimeRange($location, $timestamp24hAgo, $timestampNow);

if ($include2 == True) {
  $data2 = $api->readDataTimeRange($location2, $timestamp24hAgo, $timestampNow);

  $values = $api->mergeArrays($data1, $data2);
  $legendData = array($location, $location2);
  $plotColors = array("red", "blue");
} else {
  $values = $data1;
  $legendData = array($location);
  $plotColors = array("red");
}

$plot->SetImageBorderType('plain');
$plot->SetPlotType('linepoints');
$plot->SetDataType('data-data');

$plot->SetDataValues($values);
$plot->SetLegend($legendData);

$plot->SetDataColors($plotColors);

$text = "Temperature plot";
$plot->SetTitle($text);

$plot->TuneYAutoTicks(10, 'decimal', True);

$plot->DrawGraph();

?>