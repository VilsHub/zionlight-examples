<?php
use vilshub\http\Request;

RateLimit::check("api", 120, 60);

//accounts
Request::post("/api/users", "Accounts@signUp");
Request::post("/api/login", "Accounts@signIn");
Request::post("/api/logout", "Accounts@signOut");
Request::get("/api/me", "Accounts@me");

//the phones that are signed in
Request::get("/api/devices", "Devices@index");
Request::delete("/api/devices/{^[0-9]+$}", "Devices@remove");

//expenses
Request::get("/api/expenses", "Expenses@index");
Request::post("/api/expenses", "Expenses@create");
Request::delete("/api/expenses/{^[0-9]+$}", "Expenses@remove");
