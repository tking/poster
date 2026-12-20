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

  function ShowPost ($PostId)
  {
    global $BlogRoot, $TemplateDir, $Users, $Categories;

    $Post = ParsePost ($PostId);
    if ($Post === NULL) {
      return;
    }

    $IsRss = ($TemplateDir === 'feed/rss/');

    $PostCommentsNumber = GetCommentsNumber ($PostId);
    $PostTrackbacksNumber = GetTrackbacksNumber ($PostId);

    $PostYear = substr ($PostId, 0, 4);
    $PostMonth = substr ($PostId, 4, 2);
    $PostDay = substr ($PostId, 6, 2);
    $PostHour = substr ($PostId, 8, 2);
    $PostMinute = substr ($PostId, 10, 2);
    $PostSecond = substr ($PostId, 12, 2);

    $AuthorKey = $Post['author'];
    if (isset ($Users[$AuthorKey])) {
      $Author = $Users[$AuthorKey];
    }
    else {
      $Author = array (
        'login' => $AuthorKey,
        'name'  => $AuthorKey !== '' ? $AuthorKey : 'anonymous',
        'link'  => '',
      );
    }

    $PostAuthorLogin = PosterEscapeHtml ($Author['login']);
    $PostAuthorName = PosterEscapeHtml ($Author['name']);
    $PostAuthorLink = PosterEscapeHtml (PosterSanitizeUrl ($Author['link'], true));
    $PostAuthorPermalink = CreateBlogLink ('author=' . rawurlencode ($Author['login']));

    $CatKey = $Post['category'];
    $PostCategoryShort = PosterEscapeHtml ($CatKey);
    $PostCategoryLabel = $CatKey;
    if (isset ($Categories[$CatKey])) {
      $PostCategoryShort = PosterEscapeHtml ($Categories[$CatKey]['short']);
      if ($Categories[$CatKey]['long'] !== '') {
        $PostCategoryLabel = $Categories[$CatKey]['long'];
      }
    }
    $PostCategory = PosterEscapeHtml ($PostCategoryLabel);
    $PostCategoryPermalink = CreateBlogLink ('category=' . rawurlencode ($CatKey));

    $PostPermalink = CreateBlogLink ('post=' . $PostId);
    $PostComments = CreateBlogLink ('comment=' . $PostId);
    $PostTrackbacks = CreateBlogLink ('trackback=' . $PostId);

    $PostTitle = $IsRss ? PosterEscapeCdata ($Post['title']) : PosterEscapeHtml ($Post['title']);
    $PostBody = $IsRss ? PosterEscapeCdata ($Post['body']) : $Post['body'];

    $V = array (
      'p.id'        => $PostId,
      'p.c_num'     => $PostCommentsNumber,
      'p.t_num'     => $PostTrackbacksNumber,
      'p.year'      => $PostYear,
      'p.month'     => $PostMonth,
      'p.day'       => $PostDay,
      'p.hour'      => $PostHour,
      'p.min'       => $PostMinute,
      'p.sec'       => $PostSecond,
      'p.a_name'    => $PostAuthorName,
      'p.a_link'    => $PostAuthorLink,
      'p.a_plink'   => $PostAuthorPermalink,
      'p.cat'       => $PostCategory,
      'p.cat_plink' => $PostCategoryPermalink,
      'p.plink'     => $PostPermalink,
      'p.c'         => $PostComments,
      'p.t'         => $PostTrackbacks,
      'p.title'     => $PostTitle,
      'p.body'      => $PostBody,
    );

    ob_start ();
    include ($BlogRoot . $TemplateDir . 'post.php');
    $Rendered = ob_get_contents ();
    ob_end_clean ();
    echo TagsReplace ($Rendered, $V);
  }
?>
