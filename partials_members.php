<?php
if (!defined('APP_NAME')) {
    exit;
}
?>
<section class="layout">
    <aside class="panel">
        <div class="panel-header">
            <h2>Add Borrower</h2>
        </div>
        <form class="form" method="post">
            <input type="hidden" name="action" value="create_member">
            <label>Student No. <input name="student_no" required placeholder="STU-2026-004"></label>
            <label>Full Name <input name="full_name" required></label>
            <label>Program <input name="program" required></label>
            <label>Email <input name="email" type="email" required></label>
            <label>Phone <input name="phone"></label>
            <div class="two-col">
                <label>Username <input name="username" required></label>
                <label>Password <input name="password" type="password" minlength="6" required></label>
            </div>
            <button class="btn" type="submit">Create Borrower</button>
        </form>
    </aside>
    <section class="panel">
        <div class="panel-header">
            <h2>Borrower Records</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Borrower</th>
                        <th>Program</th>
                        <th>Contact</th>
                        <th>Login</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td>
                                <div class="title"><?= h($member['full_name']) ?></div>
                                <div class="muted"><?= h($member['student_no']) ?></div>
                            </td>
                            <td><?= h($member['program']) ?></td>
                            <td>
                                <div><?= h($member['email']) ?></div>
                                <div class="muted"><?= h($member['phone'] ?: '-') ?></div>
                            </td>
                            <td><?= h($member['username'] ?: 'No login') ?></td>
                            <td><span class="chip returned"><?= h(ucfirst($member['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
