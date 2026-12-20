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

  function ShowComments ($PostId)
  {
    global $BlogRoot, $TemplateDir, $Users, $Comments, $AllowedTags;

    if (isset ($Comments[$PostId]) && is_array ($Comments[$PostId])) {
      $PostComments = $Comments[$PostId];
      unset ($PostComments['post_id']);
      $PostComments = array_values ($PostComments);
    }
    else {
      $PostComments = ReadPostComments ($PostId);
    }

    $PostPermalink = CreateBlogLink ('comment=' . $PostId);
    $Total = count ($PostComments);

    for ($i = 0; $i < $Total; $i++) {
      $CommentAuthorLogin = '';
      $CommentId = $PostComments[$i];

      $CommentYear = substr ($CommentId, 0, 4);
      $CommentMonth = substr ($CommentId, 4, 2);
      $CommentDay = substr ($CommentId, 6, 2);
      $CommentHour = substr ($CommentId, 8, 2);
      $CommentMinute = substr ($CommentId, 10, 2);
      $CommentSecond = substr ($CommentId, 12, 2);
      $CommentPermalink = $PostPermalink . '#_' . $CommentId;

      $Comment = ParseComment ($PostId, $CommentId);
      if ($Comment === NULL) {
        continue;
      }

      $RawAuthor = $Comment['author'];
      $CommentBody = PosterSanitizeHtml ($Comment['body'], $AllowedTags ?? '');
      if (stripos ($CommentBody, '<br') === false && stripos ($CommentBody, '<p') === false) {
        $CommentBody = nl2br ($CommentBody);
      }

      if (isset ($Users[$RawAuthor])) {
        $CommentAuthorLogin = $RawAuthor;
        $User = $Users[$RawAuthor];
        $CommentAuthorName = $User['name'];
        $CommentAuthorLink = $User['link'];
        $CommentAuthorPermalink = CreateBlogLink ('author=' . rawurlencode ($User['login']));
      }
      else {
        $Parts = preg_split ('/(?<!\\\\)(?:\\\\\\\\)*\K:/', $RawAuthor, 2);
        $Unescape = array ('\\:' => ':', '\\\\' => '\\');
        $CommentAuthorName = strtr ($Parts[0], $Unescape);
        $CommentAuthorLink = isset ($Parts[1]) ? strtr ($Parts[1], $Unescape) : '';
        $CommentAuthorPermalink = $CommentPermalink;
      }

      $SafeLink = PosterSanitizeUrl ($CommentAuthorLink, true);
      if ($SafeLink === '') {
        $SafeLink = $CommentPermalink;
      }

      $V = array (
        'p.id'      => $PostId,
        'p.plink'   => $PostPermalink,
        'c.id'      => $CommentId,
        'c.year'    => $CommentYear,
        'c.month'   => $CommentMonth,
        'c.day'     => $CommentDay,
        'c.hour'    => $CommentHour,
        'c.min'     => $CommentMinute,
        'c.sec'     => $CommentSecond,
        'c.plink'   => $CommentPermalink,
        'c.a_name'  => PosterEscapeHtml ($CommentAuthorName),
        'c.a_link'  => PosterEscapeHtml ($SafeLink),
        'c.a_plink' => $CommentAuthorPermalink,
        'c.body'    => $CommentBody,
      );

      ob_start ();
      include ($BlogRoot . $TemplateDir . 'comment.php');
      $Rendered = ob_get_contents ();
      ob_end_clean ();
      echo TagsReplace ($Rendered, $V);

      if ($i < ($Total - 1)) {
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'comment-comment_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        echo TagsReplace ($Spacer, NULL);
      }
    }
  }
?>
