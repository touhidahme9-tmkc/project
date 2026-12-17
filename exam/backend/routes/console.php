<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('exams:auto-submit-expired')->everyMinute();
