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
import pytz 
import calendar 
import urllib

print ("Content-Type: text/plain;charset=utf-8")
print ("")
data = sys.stdin.read ()
inputdata = urllib.parse.parse_qs (data)
connection = mydatabase.createDatabaseConnection ()
timezones = mydatabase.getTimeZones (connection) 

jsondata = json.loads (data)

mydatabase.addUptime (connection, 
                      jsondata['uptime'], 
                      jsondata['id'],
                      jsondata['version'])
 
regtime = (calendar.timegm (time.gmtime ()))
boottime = (regtime) - int (jsondata['uptime'])
print ("Boot time: " + str (datetime.datetime.fromtimestamp (boottime))) 
if 'data' in jsondata:
    for  measurement in jsondata['data']:
        timestamp = boottime + int (measurement['uptime']);
        
        if ('humidity' in measurement):
            humidity = int (float (measurement['humidity']))
            mydatabase.addHumidityMeasurement(connection,
                                              jsondata['id'],
                                              humidity,
                                              timestamp)
        mydatabase.addMeasurement (connection,
                                   measurement['location'],
                                   float (measurement['temperature']),
                                   timestamp, regtime)
    
        if ('pressure' in measurement):
            mydatabase.addPressureMeasurement(connection,
                                              jsondata['id'],
                                              float(measurement['pressure']),
                                              timestamp)

connection.close ()
