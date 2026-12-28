<section class="desk-block desk-priorities" id="priorities">
    <header><h2>Today’s priorities</h2>
        <nav class="desk-actions" aria-label="Due dates">
            <?php foreach (['all'=>['All',$overdue+$todayCount],'late'=>['Overdue',$overdue],'today'=>['Today',$todayCount]] as $key=>[$label,$count]): ?>
                <a href="<?= e(url('/admin?due='.$key)) ?>#priorities" <?= $when===$key?'aria-current="page"':'' ?>><?= $label ?> · <?= $count ?></a>
            <?php endforeach ?>
        </nav>
    </header>
    <?php foreach ($items as $item): ?>
        <a class="priority-task" href="<?= e(url($item['path'])) ?>">
            <span><strong><?= e($item['title'] ?: $item['kind']) ?></strong><small><?= e($item['kind'].' · '.$item['context']) ?></small></span>
            <time datetime="<?= e($item['due']) ?>"><?= $item['due']===date('Y-m-d')?'Today':e('Overdue · '.date('j M',strtotime($item['due']))) ?></time>
        </a>
    <?php endforeach ?>
    <?php if (!$items): ?><p class="desk-empty">No open tasks or follow-ups for this period.</p><?php endif ?>
    <?php if ($page->pages > 1): $this->partial('partials/admin/pagination',['path'=>'/admin','pager'=>$page,'filters'=>['due'=>$when],'anchor'=>'#priorities']); endif ?>
</section>
