<?php

ini_set('display_errors', 1);

require_once '../../phplot.php';
include './weather.php';

$api = new WeatherAPI;

if (isset($_GET["location"])) {
  $data = $api->readNumberOfElements($_GET["location"], 1000);
  $datacount = count($data);
  if ($datacount == 0) {
    echo "No data";
  } else {
    $plot = new PHPlot(1000, 1000);
    $plot->SetImageBorderType('plain');
    $plot->SetPlotType('lines');
    $plot->SetDataType('data-data');
    $plot->SetDataValues($data);
    $plot->SetNumXTicks(10);
    $text = "Last " . $datacount . " readings from " . $_GET["location"];
    $plot->SetTitle($text);
    //$plot->SetTitle('title');
    $plot->TuneYAutoTicks(10, 'decimal', True);
    $plot->DrawGraph();
  }
} else {
  echo "Not valid request data";
}
?>