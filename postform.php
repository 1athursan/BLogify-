<?php
// The form shared by createpost.php and updatepost.php, with a cover beside it
// that app.js keeps up to date while you type.
// Expects: $post (title, content, category_id, image), $categories,
// $message, $submitLabel, $busyLabel, $doneLabel.
$photo = image_url($post['image']);
?>
<div class="write">

<form method="POST" enctype="multipart/form-data" class="post-form page" data-busy="<?php echo e($busyLabel); ?>" data-done="<?php echo e($doneLabel); ?>">

    <?php echo csrf_field(); ?>

    <div class="form-error" aria-live="assertive"><?php show_message($message, "error"); ?></div>

    <?php if (!$categories) { ?>
        <p class="message error">There are no categories yet, and every post needs one. Ask the site's admin to add the first.</p>
    <?php } ?>

    <label for="title">Title</label>
    <input type="text" name="title" id="title" class="title-input" value="<?php echo e($post['title']); ?>" maxlength="255" required>

    <label for="category_id">Category</label>
    <select name="category_id" id="category_id" required>
        <option value="" data-cover="cover-none">Choose a category</option>
        <?php foreach ($categories as $category) { ?>
            <option value="<?php echo (int)$category['id']; ?>" data-cover="<?php echo cover_class($conn, $category['id']); ?>" <?php echo $category['id'] == $post['category_id'] ? 'selected' : ''; ?>><?php echo e($category['name']); ?></option>
        <?php } ?>
    </select>

    <label for="content">Post</label>
    <textarea name="content" id="content" class="ruled" rows="14" required><?php echo e($post['content']); ?></textarea>

    <label for="image"><?php echo $photo === "" ? 'Image (optional)' : 'Replace image (optional)'; ?></label>
    <input type="file" name="image" id="image" accept=".jpg,.jpeg,.png,.gif" aria-describedby="image-hint">
    <p class="hint" id="image-hint">JPG, PNG or GIF, up to 4 MB.</p>

    <div class="actions">
        <button class="btn progress-btn" type="submit" name="submit" value="1"><span class="bar"></span><span class="label" aria-live="polite"><?php echo e($submitLabel); ?></span></button>
        <a href="dashboard.php">Cancel</a>
    </div>

</form>

<div class="preview" aria-hidden="true">
    <div class="book <?php echo cover_class($conn, $post['category_id']); ?>" id="preview-book">
        <div class="cover<?php echo $photo !== "" ? ' with-photo' : ''; ?>" id="preview-cover" data-size="<?php echo title_size($post['title']); ?>">
            <img class="cover-photo" id="preview-photo" src="<?php echo e($photo !== "" ? $photo : 'data:,'); ?>" alt=""<?php echo $photo === "" ? ' hidden' : ''; ?>>
            <div class="cover-text"><p class="cover-title" id="preview-title"><?php echo e($post['title'] !== "" ? $post['title'] : 'Your title here'); ?></p></div>
            <div class="cover-foot"><p><strong><?php echo e($_SESSION['user_name']); ?></strong><br><span id="preview-category"></span></p></div>
        </div>
    </div>
    <p>How it will look on the home page</p>
</div>

</div>
