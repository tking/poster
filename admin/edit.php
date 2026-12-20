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

  $ModuleName = 'Edit';
  require ('../include/admin_bootstrap.php');

  /* Get context and query */
  $Context = GetContext ();
  $Query = GetQuery ($Context);

  $CsrfError = false;
  $ActionError = '';

  if (!strcmp ($_SERVER['REQUEST_METHOD'], 'POST')) {
    if (!PosterVerifyCsrfToken ()) {
      $CsrfError = true;
    }
    else if (!strcmp ($Context, 'post')) {
      $PostId = $Query;
      $Post = ParsePost ($PostId);

      if ($Post != NULL && ((UserCan ('edit_post')) || (!strcmp ($Post['author'], $UserLogin)))) {
        $AuthorLogin = PosterStripControlChars ($Post['author']);
        $Title = PosterStripControlChars (PosterPostString ('title', ''));
        $Category = PosterStripControlChars (PosterPostString ('category', 'general'));
        if (!isset ($Categories[$Category])) {
          $Category = 'general';
        }
        $Body = PosterPostString ('body', '');
        $Comments = PosterPostString ('comments', $CommentsDefault);
        $Trackbacks = PosterPostString ('trackbacks', $TrackbacksDefault);

        if (isset ($_POST['edit_timestamp'])) {
          $Candidate = PosterPostString ('timestamp', '');
          if (PosterValidateId ($Candidate) &&
              ($Candidate === $Query || !is_dir ($BlogRoot . $DataDir . $Candidate))) {
            $PostId = $Candidate;
          }
        }

        if (strcmp ($PostId, $Query) !== 0) {
          rename ($BlogRoot . $DataDir . $Query, $BlogRoot . $DataDir . $PostId);
        }

        if (isset ($_POST['preserve_linebreaks'])) {
          $Body = str_replace (array ("\r\n", "\r"), "<br />\n", $Body);
        }
        else {
          $Body = str_replace (array ("\r\n", "\r"), "\n", $Body);
        }
        $Body = PurgeNewline ($Body);

        $Body = preg_replace ('/^(AUTHOR: |CATEGORY: |TITLE: )/m', ' $1', $Body);

        if (!strcmp ($Comments, 'Enabled')) {
          if (file_exists ($BlogRoot . $DataDir . $PostId . '/comments/disabled')) {
            unlink ($BlogRoot . $DataDir . $PostId . '/comments/disabled');
          }
        }
        else {
          if (!file_exists ($BlogRoot . $DataDir . $PostId . '/comments/disabled')) {
            touch ($BlogRoot . $DataDir . $PostId . '/comments/disabled');
          }
        }

        if (!strcmp ($Trackbacks, 'Enabled')) {
          if (file_exists ($BlogRoot . $DataDir . $PostId . '/trackbacks/disabled')) {
            unlink ($BlogRoot . $DataDir . $PostId . '/trackbacks/disabled');
          }
        }
        else {
          if (!file_exists ($BlogRoot . $DataDir . $PostId . '/trackbacks/disabled')) {
            touch ($BlogRoot . $DataDir . $PostId . '/trackbacks/disabled');
          }
        }

        $File = 'AUTHOR: ' . $AuthorLogin . "\n" .
                'CATEGORY: ' . $Category . "\n" .
                'TITLE: ' . $Title . "\n" .
                $Body . "\n";

        LockedFileWrite ($BlogRoot . $DataDir . $PostId . '/post', $File);
        PosterInvalidateIndex ();

        ob_end_clean ();
        header ('Location: show.php');
        exit;
      }
    }
    else if (!strcmp ($Context, 'user')) {
      if (isset ($Users[$Query]) && ((UserCan ('edit_user')) || (!strcmp ($Query, $UserLogin)))) {
        $User = $Users[$Query];

        $CurrentPassword = PosterPostString ('current_password', '');
        $NewPassword = PosterPostString ('password', '');
        $ConfirmPassword = PosterPostString ('confirm_password', '');

        if ($NewPassword !== '') {
          if (!PosterVerifyPassword ($CurrentPassword, $User['password'])) {
            $ActionError = 'Current password is incorrect.';
          }
          else if (!hash_equals ($NewPassword, $ConfirmPassword)) {
            $ActionError = 'New password and confirmation do not match.';
          }
          else {
            $User['password'] = PosterHashPassword ($NewPassword);
          }
        }

        if ($ActionError === '') {
          if (isset ($_POST['name'])) {
            $User['name'] = PosterStripControlChars (PosterPostString ('name', $User['name']));
          }
          if (isset ($_POST['link'])) {
            $User['link'] = PosterStripControlChars (PosterPostString ('link', $User['link']));
          }

          /* A user can't edit their own permissions or anonymous permissions */
          if (strcmp ($User['login'], $UserLogin) !== 0 && strcmp ($User['login'], 'anonymous') !== 0) {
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
            $User['perms'] = $Perms;
          }

          $Users[$Query] = $User;
          WriteUsers ();

          if ($User['login'] === $UserLogin) {
            $_SESSION[$BlogUrl]['pw_fingerprint'] = hash ('sha256', $User['password']);
            session_write_close ();
          }

          ob_end_clean ();
          header ('Location: users.php');
          exit;
        }
      }
    }
    else if (!strcmp ($Context, 'category')) {
      if (isset ($Categories[$Query]) && UserCan ('edit_category')) {
        $Category = $Categories[$Query];
        if (isset ($_POST['long'])) {
          $Category['long'] = PosterStripControlChars (PosterPostString ('long', $Category['long']));
        }
        $Categories[$Query] = $Category;
        WriteCategories ();
        PosterInvalidateIndex ();

        ob_end_clean ();
        header ('Location: categories.php');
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
    echo '<p><strong>Invalid CSRF token. Changes were not saved.</strong></p>' . "\n";
  }
  else if ($ActionError !== '') {
    echo '<p><strong>' . PosterEscapeHtml ($ActionError) . '</strong></p>' . "\n";
  }

  /* We are editing a post */
  if (!strcmp ($Context, 'post')) {
    $PostId = $Query;
    $Post = ParsePost ($PostId);

    if ($Post != NULL) {
      if ((UserCan ('edit_post')) || (!strcmp ($Post['author'], $UserLogin))) {
        echo ' <form method="post" action="edit.php?post=' . rawurlencode ($PostId) . '"><div>
' . PosterCsrfField () . '
<fieldset>
<legend><strong>Content</strong></legend>
<table style="width: 100%; border: 0">
<tr><td style="width: 30%">
<label for="title">Title</label>
</td><td style="width: 70%">
<input id="title" name="title" type="text" value="' . PosterEscapeHtml ($Post['title']) . '" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="category">Category</label>
</td><td style="width: 70%">
<select id="category" name="category" style="width: 100%">' . "\n";

        foreach ($Categories as $Category) {
          echo '<option value="' . PosterEscapeHtml ($Category['short']) . '"';
          if (!strcmp ($Category['short'], $Post['category'])) {
            echo ' selected="selected"';
          }
          echo '>' . PosterEscapeHtml ($Category['long']) . '</option>' . "\n";
        }
        echo '</select>
</td></tr>
<tr><td style="width: 30%; vertical-align: top">
<label for="body">Body</label>
</td><td style="width: 70%">
<textarea id="body" name="body" cols="50" rows="10" style="width: 100%">' . PosterEscapeHtml ($Post['body']) . '</textarea>
</td></tr>
<tr><td style="width: 30%">
&nbsp;
</td><td style="width: 70%">
<label for="preserve_linebreaks">Preserve linebreaks?</label>
<input type="checkbox" name="preserve_linebreaks" id="preserve_linebreaks" />
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Save post" />
</td><td style="width: 70%">
&nbsp;
</td></tr>
</table>
</fieldset>

<fieldset>
<legend><strong>Options</strong></legend>
<table style="width: 100%; border: 0">
<tr><td style="width: 30%">
<label for="timestamp">Timestamp</label>
</td><td style="width: 70%">
<input id="timestamp" name="timestamp" type="text" value="' . PosterEscapeHtml ($PostId) . '" />
<label for="edit_timestamp">Edit timestamp?</label>
<input id="edit_timestamp" name="edit_timestamp" type="checkbox" />
</td></tr>
<tr><td style="width: 30%">
<label for="comments">Comments</label>
</td><td style="width: 70%">
<select id="comments" name="comments">
<option value="Enabled"';
        if (CommentsEnabled ($PostId)) {
          echo ' selected="selected"';
        }
        echo '>Enabled</option>
<option value="Disabled"';
        if (!CommentsEnabled ($PostId)) {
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
        if (TrackbacksEnabled ($PostId)) {
          echo ' selected="selected"';
        }
        echo '>Enabled</option>
<option value="Disabled"';
        if (!TrackbacksEnabled ($PostId)) {
          echo ' selected="selected"';
        }
        echo '>Disabled</option>
</select>
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Save post" />
</td><td style="width: 70%">
&nbsp;
</td></tr>
</table>
</fieldset>
      </div></form>' . "\n";
      }
      else {
        echo '<p>You are not allowed to edit this post.</p>' . "\n";
      }
    }
    else {
      echo '<p>The post doesn\'t exist.</p>' . "\n";
    }
  }

  /* We are editing a user */
  else if (!strcmp ($Context, 'user')) {
    if (isset ($Users[$Query])) {
      if ((UserCan ('edit_user')) || (!strcmp ($Query, $UserLogin))) {
        $User = $Users[$Query];
        $Perms = $User['perms'];

        echo '<form method="post" action="edit.php?user=' . rawurlencode ($User['login']) . '"><div>
' . PosterCsrfField () . '
<fieldset>
<legend><strong>User info</strong></legend>
<table style="width: 100%; border: 0px">
<tr><td style="width: 30%">
Login
</td><td style="width: 70%">
<input type="text" name="login" id="login" value="' . PosterEscapeHtml ($User['login']) . '" disabled="disabled" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="name">Name</label>
</td><td style="width: 70%">
<input type="text" id="name" name="name" value="' . PosterEscapeHtml ($User['name']) . '" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="link">Link</label>
</td><td style="width: 70%">
<input type="text" id="link" name="link" value="' . PosterEscapeHtml ($User['link']) . '" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Save user" />
</td></tr>
</table>
</fieldset>' . "\n";

        if ((strcmp ($User['login'], $UserLogin)) && (strcmp ($User['login'], 'anonymous'))) {
          echo '<fieldset>
<legend><strong>Permissions</strong></legend>
<table style="width: 100%; border: 0px">
<tr><td style="width: 30%">
Posts
</td><td style="width: 20%">
<label for="create_post">Create</label>
<input type="checkbox" id="create_post" name="create_post" ';
          if (($Perms[0] == 4) || ($Perms[0] == 5) || ($Perms[0] == 6) || ($Perms[0] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td><td style="width: 20%">
<label for="edit_post">Edit</label>
<input type="checkbox" id="edit_post" name="edit_post" ';
          if (($Perms[0] == 2) || ($Perms[0] == 3) || ($Perms[0] == 6) || ($Perms[0] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td><td style="width: 20%">
<label for="delete_post">Delete</label>
<input type="checkbox" id="delete_post" name="delete_post" ';
          if (($Perms[0] == 1) || ($Perms[0] == 3) || ($Perms[0] == 5) || ($Perms[0] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td></tr>
<tr><td style="width: 30%">
Comments
</td><td style="width: 20%">
</td><td style="width: 20%">
</td><td style="width: 20%">
<label for="delete_comment">Delete</label>
<input type="checkbox" id="delete_comment" name="delete_comment" ';
          if (($Perms[1] == 1) || ($Perms[1] == 3) || ($Perms[1] == 5) || ($Perms[1] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td></tr>
<tr><td style="width: 30%">
Trackbacks
</td><td style="width: 20%">
</td><td style="width: 20%">
</td><td style="width: 20%">
<label for="delete_trackback">Delete</label>
<input type="checkbox" id="delete_trackback" name="delete_trackback" ';
          if (($Perms[2] == 1) || ($Perms[2] == 3) || ($Perms[2] == 5) || ($Perms[2] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td></tr>
<tr><td style="width: 30%">
Categories
</td><td style="width: 20%">
<label for="create_category">Create</label>
<input type="checkbox" id="create_category" name="create_category" ';
          if (($Perms[3] == 4) || ($Perms[3] == 5) || ($Perms[3] == 6) || ($Perms[3] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td><td style="width: 20%">
<label for="edit_category">Edit</label>
<input type="checkbox" id="edit_category" name="edit_category" ';
          if (($Perms[3] == 2) || ($Perms[3] == 3) || ($Perms[3] == 6) || ($Perms[3] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td><td style="width: 20%">
<label for="delete_category">Delete</label>
<input type="checkbox" id="delete_category" name="delete_category" ';
          if (($Perms[3] == 1) || ($Perms[3] == 3) || ($Perms[3] == 5) || ($Perms[3] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td></tr>
<tr><td style="width: 30%">
Users
</td><td style="width: 20%">
<label for="create_user">Create</label>
<input type="checkbox" id="create_user" name="create_user" ';
          if (($Perms[4] == 4) || ($Perms[4] == 5) || ($Perms[4] == 6) || ($Perms[4] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td><td style="width: 20%">
<label for="edit_user">Edit</label>
<input type="checkbox" id="edit_user" name="edit_user" ';
          if (($Perms[4] == 2) || ($Perms[4] == 3) || ($Perms[4] == 6) || ($Perms[4] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td><td style="width: 20%">
<label for="delete_user">Delete</label>
<input type="checkbox" id="delete_user" name="delete_user" ';
          if (($Perms[4] == 1) || ($Perms[4] == 3) || ($Perms[4] == 5) || ($Perms[4] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td></tr>
<tr><td style="width: 30%">
Configuration
</td><td style="width: 20%">
</td><td style="width: 20%">
<label for="edit_configuration">Edit</label>
<input type="checkbox" id="edit_configuration" name="edit_configuration" ';
          if (($Perms[6] == 2) || ($Perms[6] == 3) || ($Perms[6] == 6) || ($Perms[6] == 7)) {
            echo 'checked="checked" ';
          }
          echo '/>
</td><td style="width: 20%">
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Save user" />
</td></tr>
</table>
</fieldset>' . "\n";
        }

        if (strcmp ($User['login'], 'anonymous')) {
          echo '<fieldset>
<legend><strong>Change password</strong></legend>
<table style="width: 100%; border: 0px">
<tr><td style="width: 30%">
<label for="current_password">Current password</label>
</td><td style="width: 70%">
<input type="password" id="current_password" name="current_password" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="password">New password</label>
</td><td style="width: 70%">
<input type="password" id="password" name="password" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="confirm_password">Confirm new password</label>
</td><td style="width: 70%">
<input type="password" id="confirm_password" name="confirm_password" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Save user" />
</td><td style="width: 70%">
&nbsp;
</td></tr>
</table>
</fieldset>' . "\n";
        }

        echo '</div></form>' . "\n";
      }
      else {
        echo '<p>You are not allowed to edit this user.</p>' . "\n";
      }
    }
    else {
      echo '<p>The user doesn\'t exist.</p>' . "\n";
    }
  }

  /* We are editing a category */
  else if (!strcmp ($Context, 'category')) {
    if (isset ($Categories[$Query])) {
      if (UserCan ('edit_category')) {
        $Category = $Categories[$Query];
        echo '<form method="post" action="edit.php?category=' . rawurlencode ($Query) . '"><div>
' . PosterCsrfField () . '
<fieldset>
<legend><strong>Category info</strong></legend>
<table style="width: 100%; border: 0">
<tr><td style="width: 30%">
<label for="short">Short name</label>
</td><td style="width: 70%">
<input type="text" id="short" name="short" value="' . PosterEscapeHtml ($Category['short']) . '" disabled="disabled" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<label for="long">Long name</label>
</td><td style="width: 70%">
<input type="text" id="long" name="long" value="' . PosterEscapeHtml ($Category['long']) . '" style="width: 100%" />
</td></tr>
<tr><td style="width: 30%">
<input type="submit" value="Save category" />
</td><td style="width: 70%">
&nbsp;
</td></tr>
</table>
</fieldset>
</div></form>' . "\n";
      }
      else {
        echo '<p>You are not allowed to edit this category.</p>' . "\n";
      }
    }
    else {
      echo '<p>The category doesn\'t exist.</p>' . "\n";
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
