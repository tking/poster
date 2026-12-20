<?php
  /*  Poster - Simple and light weight blog engine
   *  Copyright (C) 2004-2009  Andrea Bolognani <eof@kiyuko.org>
   *
   *  This program is free software; you can redistribute it and/or modify
   *  it under the terms of the GNU General Public License as published by
   *  the Free Software Foundation; either version 2 of the License, or
   *  (at your option) any later version.
   *
   *  This program is distributed in the hope that it will be useful,
   *  but WITHOUT ANY WARRANTY; without even the implied warranty of
   *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
   *  GNU General Public License for more details.
   *
   *  You should have received a copy of the GNU General Public License along
   *  with this program; if not, write to the Free Software Foundation, Inc.,
   *  51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA.
   *
   *  Homepage: http://kiyuko.org/software/poster
   */

  $ModuleName = 'Create';
  require ('../include/admin_bootstrap.php');

  /* Get context and query */
  $Context = GetContext ();
  $Query = GetQuery ($Context);

  /* Handle POST actions before outputting HTML */
  $CsrfError = false;
  $ActionError = '';

  if (!strcmp ($_SERVER['REQUEST_METHOD'], 'POST')) {
    if (!PosterVerifyCsrfToken ()) {
      $CsrfError = true;
    }
    else if (!strcmp ($Context, 'post') && UserCan ('create_post')) {
      $PostId = '';
      $Title = PosterStripControlChars (PosterPostString ('title', ''));
      $Category = PosterStripControlChars (PosterPostString ('category', 'general'));
      if (!isset ($Categories[$Category])) {
        $Category = 'general';
      }
      $Body = PosterPostString ('body', '');
      $Comments = PosterPostString ('comments', $CommentsDefault);
      $Trackbacks = PosterPostString ('trackbacks', $TrackbacksDefault);
      $Urls = PosterPostString ('urls', '');
      $Excerpt = PosterPostString ('excerpt', '');

      if (isset ($_POST['edit_timestamp'])) {
        $Candidate = PosterPostString ('timestamp', '');
        if (PosterValidateId ($Candidate)) {
          $PostId = $Candidate;
        }
      }

      if ($PostId === '') {
        $Now = PosterCurrentTimestamp ();
        $PostId = date ('YmdHis', $Now);
        while (is_dir ($BlogRoot . $DataDir . $PostId)) {
          $Now++;
          $PostId = date ('YmdHis', $Now);
        }
      }

      $AuthorLogin = PosterStripControlChars ($UserLogin);

      if (isset ($_POST['preserve_linebreaks'])) {
        $Body = str_replace (array ("\r\n", "\r"), "<br />\n", $Body);
      }
      else {
        $Body = str_replace (array ("\r\n", "\r"), "\n", $Body);
      }
      $Body = PurgeNewline ($Body);

      /* Prevent fake metadata lines in body */
      $Body = preg_replace ('/^(AUTHOR: |CATEGORY: |TITLE: )/m', ' $1', $Body);

      $PostDir = $BlogRoot . $DataDir . $PostId;
      if (!is_dir ($PostDir)) {
        if (@mkdir ($PostDir, 0755) &&
            @mkdir ($PostDir . '/comments', 0755) &&
            @mkdir ($PostDir . '/trackbacks', 0755)) {

          if (!strcmp ($Comments, 'Disabled')) {
            touch ($PostDir . '/comments/disabled');
          }
          if (!strcmp ($Trackbacks, 'Disabled')) {
            touch ($PostDir . '/trackbacks/disabled');
          }

          $File = 'AUTHOR: ' . $AuthorLogin . "\n" .
                  'CATEGORY: ' . $Category . "\n" .
                  'TITLE: ' . $Title . "\n" .
                  $Body . "\n";

          LockedFileWrite ($PostDir . '/post', $File);
          PosterInvalidateIndex ();
        }
      }

      $UrlList = preg_split ('/\s+/', trim ($Urls));
      if (is_array ($UrlList)) {
        foreach ($UrlList as $Url) {
          if ($Url !== '') {
            SendPing ($Url, $PostId, $Title, $Excerpt);
          }
        }
      }

      ob_end_clean ();
      header ('Location: show.php');
      exit;
    }
    else if (!strcmp ($Context, 'category') && UserCan ('create_category')) {
      $Short = PosterStripControlChars (trim (PosterPostString ('short', '')));
      $Long = PosterStripControlChars (trim (PosterPostString ('long', '')));

      if (!PosterValidateSlug ($Short) || $Long === '') {
        $ActionError = 'Invalid category short name or empty long name.';
      }
      else if (isset ($Categories[$Short])) {
        $ActionError = 'Category already exists.';
      }
      else {
        $Categories[$Short] = array (
          'short' => $Short,
          'long'  => $Long,
          'users' => '*',
        );
        WriteCategories ();
        PosterInvalidateIndex ();
        ob_end_clean ();
        header ('Location: categories.php');
        exit;
      }
    }
    else if (!strcmp ($Context, 'user') && UserCan ('create_user')) {
      $Login = PosterStripControlChars (trim (PosterPostString ('login', '')));
      $RawPassword = PosterPostString ('password', '');
      $ConfirmPassword = PosterPostString ('confirm_password', '');
      $Name = PosterStripControlChars (PosterPostString ('name', ''));
      $Link = PosterStripControlChars (PosterPostString ('link', ''));

      if (!PosterValidateSlug ($Login)) {
        $ActionError = 'Invalid user login (use lowercase letters, digits, underscores, or hyphens).';
      }
      else if (isset ($Users[$Login])) {
        $ActionError = 'User already exists.';
      }
      else if ($RawPassword === '' || !hash_equals ($RawPassword, $ConfirmPassword)) {
        $ActionError = 'Password is empty or does not match confirmation.';
      }
      else {
        $Perms = '0000000';
        if (isset ($_POST['create_post']))        { $Perms[0] = (string) ((int) $Perms[0] + 4); }
        if (isset ($_POST['edit_post']))          { $Perms[0] = (string) ((int) $Perms[0] + 2); }
        if (isset ($_POST['delete_post']))        { $Perms[0] = (string) ((int) $Perms[0] + 1); }
        if (isset ($_POST['delete_comment']))     { $Perms[1] = (string) ((int) $Perms[1] + 1); }
        if (isset ($_POST['delete_trackback']))   { $Perms[2] = (string) ((int) $Perms[2] + 1); }
        if (isset ($_POST['create_category']))    { $Perms[3] = (string) ((int) $Perms[3] + 4); }
        if (isset ($_POST['edit_category']))      { $Perms[3] = (string) ((int) $Perms[3] + 2); }
        if (isset ($_POST['delete_category']))    { $Perms[3] = (string) ((int) $Perms[3] + 1); }
        if (isset ($_POST['create_user']))        { $Perms[4] = (string) ((int) $Perms[4] + 4); }
        if (isset ($_POST['edit_user']))          { $Perms[4] = (string) ((int) $Perms[4] + 2); }
        if (isset ($_POST['delete_user']))        { $Perms[4] = (string) ((int) $Perms[4] + 1); }
        if (isset ($_POST['edit_configuration'])) { $Perms[6] = (string) ((int) $Perms[6] + 2); }

        $Users[$Login] = array (
          'login'    => $Login,
          'password' => PosterHashPassword ($RawPassword),
          'name'     => $Name,
          'link'     => $Link,
          'perms'    => $Perms,
        );
        WriteUsers ();
        PosterInvalidateIndex ();
        ob_end_clean ();
        header ('Location: users.php');
        exit;
      }
    }
  }

  /* Show header */
  ob_start ();
  include ($BlogRoot . $TemplateDir . 'header.php');
  $Header = ob_get_contents ();
  ob_end_clean ();
  echo TagsReplace ($Header, NULL);

  if ($CsrfError) {
    echo '<p><strong>Invalid CSRF token. Action aborted.</strong></p>' . "\n";
  }
  else if ($ActionError !== '') {
    echo '<p><strong>' . PosterEscapeHtml ($ActionError) . '</strong></p>' . "\n";
  }

  /* We are creating a post */
  if (!strcmp ($Context, 'post')) {
    if (UserCan ('create_post')) {
      echo ' <form method="post" action="create.php?post"><div>
' . PosterCsrfField () . '
<fieldset>
<legend><strong>Content</strong></legend>
<table style="width: 100%; border: 0px">
<tr><td style="width: 30%">
<label for="title">Title</label>
</td><td style="width: 70%">
<input id="title" name="title" type="text" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="category">Category</label>
</td><td style="width: 70%">
<select id="category" name="category" style="width: 100%">' . "\n";
      foreach ($Categories as $Category) {
        echo '<option value="' . PosterEscapeHtml ($Category['short']) . '">' .
             PosterEscapeHtml ($Category['long']) . '</option>' . "\n";
      }
      echo '</select>
</td></tr>
<tr><td style="width: 30%; vertical-align: top">
<label for="body">Body</label>
</td><td style="width: 70%">
<textarea id="body" name="body" cols="50" rows="10" style="width: 100%"></textarea>
</td></tr>
<tr><td style="width: 30%">
&nbsp;
</td><td style="width: 70%">
<label for="preserve_linebreaks">Preserve linebreaks?</label>
<input type="checkbox" name="preserve_linebreaks" id="preserve_linebreaks" />
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Create post" />
</td><td style="width: 70%">
&nbsp;
</td></tr>
</table>
</fieldset>

<fieldset>
<legend><strong>Options</strong></legend>
<table style="width: 100%; border: 0px">
<tr><td style="width: 30%">
<label for="timestamp">Timestamp</label>
</td><td style="width: 70%">
<input id="timestamp" name="timestamp" type="text" />
<label for="edit_timestamp">Edit timestamp?</label>
<input id="edit_timestamp" name="edit_timestamp" type="checkbox" />
</td></tr>
<tr><td style="width: 30%">
<label for="comments">Comments</label>
</td><td style="width: 70%">
<select id="comments" name="comments">
<option value="Enabled"';
      if (!strcmp ($CommentsDefault, 'Enabled')) {
        echo ' selected="selected"';
      }
      echo '>Enabled</option>
<option value="Disabled"';
      if (!strcmp ($CommentsDefault, 'Disabled')) {
        echo ' selected="selected"';
      }
      echo '>Disabled</option>
</select>
</td></tr>
<tr><td style="width: 30%">
<label for="trackbacks">Trackbacks</label>
</td><td style="width: 70%">
<select id="trackbacks" name="trackbacks">
<option value="Enabled"';
      if (!strcmp ($TrackbacksDefault, 'Enabled')) {
        echo ' selected="selected"';
      }
      echo '>Enabled</option>
<option value="Disabled"';
      if (!strcmp ($TrackbacksDefault, 'Disabled')) {
        echo ' selected="selected"';
      }
      echo '>Disabled</option>
</select>
</td></tr>
</table>
</fieldset>

<fieldset>
<legend><strong>Send pings</strong></legend>
<table style="width: 100%; border: 0px">
<tr><td style="width: 30%">
<label for="urls"><acronym title="Uniform Resource Locator">URL</acronym>s to ping</label>
</td><td style="width: 70%">
<input id="urls" name="urls" type="text" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%" valign="top">
<label for="excerpt">Excerpt</label>
</td><td style="width: 70%">
<textarea id="excerpt" name="excerpt" cols="50" rows="2" style="width: 100%"></textarea>
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Create post" />
</td><td style="width: 70%">
&nbsp;
</td></tr>
</table>
</fieldset>
      </div></form>' . "\n";
    }
    else {
      echo '<p>You are not allowed to create a post.</p>' . "\n";
    }
  }

  /* We are creating a category */
  else if (!strcmp ($Context, 'category')) {
    if (UserCan ('create_category')) {
      echo '<form method="post" action="create.php?category"><div>
' . PosterCsrfField () . '
<fieldset>
<legend><strong>Category info</strong></legend>
<table style="width: 100%; border: 0px">
<tr><td style="width: 30%">
<label for="short">Short name</label>
</td><td style="width: 70%">
<input type="text" id="short" name="short" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="long">Long name</label>
</td><td style="width: 70%">
<input type="text" id="long" name="long" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Create category" />
</td><td style="width: 70%">
&nbsp;
</td></tr>
</table>
</fieldset>
</div></form>' . "\n";
    }
    else {
      echo '<p>You are not allowed to create a category.</p>' . "\n";
    }
  }

  /* Create a user */
  else if (!strcmp ($Context, 'user')) {
    if (UserCan ('create_user')) {
      echo '<form method="post" action="create.php?user"><div>
' . PosterCsrfField () . '
<fieldset>
<legend><strong>User info</strong></legend>
<table style="width: 100%; border: 0px">
<tr><td style="width: 30%">
<label for="login">Login</label>
</td><td style="width: 70%">
<input type="text" id="login" name="login" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="name">Name</label>
</td><td style="width: 70%">
<input type="text" id="name" name="name" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="link">Link</label>
</td><td style="width: 70%">
<input type="text" id="link" name="link" value="http://" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="password">Password</label>
</td><td style="width: 70%">
<input type="password" id="password" name="password" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="confirm_password">Confirm password</label>
</td><td style="width: 70%">
<input type="password" id="confirm_password" name="confirm_password" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Create user" />
</td></tr>
</table>
</fieldset>

<fieldset>
<legend><strong>Permissions</strong></legend>
<table style="width: 100%; border: 0px">
<tr><td style="width: 30%">
Posts
</td><td style="width: 20%">
<label for="create_post">Create</label>
<input type="checkbox" id="create_post" name="create_post" checked="checked" />
</td><td style="width: 20%">
<label for="edit_post">Edit</label>
<input type="checkbox" id="edit_post" name="edit_post" />
</td><td style="width: 20%">
<label for="delete_post">Delete</label>
<input type="checkbox" id="delete_post" name="delete_post" />
</td></tr>
<tr><td style="width: 30%">
Comments
</td><td style="width: 20%">
</td><td style="width: 20%">
</td><td style="width: 20%">
<label for="delete_comment">Delete</label>
<input type="checkbox" id="delete_comment" name="delete_comment" />
</td></tr>
<tr><td style="width: 30%">
Trackbacks
</td><td style="width: 20%">
</td><td style="width: 20%">
</td><td style="width: 20%">
<label for="delete_trackback">Delete</label>
<input type="checkbox" id="delete_trackback" name="delete_trackback" />
</td></tr>
<tr><td style="width: 30%">
Categories
</td><td style="width: 20%">
<label for="create_category">Create</label>
<input type="checkbox" id="create_category" name="create_category" />
</td><td style="width: 20%">
<label for="edit_category">Edit</label>
<input type="checkbox" id="edit_category" name="edit_category" />
</td><td style="width: 20%">
<label for="delete_category">Delete</label>
<input type="checkbox" id="delete_category" name="delete_category" />
</td></tr>
<tr><td style="width: 30%">
Users
</td><td style="width: 20%">
<label for="create_user">Create</label>
<input type="checkbox" id="create_user" name="create_user" />
</td><td style="width: 20%">
<label for="edit_user">Edit</label>
<input type="checkbox" id="edit_user" name="edit_user" />
</td><td style="width: 20%">
<label for="delete_user">Delete</label>
<input type="checkbox" id="delete_user" name="delete_user" />
</td></tr>
<tr><td style="width: 30%">
Configuration
</td><td style="width: 20%">
</td><td style="width: 20%">
<label for="edit_configuration">Edit</label>
<input type="checkbox" id="edit_configuration" name="edit_configuration" />
</td><td style="width: 20%">
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Create user" />
</td></tr>
</table>
</fieldset>
</div></form>' . "\n";
    }
    else {
      echo '<p>You are not allowed to create a user.</p>' . "\n";
    }
  }

  /* Show footer */
  ob_start ();
  include ($BlogRoot . $TemplateDir . 'footer.php');
  $Footer = ob_get_contents ();
  ob_end_clean ();
  echo TagsReplace ($Footer, NULL);

  ob_end_flush ();
?>
