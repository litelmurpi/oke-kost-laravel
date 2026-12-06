<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('billing:run')->dailyAt('00:10');
