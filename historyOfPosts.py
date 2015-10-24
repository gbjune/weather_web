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
    resultstr = result[0]
    return resultstr

def get_timestamp_31_days_ago():
    timestamp = datetime.datetime.utcnow() - datetime.timedelta(seconds = (31 * 24 * 60 * 60))
    return calendar.timegm(timestamp.timetuple())

def print_stats(connection, location):
    cursor = connection.cursor()
    query = "select distinct registered_time from weather where registered_time > %(timestamp)s and location like %(loc)s order by registered_time asc"
    data = { 'timestamp' : get_timestamp_31_days_ago(),
             'loc' : location }
    minimum = calendar.timegm(datetime.datetime.utcnow().timetuple())
    maximum = 0
    cursor.execute(query, data)
    rows = cursor.fetchall()
    i  = 0
    prev = 0
    spacings = []
    is900 = False
    is1800 = True
    total = 0
    for row in rows:
        minimum = min(minimum, int(row[0]))
        maximum = max(maximum, int(row[0]))
        if (prev != 0):
            current = row[0] - prev
            spacings.append([current, prev])
            i = i + 1
            total = total + current
        prev = row[0]

            

    average = total / (i)

    is900 = average < 1000
    is1800 = average > 1000

    print ("Location: {} Average {} Count {} <br/> \n".format(location, 
                                                              average,
                                                              i))
    j = 0
    while j < i:
        printThis = False
        if (is900):
            if (spacings[j][0] > 910):
                printThis = True
        if (is1800):
            if (spacings[j][0] > 1810):
                printThis = True
        if printThis:
            print("{}, {}<br/> ".format(spacings[j][0], 
                                        datetime.datetime.fromtimestamp(spacings[j][1])))
        j = j + 1
    print("<p>")
                            
def get_locations(connection):
    cursor = connection.cursor()
    query = "select distinct location from weather  where registered_time > %(timestamp)s";
    data = { 'timestamp' : get_timestamp_31_days_ago() }
    cursor.execute(query,data)
    rows = cursor.fetchall()
    cursor.close()
    return rows


print ("Content-Type: text/html;charset=utf-8")
print ("")
connection = mydatabase.createDatabaseConnection ()
print("<html><head/><body>")
locations = get_locations(connection)
for loc in locations:
    print_stats(connection, loc[0])
print("</body></html>")
