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

#cgitb.enable()

print ("Content-Type: text/html;charset=utf-8")
print ("")


POST={}
args=sys.stdin.read().split('&')
for arg in args: 
    t=arg.split('=')
    if len(t)>1: k, v=arg.split('='); POST[k]=v

connection = mydatabase.createDatabaseConnection()
timezones = mydatabase.getTimeZones(connection)

if ("jsontempdata" in POST):
    jsondata = json.loads(POST["jsontempdata"])
    #pprint(jsondata)
    mydatabase.addUptime(connection, jsondata['uptime'], jsondata['id'], jsondata['version'])
    regtime = (calendar.timegm(time.gmtime()))
    boottime = (regtime) - int(jsondata['uptime'])
    print ("Boot time: " + str(datetime.datetime.fromtimestamp(boottime)))
    for measurement in jsondata['data']:
        timestamp = boottime + int(measurement['uptime']);
        humidity = None
        if ('humidity' in measurement): 
            humidity = int(float(measurement['humidity'])) 
        mydatabase.addMeasurement(connection, 
                                  measurement['location'], 
                                  float(measurement['temperature']), 
                                  humidity,
                                  timestamp,
                                  regtime)

connection.close()

