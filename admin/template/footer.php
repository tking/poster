
            </div>
        </div>
<?php

  /* The "Login" module has no navigation menu, so if we are showing that
   * module we can skip the following code */
  if (strcmp ($ModuleName, 'Login')) {

    echo '        <hr class="hidden" />

        <div id="navigation_container">
            <div id="navigation">' . "\n";

    /* If the user is allowed to create posts, show this link */
    if (UserCan ('create_post')) {
      echo '                <a href="create.php?post">Create post</a><br />' . "\n";
    }

    /* FIXME The same ugly trick with BlogUrl, over and over again */
    $RealBlogUrl = $BlogUrl;
    $BlogUrl = 'show.php';

    /* Show the navigation menu */
    echo '                <a href="' . PosterEscapeHtml ($RealBlogUrl) . '">View blog</a><br />
                <br />

                <strong>Archives</strong><br />
                <a href="' . $BlogUrl . '">Index</a><br />
' . BlogArchive () . '                <br />

                <strong>Categories</strong><br />
' . BlogCategories () . '                <br />

                <strong>Authors</strong><br />
' . BlogAuthors () . '                <br />

                <strong>Manage</strong><br />
                <a href="categories.php">Categories</a><br />
                <a href="users.php">Users</a><br />
                <a href="configuration.php">Configuration</a><br/>
            </div>
        </div>' . "\n";

    /* Return to the real BlogUrl */
    $BlogUrl = $RealBlogUrl;
  }

?>
        <div class="clear"></div>
        <hr class="hidden" />

        <div id="footer">
            Admin | <a href="http://kiyuko.org/software/poster">Poster</a> <$PosterVersion$>
        </div>
    </body>
</html>

