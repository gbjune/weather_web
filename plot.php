<?php

ini_set('display_errors', 1);

require_once '../../phplot.php';
include './weather.php';

$api = new WeatherAPI;

if (isset($_GET["location"])) {
  $data = $api->readNumberOfElements($_GET["location"], 2000);
  $datacount = count($data);
  if ($datacount == 0) {
    echo "No data";
  } else {
    $plot = new PHPlot(1000, 1000);
    $plot->SetImageBorderType('plain');
    $plot->SetPlotType('lines');
    $plot->SetDataType('data-data');
    $plot->SetDataValues($data);
    $plot->SetTitle('Last 200 readings from');
    $plot->TuneYAutoTicks(10, 'decimal', True);
    $plot->DrawGraph();
  }
} else {
  echo "Not valid request data";
}

?>