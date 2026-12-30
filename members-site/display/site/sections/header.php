<header>
  <a class="name" href="<?= $page->url("home") ?>">Members</a>
  <nav>
    <?php if(Session::exist("user_id")): ?>
      <a href="<?= $page->url("account") ?>">Your account</a>
      <form method="post" action="/api/logout">
        <?php CSRF::putNodeToken("logout_token"); ?>
        <button class="link">Sign out</button>
      </form>
    <?php else: ?>
      <a href="<?= $page->url("login") ?>">Sign in</a>
      <a href="<?= $page->url("signup") ?>">Sign up</a>
    <?php endif; ?>
  </nav>
</header>
