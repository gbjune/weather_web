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
    $this->db->query("SET timezone = '+01:00'");
  }

  function get_numeric($val) { 
    if (is_numeric($val)) { 
      return $val + 0; 
    } 
    return 0; 
  } 

  function updateTimestamp($address, $time) {
    $findstmt = $this->db->prepare('select id, uptime from uptimedata where address like ? order by id desc limit 1');
    $findstmt->bind_param("s", $address);
    $findstmt->execute();
    $findstmt->bind_result($id, $uptime);
    $findstmt->store_result();
    $findstmt->fetch();
    if ($findstmt->num_rows == 0) {
      $stmt2 = $this->db->prepare('insert into uptimedata (address, uptime) VALUES (?, ?)');
      $stmt2->bind_param('si', $address, $time);
      $stmt2->execute();
    } else {
      if ($this->get_numeric($time) > $this->get_numeric($uptime)) {
	echo "$time > $uptime \n ";
	$updatestmt = $this->db->prepare('update uptimedata set uptime=? where address like ? and id = ?');
	$updatestmt->bind_param('isi', $time, $address, $id);
	$updatestmt->execute();
      } else { 
	echo "lower";
	$insert = $this->db->prepare('insert into uptimedata (address, uptime) VALUES (?, ?)');
	$insert->bind_param('si', $address, $time);
	$insert->execute();
      }
    }
  }

  function getLocations() {
    $data = array();
    $stmt = $this->db->prepare('select distinct location_name from locations order by location_name');
    $stmt->execute();
    $stmt->bind_result($location);
    while ($stmt->fetch()) {
      $data[] = $location;
    }
    return $data;
  }

  Function mergeArrays($array1, $array2) {
    $retArr = array();
    $i = 0;
    $j = 0;
    $s1 = count($array1);
    $s2 = count($array2);
    while ($i < $s1 && $j < $s2) {
      if ($array1[$i][1] < $array2[$j][1]) {
	$retArr[] = array($array1[$i][0], $array1[$i][1], $array1[$i][2], '');
	$i++;
      } else {
	$retArr[] = array($array2[$j][0], $array2[$j][1], '', $array2[$j][2]);
	$j++;
      }
    }
    while ($i < $s1) {
      $retArr[] = array($array1[$i][0], $array1[$i][1], $array1[$i][2], '');
      $i++;
    }

    while ($j < $s2) {
      $retArr[] = array($array2[$j][0], $array2[$j][1], '', $array2[$j][2]);
      $j++;
    }
    return $retArr;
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
    header('Content-type: text/plain');
  }

  function readHumidityDataTimeRange($location, $tsbegin, $tsend) {
    $data = array();
    $stmt = $this->db->prepare('SELECT t1.id, t1.humidity, t1.timestamp FROM weather t1 INNER JOIN locations t2 on t1.location LIKE t2.location AND t2.location_name LIKE ? AND t1.timestamp > ? AND t1.timestamp < ? order by id desc');
    $stmt->bind_param('sii', $location, $tsbegin, $tsend);
    $stmt->execute();
    $stmt->bind_result($id, $humidity, $timestamp);
    $datetime = new DateTime();
    // we want the first returned row to be the last in the set,                                          
    // as it is returned descencing (to get limit)                                                        
    while ($stmt->fetch()) {
      $data[] = array($timestamp, $timestamp, $humidity);
    }
    $stmt->close();
    return array_reverse($data);
  }



  function readDataTimeRange($location, $tsbegin, $tsend) {
    $data = array();
    $stmt = $this->db->prepare('SELECT t1.id, t1.temperature, t1.timestamp FROM weather t1 INNER JOIN locations t2 on t1.location LIKE t2.location AND t2.location_name LIKE ? AND t1.timestamp > ? AND t1.timestamp < ? order by id desc');
    $stmt->bind_param('sii', $location, $tsbegin, $tsend);
    $stmt->execute();
    $stmt->bind_result($id, $temperature, $timestamp);
    $datetime = new DateTime();
    // we want the first returned row to be the last in the set,                
    // as it is returned descencing (to get limit)                              
    while ($stmt->fetch()) {
      $data[] = array($timestamp, $timestamp  , $temperature);
    }
    $stmt->close();
    return array_reverse($data);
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
      $data[] = array($timestamp , $timestamp  , $temperature);
      
    }
    $stmt->close();
    return array_reverse($data);
  }
    
  function readData() {
    $this->sendResponseHeader("text/html");
    $datetime = new DateTime();
    $currtime = $datetime->getTimeStamp();
echo "<html><head/><body>";
    $stmt = $this->db->prepare('SELECT t1.id, t1.location, t2.location_name, t1.temperature, t1.humidity, t1.timestamp, t1.registered_time FROM weather t1 LEFT JOIN locations t2 on t1.location LIKE t2.location  order by t1.timestamp desc limit 200');
    $stmt->execute();
    $stmt->bind_result($id, $location, $location_name, $temperature, $humidity, $timestamp, $reg_time);
    echo "<table border=1 cellpadding=2>";
    echo "<tr><td>ID</td><td>time since</td><td>location</td><td>Temperature</td><td>Humidity (DHT11)</td><td>Registered time</td></tr>";
    while ($stmt->fetch()) {
      $timediff = $currtime - $timestamp;
      $seconds = $timediff % 60;
      $minutes = (int) (($timediff % 3600) / 60);
      $hours = (int) ($timediff / 3600);
      $timestr = sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
      echo "<tr><td>$id</td><td>" . $timestr ." </td><td>$location_name / $location</td><td>$temperature</td><td>$humidity</td><td>$reg_time</td></tr>";
    }
    $stmt->close();
    echo "</table></body></html>";
  }

  function addDataRow($location, $temperature, $timestamp) {
    $dateTime = new DateTime();
    $reg_timestamp = $dateTime->getTimeStamp();
    $stmt = $this->db->prepare('insert into weather (location, temperature, timestamp, registered_time) VALUES(?, ?, ?, ?);');
    if ($stmt == false) { 
      echo"Error" . $this->db->errno;
    }
    $stmt->bind_param("sdii", $location, $temperature, $timestamp, $reg_timestamp);
    $stmt->execute();
    $stmt->close();
  }

  function addDataRowH($location, $temperature, $timestamp, $humidity) {
    $dateTime = new DateTime();
    $reg_timestamp = $dateTime->getTimeStamp();
    $stmt = $this->db->prepare('insert into weather (location, temperature, humidity, timestamp, registered_time) VALUES(?, ?, ?, ?, ?);');
    if ($stmt == false) {
      echo"Error" . $this->db->errno;
    }
    $stmt->bind_param("sddii", $location, $temperature, $humidity, $timestamp, $reg_timestamp);
    $stmt->execute();
    $stmt->close();
  }


  function addData() {
    if (isset($_POST["location"]) && isset($_POST["temperature"])) {
      $location = $_POST["location"];
      $temperature = $_POST["temperature"];
      $timestamp = $_POST["timestamp"];
      $dateTime = new DateTime();
      $reg_timestamp = $dateTime->getTimeStamp();
      $stmt = $this->db->prepare('insert into weather (location, temperature, timestamp, registered_time) VALUES(?, ?, ?, ?)');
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
