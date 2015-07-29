#!/home1/geirbjun/python/Python-3.4.3/python

import plotly.plotly as py
from plotly.graph_objs import *
from datetime import datetime
import mydatabase
import pytz


def to_unix_time(dt):
    epoch =  datetime.datetime.utcfromtimestamp(0)
    return (dt - epoch).total_seconds() * 1000

def getData():
    cnx = mydatabase.createDatabaseConnection()
    cursor = cnx.cursor()

    query = ("SELECT t1.timestamp, t1.temperature from weather t1 INNER JOIN locations t2 on t2.location like t1.location and t2.location_name LIKE (%(loc)s) order by t1.timestamp desc limit 2000")
    data = { 'loc' : 'boden_mcp_9808' }

    print ("query: {}".format(query))
    cursor.execute(query, data)

    temperatures = []
    timestamps = []

    timez = pytz.timezone('Europe/Oslo')
    
    for (timestamp, temperature) in cursor:
        time = datetime.utcfromtimestamp(timestamp)
        time = timez.localize(time)
        time2 = datetime.fromtimestamp(timestamp)
        print ("UTC: {} ".format(time2))
        print ("local: {} ".format(time))
        timestamps.append(time)
        temperatures.append(float(temperature))


    cursor.close()
    cnx.close()

    data = Data([
    Scatter(
        x = timestamps,
        y = temperatures
        )
    ])

    
    plot_url = py.plot(data, filename='initial-temperature-plot2')


getData()
