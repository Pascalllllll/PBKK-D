<?php /** @var \CodeIgniter\Pager\PagerRenderer $pager */ $pager->setSurroundCount(2); ?>
<?php if ($pager->hasPrevious() || $pager->hasNext() || count($pager->links()) > 1): ?>
<nav aria-label="Halaman"><ul class="pagination pagination-sm mb-0">
    <?php if ($pager->hasPrevious()): ?><li class="page-item"><a class="page-link" href="<?= $pager->getPrevious() ?>" aria-label="Sebelumnya">&laquo;</a></li><?php endif ?>
    <?php foreach ($pager->links() as $l): ?><li class="page-item<?= $l['active'] ? ' active' : '' ?>"><a class="page-link" href="<?= $l['uri'] ?>"><?= $l['title'] ?></a></li><?php endforeach ?>
    <?php if ($pager->hasNext()): ?><li class="page-item"><a class="page-link" href="<?= $pager->getNext() ?>" aria-label="Berikutnya">&raquo;</a></li><?php endif ?>
</ul></nav>
<?php endif ?>
