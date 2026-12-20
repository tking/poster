        <item>
            <title><![CDATA[<$PostTitle$>]]></title>
            <description><?php
  echo '<![CDATA[';
  $PostDescription = preg_replace ('/<(.*?)>/', ' ', $PostBody);
  $PostDescription = str_replace ('  ', ' ', $PostDescription);
  $PostDescription = str_replace (' .', '.', $PostDescription);
  $PostDescription = str_replace ('&', '&amp;', $PostDescription);
  echo $PostDescription;
  echo ']]>';
?></description>
            <content:encoded><![CDATA[<$PostBody$>]]></content:encoded>
            <pubDate><?php
  echo date ('r', mktime ($PostHour, $PostMinute, $PostSecond, $PostMonth, $PostDay, $PostYear));
    ?></pubDate>
            <dc:creator><$PostAuthorName$> (<$PostAuthorLink$>)</dc:creator>
            <category domain="<$PostCategoryPermalink$>"><$PostCategory$></category>
            <guid isPermaLink="true"><$PostPermalink$></guid>
            <link><$PostPermalink$></link>
            <comments><$PostComments$></comments>
        </item>
