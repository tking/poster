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

  /**
   * Normalize and validate a Poster configuration array, then safely write config.php
   * using var_export() so arbitrary PHP code injection is impossible.
   */
  function PosterWriteConfig ($Input, $Path)
  {
    $PostsNumber = isset ($Input['posts_number']) ? (int) $Input['posts_number'] : 5;
    if ($PostsNumber < 1) {
      $PostsNumber = 1;
    }

    $PostsOrder = (isset ($Input['posts_order']) && $Input['posts_order'] === 'Chronological')
      ? 'Chronological'
      : 'Reverse';

    $CommentsOrder = (isset ($Input['comments_order']) && $Input['comments_order'] === 'Reverse')
      ? 'Reverse'
      : 'Chronological';

    $TrackbacksOrder = (isset ($Input['trackbacks_order']) && $Input['trackbacks_order'] === 'Reverse')
      ? 'Reverse'
      : 'Chronological';

    $CommentsDefault = (isset ($Input['comments_default']) && $Input['comments_default'] === 'Disabled')
      ? 'Disabled'
      : 'Enabled';

    $TrackbacksDefault = (isset ($Input['trackbacks_default']) && $Input['trackbacks_default'] === 'Disabled')
      ? 'Disabled'
      : 'Enabled';

    $BlacklistFilter = (isset ($Input['blacklist_filter']) && $Input['blacklist_filter'] === 'Enabled')
      ? 'Enabled'
      : 'Disabled';

    $CaptchaFilter = (isset ($Input['captcha_filter']) && $Input['captcha_filter'] === 'Enabled')
      ? 'Enabled'
      : 'Disabled';

    $ColorOrDefault = function ($Key, $Default) use ($Input) {
      if (isset ($Input[$Key]) && is_string ($Input[$Key]) &&
          preg_match ('/^#[0-9a-fA-F]{6}$/', $Input[$Key]) === 1) {
        return strtolower ($Input[$Key]);
      }
      return $Default;
    };

    $DataDir = isset ($Input['data_dir']) ? PosterStripControlChars ((string) $Input['data_dir']) : 'data/';
    $DataDir = trim ($DataDir);
    if ($DataDir === '' || strpos ($DataDir, '..') !== false || $DataDir[0] === '/') {
      $DataDir = 'data/';
    }
    if (substr ($DataDir, -1) !== '/') {
      $DataDir .= '/';
    }

    $TimeOffsetInt = isset ($Input['time_offset']) && is_numeric ($Input['time_offset'])
      ? (int) $Input['time_offset']
      : 0;
    if ($TimeOffsetInt < -24 || $TimeOffsetInt > 24) {
      $TimeOffsetInt = 0;
    }
    $TimeOffset = ($TimeOffsetInt >= 0 ? '+' : '') . (string) $TimeOffsetInt;

    $Debug = (isset ($Input['debug']) && (int) $Input['debug'] === 1) ? 1 : 0;

    $SecretKey = isset ($Input['captcha_secret_key']) && is_string ($Input['captcha_secret_key']) &&
                 $Input['captcha_secret_key'] !== ''
      ? PosterStripControlChars ($Input['captcha_secret_key'])
      : RandomString (32);

    $BlogTitle = PosterStripControlChars (isset ($Input['blog_title']) ? (string) $Input['blog_title'] : 'My blog');
    $BlogDescription = PosterStripControlChars (isset ($Input['blog_description']) ? (string) $Input['blog_description'] : 'A short description of my blog');
    $BlogUrl = PosterStripControlChars (isset ($Input['blog_url']) ? (string) $Input['blog_url'] : 'index.php');
    $BlogLanguage = PosterStripControlChars (isset ($Input['blog_language']) ? (string) $Input['blog_language'] : 'en');
    $AllowedTags = PosterStripControlChars (isset ($Input['allowed_tags']) ? (string) $Input['allowed_tags'] : '<br>,<a>,<b>,<i>,<strong>,<em>,<img>,<span>');

    $Lines = array (
      '<?php',
      '  $BlogTitle = ' . var_export ($BlogTitle, true) . ';',
      '  $BlogDescription = ' . var_export ($BlogDescription, true) . ';',
      '  $BlogUrl = ' . var_export ($BlogUrl, true) . ';',
      '  $BlogLanguage = ' . var_export ($BlogLanguage, true) . ';',
      '  $PostsNumber = ' . $PostsNumber . ';',
      '  $PostsOrder = ' . var_export ($PostsOrder, true) . ';',
      '  $CommentsOrder = ' . var_export ($CommentsOrder, true) . ';',
      '  $TrackbacksOrder = ' . var_export ($TrackbacksOrder, true) . ';',
      '  $CommentsDefault = ' . var_export ($CommentsDefault, true) . ';',
      '  $TrackbacksDefault = ' . var_export ($TrackbacksDefault, true) . ';',
      '  $BlacklistFilter = ' . var_export ($BlacklistFilter, true) . ';',
      '  $CaptchaFilter = ' . var_export ($CaptchaFilter, true) . ';',
      '  $CaptchaSecretKey = ' . var_export ($SecretKey, true) . ';',
      '  $CaptchaBackgroundColor = ' . var_export ($ColorOrDefault ('captcha_background_color', '#ffffff'), true) . ';',
      '  $CaptchaTextColor = ' . var_export ($ColorOrDefault ('captcha_text_color', '#bab5b5'), true) . ';',
      '  $CaptchaSpiralColor = ' . var_export ($ColorOrDefault ('captcha_spiral_color', '#abcdef'), true) . ';',
      '  $CaptchaOutlineColor = ' . var_export ($ColorOrDefault ('captcha_outline_color', '#000000'), true) . ';',
      '  $AllowedTags = ' . var_export ($AllowedTags, true) . ';',
      '  $DataDir = ' . var_export ($DataDir, true) . ';',
      '  $TimeOffset = ' . var_export ($TimeOffset, true) . ';',
      '  $Debug = ' . $Debug . ';',
      '?>',
    );

    return LockedFileWrite ($Path, implode ("\n", $Lines) . "\n");
  }
?>
