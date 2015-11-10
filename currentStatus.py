#!/home1/geirbjun/python/Python-3.4.3/python

import datetime
import time
import mysql.connector
import mydatabase 
import urllib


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
    for row in rows:
        yield (row[0], get_location_name(connection, row[0]))


def format_uptime_age(uptime):
    if uptime.total_seconds() > 5 * 3600:
        return ('bgcolor="#ff0000"', str(uptime).split('.', 2)[0])
    elif uptime.total_seconds() > 1800:
        return ('bgcolor="#ffff00"', str(uptime).split('.', 2)[0])
    return ('', str(uptime).split('.', 2)[0])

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
    time_since_uptime_report = format_uptime_age(datetime.datetime.utcnow() - registered_time)
    return (time_since_uptime_report, boot_time, str(uptime), version)

def time_since_timestamp(timestamp):
    timedelta = datetime.datetime.utcnow() - datetime.datetime.utcfromtimestamp(timestamp)
    return str(timedelta).split('.',2)[0]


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


def get_data_and_print_webpage():
    print ("Content-Type: text/html;charset=utf-8\n\n")
    connection = mydatabase.createDatabaseConnection ()
    print("<html><head/><body>")
    print("<table border=1 cellpadding=2>")
    for location in get_locations(connection):
        uptimedata = get_uptime(connection, location[0])
        time_since_last_update = uptimedata[0]
        print("<tr><td>Location</td><td>{}</td><td>Identifier</td><td>{}</td><td>Version</td><td>{}</td></tr>".format(location[1], location[0], uptimedata[3]))
        print("<tr><td>Boot time</td><td>{}</td><td>Uptime</td><td>{}</td><td>Time since report</td><td {}>{}</td></tr>".format(uptimedata[1], uptimedata[2], uptimedata[0][0], uptimedata[0][1]))
        print("<tr><td>Sensor</td><td>Name</td><td>Temperature</td><td>Time since</td></tr>")
        for sensor in get_sensor_data(connection, location[0]):
            print("<tr><td></td><td><a href=\"https://www.geirbjune.com/~geirbjun/weather/day.php?location={}\">{}</a></td><td>{}</td><td>{}</td></tr>".format(sensor[0], sensor[0], sensor[1], sensor[2]))
        print("<tr bgcolor=\"#7f7f7f\"><td colspan=6></td></tr>")

    print("</table>")
    print("</body></html>")





if __name__ == '__main__':
    get_data_and_print_webpage()
