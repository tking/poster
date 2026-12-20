<form class="comment-form" method="post" action="<$CommentFormAction$>">
    <div class="form-row">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="<$UserName$>" autocomplete="name" />
    </div>
    <div class="form-row">
        <label for="link">Website</label>
        <input type="url" id="link" name="link" value="<$UserLink$>" autocomplete="url" />
    </div>
    <div class="form-row">
        <label for="body">Comment</label>
        <textarea id="body" name="body" rows="7" cols="50" required="required"></textarea>
    </div>
<$CaptchaForm$>
    <div class="form-actions">
        <input type="hidden" name="preserve_linebreaks" value="on" />
        <button type="submit">Post comment</button>
    </div>
</form>
