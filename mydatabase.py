

import mysql.connector
import configparser
import pprint

def getTimeZones(connection):
    cursor = connection.cursor()
    query = ("SELECT location, timezone from locations")
    cursor.execute(query)
    timezones = {}
    for (location, timezone) in cursor:
        timezones[location] = timezone
    cursor.close()
    return timezones

def createDatabaseConnection():
    config = configparser.RawConfigParser(allow_no_value=True)
    config.read('/home1/geirbjun/database.ini')
    
    
    connection = mysql.connector.connect(user=config.get('database','user'),
                                         database=config.get('database','database'),
                                         password=config.get('database','password'),
                                         host=config.get('database','host'))
    connection.time_zone = '+00:00'
    return connection


def addMeasurement(connection, location, temperature, humidity, timestamp, regtime):
    cursor = connection.cursor()
    if (humidity is None):
        query = ("INSERT into weather (location, temperature, timestamp, registered_time) "
                 "VALUES (%(loc)s, %(temp)s, %(timestamp)s, %(reg)s )")
        data = { 'loc': location,
                 'temp': temperature,
                 'timestamp': timestamp,
                 'reg' : regtime}
    else:
        query = ("INSERT into weather (location, temperature, humidity, timestamp, registered_time) "
                 "VALUES (%(loc)s, %(temp)s, %(humid)s, %(timestamp)s, %(reg)s )")
        
        data = { 'loc': location,
                 'temp': temperature,
                 'humid': humidity,
                 'timestamp': timestamp,
                 'reg': regtime}
    cursor.execute(query, data)
    cursor.close()
    connection.commit()
    
def addPressureMeasurement(connection, identifier, pressure, timestamp):
    cursor = connection.cursor()
    data = { 'location': identifier,
             'pressure': pressure,
             'timestamp': timestamp }

    query =  ("insert into pressure (location, pressure, timestamp) VALUES (%(location)s, %(pressure)s, %(timestamp)s)")

    cursor.execute(query, data)
    cursor.close()
    connection.commit()

            
def addUptime(connection, new_uptime, identifier, version): 
    cursor = connection.cursor()
    data = { 'addr' : identifier }
    query = ("SELECT id, uptime from uptimedata where address like %(addr)s order by id desc limit 1")
    cursor.execute(query, data)
    rows = cursor.fetchall()
    if (len(rows) == 0):
        query2 = ("insert into uptimedata (address, uptime,version) values(%(addr)s, %(uptime)s, %(version)s)")
        data2 = {
            'addr' : identifier,
            'uptime' : new_uptime,
            'version': version
            }
        cursor.execute(query2, data2)
    else:
        for (tid, uptime) in rows:
            if (int(uptime) > int(new_uptime)):
                query2 = ("insert into uptimedata (address, uptime,version) values(%(addr)s, %(uptime)s, %(version)s)")
                data2 = { 
                    'addr' : identifier,
                    'uptime' : new_uptime,
                    'version': version
                    }
                cursor.execute(query2, data2)
            else:
                query2 = ("update uptimedata set uptime = %(uptime)s where id = %(id)s")
                data2 = { 
                    'uptime' : new_uptime,
                    'id' : tid
                    }
                cursor.execute(query2, data2)
            
    cursor.close()
    connection.commit()


def getLocations(connection):
    retval = []
    cursor = connection.cursor()
    query = ("select location, location_name from locations")
    cursor.execute(query)
    for (location, name) in cursor:
        data = { 'id' : location,
                 'name': name
                 }
        retval.append(data)
    return retval
