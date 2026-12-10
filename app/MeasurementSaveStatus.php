<?php

namespace App;

enum MeasurementSaveStatus
{
    case Created;
    case Updated;
    case Unchanged;
    case Conflict;
}
