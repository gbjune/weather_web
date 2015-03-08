<?php

ini_set('display_errors', 1);

require_once '../../phplot.php';
include './weather.php';

$api = new WeatherAPI;

function mergeArrays($array1, $array2) {
  $retArr = array();
  $i = 0;
  $j = 0;
  $s1 = count($array1);
  $s2 = count($array2);
  //echo "size: " . $s1 . " " . $s2;
  while ($i < $s1 && $j < $s2) {
    if ($array1[$i][1] < $array2[$j][1]) {
      $retArr[] = array('', $array1[$i][1], $array1[$i][2], ''); 
      $i++;
    } else {
      $retArr[] = array('', $array2[$j][1], '', $array2[$j][2]);
      $j++;
    }
  }
  while ($i < $s1) {
    $retArr[] = array('', $array1[$i][1], $array1[$i][2], '');
    $i++;
  }

  while ($j < $s2) {
    $retArr[] = array('', $array2[$j][1], '', $array2[$j][2]);
    $j++;
  }

  
  //echo "result: " . count($retArr);
  return $retArr;
}

$plot = new PHPlot(1000,1000);

$location = "";
$location2 = "";


if (isset($_GET["location"])) {
  $location = $_GET["location"];
}

if (isset($_GET["location2"])) {
  $location2 = $_GET["location2"];
}

$data1 = $api->readNumberOfElements($location, 1000);
$datacount1 = count($data1);

$data2 = $api->readNumberOfElements($location2, 1000);
$datacount2 = count($data2);

$plot->SetImageBorderType('plain');
$plot->SetPlotType('linepoints');
$plot->SetDataType('data-data');
$values = mergeArrays($data1, $data2);
$plot->SetDataValues($values);
$legendData = array($location, $location2);
$plot->SetLegend($legendData);

$plotColors = array("red", "blue");
$plot->SetDataColors($plotColors);

$text = "Temperature plot";
$plot->SetTitle($text);

$plot->TuneYAutoTicks(10, 'decimal', True);

$plot->DrawGraph();

?>