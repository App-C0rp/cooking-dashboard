<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('media:remove-unused')->hourly();
