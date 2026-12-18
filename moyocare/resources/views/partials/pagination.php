<?php /** expects: $page (paginate result), $pagePath (string), $pageQuery (array) */ ?>
<?php if ($page['pages'] > 1): ?>
<nav class="pager" aria-label="Pages">
    <?php if ($page['page'] > 1): ?><a class="btn btn-quiet" href="<?= e(page_url($pagePath, $pageQuery, $page['page'] - 1)) ?>">Previous</a><?php endif; ?>
    <span>Page <?= (int) $page['page'] ?> of <?= (int) $page['pages'] ?> (<?= (int) $page['total'] ?> total)</span>
    <?php if ($page['page'] < $page['pages']): ?><a class="btn btn-quiet" href="<?= e(page_url($pagePath, $pageQuery, $page['page'] + 1)) ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
