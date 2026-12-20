<form class="comment-form" method="post" action="<$CommentFormAction$>">
    <div class="form-grid">
        <div class="form-row">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="<$UserName$>" placeholder="Your name" autocomplete="name" />
        </div>
        <div class="form-row">
            <label for="link">Website <span class="field-hint">(optional)</span></label>
            <input type="url" id="link" name="link" value="<$UserLink$>" placeholder="https://example.com" autocomplete="url" />
        </div>
    </div>
    <div class="form-row">
        <label for="body">Comment <span class="required-mark" aria-hidden="true">*</span></label>
        <textarea id="body" name="body" rows="6" cols="50" placeholder="Share your thoughts..." required="required"></textarea>
    </div>
<$CaptchaForm$>
    <div class="form-actions">
        <input type="hidden" name="preserve_linebreaks" value="on" />
        <button type="submit">Post comment</button>
    </div>
</form>
