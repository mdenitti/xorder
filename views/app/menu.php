<?php

declare(strict_types=1);

/**
 * @var array{title: string, subtitle: string} $card
 * @var array<int, array<string, mixed>> $items
 * @var array<string, array<int, array<string, mixed>>> $byCourse  items per gang (lege gangen weggelaten)
 * @var array<int, array{id: int, name: string, category: string, price: float}> $notOnCard
 * @var bool $hasProducts
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
$pageUrl = $url('/app/menu');
$price = static fn (mixed $amount): string => '€ ' . number_format((float) $amount, 2, ',', '.');
$newCount = count($notOnCard);
$defaultTab = $newCount > 0 ? 'assortiment' : 'eigen';
$courses = ['starter', 'main', 'dessert'];
?>
<section class="section menu-pagina"><div class="container">
<div class="menu-app">
    <header class="menu-kop no-print">
        <div class="menu-kop-tekst">
            <span class="menu-eyebrow"><?= $e($t('menu.eyebrow')) ?></span>
            <h1><?= $e($t('menu.heading')) ?></h1>
            <p><?= $e($t('menu.intro')) ?></p>
        </div>
        <?php if ($items !== []): ?>
            <div class="menu-kop-acties">
                <button type="button" class="btn btn-gold menu-knop" id="menu-afdrukken">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 9V3h10v6M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M7 14h10v7H7z"/></svg>
                    <?= $e($t('menu.print')) ?>
                </button>
            </div>
        <?php endif; ?>
    </header>

    <div class="menu-werkblad">
        <div class="menu-hoofdkolom">
            <section class="menu-paneel menu-lijstpaneel no-print" aria-labelledby="menu-lijst-titel">
                <div class="menu-paneel-kop">
                    <div>
                        <h2 id="menu-lijst-titel"><?= $e($t('menu.on_card')) ?></h2>
                        <p><?= $e($t('menu.on_card_hint')) ?></p>
                    </div>
                    <?php if ($items !== [] && $newCount > 0): ?>
                        <form method="post" action="<?= $e($pageUrl) ?>">
                            <?= $csrfField() ?>
                            <input type="hidden" name="action" value="take_over">
                            <button type="submit" class="btn btn-outline menu-knop"><?= $e($t('menu.take_over_n', ['n' => $newCount])) ?></button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ($items === [] && !$hasProducts): ?>
                    <div class="menu-leeg">
                        <div class="menu-leeg-icoon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 7l9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10"/></svg></div>
                        <h3><?= $e($t('menu.empty_no_products_title')) ?></h3>
                        <p><?= $e($t('menu.empty_no_products_text')) ?></p>
                        <a class="btn btn-primary menu-knop" href="<?= $e($url('/app/products')) ?>"><?= $e($t('menu.to_products')) ?></a>
                    </div>
                <?php elseif ($items === []): ?>
                    <form method="post" action="<?= $e($pageUrl) ?>" class="menu-leeg menu-leeg-start">
                        <?= $csrfField() ?>
                        <input type="hidden" name="action" value="take_over">
                        <div class="menu-leeg-icoon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"/></svg></div>
                        <h3><?= $e($t('menu.empty_start_title')) ?></h3>
                        <p><?= $e($newCount === 1 ? $t('menu.empty_start_one') : $t('menu.empty_start_many', ['n' => $newCount])) ?></p>
                        <button type="submit" class="btn btn-primary menu-knop"><?= $e($t('menu.take_over')) ?></button>
                    </form>
                <?php else: ?>
                    <?php $number = 0; ?>
                    <?php foreach ($byCourse as $course => $courseItems): ?>
                        <div class="menu-ganggroep">
                            <h3 class="menu-gangtitel">
                                <span><?= $e($t('menu.courses.' . $course)) ?></span>
                                <span class="menu-gangtelling"><?= $e(count($courseItems)) ?></span>
                            </h3>
                            <ol class="menu-rijen">
                                <?php foreach ($courseItems as $position => $item): ?>
                                    <?php
                                    $itemId = (int) $item['id'];
                                    $number++;
                                    $isFirst = $position === 0;
                                    $isLast = $position === count($courseItems) - 1;
                                    ?>
                                    <li class="menu-rij">
                                        <div class="menu-rij-hoofd">
                                            <div class="menu-volgorde">
                                                <?php foreach (['move_up' => [$t('menu.up'), $isFirst, 'M6 15l6-6 6 6'], 'move_down' => [$t('menu.down'), $isLast, 'M6 9l6 6 6-6']] as $act => [$label, $disabled, $path]): ?>
                                                    <form method="post" action="<?= $e($pageUrl) ?>">
                                                        <?= $csrfField() ?>
                                                        <input type="hidden" name="action" value="<?= $e($act) ?>">
                                                        <input type="hidden" name="item_id" value="<?= $e($itemId) ?>">
                                                        <button type="submit" class="menu-icoonknop" title="<?= $e($label) ?>" aria-label="<?= $e($label . ': ' . $item['name']) ?>" <?= $disabled ? 'disabled' : '' ?>>
                                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $e($path) ?>"/></svg>
                                                        </button>
                                                    </form>
                                                <?php endforeach; ?>
                                            </div>
                                            <span class="menu-nummer"><?= $e($number) ?></span>
                                            <div class="menu-rij-tekst">
                                                <span class="menu-rij-naam" title="<?= $e($item['name']) ?>"><?= $e($item['name']) ?></span>
                                                <?php if ((string) $item['description'] !== ''): ?>
                                                    <span class="menu-rij-omschrijving"><?= $e($item['description']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="menu-label <?= $item['product_id'] !== null ? 'menu-label-assortiment' : 'menu-label-eigen' ?>"><?= $e($t($item['product_id'] !== null ? 'menu.label_assortment' : 'menu.label_custom')) ?></span>
                                            <span class="menu-rij-prijs"><?= $e($price($item['price'])) ?></span>
                                            <div class="menu-rij-acties">
                                                <button type="button" class="menu-icoonknop" data-menu-bewerk="menu-bewerk-<?= $e($itemId) ?>" aria-expanded="false" aria-controls="menu-bewerk-<?= $e($itemId) ?>" title="<?= $e($t('menu.edit')) ?>" aria-label="<?= $e($t('menu.edit') . ': ' . $item['name']) ?>">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/></svg>
                                                </button>
                                                <form method="post" action="<?= $e($pageUrl) ?>" data-menu-bevestig="<?= $e($t('menu.confirm_delete', ['name' => $item['name']])) ?>">
                                                    <?= $csrfField() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="item_id" value="<?= $e($itemId) ?>">
                                                    <button type="submit" class="menu-icoonknop menu-icoonknop-gevaar" title="<?= $e($t('menu.delete')) ?>" aria-label="<?= $e($t('menu.delete') . ': ' . $item['name']) ?>">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        <form method="post" action="<?= $e($pageUrl) ?>" class="menu-bewerk" id="menu-bewerk-<?= $e($itemId) ?>">
                                            <?= $csrfField() ?>
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="item_id" value="<?= $e($itemId) ?>">
                                            <label class="menu-veld"><span><?= $e($t('menu.f_name')) ?></span>
                                                <input class="form-control" type="text" name="name" maxlength="160" required value="<?= $e($item['name']) ?>"></label>
                                            <label class="menu-veld"><span><?= $e($t('menu.f_description')) ?></span>
                                                <input class="form-control" type="text" name="description" maxlength="300" value="<?= $e($item['description']) ?>"></label>
                                            <label class="menu-veld"><span><?= $e($t('menu.f_course')) ?></span>
                                                <select class="form-control" name="course" required>
                                                    <?php foreach ($courses as $key): ?>
                                                        <option value="<?= $e($key) ?>" <?= $key === $course ? 'selected' : '' ?>><?= $e($t('menu.course.' . $key)) ?></option>
                                                    <?php endforeach; ?>
                                                </select></label>
                                            <label class="menu-veld"><span><?= $e($t('menu.f_price')) ?></span>
                                                <input class="form-control" type="number" name="price" min="0" max="99999" step="0.01" required value="<?= $e(number_format((float) $item['price'], 2, '.', '')) ?>"></label>
                                            <div class="menu-bewerk-knoppen">
                                                <button type="button" class="btn btn-outline menu-knop" data-menu-sluit="menu-bewerk-<?= $e($itemId) ?>"><?= $e($t('menu.cancel')) ?></button>
                                                <button type="submit" class="btn btn-primary menu-knop"><?= $e($t('menu.save')) ?></button>
                                            </div>
                                        </form>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <section class="menu-podium" aria-labelledby="menu-voorbeeld-titel">
                <div class="menu-podium-kop no-print">
                    <h2 id="menu-voorbeeld-titel"><?= $e($t('menu.preview')) ?></h2>
                    <p><?= $e($t('menu.preview_hint')) ?></p>
                </div>
                <article class="menu-kaart" aria-label="<?= $e($t('menu.card_aria')) ?>">
                    <div class="menu-kaart-binnen">
                        <header class="menu-kaart-kop">
                            <p class="menu-kaart-ster" aria-hidden="true">✦ ✦ ✦</p>
                            <h3 class="menu-kaart-titel"><?= $e($card['title']) ?></h3>
                            <?php if ($card['subtitle'] !== ''): ?><p class="menu-kaart-ondertitel"><?= $e($card['subtitle']) ?></p><?php endif; ?>
                            <div class="menu-kaart-sier" aria-hidden="true"></div>
                        </header>
                        <?php if ($items === []): ?>
                            <p class="menu-kaart-leeg"><?= $e($t('menu.card_empty')) ?></p>
                        <?php else: ?>
                            <?php foreach ($byCourse as $course => $courseItems): ?>
                                <section class="menu-kaart-gang">
                                    <h4 class="menu-kaart-gangtitel"><?= $e($t('menu.courses.' . $course)) ?></h4>
                                    <ul class="menu-kaart-lijst">
                                        <?php foreach ($courseItems as $item): ?>
                                            <li class="menu-kaart-item">
                                                <div class="menu-kaart-regel">
                                                    <span class="menu-kaart-naam" title="<?= $e($item['name']) ?>"><?= $e($item['name']) ?></span>
                                                    <span class="menu-kaart-stippen" aria-hidden="true"></span>
                                                    <span class="menu-kaart-prijs"><?= $e($price($item['price'])) ?></span>
                                                </div>
                                                <?php if ((string) $item['description'] !== ''): ?><p class="menu-kaart-omschrijving"><?= $e($item['description']) ?></p><?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </section>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <footer class="menu-kaart-voet">
                            <div class="menu-kaart-sier" aria-hidden="true"></div>
                            <p><?= $e($t('menu.card_footer')) ?></p>
                        </footer>
                    </div>
                </article>
            </section>
        </div>

        <aside class="menu-zijbalk no-print">
            <form method="post" action="<?= $e($pageUrl) ?>" class="menu-paneel">
                <?= $csrfField() ?>
                <input type="hidden" name="action" value="settings">
                <div class="menu-paneel-kop"><div><h2><?= $e($t('menu.card')) ?></h2><p><?= $e($t('menu.card_hint')) ?></p></div></div>
                <div class="menu-velden">
                    <label class="menu-veld"><span><?= $e($t('menu.f_title')) ?></span>
                        <input class="form-control" type="text" name="title" maxlength="120" required value="<?= $e($card['title']) ?>" placeholder="<?= $e($t('menu.ph_title')) ?>"></label>
                    <label class="menu-veld"><span><?= $e($t('menu.f_subtitle')) ?></span>
                        <input class="form-control" type="text" name="subtitle" maxlength="200" value="<?= $e($card['subtitle']) ?>" placeholder="<?= $e($t('menu.ph_subtitle')) ?>"></label>
                    <button type="submit" class="btn btn-primary menu-knop"><?= $e($t('menu.save')) ?></button>
                </div>
            </form>

            <div class="menu-paneel">
                <div class="menu-paneel-kop"><div><h2><?= $e($t('menu.add')) ?></h2><p><?= $e($t('menu.add_hint')) ?></p></div></div>
                <?php if ($newCount > 0): ?>
                    <div class="menu-tabs" role="tablist" aria-label="<?= $e($t('menu.kind')) ?>">
                        <button type="button" role="tab" class="menu-tab" data-menu-tab="assortiment" aria-selected="<?= $defaultTab === 'assortiment' ? 'true' : 'false' ?>"><?= $e($t('menu.tab_assortment')) ?></button>
                        <button type="button" role="tab" class="menu-tab" data-menu-tab="eigen" aria-selected="<?= $defaultTab === 'eigen' ? 'true' : 'false' ?>"><?= $e($t('menu.tab_custom')) ?></button>
                    </div>
                    <form method="post" action="<?= $e($pageUrl) ?>" class="menu-velden menu-tabpaneel" data-menu-paneel="assortiment" role="tabpanel">
                        <?= $csrfField() ?>
                        <input type="hidden" name="action" value="add_product">
                        <label class="menu-veld"><span><?= $e($t('menu.f_product')) ?></span>
                            <select class="form-control" name="product_id" required>
                                <option value=""><?= $e($t('menu.choose_product')) ?></option>
                                <?php foreach ($notOnCard as $product): ?>
                                    <option value="<?= $e($product['id']) ?>"><?= $e($product['name'] . ' · ' . $price($product['price'])) ?></option>
                                <?php endforeach; ?>
                            </select></label>
                        <button type="submit" class="btn btn-primary menu-knop"><?= $e($t('menu.put_on_card')) ?></button>
                    </form>
                <?php endif; ?>
                <form method="post" action="<?= $e($pageUrl) ?>" class="menu-velden menu-tabpaneel" data-menu-paneel="eigen" role="tabpanel">
                    <?= $csrfField() ?>
                    <input type="hidden" name="action" value="add_custom">
                    <?php if ($newCount === 0): ?>
                        <p class="menu-hint"><?= $e($t($hasProducts ? 'menu.hint_all_present' : 'menu.hint_custom_standalone')) ?></p>
                    <?php endif; ?>
                    <label class="menu-veld"><span><?= $e($t('menu.f_name')) ?></span>
                        <input class="form-control" type="text" name="name" maxlength="160" required placeholder="<?= $e($t('menu.ph_name')) ?>"></label>
                    <label class="menu-veld"><span><?= $e($t('menu.f_description')) ?></span>
                        <input class="form-control" type="text" name="description" maxlength="300" placeholder="<?= $e($t('menu.optional')) ?>"></label>
                    <label class="menu-veld"><span><?= $e($t('menu.f_course')) ?></span>
                        <select class="form-control" name="course" required>
                            <?php foreach ($courses as $key): ?>
                                <option value="<?= $e($key) ?>" <?= $key === 'main' ? 'selected' : '' ?>><?= $e($t('menu.course.' . $key)) ?></option>
                            <?php endforeach; ?>
                        </select></label>
                    <label class="menu-veld"><span><?= $e($t('menu.f_price')) ?></span>
                        <input class="form-control" type="number" name="price" min="0" max="99999" step="0.01" value="0.00" required></label>
                    <button type="submit" class="btn btn-primary menu-knop"><?= $e($t('menu.put_on_card')) ?></button>
                </form>
            </div>
        </aside>
    </div>
</div>
</div></section>
