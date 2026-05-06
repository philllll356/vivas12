<?php
if (!defined('APP_NAME')) {
    exit;
}
?>
<section class="panel">
    <div class="panel-header">
        <h2><?= $isAdminDashboard ? 'Book Records' : 'Catalog Records' ?></h2>
    </div>
    <form class="filters" method="get">
        <input type="hidden" name="view" value="<?= h($view) ?>">
        <input type="hidden" name="tab" value="<?= h($isAdminDashboard ? 'books' : 'catalog') ?>">
        <label>Search
            <input name="search" placeholder="Title, author, ISBN, publisher" value="<?= h($filters['search']) ?>">
        </label>
        <label>Category
            <select name="category_id">
                <option value="0">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= h($category['category_id']) ?>" <?= $filters['category_id'] === (int) $category['category_id'] ? 'selected' : '' ?>>
                        <?= h($category['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Status
            <select name="status">
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <?php if ($isAdminDashboard): ?>
                    <option value="archived" <?= $filters['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                    <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>All</option>
                <?php endif; ?>
            </select>
        </label>
        <button class="btn" type="submit">Filter</button>
    </form>

    <div class="table-wrap">
        <?php if (!$books): ?>
            <div class="empty">No books match the current filters.</div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Category</th>
                        <th>Copies</th>
                        <th>Shelf</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <tr>
                            <td>
                                <div class="title"><?= h($book['title']) ?></div>
                                <div class="muted"><?= h($book['author']) ?> | ISBN <?= h($book['isbn']) ?></div>
                                <div class="muted"><?= h($book['publisher'] ?? 'No publisher') ?><?= $book['published_year'] ? ' | ' . h($book['published_year']) : '' ?></div>
                            </td>
                            <td><span class="chip"><?= h($book['category_name']) ?></span></td>
                            <td>
                                <strong><?= h($book['copies_available']) ?></strong>
                                <span class="muted">/ <?= h($book['copies_total']) ?> available</span>
                                <div class="muted"><?= h((int) $book['active_loans']) ?> borrowed, <?= h((int) $book['pending_loans']) ?> pending</div>
                            </td>
                            <td><?= h($book['shelf_location']) ?></td>
                            <td>
                                <span class="chip <?= (int) $book['is_archived'] === 1 ? 'archived' : '' ?>">
                                    <?= (int) $book['is_archived'] === 1 ? 'Archived' : 'Active' ?>
                                </span>
                            </td>
                            <td>
                                <div class="button-row">
                                    <?php if ($isAdminDashboard): ?>
                                        <a class="btn secondary" href="index.php?view=admin&tab=books&edit=<?= h($book['book_id']) ?>">Edit</a>
                                        <form method="post">
                                            <input type="hidden" name="book_id" value="<?= h($book['book_id']) ?>">
                                            <input type="hidden" name="action" value="<?= (int) $book['is_archived'] === 1 ? 'restore_book' : 'archive_book' ?>">
                                            <button class="btn <?= (int) $book['is_archived'] === 1 ? 'warning' : 'danger' ?>" type="submit">
                                                <?= (int) $book['is_archived'] === 1 ? 'Restore' : 'Archive' ?>
                                            </button>
                                        </form>
                                    <?php elseif (($user['role'] ?? '') === 'borrower' && in_array((int) $book['book_id'], $borrowerActiveBookIds, true)): ?>
                                        <span class="muted">Already requested or borrowed</span>
                                    <?php elseif (($user['role'] ?? '') === 'borrower' && (int) $book['is_archived'] === 0 && (int) $book['copies_available'] > 0): ?>
                                        <form method="post">
                                            <input type="hidden" name="action" value="request_loan">
                                            <input type="hidden" name="book_id" value="<?= h($book['book_id']) ?>">
                                            <button class="btn" type="submit">Request</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="muted">Unavailable</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="pagination">
        <span>Showing <?= h(count($books)) ?> of <?= h($totalBooks) ?> result(s)</span>
        <div class="button-row">
            <a class="btn secondary" href="index.php?<?= h(queryString(['page' => max(1, $currentPage - 1)])) ?>">Previous</a>
            <span>Page <?= h($currentPage) ?> of <?= h($pageCount) ?></span>
            <a class="btn secondary" href="index.php?<?= h(queryString(['page' => min($pageCount, $currentPage + 1)])) ?>">Next</a>
        </div>
    </div>
</section>
