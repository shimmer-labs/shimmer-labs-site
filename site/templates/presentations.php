<?php snippet('header') ?>

<main class="main-content">
  <section class="hero hero--compact">
    <div class="container">
      <span class="cs-tag"><?= $page->eyebrow()->or('Presentations') ?></span>
      <h1 class="hero__title"><?= $page->hero_title()->or($page->title()) ?></h1>
      <?php if ($page->intro()->isNotEmpty()): ?>
        <p class="hero__intro"><?= $page->intro() ?></p>
      <?php endif ?>
    </div>
  </section>

  <section class="long-form">
    <div class="container">
      <div class="long-form__body">
        <h2>Talks and slide decks</h2>
        <ul>
          <?php foreach ($page->decks()->toStructure() as $deck): ?>
            <li>
              <a href="<?= url($deck->url()->toString()) ?>"><?= $deck->title()->esc() ?></a>
              <?php if ($deck->venue()->isNotEmpty() || $deck->date()->isNotEmpty()): ?>
                <br><small><?= $deck->venue()->esc() ?><?php if ($deck->date()->isNotEmpty()): ?>, <?= $deck->date()->toDate('F j, Y') ?><?php endif ?></small>
              <?php endif ?>
              <br><small>
                <a href="<?= url($deck->url()->toString()) ?>">View slides</a>
                <?php if ($deck->pdf()->isNotEmpty()): ?> · <a href="<?= url($deck->pdf()->toString()) ?>">PDF</a><?php endif ?>
                <?php if ($deck->extra_url()->isNotEmpty()): ?> · <a href="<?= url($deck->extra_url()->toString()) ?>"><?= $deck->extra_label()->or('More')->esc() ?></a><?php endif ?>
              </small>
            </li>
          <?php endforeach ?>
        </ul>

        <h2>Free guides</h2>
        <ul>
          <?php foreach ($page->guides()->toStructure() as $guide): ?>
            <li>
              <a href="<?= url($guide->url()->toString()) ?>"><?= $guide->title()->esc() ?></a>
              <?php if ($guide->blurb()->isNotEmpty()): ?>: <?= $guide->blurb()->esc() ?><?php endif ?>
            </li>
          <?php endforeach ?>
        </ul>

        <?php if ($oh = page('office-hours')): ?>
          <p class="notes-crosslink">Want the live version? <a href="<?= $oh->url() ?>">AI office hours</a> are Tuesdays and Thursdays, 2 to 3, at WorkIT in Stillwater. Free, no appointment.</p>
        <?php endif ?>
      </div>
    </div>
  </section>
</main>

<?php snippet('footer') ?>
