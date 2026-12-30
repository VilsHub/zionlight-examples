<?php
use vilshub\http\Request;

Request::post("/api/signup", "Members@signUp");
Request::post("/api/login", "Members@signIn");
Request::post("/api/logout", "Members@signOut");
