<?php echo '<?xml version="1.0" encoding="utf-8"?' . ">\n"; ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.1//EN" "http://www.w3.org/TR/xhtml11/DTD/xhtml11.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">

    <head>
        <title>Poster _ <$ModuleName$></title>
        <meta http-equiv="content-type" content="text/html; charset=utf-8" />
        <link rel="stylesheet" type="text/css" href="template/admin.css" />
    </head>

    <body>
        <div id="header">

            <div id="header_left">
                <strong>Poster</strong> _ <$ModuleName$>
            </div>
<?php

  /* Show the name of the user in the right part of the header, along with
   * a logout link */
  if (isset ($UserLogin)) {
    echo '
            <div id="header_right">
                ' . PosterEscapeHtml ($UserName) . ' | <a href="logout.php">Logout</a>
            </div>' . "\n";
  }

?>
            <div class="clear"></div>

        </div>
        <hr class="hidden" />

<?php

  /* The "Login" module needs to be handled as a special case, since it has
   * no navigation menu and we want the login form to be at the center of
   * the page */
  if (!strcmp ($ModuleName, 'Login')) {
    echo '        <div id="content_container_full">' . "\n";
  }

  /* For any other module, use the default content container */
  else {
    echo '        <div id="content_container">' . "\n";
  }

?>
            <div id="content">

