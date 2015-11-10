#!/home1/geirbjun/python/Python-3.4.3/python

import datetime
import time
import mysql.connector
import mydatabase 
import urllib

from enum import Enum

class AgeWarn(Enum):
    ok = 1
    warn = 2
    error = 3


def get_location_name(connection, address):
    cursor = connection.cursor()
    query = "select location_name from locations where location like %(loc)s limit 1"
    data = { 'loc' : address }
    cursor.execute(query, data)
    result = cursor.fetchone()
    cursor.close()
    if result is not None:
        return result[0]
    return "Unknown"


def get_locations(connection):
    cursor = connection.cursor()
    query = "select distinct address from uptimedata";
    cursor.execute(query)
    rows = cursor.fetchall()
    cursor.close()
    i = 0
    for row in rows:
        i = i + 1
        yield (i == len(rows), row[0], get_location_name(connection, row[0]))


def format_uptime_age(uptime):
    s = str(uptime).split('.',2)[0]
    if uptime.total_seconds() > 5 * 3600:
        return (AgeWarn.error, s)
    elif uptime.total_seconds() > 1800:
        return (AgeWarn.warn, s)
    return (AgeWarn.ok, s)

def get_uptime(connection, address):
    cursor = connection.cursor()
    query = "select uptime, version, registered_time from uptimedata where address like %(address)s order by id desc limit 1"
    data = { 'address' : address }
    cursor.execute(query, data)
    (rawuptime, version, registered_time) = cursor.fetchone()
    cursor.close()
    uptime = datetime.timedelta(seconds=rawuptime)
    boot_time_date = registered_time - datetime.timedelta(seconds=rawuptime)
    boot_time = boot_time_date.strftime("%a, %d %b %Y %H:%M:%S %Z")
    uptime_fmt = format_uptime_age(datetime.datetime.utcnow() - registered_time)
    return (uptime_fmt[0], uptime_fmt[1], boot_time, str(uptime), version)


def time_since_timestamp(timestamp):
    timedelta = datetime.datetime.utcnow() - datetime.datetime.utcfromtimestamp(timestamp)
    return str(timedelta).split('.',2)[0]


def get_pressure_data(connection, identifier):
    cursor = connection.cursor()
    query = "select pressure, timestamp from pressure where location like %(loc)s order by timestamp desc limit 1"
    data = { 'loc' : identifier }
    cursor.execute(query, data)
    rows = cursor.fetchone()
    if (rows is None):
        return (None, 0)
    return (rows[0], time_since_timestamp(rows[1]))


def get_humidity_data(connection, identifier):
    cursor = connection.cursor()
    query = "select humidity, timestamp from humidity where location like %(loc)s order by timestamp desc limit 1"
    data = { 'loc' : identifier }
    cursor.execute(query, data)
    rows = cursor.fetchone()
    if (rows is None):
        return (None, 0)
    return (rows[0], time_since_timestamp(rows[1]))    


def get_sensors(connection, address):
    cursor = connection.cursor()
    data = { 'loc' : address + '%' }
    query = "select distinct location from weather where location like %(loc)s"
    cursor.execute(query, data)
    rows = cursor.fetchall()
    cursor.close()
    for row in rows:
        yield (row[0], get_location_name(connection, row[0]))
    

def get_sensor_data(connection, address):
    cursor = connection.cursor()
    for sensor in get_sensors(connection, address):
        data = { 'loc' : sensor[0] }
        query = "select temperature, registered_time, timestamp from weather where location like %(loc)s order by timestamp desc limit 1"
        cursor.execute(query, data)
        row = cursor.fetchone()
        yield (sensor[1], row[0], time_since_timestamp(row[1]))


def map_uptime_warn_to_color(warnlevel):
    if (warnlevel == AgeWarn.ok):
        return ""
    elif (warnlevel == AgeWarn.warn):
        return "bgcolor=#ffff00"
    return "bgcolor=#ff0000"


def get_data_and_print_webpage():
    print ("Content-Type: text/html;charset=utf-8\n\n")
    connection = mydatabase.createDatabaseConnection ()
    print("<!DOCTYPE html>")
    print("<html lang=\"en\">")
    print("<link rel=\"stylesheet\" href=\"https://maxcdn.bootstrapcdn.com/bootstrap/3.3.5/css/bootstrap.min.css\" "
          "integrity=\"sha512-dTfge/zgoMYpP7QbHy4gWMEGsbsdZeCXz7irItjcC3sPUFtf0kuFbDz/ixG7ArTxmDjLXDmezHubeNikyKGVyQ==\" " 
          "crossorigin=\"anonymous\">")
    print("<head/><body>")
    print("<table class=\"table\">")
    for (last, identifier, location) in get_locations(connection):
        (warn, age, boot_time, uptime, ver) = get_uptime(connection, identifier)

        print("<tr><td>Location</td><td>{}</td><td>Identifier</td>"
              "<td>{}</td><td>Version</td><td>{}</td></tr>".format(location, identifier, ver))

        print("<tr><td>Boot time</td><td>{}</td><td>Uptime</td><td>{}</td><td>Time since report</td><td {}>{}</td></tr>".format(boot_time, 
                                                                                                                                uptime,
                                                                                                                                map_uptime_warn_to_color(warn)
                                                                                                                                , age))

        
        (pressure, time_since_p) = get_pressure_data(connection, identifier)
        (humidity, time_since_h) = get_humidity_data(connection, identifier)
        if pressure is not None or humidity is not None:

            print("<tr>")
            if pressure is not None:
                print("<td>Pressure</td><td>{} kPa</td><td>Time since</td><td>{}</td>".format(pressure, time_since_p))
            if humidity is not None:
                print("<td>Humidity</td><td>{} %</td><td>Time since</td><td>{}</td>".format(humidity, time_since_h))
            print ("</tr>")


        print("<tr><td>Temperature(s)</td><td>Name</td><td>Temperature</td><td>Time since</td></tr>")
        for (sname, temperature, time_since) in get_sensor_data(connection, identifier):
            print("<tr><td></td><td><a href=\"https://www.geirbjune.com/~geirbjun/weather/day.php?location={}\">"
                  "{}</a></td><td>{}</td><td>{}</td></tr>".format(sname, sname, temperature, time_since))
        if not last:
            print("<tr bgcolor=\"#7f7f7f\"><td colspan=6></td></tr>")

    print("</table>")
    print("</body></html>")





if __name__ == '__main__':
    get_data_and_print_webpage()
