<?php

namespace App;

enum StatisticChartType: string
{
    case Bar = 'bar';
    case Pie = 'pie';
    case Line = 'line';
    case Number = 'number';
}
