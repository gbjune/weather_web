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

print ("Content-Type: application/json;charset=utf-8")
print ("")

connection = mydatabase.createDatabaseConnection()
print (' { "locations" : [',)
data = mydatabase.getLocations(connection)
i = len(data)
j = 0

for d in data:
    print('{{ \"id\": \"{}\" , \"name\": \"{}\" }}'.format(d.get('id'), d.get('name')))
    j = j + 1
    if (j < i):
        print (",", end="")
print('] }')

connection.close()

