<?php
use Illuminate\Support\Facades\Schedule;
Schedule::command('farmacia19:home-offers')->everyTenMinutes()->withoutOverlapping(10)->runInBackground();
