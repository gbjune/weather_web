<?php
ini_set('display_errors', 'On');
error_reporting(E_ALL | E_STRICT);

class WeatherAPI {
  private $db;
  function __construct() {
    $data = parse_ini_file("/home1/geirbjun/database.ini", false);
    $this->db = new mysqli($data["host"], 
			   $data["user"], 
			   $data["password"],
			   $data["database"]);
    $this->db->autocommit(FALSE);
  }

  function sendResponseHeader($content_type) {
    $status_header = 'HTTP/1.1 ' . 200 . ' ' . 'OK';
    header($status_header);
    header('Content-type: ' . $content_type);
  }

  function sendErrorHeader()
  {
    $status_header = 'HTTP/1.1 ' . 500 . ' ' . 'Internal Server Error';
    header($status_header);
    header('Content-type: text/html');
    echo "<html><head/><body>Error</body></html>"; 
  }

  function readNumberOfElements($location, $number) {
    $data = array();
    $stmt = $this->db->prepare('SELECT t1.id, t1.temperature, t1.timestamp FROM weather t1 INNER JOIN locations t2 on t1.location LIKE t2.location AND t2.location_name LIKE ? order by id desc limit ?');
    $stmt->bind_param('si', $location, $number);
    $stmt->execute();
    $stmt->bind_result($id, $temperature, $timestamp);
    $datetime = new DateTime();
    // we want the first returned row to be the last in the set, 
    // as it is returned descencing (to get limit)
    $i = $stmt->num_rows ;
    while ($stmt->fetch()) {
      $thatDateTime = new DateTime();
      $thatDateTime->setTimeStamp($timestamp);
      $timeStampDiff = $datetime->diff($thatDateTime)->format('%H:%I:%S');
      $data[] = array($datetime->diff($thatDateTime)->format('%H:%I:%S') , $timestamp  , $temperature);
      //$data[] = array($, $temperature);
    }
    $stmt->close();
    return array_reverse($data);
  }
    
  function readData() {
    $this->sendResponseHeader("text/html");
    $datetime = new DateTime();
    echo "<html><head/><body>";
    $stmt = $this->db->prepare('SELECT t1.id, t1.location, t2.location_name, t1.temperature, t1.timestamp, t1.registered_time FROM weather t1 LEFT JOIN locations t2 on t1.location LIKE t2.location  order by id desc limit 100');
    $stmt->execute();
    $stmt->bind_result($id, $location, $location_name, $temperature, $timestamp, $reg_time);
    echo "<table border=1 cellpadding=2>";
    echo "<tr><td>ID</td><td>time since</td><td>location</td><td>Temperature</td><td>Registered time</td></tr>";
    while ($stmt->fetch()) {
      $timeofthis = new DateTime();
      $timeofthis->setTimeStamp($timestamp);
      $difftime = $datetime->diff($timeofthis);
      $diffstr = $difftime->format(' %H:%I:%S');
      echo "<tr><td>$id</td><td>$diffstr</td><td>$location_name / $location</td><td>$temperature</td><td>$reg_time</td></tr>";
    }
    $stmt->close();
    echo "</table></body></html>";
  }

  function addData() {
    if (isset($_POST["location"]) && isset($_POST["temperature"])) {
      $location = $_POST["location"];
      $temperature = $_POST["temperature"];
      $timestamp = $_POST["timestamp"];
      $dateTime = new DateTime();
      $reg_timestamp = $dateTime->getTimeStamp();
      $stmt = $this->db->prepare('insert into weather(location, temperature, timestamp, registered_time) VALUES(?, ?, ?, ?)');
      $stmt->bind_param("sdii", $location, $temperature, $timestamp, $reg_timestamp);
      $stmt->execute();
      $stmt->close();
      $this->sendResponseHeader("text/plain");
      echo "OK";
    } else {
      sendErrorHeader();
    }
  }

  function isValidPost() {
    if (isset($_POST["location"]) && isset($_POST["temperature"])) {
      return true;
    }
    return false;
  }
 
  function __destruct() {
    $this->db->close();
  }
}
 
?>