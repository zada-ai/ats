<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('ats:check-document-expiries')->dailyAt('02:00');
