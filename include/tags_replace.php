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

  function TagsReplace ($Code, $V)
  {
    global $BlogRoot, $TemplateDir, $UserName, $UserLink;
    global $BlogUrl, $BlogTitle, $BlogDescription, $BlogLanguage;
    global $PostsCount, $CommentsCount, $TrackbacksCount, $PagesCount;
    global $PreviousPage, $NextPage, $FirstPage, $LastPage;
    global $ModuleName, $PosterVersion, $CaptchaFilter;

    $Code = (string) $Code;
    $IsRss = ($TemplateDir === 'feed/rss/');

    if (!is_array ($V)) {
      $V = array ();
    }

    if (strpos ($Code, '<$CommentsCount$>') !== false && !isset ($CommentsCount)) {
      $Index = PosterLoadIndex ();
      $TotalComments = 0;
      foreach ($Index['posts'] as $Meta) {
        $TotalComments += (int) $Meta['comments'];
      }
      $CommentsCount = $TotalComments;
    }

    if (strpos ($Code, '<$TrackbacksCount$>') !== false && !isset ($TrackbacksCount)) {
      $Index = PosterLoadIndex ();
      $TotalTrackbacks = 0;
      foreach ($Index['posts'] as $Meta) {
        $TotalTrackbacks += (int) $Meta['trackbacks'];
      }
      $TrackbacksCount = $TotalTrackbacks;
    }

    if (strpos ($Code, '<$BlogArchive$>') !== false) {
      $BlogArchiveVal = BlogArchive ();
    }
    if (strpos ($Code, '<$BlogCategories$>') !== false) {
      $BlogCategoriesVal = BlogCategories ();
    }
    if (strpos ($Code, '<$BlogAuthors$>') !== false) {
      $BlogAuthorsVal = BlogAuthors ();
    }

    if (strpos ($Code, '<$CaptchaForm$>') !== false) {
      if (isset ($CaptchaFilter) && strcmp ($CaptchaFilter, 'Enabled') === 0) {
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'captcha_form.php');
        $Form = ob_get_contents ();
        ob_end_clean ();
        $CaptchaFormVal = TagsReplace ($Form, $V);
      }
      else {
        $CaptchaFormVal = '';
      }
    }

    $Replacements = array (
      '<$BlogRoot$>'        => (string) ($BlogRoot ?? './'),
      '<$BlogUrl$>'         => PosterEscapeHtml ($BlogUrl ?? ''),
      '<$BlogTitle$>'       => $IsRss ? PosterEscapeCdata ($BlogTitle ?? '') : PosterEscapeHtml ($BlogTitle ?? ''),
      '<$BlogDescription$>' => $IsRss ? PosterEscapeCdata ($BlogDescription ?? '') : PosterEscapeHtml ($BlogDescription ?? ''),
      '<$BlogLanguage$>'    => PosterEscapeHtml ($BlogLanguage ?? ''),
      '<$UserName$>'        => PosterEscapeHtml ($UserName ?? ''),
      '<$UserLink$>'        => PosterEscapeHtml ($UserLink ?? ''),
      '<$PostsCount$>'      => (string) ($PostsCount ?? 0),
      '<$CommentsCount$>'   => (string) ($CommentsCount ?? 0),
      '<$TrackbacksCount$>' => (string) ($TrackbacksCount ?? 0),
      '<$PagesCount$>'      => (string) ($PagesCount ?? 1),
      '<$ModuleName$>'      => PosterEscapeHtml ($ModuleName ?? ''),
      '<$PosterVersion$>'   => PosterEscapeHtml ($PosterVersion ?? ''),
      '<$PreviousPage$>'    => (string) ($PreviousPage ?? ''),
      '<$NextPage$>'        => (string) ($NextPage ?? ''),
      '<$FirstPage$>'       => (string) ($FirstPage ?? ''),
      '<$LastPage$>'        => (string) ($LastPage ?? ''),
    );

    if (isset ($BlogArchiveVal)) {
      $Replacements['<$BlogArchive$>'] = $BlogArchiveVal;
    }
    if (isset ($BlogCategoriesVal)) {
      $Replacements['<$BlogCategories$>'] = $BlogCategoriesVal;
    }
    if (isset ($BlogAuthorsVal)) {
      $Replacements['<$BlogAuthors$>'] = $BlogAuthorsVal;
    }
    if (isset ($CaptchaFormVal)) {
      $Replacements['<$CaptchaForm$>'] = $CaptchaFormVal;
    }

    $TagMap = array (
      'p.title'          => '<$PostTitle$>',
      'p.body'           => '<$PostBody$>',
      'p.cat'            => '<$PostCategory$>',
      'p.cat_plink'      => '<$PostCategoryPermalink$>',
      'p.plink'          => '<$PostPermalink$>',
      'p.c'              => '<$PostComments$>',
      'p.t'              => '<$PostTrackbacks$>',
      'p.a_name'         => '<$PostAuthorName$>',
      'p.a_link'         => '<$PostAuthorLink$>',
      'p.a_plink'        => '<$PostAuthorPermalink$>',
      'p.year'           => '<$PostYear$>',
      'p.month'          => '<$PostMonth$>',
      'p.day'            => '<$PostDay$>',
      'p.hour'           => '<$PostHour$>',
      'p.min'            => '<$PostMinute$>',
      'p.sec'            => '<$PostSecond$>',
      'p.c_num'          => '<$PostCommentsNumber$>',
      'p.t_num'          => '<$PostTrackbacksNumber$>',
      'p.id'             => '<$PostId$>',
      'c.body'           => '<$CommentBody$>',
      'c.plink'          => array ('<$CommentPermalink$>', '<$CategoryPermalink$>'),
      'c.a_name'         => '<$CommentAuthorName$>',
      'c.a_link'         => '<$CommentAuthorLink$>',
      'c.a_plink'        => '<$CommentAuthorPermalink$>',
      'c.id'             => '<$CommentId$>',
      'c.year'           => '<$CommentYear$>',
      'c.month'          => '<$CommentMonth$>',
      'c.day'            => '<$CommentDay$>',
      'c.hour'           => '<$CommentHour$>',
      'c.min'            => '<$CommentMinute$>',
      'c.sec'            => '<$CommentSecond$>',
      't.title'          => '<$TrackbackTitle$>',
      't.excerpt'        => '<$TrackbackExcerpt$>',
      't.plink'          => '<$TrackbackPermalink$>',
      't.b_name'         => '<$TrackbackBlogName$>',
      't.url'            => '<$TrackbackUrl$>',
      't.id'             => '<$TrackbackId$>',
      't.year'           => '<$TrackbackYear$>',
      't.month'          => '<$TrackbackMonth$>',
      't.day'            => '<$TrackbackDay$>',
      't.hour'           => '<$TrackbackHour$>',
      't.min'            => '<$TrackbackMinute$>',
      't.sec'            => '<$TrackbackSecond$>',
      'a.year'           => '<$ArchiveYear$>',
      'a.month'          => '<$ArchiveMonth$>',
      'a.plink'          => array ('<$ArchivePermalink$>', '<$AuthorPermalink$>'),
      'a.p_num'          => array ('<$ArchivePostsNumber$>', '<$AuthorPostsNumber$>'),
      'c.name'           => '<$CategoryName$>',
      'c.p_num'          => '<$CategoryPostsNumber$>',
      'a.name'           => '<$AuthorName$>',
      'a.link'           => '<$AuthorLink$>',
      'f.captcha_image'  => '<$CaptchaImage$>',
      'f.captcha_secret' => '<$CaptchaSecret$>',
    );

    foreach ($TagMap as $Key => $Tags) {
      if (isset ($V[$Key])) {
        $Value = (string) $V[$Key];
        if (is_array ($Tags)) {
          foreach ($Tags as $Tag) {
            $Replacements[$Tag] = $Value;
          }
        }
        else {
          $Replacements[$Tags] = $Value;
        }
      }
    }

    if (isset ($V['f.action'])) {
      $Replacements['<$CommentFormAction$>'] = (string) $V['f.action'];
      $Replacements['<$TrackbackFormAction$>'] = (string) $V['f.action'];
    }

    return strtr ($Code, $Replacements);
  }
?>
