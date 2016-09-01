<?php

include 'weather.php';

$weather = new WeatherAPI();

$weather->sendResponseHeader("text/html");

$options = $weather->getLocationsNotSensors();

$nextstr = "";
$date = new DateTime("now", new DateTimeZone("Europe/Amsterdam"));
$prev = 1;
$next = 0;
$dayOffset = 0;
if (isset($_GET["day"])) {
  $dayOffset = htmlentities($_GET["day"]);
  $prev = $dayOffset + 1;
  $next = $dayOffset - 1;
  $date->sub(new DateInterval('P' . $dayOffset . 'D'));
}
$start =clone $date;

$start->setTime(0,0,0);
$date->setTime(23,59,59);

$getstr = 'dayformat=' . $date->format('M/d') .  '&begin=' . $start->getTimeStamp() . '&end=' . $date->getTimeStamp();
if (isset($_GET["location"])) {
  $location = htmlentities($_GET["location"]);
  $getstr = $getstr . '&location=' . $location;
  $nextstr = "&location=" . $location;
} else {
  $location = "";
}

if (isset($_GET["location2"])) {
  $location2 = htmlentities($_GET["location2"]);
  $getstr = $getstr . '&location2=' . $location2;
  $nextstr = $nextstr . "&location2=" . $location2;
} else {
  $location2 = "";
}

$dayformat = $date->format('M/d');

echo "<!DOCTYPE html><html><head></head><body>\n";
echo '<form id="frm" action="'. $_SERVER['REQUEST_URI'] . '" method="get">' . "\n";
echo '<input type="hidden" name="day" value="' . $dayOffset . '"/>';
echo '<select name="location" onchange="onSelectChange()"> ' . "\n";;
echo '<option value="'.$location.'">'.$location.'</option>';
foreach ($options as $option) {
  if ($option != $location) {
    echo '<option value="'.$option.'">'.$option.'</option>' . "\n";
  }
}
echo "</select>";

echo '<select name="location2" onChange="onSelectChange()">';
echo '<option value="'.$location2.'">'.$location2.'</option>';
foreach ($options as $option) {
  if ($option != $location2) {
    echo '<option value="'.$option.'">'.$option.'</option>' . "\n";
  }
}
echo '</select>';
echo "</form><p/>\n";

echo '<img src="plotp_day.php?' . $getstr .'">'; 


echo '<br/><div align="center"><a href="dayp.php?day=' . $prev . $nextstr . '">Previous</a>';
if ($next >= 0) {
  echo "&nbsp;";
  echo '<a href="dayp.php?day=' . $next . $nextstr . '">Next</a>';
}
echo "</div>";


?>

<script language="javascript">
  function onSelectChange() {
  document.getElementById('frm').submit();
  }
</script>