<form method ="post" action="<$CommentFormAction$>">
<table style="width: 100%">
<tr><td style="width: 100%">
<input type="text" id="name" name="name" value="<$UserName$>" />
<label for="name">Name</label>
</td></tr>
<tr><td style="width: 100%">
<input type="text" id="link" name="link" value="<$UserLink$>" />
<label for="link">Link</label>
</td></tr>
<tr><td style="width: 100%">
<textarea id="body" name="body" rows="10" cols="50"></textarea>
</td></tr>
<$CaptchaForm$>
<!--
<tr><td style="width: 100%">
<input type="checkbox" id="preserve_linebreaks" name="preserve_linebreaks" checked="checked" />
<label for="preserve_linebreaks">Preserve linebreaks</label>
</td></tr>
-->
<tr><td style="width: 100%">
<input type="hidden" name="preserve_linebreaks" value="on" />
<input type="submit" value="Submit" />
</td></tr>
</table>
</form>
