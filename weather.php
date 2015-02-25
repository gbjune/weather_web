< ? php ini_set ('display_errors', 'On');
error_reporting (E_ALL | E_STRICT);

class WeatherAPI
{
  private $db;
  function __construct ()
  {
    $data = parse_ini_file ("/home1/geirbjun/database.ini", false);
    $this->db = new mysqli ($data["host"],
			    $data["user"],
			    $data["password"], $data["database"]);
    $this->db->autocommit (FALSE);
  }

  function sendResponseHeader ($content_type = "text/html")
  {
    $status_header = 'HTTP/1.1 '.200.' '.'OK';
    header ($status_header);
    header ('Content-type: '.$content_type);
  }

  function sendErrorHeader ()
  {
    $status_header = 'HTTP/1.1 '.500.' '.'Internal Server Error';
    header ($status_header);
    header ('Content-type: text/html');
  }



  function readData ()
  {
    $this->sendResponseHeader ();
    echo "<html><head/><body>";
    $stmt =
      $this->db->
      prepare
      ('SELECT id, location, temperature, timestamp, registered_time FROM weather order by id asc');
    $stmt->execute ();
    $stmt->bind_result ($id, $location, $temperature, $timestamp, $reg_time);
    echo "<table border=1 cellpadding=2>";
    echo
      "<tr><td>ID</td><td>time</td><td>location</td><td>Temperature</td><td>Registered time</td></tr>";
    while ($stmt->fetch ())
      {
	echo
	  "<tr><td>$id</td><td>$timestamp</td><td>$location</td><td>$temperature</td><td>$reg_time</td></tr>";
      }
    $stmt->close ();
    echo "</table></body></html>";
  }

  function addData ()
  {
    if (isset ($_POST["location"]) && isset ($_POST["temperature"]))
      {
	$location = $_POST["location"];
	$temperature = $_POST["temperature"];
	$timestamp = $_POST["timestamp"];
	$dateTime = new DateTime ();
	$reg_timestamp = $dateTime->getTimeStamp ();
	$stmt =
	  $this->db->
	  prepare
	  ('insert into weather(location, temperature, timestamp, registered_time) VALUES(?, ?, ?, ?)');
	$stmt->bind_param ("sdii", $location, $temperature, $timestamp,
			   $reg_timestamp);
	$stmt->execute ();
	$stmt->close ();
	$this->sendResponseHeader ("text/plain");
	echo "OK";
      }
    else
      {
	sendErrorHeader ();
	var_dump ($_POST);
      }
  }

  function __destruct ()
  {
    $this->db->close ();
  }
}

? >
