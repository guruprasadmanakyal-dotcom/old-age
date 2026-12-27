<?php $navUser = current_user(); ?>
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold text-success" href="<?= e(url()) ?>"><i class="fa-solid fa-hands-holding-circle me-2"></i>CareConnect</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item"><a class="nav-link" href="<?= e(url()) ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('about.php')) ?>">About</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('homes.php')) ?>">Find Homes</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('activities.php')) ?>">Activities</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('contact.php')) ?>">Contact</a></li>
                <?php if ($navUser): ?>
                    <?php
                    $dashboard = match ($navUser['role']) {
                        'volunteer' => 'volunteer/dashboard.php',
                        'home_admin' => 'home_admin/dashboard.php',
                        default => 'admin/dashboard.php',
                    };
                    ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url($dashboard)) ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="btn btn-outline-success btn-sm ms-lg-2" href="<?= e(url('logout.php')) ?>">Log out</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('login.php')) ?>">Log in</a></li>
                    <li class="nav-item"><a class="btn btn-success btn-sm ms-lg-2" href="<?= e(url('register.php')) ?>">Become a Volunteer</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
