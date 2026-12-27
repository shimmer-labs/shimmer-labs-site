<?php
/**
 * Logan's credentials, as cards. Used on the home page, About, and any article
 * with "Credentials: true".
 *
 * 'logo' is an image in assets/images/credentials/. Leave it null and the card
 * sets the organization's name in type instead. Only add a logo once its owner
 * says we can use it: Google, Watson Institute and OSU all want to be asked.
 */
$cards = [
  [
    'logo' => null,
    'org' => 'Google Data Center Community AI Fellowship',
    'sub' => 'Powered by Watson Institute',
    'title' => '2026 Fellow',
    'text' => 'Logan is a 2026 Google Data Center Community AI Fellow, one of the community leaders using AI to build local solutions in the towns where Google runs data centers. Stillwater is one of them.',
    'links' => [['About the fellowship', url('notes/google-data-center-community-ai-fellowship')]],
  ],
  [
    'logo' => null,
    'org' => 'Oklahoma State University',
    'sub' => 'CEAT Professional Development',
    'title' => 'Course developer and guest lecturer',
    'text' => 'Logan developed the curriculum for AI Literacy and Application for Technical Professionals with OSU CEAT Professional Development, as a subject matter expert, and guest lectured in three OSU classes in fall 2026.',
    'links' => [
      ['See the course', 'https://ceat.catalog.instructure.com/browse/ai/courses/ai-literacy-and-application-for-technical-professionals'],
      ['See the talks', url('presentations')],
    ],
  ],
  [
    'logo' => 'stillwater-chamber.png',
    'org' => 'Stillwater Chamber of Commerce',
    'sub' => null,
    'title' => 'Business@Lunch speaker',
    'text' => 'Logan spoke to about 80 people on August 14, 2026: "AI for Every Business: The Upside, the Scams, and How Not to Get Got." Shimmer Labs is a Chamber member.',
    'links' => [['See the slides', url('business-at-lunch') . '/']],
  ],
];
?>
<section class="credentials" id="credentials">
  <div class="container">
    <h2 class="credentials__title">Logan's AI work around Oklahoma</h2>
    <div class="credentials__grid">
      <?php foreach ($cards as $card): ?>
      <div class="credentials__card">
        <div class="credentials__org">
          <?php if ($card['logo']): ?>
            <img class="credentials__logo" src="<?= url('assets/images/credentials/' . $card['logo']) ?>" alt="<?= esc($card['org'], 'attr') ?>" loading="lazy">
          <?php else: ?>
            <span class="credentials__name"><?= esc($card['org']) ?></span>
            <?php if ($card['sub']): ?><span class="credentials__sub"><?= esc($card['sub']) ?></span><?php endif ?>
          <?php endif ?>
        </div>
        <h3 class="credentials__role"><?= esc($card['title']) ?></h3>
        <p class="credentials__text"><?= esc($card['text']) ?></p>
        <p class="credentials__links">
          <?php foreach ($card['links'] as [$label, $href]): ?>
            <a href="<?= $href ?>"<?= str_starts_with($href, 'https://ceat') ? ' rel="noopener" target="_blank"' : '' ?>><?= esc($label) ?> &rarr;</a>
          <?php endforeach ?>
        </p>
      </div>
      <?php endforeach ?>
    </div>
    <p class="credentials__note">Shimmer Labs is its own business, and none of these organizations endorses it.</p>
  </div>
</section>
