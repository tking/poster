<?php
  /* Standalone verification suite for Poster 1.1.0 (PHP 8.x, security, performance)
   * Run with: php -d error_reporting=E_ALL tests/run_tests.php
   */

  error_reporting (E_ALL);

  $Passed = 0;
  $Failed = 0;

  function AssertTrue ($Condition, $Label)
  {
    global $Passed, $Failed;
    if ($Condition) {
      $Passed++;
    }
    else {
      $Failed++;
      fwrite (STDERR, "FAIL: $Label\n");
    }
  }

  function AssertSame ($Expected, $Actual, $Label)
  {
    global $Passed, $Failed;
    if ($Expected === $Actual) {
      $Passed++;
    }
    else {
      $Failed++;
      fwrite (STDERR, "FAIL: $Label (expected " . var_export ($Expected, true) .
                      ", got " . var_export ($Actual, true) . ")\n");
    }
  }

  /* Create an isolated temporary blog workspace */
  $TmpRoot = sys_get_temp_dir () . '/poster_test_' . bin2hex (random_bytes (6)) . '/';
  mkdir ($TmpRoot . 'data', 0755, true);

  $BlogRoot = $TmpRoot;
  $RepoRoot = dirname (__DIR__) . '/';
  $TemplateDir = 'template/';

  /* Load includes from repository */
  $PosterVersion = '1.1.0';
  $BlogTitle = 'Test Blog';
  $BlogDescription = 'Test Description';
  $BlogUrl = 'https://example.org/blog/index.php';
  $BlogLanguage = 'en';
  $PostsNumber = 5;
  $PostsOrder = 'Reverse';
  $CommentsOrder = 'Chronological';
  $TrackbacksOrder = 'Chronological';
  $CommentsDefault = 'Enabled';
  $TrackbacksDefault = 'Enabled';
  $BlacklistFilter = 'Enabled';
  $CaptchaFilter = 'Enabled';
  $CaptchaSecretKey = 'test-secret-key-for-unit-tests';
  $CaptchaBackgroundColor = '#ffffff';
  $CaptchaTextColor = '#bab5b5';
  $CaptchaSpiralColor = '#abcdef';
  $CaptchaOutlineColor = '#000000';
  $AllowedTags = '<br>,<a>,<b>,<i>,<strong>,<em>,<img>,<span>';
  $DataDir = 'data/';
  $TimeOffset = '+0';
  $Debug = 1;

  require ($RepoRoot . 'include/security.php');
  require ($RepoRoot . 'include/cache.php');
  require ($RepoRoot . 'include/config_writer.php');
  require ($RepoRoot . 'include/purge_newline.php');
  require ($RepoRoot . 'include/is_number.php');
  require ($RepoRoot . 'include/random_string.php');
  require ($RepoRoot . 'include/is_post.php');
  require ($RepoRoot . 'include/is_comment.php');
  require ($RepoRoot . 'include/is_trackback.php');
  require ($RepoRoot . 'include/read_users.php');
  require ($RepoRoot . 'include/read_categories.php');
  require ($RepoRoot . 'include/read_posts.php');
  require ($RepoRoot . 'include/read_comments.php');
  require ($RepoRoot . 'include/read_trackbacks.php');
  require ($RepoRoot . 'include/write_users.php');
  require ($RepoRoot . 'include/write_categories.php');
  require ($RepoRoot . 'include/get_context.php');
  require ($RepoRoot . 'include/get_query.php');
  require ($RepoRoot . 'include/get_posts_list.php');
  require ($RepoRoot . 'include/get_comments_number.php');
  require ($RepoRoot . 'include/get_trackbacks_number.php');
  require ($RepoRoot . 'include/comments_enabled.php');
  require ($RepoRoot . 'include/trackbacks_enabled.php');
  require ($RepoRoot . 'include/tags_replace.php');
  require ($RepoRoot . 'include/parse_post.php');
  require ($RepoRoot . 'include/parse_comment.php');
  require ($RepoRoot . 'include/parse_trackback.php');
  require ($RepoRoot . 'include/captcha_encrypt.php');
  require ($RepoRoot . 'include/captcha_decrypt.php');
  require ($RepoRoot . 'include/read_blacklist.php');
  require ($RepoRoot . 'include/write_blacklist.php');
  require ($RepoRoot . 'include/time_offset_string.php');
  require ($RepoRoot . 'include/user_info.php');
  require ($RepoRoot . 'include/user_can.php');
  require ($RepoRoot . 'include/remove_future_posts.php');
  require ($RepoRoot . 'include/locked_file_write.php');
  require ($RepoRoot . 'include/create_blog_link.php');
  require ($RepoRoot . 'include/send_ping.php');

  /* 1. Validation & Path Traversal Tests */
  AssertSame (false, IsNumber (''), 'IsNumber rejects empty string');
  AssertSame (true, IsNumber ('20140120082235'), 'IsNumber accepts digits');
  AssertSame (false, IsNumber ('2014abc'), 'IsNumber rejects alphanumeric');
  AssertSame (false, PosterValidateId ('../../etc/passwd'), 'PosterValidateId blocks traversal');
  AssertSame (true, PosterValidateId ('20140120082235'), 'PosterValidateId accepts 14 digits');
  AssertSame (false, PosterValidateSlug ('bad:login'), 'PosterValidateSlug blocks colon');
  AssertSame (false, PosterValidateSlug ('../admin'), 'PosterValidateSlug blocks path traversal');
  AssertSame (true, PosterValidateSlug ('daywalker'), 'PosterValidateSlug accepts valid login');

  /* 2. Password Hashing & Legacy MD5 Migration Tests */
  $Md5Hash = md5 ('s3cr3t!');
  AssertSame (true, PosterVerifyPassword ('s3cr3t!', $Md5Hash), 'Legacy MD5 verifies');
  AssertSame (true, PosterNeedsPasswordRehash ($Md5Hash), 'Legacy MD5 flagged for rehash');
  AssertSame (false, PosterVerifyPassword ('wrong', $Md5Hash), 'Wrong password fails MD5');
  AssertSame (false, PosterVerifyPassword ('anything', '*'), 'Locked account * fails');

  $ModernHash = PosterHashPassword ('s3cr3t!');
  AssertSame (true, PosterVerifyPassword ('s3cr3t!', $ModernHash), 'Modern password_hash verifies');
  AssertSame (false, PosterNeedsPasswordRehash ($ModernHash), 'Modern hash does not need rehash');

  /* 3. Config Writer RCE Prevention Tests */
  $ConfigPath = $TmpRoot . 'config.php';
  $Wrote = PosterWriteConfig (array (
    'blog_title'   => "My 'Blog'; phpinfo(); //",
    'posts_number' => "5; system('id');",
    'debug'        => "1; evil();",
    'data_dir'     => '../../etc/',
    'time_offset'  => '999',
  ), $ConfigPath);
  AssertSame (true, $Wrote, 'PosterWriteConfig writes file');
  $ConfigSrc = file_get_contents ($ConfigPath);
  AssertTrue (strpos ($ConfigSrc, "system('id')") === false, 'Config strips PHP injection in posts_number');
  AssertTrue (strpos ($ConfigSrc, 'evil()') === false, 'Config strips PHP injection in debug');
  AssertTrue (strpos ($ConfigSrc, "\$DataDir = 'data/';") !== false, 'Config blocks traversal in data_dir');
  AssertTrue (strpos ($ConfigSrc, "\$TimeOffset = '+0';") !== false, 'Config clamps invalid time_offset');

  /* 4. HTML/URL XSS Sanitization Tests */
  AssertSame ('', PosterSanitizeUrl ('javascript:alert(1)', false), 'Blocks javascript: URL');
  AssertSame ('', PosterSanitizeUrl ('data:text/html,<script>alert(1)</script>', false), 'Blocks data: URL');
  AssertSame ('https://example.org/a', PosterSanitizeUrl ('https://example.org/a', false), 'Allows https URL');

  $DirtyComment = '<p>Ignore</p><img src="https://example.org/a.png" onerror="alert(1)" /><a href="javascript:alert(1)" onclick="evil()">bad</a><b>ok</b>';
  $CleanComment = PosterSanitizeHtml ($DirtyComment, $AllowedTags);
  AssertTrue (stripos ($CleanComment, 'onerror') === false, 'Strips onerror attribute');
  AssertTrue (stripos ($CleanComment, 'onclick') === false, 'Strips onclick attribute');
  AssertTrue (stripos ($CleanComment, 'javascript:') === false, 'Strips javascript: href');
  AssertTrue (strpos ($CleanComment, '<b>ok</b>') !== false, 'Preserves allowed <b> tag');

  /* 5. CAPTCHA Authenticated Encryption Tests */
  $Token = CaptchaEncrypt ('AbC123');
  AssertSame ('AbC123', CaptchaDecrypt ($Token), 'CAPTCHA roundtrip succeeds');
  $Tampered = substr ($Token, 0, -2) . 'AA';
  AssertSame ('', CaptchaDecrypt ($Tampered), 'Tampered CAPTCHA token rejected');

  /* 6. Post Parsing, Metadata Injection Prevention, and Index Cache Tests */
  $PostId = '20240101120000';
  mkdir ($TmpRoot . 'data/' . $PostId . '/comments', 0755, true);
  mkdir ($TmpRoot . 'data/' . $PostId . '/trackbacks', 0755, true);
  LockedFileWrite (
    $TmpRoot . 'data/' . $PostId . '/post',
    "AUTHOR: daywalker\nCATEGORY: general\nTITLE: Hello\nBody line 1\nAUTHOR: spoofed\n"
  );
  LockedFileWrite (
    $TmpRoot . 'data/' . $PostId . '/comments/20240101120500',
    "AUTHOR: guest:https\\://example.org\nNice post!\nAUTHOR: admin\n"
  );

  $ParsedPost = ParsePost ($PostId);
  AssertSame ('daywalker', $ParsedPost['author'], 'ParsePost stops header parsing at body');
  AssertTrue (strpos ($ParsedPost['body'], 'AUTHOR: spoofed') !== false, 'Body line preserved');

  $ParsedComment = ParseComment ($PostId, '20240101120500');
  AssertSame ('guest:https\\://example.org', $ParsedComment['author'], 'ParseComment ignores body AUTHOR:');

  $Users = ReadUsers ();
  $Categories = ReadCategories ();
  $Posts = ReadPosts ();
  AssertSame (array ($PostId), $Posts, 'ReadPosts finds post via index');
  AssertSame (1, GetCommentsNumber ($PostId), 'GetCommentsNumber counts via index');
  AssertSame (0, GetTrackbacksNumber ($PostId), 'GetTrackbacksNumber counts via index');
  AssertTrue (is_file (PosterGetIndexPath ()), 'Index cache file created');

  /* 7. TagsReplace Single-Pass Safety & ShowPost Escaping */
  $Rendered = TagsReplace ('<$PostTitle$>|<$PostBody$>', array (
    'p.title' => '<$PostBody$>',
    'p.body'  => 'BODY',
  ));
  AssertSame ('<$PostBody$>|BODY', $Rendered, 'TagsReplace avoids double substitution');

  $ArchiveRendered = TagsReplace ('<$ArchivePermalink$>|<$ArchivePostsNumber$>', array (
    'a.year'  => '2024',
    'a.month' => '01',
    'a.plink' => 'https://example.org/blog/index.php?archive=202401',
    'a.p_num' => 3,
  ));
  AssertSame ('https://example.org/blog/index.php?archive=202401|3', $ArchiveRendered, 'Archive tags replace cleanly');

  $CommentRendered = TagsReplace ('<$CommentPermalink$>', array (
    'c.plink' => 'https://example.org/blog/index.php?comment=20240101120000#_20240101120500',
  ));
  AssertSame ('https://example.org/blog/index.php?comment=20240101120000#_20240101120500', $CommentRendered, 'Comment permalink tag replaces cleanly');

  $CategoryRendered = TagsReplace ('<$CategoryPermalink$>', array (
    'c.plink' => 'https://example.org/blog/index.php?category=general',
  ));
  AssertSame ('https://example.org/blog/index.php?category=general', $CategoryRendered, 'Category permalink tag replaces cleanly');

  $AuthorRendered = TagsReplace ('<$AuthorPermalink$>|<$AuthorPostsNumber$>', array (
    'a.plink' => 'https://example.org/blog/index.php?author=daywalker',
    'a.p_num' => 5,
  ));
  AssertSame ('https://example.org/blog/index.php?author=daywalker|5', $AuthorRendered, 'Author tags replace cleanly');

  require ($RepoRoot . 'include/show_post.php');
  LockedFileWrite (
    $TmpRoot . 'data/' . $PostId . '/post',
    "AUTHOR: daywalker\nCATEGORY: general\nTITLE: <script>x</script>\nBody\n"
  );
  mkdir ($TmpRoot . 'template', 0755, true);
  LockedFileWrite ($TmpRoot . 'template/post.php', '<$PostTitle$>|<$PostBody$>');
  ob_start ();
  ShowPost ($PostId);
  $PostOut = ob_get_clean ();
  AssertSame ('&lt;script&gt;x&lt;/script&gt;|Body', $PostOut, 'ShowPost HTML-escapes PostTitle');

  /* 8. SSRF Ping Protection */
  AssertSame (false, SendPing ('http://127.0.0.1/trackback', $PostId, 't', 'e'), 'SendPing blocks loopback IP');
  AssertSame (false, SendPing ('http://169.254.169.254/latest', $PostId, 't', 'e'), 'SendPing blocks link-local IP');
  AssertSame (false, SendPing ('file:///etc/passwd', $PostId, 't', 'e'), 'SendPing blocks file:// scheme');

  /* Cleanup temp workspace */
  $Cleanup = function ($Dir) use (&$Cleanup) {
    foreach (scandir ($Dir) as $Item) {
      if ($Item === '.' || $Item === '..') continue;
      $Path = $Dir . '/' . $Item;
      if (is_dir ($Path)) $Cleanup ($Path);
      else @unlink ($Path);
    }
    @rmdir ($Dir);
  };
  $Cleanup ($TmpRoot);

  echo "Poster test suite: $Passed passed, $Failed failed.\n";
  exit ($Failed > 0 ? 1 : 0);
?>
