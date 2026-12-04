<?php

return [
  'debug' => false,
  'url' => $_SERVER['SERVER_NAME'] === 'localhost'
    ? 'http://localhost:8000'
    : 'https://shimmerlabs.co',

  // Analytics Configuration

  // Plausible Analytics (Disabled - no account setup)
  'analytics.plausible.enabled' => false,
  'analytics.plausible.domain' => 'shimmerlabs.co',

  // Google Analytics 4 (GA4)
  'analytics.ga4.enabled' => true,
  'analytics.ga4.measurementId' => 'G-KPVHKHKJJY',

  // Scanner API proxy — routes through same origin so Firefox Enhanced
  // Tracking Protection doesn't block cross-origin requests to scanner.shimmerlabs.co
  'scanner.api.url' => 'https://scanner.shimmerlabs.co',

  // Scanner proxy helper — forwards requests to scanner.shimmerlabs.co
  'scanner.proxy' => function($path = '') {
    $base = option('scanner.api.url') . '/api/scan';
    $scannerUrl = $path ? $base . '/' . $path : $base;

    // Scans run 15-30s; don't let PHP's own limit cut the proxy off first.
    @set_time_limit(120);
    $ch = curl_init($scannerUrl);
    $opts = [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT        => 60,
      CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        // Vercel rewrites X-Forwarded-For to this server's IP, so the visitor
        // IP travels in its own header for the scanner's rate limiter.
        'X-Visitor-IP: ' . trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '')[0]),
        'X-Forwarded-For: ' . ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? ''),
      ],
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $opts[CURLOPT_POST] = true;
      $opts[CURLOPT_POSTFIELDS] = file_get_contents('php://input');
    }

    curl_setopt_array($ch, $opts);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error    = curl_error($ch);
    curl_close($ch);

    if ($error) {
      return new Kirby\Cms\Response(
        json_encode(['error' => 'Scanner unavailable']),
        'application/json',
        502
      );
    }
    return new Kirby\Cms\Response($response, 'application/json', $httpCode);
  },

  // ─── GHL guide-lead intake ────────────────────────────────────────
  // Reads an env var (getenv first, then the .env file). Inbound-webhook
  // URLs live in .env so they stay out of git.
  'ghl.env' => function (string $key, string $default = '') {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
      return $val;
    }
    $envFile = kirby()->root('index') . '/.env';
    if (is_file($envFile)) {
      foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line === '' || $line[0] === '#') {
          continue;
        }
        if (str_starts_with($line, $key . '=')) {
          return trim(substr($line, strlen($key) + 1));
        }
      }
    }
    return $default;
  },

  // Each guide maps to its own GHL inbound webhook (env var) and tag.
  'ghl.guides' => [
    'ai-agents-small-business' => [
      'env'   => 'GHL_WEBHOOK_AI_AGENTS',
      'tag'   => 'guide-ai-agents',
      'label' => 'AI Agents for Small Business',
    ],
    'ai-security-business' => [
      'env'   => 'GHL_WEBHOOK_AI_SECURITY_BUSINESS',
      'tag'   => 'guide-ai-security-business',
      'label' => 'AI Security for Business',
    ],
    'ai-security-education' => [
      'env'   => 'GHL_WEBHOOK_AI_SECURITY_EDUCATION',
      'tag'   => 'guide-ai-security-education',
      'label' => 'AI Security for Higher Education',
    ],
    // Front door for Main Street AI (the free Skool community). The give is
    // the "Map Your Marketing Loop" worksheet; the nurture invites into Skool.
    // Uses the API method (not an inbound webhook) to avoid the now-premium
    // inbound-webhook trigger: upsert the contact, then a SEPARATE add-tag call
    // so the "Contact Tag" workflow trigger fires reliably.
    'main-street-ai' => [
      'method' => 'api',
      'tag'    => 'main-street-ai',
      'label'  => 'Map Your Marketing Loop',
    ],
  ],

  'ghl.teamSizes' => ['Just me', '2-10', '11-25', '26-50', '51-100', '100+'],
  // AI Concierge pricing by team size (Sep 2026). Keys match ghl.teamSizes.
  'concierge.tiers' => [
    'Just me' => ['name' => 'Solo',    'price' => 1000],
    '2-10'    => ['name' => 'Crew',    'price' => 1500],
    '11-25'   => ['name' => 'Shop',    'price' => 2250],
    '26-50'   => ['name' => 'Company', 'price' => 3000],
    '51-100'  => ['name' => 'Custom',  'price' => 4000],
    '100+'    => ['name' => 'Custom',  'price' => 4000],
  ],
  // Operations Assessment, one-time, by team size band (Sep 21 2026).
  'assessment.prices' => ['Just me' => 1500, '2-10' => 1500, '11-25' => 2500, '26-50' => 2500, '51-100' => 2500, '100+' => 2500],
  'ghl.startWith' => ['assessment', 'concierge', 'not-sure'],
  'ghl.conciergeTiers' => ['on-site', 'mostly-remote'],
  'ghl.pipeline' => ['id' => '416qDXyImHwG7lcm3cEC', 'leadStageId' => '032fa7d2-53bc-4cb3-887b-348e696c67e5'],

  // GHL API (Private Integration Token) config for the API-method guides.
  // Base host + the contacts API version. Templates use a different version.
  'ghl.api.base'    => 'https://services.leadconnectorhq.com',
  'ghl.api.version' => '2021-07-28',
  // SideCar location custom-field IDs (created via API, see project memory).
  'ghl.api.fields' => [
    'team_size'   => 'mUbO71djwygUP4YT2Jgw', // SINGLE_OPTIONS
    'intent'      => 'qu6lBuyn2XsvkaxZFMhF', // TEXT
    'source_page' => 'CoMg5UbbiwG1iAtunQDS', // TEXT
    'concierge_intake' => 'mXuS6PLqIggCQfvb23Vt', // LARGE_TEXT, created 2026-08-28
  ],

  // Validates a guide-form submission and forwards it to the matching GHL
  // inbound webhook. Always returns a JSON response.
  'ghl.lead' => function () {
    $json = fn($data, $code = 200) => new Kirby\Cms\Response(json_encode($data), 'application/json', $code);

    try {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) {
      return $json(['ok' => false, 'error' => 'Invalid request.'], 400);
    }

    // Honeypot: a real user never fills this. Silently accept so bots stop.
    if (trim((string)($body['company_url'] ?? '')) !== '') {
      return $json(['ok' => true]);
    }

    $clean = fn($v) => trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($v ?? '')));
    $firstName  = $clean($body['first_name'] ?? '');
    $email      = strtolower($clean($body['email'] ?? ''));
    $business   = $clean($body['business'] ?? '');
    $teamSize   = $clean($body['team_size'] ?? '');
    $intent     = $clean($body['intent'] ?? '');
    $guideSlug  = $clean($body['guide'] ?? '');
    $sourcePage = substr(preg_replace('~[^a-z0-9/_-]~i', '', (string)($body['source_page'] ?? '')), 0, 120);

    // Required-field + format validation.
    $errors = [];
    if ($firstName === '' || mb_strlen($firstName) > 100) {
      $errors[] = 'first_name';
    }
    if ($email === '' || mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors[] = 'email';
    }
    if (mb_strlen($business) < 2 || mb_strlen($business) > 200) {
      $errors[] = 'business';
    }
    if (!in_array($teamSize, option('ghl.teamSizes'), true)) {
      $errors[] = 'team_size';
    }
    if ($intent === '' || mb_strlen($intent) > 200) {
      $errors[] = 'intent';
    }
    $guides = option('ghl.guides');
    if (!isset($guides[$guideSlug])) {
      $errors[] = 'guide';
    }
    if (!empty($errors)) {
      return $json(['ok' => false, 'error' => 'Please double-check the form and try again.', 'fields' => $errors], 422);
    }

    // Rate limit by IP: 5 per hour.
    $dir = kirby()->root('index') . '/site/cache/ratelimit';
    if (!is_dir($dir)) {
      @mkdir($dir, 0755, true);
    }
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ip = trim(explode(',', $ip)[0]);
    $ipFile = $dir . '/lead_ip_' . md5($ip) . '.json';
    $hits = is_file($ipFile) ? (json_decode(file_get_contents($ipFile), true) ?: []) : [];
    $cutoff = time() - 3600;
    $hits = array_values(array_filter($hits, fn($t) => $t > $cutoff));
    if (count($hits) >= 5) {
      return $json(['ok' => false, 'error' => 'Too many submissions from this connection. Please try again later or email logan@shimmerlabs.co.'], 429);
    }

    $guide = $guides[$guideSlug];

    // A single token that looks like a domain/URL is treated as the website.
    $website = '';
    if (strpos($business, ' ') === false &&
        preg_match('~^(https?://)?(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)+([/?#].*)?$~i', $business)) {
      $website = preg_match('~^https?://~i', $business) ? $business : 'https://' . $business;
    }

    // ── API method (PIT): upsert the contact + custom fields, then a SEPARATE
    // add-tag call so the "Contact Tag" workflow trigger fires reliably. Used by
    // the Main Street AI front door to avoid the now-premium inbound-webhook
    // trigger. (Legacy guides keep the webhook path below.)
    if (($guide['method'] ?? '') === 'api') {
      $pit = option('ghl.env')('GHL_PIT_TOKEN');
      $loc = option('ghl.env')('GHL_LOCATION_ID');
      if (!str_starts_with($pit, 'pit-') || $loc === '') {
        error_log('[ghl.lead] Missing GHL_PIT_TOKEN/GHL_LOCATION_ID for ' . $guideSlug);
        return $json(['ok' => false, 'error' => 'We could not process that just now. Please email logan@shimmerlabs.co and we will send the worksheet.'], 503);
      }
      $base   = option('ghl.api.base');
      $fields = option('ghl.api.fields');
      $hdr = [
        'Authorization: Bearer ' . $pit,
        'Version: ' . option('ghl.api.version'),
        'Content-Type: application/json',
        'Accept: application/json',
      ];
      $api = function (string $path, array $body) use ($base, $hdr) {
        $ch = curl_init($base . $path);
        curl_setopt_array($ch, [
          CURLOPT_POST           => true,
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_TIMEOUT        => 8,
          CURLOPT_CONNECTTIMEOUT => 4,
          CURLOPT_HTTPHEADER     => $hdr,
          CURLOPT_POSTFIELDS     => json_encode($body),
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        return [$code, $resp, $err];
      };

      // 1) Upsert the contact (dedupes on email) with custom fields.
      $upsertBody = [
        'locationId'   => $loc,
        'firstName'    => mb_substr($firstName, 0, 100),
        'email'        => $email,
        'companyName'  => mb_substr($business, 0, 200),
        'customFields' => [
          ['id' => $fields['team_size'],   'field_value' => $teamSize],
          ['id' => $fields['intent'],      'field_value' => mb_substr($intent, 0, 500)],
          ['id' => $fields['source_page'], 'field_value' => $sourcePage],
        ],
      ];
      if ($website !== '') { $upsertBody['website'] = $website; }
      [$c1, $r1, $e1] = $api('/contacts/upsert', $upsertBody);
      if ($e1 || $c1 < 200 || $c1 >= 300) {
        error_log('[ghl.lead] upsert ' . $c1 . ' for ' . $guideSlug . ': ' . $e1 . ' ' . substr((string)$r1, 0, 200));
        return $json(['ok' => false, 'error' => 'Something went wrong saving your details. Please email logan@shimmerlabs.co and we will send the worksheet.'], 502);
      }
      $decoded   = json_decode((string)$r1, true);
      $contactId = $decoded['contact']['id'] ?? ($decoded['id'] ?? '');
      if ($contactId === '') {
        error_log('[ghl.lead] upsert returned no contact id for ' . $guideSlug . ': ' . substr((string)$r1, 0, 200));
        return $json(['ok' => false, 'error' => 'Something went wrong. Please email logan@shimmerlabs.co.'], 502);
      }

      // 2) SEPARATE add-tag call — this discrete "tag added" event is what
      // reliably fires the Contact Tag workflow trigger.
      [$c2, $r2, $e2] = $api('/contacts/' . rawurlencode($contactId) . '/tags', ['tags' => [$guide['tag']]]);
      if ($e2 || $c2 < 200 || $c2 >= 300) {
        error_log('[ghl.lead] add-tag ' . $c2 . ' for ' . $guideSlug . ' (' . $contactId . '): ' . $e2 . ' ' . substr((string)$r2, 0, 200));
        return $json(['ok' => false, 'error' => 'Almost there. We saved your details but could not start delivery. Please email logan@shimmerlabs.co.'], 502);
      }

      $hits[] = time();
      @file_put_contents($ipFile, json_encode($hits));
      return $json(['ok' => true]);
    }

    // ── Webhook method (legacy guides): forward to the per-guide inbound webhook.
    $webhook = option('ghl.env')($guide['env']);
    if (!str_starts_with($webhook, 'https://')) {
      error_log('[ghl.lead] Missing/invalid webhook for ' . $guideSlug . ' (' . ($guide['env'] ?? '?') . ')');
      return $json(['ok' => false, 'error' => 'We could not process that just now. Please email logan@shimmerlabs.co and we will send the guide.'], 503);
    }

    $payload = [
      'first_name'    => mb_substr($firstName, 0, 100),
      'email'         => $email,
      'business_name' => mb_substr($business, 0, 200),
      'website'       => $website,
      'team_size'     => $teamSize,
      'lead_intent'   => mb_substr($intent, 0, 200),
      'guide'         => $guideSlug,
      'guide_label'   => $guide['label'],
      'guide_tag'     => $guide['tag'],
      'source_page'   => $sourcePage,
      'source'        => 'Website guide: ' . $guide['label'],
    ];

    $ch = curl_init($webhook);
    curl_setopt_array($ch, [
      CURLOPT_POST           => true,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT        => 8,
      CURLOPT_CONNECTTIMEOUT => 4,
      CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
      CURLOPT_POSTFIELDS     => json_encode($payload),
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cErr = curl_error($ch);
    curl_close($ch);

    if ($cErr || $code < 200 || $code >= 300) {
      error_log('[ghl.lead] Webhook ' . $code . ' for ' . $guideSlug . ': ' . $cErr . ' ' . substr((string)$resp, 0, 200));
      return $json(['ok' => false, 'error' => 'Something went wrong sending your guide. Please email logan@shimmerlabs.co and we will get it to you.'], 502);
    }

    $hits[] = time();
    @file_put_contents($ipFile, json_encode($hits));

    return $json(['ok' => true]);
    } catch (\Throwable $e) {
      error_log('[ghl.lead] EXCEPTION ' . $e->getMessage());
      return $json(['ok' => false, 'error' => 'Something went wrong. Please email logan@shimmerlabs.co.'], 500);
    }
  },

  // Validates an AI Concierge intake submission and upserts it into GHL with
  // the full intake answers in one custom field, then tags 'concierge-intake'.
  'ghl.intake' => function () {
    $json = fn($data, $code = 200) => new Kirby\Cms\Response(json_encode($data), 'application/json', $code);

    try {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) {
      return $json(['ok' => false, 'error' => 'Invalid request.'], 400);
    }

    // Honeypot: a real user never fills this. Silently accept so bots stop.
    if (trim((string)($body['company_url'] ?? '')) !== '') {
      return $json(['ok' => true]);
    }

    $clean = fn($v) => trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($v ?? '')));
    $firstName  = $clean($body['first_name'] ?? '');
    $email      = strtolower($clean($body['email'] ?? ''));
    $phone      = $clean($body['phone'] ?? '');
    $business   = $clean($body['business'] ?? '');
    $teamSize   = $clean($body['team_size'] ?? '');
    $tasks      = $clean($body['tasks'] ?? '');
    $payToNever = $clean($body['pay_to_never'] ?? '');
    $tools      = $clean($body['tools'] ?? '');
    $triedAi    = $clean($body['tried_ai'] ?? '');
    $tier       = $clean($body['tier'] ?? '');
    $startWith  = $clean($body['start_with'] ?? 'not-sure');
    $scanId     = preg_match('/^[0-9a-f-]{20,40}$/i', (string)($body['scan_id'] ?? '')) ? (string)$body['scan_id'] : '';
    $sourcePage = substr(preg_replace('~[^a-z0-9/_-]~i', '', (string)($body['source_page'] ?? '')), 0, 120);

    $errors = [];
    if ($firstName === '' || mb_strlen($firstName) > 100) { $errors[] = 'first_name'; }
    if ($email === '' || mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'email'; }
    if ($phone === '' || mb_strlen($phone) > 30 || !preg_match('/^[0-9+()\s.-]{7,}$/', $phone)) { $errors[] = 'phone'; }
    if (mb_strlen($business) < 2 || mb_strlen($business) > 200) { $errors[] = 'business'; }
    if (!in_array($teamSize, option('ghl.teamSizes'), true)) { $errors[] = 'team_size'; }
    if ($tasks === '' || mb_strlen($tasks) > 1000) { $errors[] = 'tasks'; }
    if ($payToNever === '' || mb_strlen($payToNever) > 500) { $errors[] = 'pay_to_never'; }
    if (mb_strlen($tools) > 300) { $errors[] = 'tools'; }
    if (mb_strlen($triedAi) > 500) { $errors[] = 'tried_ai'; }
    if (!in_array($tier, option('ghl.conciergeTiers'), true)) { $errors[] = 'tier'; }
    if (!in_array($startWith, option('ghl.startWith'), true)) { $startWith = 'not-sure'; }
    if (!empty($errors)) {
      return $json(['ok' => false, 'error' => 'Please double-check the form and try again.', 'fields' => $errors], 422);
    }

    // Rate limit by IP: 5 per hour (shared style with ghl.lead, separate files).
    $dir = kirby()->root('index') . '/site/cache/ratelimit';
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ip = trim(explode(',', $ip)[0]);
    $ipFile = $dir . '/intake_ip_' . md5($ip) . '.json';
    $hits = is_file($ipFile) ? (json_decode(file_get_contents($ipFile), true) ?: []) : [];
    $cutoff = time() - 3600;
    $hits = array_values(array_filter($hits, fn($t) => $t > $cutoff));
    if (count($hits) >= 5) {
      return $json(['ok' => false, 'error' => 'Too many submissions from this connection. Please try again later or email logan@shimmerlabs.co.'], 429);
    }

    $pit = option('ghl.env')('GHL_PIT_TOKEN');
    $loc = option('ghl.env')('GHL_LOCATION_ID');
    if (!str_starts_with($pit, 'pit-') || $loc === '') {
      error_log('[ghl.intake] Missing GHL_PIT_TOKEN/GHL_LOCATION_ID');
      return $json(['ok' => false, 'error' => 'We could not process that just now. Please email logan@shimmerlabs.co with your answers.'], 503);
    }
    $base   = option('ghl.api.base');
    $fields = option('ghl.api.fields');
    $hdr = [
      'Authorization: Bearer ' . $pit,
      'Version: ' . option('ghl.api.version'),
      'Content-Type: application/json',
      'Accept: application/json',
    ];
    $api = function (string $path, array $body) use ($base, $hdr) {
      $ch = curl_init($base . $path);
      curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_HTTPHEADER     => $hdr,
        CURLOPT_POSTFIELDS     => json_encode($body),
      ]);
      $resp = curl_exec($ch);
      $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $err  = curl_error($ch);
      curl_close($ch);
      return [$code, $resp, $err];
    };

    $tierLabel = $tier === 'on-site'
      ? 'Prefers on-site sessions'
      : 'Mostly remote, on site when needed';
    $tiers = option('concierge.tiers');
    $priceTier = $tiers[$teamSize] ?? ['name' => 'Crew', 'price' => 1500];
    // Founding offer (next 5 clients): one tier down, locked. Solo goes to $750.
    $tierOrder = array_keys($tiers);
    $idx = array_search($teamSize, $tierOrder, true);
    $foundingPrice = $priceTier['name'] === 'Custom' ? $priceTier['price']
      : ($idx === false || $idx === 0 ? 750 : $tiers[$tierOrder[$idx - 1]]['price']);
    $assessPrice = option('assessment.prices')[$teamSize] ?? 1500;
    $money = fn($n) => '$' . number_format($n);
    // Customer-facing words only: the site never says "Crew" or "Shop" to a lead.
    $startLabel = match ($startWith) {
      'assessment' => 'Operations Assessment',
      'concierge'  => 'AI Concierge',
      default      => 'Not sure yet, start with a free Snapshot call',
    };
    $priceLine = match ($startWith) {
      'assessment' => 'PRICING: Assessment ' . $money($assessPrice) . ' one time for a team of ' . $teamSize . ', half credited to your first Concierge month if you continue within 30 days',
      'concierge'  => 'PRICING: AI Concierge ' . $money($foundingPrice) . '/mo for a team of ' . $teamSize . ' at the founding price (regular ' . $money($priceTier['price']) . '/mo), locked in',
      default      => 'PRICING, IF IT HELPS: Assessment ' . $money($assessPrice) . ' one time, or the AI Concierge from ' . $money($foundingPrice) . '/mo for a team of ' . $teamSize . ' with the founding offer. Nothing is decided until we talk',
    };
    $submittedAt = (new DateTime('now', new DateTimeZone('America/Chicago')))->format('M j, Y g:i A T');
    $intakeBlock =
      "START WITH: " . $startLabel . "\n" .
      $priceLine . "\n" .
      "MEETING PREFERENCE: " . $tierLabel . "\n" .
      "TASKS EATING THE WEEK:\n" . mb_substr($tasks, 0, 1000) . "\n\n" .
      "WOULD PAY MOST TO NEVER DO AGAIN:\n" . mb_substr($payToNever, 0, 500) . "\n\n" .
      "CURRENT TOOLS: " . ($tools !== '' ? mb_substr($tools, 0, 300) : '(not given)') . "\n" .
      "TRIED WITH AI SO FAR: " . ($triedAi !== '' ? mb_substr($triedAi, 0, 500) : '(not given)') . "\n" .
      ($scanId !== '' ? "WEBSITE SCAN: " . url('scan') . "?id=" . $scanId . "\n" : '') .
      "SUBMITTED: " . $submittedAt . " from /" . $sourcePage;

    $upsertBody = [
      'locationId'   => $loc,
      'firstName'    => mb_substr($firstName, 0, 100),
      'email'        => $email,
      'phone'        => $phone,
      'companyName'  => mb_substr($business, 0, 200),
      'customFields' => [
        ['id' => $fields['team_size'],        'field_value' => $teamSize],
        ['id' => $fields['source_page'],      'field_value' => $sourcePage],
        ['id' => $fields['concierge_intake'], 'field_value' => $intakeBlock],
      ],
    ];
    [$c1, $r1, $e1] = $api('/contacts/upsert', $upsertBody);
    if ($e1 || $c1 < 200 || $c1 >= 300) {
      error_log('[ghl.intake] upsert ' . $c1 . ': ' . $e1 . ' ' . substr((string)$r1, 0, 200));
      return $json(['ok' => false, 'error' => 'Something went wrong saving your answers. Please email logan@shimmerlabs.co.'], 502);
    }
    $decoded   = json_decode((string)$r1, true);
    $contactId = $decoded['contact']['id'] ?? ($decoded['id'] ?? '');
    if ($contactId === '') {
      error_log('[ghl.intake] upsert returned no contact id: ' . substr((string)$r1, 0, 200));
      return $json(['ok' => false, 'error' => 'Something went wrong. Please email logan@shimmerlabs.co.'], 502);
    }

    [$c2, $r2, $e2] = $api('/contacts/' . rawurlencode($contactId) . '/tags', ['tags' => ['concierge-intake']]);
    if ($e2 || $c2 < 200 || $c2 >= 300) {
      error_log('[ghl.intake] add-tag ' . $c2 . ' (' . $contactId . '): ' . $e2 . ' ' . substr((string)$r2, 0, 200));
      return $json(['ok' => false, 'error' => 'Almost there. We saved your answers but hit a snag. Please email logan@shimmerlabs.co.'], 502);
    }

    // Drop the lead into the sales pipeline so it shows up in GHL's
    // opportunity view. Best effort: a pipeline hiccup never loses the lead.
    // One company = one deal: if an open opportunity for the same business
    // was created in the last 30 days, don't open a second one; leave a note
    // on the original contact pointing at this teammate instead.
    $pipe = option('ghl.pipeline');
    $oppName  = match ($startWith) { 'assessment' => 'Assessment', 'concierge' => 'Concierge', default => 'Snapshot call' };
    $oppValue = match ($startWith) { 'assessment' => $assessPrice, 'concierge' => $foundingPrice, default => 0 };
    $existing = null;
    $chS = curl_init($base . '/opportunities/search?' . http_build_query([
      'location_id' => $loc, 'pipeline_id' => $pipe['id'], 'status' => 'open', 'q' => mb_substr($business, 0, 80), 'limit' => 20,
    ]));
    curl_setopt_array($chS, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_HTTPHEADER => $hdr]);
    $sResp = curl_exec($chS); curl_close($chS);
    $norm = fn($v) => preg_replace('/[^a-z0-9]/', '', strtolower((string)$v));
    foreach ((json_decode((string)$sResp, true)['opportunities'] ?? []) as $o) {
      $sameCompany = $norm($business) !== '' && $norm($o['contact']['companyName'] ?? '') === $norm($business);
      $recent = strtotime($o['createdAt'] ?? '1970-01-01') > time() - 30 * 86400;
      $otherContact = ($o['contact']['id'] ?? $o['contactId'] ?? '') !== $contactId;
      if ($sameCompany && $recent && $otherContact) { $existing = $o; break; }
    }
    if ($existing) {
      $ownerId = $existing['contact']['id'] ?? $existing['contactId'] ?? '';
      if ($ownerId !== '') {
        $api('/contacts/' . rawurlencode($ownerId) . '/notes', [
          'userId' => $ownerId,
          'body'   => 'Another intake from ' . $business . ': ' . $firstName . ' (' . $email . ', ' . $phone . ') on ' . $submittedAt . '. Wants to start with: ' . $startLabel . '. Full answers are on their own contact record. No second opportunity was created.',
        ]);
      }
      $api('/contacts/' . rawurlencode($contactId) . '/tags', ['tags' => ['same-company-intake']]);
    } else {
      [$c3, $r3, $e3] = $api('/opportunities/', [
        'locationId'      => $loc,
        'pipelineId'      => $pipe['id'],
        'pipelineStageId' => $pipe['leadStageId'],
        'contactId'       => $contactId,
        'name'            => $oppName . ' - ' . mb_substr($firstName, 0, 50) . ' (' . mb_substr($business, 0, 80) . ')',
        'status'          => 'open',
        'monetaryValue'   => $oppValue,
      ]);
      if ($e3 || $c3 < 200 || $c3 >= 300) {
        error_log('[ghl.intake] opportunity ' . $c3 . ' (' . $contactId . '): ' . $e3 . ' ' . substr((string)$r3, 0, 200));
      }
    }

    // Auto-reply to the client, CC Logan with the full intake answers.
    // Best effort: an email hiccup never loses the lead (it's already in GHL).
    $resendKey = option('ghl.env')('RESEND_API_KEY');
    if ($resendKey !== '') {
      $esc = fn($v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
      $emailHtml =
        '<div style="font-family: -apple-system, Segoe UI, Roboto, sans-serif; max-width: 560px; margin: 0 auto; color: #1a1a2e;">' .
        '<p>Hey ' . $esc($firstName) . ',</p>' .
        '<p>Got your intake. This is exactly what we build the first conversation around, so thank you for the detail.</p>' .
        '<p><strong>What happens next:</strong> ' . match ($startWith) {
          'assessment' => 'You picked the Operations Assessment. Logan will reply within one business day with two or three dates for the on-site day. Two weeks after that you get the written plan, digital and printed, and we walk through it together.',
          'concierge'  => 'You picked the AI Concierge. Logan will text or email you within one business day to set up your first working session.',
          default      => 'Logan will reply within one business day with a time for a free 30-minute snapshot call. We look at what is eating your week and tell you plainly whether the Operations Assessment or the AI Concierge is the right next step, or neither.',
        } . ' No phone trees, no scheduling links, just a person.</p>' .
        '<hr style="border:none;border-top:1px solid #eee;margin:24px 0;">' .
        '<p style="font-size:14px;color:#555;"><strong>Your answers, for the record:</strong></p>' .
        '<p style="font-size:14px;color:#555;white-space:pre-line;">' . $esc($intakeBlock) . '</p>' .
        '<p style="font-size:14px;color:#555;">Business: ' . $esc($business) . ' &middot; Team: ' . $esc($teamSize) . ' &middot; Phone: ' . $esc($phone) . '</p>' .
        '<p>Talk soon,<br>Logan Shimmer<br>Shimmer Labs &middot; Stillwater, OK<br>(405) 880-6674</p>' .
        '</div>';
      $mailPayload = json_encode([
        'from'    => 'Logan Shimmer <logan@shimmerlabs.co>',
        'to'      => [$email],
        'cc'      => ['logan@shimmerlabs.co'],
        'subject' => 'Got your intake, ' . mb_substr($firstName, 0, 50),
        'html'    => $emailHtml,
      ]);
      $ch = curl_init('https://api.resend.com/emails');
      curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => [
          'Authorization: Bearer ' . $resendKey,
          'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS     => $mailPayload,
      ]);
      $mailResp = curl_exec($ch);
      $mailCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      if ($mailCode < 200 || $mailCode >= 300) {
        error_log('[ghl.intake] resend ' . $mailCode . ': ' . substr((string)$mailResp, 0, 200));
      }
    } else {
      error_log('[ghl.intake] RESEND_API_KEY missing, intake email skipped');
    }

    $hits[] = time();
    @file_put_contents($ipFile, json_encode($hits));
    return $json(['ok' => true]);
    } catch (\Throwable $e) {
      error_log('[ghl.intake] EXCEPTION ' . $e->getMessage());
      return $json(['ok' => false, 'error' => 'Something went wrong. Please email logan@shimmerlabs.co.'], 500);
    }
  },


  // Routes
  'routes' => [
    // /_scan — start a new scan (POST). A bare GET is a crawler that found the path
    // in main.js (Search Console filed it as Not found, Nov 2026): send it to the scanner.
    [
      'pattern' => '_scan',
      'method'  => 'GET|HEAD|POST',
      'action'  => function() {
        if (kirby()->request()->method() !== 'POST') {
          go(url('services/concierge') . '#scanner', 301);
        }
        return option('scanner.proxy')();
      }
    ],
    // /_scan/{id}/lead — lead capture (POST)
    [
      'pattern' => '_scan/(:any)/lead',
      'method'  => 'GET|POST',
      'action'  => function($id) {
        return option('scanner.proxy')($id . '/lead');
      }
    ],
    // /_scan/{id} — fetch results (GET)
    [
      'pattern' => '_scan/(:any)',
      'method'  => 'GET|POST',
      'action'  => function($id) {
        return option('scanner.proxy')($id);
      }
    ],
    // /Basecamp-Workbook: the link in the Nov 2026 Basecamp email is capitalized.
    // Page folders are lowercase and the server is case-sensitive, so match any casing.
    [
      'pattern' => '(?i:basecamp-workbook)',
      'action'  => function() {
        return page('basecamp-workbook');
      }
    ],
    // The workbook itself, shown inside the /Basecamp-Workbook page (a standalone print-styled HTML file)
    [
      'pattern' => '(?i:basecamp-workbook)/full',
      'action'  => function() {
        $file = kirby()->root('index') . '/assets/basecamp/workbook.html';
        return is_file($file)
          ? new Kirby\Cms\Response(file_get_contents($file), 'text/html')
          : false;
      }
    ],
    // /lunch-learn — page retired Aug 2026; old links go to office hours
    [
      'pattern' => 'lunch-learn',
      'action'  => function() {
        go(url('office-hours'), 301);
      }
    ],
    // /_lead — guide-form intake, validates then forwards to GHL
    [
      'pattern' => '_lead',
      'method'  => 'POST',
      'action'  => function() {
        return option('ghl.lead')();
      }
    ],
    // GET on the POST-only endpoints: send crawlers somewhere real instead of a 404
    // (Search Console flagged /_lead as Not found, Oct 2026; bare /lead, Nov 2026)
    [
      'pattern' => '(_lead|lead|_intake)',
      'method'  => 'GET|HEAD',
      'action'  => function($which) {
        go(url($which === '_intake' ? 'intake' : 'contact'), 301);
      }
    ],
    // /_intake — AI Concierge intake form, validates then upserts into GHL
    [
      'pattern' => '_intake',
      'method'  => 'POST',
      'action'  => function() {
        return option('ghl.intake')();
      }
    ],
    // /sql-guide — serve the standalone SQL reference page
    [
      'pattern' => 'sql-guide',
      'action'  => function() {
        $file = kirby()->root('index') . '/assets/sql-reference.html';
        return is_file($file)
          ? new Kirby\Cms\Response(file_get_contents($file), 'text/html')
          : false;
      }
    ],
    // Retired page: /event-video -> /services/assessment
    [
      'pattern' => 'event-video',
      'action'  => function() {
        header('Location: ' . url('services/assessment'), true, 301);
        exit;
      }
    ],
    // Legacy redirect: /projects -> /case-studies
    [
      'pattern' => 'projects',
      'action'  => function() {
        header('Location: ' . url('case-studies'), true, 301);
        exit;
      }
    ],
    [
      'pattern' => 'projects/(:all)',
      'action'  => function($path) {
        // Old project slugs that became case studies under a different name.
        $renamed = [
          'taddy-api'           => 'taddy-api-integrations',
          'taddy-api-nodes'     => 'taddy-api-integrations',
          'n8n-taddy-api'       => 'taddy-api-integrations',
          '_n8n-taddy-api'      => 'taddy-api-integrations',
          'n8n_taddy_api_nodes' => 'taddy-api-integrations',
          'shopify-store-app'   => 'flowmint',
        ];
        $slug = $renamed[$path] ?? $path;
        // Only redirect to a case study that actually exists; otherwise the index.
        $target = page('case-studies/' . $slug) ? 'case-studies/' . $slug : 'case-studies';
        header('Location: ' . url($target), true, 301);
        exit;
      }
    ],
    // Retired service pages (pre-2026 positioning) -> current custom-apps page
    [
      'pattern' => 'services/(full-stack-saas|idea-to-web-app|ios-apps|wireframe-to-web-app|mobile-apps|web-apps|shopify)',
      'action'  => function() {
        header('Location: ' . url('services/custom-apps'), true, 301);
        exit;
      }
    ],
    // Old project slugs that never became case studies (the old catch-all
    // sent them to /case-studies/<slug>, which 404s). Land on the index.
    [
      'pattern' => 'case-studies/(amazon-price-tracker|apify-gov-monitor|apify-contracts|off-the-apps-ok|shopify-store-app|taddy-api-nodes|n8n-taddy-api|_n8n-taddy-api|curbcheck|velvet-fudge|ottomate)',
      'action'  => function() {
        header('Location: ' . url('case-studies'), true, 301);
        exit;
      }
    ],
    // Case study slug renames
    [
      'pattern' => 'case-studies/n8n_taddy_api_nodes',
      'action'  => function() {
        header('Location: ' . url('case-studies/taddy-api-integrations'), true, 301);
        exit;
      }
    ],
    // Services index has no real content yet; send to the flagship service
    [
      'pattern' => 'services',
      'action'  => function() {
        header('Location: ' . url('services/sidecar'), true, 301);
        exit;
      }
    ],

    // QR redirects for printed collateral (Chamber bag drop cards).
    // 302 on purpose: destinations may change and scanners cache 301s.
    // Clicks append to site/logs/qr-clicks.log since server-side redirects
    // never reach GA4.
    [
      'pattern' => 'chamber',
      'action'  => function() {
        $log = kirby()->root('site') . '/logs/qr-clicks.log';
        @mkdir(dirname($log), 0755, true);
        @file_put_contents($log, date('c') . " chamber\n", FILE_APPEND);
        header('Location: ' . url('contact') . '?utm_source=chamber-bag-drop&utm_medium=qr&utm_campaign=new-member-bag', true, 302);
        exit;
      }
    ],
    [
      'pattern' => 'skool',
      'action'  => function() {
        $log = kirby()->root('site') . '/logs/qr-clicks.log';
        @mkdir(dirname($log), 0755, true);
        @file_put_contents($log, date('c') . " skool\n", FILE_APPEND);
        header('Location: https://www.skool.com/main-street-ai-2900/about?utm_source=chamber-bag-drop&utm_medium=qr', true, 302);
        exit;
      }
    ],

    // SEO: Sitemap
    [
      'pattern' => 'sitemap.xml',
      'action'  => function() {
        $sitemap = [];
        $site = site();

        // Add homepage
        $sitemap[] = [
          'url' => $site->url(),
          'lastmod' => $site->homePage()->updated()->or('2026-09-28')->toString(),
          'priority' => '1.0',
          'changefreq' => 'weekly'
        ];

        // Add all listed pages (excluding error, offline, notes)
        $pages = $site->index()->listed()->not(['error', 'offline', 'notes']);

        // Also include specific unlisted pages we want indexed
        $extraPages = [
          'about',
          'contact',
          'case-studies',
          'comparison',
          'stillwater-ai-consultant',
          'services/sidecar',
          'services/concierge',
          'services/assessment',
          'oklahoma-city-ai-consultant',
          'tulsa-ai-consultant',
          'services/custom-apps',
          'services/api-integrations',
          'ai-agents-guide',
          'ai-security-business',
          'ai-security-education',
          'automate-first',
          'landscapers',
          'plumbers',
          'roofers',
          'sbu',
          'notes',
          'notes/cost-to-automate-invoicing',
          'notes/can-ai-read-handwriting',
          'notes/automate-without-new-software',
          'notes/stop-re-explaining-to-ai',
          'notes/ai-employee-schedule',
          'office-hours',
          'ai-starter-kit',
          'presentations',
        ];
        foreach ($extraPages as $slug) {
          if ($p = $site->find($slug)) {
            $pages = $pages->add($p);
          }
        }

        foreach ($pages as $page) {
          // Set priority based on page depth
          $priority = match($page->depth()) {
            1 => '0.8',
            2 => '0.6',
            default => '0.4'
          };

          $sitemap[] = [
            'url' => $page->url(),
            'lastmod' => ($page->updated()->isNotEmpty() ? $page->updated()->toDate('Y-m-d') : ($page->date()->isNotEmpty() ? $page->date()->toDate('Y-m-d') : '2026-09-21')),
            'priority' => $priority,
            'changefreq' => $page->isHomePage() ? 'weekly' : 'monthly'
          ];
        }

        // Static (non-Kirby) pages served from webroot directories
        $sitemap[] = [
          'url' => $site->url() . '/business-at-lunch/',
          'lastmod' => '2026-08-25',
          'priority' => '0.4',
          'changefreq' => 'monthly'
        ];
        $sitemap[] = [
          'url' => $site->url() . '/riata-center/',
          'lastmod' => '2026-09-24',
          'priority' => '0.4',
          'changefreq' => 'monthly'
        ];
        $sitemap[] = [
          'url' => $site->url() . '/intro-entrepreneurship/',
          'lastmod' => '2026-10-01',
          'priority' => '0.4',
          'changefreq' => 'monthly'
        ];
        $sitemap[] = [
          'url' => $site->url() . '/fashion/',
          'lastmod' => '2026-10-19',
          'priority' => '0.4',
          'changefreq' => 'monthly'
        ];
        $sitemap[] = [
          'url' => $site->url() . '/basecamp/',
          'lastmod' => '2026-11-15',
          'priority' => '0.4',
          'changefreq' => 'monthly'
        ];

        // Generate XML
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        foreach ($sitemap as $item) {
          $xml .= '  <url>' . PHP_EOL;
          $xml .= '    <loc>' . htmlspecialchars($item['url']) . '</loc>' . PHP_EOL;
          $xml .= '    <lastmod>' . $item['lastmod'] . '</lastmod>' . PHP_EOL;
          $xml .= '    <changefreq>' . $item['changefreq'] . '</changefreq>' . PHP_EOL;
          $xml .= '    <priority>' . $item['priority'] . '</priority>' . PHP_EOL;
          $xml .= '  </url>' . PHP_EOL;
        }

        $xml .= '</urlset>';

        return new Kirby\Cms\Response($xml, 'application/xml');
      }
    ]
  ]
];
