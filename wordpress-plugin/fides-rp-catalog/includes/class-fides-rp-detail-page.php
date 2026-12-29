<?php
/**
 * [fides_rp_detail] — server-rendered issuer record (design pilot).
 *
 * Header follows the organization and connector catalogs: logo, organization link, listing,
 * Visit website, Edit when allowed, likes and share. Sections: Overview, Use cases, Learn more,
 * Credentials, Wallets, Issuers, Specifications.
 *
 * @package fides-rp-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_RP_Detail_Page {

    private const NOT_PROVIDED = 'Not provided';
    private const ICON_GLOBE = '<svg class="fides-cx-btn__icon" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>';
    private const ICON_EDIT  = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>';
    private const ICON_SHARE = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>';
    private const ICON_LINKEDIN = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.13 1.45-2.13 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.59 0 4.26 2.36 4.26 5.43v6.31zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 1 1 0 4.12zM7.11 20.45H3.56V9h3.55v11.45zM22.23 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.46c.98 0 1.77-.77 1.77-1.73V1.73C24 .77 23.21 0 22.23 0z"/></svg>';
    private const ICON_LINK = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';
    private const REL_PREVIEW = 2;

    private static function tx(string $text): string {
        return Fides_RP_Design::translated($text);
    }
    private const ICON_IMAGE = '<svg class="fides-cx-media__icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg>';

    public static function bootstrap(): void {
        add_shortcode('fides_rp_detail', array(__CLASS__, 'shortcode'));
    }

    /** @param array<string, string>|string $atts */
    public static function shortcode($atts = array()): string {
        $atts = shortcode_atts(array('id' => '', 'listing_url' => ''), is_array($atts) ? $atts : array(), 'fides_rp_detail');
        if (! Fides_RP_Design::available()) {
            return '';
        }
        Fides_RP_Design::enqueue();
        if (has_action('fides_assistant_enqueue_headless') !== false) {
            do_action('fides_assistant_enqueue_headless');
        }
        $listing = trim((string) $atts['listing_url']);
        if ($listing === '') {
            $listing = Fides_RP_Design::listing_url();
        } elseif ($listing[0] === '/' && strpos($listing, '//') !== 0) {
            $listing = home_url($listing);
        }
        $item = Fides_RP_Design::find(Fides_RP_Design::requested_id((string) $atts['id']));
        if ($item === null) {
            return '<div class="fides-ds fides-cx fides-cx-detail"><div class="fides-ds-page fides-cx-state fides-cx-state--missing">'
                . '<p class="fides-ds-kicker">' . esc_html(self::tx('Relying party')) . '</p>'
                . '<h1 class="fides-ds-heading-2 fides-ssr-detail__name">' . esc_html(self::tx('This relying party is not in the current FIDES catalog.')) . '</h1>'
                . '<p><a class="fides-ds-action-link" href="' . esc_url($listing) . '"><span aria-hidden="true">←</span> <span>' . esc_html(self::tx('All relying parties')) . '</span></a></p>'
                . '</div></div>';
        }
        return self::render($item, $listing);
    }

    /** @param array<string, mixed> $item */
    public static function render(array $item, string $listing_url): string {
        if (class_exists('Fides_DS_Glossary')) {
            Fides_DS_Glossary::reset();
        }
        $id          = (string) $item['id'];
        $name        = (string) $item['name'];
        $org_name    = Fides_RP_Design::organization_name($item);
        $org_url     = Fides_RP_Design::organization_url($item);
        $country     = Fides_RP_Design::country_label(Fides_RP_Design::country_code($item));
        $listing     = Fides_RP_Design::listing_label($item);
        $description = self::paragraphs(trim((string) ($item['description'] ?? '')));
        $page_url    = Fides_RP_Design::detail_url($id);
        $update_url  = Fides_RP_Design::update_url($item);
        $website     = Fides_RP_Design::website_url($item);
        $docs        = Fides_RP_Design::documentation_url($item);
        $track       = Fides_RP_Design::analytics_attrs($item);
        $likes       = Fides_RP_Design::likes($id);
        $explorer    = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $kicker      = $country;

        $sections = array(
            'overview'          => self::tx('Overview'),
            'use-cases'         => self::tx('Use cases'),
            'credentials'       => self::tx('Credentials'),
            'supported-wallets' => self::tx('Wallets'),
            'issuers'           => self::tx('Issuers'),
            'specifications'    => self::tx('Specifications'),
        );

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-detail fides-cx-rp-detail" data-rp-id="<?php echo esc_attr($id); ?>"<?php echo Fides_RP_Design::analytics_attrs($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
  <div class="fides-ds-page fides-cx__page">
    <?php
    echo class_exists('Fides_DS_Detail_Top') ? Fides_DS_Detail_Top::render(array( // phpcs:ignore WordPress.Security.EscapeOutput
        'back_url'     => $listing_url,
        'back_label'   => self::tx('Back'),
        'back_attrs'   => array('data-fides-ds-back' => 'rp', 'data-fides-ds-back-id' => $id),
        'crumbs'       => array(array(self::tx('Ecosystem Explorer'), $explorer), array(self::tx('Relying Parties'), $listing_url), array($name, '')),
        'page_header'  => true,
        'return_label' => self::tx('Back to results'),
    )) : '';
    ?>

    <header class="fides-cx-hero">
      <div class="fides-cx-hero__identity">
        <h1 class="fides-cx-hero__title fides-ssr-detail__name" data-no-translation><?php echo esc_html($name); ?></h1>
        <?php if ($org_name !== '') : ?>
          <p class="fides-cx-hero__provider"><?php
            if ($org_url !== '') {
                echo '<a class="fides-cx-hero__org" href="' . esc_url($org_url) . '" data-sales-track="org-link" data-link-type="organization" data-no-translation' . $track . '>' . esc_html($org_name) . '</a>';
            } else {
                echo '<span data-no-translation>' . esc_html($org_name) . '</span>';
            }
          ?></p>
        <?php endif; ?>
        <?php if ($kicker !== '' || $listing !== '') : ?>
          <p class="fides-cx-hero__meta"><?php
            echo esc_html($kicker);
            if ($kicker !== '' && $listing !== '') {
                echo ' · ';
            }
            echo self::listing_html($item); // phpcs:ignore WordPress.Security.EscapeOutput
          ?></p>
        <?php endif; ?>
      </div>
      <div class="fides-cx-hero__side">
        <div class="fides-cx-hero__logo"><?php echo Fides_RP_Overview::logo_html($item, true); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
      </div>
    </header>

    <div class="fides-cx-actionsrow">
      <?php if ($website !== '') : ?>
        <a class="fides-cx-btn fides-cx-btn--primary" href="<?php echo esc_url(Fides_RP_Design::outbound_url($website)); ?>" rel="noopener" target="_blank" data-sales-track="wallet-link" data-link-type="website"<?php echo $track; // phpcs:ignore WordPress.Security.EscapeOutput ?>><span class="fides-cx-btn__label"<?php echo Fides_RP_Design::no_translation_attr(); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html(self::tx('Visit website')); ?> <span aria-hidden="true">↗</span></span><span class="fides-ds-visually-hidden"><?php echo esc_html(' ' . self::tx('(opens in a new tab)')); ?></span></a>
      <?php endif; ?>
      <?php if ($docs !== '') : ?>
        <a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url(Fides_RP_Design::outbound_url($docs)); ?>" rel="noopener" target="_blank" data-sales-track="wallet-link" data-link-type="documentation"<?php echo $track; // phpcs:ignore WordPress.Security.EscapeOutput ?>><span class="fides-cx-btn__label"<?php echo Fides_RP_Design::no_translation_attr(); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html(self::tx('Documentation')); ?> <span aria-hidden="true">↗</span></span><span class="fides-ds-visually-hidden"><?php echo esc_html(' ' . self::tx('(opens in a new tab)')); ?></span></a>
      <?php endif; ?>
      <?php if ($update_url !== '') : ?>
        <a class="fides-cx-btn fides-cx-btn--outline fides-cx-edit" href="<?php echo esc_url($update_url); ?>" data-cx-edit aria-label="<?php echo esc_attr(self::tx('Edit this listing')); ?>"><?php echo self::ICON_EDIT; // phpcs:ignore WordPress.Security.EscapeOutput ?><span<?php echo Fides_RP_Design::no_translation_attr(); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html(self::tx('Edit')); ?></span></a>
      <?php endif; ?>
      <div class="fides-cx-actionsrow__end">
        <?php if (has_action('fides_assistant_enqueue_headless') !== false) : ?>
          <button type="button" class="fides-cx-btn fides-cx-btn--primary fides-cx-ask" data-cx-ask-fides="record" data-cx-ask-prefill="<?php echo esc_attr(sprintf(self::tx('What is %s and which credentials does it accept?'), $name)); ?>" data-cx-ask-placeholder="<?php echo esc_attr(self::tx('Ask anything about relying parties…')); ?>"><span<?php echo Fides_RP_Design::no_translation_attr(); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html(self::tx('Ask FIDES')); ?></span><span class="fides-ds-visually-hidden"><?php echo esc_html(self::tx(' about this relying party')); ?></span></button>
        <?php endif; ?>
        <?php echo self::likes_html($id, $likes, $page_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <?php echo self::share_html($page_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </div>
    </div>

    <nav class="fides-cx-tabs" aria-label="<?php echo esc_attr(self::tx('On this page')); ?>" data-cx-tabs>
      <ul>
        <?php $first = true; foreach ($sections as $anchor => $label) : ?>
          <li><a href="#<?php echo esc_attr($anchor); ?>"<?php echo $first ? ' aria-current="true"' : ''; ?><?php echo Fides_RP_Design::no_translation_attr(); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html($label); ?></a></li>
        <?php $first = false; endforeach; ?>
      </ul>
    </nav>

    <div class="fides-cx-detail__body">
      <section class="fides-cx-section" id="overview" aria-labelledby="overview-title">
        <h2 class="fides-cx-h2" id="overview-title"<?php echo Fides_RP_Design::no_translation_attr(); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html(self::tx('Overview')); ?></h2>
        <div class="fides-cx-about fides-rp-overview">
          <div class="fides-cx-about__text">
            <?php if ($description) : ?>
              <div class="fides-cx-desc fides-cx-desc--full" data-cx-desc>
                <div class="fides-cx-desc__body fides-ds-prose" id="fides-cx-desc-body" data-no-translation><?php echo self::paragraphs_html($description); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
                <button type="button" class="fides-cx-desc__toggle" aria-controls="fides-cx-desc-body" aria-expanded="false" data-cx-desc-toggle hidden><span data-cx-desc-more><?php echo esc_html(self::tx('Show more')); ?></span><span data-cx-desc-less hidden><?php echo esc_html(self::tx('Show less')); ?></span></button>
              </div>
            <?php else : ?>
              <p class="fides-cx-muted"><?php echo esc_html(self::tx('No description provided yet.')); ?></p>
            <?php endif; ?>
            <?php echo self::service_overview_panel($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </div>
          <?php echo self::media_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
      </section>

      <?php echo self::use_cases_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>

      <?php if (Fides_RP_Design::learn_links()) : ?>
      <aside class="fides-cx-learn fides-cx-learn--inline fides-rp-learn" aria-labelledby="fides-cx-learn-title">
        <h3 class="fides-cx-learn__title" id="fides-cx-learn-title"><?php echo esc_html(self::tx('Learn more')); ?></h3>
        <ul class="fides-cx-learn__list">
          <?php foreach (Fides_RP_Design::learn_links() as $link) : ?>
            <li><a class="fides-cx-learn__link" href="<?php echo esc_url($link[1]); ?>"><?php echo esc_html($link[0]); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </aside>
      <?php endif; ?>

      <?php echo self::credentials_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php echo self::wallets_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php echo self::issuers_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php echo self::specifications_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>

      <?php $updated = Fides_RP_Design::updated_date($item); ?>
      <?php if ($updated !== '') : ?>
        <p class="fides-cx-updated"><span><?php echo esc_html(self::tx('Last updated')); ?></span> <time datetime="<?php echo esc_attr(gmdate('Y-m-d', Fides_RP_Design::updated_ts($item))); ?>" data-no-translation><?php echo esc_html($updated); ?></time></p>
      <?php endif; ?>
    </div>
    <?php echo class_exists('Fides_DS_Glossary') ? Fides_DS_Glossary::templates() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /** Field label with an (i) when the vocabulary has a definition for this key. */
    private static function term(string $label, string $key): string {
        $shown = esc_html(self::tx($label));
        if (! class_exists('Fides_DS_Glossary')) {
            return $shown;
        }
        $entry = Fides_RP_Design::vocabulary_entry_for($key);
        $info  = self::info_html($label, $key, $entry);
        return $info === '' ? $shown : '<span class="fides-cx-termhead"><span>' . $shown . '</span>' . $info . '</span>';
    }

    /** The small (i) button alone. Empty when the entry has no description. */
    private static function info_html(string $label, string $key, array $entry): string {
        if (! $entry || strpos(Fides_DS_Glossary::term(self::tx($label), $key, $entry), '<button') !== 0) {
            return '';
        }
        $name = 'Definition of ' . (strlen($label) > 1 && ctype_upper($label[1]) ? $label : lcfirst($label));
        return self::info_button(Fides_DS_Glossary::template_id($key), self::tx($name));
    }

    private static function format_term(string $code): string {
        $label = Fides_RP_Design::format_label($code);
        $html  = Fides_RP_Design::term_html($code, $label);
        if ($html !== esc_html($label)) {
            return $html;
        }
        $keys = array(
            'SD-JWT VC' => 'SD-JWT-VC',
            'ISO mDoc'  => 'mdoc',
            'mDoc'      => 'mdoc',
            'JWT VC'    => 'JWT-VC',
            'AnonCreds' => 'AnonCreds',
        );
        $key = $keys[ $label ] ?? $label;
        return Fides_RP_Design::term_html($key, $label);
    }

    private static function protocol_term(string $protocol): string {
        $html = Fides_RP_Design::term_html($protocol, $protocol);
        if ($html !== esc_html($protocol)) {
            return $html;
        }
        $aliases = array(
            '18013-5'   => 'ISO 18013-5',
            'OpenID4VP' => 'OpenID4VP',
            'SIOPv2'    => 'SIOPv2',
            'SIOP'      => 'SIOPv2',
        );
        foreach ($aliases as $needle => $key) {
            if (stripos($protocol, $needle) !== false) {
                $mapped = Fides_RP_Design::term_html($key, $protocol);
                if ($mapped !== esc_html($protocol)) {
                    return $mapped;
                }
            }
        }
        if (stripos($protocol, 'DIDComm') !== false && stripos($protocol, 'v2') !== false) {
            return Fides_RP_Design::term_html('DIDComm v2', $protocol);
        }
        return esc_html($protocol);
    }

    /** Listing label with the same Community / Official explanation as the other catalogs. */
    private static function listing_html(array $item): string {
        $official = Fides_RP_Design::is_official($item);
        $label    = $official ? 'Official Listing' : 'Community Listing';
        $text     = $official
            ? 'The provider manages this listing and keeps it up to date.'
            : 'The FIDES community contributed this listing from public sources. The provider has not claimed it yet, so some details may be missing or out of date.';
        $shown    = self::tx($label);
        $info = '';
        if (class_exists('Fides_DS_Glossary')) {
            $id   = Fides_DS_Glossary::template_id('rp-tier-' . ($official ? 'official' : 'community'));
            $info = self::info_button($id, self::tx('What does ' . $label . ' mean?'))
                . '<template id="' . esc_attr($id) . '" data-fides-ds-term-title="' . esc_attr($shown) . '"><p>' . esc_html(self::tx($text)) . '</p></template>';
        }
        return '<span class="fides-cx-tier fides-cx-tier--' . ($official ? 'official' : 'community') . ' fides-cx-hero__tier"><span>' . esc_html($shown) . '</span>' . $info . '</span>';
    }

    public static function info_button(string $template_id, string $name): string {
        return '<button type="button" class="fides-cx-info" data-fides-ds-term="' . esc_attr($template_id) . '" aria-haspopup="dialog" aria-label="' . esc_attr($name) . '">'
            . '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="6.5" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M8 7v4.2M8 4.6v.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg></button>';
    }

    private static function service_overview_panel(array $item): string {
        $readiness_code = strtolower(trim((string) ($item['readiness'] ?? '')));
        $readiness      = Fides_RP_Design::readiness_label($item);
        $mode           = Fides_RP_Design::interaction_code($item);
        $status         = Fides_RP_Design::status_label($item);
        $rows = array(
            array('label' => self::term('Readiness', 'readiness'), 'value' => $readiness !== '' ? Fides_RP_Design::term_html($readiness_code, self::tx($readiness)) : esc_html(self::tx(self::NOT_PROVIDED))),
            array('label' => self::term('Interaction mode', 'interactionMode'), 'value' => $mode !== '' ? Fides_RP_Design::term_html($mode, self::tx(Fides_RP_Design::interaction_label($mode))) : esc_html(self::tx(self::NOT_PROVIDED))),
            array('label' => self::term('Status', 'status'), 'value' => $status !== '' ? esc_html(self::tx($status)) : esc_html(self::tx(self::NOT_PROVIDED))),
        );
        $html = '<div class="fides-cx-spec fides-rp-details-panel"><h3 class="fides-cx-spec__title" id="service-overview-title">' . esc_html(self::tx('Service overview')) . '</h3><dl class="fides-cx-spec__rows">';
        foreach ($rows as $row) {
            $html .= '<div class="fides-cx-spec__row"><dt>' . $row['label'] . '</dt><dd>' . $row['value'] . '</dd></div>';
        }
        return $html . '</dl></div>';
    }

    private static function media_html(array $item): string {
        $images = array();
        foreach ((array) ($item['media']['images'] ?? array()) as $url) {
            $clean = is_string($url) ? Fides_RP_Design::http_url_public($url) : '';
            if ($clean !== '') {
                $images[] = $clean;
            }
        }
        $videos = array();
        foreach ((array) ($item['media']['videos'] ?? array()) as $row) {
            $url = is_array($row) ? (string) ($row['url'] ?? '') : (string) $row;
            $video = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::video($url, is_array($row) ? (string) ($row['provider'] ?? '') : null) : null;
            if (is_array($video) && ! isset($videos[ $video['url'] ])) {
                $videos[ $video['url'] ] = $video;
            }
        }
        $videos = array_values($videos);
        $items  = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::items($images, $videos) : array();
        $title  = $items && class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::title(count($images), count($videos)) : 'Media';
        $tiles  = '';
        foreach ($items as $index => $media) {
            $tiles .= '<li><a class="fides-ds-gallery__thumb fides-cx-tile" href="' . esc_url(Fides_RP_Design::outbound_url($media['url'])) . '" data-kind="' . esc_attr($media['kind']) . '"'
                . ' data-label="' . esc_attr($media['label']) . '" data-poster="' . esc_url($media['poster']) . '"'
                . ' data-embed="' . esc_url($media['embed']) . '" data-provider="' . esc_attr($media['provider']) . '"'
                . ($index === 0 ? ' aria-current="true"' : '') . '>'
                . '<span class="fides-ds-gallery__thumb-media">' . ($media['poster'] !== '' ? '<img src="' . esc_url($media['poster']) . '" alt="" loading="lazy" decoding="async">' : '') . '</span>'
                . '<span class="fides-ds-visually-hidden">Show ' . esc_html($media['label']) . '</span></a></li>';
        }
        for ($i = $items ? 3 : 0; $i < 3; $i++) {
            $tiles .= '<li class="fides-cx-tile fides-cx-tile--empty" aria-hidden="true">' . self::ICON_IMAGE . '</li>';
        }
        $html = '<div class="fides-cx-media' . ($items ? '' : ' fides-cx-wide-only') . '" role="group" aria-label="' . esc_attr($title) . '">';
        if ($items) {
            $html .= '<div class="fides-ds-gallery fides-cx-gallery" data-fides-ds-gallery>'
                . '<div class="fides-ds-gallery__stage" aria-live="polite">' . Fides_DS_Gallery::stage_html($items[0]) . '</div>';
        } else {
            $html .= '<div class="fides-cx-gallery"><div class="fides-cx-media__empty">' . self::ICON_IMAGE . '<p>' . esc_html(self::tx('No videos or images provided yet.')) . '</p></div>';
        }
        $list_label = $items ? ' aria-label="' . esc_attr($title) . '"' : ' aria-hidden="true"';
        return $html . '<ul class="fides-ds-gallery__strip fides-cx-tiles"' . $list_label . '>' . $tiles . '</ul></div></div>';
    }

    private static function use_cases_html(array $item): string {
        $rows = array();
        $seen = array();
        foreach (Fides_RP_Design::use_cases_for((string) $item['id']) as $case) {
            self::append_linked_use_case($rows, $seen, $case);
        }
        foreach ((array) ($item['useCases'] ?? array()) as $label) {
            $label = trim((string) $label);
            $key   = Fides_RP_Design::use_case_key($label);
            if ($label === '' || ($key !== '' && isset($seen[ $key ]))) {
                continue;
            }
            $match = Fides_RP_Design::use_case_matching_label($label);
            if (is_array($match)) {
                $already = false;
                foreach (array((string) ($match['id'] ?? ''), (string) ($match['title'] ?? '')) as $candidate) {
                    $match_key = Fides_RP_Design::use_case_key($candidate);
                    if ($match_key !== '' && isset($seen[ $match_key ])) {
                        $already = true;
                    }
                }
                if ($already) {
                    if ($key !== '') {
                        $seen[ $key ] = true;
                    }
                    continue;
                }
                self::append_linked_use_case($rows, $seen, $match);
                continue;
            }
            if ($key !== '') {
                $seen[ $key ] = true;
            }
            $rows[] = array(
                'name'  => $label,
                'url'   => '',
                'meta'  => '',
                'image' => '',
                'id'    => '',
                'likes' => '',
            );
        }
        $unavailable = ! class_exists('Fides_Use_Case_Design') || ! Fides_Use_Case_Design::items();
        return self::relation_section(
            'use-cases',
            'Use cases',
            self::with_likes($rows),
            'No use cases linked yet.',
            true,
            $unavailable ? 'The use case catalog is not available right now.' : ''
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, bool>        $seen
     * @param array<string, mixed>       $case
     */
    private static function append_linked_use_case(array &$rows, array &$seen, array $case): void {
        $id    = (string) ($case['id'] ?? '');
        $title = trim((string) ($case['title'] ?? $id));
        foreach (array($id, $title) as $candidate) {
            $key = Fides_RP_Design::use_case_key($candidate);
            if ($key !== '') {
                $seen[ $key ] = true;
            }
        }
        $image  = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::http_url((string) ($case['imageUrl'] ?? '')) : '';
        $rows[] = array(
            'name'  => $title !== '' ? $title : $id,
            'url'   => Fides_RP_Design::use_case_url($id),
            'meta'  => trim((string) ($case['organizationName'] ?? '')),
            'image' => $image,
            'cover' => $image !== '',
            'id'    => $id,
            'likes' => 'usecase',
        );
    }

    private static function credentials_html(array $item): string {
        $linked = array();
        $plain  = array();
        foreach (Fides_RP_Design::accepted_credentials($item) as $row) {
            $url = Fides_RP_Design::credential_url($row['ref_id']);
            $found = ($row['ref_id'] !== '' && class_exists('Fides_Credential_Design')) ? Fides_Credential_Design::find($row['ref_id']) : null;
            $meta  = '';
            if (is_array($found)) {
                $meta = trim((string) ($found['authority']['name'] ?? $found['organizationName'] ?? ''));
            }
            $entry = array(
                'name'  => $row['label'],
                'url'   => $url,
                'meta'  => $meta,
                'image' => '',
                'icon'  => $url !== ''
                    ? self::subject_type_icon(is_array($found) ? (string) ($found['subjectType'] ?? '') : '')
                    : self::unlinked_reference_icon(),
                'id'    => $row['ref_id'],
                'likes' => $url !== '' ? 'credential' : '',
            );
            if ($url !== '') {
                $linked[] = $entry;
            } else {
                $plain[] = $entry;
            }
        }
        $rows = array_merge($linked, $plain);
        return self::relation_section(
            'credentials',
            'Accepted credential types',
            self::with_likes($rows),
            'No accepted credential types listed yet.',
            false
        );
    }

    private static function wallets_html(array $item): string {
        $linked = array();
        $plain  = array();
        foreach (Fides_RP_Design::wallets($item) as $wallet) {
            $found = ($wallet['url'] !== '' && class_exists('Fides_Wallet_Design')) ? Fides_Wallet_Design::find($wallet['id']) : null;
            $logo  = '';
            if (is_array($found)) {
                $logo = Fides_RP_Design::http_url_public((string) ($found['logo'] ?? $found['logoUri'] ?? ''));
            }
            $entry = array(
                'name'  => $wallet['name'],
                'url'   => $wallet['url'],
                'meta'  => is_array($found) ? trim((string) ($found['provider']['name'] ?? $found['organizationName'] ?? '')) : '',
                'image' => $logo,
                'id'    => $wallet['id'],
                'likes' => $wallet['url'] !== '' ? 'wallet' : '',
            );
            if ($wallet['url'] !== '') {
                $linked[] = $entry;
            } else {
                $plain[] = $entry;
            }
        }
        $rows = array_merge($linked, $plain);
        return self::relation_section(
            'supported-wallets',
            'Supported wallets',
            self::with_likes($rows),
            'No supported wallets listed yet.',
            true,
            '',
            $rows ? 'Wallets listed as working with this relying party. A missing catalog link is not evidence that a wallet is unsupported.' : ''
        );
    }

    private static function issuers_html(array $item): string {
        $rows = array();
        foreach (Fides_RP_Design::issuers_for($item) as $issuer) {
            $org = '';
            if (class_exists('Fides_Issuer_Design') && method_exists('Fides_Issuer_Design', 'organization_name')) {
                $org = Fides_Issuer_Design::organization_name($issuer);
            } else {
                $org_row = is_array($issuer['organization'] ?? null) ? $issuer['organization'] : array();
                $org = trim((string) ($org_row['name'] ?? ''));
            }
            $rows[] = array(
                'name'  => trim((string) ($issuer['displayName'] ?? $issuer['id'] ?? '')),
                'url'   => Fides_RP_Design::issuer_url((string) ($issuer['id'] ?? '')),
                'meta'  => $org,
                'image' => Fides_RP_Design::http_url_public((string) ($issuer['logoUri'] ?? $issuer['logo'] ?? '')),
                'id'    => (string) ($issuer['id'] ?? ''),
                'likes' => 'issuer',
            );
        }
        return self::relation_section(
            'issuers',
            'Issuers',
            self::with_likes($rows),
            'No issuers share a catalog-linked credential type with this relying party.',
            true,
            class_exists('Fides_Issuer_Design') && method_exists('Fides_Issuer_Design', 'items') && Fides_Issuer_Design::items()
                ? '' : 'The issuer catalog is not available right now.',
            $rows ? 'These issuers offer credential types that this relying party accepts. This does not establish a direct integration.' : ''
        );
    }

    private static function specifications_html(array $item): string {
        $html  = '<section class="fides-cx-section" id="specifications" aria-labelledby="specifications-title">';
        $html .= '<h2 class="fides-cx-h2" id="specifications-title">' . esc_html(self::tx('Specifications')) . '</h2>';
        $html .= '<div class="fides-cx-specs fides-rp-specs">';
        $html .= self::formats_html($item);
        $html .= self::service_details_html($item);
        $html .= '</div></section>';
        return $html;
    }

    private static function formats_html(array $item): string {
        $formats = array();
        foreach (Fides_RP_Design::formats($item) as $code) {
            $formats[] = self::format_term($code);
        }
        $protocols = array();
        foreach (Fides_RP_Design::strings($item, 'presentationProtocols') as $protocol) {
            $protocols[] = self::protocol_term($protocol);
        }
        $profiles = array();
        foreach (Fides_RP_Design::strings($item, 'interoperabilityProfiles') as $profile) {
            // Links to the comparison when the Interop Profiles plugin knows the profile.
            $linked = '';
            if (function_exists('fides_interop_profile_value_html')) {
                $match  = Fides_RP_Design::vocabulary_entry($profile);
                $linked = fides_interop_profile_value_html($profile, $profile, (string) ($match['key'] ?? ''), (array) ($match['entry'] ?? array()));
            }
            $profiles[] = $linked !== '' ? $linked : Fides_RP_Design::term_html($profile, $profile);
        }
        $rows = array(
            array('label' => self::term('VC format', 'credentialFormat'), 'value' => $formats ? implode(', ', $formats) : esc_html(self::tx(self::NOT_PROVIDED))),
            array('label' => self::term('Presentation protocol', 'presentationProtocol'), 'value' => $protocols ? implode(', ', $protocols) : esc_html(self::tx(self::NOT_PROVIDED))),
            array('label' => self::term('Interop profile', 'interopProfile'), 'value' => $profiles ? implode(', ', $profiles) : esc_html(self::tx(self::NOT_PROVIDED))),
        );
        $html = '<div class="fides-cx-spec fides-rp-spec"><h3 class="fides-cx-spec__title">' . esc_html(self::tx('Formats and protocols')) . '</h3><dl class="fides-cx-spec__rows">';
        foreach ($rows as $row) {
            $html .= '<div class="fides-cx-spec__row"><dt>' . $row['label'] . '</dt><dd>' . $row['value'] . '</dd></div>';
        }
        return $html . '</dl></div>';
    }

    private static function service_details_html(array $item): string {
        $sectors = array();
        foreach (Fides_RP_Design::sector_codes($item) as $code) {
            $sectors[] = Fides_RP_Design::term_html($code, Fides_RP_Design::sector_label($code));
        }
        $languages = array();
        foreach (Fides_RP_Design::strings($item, 'languages') as $code) {
            $languages[] = Fides_RP_Design::language_label($code);
        }
        $features = Fides_RP_Design::strings($item, 'features');
        $docs = Fides_RP_Design::documentation_url($item);
        $test = Fides_RP_Design::test_credentials_url($item);
        $api  = Fides_RP_Design::api_endpoint_url($item);
        $country = Fides_RP_Design::country_label(Fides_RP_Design::country_code($item));
        $rows = array(
            array('label' => self::term('Sectors', 'sector'), 'value' => $sectors ? implode(', ', $sectors) : esc_html(self::tx(self::NOT_PROVIDED))),
            array('label' => self::term('Country', 'country'), 'value' => $country !== '' ? esc_html($country) : esc_html(self::tx(self::NOT_PROVIDED))),
            array('label' => self::term('Languages', 'languages'), 'value' => $languages ? esc_html(implode(', ', $languages)) : esc_html(self::tx(self::NOT_PROVIDED))),
            array('label' => self::term('Features', 'features'), 'value' => $features ? esc_html(implode(', ', $features)) : esc_html(self::tx(self::NOT_PROVIDED))),
            array('label' => esc_html(self::tx('Documentation')), 'value' => $docs !== '' ? self::external_link(Fides_RP_Design::outbound_url($docs), 'Open documentation') : esc_html(self::tx(self::NOT_PROVIDED))),
        );
        if ($test !== '') {
            $rows[] = array('label' => esc_html(self::tx('Test credentials')), 'value' => self::external_link(Fides_RP_Design::outbound_url($test), 'Open test credentials'));
        }
        if ($api !== '') {
            $rows[] = array('label' => esc_html(self::tx('API endpoint')), 'value' => self::external_link(Fides_RP_Design::outbound_url($api), 'Open API endpoint'));
        }
        $html = '<div class="fides-cx-spec fides-rp-spec"><h3 class="fides-cx-spec__title">' . esc_html(self::tx('Service details')) . '</h3><dl class="fides-cx-spec__rows">';
        foreach ($rows as $row) {
            $html .= '<div class="fides-cx-spec__row"><dt>' . $row['label'] . '</dt><dd>' . $row['value'] . '</dd></div>';
        }
        return $html . '</dl></div>';
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function with_likes(array $rows): array {
        $by_type = array();
        foreach ($rows as $row) {
            $type = (string) ($row['likes'] ?? '');
            $id   = trim((string) ($row['id'] ?? ''));
            if ($type !== '' && $id !== '' && (string) ($row['url'] ?? '') !== '') {
                $by_type[ $type ][] = $id;
            }
        }
        $counts = array();
        foreach ($by_type as $type => $ids) {
            $counts[ $type ] = self::like_counts($type, $ids);
        }
        foreach ($rows as $index => $row) {
            $type = (string) ($row['likes'] ?? '');
            $id   = trim((string) ($row['id'] ?? ''));
            if ($type !== '' && $id !== '' && (string) ($row['url'] ?? '') !== '') {
                $rows[ $index ]['like_count'] = (int) ($counts[ $type ][ $id ] ?? 0);
            }
        }
        return $rows;
    }

    /**
     * @param list<string> $ids
     * @return array<string, int>
     */
    private static function like_counts(string $type, array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map('strval', $ids))));
        $out = array();
        if ($type === 'credential' && class_exists('Fides_Credential_Design')) {
            if (method_exists('Fides_Credential_Design', 'prime_likes')) {
                Fides_Credential_Design::prime_likes($ids);
            }
            foreach ($ids as $id) {
                $out[ $id ] = method_exists('Fides_Credential_Design', 'like_count')
                    ? (int) Fides_Credential_Design::like_count($id)
                    : (int) (Fides_Credential_Design::likes($id)['count'] ?? 0);
            }
            return $out;
        }
        if ($type === 'usecase' && class_exists('Fides_Use_Case_Design')) {
            if (method_exists('Fides_Use_Case_Design', 'prime_likes')) {
                Fides_Use_Case_Design::prime_likes($ids);
            }
            foreach ($ids as $id) {
                $out[ $id ] = (int) Fides_Use_Case_Design::like_count($id);
            }
            return $out;
        }
        if ($type === 'wallet' && class_exists('Fides_Wallet_Design') && method_exists('Fides_Wallet_Design', 'likes')) {
            foreach ($ids as $id) {
                $out[ $id ] = (int) Fides_Wallet_Design::likes($id);
            }
            return $out;
        }
        if ($type === 'issuer' && class_exists('Fides_Issuer_Design') && method_exists('Fides_Issuer_Design', 'like_count')) {
            if (method_exists('Fides_Issuer_Design', 'prime_likes')) {
                Fides_Issuer_Design::prime_likes($ids);
            }
            foreach ($ids as $id) {
                $out[ $id ] = (int) Fides_Issuer_Design::like_count($id);
            }
            return $out;
        }
        if (class_exists('Fides_Catalog_Ratings') && method_exists('Fides_Catalog_Ratings', 'like_counts_for_ids')) {
            $counts = Fides_Catalog_Ratings::like_counts_for_ids($type, $ids);
            foreach ($ids as $id) {
                $out[ $id ] = (int) ($counts[ $id ] ?? 0);
            }
        }
        return $out;
    }

    /**
     * @param list<array{name:string,url:string,meta:string,image:string,icon?:string,like_count?:int}> $rows
     */
    private static function relation_section(
        string $id,
        string $title,
        array $rows,
        string $empty,
        bool $media = false,
        string $empty_override = '',
        string $lede = ''
    ): string {
        $title = self::tx($title);
        $empty = self::tx($empty);
        if ($empty_override !== '') {
            $empty_override = self::tx($empty_override);
        }
        if ($lede !== '') {
            $lede = self::tx($lede);
        }
        $count = count($rows);
        if ($count === 0) {
            return '<section class="fides-cx-section" id="' . esc_attr($id) . '" aria-labelledby="' . esc_attr($id) . '-title">'
                . '<h2 class="fides-cx-h2" id="' . esc_attr($id) . '-title">' . esc_html($title) . '</h2>'
                . '<p class="fides-cx-wallets-empty">' . esc_html($empty_override !== '' ? $empty_override : $empty) . '</p></section>';
        }

        $html  = '<section class="fides-cx-section" id="' . esc_attr($id) . '" aria-labelledby="' . esc_attr($id) . '-title">'
            . '<h2 class="fides-cx-h2 fides-cx-h2--sub" id="' . esc_attr($id) . '-title"><span>' . esc_html($title) . '</span>'
            . ' <span aria-hidden="true">·</span> <span data-no-translation>' . esc_html((string) $count) . '</span></h2>';
        if ($lede !== '') {
            $html .= '<p class="fides-cx-muted fides-cx-lede">' . esc_html($lede) . '</p>';
        }
        $html .= '<ul class="fides-cx-wallets" data-cx-wallets>';
        foreach ($rows as $row) {
            $html .= '<li>' . self::relation_card($row, $media) . '</li>';
        }
        $html .= '</ul>';
        if ($count > self::REL_PREVIEW) {
            $html .= '<button type="button" class="fides-cx-wallets-more" data-cx-wallets-more hidden aria-expanded="false">'
                . '<span data-cx-wallets-more-label>' . esc_html(self::tx('View all')) . '&nbsp;<span data-no-translation>' . esc_html((string) $count) . '</span>&nbsp;'
                . esc_html(function_exists('mb_strtolower') ? mb_strtolower($title) : strtolower($title)) . '&nbsp;<span aria-hidden="true">→</span></span>'
                . '<span data-cx-wallets-less-label hidden>' . esc_html(self::tx('View less')) . '</span></button>';
        }
        return $html . '</section>';
    }

    /** @param array{name:string,url:string,meta:string,image:string,icon?:string,like_count?:int} $row */
    private static function relation_card(array $row, bool $media): string {
        $initial = $row['name'] !== '' ? mb_strtoupper(mb_substr($row['name'], 0, 1)) : '?';
        $icon    = trim((string) ($row['icon'] ?? ''));
        if ($icon !== '') {
            $mark       = $icon;
            $logo_class = str_contains($icon, 'fides-issuer-unlinked-icon')
                ? 'fides-cx-wallet__logo fides-issuer-unlinked-logo'
                : 'fides-cx-wallet__logo fides-issuer-subject-logo';
        } elseif ($media && $row['image'] !== '') {
            $mark = '<img src="' . esc_url($row['image']) . '" alt="" loading="lazy" decoding="async" data-cx-logo>'
                . '<span class="fides-cx-logo-fallback" aria-hidden="true" hidden>' . esc_html($initial) . '</span>';
            $logo_class = 'fides-cx-wallet__logo fides-cx-wallet__logo--media' . (! empty($row['cover']) ? ' fides-cx-wallet__logo--cover' : '');
        } else {
            $mark       = '<span class="fides-cx-logo-fallback" aria-hidden="true">' . esc_html($initial) . '</span>';
            $logo_class = 'fides-cx-wallet__logo';
        }
        $unlinked_note = str_contains($icon, 'fides-issuer-unlinked-icon')
            ? '<span class="fides-ds-visually-hidden">' . esc_html(self::tx('No catalog reference')) . '</span>'
            : '';
        $inner = '<span class="' . esc_attr($logo_class) . '">' . $mark . '</span>'
            . '<span class="fides-cx-wallet__text"><span class="fides-cx-wallet__name fides-relation-card__title" data-no-translation>' . esc_html($row['name']) . '</span>'
            . ($row['meta'] !== '' ? '<span class="fides-cx-wallet__provider">' . esc_html($row['meta']) . '</span>' : '')
            . $unlinked_note
            . '</span>';
        if ($row['url'] !== '') {
            $like = array_key_exists('like_count', $row) && class_exists('Fides_CX_Shell')
                ? Fides_CX_Shell::relation_likes((int) $row['like_count'])
                : '';
            return '<a class="fides-cx-wallet fides-relation-card" href="' . esc_url($row['url']) . '">' . $inner
                . $like
                . '<span class="fides-cx-wallet__arrow fides-relation-card__arrow" aria-hidden="true">→</span></a>';
        }
        return '<div class="fides-cx-wallet fides-relation-card fides-relation-card--plain" data-no-link="true">' . $inner . '</div>';
    }

    private static function subject_type_icon(string $subject_type): string {
        $key = strtolower(trim($subject_type));
        $stroke = $key === 'organization' ? '2' : '1.9';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
        if ($key === 'person') {
            $paths = '<circle cx="12" cy="8" r="4"></circle><path d="M6 20c0-3.3 2.7-6 6-6s6 2.7 6 6"></path>';
        } elseif ($key === 'organization') {
            $paths = '<rect width="16" height="20" x="4" y="2" rx="2" ry="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M16 6h.01"></path><path d="M12 6h.01"></path><path d="M12 10h.01"></path><path d="M12 14h.01"></path><path d="M16 10h.01"></path><path d="M16 14h.01"></path><path d="M8 10h.01"></path><path d="M8 14h.01"></path>';
        } elseif ($key === 'product') {
            $paths = '<path d="m12 3 8 4-8 4-8-4 8-4"></path><path d="m4 12 8 4 8-4"></path><path d="m4 17 8 4 8-4"></path>';
        } elseif ($key === 'dataset') {
            $paths = '<ellipse cx="12" cy="5" rx="8" ry="3"></ellipse><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"></path><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"></path>';
        } elseif ($key === 'software') {
            $paths = '<rect x="3" y="4" width="18" height="13" rx="2"></rect><path d="M8 20h8"></path><path d="M12 17v3"></path>';
        } else {
            $paths = '<path d="M14 3H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V9z"></path><path d="M14 3v6h6"></path><path d="M10 13h6"></path><path d="M10 17h6"></path>';
        }
        $label = $subject_type !== '' ? $subject_type : 'Document';
        return '<span class="fides-issuer-subject-icon" title="' . esc_attr($label) . '">' . $svg . $paths . '</svg></span>';
    }

    private static function unlinked_reference_icon(): string {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            . '<path d="m18.84 12.25 1.72-1.71a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>'
            . '<path d="m5.17 11.75-1.71 1.71a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>'
            . '<line x1="8" x2="8" y1="2" y2="5"></line>'
            . '<line x1="2" x2="5" y1="8" y2="8"></line>'
            . '<line x1="16" x2="16" y1="19" y2="22"></line>'
            . '<line x1="19" x2="22" y1="16" y2="16"></line>'
            . '</svg>';
        return '<span class="fides-issuer-subject-icon fides-issuer-unlinked-icon" title="' . esc_attr(self::tx('No catalog reference')) . '">' . $svg . '</span>';
    }

    private static function likes_html(string $id, array $likes, string $page_url): string {
        $n     = (int) ($likes['count'] ?? 0);
        $count = '<span class="fides-cx-likes__count"><span aria-hidden="true" data-cx-like-star>☆</span> <span data-no-translation data-cx-like-count>'
            . esc_html((string) $n) . '</span> <span data-cx-like-word>' . esc_html(self::tx($n === 1 ? 'like' : 'likes')) . '</span></span>';
        $html  = '<div class="fides-cx-likes" data-cx-like="' . esc_attr($id) . '" data-cx-like-type="rp">';
        if (is_user_logged_in()) {
            $mine = ! empty($likes['mine']);
            $html .= '<button type="button" class="fides-cx-like" aria-pressed="' . ($mine ? 'true' : 'false') . '" data-cx-like-toggle'
                . ' data-api="' . esc_url(rest_url('fides-catalog/v1/')) . '" data-nonce="' . esc_attr(wp_create_nonce('wp_rest')) . '">'
                . $count . '<span class="fides-ds-visually-hidden"> ' . esc_html(self::tx('Like this relying party')) . '</span></button>';
        } else {
            $html .= $count . '<a class="fides-cx-likes__note" href="' . esc_url(Fides_RP_Design::like_login_url($page_url)) . '">' . esc_html(self::tx('Sign in to like')) . '</a>';
        }
        $html .= '<template data-cx-like-parts><span data-part="one">' . esc_html(self::tx('like')) . '</span><span data-part="many">' . esc_html(self::tx('likes')) . '</span>'
            . '<span data-part="error">' . esc_html(self::tx('Your like could not be saved. Please try again.')) . '</span></template>'
            . '<p class="fides-cx-likes__status fides-ds-visually-hidden" role="status" data-cx-like-status></p></div>';
        return $html;
    }

    private static function share_html(string $page_url): string {
        $shared = add_query_arg(array('utm_source' => 'linkedin', 'utm_medium' => 'social', 'utm_campaign' => 'rp_share'), $page_url);
        $li     = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($shared);
        return '<div class="fides-cx-share" data-cx-share>'
            . '<button type="button" class="fides-cx-share__btn" aria-haspopup="menu" aria-expanded="false" aria-controls="fides-cx-share-menu" data-cx-share-url="' . esc_url($page_url) . '">'
            . self::ICON_SHARE
            . '<span class="fides-ds-visually-hidden">' . esc_html(self::tx('Share')) . '</span></button>'
            . '<div class="fides-cx-share__menu" id="fides-cx-share-menu" role="menu" hidden>'
            . '<p class="fides-cx-share__title">' . esc_html(self::tx('Share this relying party')) . '</p>'
            . '<a class="fides-cx-share__option" role="menuitem" href="' . esc_url($li) . '" target="_blank" rel="noopener noreferrer">' . self::ICON_LINKEDIN . '<span>' . esc_html(self::tx('Share on LinkedIn')) . '</span></a>'
            . '<button type="button" class="fides-cx-share__option" role="menuitem" data-cx-share-copy data-cx-share-copy-label="' . esc_attr(self::tx('Copy link')) . '" data-cx-share-copied="' . esc_attr(self::tx('Link copied')) . '">' . self::ICON_LINK . '<span data-cx-share-copy-text>' . esc_html(self::tx('Copy link')) . '</span></button>'
            . '</div></div>';
    }

    private static function external_link(string $url, string $text): string {
        return '<a href="' . esc_url($url) . '" rel="noopener" target="_blank">'
            . esc_html(self::tx($text)) . '<span aria-hidden="true"> ↗</span><span class="fides-ds-visually-hidden"> ' . esc_html(self::tx('(opens in a new tab)')) . '</span></a>';
    }

    /** @return list<string> */
    private static function paragraphs(string $text): array {
        $text = trim(str_replace("\r\n", "\n", $text));
        return $text === '' ? array() : array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $text))));
    }

    /** @param list<string> $paragraphs */
    private static function paragraphs_html(array $paragraphs): string {
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $html .= '<p>' . nl2br(esc_html($paragraph), false) . '</p>';
        }
        return $html;
    }
}
