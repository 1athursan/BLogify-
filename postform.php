<?php
// The form shared by createpost.php and updatepost.php.
// Expects: $post (title, content, category_id, image), $categories,
// $message, $submitLabel.
?>
<?php show_message($message, "error"); ?>

<form method="POST" enctype="multipart/form-data" class="post-form">

    <?php echo csrf_field(); ?>

    <label for="title">Title</label>
    <input type="text" name="title" id="title" class="title-input" value="<?php echo e($post['title']); ?>" maxlength="255" required>

    <label for="content">Post</label>
    <textarea name="content" id="content" class="ruled" rows="14" required><?php echo e($post['content']); ?></textarea>

    <div class="field-row">
        <div>
            <label for="category_id">Category</label>
            <select name="category_id" id="category_id" required>
                <option value="">Choose a category</option>
                <?php foreach ($categories as $category) { ?>
                    <option value="<?php echo (int)$category['id']; ?>" <?php echo $category['id'] == $post['category_id'] ? 'selected' : ''; ?>>
                        <?php echo e($category['name']); ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div>
            <label for="image"><?php echo empty($post['image']) ? 'Image (optional)' : 'Replace image (optional)'; ?></label>
            <input type="file" name="image" id="image" accept=".jpg,.jpeg,.png,.gif" aria-describedby="image-hint">
            <p class="hint" id="image-hint">JPG, PNG or GIF, up to 4 MB.</p>
        </div>
    </div>

    <?php if (image_url($post['image']) !== "") { ?>
        <img class="current-image" src="<?php echo e(image_url($post['image'])); ?>" alt="Current image">
    <?php } ?>

    <div class="actions">
        <button class="btn" type="submit" name="submit" value="1"><?php echo e($submitLabel); ?></button>
        <a href="dashboard.php">Cancel</a>
    </div>

</form>
