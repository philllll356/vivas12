<?php
if (!defined('APP_NAME')) {
    exit;
}
?>
<section class="panel">
    <div class="panel-header">
        <h2><?= $isAdminDashboard ? 'Loan Requests and Borrowed Books' : 'My Loan Records' ?></h2>
    </div>
    <div class="table-wrap">
        <?php if (!$loans): ?>
            <div class="empty">No loan records yet.</div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Borrower</th>
                        <th>Status</th>
                        <th>Dates</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($loans as $loan): ?>
                        <tr>
                            <td>
                                <div class="title"><?= h($loan['title']) ?></div>
                                <div class="muted">ISBN <?= h($loan['isbn']) ?> | Shelf <?= h($loan['shelf_location']) ?></div>
                            </td>
                            <td>
                                <div><?= h($loan['full_name']) ?></div>
                                <div class="muted"><?= h($loan['student_no']) ?></div>
                            </td>
                            <td><span class="chip <?= h($loan['status']) ?>"><?= h(ucfirst($loan['status'])) ?></span></td>
                            <td>
                                <div class="muted">Requested: <?= h($loan['requested_at']) ?></div>
                                <div class="muted">Borrowed: <?= h($loan['borrowed_at'] ?: '-') ?></div>
                                <div class="muted">Due: <?= h($loan['due_at'] ?: '-') ?></div>
                                <div class="muted">Returned: <?= h($loan['returned_at'] ?: '-') ?></div>
                            </td>
                            <td>
                                <div class="button-row">
                                    <?php if ($isAdminDashboard && $loan['status'] === 'pending'): ?>
                                        <form method="post">
                                            <input type="hidden" name="action" value="approve_loan">
                                            <input type="hidden" name="loan_id" value="<?= h($loan['loan_id']) ?>">
                                            <button class="btn success" type="submit">Approve</button>
                                        </form>
                                        <form method="post">
                                            <input type="hidden" name="action" value="reject_loan">
                                            <input type="hidden" name="loan_id" value="<?= h($loan['loan_id']) ?>">
                                            <button class="btn danger" type="submit">Reject</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($loan['status'] === 'borrowed'): ?>
                                        <form method="post">
                                            <input type="hidden" name="action" value="<?= $isAdminDashboard ? 'admin_return' : 'return_loan' ?>">
                                            <input type="hidden" name="loan_id" value="<?= h($loan['loan_id']) ?>">
                                            <button class="btn info" type="submit">Return</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (!in_array($loan['status'], ['pending', 'borrowed'], true)): ?>
                                        <span class="muted">No action</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
