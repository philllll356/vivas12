<?php
if (!defined('APP_NAME')) {
    exit;
}
?>
<section class="layout">
    <aside class="panel">
        <div class="panel-header">
            <h2>Add Category</h2>
        </div>
        <form class="form" method="post">
            <input type="hidden" name="action" value="create_category">
            <label>Category Name <input name="category_name" required></label>
            <label>Description <textarea name="description"></textarea></label>
            <button class="btn" type="submit">Add Category</button>
        </form>
    </aside>
    <section class="panel">
        <div class="panel-header">
            <h2>Category Records</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?= h($category['category_id']) ?></td>
                            <td><span class="chip"><?= h($category['category_name']) ?></span></td>
                            <td><?= h($category['description']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
