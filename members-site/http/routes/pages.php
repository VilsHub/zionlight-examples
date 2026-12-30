<?php
return [
  "everyPage" => [
    "head"   => "site/sections/head.php",
    "header" => "site/sections/header.php"
  ],

  "errors" => [
    403 => "error/403.php",
    404 => "error/404.php"
  ],

  "groups" => [
    "/"        => ["layout" => "site/layout.php", "title" => "Members"],
    "/account" => ["guard" => "Member"]
  ],

  "routes" => [
    "home" => [
      "pattern" => "/",
      "content" => "site/pages/index.php"
    ],
    "signup" => [
      "pattern" => "/signup",
      "content" => "site/pages/signup.php",
      "title"   => "Sign up",
      "guard"   => "Guest"
    ],
    "login" => [
      "pattern" => "/login",
      "content" => "site/pages/login.php",
      "title"   => "Sign in",
      "guard"   => "Guest"
    ],
    "account" => [
      "pattern" => "/account",
      "content" => "site/pages/account.php",
      "title"   => "Your account",
      "data"    => "Members@account"
    ],

    //CSRF::validateToken() redirects here
    "expired" => [
      "pattern" => "/error/419",
      "layout"  => false,
      "content" => "error/419.php"
    ],
    "maintenance" => [
      "pattern" => "/maintenance",
      "layout"  => false,
      "content" => "maintenance/page.php"
    ]
  ]
];
