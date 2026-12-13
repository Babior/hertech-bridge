<?php
// includes/footer.php
// Shared bottom of every page. It closes the <main> that header.php opened.
?>
</main>

<?php if (!empty($header_bottom_links)) : ?>
<nav class="bottom-nav" aria-label="Mobile">
    <ul>
<?php foreach ($header_bottom_links as $footer_link) : ?>
        <li><a href="<?php echo e(url($footer_link[2])); ?>"<?php echo ($header_active !== '' ? $header_active === $footer_link[0] : $header_script === $footer_link[2]) ? ' aria-current="page"' : ''; ?>><?php echo e($footer_link[1]); ?></a></li>
<?php endforeach; ?>
    </ul>
</nav>
<?php endif; ?>

<footer class="site-footer">
    <div class="footer-inner">
        <span>HerTech Bridge: connect with purpose. A student demonstration project.</span>
        <span><a href="<?php echo e(url('survey.php')); ?>">Anonymous survey</a> &middot; <a href="<?php echo e(url('policies.php')); ?>">Policies</a></span>
    </div>
</footer>
</body>
</html>
