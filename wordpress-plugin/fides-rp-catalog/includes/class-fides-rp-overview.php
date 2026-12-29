<?php
/**
 * Server-rendered issuer overview for the design pilot (fides-cx sidebar pattern).
 *
 * Desktop: intro with Learn more / Add / Update, then filters, search, sort, cards or list and pagination.
 * Below 1024px: one filter panel with Apply and Clear. Cards keep the issuer or organization logo.
 *
 * @package fides-rp-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_RP_Overview {

    private const ICON_SEARCH  = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
    private const ICON_CHEVRON = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';
    private const ICON_RIGHT   = '<svg aria-hidden="true" focusable="false" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
    private const ICON_X       = '<svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
    private const ICON_GRID    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>';
    private const ICON_LIST    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>';
    private const ICON_CHECK   = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';

    private static function tx(string $text): string {
        return Fides_RP_Design::translated($text);
    }

    /**
     * @param array<string, string> $atts title, intro, add_url, update_url, content
     */
    public static function render(array $atts): string {
        $items = Fides_RP_Design::items();
        $state = Fides_RP_Design::requested_state();
        $base  = self::base_url();
        $title = trim((string) ($atts['title'] ?? '')) ?: 'Relying Parties';
        $intro = trim((string) ($atts['intro'] ?? ''));
        $body  = trim((string) ($atts['content'] ?? ''));
        $add_attr = trim((string) ($atts['add_url'] ?? ''));
        $upd_attr = trim((string) ($atts['update_url'] ?? ''));
        $add   = $add_attr !== '' ? Fides_RP_Design::form_url(self::local($add_attr)) : Fides_RP_Design::submit_url();
        $upd   = $upd_attr !== '' ? Fides_RP_Design::form_url(self::local($upd_attr)) : Fides_RP_Design::update_form_url();
        $orgs  = Fides_RP_Design::organization_catalog_url();
        if (class_exists('Fides_Catalog_Closing')) {
            Fides_Catalog_Closing::register('relying-parties', array(
                'title'       => 'Add or update a listing',
                'about_title' => 'About this catalog',
            ));
            $closing_actions = array();
            if ($add !== '') {
                $closing_actions[] = array('url' => $add, 'label' => 'Add a relying party', 'form' => '1');
            }
            if ($upd !== '') {
                $closing_actions[] = array('url' => $upd, 'label' => 'Update a relying party', 'form' => '1');
            }
            if ($orgs !== '') {
                $closing_actions[] = array('url' => $orgs, 'label' => 'Organizations catalog');
            }
            Fides_Catalog_Closing::set_actions('relying-parties', $closing_actions);
        }
        $learn = Fides_RP_Design::learn_url();

        Fides_RP_Design::prime_likes(array_map(static function ($item) {
            return (string) $item['id'];
        }, $items));

        $filtered    = Fides_RP_Design::sort_items_cx(Fides_RP_Design::filter_items_cx($items, $state), $state);
        $total       = count($filtered);
        $pages       = max(1, (int) ceil($total / Fides_RP_Design::PAGE_SIZE));
        $page        = min($state['page'], $pages);
        $visible     = array_slice($filtered, ($page - 1) * Fides_RP_Design::PAGE_SIZE, Fides_RP_Design::PAGE_SIZE);
        $facets      = Fides_RP_Design::facets_cx($items, $state);
        $active      = Fides_RP_Design::active_count($state);
        $chips       = self::chips($base, $state);
        $metrics     = Fides_RP_Design::metrics($filtered);
        $clear_state = Fides_RP_Design::default_state();
        $clear_state['q']    = $state['q'];
        $clear_state['sort'] = $state['sort'];
        $clear_state['view'] = $state['view'];
        $clear_url   = Fides_RP_Design::url_for($base, $clear_state);
        $ask_fides   = has_action('fides_assistant_enqueue_headless') !== false;
        $explorer    = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $index       = Fides_RP_Design::client_index($items, $state);

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-overview fides-cx-rps-overview" data-cx-overview>
  <div class="fides-ds-page fides-cx__page">
    <?php
    echo class_exists('Fides_DS_Page_Header') ? Fides_DS_Page_Header::crumbs(array( // phpcs:ignore WordPress.Security.EscapeOutput
        array('label' => self::tx('Ecosystem Explorer'), 'url' => $explorer),
        array('label' => self::tx($title), 'url' => ''),
    ), 'fides-cx-crumbs') : '';
    ?>

    <header class="fides-cx-intro">
      <h1 class="fides-cx-title"><?php echo esc_html(self::tx($title)); ?></h1>
      <div class="fides-cx-intro__row">
      <div class="fides-cx-intro__text">
        <div class="fides-cx-intro__full fides-cx-wide-only">
          <?php if ($body !== '') : ?>
            <?php echo wp_kses_post(wpautop(do_shortcode(shortcode_unautop($body)))); ?>
          <?php else : ?>
          <p><?php echo esc_html(self::tx('Explore applications and services that request and verify digital credentials.')); ?></p>
          <p><?php echo esc_html(self::tx('Use this catalog to compare relying parties, the credentials they accept, and the wallets they work with.')); ?></p>
          <?php endif; ?>
        </div>
        <?php if ($intro !== '') : ?>
          <p class="fides-cx-intro__lead fides-cx-narrow-only"><?php echo esc_html($intro); ?></p>
        <?php else : ?>
          <p class="fides-cx-intro__lead fides-cx-narrow-only"><?php echo esc_html(self::tx('Browse applications and services that request and verify digital credentials.')); ?></p>
        <?php endif; ?>
        <?php if ($learn !== '') : ?>
          <a class="fides-cx-intro__more fides-cx-narrow-only" href="<?php echo esc_url($learn); ?>"><span><?php echo esc_html(self::tx('Learn more')); ?></span><span class="fides-ds-visually-hidden"><?php echo esc_html(self::tx(' about relying parties')); ?></span><?php echo self::ICON_RIGHT; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
        <?php endif; ?>
      </div>
      <div class="fides-cx-intro__actions fides-cx-wide-only">
        <?php if ($learn !== '') : ?>
          <a class="fides-cx-btn fides-cx-btn--outline fides-cx-learn-link" href="<?php echo esc_url($learn); ?>"><span><?php echo esc_html(self::tx('Learn more')); ?></span><span class="fides-ds-visually-hidden"><?php echo esc_html(self::tx(' about relying parties')); ?></span> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
        <?php if ($add !== '') : ?>
          <a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($add); ?>" aria-label="<?php echo esc_attr(self::tx('Add a relying party')); ?>"><span><?php echo esc_html(self::tx('Add')); ?></span> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
        <?php if ($upd !== '') : ?>
          <a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($upd); ?>" aria-label="<?php echo esc_attr(self::tx('Update a relying party')); ?>"><span><?php echo esc_html(self::tx('Update')); ?></span> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
      </div>
      </div>
    </header>

    <?php if (! $items) : ?>
      <div class="fides-cx-state fides-cx-state--error" role="status">
        <h2 class="fides-cx-state__title"><?php echo esc_html(self::tx('The relying party catalog could not be loaded right now.')); ?></h2>
        <p><?php echo esc_html(self::tx('Please try again in a few minutes. The catalog data is also available on')); ?> <a href="<?php echo esc_url(Fides_RP_Design::CATALOG_REPOSITORY); ?>">GitHub</a>.</p>
      </div>
    <?php else : ?>
    <form class="fides-cx-panel" method="get" action="<?php echo esc_url($base); ?>" data-cx-form>
      <button type="submit" class="fides-ds-visually-hidden" tabindex="-1"><?php echo esc_html(self::tx('Search')); ?></button>
      <input type="hidden" name="view" value="<?php echo esc_attr($state['view']); ?>" data-cx-view-input<?php echo $state['view'] === 'list' ? '' : ' disabled'; ?>>
      <?php if ($state['ids']) : ?>
        <input type="hidden" name="rps" data-cx-ids value="<?php echo esc_attr(implode(',', $state['ids'])); ?>">
      <?php endif; ?>

      <aside class="fides-cx-filters" id="fides-cx-filters" aria-labelledby="fides-cx-filters-title" data-cx-filters>
        <div class="fides-cx-filters__head">
          <h2 class="fides-cx-filters__title" id="fides-cx-filters-title"><span><?php echo esc_html(self::tx('Filters')); ?></span></h2>
          <span class="fides-cx-badge" data-cx-active-badge<?php echo $active > 0 ? '' : ' hidden'; ?>><span data-no-translation><?php echo esc_html((string) $active); ?></span><span class="fides-ds-visually-hidden"><?php echo esc_html(self::tx(' active')); ?></span></span>
          <a class="fides-cx-clear fides-cx-wide-only" href="<?php echo esc_url($clear_url); ?>" data-cx-clear<?php echo $active > 0 ? '' : ' hidden'; ?> aria-label="<?php echo esc_attr(self::tx('Clear filters')); ?>"><span aria-hidden="true">×</span> <span><?php echo esc_html(self::tx('Clear')); ?></span></a>
          <button type="button" class="fides-cx-filters__close fides-cx-narrow-only" data-cx-close aria-label="<?php echo esc_attr(self::tx('Close filters')); ?>"><?php echo self::ICON_X; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
        </div>
        <div class="fides-cx-filters__body" data-cx-filters-body>
          <?php echo self::groups_html($facets, $state); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
        <div class="fides-cx-filters__foot fides-cx-narrow-only">
          <button type="button" class="fides-cx-btn fides-cx-btn--outline" data-cx-clear-draft><?php echo esc_html(self::tx('Clear all')); ?></button>
          <button type="submit" class="fides-cx-btn fides-cx-btn--primary" data-cx-apply>
            <span><?php echo esc_html(self::tx('Show')); ?></span> <span data-cx-draft-count data-no-translation><?php echo esc_html((string) $total); ?></span>
            <span data-cx-word-one<?php echo $total === 1 ? '' : ' hidden'; ?>><?php echo esc_html(self::tx('result')); ?></span><span data-cx-word-many<?php echo $total === 1 ? ' hidden' : ''; ?>><?php echo esc_html(self::tx('results')); ?></span>
          </button>
        </div>
        <noscript><button type="submit" class="fides-cx-btn fides-cx-btn--primary fides-cx-noscript-apply"><?php echo esc_html(self::tx('Apply filters')); ?></button></noscript>
      </aside>

      <div class="fides-cx-results">
        <div class="fides-cx-controls">
        <div class="fides-cx-toolbar">
          <div class="fides-cx-search" role="search">
            <label class="fides-ds-visually-hidden" for="fides-cx-search-input"><?php echo esc_html(self::tx('Search relying parties')); ?></label>
            <span class="fides-cx-search__icon"><?php echo self::ICON_SEARCH; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
            <input id="fides-cx-search-input" class="fides-cx-search__input" type="search" name="q" value="<?php echo esc_attr($state['q']); ?>" placeholder="<?php echo esc_attr(self::tx('Search relying parties')); ?>" autocomplete="off">
          </div>
          <?php if ($ask_fides) : ?>
            <span class="fides-cx-or fides-cx-wide-only" aria-hidden="true"><?php echo esc_html(self::tx('or')); ?></span>
            <button class="fides-cx-btn fides-cx-btn--primary fides-cx-toolbar__ask" id="fides-ask-fides-trigger" type="button" data-cx-ask-fides="search" data-cx-ask-placeholder="<?php echo esc_attr(self::tx('Ask anything about relying parties…')); ?>"><?php echo esc_html(self::tx('Ask FIDES')); ?></button>
          <?php endif; ?>
          <label class="fides-cx-sort fides-cx-wide-only" for="fides-cx-sort-select">
            <span><?php echo esc_html(self::tx('Sort by:')); ?></span>
            <select id="fides-cx-sort-select" name="sort" data-cx-sort>
              <?php foreach (Fides_RP_Design::SORTS_CX as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>"<?php selected($state['sort'], $value); ?>><?php echo esc_html(self::tx($label)); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="fides-cx-views fides-cx-wide-only" role="group" aria-label="<?php echo esc_attr(self::tx('View')); ?>">
            <button type="button" class="fides-cx-view" data-cx-view="grid" aria-pressed="<?php echo $state['view'] === 'grid' ? 'true' : 'false'; ?>"><?php echo self::ICON_GRID; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="fides-ds-visually-hidden"><?php echo esc_html(self::tx('Card view')); ?></span></button>
            <button type="button" class="fides-cx-view" data-cx-view="list" aria-pressed="<?php echo $state['view'] === 'list' ? 'true' : 'false'; ?>"><?php echo self::ICON_LIST; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="fides-ds-visually-hidden"><?php echo esc_html(self::tx('List view')); ?></span></button>
          </div>
        </div>

        <div class="fides-cx-mobilebar fides-cx-narrow-only">
          <button type="button" class="fides-cx-mobilebar__filters" data-cx-open aria-controls="fides-cx-filters" aria-expanded="false" aria-haspopup="dialog">
            <span><?php echo esc_html(self::tx('Filters')); ?></span>
            <span data-cx-swap="mobile-active" data-no-dynamic-translation><?php if ($active > 0) : ?><span aria-hidden="true">·</span> <span data-no-translation><?php echo esc_html((string) $active); ?></span><span class="fides-ds-visually-hidden"><?php echo esc_html(self::tx(' active')); ?></span><?php endif; ?></span>
            <?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </button>
          <button type="button" class="fides-cx-mobilebar__sort" data-cx-sort-open aria-controls="fides-cx-sort-sheet" aria-expanded="false" aria-haspopup="dialog">
            <span class="fides-ds-visually-hidden"><?php echo esc_html(self::tx('Sort by:')); ?> </span><span data-cx-swap="mobile-sort" data-no-dynamic-translation><?php echo esc_html(self::tx(Fides_RP_Design::SORTS_CX[ $state['sort'] ])); ?></span><?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </button>
        </div>

          <ul class="fides-cx-chips" aria-label="<?php echo esc_attr(self::tx('Active filters')); ?>" data-cx-swap="chips" data-no-dynamic-translation<?php echo $chips ? '' : ' hidden'; ?>>
            <?php foreach ($chips as $chip) : ?>
              <li><a class="fides-cx-chip" href="<?php echo esc_url($chip['href']); ?>" data-cx-chip="<?php echo esc_attr($chip['key']); ?>"><span><?php echo $chip['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span aria-hidden="true" class="fides-cx-chip__x">×</span><span class="fides-ds-visually-hidden"><?php echo esc_html(self::tx('(remove filter)')); ?></span></a></li>
            <?php endforeach; ?>
          </ul>

        <h2 class="fides-cx-count" id="fides-cx-count" tabindex="-1" data-cx-count data-cx-swap="count" data-no-dynamic-translation>
          <span data-no-translation><?php echo esc_html((string) $total); ?></span> <span><?php echo esc_html(self::tx($total === 1 ? 'relying party' : 'relying parties')); ?></span>
        </h2>
        </div>

        <div class="fides-cx-kpiblock fides-cx-wide-only">
        <ul class="fides-cx-kpis" data-cx-swap="kpis" data-no-dynamic-translation>
          <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="total"><?php echo esc_html((string) $metrics['total']); ?></span><span class="fides-cx-kpis__label" data-cx-kpi-label="total" data-one="<?php echo esc_attr(self::tx('Relying party')); ?>" data-many="<?php echo esc_attr(self::tx('Relying parties')); ?>"><?php echo esc_html(self::tx((int) $metrics['total'] === 1 ? 'Relying party' : 'Relying parties')); ?></span></li>
          <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="countries"><?php echo esc_html((string) $metrics['countries']); ?></span><span class="fides-cx-kpis__label" data-cx-kpi-label="countries" data-one="<?php echo esc_attr(self::tx('Country')); ?>" data-many="<?php echo esc_attr(self::tx('Countries')); ?>"><?php echo esc_html(self::tx((int) $metrics['countries'] === 1 ? 'Country' : 'Countries')); ?></span></li>
          <?php if ($metrics['added'] > 0) : ?>
            <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="added"><?php echo esc_html((string) $metrics['added']); ?></span><span class="fides-cx-kpis__label"><?php echo esc_html(self::tx('New last 30 days')); ?></span></li>
          <?php endif; ?>
        </ul>
        </div>

        <div class="fides-cx-list" data-cx-swap="list" data-no-dynamic-translation>
        <?php if ($visible) : ?>
          <ul class="fides-cx-cards<?php echo $state['view'] === 'list' ? ' fides-cx-cards--list' : ''; ?>" data-cx-results>
            <?php if ($state['view'] === 'list') : ?>
              <li class="fides-cx-cards__head" aria-hidden="true"><span></span><span><?php echo esc_html(self::tx('Name')); ?></span><span><?php echo esc_html(self::tx('Organization')); ?></span><span><?php echo esc_html(self::tx('Readiness')); ?></span></li>
            <?php endif; ?>
            <?php foreach ($visible as $item) : ?>
              <li><?php echo self::card($item, false); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
            <?php endforeach; ?>
          </ul>
          <div class="fides-cx-pager">
            <p class="fides-cx-range"><span><?php echo esc_html(self::tx('Showing')); ?></span> <span data-no-translation><?php echo esc_html(((($page - 1) * Fides_RP_Design::PAGE_SIZE) + 1) . '–' . (($page - 1) * Fides_RP_Design::PAGE_SIZE + count($visible))); ?></span> <span><?php echo esc_html(self::tx('of')); ?></span> <span data-no-translation><?php echo esc_html((string) $total); ?></span></p>
            <?php echo self::pagination($base, $state, $page, $pages); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </div>
        <?php else : ?>
          <div class="fides-cx-state" role="status">
            <h3 class="fides-cx-state__title"><?php echo esc_html(self::tx('No relying parties match your search and filters.')); ?></h3>
            <p><?php echo esc_html(self::tx('Try another search term or remove a filter.')); ?></p>
            <?php if ($active > 0 || $state['q'] !== '') : ?>
              <?php
                $reset = Fides_RP_Design::default_state();
                $reset['sort'] = $state['sort'];
                $reset['view'] = $state['view'];
              ?>
              <p><a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url(Fides_RP_Design::url_for($base, $reset)); ?>" data-cx-reset><?php echo esc_html(self::tx('Clear search and filters')); ?></a></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        </div>
      </div>
    </form>

    <div class="fides-cx-sheet" id="fides-cx-sort-sheet" role="dialog" aria-modal="true" aria-labelledby="fides-cx-sort-title" hidden data-cx-sort-sheet>
      <div class="fides-cx-sheet__panel">
        <div class="fides-cx-sheet__head">
          <h2 class="fides-cx-sheet__title" id="fides-cx-sort-title"><?php echo esc_html(self::tx('Sort by')); ?></h2>
          <button type="button" class="fides-cx-filters__close" data-cx-sort-close aria-label="<?php echo esc_attr(self::tx('Close sort options')); ?>"><?php echo self::ICON_X; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
        </div>
        <ul class="fides-cx-sheet__options" data-cx-swap="sheet" data-no-dynamic-translation>
          <?php foreach (Fides_RP_Design::SORTS_CX as $value => $label) : ?>
            <?php
            $sorted         = $state;
            $sorted['sort'] = $value;
            $sorted['page'] = 1;
            $current        = $state['sort'] === $value;
            ?>
            <li><a data-cx-sort-option="<?php echo esc_attr($value); ?>" class="fides-cx-sheet__option<?php echo $current ? ' is-current' : ''; ?>" href="<?php echo esc_url(Fides_RP_Design::url_for($base, $sorted)); ?>"<?php echo $current ? ' aria-current="true"' : ''; ?>><span><?php echo esc_html(self::tx($label)); ?></span><?php echo $current ? self::ICON_CHECK : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endif; ?>

    <?php echo self::learn_block(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

    <?php if (($add !== '' || $upd !== '') && ! (class_exists('Fides_Catalog_Closing') && Fides_Catalog_Closing::replaces('contribute', 'relying-parties'))) : ?>
      <section class="fides-cx-contribute" aria-labelledby="fides-cx-contribute-title">
        <h2 class="fides-cx-contribute__title" id="fides-cx-contribute-title"><?php echo esc_html(self::tx('Add or update a listing')); ?></h2>
        <p><?php echo esc_html(self::tx('Help keep the catalog up to date. Submit a listing or suggest an update.')); ?></p>
        <?php if ($add !== '' || $upd !== '') : ?><p class="fides-cx-contribute__note fides-cx-narrow-only"><?php echo esc_html(self::tx('To add or update a listing, please use a desktop or laptop.')); ?></p><?php endif; ?>
        <div class="fides-cx-contribute__actions">
          <?php if ($add !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline fides-cx-wide-only" href="<?php echo esc_url($add); ?>"><span><?php echo esc_html(self::tx('Add a relying party')); ?></span> <span aria-hidden="true">→</span></a><?php endif; ?>
          <?php if ($upd !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline fides-cx-wide-only" href="<?php echo esc_url($upd); ?>"><span><?php echo esc_html(self::tx('Update a relying party')); ?></span> <span aria-hidden="true">→</span></a><?php endif; ?>
          <?php if ($orgs !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($orgs); ?>"><span><?php echo esc_html(self::tx('Organizations catalog')); ?></span> <span aria-hidden="true">→</span></a><?php endif; ?>
        </div>
      </section>
    <?php endif; ?>

    <p class="fides-ds-visually-hidden" aria-live="polite" data-cx-live></p>
    <span hidden data-cx-text-results><?php echo esc_html(self::tx('results')); ?></span><span hidden data-cx-text-result><?php echo esc_html(self::tx('result')); ?></span><span hidden data-cx-text-filters-applied><?php echo esc_html(self::tx('Filters applied.')); ?></span>
    <?php if ($items) : ?>
    <script type="application/json" data-cx-index data-cx-swap="index" data-no-dynamic-translation><?php echo wp_json_encode($index); // phpcs:ignore WordPress.Security.EscapeOutput ?></script>
    <?php echo self::client_templates($index); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <?php endif; ?>
    <?php echo class_exists('Fides_DS_Glossary') ? Fides_DS_Glossary::templates() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
</div>
        <?php
        return (string) ob_get_clean();
    }

    private static function client_templates(array $index): string {
        $cards = '';
        foreach ($index['items'] as $row) {
            $item = Fides_RP_Design::find((string) $row['_']['id']);
            if ($item) {
                $cards .= '<li data-cx-card="' . esc_attr((string) $item['id']) . '">' . self::card($item, false) . '</li>';
            }
        }
        return '<template data-cx-cards data-cx-swap="cards" data-no-dynamic-translation>' . $cards . '</template>'
            . '<template data-cx-parts data-no-dynamic-translation>'
            . '<span data-cx-part="one">' . esc_html(self::tx('relying party')) . '</span><span data-cx-part="many">' . esc_html(self::tx('relying parties')) . '</span>'
            . '<li class="fides-cx-cards__head" aria-hidden="true" data-cx-part="head"><span></span><span>' . esc_html(self::tx('Name')) . '</span><span>' . esc_html(self::tx('Organization')) . '</span><span>' . esc_html(self::tx('Readiness')) . '</span></li>'
            . '<span data-cx-part="showing">' . esc_html(self::tx('Showing')) . '</span><span data-cx-part="of">' . esc_html(self::tx('of')) . '</span>'
            . '<span data-cx-part="prev"><span aria-hidden="true">←</span> <span>' . esc_html(self::tx('Previous')) . '</span></span>'
            . '<span data-cx-part="next"><span>' . esc_html(self::tx('Next')) . '</span> <span aria-hidden="true">→</span></span>'
            . '<span data-cx-part="pages">' . esc_html(self::tx('Catalog pages')) . '</span>'
            . '<div data-cx-part="empty"><h3 class="fides-cx-state__title">' . esc_html(self::tx('No relying parties match your search and filters.')) . '</h3><p>' . esc_html(self::tx('Try another search term or remove a filter.')) . '</p></div>'
            . '<a class="fides-cx-btn fides-cx-btn--outline" data-cx-part="reset">' . esc_html(self::tx('Clear search and filters')) . '</a>'
            . '<span data-cx-part="remove">' . esc_html(self::tx('(remove filter)')) . '</span>'
            . '</template>';
    }

    public static function learn_block(): string {
        $links = Fides_RP_Design::learn_links();
        if (! $links) {
            return '';
        }
        return '<aside class="fides-cx-learn" aria-labelledby="fides-cx-learn-title">'
            . '<h2 class="fides-cx-learn__title" id="fides-cx-learn-title">' . esc_html(self::tx('Learn more')) . '</h2>'
            . '<ul class="fides-cx-learn__list">' . implode('', array_map(static function ($link) {
                return '<li><a class="fides-cx-learn__link" href="' . esc_url($link[1]) . '">' . esc_html($link[0]) . '</a></li>';
            }, $links)) . '</ul>'
            . '</aside>';
    }

    public static function card(array $item, bool $eager): string {
        $id     = (string) $item['id'];
        $name   = (string) $item['name'];
        $org    = Fides_RP_Design::organization_name($item);
        $ready  = Fides_RP_Design::readiness_label($item);
        $ready  = $ready !== '' ? self::tx($ready) : '';
        $likes  = Fides_RP_Design::like_count($id);
        $meta   = $ready !== '' ? '<p class="fides-cx-card__meta">' . esc_html($ready) . '</p>' : '';
        return '<article class="fides-cx-card" data-rp-id="' . esc_attr($id) . '"' . Fides_RP_Design::analytics_attrs($item) . '>'
            . '<div class="fides-cx-card__logo">' . self::logo_html($item, $eager) . '</div>'
            . '<div class="fides-cx-card__body">'
            . '<h3 class="fides-cx-card__title"><a class="fides-cx-card__link" href="' . esc_url(Fides_RP_Design::detail_url($id)) . '" data-no-translation>' . esc_html($name) . '</a></h3>'
            . ($org !== '' ? '<p class="fides-cx-card__provider" data-no-translation>' . esc_html($org) . '</p>' : '')
            . $meta
            . '</div>'
            . '<p class="fides-cx-card__likes"' . ($likes > 0 ? '' : ' hidden') . '><span aria-hidden="true">★</span> <span data-no-translation>' . esc_html((string) $likes) . '</span><span class="fides-ds-visually-hidden"> likes</span></p>'
            . '</article>';
    }

    public static function logo_html(array $item, bool $eager = false): string {
        $logo = Fides_RP_Design::logo_url($item);
        $name = (string) ($item['name'] ?? '');
        $initials = strtoupper(implode('', array_map(static function ($word) {
            return mb_substr($word, 0, 1);
        }, array_slice(preg_split('/[\s\-]+/', trim(preg_replace('/\([^)]*\)/', '', $name))) ?: array(), 0, 2))));
        $fallback = '<span class="fides-cx-logo-fallback" aria-hidden="true"' . ($logo !== '' ? ' hidden' : '') . '>' . esc_html($initials !== '' ? $initials : '?') . '</span>';
        if ($logo === '') {
            return $fallback;
        }
        return '<img src="' . esc_url($logo) . '" alt="" loading="' . ($eager ? 'eager' : 'lazy') . '" decoding="async" data-cx-logo>' . $fallback;
    }

    private static function quick_filters_html(array $facets, array $state): string {
        $rows = '';
        foreach (Fides_RP_Design::GROUPS as $group => $def) {
            if (empty($def['quick']) || ! isset($facets[ $group ])) {
                continue;
            }
            $selected = $state['filters'][ $group ];
            foreach ($facets[ $group ] as $option) {
                if ($option['hidden'] && ! in_array($option['value'], $selected, true)) {
                    continue;
                }
                $checked = in_array($option['value'], $selected, true);
                $rows   .= '<label class="fides-cx-option"' . ($option['hidden'] ? ' hidden' : '') . '>'
                    . '<input type="checkbox" name="' . esc_attr($group) . '[]" value="' . esc_attr($option['value']) . '"'
                    . checked($checked, true, false) . ' data-cx-filter="' . esc_attr($group) . '">'
                    . '<span class="fides-cx-option__label">' . esc_html($option['label']) . '</span>'
                    . '<span class="fides-cx-option__count" data-cx-option-count><span data-no-translation>' . esc_html((string) $option['count']) . '</span></span>'
                    . '</label>';
            }
        }
        if ($rows === '') {
            return '';
        }
        return '<div class="fides-cx-quick" data-cx-quick>'
            . '<p class="fides-cx-quick__title">' . esc_html(self::tx('Quick filters')) . '</p>'
            . $rows
            . '</div>';
    }

    private static function groups_html(array $facets, array $state): string {
        $html = '';
        foreach (Fides_RP_Design::GROUPS as $group => $def) {
            if (! empty($def['quick']) || ! isset($facets[ $group ])) {
                continue;
            }
            $selected = $state['filters'][ $group ];
            $open     = $group === 'interaction' || (bool) $selected;
            $empty    = ! array_filter($facets[ $group ], static function ($option) {
                return ! $option['hidden'];
            });
            $info = class_exists('Fides_DS_Glossary') ? self::filter_info($group, (string) $def['label'], $facets[ $group ]) : '';
            $group_label = self::tx((string) $def['label']);
            $info = $info !== '' ? '<span class="fides-cx-grouphead__info"><span class="fides-cx-grouphead__ghost" aria-hidden="true">' . esc_html($group_label) . '</span>' . $info . '</span>' : '';
            $html .= '<div class="fides-cx-grouphead' . ($info !== '' ? ' has-info' : '') . '">' . $info
                . '<details class="fides-cx-group"' . ($open ? ' open' : '') . ($empty ? ' hidden' : '') . ' data-cx-group="' . esc_attr($group) . '">'
                . '<summary class="fides-cx-group__title"><span>' . esc_html($group_label) . '</span>'
                . '<span class="fides-cx-group__dot"' . ($selected ? '' : ' hidden') . ' aria-hidden="true"></span>' . self::ICON_CHEVRON . '</summary>'
                . '<fieldset class="fides-cx-group__options"><legend class="fides-ds-visually-hidden">' . esc_html($group_label) . '</legend>';
            foreach ($facets[ $group ] as $option) {
                $checked = in_array($option['value'], $selected, true);
                $html   .= '<label class="fides-cx-option"' . ($option['hidden'] ? ' hidden' : '') . '>'
                    . '<input type="checkbox" name="' . esc_attr($group) . '[]" value="' . esc_attr($option['value']) . '"' . checked($checked, true, false) . ' data-cx-filter="' . esc_attr($group) . '">'
                    . '<span class="fides-cx-option__label">' . esc_html($option['label']) . '</span>'
                    . '<span class="fides-cx-option__count" data-cx-option-count><span data-no-translation>' . esc_html((string) $option['count']) . '</span></span>'
                    . '</label>';
            }
            $html .= '</fieldset></details></div>';
        }
        return $html;
    }

    /**
     * @param list<array{value:string, label:string, count:int, hidden:bool}> $options
     */
    private static function filter_info(string $group, string $label, array $options): string {
        $vocab_group = (string) (Fides_RP_Design::GROUPS[ $group ]['vocab'] ?? '');
        $items       = '';
        foreach ($options as $option) {
            $match       = Fides_RP_Design::vocabulary_entry((string) $option['value']);
            $description = $match !== null ? trim((string) ($match['entry']['description'] ?? '')) : '';
            if ($description === '' && $group === 'format') {
                $match = Fides_RP_Design::vocabulary_entry((string) $option['value']);
                if ($match === null) {
                    $match = Fides_RP_Design::vocabulary_entry(Fides_RP_Design::format_label((string) $option['value']));
                }
                $description = $match !== null ? trim((string) ($match['entry']['description'] ?? '')) : '';
            }
            if ($description !== '') {
                $items .= '<li><strong>' . esc_html($option['label']) . '</strong>: ' . esc_html($description) . '</li>';
            }
        }
        $entry       = $vocab_group !== '' ? Fides_RP_Design::vocabulary_entry_for($vocab_group) : array();
        $description = trim((string) ($entry['description'] ?? ''));
        if ($description === '' && $group === 'readiness') {
            $description = self::tx('How far the relying party service has progressed, from a technical demo to production.');
        }
        if ($description === '' && $group === 'credential') {
            $description = self::tx('Credential types this relying party accepts, when they are linked to the credential catalog.');
        }
        if ($description === '' && $group === 'format') {
            $match = Fides_RP_Design::vocabulary_entry(Fides_RP_Design::format_label((string) ($options[0]['value'] ?? '')));
            unset($match);
        }
        if ($description === '' && $items === '') {
            return '';
        }
        $id = Fides_DS_Glossary::template_id('cx-filter-' . $group);
        return Fides_RP_Detail_Page::info_button($id, sprintf(self::tx('Explain filter: %s'), self::tx($label)))
            . '<template id="' . esc_attr($id) . '" data-fides-ds-term-title="' . esc_attr(self::tx($label)) . '">'
            . ($description !== '' ? '<p>' . esc_html($description) . '</p>' : '')
            . ($items !== '' ? '<ul class="fides-cx-dialog-list">' . $items . '</ul>' : '')
            . '</template>';
    }

    private static function chips(string $base, array $state): array {
        $chips = array();
        foreach ($state['filters'] as $group => $values) {
            foreach ($values as $value) {
                $next                      = $state;
                $next['page']              = 1;
                $next['filters'][ $group ] = array_values(array_diff($values, array($value)));
                $label                     = Fides_RP_Design::option_label($group, $value);
                $html                      = ! empty(Fides_RP_Design::GROUPS[ $group ]['quick'])
                    ? esc_html($label)
                    : '<span>' . esc_html(self::tx(Fides_RP_Design::GROUPS[ $group ]['label'])) . '</span>: <span>' . esc_html($label) . '</span>';
                $chips[] = array('html' => $html, 'href' => Fides_RP_Design::url_for($base, $next), 'key' => $group . ':' . $value);
            }
        }
        if ($state['ids']) {
            $next         = $state;
            $next['ids']  = array();
            $next['page'] = 1;
            $chips[]      = array('html' => esc_html(self::tx('Linked relying parties')), 'href' => Fides_RP_Design::url_for($base, $next), 'key' => 'rps');
        }
        return $chips;
    }

    private static function pagination(string $base, array $state, int $page, int $pages): string {
        if ($pages < 2) {
            return '';
        }
        $link = static function (int $target) use ($base, $state): string {
            $next         = $state;
            $next['page'] = $target;
            return Fides_RP_Design::url_for($base, $next);
        };
        $html = '<nav class="fides-cx-pagination" aria-label="' . esc_attr(self::tx('Catalog pages')) . '"><ul>';
        if ($page > 1) {
            $html .= '<li><a class="fides-cx-pagination__edge" href="' . esc_url($link($page - 1)) . '" rel="prev"><span aria-hidden="true">←</span> <span>' . esc_html(self::tx('Previous')) . '</span></a></li>';
        }
        $numbers = array_unique(array_filter(array(1, $page - 1, $page, $page + 1, $pages), static function ($n) use ($pages) {
            return $n >= 1 && $n <= $pages;
        }));
        sort($numbers);
        $last = 0;
        foreach ($numbers as $n) {
            if ($last && $n > $last + 1) {
                $html .= '<li class="fides-cx-pagination__gap" aria-hidden="true">…</li>';
            }
            $html .= $n === $page
                ? '<li><span class="fides-cx-pagination__page is-current" aria-current="page" data-no-translation>' . $n . '</span></li>'
                : '<li><a class="fides-cx-pagination__page" href="' . esc_url($link($n)) . '" data-no-translation>' . $n . '</a></li>';
            $last = $n;
        }
        if ($page < $pages) {
            $html .= '<li><a class="fides-cx-pagination__edge" href="' . esc_url($link($page + 1)) . '" rel="next"><span>' . esc_html(self::tx('Next')) . '</span> <span aria-hidden="true">→</span></a></li>';
        }
        return $html . '</ul></nav>';
    }

    private static function base_url(): string {
        $uri  = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/';
        $path = (string) strtok($uri, '?');
        return $path !== '' ? $path : '/';
    }

    private static function local(string $url): string {
        $url = trim($url);
        return ($url !== '' && $url[0] === '/' && strpos($url, '//') !== 0) ? home_url($url) : $url;
    }
}
