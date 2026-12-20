        <item>
            <title><![CDATA[<$PostTitle$>]]></title>
            <description><?php
  echo '<![CDATA[';
  $PostDescription = trim (preg_replace ('/\s+/', ' ', strip_tags ($PostBody)));
  echo PosterEscapeCdata ($PostDescription);
  echo ']]>';
?></description>
            <content:encoded><![CDATA[<$PostBody$>]]></content:encoded>
            <pubDate><?php
  echo date ('r', mktime ((int) $PostHour, (int) $PostMinute, (int) $PostSecond, (int) $PostMonth, (int) $PostDay, (int) $PostYear));
    ?></pubDate>
            <dc:creator><$PostAuthorName$> (<$PostAuthorLink$>)</dc:creator>
            <category domain="<$PostCategoryPermalink$>"><$PostCategory$></category>
            <guid isPermaLink="true"><$PostPermalink$></guid>
            <link><$PostPermalink$></link>
            <comments><$PostComments$></comments>
        </item>
