#!/home1/geirbjun/python/Python-3.4.3/python

import cgitb
import cgi
import sys
import json
from pprint import pprint
import datetime
import time
import mysql.connector
import mydatabase 
import calendar 
import urllib
import pytz

def get_location_name(connection, address):
    cursor = connection.cursor()
    query = "select location_name from locations where location like %(loc)s limit 1"
    data = { 'loc' : address }
    cursor.execute(query, data)
    result = cursor.fetchone()
    cursor.close()
    resultstr = "<a href=\"day.php?location={}\">{}</a>".format(result[0], result[0])
    return resultstr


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

    time_since_uptime_report = datetime.datetime.utcnow() - registered_time

    return (time_since_uptime_report, boot_time, str(uptime), version)


def get_locations(connection):
    cursor = connection.cursor()
    query = "select distinct address from uptimedata";
    cursor.execute(query)
    rows = cursor.fetchall()
    for address in rows:
        (uptime_age, boot_time, uptime, version) = get_uptime(connection, address[0])
        print("Address: {}".format(str(address[0])))
        cursor2 = connection.cursor()
        query = "select timestamp from weather where location like %(loc)s order by timestamp desc limit 1"
        data = { 'loc' : str(address[0])+"%" }
        cursor2.execute(query, data)
        timestamp = cursor2.fetchone()[0]
        data3  = { 'loc' : str(address[0]) + "%",
                   'timestamp': timestamp }
        cursor3 = connection.cursor()

        date = datetime.datetime.now() - datetime.datetime.fromtimestamp(timestamp) 
        age = "{:02d}:{:02d}:{:02d}".format(date.seconds//3600, (date.seconds//60)%60, date.seconds%60)
        upage = "{:02d}:{:02d}:{:02d}".format(uptime_age.seconds//3600, (uptime_age.seconds//60)%60, uptime_age.seconds%60)
        bgcolor = "#00ff00"
        if (uptime_age.seconds > (15 * 60)):
            if (uptime_age.seconds > (25 * 60)):
                bgcolor="#ff0000"
            else:
                bgcolor="#ffff00"

        query3 = "select location, temperature from weather where location like %(loc)s and timestamp=%(timestamp)s"
        cursor3.execute(query3, data3)
        print("<table border=1 cellpadding=2>")
        print("<tr><td align=center>Booted</td><td align=center>Uptime</td><td align=center>Uptime age</td><td align=center>Version</td></tr>")
        print("<tr><td>{}</td><td align=center>{}</td><td bgcolor=\"{}\" align=center>{}</td><td align=center>{}</td></tr>".format(boot_time, uptime, bgcolor, upage, version))
        print("<tr><td colspan=2 align=center>Sensor</td><td align=center>Temperature</td><td align=center>Age</td></tr>")
        for (location, temperature) in cursor3.fetchall():
            print("<tr><td>{}</td><td>{}</td><td>{}</td><td>{}</td></tr>".format(get_location_name(connection, location), location, temperature, age))
        print("</table><br/>")


print ("Content-Type: text/html;charset=utf-8")
print ("")
connection = mydatabase.createDatabaseConnection ()
print("<html><head/><body>")
get_locations(connection)
print("</body></html>")
