</main>
<footer class="footer mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-md-5"><a class="footer-brand" href="<?= e(url()) ?>"><i class="fa-solid fa-hands-holding-circle me-2"></i>CareConnect</a><p class="mt-3 mb-0">Building caring communities through companionship, kindness, and meaningful time together.</p></div>
            <div class="col-6 col-md-3"><h6>Explore</h6><a href="<?= e(url('about.php')) ?>">About us</a><a href="<?= e(url('homes.php')) ?>">Find a home</a><a href="<?= e(url('activities.php')) ?>">Activities</a></div>
            <div class="col-6 col-md-4"><h6>Get in touch</h6><p class="mb-1"><i class="fa-regular fa-envelope me-2"></i>hello@careconnect.local</p><p><i class="fa-solid fa-location-dot me-2"></i>Community care, wherever you are</p><a href="<?= e(url('contact.php')) ?>">Contact our team</a></div>
        </div>
        <hr class="border-light opacity-25">
        <div class="small">© <?= date('Y') ?> CareConnect. Old Age Home Volunteer Coordination Portal.</div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/script.js')) ?>"></script>
</body>
</html>
