#!/usr/bin/python3

import sys
import json
import datetime
import time
import mydatabase 
import calendar 
import urllib

print ("Content-Type: text/plain;charset=utf-8")
print ("")
data = sys.stdin.read ()
inputdata = urllib.parse.parse_qs (data)
connection = mydatabase.createDatabaseConnection ()

jsondata = json.loads (data)

ip="N/A"

if 'ip' in jsondata:
    ip=jsondata['ip']

mydatabase.addUptime (connection, 
                      jsondata['uptime'], 
                      jsondata['id'],
                      jsondata['version'],
                      ip)
 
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
        mydatabase.addLatestWeather(connection,
                                    measurement['location'],
                                    float (measurement['temperature']),
                                    timestamp, regtime)

        if ('pressure' in measurement):
            mydatabase.addPressureMeasurement(connection,
                                              jsondata['id'],
                                              float(measurement['pressure']),
                                              timestamp)

connection.close ()
