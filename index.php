< ? php ini_set ('display_errors', 'On');
error_reporting (E_ALL | E_STRICT);
include 'weather.php';

$api = new WeatherAPI;
if (isset ($_POST["location"]))
  {
    $api->addData ();
  }
else
  {
    $api->readData ();
  }

? >
