<?php
require 'vendor/autoload.php';

Flight::route('/', function () {
    echo 'Hello Gargote !';
});

Flight::start();