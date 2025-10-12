<?php
/**
 * Breadcrumbs element
 *
 */

$blockHtml = trim((string)$this->fetch('breadcrumbs'));

if ($blockHtml !== '') {
    echo $blockHtml;
    return;
}

$ctrl  = (string)$this->getRequest()->getParam('controller');
$act   = (string)$this->getRequest()->getParam('action');
$title = trim((string)$this->fetch('title')) ?: $ctrl;

$niceAction = ucwords(str_replace(['_', '-'], ' ', $act));
if (in_array($act, ['index', 'view', 'add', 'edit'], true)) {
    $niceAction = ucfirst($act);
}

echo $this->Breadcrumbs
    ->setTemplates([
        'wrapper'  => '<nav class="crumbs" aria-label="Breadcrumb" itemscope itemtype="https://schema.org/BreadcrumbList">{{content}}</nav>',
        'item'     => '<span class="crumb" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem"><a href="{{url}}" itemprop="item"><span itemprop="name">{{title}}</span></a><meta itemprop="position" content="{{position}}"/></span>',
        'itemWithoutLink' => '<span class="crumb is-current" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem"><span itemprop="name">{{title}}</span><meta itemprop="position" content="{{position}}"/></span>',
        'separator'=> '<span class="crumb-sep" aria-hidden="true">›</span>',
    ])
    ->add(__('Home'), '/')
    ->add(__($ctrl), ['controller' => $ctrl, 'action' => 'index'])
    ->add(($act === 'index') ? $title : __($niceAction))
    ->render();
